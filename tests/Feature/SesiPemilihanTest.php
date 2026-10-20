<?php

namespace Tests\Feature;

use App\Models\Kandidat;
use App\Models\SesiPemilihan;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SesiPemilihanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /**
     * Buat sesi "dibuka" yang sedang berlangsung untuk RT/RW tertentu.
     */
    private function sesiAktif(string $rt, string $rw, array $kandidatIds = []): SesiPemilihan
    {
        return SesiPemilihan::factory()->create([
            'nama' => "Ketua RT {$rt} / RW {$rw}",
            'rt' => $rt,
            'rw' => $rw,
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(6),
            'kandidat_ids' => $kandidatIds ?: null,
        ]);
    }

    public function test_admin_can_create_sesi_pemilihan(): void
    {
        $admin = $this->admin();
        $k1 = Kandidat::factory()->create();
        $k2 = Kandidat::factory()->create();

        $response = $this->actingAs($admin)->post('/admin/kelola-pemilihan/sesi', [
            'nama' => 'Ketua RT 01 / RW 02',
            'rt' => '01',
            'rw' => '02',
            'start_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'end_at' => now()->addDay()->addHours(6)->format('Y-m-d H:i:s'),
            'status' => 'scheduled',
            'kandidat_ids' => [$k1->id, $k2->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('sesi_pemilihan', [
            'nama' => 'Ketua RT 01 / RW 02',
            'rt' => '01',
            'rw' => '02',
            'status' => 'scheduled',
        ]);
    }

    public function test_admin_can_delete_sesi_pemilihan(): void
    {
        $admin = $this->admin();
        $sesi = SesiPemilihan::factory()->untukWilayah('01', '02')->create();

        $response = $this->actingAs($admin)->delete("/admin/kelola-pemilihan/sesi/{$sesi->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('sesi_pemilihan', ['id' => $sesi->id]);
    }

    public function test_warga_can_vote_in_their_rt_rw_session(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);
        $sesi = $this->sesiAktif('01', '02', [$k1->id]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($warga)->post('/warga/vote', ['kandidat_id' => $k1->id]);

        $response->assertRedirect();
        $this->assertDatabaseHas('votes', [
            'user_id' => $warga->id,
            'kandidat_id' => $k1->id,
            'sesi_pemilihan_id' => $sesi->id,
        ]);
    }

    public function test_warga_from_other_rt_rw_cannot_vote_in_session(): void
    {
        $k1 = Kandidat::factory()->create();
        // Sesi untuk RT 01 / RW 02 saja.
        $this->sesiAktif('01', '02', [$k1->id]);

        // Warga RT 05 / RW 09 — tidak tercakup sesi manapun yang aktif.
        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '05',
            'rw' => '09',
            'verified_at' => now(),
        ]);

        // Coblos harus ditolak (tidak ada sesi aktif & setting global default 'ditutup').
        $this->actingAs($warga)->post('/warga/vote', ['kandidat_id' => $k1->id]);
        $this->assertDatabaseMissing('votes', ['user_id' => $warga->id]);
    }

    public function test_warga_can_vote_once_per_but_not_twice_in_same_session(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);
        $k2 = Kandidat::factory()->create(['no_urut' => 2]);
        $sesi = $this->sesiAktif('01', '02', [$k1->id, $k2->id]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        // Suara pertama berhasil.
        $this->actingAs($warga)->post('/warga/vote', ['kandidat_id' => $k1->id]);
        $this->assertDatabaseHas('votes', [
            'user_id' => $warga->id,
            'sesi_pemilihan_id' => $sesi->id,
        ]);

        // Suara kedua ditolak: 1 warga 1 suara per sesi.
        $this->actingAs($warga)->post('/warga/vote', ['kandidat_id' => $k2->id]);
        $this->assertSame(1, Vote::where('user_id', $warga->id)->where('sesi_pemilihan_id', $sesi->id)->count());
    }

    public function test_hasil_voting_shows_recap_per_session(): void
    {
        $admin = $this->admin();
        $k1 = Kandidat::factory()->create(['no_urut' => 1, 'nama_ketua' => 'Calon Senin']);
        $k2 = Kandidat::factory()->create(['no_urut' => 2, 'nama_ketua' => 'Calon Selasa']);

        $sesiSenin = $this->sesiAktif('01', '02', [$k1->id]);
        $sesiSelasa = $this->sesiAktif('02', '02', [$k2->id]);

        $w1 = User::factory()->create(['role' => 'warga', 'rt' => '01', 'rw' => '02']);
        $w2 = User::factory()->create(['role' => 'warga', 'rt' => '02', 'rw' => '02']);

        Vote::create(['user_id' => $w1->id, 'kandidat_id' => $k1->id, 'sesi_pemilihan_id' => $sesiSenin->id]);
        Vote::create(['user_id' => $w2->id, 'kandidat_id' => $k2->id, 'sesi_pemilihan_id' => $sesiSelasa->id]);

        $response = $this->actingAs($admin)->getJson('/admin/hasil-voting/data');
        $response->assertOk()
            ->assertJsonStructure([
                'rekap_sesi' => [
                    '*' => ['nama', 'wilayah_label', 'suara_masuk', 'votes_per_kandidat', 'leading_kandidat_label'],
                ],
            ]);

        $rekapSesi = collect($response->json('rekap_sesi'));

        // Sesi RT 01 / RW 02: 1 suara, pemenangnya Calon Senin.
        $senin = $rekapSesi->firstWhere('id', $sesiSenin->id);
        $this->assertSame(1, $senin['suara_masuk']);
        $this->assertSame('RT 01 / RW 02', $senin['wilayah_label']);
        $this->assertStringContainsString('Calon Senin', $senin['leading_kandidat_label']);

        // Sesi RT 02 / RW 02: 1 suara, pemenangnya Calon Selasa.
        $selasa = $rekapSesi->firstWhere('id', $sesiSelasa->id);
        $this->assertSame(1, $selasa['suara_masuk']);
        $this->assertSame('RT 02 / RW 02', $selasa['wilayah_label']);
        $this->assertStringContainsString('Calon Selasa', $selasa['leading_kandidat_label']);
    }

    public function test_sesi_wilayah_label_and_matching(): void
    {
        $sesi = SesiPemilihan::factory()->untukWilayah('01', '02')->create();
        $this->assertSame('RT 01 / RW 02', $sesi->wilayah_label);

        // matchesRtRw dengan padding berbeda harus tetap cocok (01 vs 1).
        $this->assertTrue($sesi->matchesRtRw('1', '2'));
        $this->assertFalse($sesi->matchesRtRw('02', '02'));

        // Sesi seluruh kelurahan cocok untuk siapa saja.
        $umum = SesiPemilihan::factory()->create(['rt' => null, 'rw' => null]);
        $this->assertTrue($umum->matchesRtRw('05', '07'));
        $this->assertSame('Seluruh Kelurahan', $umum->wilayah_label);
    }

    public function test_admin_can_open_lock_and_extend_sesi(): void
    {
        $admin = $this->admin();
        $sesi = SesiPemilihan::factory()->create([
            'status' => 'scheduled',
            'start_at' => now()->addHour(),
            'end_at' => now()->addHours(3),
        ]);

        // 1. Admin buka sesi sekarang
        $responseOpen = $this->actingAs($admin)->post("/admin/kelola-pemilihan/sesi/{$sesi->id}/buka");
        $responseOpen->assertRedirect();
        $sesi->refresh();
        $this->assertSame('dibuka', $sesi->status);

        // 2. Admin kunci sesi
        $responseLock = $this->actingAs($admin)->post("/admin/kelola-pemilihan/sesi/{$sesi->id}/kunci");
        $responseLock->assertRedirect();
        $sesi->refresh();
        $this->assertSame('ditutup', $sesi->status);

        // 3. Admin perpanjang waktu sesi
        $oldEnd = $sesi->end_at->copy();
        $responseExtend = $this->actingAs($admin)->post("/admin/kelola-pemilihan/sesi/{$sesi->id}/perpanjang", [
            'minutes' => 60,
        ]);
        $responseExtend->assertRedirect();
        $sesi->refresh();
        $this->assertTrue($sesi->end_at->gt($oldEnd));
        $this->assertSame('dibuka', $sesi->status); // Otomatis dibuka kembali
    }

    public function test_warga_cannot_vote_before_admin_opens_scheduled_session(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);

        // Sesi terjadwal: waktu sudah masuk TAPI status masih 'scheduled'
        // (admin belum menekan Buka).
        SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan RT 01 / RW 02',
            'rt' => '01',
            'rw' => '02',
            'status' => 'scheduled',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(4),
            'kandidat_ids' => [$k1->id],
        ]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $this->actingAs($warga)
            ->postJson('/warga/vote', ['kandidat_id' => $k1->id])
            ->assertStatus(403);

        $this->assertDatabaseMissing('votes', ['user_id' => $warga->id]);
    }

    public function test_warga_cannot_vote_after_admin_stops_session(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);

        // Sesi masih dalam rentang waktu TAPI sudah 'ditutup' oleh admin.
        SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan RT 01 / RW 02',
            'rt' => '01',
            'rw' => '02',
            'status' => 'ditutup',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(4),
            'kandidat_ids' => [$k1->id],
        ]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $this->actingAs($warga)
            ->postJson('/warga/vote', ['kandidat_id' => $k1->id])
            ->assertStatus(403);

        $this->assertDatabaseMissing('votes', ['user_id' => $warga->id]);
    }

    public function test_warga_cannot_vote_after_admin_finishes_session(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);

        // Sesi 'selesai' walau waktu masih berjalan.
        SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan RT 01 / RW 02',
            'rt' => '01',
            'rw' => '02',
            'status' => 'selesai',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(4),
            'kandidat_ids' => [$k1->id],
        ]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $this->actingAs($warga)
            ->postJson('/warga/vote', ['kandidat_id' => $k1->id])
            ->assertStatus(403);

        $this->assertDatabaseMissing('votes', ['user_id' => $warga->id]);
    }

    public function test_warga_can_vote_only_while_session_is_open(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);
        $admin = $this->admin();

        $sesi = SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan RT 01 / RW 02',
            'rt' => '01',
            'rw' => '02',
            'status' => 'scheduled',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(4),
            'kandidat_ids' => [$k1->id],
        ]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        // 1. Sebelum dibuka: ditolak.
        $this->actingAs($warga)
            ->postJson('/warga/vote', ['kandidat_id' => $k1->id])
            ->assertStatus(403);

        // 2. Admin buka: berhasil.
        $this->actingAs($admin)->post("/admin/kelola-pemilihan/sesi/{$sesi->id}/buka");
        $this->assertSame('dibuka', $sesi->refresh()->status);

        $wargaLain = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);
        $this->actingAs($wargaLain)
            ->postJson('/warga/vote', ['kandidat_id' => $k1->id])
            ->assertOk();

        // 3. Admin hentikan (kunci): warga lain ditolak lagi.
        $this->actingAs($admin)->post("/admin/kelola-pemilihan/sesi/{$sesi->id}/kunci");
        $this->assertSame('ditutup', $sesi->refresh()->status);

        $wargaKetiga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);
        $this->actingAs($wargaKetiga)
            ->postJson('/warga/vote', ['kandidat_id' => $k1->id])
            ->assertStatus(403);

        $this->assertDatabaseMissing('votes', ['user_id' => $warga->id]);
        $this->assertDatabaseMissing('votes', ['user_id' => $wargaKetiga->id]);
    }

    public function test_warga_cannot_vote_for_candidate_from_different_rw_in_rw_level_session(): void
    {
        // Paslon dari RT 02 / RW 01
        $kandidatRt2 = Kandidat::factory()->create([
            'rt' => '02',
            'rw' => '01',
        ]);

        // Sesi level RW terbuka untuk RW 01
        $sesi = SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan RW 01',
            'rt' => null,
            'rw' => '01',
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(4),
            'kandidat_ids' => [$kandidatRt2->id],
        ]);

        // Warga dari RW LAIN (RT 01 / RW 02) mencoba memilih kandidat RW 01
        $wargaLainRw = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($wargaLainRw)->postJson('/warga/vote', [
            'kandidat_id' => $kandidatRt2->id,
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('votes', [
            'user_id' => $wargaLainRw->id,
            'kandidat_id' => $kandidatRt2->id,
        ]);
    }

    /**
     * Sesi level RW: warga boleh memilih calon ber-RW sama walau beda RT.
     * Kasus: sesi RW 02, calon di RT 03 & RT 04, warga RT 01 tetap bisa memilih.
     */
    public function test_warga_can_vote_cross_rt_in_rw_level_session(): void
    {
        $calonRt3 = Kandidat::factory()->create(['rt' => '03', 'rw' => '02', 'no_urut' => 1]);
        $calonRt4 = Kandidat::factory()->create(['rt' => '04', 'rw' => '02', 'no_urut' => 2]);

        $sesi = SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan RW 02',
            'rt' => null,
            'rw' => '02',
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(4),
            'kandidat_ids' => [$calonRt3->id, $calonRt4->id],
        ]);

        $wargaRt1 = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        // Warga RT 01 bisa memilih calon RT 03
        $this->actingAs($wargaRt1)
            ->postJson('/warga/vote', ['kandidat_id' => $calonRt3->id])
            ->assertOk();

        $this->assertDatabaseHas('votes', [
            'user_id' => $wargaRt1->id,
            'kandidat_id' => $calonRt3->id,
            'sesi_pemilihan_id' => $sesi->id,
        ]);
    }

    /**
     * Sesi level RW: dashboard warga menampilkan semua calon se-RW.
     */
    public function test_rw_level_session_shows_all_same_rw_candidates_to_any_rt(): void
    {
        $calonRt3 = Kandidat::factory()->create(['rt' => '03', 'rw' => '02', 'no_urut' => 1, 'nama_ketua' => 'Calon RT Tiga']);
        $calonRt4 = Kandidat::factory()->create(['rt' => '04', 'rw' => '02', 'no_urut' => 2, 'nama_ketua' => 'Calon RT Empat']);

        SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan RW 02',
            'rt' => null,
            'rw' => '02',
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(4),
        ]);

        $wargaRt1 = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $this->actingAs($wargaRt1)
            ->get('/warga/dashboard')
            ->assertOk()
            ->assertSee('Calon RT Tiga')
            ->assertSee('Calon RT Empat');
    }

    /**
     * Sesi level RT tetap kunci: warga beda RT tidak bisa memilih.
     */
    public function test_rt_level_session_still_locks_candidates_by_rt(): void
    {
        $kandidatRt2 = Kandidat::factory()->create(['rt' => '02', 'rw' => '01']);

        SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan RT 02 / RW 01',
            'rt' => '02',
            'rw' => '01',
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(4),
            'kandidat_ids' => [$kandidatRt2->id],
        ]);

        $wargaRt1 = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '01',
            'verified_at' => now(),
        ]);

        // Warga RT 01 tidak tercakup sesi RT 02 -> ditolak (tidak ada sesi aktif untuknya).
        $this->actingAs($wargaRt1)
            ->postJson('/warga/vote', ['kandidat_id' => $kandidatRt2->id])
            ->assertStatus(403);

        $this->assertDatabaseMissing('votes', ['user_id' => $wargaRt1->id]);
    }

    public function test_warga_can_vote_any_candidate_in_kelurahan_wide_election(): void
    {
        \App\Models\Setting::setValue('voting_status', 'dibuka');
        \App\Models\Setting::setValue('voting_target_scope', 'kelurahan');

        $kandidat = Kandidat::factory()->create([
            'rt' => '09',
            'rw' => '04',
        ]);

        // Warga RT 01 / RW 02
        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($warga)->postJson('/warga/vote', [
            'kandidat_id' => $kandidat->id,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('votes', [
            'user_id' => $warga->id,
            'kandidat_id' => $kandidat->id,
        ]);
    }

    /**
     * B4: bila sistem sudah multi-sesi TETAPI tidak ada sesi aktif untuk
     * wilayah warga, voting harus DITOLAK (bukan menghasilkan suara non-sesi
     * dengan sesi_pemilihan_id NULL yang tidak terhitung di rekapitulasi).
     */
    public function test_vote_is_rejected_when_multi_session_active_but_no_sesi_for_user(): void
    {
        // Sesi aktif hanya untuk RT 01 / RW 02.
        $this->sesiAktif('01', '02');

        $kandidat = Kandidat::factory()->create(['rt' => '01', 'rw' => '02']);

        // Warga dari wilayah LAIN (tidak tercakup sesi manapun).
        $wargaLain = User::factory()->create([
            'role' => 'warga',
            'rt' => '05',
            'rw' => '05',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($wargaLain)->postJson('/warga/vote', [
            'kandidat_id' => $kandidat->id,
        ]);

        // Ditolak dengan pesan jelas (bukan suara non-sesi yang 'lolos').
        $response->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->assertDatabaseMissing('votes', ['user_id' => $wargaLain->id]);
    }

    /**
     * Sebagai pembanding: warga yang wilayahnya tercakup sesi aktif tetap bisa
     * memilih dan suaranya terikat sesi (sesi_pemilihan_id terisi).
     */
    public function test_vote_succeeds_and_is_bound_to_sesi_when_active_sesi_covers_user(): void
    {
        $sesi = $this->sesiAktif('01', '02');
        $kandidat = Kandidat::factory()->create(['rt' => '01', 'rw' => '02']);

        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($warga)->postJson('/warga/vote', [
            'kandidat_id' => $kandidat->id,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('votes', [
            'user_id' => $warga->id,
            'kandidat_id' => $kandidat->id,
            'sesi_pemilihan_id' => $sesi->id,
        ]);
    }

    /**
     * Admin dapat membuat sesi "Pemilihan Kelurahan" (tanpa batas RT/RW).
     * Sesi tersimpan dengan rt & rw NULL sehingga semua warga tercakup.
     */
    public function test_admin_can_create_kelurahan_wide_sesi(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/kelola-pemilihan/sesi', [
            'nama' => 'Pemilihan Tingkat Kelurahan Parit Mayor',
            'rt' => '',
            'rw' => '',
            'start_at' => now()->format('Y-m-d\TH:i'),
            'end_at' => now()->addHours(4)->format('Y-m-d\TH:i'),
            'status' => 'scheduled',
            'kandidat_ids' => [],
        ]);

        $response->assertRedirect('/admin/kelola-pemilihan');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sesi_pemilihan', [
            'nama' => 'Pemilihan Tingkat Kelurahan Parit Mayor',
            'rt' => null,
            'rw' => null,
        ]);
    }

    /**
     * Halaman Kelola Pemilihan menampilkan tile "Pemilihan Kelurahan" di
     * samping tile "Khusus RW", dan helper edit mengirim scope_type=kelurahan
     * untuk sesi tanpa batas wilayah.
     */
    public function test_manage_election_page_shows_kelurahan_scope_tile(): void
    {
        // Sesi kelurahan-wide (rt & rw kosong) untuk menguji helper edit.
        SesiPemilihan::factory()->create(['rt' => null, 'rw' => null]);

        $this->actingAs($this->admin())
            ->get('/admin/kelola-pemilihan')
            ->assertOk()
            // Tile tersedia di form tambah & edit.
            ->assertSee('Pemilihan Kelurahan')
            ->assertSee('value="kelurahan"', false)
            // Helper edit: sesi tanpa rt/rw dikirim sebagai scope 'kelurahan'.
            ->assertSee('&quot;scope_type&quot;:&quot;kelurahan&quot;', false);
    }

    /**
     * Pemilihan Kelurahan: SEMUA warga boleh memilih calon dari RT/RW mana pun
     * dan suaranya terikat sesi (bukan suara non-sesi).
     */
    public function test_kelurahan_wide_sesi_allows_any_warga_to_vote_any_candidate(): void
    {
        $sesi = SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan Tingkat Kelurahan',
            'rt' => null,
            'rw' => null,
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(6),
        ]);

        // Calon dari RT 09 / RW 09 — berbeda jauh dari warga.
        $kandidat = Kandidat::factory()->create([
            'rt' => '09',
            'rw' => '09',
            'nama_ketua' => 'Ketua Kelurahan A',
            'nama_wakil' => 'Wakil Kelurahan A',
        ]);

        // Warga RT 01 / RW 02.
        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($warga)->postJson('/warga/vote', [
            'kandidat_id' => $kandidat->id,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('votes', [
            'user_id' => $warga->id,
            'kandidat_id' => $kandidat->id,
            'sesi_pemilihan_id' => $sesi->id,
        ]);
    }

    /**
     * Pemilihan Kelurahan: warga MELIHAT seluruh calon (termasuk calon dari
     * wilayah lain) di dashboardnya.
     */
    public function test_kelurahan_wide_sesi_shows_all_candidates_to_warga(): void
    {
        SesiPemilihan::factory()->create([
            'nama' => 'Pemilihan Tingkat Kelurahan',
            'rt' => null,
            'rw' => null,
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(6),
        ]);

        Kandidat::factory()->create([
            'no_urut' => 1,
            'rt' => '09',
            'rw' => '09',
            'nama_ketua' => 'Ketua Kelurahan A',
            'nama_wakil' => 'Wakil Kelurahan A',
        ]);
        Kandidat::factory()->create([
            'no_urut' => 2,
            'rt' => '05',
            'rw' => '03',
            'nama_ketua' => 'Ketua Kelurahan B',
            'nama_wakil' => 'Wakil Kelurahan B',
        ]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '01',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $this->actingAs($warga)
            ->get('/warga/dashboard?tab=voting')
            ->assertOk()
            ->assertSee('Ketua Kelurahan A')
            ->assertSee('Ketua Kelurahan B');
    }

    /**
     * Endpoint realtime sesi-status (panel kendali cepat) mengembalikan
     * struktur lengkap: jadwal, status terkini, dan detik tersisa.
     */
    public function test_sesi_statuses_endpoint_returns_realtime_payload(): void
    {
        // Tamu tidak boleh mengakses.
        $this->get('/admin/kelola-pemilihan/sesi-status')->assertRedirect('/login');

        SesiPemilihan::factory()->untukWilayah('01', '02')->create([
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(3),
        ]);

        $this->actingAs($this->admin())
            ->getJson('/admin/kelola-pemilihan/sesi-status')
            ->assertOk()
            ->assertJsonStructure([
                'server_now_iso',
                'sesi' => [[
                    'id', 'nama', 'wilayah_label', 'status', 'status_label',
                    'start_at_iso', 'end_at_iso', 'seconds_to_start', 'seconds_to_end',
                ]],
            ])
            ->assertJsonPath('sesi.0.status', 'dibuka');
    }

    /**
     * Panel kendali cepat: ketiga aksi (buka / tutup sementara / tutup)
     * mengembalikan JSON untuk request AJAX dan benar-benar mengubah status.
     */
    public function test_sesi_actions_return_json_for_quick_control_panel(): void
    {
        $sesi = SesiPemilihan::factory()->create([
            'start_at' => now()->addHour(),
            'end_at' => now()->addHours(5),
        ]);

        // 1. Buka (dari terjadwal).
        $this->actingAs($this->admin())
            ->postJson("/admin/kelola-pemilihan/sesi/{$sesi->id}/buka")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'dibuka');
        $this->assertSame('dibuka', $sesi->fresh()->status);

        // 2. Tutup sementara.
        $this->actingAs($this->admin())
            ->postJson("/admin/kelola-pemilihan/sesi/{$sesi->id}/kunci")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'ditutup');
        $this->assertSame('ditutup', $sesi->fresh()->status);

        // 3. Tutup final (selesai) — termasuk permintaan ulang idempoten.
        $this->actingAs($this->admin())
            ->postJson("/admin/kelola-pemilihan/sesi/{$sesi->id}/selesai")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'selesai');
        $this->assertSame('selesai', $sesi->fresh()->status);

        $this->actingAs($this->admin())
            ->postJson("/admin/kelola-pemilihan/sesi/{$sesi->id}/selesai")
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    /**
     * Halaman Kelola Pemilihan menampilkan Panel Kendali Cepat berisi kartu
     * sesi dengan jam realtime dan tombol aksi sesuai status.
     */
    public function test_manage_election_page_shows_quick_control_panel(): void
    {
        // Sesi berlangsung => panel tampil + tombol Tutup Sementara & Tutup.
        $sesi = $this->sesiAktif('01', '02');

        $this->actingAs($this->admin())
            ->get('/admin/kelola-pemilihan')
            ->assertOk()
            ->assertSee('panel-kendali-cepat', false)
            ->assertSee('data-kesi-clock', false)
            ->assertSee('data-kesi-act="lock"', false)
            ->assertSee('data-kesi-act="finish"', false)
            ->assertSee('data-kesi-id="'.$sesi->id.'"', false)
            ->assertDontSee('data-kesi-act="open"', false);
    }

    /**
     * Saat admin belum menambahkan sesi sama sekali, dashboard warga menampilkan
     * pesan ramah menunggu jadwal, BUKAN pesan error "berada di luar cakupan pemilih".
     */
    public function test_warga_dashboard_shows_friendly_message_when_no_session_added_at_all(): void
    {
        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '05',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $this->actingAs($warga)
            ->get('/warga/dashboard')
            ->assertOk()
            ->assertDontSee('berada di luar cakupan pemilih')
            ->assertSee('Jadwal Pemilihan Belum Tersedia')
            ->assertSee('Panitia pemilihan belum menambahkan jadwal sesi untuk wilayah Anda')
            ->assertSee('Menunggu Sesi');
    }

    /**
     * Saat admin sudah menjadwalkan sesi untuk RT lain tapi belum untuk wilayah warga ini,
     * dashboard warga tidak boleh menampilkan error "berada di luar cakupan pemilih".
     */
    public function test_warga_dashboard_shows_friendly_message_when_admin_scheduled_sessions_for_other_rt_rw_only(): void
    {
        // Admin membuat sesi untuk RT 01 / RW 01
        SesiPemilihan::factory()->untukWilayah('01', '01')->create([
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(2),
        ]);

        // Warga berada di RT 03 / RW 02 (belum ada jadwal sesi untuk RT 03 / RW 02)
        $warga = User::factory()->create([
            'role' => 'warga',
            'rt' => '03',
            'rw' => '02',
            'verified_at' => now(),
        ]);

        $this->actingAs($warga)
            ->get('/warga/dashboard')
            ->assertOk()
            ->assertDontSee('berada di luar cakupan pemilih')
            ->assertSee('Jadwal Pemilihan Belum Tersedia')
            ->assertSee('Panitia pemilihan belum menambahkan jadwal sesi untuk wilayah Anda')
            ->assertSee('Menunggu Sesi');
    }
}



