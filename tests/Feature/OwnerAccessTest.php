<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Menu;
use App\Models\User;
use App\Models\Warung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function owner(): User
    {
        return User::where('email', 'pemilik@warunghub.id')->firstOrFail();
    }

    private function otherOwner(): User
    {
        return User::where('email', '!=', 'pemilik@warunghub.id')
            ->where('role', User::ROLE_OWNER)
            ->first()
            ?? User::create([
                'name' => 'Pemilik Lain',
                'email' => 'lain@warunghub.id',
                'password' => 'password',
                'role' => User::ROLE_OWNER,
            ]);
    }

    public function test_owner_can_open_dashboard(): void
    {
        $this->actingAs($this->owner())
            ->get('/pemilik/dashboard')
            ->assertOk()
            ->assertSee('Warung saya')
            ->assertSee('Ayam Bakar Sultan');
    }

    public function test_owner_dashboard_only_lists_own_warungs(): void
    {
        $other = Warung::create([
            'name' => 'Warung Milik Orang Lain',
            'slug' => 'warung-milik-orang-lain',
            'address' => 'Jl. Lain',
            'location_id' => Location::firstOrFail()->id,
            'timezone' => 'Asia/Jakarta',
            'whatsapp' => '628111111111',
            'status' => Warung::STATUS_DRAFT,
            'delivery_active' => true,
            'owner_id' => $this->otherOwner()->id,
        ]);

        $this->actingAs($this->owner())
            ->get('/pemilik/dashboard')
            ->assertOk()
            ->assertSee('Ayam Bakar Sultan')
            ->assertDontSee($other->name);
    }

    public function test_admin_cannot_open_owner_area(): void
    {
        $admin = User::where('email', 'admin@warunghub.id')->firstOrFail();

        $this->actingAs($admin)->get('/pemilik/dashboard')->assertForbidden();
    }

    public function test_owner_cannot_open_admin_area(): void
    {
        $this->actingAs($this->owner())->get('/admin/dashboard')->assertForbidden();
    }

    public function test_guest_is_redirected_from_owner_area(): void
    {
        $this->get('/pemilik/dashboard')->assertRedirect('/login');
    }

    public function test_owner_cannot_manage_someone_elses_warung(): void
    {
        $warung = Warung::where('slug', 'ayam-bakar-sultan')->firstOrFail();

        $this->actingAs($this->otherOwner())
            ->get('/pemilik/warung/'.$warung->id.'/edit')
            ->assertForbidden();
    }

    public function test_owner_can_add_menu_to_own_warung(): void
    {
        $warung = Warung::where('slug', 'ayam-bakar-sultan')->firstOrFail();

        $response = $this->actingAs($this->owner())->post('/pemilik/warung/'.$warung->id.'/menu', [
            'name' => 'Es Jeruk Segar',
            'price' => 5000,
            'menu_type' => Menu::TYPE_DRINK,
        ]);

        $response->assertRedirect();
        $this->assertTrue($warung->menus()->where('name', 'Es Jeruk Segar')->exists());
    }

    public function test_owner_cannot_update_other_owner_menu(): void
    {
        $warung = Warung::where('slug', 'ayam-bakar-sultan')->firstOrFail();
        $menu = $warung->menus()->firstOrFail();

        $this->actingAs($this->otherOwner())
            ->patch('/pemilik/menu/'.$menu->id, ['name' => 'Hack', 'price' => 1, 'menu_type' => Menu::TYPE_DRINK])
            ->assertForbidden();
    }

    public function test_owner_can_confirm_availability_for_own_menu(): void
    {
        $warung = Warung::where('slug', 'ayam-bakar-sultan')->firstOrFail();
        $menu = $warung->menus()->firstOrFail();

        $this->actingAs($this->owner())->post('/pemilik/warung/'.$warung->id.'/ketersediaan', [
            'menu_id' => $menu->id,
            'status' => 'habis',
        ])->assertRedirect();

        $this->assertTrue(
            $menu->availabilities()->where('status', 'habis')->where('confirmed_by', $this->owner()->id)->exists()
        );
    }

    public function test_submitted_verification_is_shown_as_pending(): void
    {
        $warung = Warung::where('slug', 'ayam-bakar-sultan')->firstOrFail();
        $warung->update(['status' => Warung::STATUS_DRAFT]);

        $this->actingAs($this->owner())
            ->post('/pemilik/warung/'.$warung->id.'/verifikasi')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($warung->fresh()->verification_requested_at);

        $this->get('/pemilik/dashboard')
            ->assertOk()
            ->assertSee('Menunggu verifikasi admin')
            ->assertSee('Pengajuan terkirim')
            ->assertDontSee('Ajukan verifikasi ke admin');
    }

    public function test_pending_with_remaining_problems_ignores_submission(): void
    {
        $warung = Warung::create([
            'name' => 'Warung Setengah Jadi',
            'slug' => 'warung-setengah-jadi',
            'address' => 'Jl. Setengah',
            'location_id' => Location::firstOrFail()->id,
            'timezone' => 'Asia/Jakarta',
            'whatsapp' => '628111111113',
            'status' => Warung::STATUS_DRAFT,
            'delivery_active' => true,
            'owner_id' => $this->owner()->id,
        ]);

        $this->actingAs($this->owner())
            ->post('/pemilik/warung/'.$warung->id.'/verifikasi')
            ->assertSessionHas('error');

        $this->assertNull($warung->fresh()->verification_requested_at);
    }

    public function test_verification_is_rejected_when_data_incomplete(): void
    {
        $warung = Warung::create([
            'name' => 'Warung Belum Lengkap',
            'slug' => 'warung-belum-lengkap',
            'address' => 'Jl. Baru',
            'location_id' => Location::firstOrFail()->id,
            'timezone' => 'Asia/Jakarta',
            'whatsapp' => '628111111112',
            'status' => Warung::STATUS_DRAFT,
            'delivery_active' => true,
            'owner_id' => $this->owner()->id,
        ]);

        $this->actingAs($this->owner())
            ->post('/pemilik/warung/'.$warung->id.'/verifikasi')
            ->assertRedirect()
            ->assertSessionHas('error');
    }
}
