<?php

namespace Tests\Feature;

use App\Domain\RecommendationEngine;
use App\Domain\Schedule;
use App\Models\DeliveryHour;
use App\Models\DeliveryRule;
use App\Models\Location;
use App\Models\MealCombination;
use App\Models\Menu;
use App\Models\MenuAvailability;
use App\Models\OperatingHour;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecommendationRulesTest extends TestCase
{
    use RefreshDatabase;

    private Carbon $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->now = Carbon::parse('2026-12-02 09:00:00', 'Asia/Jakarta');

        $from = Carbon::parse('2026-12-02 06:00:00', 'Asia/Jakarta');
        $until = Carbon::parse('2026-12-02 23:59:00', 'Asia/Jakarta');
        $confirmed = Carbon::parse('2026-12-02 07:00:00', 'Asia/Jakarta');

        MenuAvailability::query()->each(function (MenuAvailability $record) use ($from, $until, $confirmed) {
            $record->update([
                'valid_from' => $from,
                'valid_until' => $until,
                'confirmed_at' => $confirmed,
            ]);
        });
    }

    private function sukabirus(): Location
    {
        return Location::where('name', 'Sukabirus')->firstOrFail();
    }

    private function sultan(): Warung
    {
        return Warung::where('slug', 'ayam-bakar-sultan')->firstOrFail();
    }

    private function engine(int $budget = 20000, int $people = 1, string $serviceTime = '12:00', string $now = '09:00', ?Location $area = null): RecommendationEngine
    {
        return RecommendationEngine::forRequest(
            $budget,
            $people,
            $area ?? $this->sukabirus(),
            $serviceTime,
            null,
            Carbon::parse('2026-12-02 '.$now.':00', 'Asia/Jakarta'),
        );
    }

    private function confirmAllMenus(Warung $warung, string $status = MenuAvailability::STATUS_AVAILABLE): void
    {
        foreach ($warung->menus as $menu) {
            $menu->availabilities()->delete();
            $menu->availabilities()->create([
                'status' => $status,
                'valid_from' => Carbon::parse('2026-12-02 06:00:00', 'Asia/Jakarta'),
                'valid_until' => Carbon::parse('2026-12-02 23:59:00', 'Asia/Jakarta'),
                'confirmed_at' => Carbon::parse('2026-12-02 07:00:00', 'Asia/Jakarta'),
                'source' => 'Tes',
            ]);
        }
    }

    private function weekHours(DeliveryRule $rule, string $open, string $close): void
    {
        foreach (range(1, 7) as $day) {
            DeliveryHour::updateOrCreate(
                ['delivery_rule_id' => $rule->id, 'day' => $day],
                ['open_time' => $open, 'close_time' => $close],
            );
        }

        $rule->load('hours');
    }

    private function paketItem(array $result)
    {
        return $result['verified']->first(function ($item) {
            return $item['menus']->count() === 1 && $item['menus']->first()->menu_type === Menu::TYPE_PACKAGE;
        });
    }

    public function test_budget_boundary_exact_and_over(): void
    {
        $warung = $this->sultan();
        $this->confirmAllMenus($warung);

        $rule = $warung->deliveryRules()->first();
        $rule->update([
            'minimum_subtotal' => 0,
            'delivery_fee_type' => 'fixed',
            'delivery_fee' => 3000,
            'packaging_fee_per_person' => 0,
            'packaging_fee_confirmed' => true,
        ]);
        $rule->load('hours');

        $exact = $this->engine(19000)->run();
        $this->assertNotNull($this->paketItem($exact));
        $this->assertSame(19000, $this->paketItem($exact)['total']);

        $oneMore = $this->engine(18999)->run();
        $this->assertNull($this->paketItem($oneMore));
    }

    public function test_packaging_per_person_and_single_delivery_fee(): void
    {
        $warung = $this->sultan();
        $this->confirmAllMenus($warung);

        $rule = $warung->deliveryRules()->first();
        $rule->update([
            'minimum_subtotal' => 0,
            'delivery_fee_type' => 'fixed',
            'delivery_fee' => 3000,
            'packaging_fee_per_person' => 1000,
            'packaging_fee_confirmed' => true,
        ]);
        $rule->load('hours');

        $result = $this->engine(45000, 2)->run();
        $item = $this->paketItem($result);

        $this->assertNotNull($item);
        $this->assertSame(32000, $item['subtotal']);
        $this->assertSame(3000, $item['delivery_fee']);
        $this->assertSame(2000, $item['packaging_total']);
        $this->assertSame(37000, $item['total']);
        $this->assertSame(8000, $item['remaining']);
    }

    public function test_minimum_subtotal_blocks_below_threshold(): void
    {
        $warung = $this->sultan();
        $this->confirmAllMenus($warung);

        $rule = $warung->deliveryRules()->first();
        $rule->update(['minimum_subtotal' => 20000, 'delivery_fee_type' => 'fixed', 'delivery_fee' => 3000]);
        $rule->load('hours');

        $result = $this->engine(50000)->run();

        $this->assertNull($this->paketItem($result));
        $this->assertGreaterThan(0, $result['reasons'][RecommendationEngine::REASON_MIN_ORDER]);
    }

    public function test_unconfirmed_fees_stay_out_of_verified_group(): void
    {
        $sultan = $this->sultan();
        $this->confirmAllMenus($sultan);
        $rule = $sultan->deliveryRules()->first();
        $rule->update(['minimum_subtotal' => 0, 'order_fee_confirmed' => true, 'packaging_fee_confirmed' => true, 'delivery_fee_type' => 'fixed', 'delivery_fee' => 3000]);
        $rule->load('hours');

        $warteg = Warung::where('slug', 'warteg-bahari')->firstOrFail();
        $wartegRule = $warteg->deliveryRules()->first();
        $wartegRule->update([
            'minimum_subtotal' => 0,
            'delivery_fee_type' => 'confirm',
            'delivery_fee' => 0,
            'packaging_fee_per_person' => 0,
            'packaging_fee_confirmed' => false,
        ]);
        $wartegRule->load('hours');
        $warteg->operatingHours()->update(['open_time' => '07:00', 'close_time' => '20:00']);

        $result = $this->engine(20000)->run();

        $this->assertTrue($result['unconfirmed']->contains(fn ($item) => $item['warung']->id === $warteg->id));
        $this->assertFalse($result['verified']->contains(fn ($item) => $item['warung']->id === $warteg->id));
    }

    public function test_invalid_inputs_rejected(): void
    {
        $now = $this->now;
        $area = $this->sukabirus();

        $this->assertNull(RecommendationEngine::forRequest(0, 1, $area, '12:00', null, $now));
        $this->assertNull(RecommendationEngine::forRequest(20000, 0, $area, '12:00', null, $now));
        $this->assertNull(RecommendationEngine::forRequest(20000, 11, $area, '12:00', null, $now));
        $this->assertNull(RecommendationEngine::forRequest(20000, 1, $area, '08:00', null, $now));
        $this->assertNull(RecommendationEngine::forRequest(20000, 1, $area, 'bukan-jam', null, $now));
        $this->assertNull(RecommendationEngine::forRequest(20000, 1, null, '12:00', null, $now));
    }

    public function test_availability_expires_exactly_at_valid_until(): void
    {
        $warung = $this->sultan();
        $warung->load('menus');
        $menu = $warung->menus->firstWhere('menu_type', Menu::TYPE_PACKAGE);
        $menu->availabilities()->delete();
        $menu->availabilities()->create([
            'status' => MenuAvailability::STATUS_AVAILABLE,
            'valid_from' => Carbon::parse('2026-12-02 08:00:00', 'Asia/Jakarta'),
            'valid_until' => Carbon::parse('2026-12-02 13:00:00', 'Asia/Jakarta'),
            'confirmed_at' => Carbon::parse('2026-12-02 08:00:00', 'Asia/Jakarta'),
        ]);

        $inside = $this->engine(50000, 1, '12:00', '09:00')->run();
        $this->assertTrue($inside['verified']->contains(fn ($item) => $item['menus']->contains('id', $menu->id)));

        $boundary = $this->engine(50000, 1, '17:00', '13:00')->run();
        $this->assertFalse($boundary['verified']->contains(fn ($item) => $item['menus']->contains('id', $menu->id)));
        $this->assertFalse($boundary['unconfirmed']->contains(fn ($item) => $item['menus']->contains('id', $menu->id)));
    }

    public function test_sold_out_menu_is_excluded(): void
    {
        $warung = $this->sultan();
        $this->confirmAllMenus($warung);

        $menu = $warung->menus->firstWhere('menu_type', Menu::TYPE_PACKAGE);
        $menu->availabilities()->delete();
        $menu->availabilities()->create([
            'status' => MenuAvailability::STATUS_SOLD_OUT,
            'valid_from' => Carbon::parse('2026-12-02 08:00:00', 'Asia/Jakarta'),
            'valid_until' => Carbon::parse('2026-12-02 23:00:00', 'Asia/Jakarta'),
            'confirmed_at' => Carbon::parse('2026-12-02 08:00:00', 'Asia/Jakarta'),
        ]);

        $result = $this->engine(50000)->run();

        $this->assertFalse($result['verified']->contains(fn ($item) => $item['menus']->contains('id', $menu->id)));
        $this->assertGreaterThan(0, $result['reasons'][RecommendationEngine::REASON_SOLD_OUT]);
    }

    public function test_price_change_does_not_reset_confirmation(): void
    {
        $warung = $this->sultan();
        $this->confirmAllMenus($warung);

        $menu = $warung->menus->firstWhere('menu_type', Menu::TYPE_PACKAGE);
        $confirmed = $menu->availabilities()->firstOrFail()->confirmed_at->timestamp;

        $menu->update(['price' => 15000]);

        $this->assertSame($confirmed, $menu->availabilities()->firstOrFail()->confirmed_at->timestamp);
    }

    public function test_specific_area_rule_beats_general_area(): void
    {
        $warung = $this->sultan();
        $this->confirmAllMenus($warung);
        $kecamatan = Location::where('type', Location::TYPE_KECAMATAN)->firstOrFail();

        $warung->deliveryRules()->delete();

        $general = DeliveryRule::create([
            'warung_id' => $warung->id,
            'target_type' => 'location',
            'location_id' => $kecamatan->id,
            'delivery_type' => 'mandiri',
            'is_served' => true,
            'minimum_subtotal' => 0,
            'delivery_fee_type' => 'fixed',
            'delivery_fee' => 5000,
            'packaging_fee_confirmed' => true,
            'order_fee_confirmed' => true,
            'verified_at' => $this->now,
        ]);
        $this->weekHours($general, '08:00', '22:00');

        $specific = DeliveryRule::create([
            'warung_id' => $warung->id,
            'target_type' => 'location',
            'location_id' => $this->sukabirus()->id,
            'delivery_type' => 'mandiri',
            'is_served' => false,
            'minimum_subtotal' => 0,
            'delivery_fee_type' => 'free',
            'packaging_fee_confirmed' => true,
            'order_fee_confirmed' => true,
            'verified_at' => $this->now,
        ]);
        $this->weekHours($specific, '08:00', '22:00');

        $result = $this->engine(50000)->run();

        $this->assertSame(0, $result['verified']->count());
        $this->assertGreaterThan(0, $result['reasons'][RecommendationEngine::REASON_COVERAGE]);
    }

    public function test_closing_time_is_exclusive_and_overnight_window_works(): void
    {
        $warung = $this->sultan();
        $warung->operatingHours()->where('day', 3)->update([
            'open_time' => '22:00',
            'close_time' => '02:00',
        ]);

        $wednesday = fn (string $time) => Carbon::parse('2026-12-02 '.$time.':00', 'Asia/Jakarta');

        $this->assertTrue(Schedule::isOpenAt($warung, $wednesday('23:30')));
        $this->assertFalse(Schedule::isOpenAt($warung, $wednesday('21:59')));
        $this->assertFalse(Schedule::isOpenAt($warung, $wednesday('12:00')));

        $thursday = fn (string $time) => Carbon::parse('2026-12-03 '.$time.':00', 'Asia/Jakarta');
        $this->assertFalse(Schedule::isOpenAt($warung, $thursday('01:00')));
    }

    public function test_24h_schedule_flag_is_not_inferred_from_equal_times(): void
    {
        $warung = $this->sultan();
        $warung->operatingHours()->update(['open_time' => '00:00', 'close_time' => '23:59', 'is_24h' => false, 'is_closed' => false]);
        $warung->load('operatingHours');

        $this->assertTrue(Schedule::isOpenAt($warung, $this->now));

        $warung->operatingHours()->update(['open_time' => '00:00', 'close_time' => '00:00', 'is_24h' => false]);
        $warung->load('operatingHours');
        $this->assertFalse(Schedule::isOpenAt($warung, $this->now));

        $warung->operatingHours()->update(['is_24h' => true]);
        $warung->load('operatingHours');
        $this->assertTrue(Schedule::isOpenAt($warung, $this->now));
    }

    public function test_verification_older_than_30_days_is_unconfirmed(): void
    {
        $warung = Warung::where('slug', 'kopi-kos-senja')->firstOrFail();
        $warung->update(['status' => Warung::STATUS_PUBLISHED]);
        $warung->operatingHours()->update(['open_time' => '08:00', 'close_time' => '23:00']);
        $rule = $warung->deliveryRules()->first();
        $rule->hours()->update(['open_time' => '08:00', 'close_time' => '23:00']);
        $rule->update([
            'verified_at' => Carbon::now('Asia/Jakarta')->subDays(45),
            'packaging_fee_confirmed' => true,
            'order_fee_confirmed' => true,
        ]);

        $menu = $warung->menus->first();
        $menu->availabilities()->delete();
        $menu->availabilities()->create([
            'status' => MenuAvailability::STATUS_AVAILABLE,
            'valid_from' => Carbon::parse('2026-12-02 06:00:00', 'Asia/Jakarta'),
            'valid_until' => Carbon::parse('2026-12-02 23:00:00', 'Asia/Jakarta'),
            'confirmed_at' => Carbon::parse('2026-12-02 07:00:00', 'Asia/Jakarta'),
        ]);

        $citeureup = Location::where('name', 'Citeureup')->firstOrFail();
        $engine = RecommendationEngine::forRequest(20000, 1, $citeureup, '18:00', null, $this->now);
        $result = $engine->run();

        $this->assertFalse($result['verified']->contains(fn ($item) => $item['warung']->id === $warung->id));
        $this->assertTrue($result['unconfirmed']->contains(fn ($item) => $item['warung']->id === $warung->id));
        $this->assertGreaterThan(0, $result['reasons'][RecommendationEngine::REASON_RULE_UNVERIFIED]);
    }

    public function test_publication_requires_complete_data(): void
    {
        $complete = Warung::where('slug', 'ayam-bakar-sultan')->firstOrFail();
        $this->assertEmpty($complete->publicationProblems());

        $incomplete = Warung::create([
            'name' => 'Warung Tanpa Data',
            'slug' => 'warung-tanpa-data',
            'address' => 'Jl. Uji',
            'timezone' => 'Asia/Jakarta',
            'whatsapp' => '628111',
            'status' => Warung::STATUS_DRAFT,
        ]);

        $this->assertNotEmpty($incomplete->publicationProblems());

        $complete->deliveryRules()->delete();
        $this->assertNotEmpty($complete->publicationProblems());

        $complete->load('deliveryRules');
        $this->assertNotEmpty($complete->publicationProblems());
    }

    public function test_order_is_stable_and_cheapest_first(): void
    {
        $this->confirmAllMenus($this->sultan());

        $result = $this->engine(60000, 1)->run();
        $totals = $result['verified']->pluck('total')->all();
        $sorted = $totals;
        sort($sorted);

        $this->assertSame($sorted, $totals);
        $this->assertLessThanOrEqual(3, $result['verified']->groupBy(fn ($item) => $item['warung']->id)->map->count()->max());
    }
}
