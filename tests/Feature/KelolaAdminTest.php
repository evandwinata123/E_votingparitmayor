<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KelolaAdminTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    public function test_superadmin_can_view_kelola_admin_page(): void
    {
        User::factory()->create(['name' => 'Admin Satu', 'role' => 'admin']);

        $this->actingAs($this->superAdmin())
            ->get('/superadmin/kelola-admin')
            ->assertOk()
            ->assertSee('Kelola Admin', false)
            ->assertSee('Admin Satu', false)
            ->assertSee('Tambah Admin', false);
    }

    public function test_admin_and_warga_cannot_access_kelola_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($admin)->get('/superadmin/kelola-admin')->assertRedirect('/admin/dashboard');
        $this->actingAs($warga)->get('/superadmin/kelola-admin')->assertRedirect('/warga/dashboard');
    }

    public function test_superadmin_can_create_admin(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/superadmin/kelola-admin', [
                'name' => 'Admin Baru',
                'nik' => '6171010101010001',
                'email' => 'adminbaru@paritmayor.test',
                'no_hp' => '081234567890',
                'password' => 'rahasia-123',
                'password_confirmation' => 'rahasia-123',
            ])
            ->assertRedirect('/superadmin/kelola-admin')
            ->assertSessionHas('success');

        $admin = User::query()->where('nik', '6171010101010001')->first();
        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('rahasia-123', $admin->password));
    }

    public function test_superadmin_can_update_admin(): void
    {
        $superadmin = $this->superAdmin();
        $admin = User::factory()->create(['name' => 'Lama', 'role' => 'admin']);

        $this->actingAs($superadmin)
            ->put("/superadmin/kelola-admin/{$admin->id}", [
                'name' => 'Baru',
                'nik' => $admin->nik,
                'email' => $admin->email,
                'no_hp' => '089999999999',
            ])
            ->assertRedirect('/superadmin/kelola-admin');

        $this->assertSame('Baru', $admin->refresh()->name);
    }

    public function test_superadmin_cannot_edit_themselves_or_other_roles(): void
    {
        $superadmin = $this->superAdmin();
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($superadmin)->get("/superadmin/kelola-admin/{$superadmin->id}/edit")->assertForbidden();
        $this->actingAs($superadmin)->get("/superadmin/kelola-admin/{$warga->id}/edit")->assertNotFound();
        // Hapus akun sendiri selalu ditolak 403 (dicek sebelum cek role target).
        $this->actingAs($superadmin)->delete("/superadmin/kelola-admin/{$superadmin->id}")->assertForbidden();
        $this->assertNotNull(User::query()->find($superadmin->id));
    }

    public function test_superadmin_can_reset_password_and_delete_admin(): void
    {
        $superadmin = $this->superAdmin();
        $admin = User::factory()->create(['role' => 'admin', 'password' => Hash::make('lama-12345')]);

        $this->actingAs($superadmin)
            ->post("/superadmin/kelola-admin/{$admin->id}/reset-password")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('password', $admin->refresh()->password));

        $this->actingAs($superadmin)
            ->delete("/superadmin/kelola-admin/{$admin->id}")
            ->assertRedirect('/superadmin/kelola-admin');

        $this->assertNull(User::query()->find($admin->id));
    }
}
