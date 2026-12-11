<?php

namespace Tests\Feature;

use App\Domain\Coverage;
use App\Domain\LocationContext;
use App\Models\Location;
use App\Models\Warung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function sukabirus(): Location
    {
        return Location::where('name', 'Sukabirus')->firstOrFail();
    }

    private function citeureup(): Location
    {
        return Location::where('name', 'Citeureup')->firstOrFail();
    }

    public function test_gps_point_matches_area_by_geofence(): void
    {
        $area = $this->sukabirus();

        $matched = LocationContext::areaFor(LocationContext::point($area->latitude + 0.001, $area->longitude + 0.001));

        $this->assertNotNull($matched);
        $this->assertSame($area->id, $matched->id);
    }

    public function test_gps_point_outside_every_area_returns_null(): void
    {
        $matched = LocationContext::areaFor(LocationContext::point(-8.65, 115.21));

        $this->assertNull($matched);
    }

    public function test_point_label_is_exact_coordinates(): void
    {
        $label = LocationContext::pointLabel(LocationContext::point(-6.975812, 107.631944));

        $this->assertSame('-6.975812, 107.631944', $label);
    }

    public function test_area_is_resolved_from_co_ordinates_not_from_nearby_landmark(): void
    {
        $point = LocationContext::point($this->citeureup()->latitude, $this->citeureup()->longitude);
        $area = LocationContext::areaFor($point);

        $this->assertNotNull($area);
        $this->assertSame('Citeureup', $area->name);
        $this->assertSame(0, Location::where('name', $area->name)->count() - 1);
    }

    public function test_directory_shows_exact_gps_point_and_matched_area(): void
    {
        $area = $this->sukabirus();
        $lat = number_format($area->latitude, 6, '.', '');
        $lng = number_format($area->longitude, 6, '.', '');

        $response = $this->get('/?lat='.$lat.'&lng='.$lng);

        $response->assertOk();
        $response->assertSee($lat.', '.$lng);
        $response->assertSee('Sistem mencocokkannya ke wilayah '.$area->label());
        $response->assertSee('Mengantar ke '.$area->label());
    }

    public function test_directory_gps_outside_all_areas_is_reported_honestly(): void
    {
        $response = $this->get('/?lat=-8.65&lng=115.21');

        $response->assertOk();
        $response->assertSee('-8.650000, 115.210000');
        $response->assertSee('Belum ada wilayah layanan yang memuat titik ini');
        $response->assertDontSee('Mengantar ke');
    }

    public function test_gps_point_is_remembered_in_session(): void
    {
        $area = $this->sukabirus();

        $this->get('/?lat='.$area->latitude.'&lng='.$area->longitude)->assertOk();

        $this->get('/')
            ->assertOk()
            ->assertSee('Mengantar ke '.$area->name);
    }

    public function test_forget_location_clears_session(): void
    {
        $area = $this->sukabirus();

        $this->get('/?lat='.$area->latitude.'&lng='.$area->longitude)->assertOk();

        $this->get('/?lupa=1')
            ->assertOk()
            ->assertSee('Lokasi belum diketahui')
            ->assertDontSee('Mengantar ke '.$area->name);
    }

    public function test_recommendation_requires_gps_before_running(): void
    {
        $this->get('/rekomendasi?budget=20000&people=1&waktu=23:00')
            ->assertOk()
            ->assertSee('Input belum lengkap');
    }
}
