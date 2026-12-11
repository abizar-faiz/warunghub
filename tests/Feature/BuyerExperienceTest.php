<?php

namespace Tests\Feature;

use App\Domain\WarungSummary;
use App\Models\Location;
use App\Models\Menu;
use App\Models\MenuAvailability;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo(Carbon::parse('2026-12-02 11:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function sukabirus(): Location
    {
        return Location::where('name', 'Sukabirus')->firstOrFail();
    }

    private function gps(): string
    {
        $area = $this->sukabirus();

        return '?lat='.$area->latitude.'&lng='.$area->longitude;
    }

    private function sultan(): Warung
    {
        return Warung::where('slug', 'ayam-bakar-sultan')->firstOrFail();
    }

    private function at(string $time): Carbon
    {
        return Carbon::parse('2026-12-02 '.$time.':00', 'Asia/Jakarta');
    }

    private function confirmToday(Warung $warung, string $status = MenuAvailability::STATUS_AVAILABLE): void
    {
        foreach ($warung->menus as $menu) {
            $menu->availabilities()->delete();
            $menu->availabilities()->create([
                'status' => $status,
                'valid_from' => $this->at('06:00'),
                'valid_until' => $this->at('23:59'),
                'confirmed_at' => $this->at('10:00'),
            ]);
        }
    }

    public function test_card_shows_price_from_and_available_count(): void
    {
        $this->confirmToday($this->sultan());

        $this->get('/'.$this->gps())
            ->assertOk()
            ->assertSee('Mulai Rp')
            ->assertSee('tersedia')
            ->assertSee('Lihat menu')
            ->assertSee('Ongkir');
    }

    public function test_card_shows_next_opening_when_closed(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 23:30:00', 'Asia/Jakarta'));

        $response = $this->get('/'.$this->gps());
        $response->assertOk();
        $response->assertSee('Tutup sekarang');
        $response->assertSee('Buka besok');
    }

    public function test_summary_reports_next_opening_day(): void
    {
        $warung = $this->sultan();
        $warung->load('operatingHours', 'menus.availabilities');

        $summary = WarungSummary::for($warung, $this->sukabirus(), Carbon::parse('2026-12-02 23:30:00', 'Asia/Jakarta'));

        $this->assertFalse($summary['is_open']);
        $this->assertSame('Tutup sekarang', $summary['status_label']);
        $this->assertStringContainsString('besok', $summary['next_open']);
    }

    public function test_summary_flags_closed_delivery_window(): void
    {
        $warung = $this->sultan();
        $warung->load('operatingHours', 'deliveryRules.hours', 'menus.availabilities');

        $rule = $warung->deliveryRules()->first();
        $rule->hours()->update(['open_time' => '18:00', 'close_time' => '20:00']);

        $summary = WarungSummary::for($warung, $this->sukabirus(), Carbon::parse('2026-12-02 12:00:00', 'Asia/Jakarta'));

        $this->assertFalse($summary['is_open']);
        $this->assertTrue($summary['open_but_not_delivering']);
        $this->assertSame('Buka, antar sedang tutup', $summary['status_label']);
    }

    public function test_show_page_lists_groups_and_order_panel(): void
    {
        $this->confirmToday($this->sultan());

        $response = $this->get('/warung/ayam-bakar-sultan'.$this->gps());

        $response->assertOk();
        $response->assertSee('Pesananmu');
        $response->assertSee('Paket satu orang');
        $response->assertSee('Ketentuan biaya dan ongkir');
        $response->assertSee('Salin nomor');
        $response->assertSee('id="waOpen"', false);
        $response->assertSee('Buka WhatsApp');
    }

    public function test_sold_out_menu_cannot_be_added(): void
    {
        $warung = $this->sultan();
        $this->confirmToday($warung);

        $menu = $warung->menus->firstWhere('menu_type', Menu::TYPE_DRINK);
        $menu->availabilities()->delete();
        $menu->availabilities()->create([
            'status' => MenuAvailability::STATUS_SOLD_OUT,
            'valid_from' => $this->at('06:00'),
            'valid_until' => $this->at('23:59'),
            'confirmed_at' => $this->at('10:00'),
        ]);

        $response = $this->get('/warung/ayam-bakar-sultan'.$this->gps());

        $response->assertOk();
        $response->assertSee('Habis');
        $response->assertSee('data-unavailable="true"', false);
        $response->assertSee('aria-label="Tambah '.$menu->name.'" disabled', false);
    }

    public function test_closed_warung_offers_question_instead_of_order(): void
    {
        $this->confirmToday($this->sultan());
        $this->travelTo(Carbon::parse('2026-12-02 23:30:00', 'Asia/Jakarta'));

        $response = $this->get('/warung/ayam-bakar-sultan'.$this->gps());

        $response->assertOk();
        $response->assertSee('Warung sedang tutup');
        $response->assertSee('Tanya ketersediaan');
        $response->assertDontSee('Buka WhatsApp');
    }

    public function test_quick_filters_open_now_and_cheapest(): void
    {
        $this->confirmToday($this->sultan());
        $this->confirmToday(Warung::where('slug', 'warteg-bahari')->firstOrFail());

        $this->get('/'.$this->gps())
            ->assertOk()
            ->assertSee('Buka sekarang')
            ->assertSee('Termurah');

        $this->get('/'.$this->gps().'&urut=termurah')->assertOk();
        $this->get('/'.$this->gps().'&buka=1')->assertOk();
    }

    public function test_everything_closed_shows_actionable_empty_state(): void
    {
        $this->confirmToday($this->sultan());
        $this->travelTo(Carbon::parse('2026-12-02 23:30:00', 'Asia/Jakarta'));

        $response = $this->get('/'.$this->gps().'&buka=1');

        $response->assertOk();
        $response->assertSee('Tidak ada warung yang sedang buka');
        $response->assertSee('Tampilkan semua warung');
    }
}
