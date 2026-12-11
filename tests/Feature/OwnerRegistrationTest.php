<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OwnerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_registration_page_renders(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Daftar pemilik warung')
            ->assertSee('Daftar sebagai pemilik warung');
    }

    public function test_owner_can_register_and_gets_owner_role(): void
    {
        $response = $this->post('/daftar', [
            'name' => 'Pemilik Baru',
            'email' => 'baru@warunghub.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/pemilik/dashboard');

        $user = User::where('email', 'baru@warunghub.id')->firstOrFail();

        $this->assertSame(User::ROLE_OWNER, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        $this->post('/daftar', [
            'name' => 'Duplikat',
            'email' => 'pemilik@warunghub.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', 'pemilik@warunghub.id')->count());
    }

    public function test_registration_rejects_mismatched_password(): void
    {
        $this->post('/daftar', [
            'name' => 'Salah Sandi',
            'email' => 'salah@warunghub.id',
            'password' => 'password123',
            'password_confirmation' => 'password321',
        ])->assertSessionHasErrors('password');

        $this->assertFalse(User::where('email', 'salah@warunghub.id')->exists());
    }

    public function test_registration_never_creates_admin(): void
    {
        $this->post('/daftar', [
            'name' => 'Coba Admin',
            'email' => 'coba@warunghub.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $user = User::where('email', 'coba@warunghub.id')->firstOrFail();
        $this->assertSame(User::ROLE_OWNER, $user->role);
    }

    public function test_login_redirects_owner_to_owner_dashboard(): void
    {
        $this->post('/login', [
            'email' => 'pemilik@warunghub.id',
            'password' => 'password',
        ])->assertRedirect('/pemilik/dashboard');
    }

    public function test_login_redirects_admin_to_admin_dashboard(): void
    {
        $this->post('/login', [
            'email' => 'admin@warunghub.id',
            'password' => 'password',
        ])->assertRedirect('/admin/dashboard');
    }
}
