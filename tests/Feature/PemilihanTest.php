<?php

namespace Tests\Feature;

use App\Models\Kandidat;
use App\Models\SesiPemilihan;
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

    public function test_admin_can_view_kelola_pemilihan_page(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);

        $response = $this->actingAs($this->admin())->get('/admin/kelola-pemilihan');
        $response->assertOk()
            ->assertSee('Jadwal Sesi Pemilihan per Wilayah')
            ->assertSee('Total Sesi Wilayah')
            ->assertSee('Buat Jadwal Sesi');

    }

    public function test_session_scope_selector_does_not_offer_rt_only_mode(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin/kelola-pemilihan');

        $response->assertSee('Pemilihan Ketua RT')
            ->assertSee('Khusus RW')
            ->assertSee('Pemilihan Kelurahan')
            ->assertDontSee('Khusus RT');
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

    public function test_update_jadwal_requires_rt_rw_when_scope_is_rt_rw(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);

        $startAt = now()->addHour()->format('Y-m-d H:i');
        $endAt = now()->addHours(6)->format('Y-m-d H:i');

        // Scope rt_rw tanpa mengisi RT/RW => harus gagal validasi.
        $response = $this->actingAs($this->admin())->post('/admin/kelola-pemilihan/update-jadwal', [
            'title' => 'Pemilihan RT/RW Tertentu',
            'type' => 'rt_rw',
            'target_scope' => 'rt_rw',
            'target_rt' => '',
            'target_rw' => '',
            'start_at' => $startAt,
            'end_at' => $endAt,
            'kandidat_ids' => [$k1->id],
        ]);

        $response->assertSessionHasErrors(['target_rt', 'target_rw']);
    }

    public function test_update_jadwal_rt_rw_optional_when_scope_is_semua(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);

        $startAt = now()->addHour()->format('Y-m-d H:i');
        $endAt = now()->addHours(6)->format('Y-m-d H:i');

        // Scope semua tanpa RT/RW => tetap berhasil (tidak wajib).
        $response = $this->actingAs($this->admin())->post('/admin/kelola-pemilihan/update-jadwal', [
            'title' => 'Pemilihan Seluruh Kelurahan',
            'type' => 'kelurahan',
            'target_scope' => 'semua',
            'start_at' => $startAt,
            'end_at' => $endAt,
            'kandidat_ids' => [$k1->id],
        ]);

        $response->assertRedirect('/admin/kelola-pemilihan');
        $response->assertSessionHasNoErrors();
    }

    public function test_update_jadwal_saves_rt_rw_when_scope_is_rt_rw(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);

        $startAt = now()->addHour()->format('Y-m-d H:i');
        $endAt = now()->addHours(6)->format('Y-m-d H:i');

        // Scope rt_rw dengan RT/RW terisi => berhasil & tersimpan (dengan padding 0).
        $response = $this->actingAs($this->admin())->post('/admin/kelola-pemilihan/update-jadwal', [
            'title' => 'Pemilihan RT/RW Tertentu',
            'type' => 'rt_rw',
            'target_scope' => 'rt_rw',
            'target_rt' => '1',
            'target_rw' => '3',
            'start_at' => $startAt,
            'end_at' => $endAt,
            'kandidat_ids' => [$k1->id],
        ]);

        $response->assertRedirect('/admin/kelola-pemilihan');
        $response->assertSessionHasNoErrors();
        $this->assertEquals('rt_rw', Setting::getValue('voting_target_scope'));
        $this->assertEquals('01', Setting::getValue('voting_target_rt'));
        $this->assertEquals('03', Setting::getValue('voting_target_rw'));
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

    public function test_admin_can_finish_a_session(): void
    {
        $sesi = SesiPemilihan::factory()->create([
            'nama' => 'Ketua RT 01 / RW 02',
            'rt' => '01',
            'rw' => '02',
            'status' => 'dibuka',
        ]);

        $response = $this->actingAs($this->admin())
            ->post("/admin/kelola-pemilihan/sesi/{$sesi->id}/selesai");

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame('selesai', $sesi->fresh()->status);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'selesai_sesi',
        ]);
    }

    public function test_finishing_already_finished_session_is_idempotent(): void
    {
        $sesi = SesiPemilihan::factory()->create([
            'status' => 'selesai',
        ]);

        $response = $this->actingAs($this->admin())
            ->post("/admin/kelola-pemilihan/sesi/{$sesi->id}/selesai");

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame('selesai', $sesi->fresh()->status);
    }

    public function test_warga_cannot_finish_a_session(): void
    {
        $sesi = SesiPemilihan::factory()->create([
            'status' => 'dibuka',
        ]);

        $response = $this->actingAs($this->warga())
            ->post("/admin/kelola-pemilihan/sesi/{$sesi->id}/selesai");

        $response->assertRedirect('/warga/dashboard');
        $this->assertSame('dibuka', $sesi->fresh()->status);
    }

    public function test_session_control_actions_are_visible_in_recent_logs(): void
    {
        $admin = $this->admin();
        $sesi = SesiPemilihan::factory()->create([
            'nama' => 'Sesi Uji Coba RT 01',
            'rt' => '01',
            'rw' => '02',
            'status' => 'scheduled',
            'start_at' => now()->addHour(),
            'end_at' => now()->addHours(3),
        ]);

        // 1. Admin buka sesi
        $this->actingAs($admin)
            ->postJson("/admin/kelola-pemilihan/sesi/{$sesi->id}/buka")
            ->assertOk();

        // 2. Admin kunci sesi
        $this->actingAs($admin)
            ->postJson("/admin/kelola-pemilihan/sesi/{$sesi->id}/kunci")
            ->assertOk();

        // 3. Admin selesaikan sesi
        $this->actingAs($admin)
            ->postJson("/admin/kelola-pemilihan/sesi/{$sesi->id}/selesai")
            ->assertOk();

        // Buka halaman kelola-pemilihan: riwayat harus menampilkan log aktivitas sesi
        $response = $this->actingAs($admin)->get('/admin/kelola-pemilihan');

        $response->assertOk()
            ->assertSee('Riwayat Kontrol Sesi')
            ->assertSee('Sesi Dibuka')
            ->assertSee('Sesi Ditutup Sementara')
            ->assertSee('Sesi Selesai (Final)')
            ->assertSee('Membuka sesi pemilihan: Sesi Uji Coba RT 01')
            ->assertSee('Mengunci sementara sesi pemilihan: Sesi Uji Coba RT 01')
            ->assertSee('Menyelesaikan sesi pemilihan: Sesi Uji Coba RT 01')
            ->assertSee($admin->name);
    }

    public function test_admin_can_clear_session_control_logs(): void
    {
        $admin = $this->admin();
        $sesi = SesiPemilihan::factory()->create([
            'nama' => 'Sesi Hapus Log',
            'status' => 'dibuka',
        ]);

        $this->actingAs($admin)->postJson("/admin/kelola-pemilihan/sesi/{$sesi->id}/kunci")->assertOk();

        $this->assertDatabaseHas('activity_logs', ['action' => 'kunci_sesi']);

        $response = $this->actingAs($admin)->post('/admin/kelola-pemilihan/clear-logs');
        $response->assertRedirect('/admin/kelola-pemilihan');
        $response->assertSessionHas('success', 'Riwayat kontrol sesi berhasil dibersihkan.');

        $this->assertDatabaseMissing('activity_logs', ['action' => 'kunci_sesi']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'clear_logs']);
    }
}
