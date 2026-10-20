<?php

namespace Tests\Feature;

use App\Models\Kandidat;
use App\Models\Setting;
use App\Models\SesiPemilihan;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create an authenticated admin for the beranda.
     */
    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /**
     * Seed a small voting context: 3 paslon, 5 warga in RT 02/RW 04, 2 votes.
     *
     * @return array{0: Collection<int, Kandidat>, 1: Collection<int, User>}
     */
    private function createVotingContext(): array
    {
        $kandidat = Kandidat::factory()->count(3)->create();

        $warga = User::factory()->count(5)->create([
            'role' => 'warga',
            'rt' => '02',
            'rw' => '04',
            'verified_at' => now()->subHour(),
            'last_active_at' => now()->subMinutes(10),
        ]);

        Vote::factory()->create(['user_id' => $warga[0]->id, 'kandidat_id' => $kandidat[0]->id]);
        Vote::factory()->create(['user_id' => $warga[1]->id, 'kandidat_id' => $kandidat[0]->id]);

        return [$kandidat, $warga];
    }

    /**
     * The admin beranda renders every dashboard section from the spec.
     */
    public function test_admin_dashboard_renders_all_beranda_sections(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Sesi Pemilihan')
            ->assertSee('Total DPT')
            ->assertSee('Sudah Memilih')
            ->assertSee('Belum Memilih')
            ->assertSee('Total Paslon')
            ->assertSee('Perolehan Suara Paslon')
            ->assertSee('Partisipasi per RT/RW')
            ->assertSee('Aktivitas Jam Pemilihan')
            ->assertSee('Verifikasi Pemilih Terbaru')
            ->assertSee('Status Sistem')
            ->assertSee('Log Aktivitas & Keamanan')
            ->assertSee('Aksi Cepat')
            ->assertSee('Cari NIK warga');
    }

    /**
     * The super admin dashboard shares the same beranda layout.
     */
    public function test_superadmin_dashboard_renders_the_shared_beranda(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->get('/superadmin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Super Admin')
            ->assertSee('Total DPT')
            ->assertSee('Verifikasi Pemilih Terbaru');
    }

    /**
     * The verification table masks the NIK and never leaks the full number.
     */
    public function test_verification_table_shows_masked_nik_instead_of_the_full_number(): void
    {
        User::factory()->create([
            'role' => 'warga',
            'nik' => '6171011234567890',
            'rt' => '02',
            'rw' => '04',
            'verified_at' => now(),
            'last_active_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('617101******7890')
            ->assertDontSee('6171011234567890');
    }

    /**
     * The polling endpoint returns every beranda aggregate with live values.
     */
    public function test_stats_endpoint_returns_live_aggregates(): void
    {
        $this->createVotingContext();

        $response = $this->actingAs($this->admin())
            ->getJson('/admin/dashboard/stats')
            ->assertOk()
            ->assertJsonStructure([
                'sesi' => ['status', 'label', 'judul', 'end_time', 'ends_at'],
                'dpt', 'sudah', 'belum', 'sudah_pct', 'belum_pct', 'paslon_total',
                'perolehan' => [['id', 'no_urut', 'ketua', 'wakil', 'suara', 'pct']],
                'partisipasi' => [['wilayah', 'dpt', 'sudah', 'pct']],
                'per_jam' => [['jam', 'suara']],
                'suara_terbaru' => [['wilayah', 'waktu', 'waktu_relatif']],
                'feed', 'terverifikasi', 'sistem', 'server_time',
            ])
            ->assertJsonPath('dpt', 5)
            ->assertJsonPath('sudah', 2)
            ->assertJsonPath('belum', 3)
            ->assertJsonPath('paslon_total', 3)
            ->assertJsonPath('partisipasi.0.wilayah', 'RT 02/RW 04')
            ->assertJsonPath('partisipasi.0.dpt', 5)
            ->assertJsonPath('partisipasi.0.sudah', 2);

        $this->assertSame(
            2,
            collect($response->json('perolehan'))->sum('suara'),
            'The per-candidate vote totals must add up to the number of votes.'
        );
    }

    /**
     * Anonymous vote events in the feed expose only the RT/RW, never identity.
     */
    public function test_recent_vote_feed_does_not_expose_voter_identity(): void
    {
        $this->createVotingContext();

        $feed = $this->actingAs($this->admin())
            ->getJson('/admin/dashboard/stats')
            ->assertOk()
            ->json('feed');

        $suaraItems = collect($feed)->where('tipe', 'suara');

        $this->assertNotEmpty($suaraItems, 'The feed must contain the anonymous vote events.');

        foreach ($suaraItems as $item) {
            $this->assertArrayNotHasKey('nik', $item);
            $this->assertArrayNotHasKey('nama', $item);
            $this->assertArrayNotHasKey('user_id', $item);
            $this->assertSame('RT 02 / RW 04', $item['wilayah']);
        }
    }

    /**
     * The NIK checker returns masked identity plus voting status.
     */
    public function test_cek_nik_returns_masked_data_for_registered_warga(): void
    {
        User::factory()->create([
            'role' => 'warga',
            'nik' => '6171011234567890',
            'rt' => '02',
            'rw' => '04',
            'verified_at' => now(),
            'last_active_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($this->admin())
            ->getJson('/admin/dashboard/cek-nik?nik=6171011234567890')
            ->assertOk()
            ->assertJsonPath('nik', '617101******7890')
            ->assertJsonPath('wilayah', 'RT 02 / RW 04')
            ->assertJsonPath('status_voting', 'Belum');
    }

    /**
     * Unknown NIKs return 404 and malformed NIKs return validation errors.
     */
    public function test_cek_nik_rejects_unknown_and_malformed_nik(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson('/admin/dashboard/cek-nik?nik=6171010000000000')
            ->assertNotFound();

        $this->actingAs($admin)
            ->getJson('/admin/dashboard/cek-nik?nik=123')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nik']);
    }

    /**
     * Admins can switch the voting session status and it is audited.
     */
    public function test_admin_can_switch_the_voting_session_status(): void
    {
        Setting::setValue('voting_status', 'dibuka');

        $this->actingAs($this->admin())
            ->postJson('/admin/dashboard/sesi', ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('status', 'selesai')
            ->assertJsonPath('label', 'Selesai');

        $this->assertSame('selesai', Setting::votingStatus());
        $this->assertDatabaseHas('activity_logs', ['action' => 'sesi']);
    }

    /**
     * Unknown session statuses are rejected by validation.
     */
    public function test_session_status_rejects_unknown_values(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/admin/dashboard/sesi', ['status' => 'acak'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    /**
     * Guests are redirected to the login page from every beranda endpoint.
     */
    public function test_guests_are_redirected_from_beranda_endpoints(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/superadmin/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard/stats')->assertRedirect('/login');
        $this->get('/admin/dashboard/cek-nik?nik=6171011234567890')->assertRedirect('/login');
        $this->post('/admin/dashboard/sesi', ['status' => 'dibuka'])->assertRedirect('/login');
    }

    /**
     * Residents are confined to their own dashboard by the role middleware.
     */
    public function test_warga_role_cannot_reach_the_admin_beranda(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($warga)->get('/admin/dashboard')->assertRedirect('/warga/dashboard');
        $this->actingAs($warga)->get('/admin/dashboard/stats')->assertRedirect('/warga/dashboard');
        $this->actingAs($warga)->get('/admin/dashboard/cek-nik?nik=6171011234567890')->assertRedirect('/warga/dashboard');
        $this->actingAs($warga)->post('/admin/dashboard/sesi', ['status' => 'selesai'])->assertRedirect('/warga/dashboard');
    }

    /**
     * A successful login is written to the activity log for the audit feed.
     */
    public function test_successful_login_is_recorded_in_the_activity_log(): void
    {
        User::factory()->create([
            'nik' => '6171010101010099',
            'password' => 'admin123',
            'role' => 'admin',
        ]);

        $this->post('/login', ['nik' => '6171010101010099', 'password' => 'admin123'])
            ->assertRedirect('/admin/dashboard');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'login',
        ]);
    }

    /**
     * Endpoint stats menyertakan ringkasan multi-sesi untuk banner beranda.
     */
    public function test_stats_endpoint_includes_multi_session_summary(): void
    {
        $this->createVotingContext();

        // Dua sesi: satu sedang aktif untuk RT 02/RW 04, satu masih terjadwal.
        SesiPemilihan::factory()->dibuka()->untukWilayah('02', '04')->create();
        SesiPemilihan::factory()->untukWilayah('03', '04')->create();

        $this->actingAs($this->admin())
            ->getJson('/admin/dashboard/stats')
            ->assertOk()
            ->assertJsonStructure([
                'sesi_ringkasan' => ['total', 'aktif', 'terjadwal', 'ditutup', 'selesai', 'sesi_aktif'],
            ])
            ->assertJsonPath('sesi_ringkasan.total', 2)
            ->assertJsonPath('sesi_ringkasan.aktif', 1)
            ->assertJsonPath('sesi_ringkasan.terjadwal', 1);
    }

    /**
     * Banner beranda menampilkan ringkasan multi-sesi (bukan lagi switch status
     * global) dan menautkan ke halaman Kelola Pemilihan saat ada sesi.
     */
    public function test_beranda_banner_shows_multi_session_summary_instead_of_global_switch(): void
    {
        $this->createVotingContext();
        SesiPemilihan::factory()->dibuka()->untukWilayah('02', '04')->create();

        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            // Ringkasan multi-sesi tampil.
            ->assertSee('br-sesi-summary', false)
            ->assertSee('Kelola Sesi &amp; Jadwal', false)
            ->assertSee(route('admin.kelola-pemilihan'), false)
            // Form switch status global sudah tidak ada lagi di banner.
            ->assertDontSee('br-sesi-form', false);
    }

    /**
     * Bila belum ada sesi, banner tetap aman (fallback global) tanpa ringkasan.
     */
    public function test_beranda_banner_falls_back_when_no_session_exists(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('br-sesi-summary', false)
            ->assertSee('Kelola Sesi &amp; Jadwal', false);
    }

    /**
     * Panel Kendali Cepat: stats memuat daftar sesi_kendali (untuk render
     * panel per sesi) dan halaman menyediakan wadahnya.
     */
    public function test_stats_endpoint_includes_sesi_kendali_for_quick_panel(): void
    {
        SesiPemilihan::factory()->dibuka()->untukWilayah('02', '04')->create();

        $this->actingAs($this->admin())
            ->getJson('/admin/dashboard/stats')
            ->assertOk()
            ->assertJsonStructure([
                'sesi_kendali' => [['id', 'nama', 'wilayah', 'status', 'start_at_iso', 'end_at_iso']],
            ])
            ->assertJsonPath('sesi_kendali.0.status', 'dibuka');

        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('br-hero', false)
            ->assertSee('Kendali sesi pemilihan', false);
    }
}
