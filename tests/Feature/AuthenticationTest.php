<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Guests should be able to open the login page.
     */
    public function test_guest_can_view_the_login_page(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('E-Voting Kelurahan')
            ->assertSee('Login');
    }

    /**
     * A super admin can sign in and is sent to the super admin dashboard.
     */
    public function test_superadmin_can_login_and_reach_their_dashboard(): void
    {
        $superadmin = User::factory()->create([
            'name' => 'Super Admin',
            'nik' => '6171010101010001',
            'password' => 'superadmin123',
            'role' => 'superadmin',
        ]);

        $this->post('/login', ['nik' => '6171010101010001', 'password' => 'superadmin123'])
            ->assertRedirect('/superadmin/dashboard');

        $this->assertAuthenticated();
        $this->assertAuthenticatedAs($superadmin);
    }

    /**
     * An admin can sign in and is sent to the admin dashboard.
     */
    public function test_admin_can_login_and_reach_their_dashboard(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Kelurahan',
            'nik' => '6171010101010002',
            'password' => 'admin123',
            'role' => 'admin',
        ]);

        $this->post('/login', ['nik' => '6171010101010002', 'password' => 'admin123'])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticated();
        $this->assertAuthenticatedAs($admin);
    }

    /**
     * Wrong credentials should redirect back with an error.
     */
    public function test_login_with_invalid_credentials_redirects_back_with_errors(): void
    {
        User::factory()->create([
            'nik' => '6171010101010003',
            'password' => 'admin123',
            'role' => 'admin',
        ]);

        $this->post('/login', ['nik' => '6171010101010003', 'password' => 'wrong-password'])
            ->assertRedirectBackWithErrors(['nik']);
    }

    /**
     * Empty fields should trigger validation errors.
     */
    public function test_login_with_missing_fields_redirects_back_with_validation_errors(): void
    {
        $this->post('/login', ['nik' => '', 'password' => ''])
            ->assertRedirectBackWithErrors(['nik', 'password']);
    }

    /**
     * Guests cannot open role-protected dashboards.
     */
    public function test_guest_cannot_access_protected_dashboards(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/superadmin/dashboard')->assertRedirect('/login');
        $this->get('/warga/dashboard')->assertRedirect('/login');
    }

    /**
     * A user is only allowed into the dashboard that matches their role.
     */
    public function test_superadmin_cannot_access_admin_dashboard(): void
    {
        $superadmin = User::factory()->create([
            'email' => 'superadmin@kelurahan.test',
            'password' => 'password',
            'role' => 'superadmin',
        ]);

        $this->actingAs($superadmin)
            ->get('/admin/dashboard')
            ->assertRedirect('/superadmin/dashboard');
    }

    /**
     * A resident (warga) is only allowed into the warga dashboard.
     */
    public function test_warga_is_restricted_to_the_warga_dashboard(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga@kelurahan.test',
            'password' => 'password',
            'role' => 'warga',
        ]);

        $this->actingAs($warga)
            ->get('/superadmin/dashboard')
            ->assertRedirect('/warga/dashboard');

        $this->actingAs($warga)
            ->get('/warga/dashboard')
            ->assertStatus(200);
    }

    /**
     * An authenticated user can view the dashboard matching their role.
     */
    public function test_authenticated_admin_can_view_their_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@kelurahan.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('Dashboard Admin');
    }

    /**
     * Posting to /logout ends the session.
     */
    public function test_logout_ends_the_session(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@kelurahan.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
