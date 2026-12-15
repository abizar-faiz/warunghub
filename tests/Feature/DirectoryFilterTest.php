<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\MenuAvailability;
use App\Models\OperatingHour;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectoryFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo(Carbon::parse('2026-12-02 11:00:00', 'Asia/Jakarta'));

        $from = Carbon::parse('2026-12-02 06:00:00', 'Asia/Jakarta');
        $until = Carbon::parse('2026-12-02 23:59:00', 'Asia/Jakarta');

        MenuAvailability::query()->update([
            'status' => MenuAvailability::STATUS_AVAILABLE,
            'valid_from' => $from,
            'valid_until' => $until,
            'confirmed_at' => $from,
        ]);

        foreach (Warung::where('status', Warung::STATUS_PUBLISHED)->with('deliveryRules')->get() as $warung) {
            $warung->operatingHours()->update([
                'is_closed' => false,
                'is_24h' => false,
                'open_time' => '06:00',
                'close_time' => '23:00',
            ]);

            foreach ($warung->deliveryRules as $rule) {
                $rule->hours()->update([
                    'is_closed' => false,
                    'is_24h' => false,
                    'open_time' => '06:00',
                    'close_time' => '23:00',
                ]);
            }
        }
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_cheapest_sort_is_global_across_pages(): void
    {
        $expected = Warung::with('menus.availabilities')
            ->where('status', Warung::STATUS_PUBLISHED)
            ->where('delivery_active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Warung $warung) => $warung->menus->where('is_active', true)->min('price') ?? PHP_INT_MAX)
            ->take(12)
            ->pluck('name')
            ->all();

        $this->get('/?urut=termurah')
            ->assertOk()
            ->assertSeeInOrder($expected);
    }

    public function test_open_now_counts_and_paginates_after_filtering(): void
    {
        $published = Warung::where('status', Warung::STATUS_PUBLISHED)->orderBy('name')->pluck('id');
        $closed = $published->take(5)->all();

        OperatingHour::whereIn('warung_id', $closed)->update(['is_closed' => true]);

        $expectedOpen = $published->count() - count($closed);

        $response = $this->get('/?buka=1');

        $response->assertOk();
        $this->assertSame($expectedOpen, substr_count($response->getContent(), 'Lihat menu'));
        $response->assertDontSee('Halaman berikutnya');
    }

    public function test_area_filter_applies_before_pagination(): void
    {
        $area = Location::where('name', 'Sukabirus')->firstOrFail();

        $this->get('/?lat='.$area->latitude.'&lng='.$area->longitude)
            ->assertOk()
            ->assertSee('Mengantar ke '.$area->label())
            ->assertDontSee('Halaman berikutnya');
    }

    public function test_directory_matches_active_menus_only_and_keeps_filters_on_return(): void
    {
        $warung = Warung::where('status', Warung::STATUS_PUBLISHED)
            ->where('delivery_active', true)->has('menus')->firstOrFail();
        $menu = $warung->menus()->firstOrFail();
        $menu->update(['name' => 'SupUnik', 'is_active' => true]);
        $params = ['search' => 'SupUnik', 'urut' => 'termurah'];
        $link = route('warung.show', ['slug' => $warung->slug] + $params);

        $this->get(route('home', $params))->assertOk()->assertSee($link.'#menu-'.$menu->id);
        $this->get($link)->assertOk()->assertSee(route('home', $params));
        $menu->update(['is_active' => false]);
        $this->get(route('home', $params))->assertOk()->assertSee('Belum ada warung yang cocok');
    }
}
