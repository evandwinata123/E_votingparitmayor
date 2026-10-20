<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_activity_card_buttons(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Lihat Semua Aktivitas')
            ->assertSee('Hapus Aktivitas');
    }

    public function test_superadmin_dashboard_shows_activity_card_buttons(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->get('/superadmin/dashboard')
            ->assertOk()
            ->assertSee('Lihat Semua Aktivitas')
            ->assertSee('Hapus Aktivitas');
    }

    public function test_admin_can_view_all_activity_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ActivityLog::record('login', 'Admin melakukan login ke sistem', '127.0.0.1');

        $this->actingAs($admin)
            ->get('/admin/log-aktivitas')
            ->assertOk()
            ->assertSee('Semua Aktivitas')
            ->assertSee('Admin melakukan login ke sistem');
    }

    public function test_superadmin_can_view_all_activity_logs(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->get('/admin/log-aktivitas')
            ->assertOk()
            ->assertSee('Semua Aktivitas');
    }

    public function test_warga_cannot_view_activity_logs(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($warga)
            ->get('/admin/log-aktivitas')
            ->assertRedirect('/warga/dashboard');
    }

    public function test_admin_can_delete_all_activity_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ActivityLog::query()->create(['user_id' => $admin->id, 'action' => 'login', 'description' => 'Log lama 1']);
        ActivityLog::query()->create(['user_id' => $admin->id, 'action' => 'voting', 'description' => 'Log lama 2']);

        $this->actingAs($admin)
            ->delete('/admin/log-aktivitas')
            ->assertRedirect('/admin/log-aktivitas');

        // Semua log lama terhapus, tersisa 1 log penanda penghapusan.
        $this->assertDatabaseHas('activity_logs', ['action' => 'hapus_log_aktivitas']);
        $this->assertSame(1, ActivityLog::query()->count());
    }

    public function test_warga_cannot_delete_activity_logs(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        ActivityLog::query()->create(['action' => 'login', 'description' => 'Log penting']);

        $this->actingAs($warga)
            ->delete('/admin/log-aktivitas')
            ->assertRedirect('/warga/dashboard');

        $this->assertDatabaseHas('activity_logs', ['description' => 'Log penting']);
    }
}
