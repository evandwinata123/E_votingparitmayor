<?php

namespace Tests\Feature;

use App\Models\Kandidat;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemilihanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    private function warga(): User
    {
        return User::factory()->create(['role' => 'warga']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/admin/kelola-pemilihan');
        $response->assertRedirect('/login');
    }

    public function test_warga_cannot_access_kelola_pemilihan(): void
    {
        $response = $this->actingAs($this->warga())->get('/admin/kelola-pemilihan');
        $response->assertRedirect('/warga/dashboard');
    }

    public function test_admin_and_superadmin_can_view_kelola_pemilihan_page(): void
    {
        Setting::setValue('voting_status', 'dibuka');
        Setting::setValue('voting_title', 'Pemilihan RT 01 RW 02 Parit Mayor');

        $k1 = Kandidat::factory()->create(['no_urut' => 1]);

        $response = $this->actingAs($this->admin())->get('/admin/kelola-pemilihan');
        $response->assertOk()
            ->assertSee('Kelola Pemilihan & Sesi')
            ->assertSee('Pemilihan RT 01 RW 02 Parit Mayor')
            ->assertSee('Buka voting sekarang')
            ->assertSee('Kunci voting darurat')
            ->assertSee('Perpanjang waktu');

        $superResponse = $this->actingAs($this->superAdmin())->get('/admin/kelola-pemilihan');
        $superResponse->assertOk()->assertSee('Kelola Pemilihan & Sesi');
    }

    public function test_admin_can_update_election_schedule(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);
        $k2 = Kandidat::factory()->create(['no_urut' => 2]);

        $startAt = now()->addHour()->format('Y-m-d H:i');
        $endAt = now()->addHours(6)->format('Y-m-d H:i');

        $response = $this->actingAs($this->admin())->post('/admin/kelola-pemilihan/update-jadwal', [
            'title' => 'Pemilihan Ketua LPM Kelurahan Parit Mayor',
            'type' => 'kelurahan',
            'target_scope' => 'semua',
            'start_at' => $startAt,
            'end_at' => $endAt,
            'kandidat_ids' => [$k1->id, $k2->id],
        ]);

        $response->assertRedirect('/admin/kelola-pemilihan');
        $this->assertEquals('Pemilihan Ketua LPM Kelurahan Parit Mayor', Setting::votingTitle());
        $this->assertEquals('kelurahan', Setting::votingType());
    }

    public function test_admin_can_trigger_force_actions(): void
    {
        // 1. Force Kunci
        $response = $this->actingAs($this->admin())->post('/admin/kelola-pemilihan/force-action', [
            'action' => 'kunci',
        ]);
        $response->assertRedirect('/admin/kelola-pemilihan');
        $this->assertEquals('ditutup', Setting::votingStatus());

        // 2. Force Buka
        $response = $this->actingAs($this->admin())->postJson('/admin/kelola-pemilihan/force-action', [
            'action' => 'buka',
        ]);
        $response->assertOk()->assertJsonPath('status', 'dibuka');
        $this->assertEquals('dibuka', Setting::votingStatus());

        // 3. Selesaikan
        $this->actingAs($this->admin())->post('/admin/kelola-pemilihan/force-action', [
            'action' => 'selesaikan',
        ]);
        $this->assertEquals('selesai', Setting::votingStatus());
    }

    public function test_admin_can_extend_voting_time(): void
    {
        $now = now();
        Setting::setValue('voting_end_at', $now->copy()->addMinutes(10)->format('Y-m-d H:i:s'));

        // Uji dengan string '60' seperti dikirim oleh form HTML
        $response = $this->actingAs($this->admin())->post('/admin/kelola-pemilihan/extend-time', [
            'minutes' => '60',
            'reopen' => '1',
        ]);

        $response->assertRedirect('/admin/kelola-pemilihan');
        $this->assertEquals('dibuka', Setting::votingStatus());

        $newEndAt = Carbon::parse(Setting::votingEndAt());
        $this->assertTrue($newEndAt->gt($now->copy()->addMinutes(50)));

        // Uji dengan custom minutes
        $responseCustom = $this->actingAs($this->admin())->postJson('/admin/kelola-pemilihan/extend-time', [
            'minutes' => 'custom',
            'custom_minutes' => '45',
            'reopen' => true,
        ]);

        $responseCustom->assertOk()->assertJsonPath('success', true);
    }

    public function test_status_endpoint_returns_countdown_data(): void
    {
        Setting::setValue('voting_status', 'dibuka');

        $response = $this->actingAs($this->admin())->getJson('/admin/kelola-pemilihan/status');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'status_label',
                'start_at_iso',
                'end_at_iso',
                'server_now_iso',
                'seconds_to_start',
                'seconds_to_end',
            ]);
    }
}
