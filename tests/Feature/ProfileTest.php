<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_their_profile_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/profile')
            ->assertOk()
            ->assertSee('Profil Saya', false)
            ->assertSee('Ubah Profil', false)
            ->assertSee('Ganti Password', false);
    }

    public function test_superadmin_can_view_their_profile_page(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->get('/superadmin/profile')
            ->assertOk()
            ->assertSee('Profil Saya', false)
            ->assertSee('Ganti Password', false);
    }

    public function test_warga_cannot_reach_admin_or_superadmin_profile(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($warga)->get('/admin/profile')->assertRedirect('/warga/dashboard');
        $this->actingAs($warga)->get('/superadmin/profile')->assertRedirect('/warga/dashboard');
    }

    public function test_admin_can_update_name_phone_and_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $foto = UploadedFile::fake()->image('profil.jpg', 200, 200)->size(100);

        $this->actingAs($admin)
            ->put('/admin/profile', [
                'name' => 'Admin Baru',
                'email' => 'adminbaru@paritmayor.test',
                'no_hp' => '0812-3456-7890',
                'foto' => $foto,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $admin->refresh();

        $this->assertSame('Admin Baru', $admin->name);
        $this->assertSame('adminbaru@paritmayor.test', $admin->email);
        $this->assertSame('0812-3456-7890', $admin->no_hp);
        $this->assertNotNull($admin->foto);
        Storage::disk('public')->assertExists($admin->foto);
    }

    public function test_profile_update_rejects_duplicate_email(): void
    {
        $lain = User::factory()->create(['role' => 'admin', 'email' => 'dipakai@paritmayor.test']);
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'milikku@paritmayor.test']);

        $this->actingAs($admin)
            ->put('/admin/profile', [
                'name' => 'Admin',
                'email' => 'dipakai@paritmayor.test',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame('milikku@paritmayor.test', $admin->refresh()->email);
    }

    public function test_admin_can_change_password_with_old_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => Hash::make('lama-rahasia')]);

        $this->actingAs($admin)
            ->put('/admin/profile/password', [
                'current_password' => 'lama-rahasia',
                'password' => 'baru-rahasia-123',
                'password_confirmation' => 'baru-rahasia-123',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('baru-rahasia-123', $admin->refresh()->password));
    }

    public function test_password_change_fails_with_wrong_old_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => Hash::make('lama-rahasia')]);

        $this->actingAs($admin)
            ->put('/admin/profile/password', [
                'current_password' => 'salah',
                'password' => 'baru-rahasia-123',
                'password_confirmation' => 'baru-rahasia-123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('lama-rahasia', $admin->refresh()->password));
    }
}
