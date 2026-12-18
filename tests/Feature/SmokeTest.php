<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use App\Models\Warung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@warunghub.id')->firstOrFail();
    }

    public function test_public_pages_render(): void
    {
        $warung = Warung::where('status', 'published')->firstOrFail();
        $area = Location::where('name', 'Sukabirus')->firstOrFail();
        $gps = '?lat='.$area->latitude.'&lng='.$area->longitude;

        $this->get('/')->assertOk()->assertSee('Warung terverifikasi')
            ->assertSee('href="https://www.instagram.com/warunghubapp/"', false)
            ->assertSeeText('@warunghubapp');
        $this->get('/'.$gps)->assertOk()->assertSee($area->name);
        $this->get('/warung/'.$warung->slug)->assertOk()->assertSee($warung->name);
        $this->get('/rekomendasi')->assertOk()->assertSee('Pilih budget');
    }

    public function test_recommendation_handles_valid_and_invalid_input(): void
    {
        $area = Location::where('name', 'Sukabirus')->firstOrFail();
        $gps = 'lat='.$area->latitude.'&lng='.$area->longitude;
        $time = now('Asia/Jakarta')->addMinutes(90)->format('H:i');

        $this->get('/rekomendasi?'.$gps.'&budget=20000&people=1&waktu='.$time)
            ->assertOk();

        $this->get('/rekomendasi?'.$gps.'&budget=abc&people=11&waktu=00:01')
            ->assertOk()
            ->assertSee('Input belum lengkap');
    }

    public function test_admin_dashboard_requires_admin(): void
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($owner)->get('/admin/dashboard')->assertOk();
        $this->get('/admin/warung')->assertOk();
        $this->get('/admin/kategori')->assertOk();
        $this->get('/admin/lokasi')->assertOk();
        $this->get('/admin/analitik')->assertOk();
        $this->get('/admin/aktivitas')->assertOk();
    }

    public function test_admin_warung_forms_render(): void
    {
        $warung = Warung::firstOrFail();

        $this->actingAs($this->admin())->get('/admin/warung/create')->assertOk();
        $this->actingAs($this->admin())->get('/admin/warung/'.$warung->id.'/edit')->assertOk();
        $this->actingAs($this->admin())->get('/admin/warung/'.$warung->id.'/menu')->assertOk();
        $this->actingAs($this->admin())->get('/admin/warung/'.$warung->id.'/cakupan')->assertOk();
        $this->actingAs($this->admin())->get('/admin/warung/'.$warung->id.'/ketersediaan')->assertOk();
    }

    public function test_non_admin_user_forbidden(): void
    {
        $guest = User::create([
            'name' => 'Bukan admin',
            'email' => 'guest@example.test',
            'password' => Hash::make('password'),
            'role' => 'staff',
        ]);

        $this->actingAs($guest)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_hidden_warung_returns_404(): void
    {
        $draft = Warung::where('status', Warung::STATUS_DRAFT)->firstOrFail();

        $this->get('/warung/'.$draft->slug)->assertNotFound();
    }
}
