<?php

namespace Tests\Feature;

use App\Models\Kandidat;
use App\Models\SesiPemilihan;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemenangPerRtTest extends TestCase
{
    use RefreshDatabase;

    private function warga(string $rt, string $rw): User
    {
        return User::factory()->create([
            'role' => 'warga',
            'rt' => $rt,
            'rw' => $rw,
            'verified_at' => now()->subHour(),
        ]);
    }

    private function kandidat(string $ketua, int $noUrut = 1): Kandidat
    {
        return Kandidat::factory()->create([
            'no_urut' => $noUrut,
            'nama_ketua' => $ketua,
            'nama_wakil' => 'Wakil '.$ketua,
        ]);
    }

    /**
     * Sesi selesai menghasilkan 1 pemenang per wilayah, tampil di halaman hasil warga.
     */
    public function test_finished_session_shows_winner_per_rt_on_hasil_page(): void
    {
        $k1 = $this->kandidat('Pemenang RT01', 1);
        $k2 = $this->kandidat('Kalah RT01', 2);

        $sesi = SesiPemilihan::factory()->untukWilayah('01', '02')->create(['status' => 'selesai']);

        // 3 suara untuk k1, 1 suara untuk k2 di sesi tersebut.
        foreach ([$k1->id, $k1->id, $k1->id, $k2->id] as $i => $kid) {
            $w = $this->warga('01', '02');
            Vote::factory()->create(['user_id' => $w->id, 'kandidat_id' => $kid, 'sesi_pemilihan_id' => $sesi->id]);
        }

        $viewer = $this->warga('01', '02');

        $this->actingAs($viewer)
            ->get('/warga/dashboard?tab=hasil')
            ->assertOk()
            ->assertSee('Pemenang Resmi per Wilayah')
            ->assertSee('RT 01 / RW 02')
            ->assertSee('Pemenang RT01')
            ->assertSee('Menang dengan 3 dari 4 suara');
    }

    /**
     * Sesi yang masih berjalan (bukan 'selesai') tidak ikut ditampilkan.
     */
    public function test_running_session_is_not_listed_as_finished_winner(): void
    {
        $k1 = $this->kandidat('Belum Final', 1);
        $sesi = SesiPemilihan::factory()->untukWilayah('02', '02')->dibuka()->create();
        $w = $this->warga('02', '02');
        Vote::factory()->create(['user_id' => $w->id, 'kandidat_id' => $k1->id, 'sesi_pemilihan_id' => $sesi->id]);

        $viewer = $this->warga('02', '02');

        $this->actingAs($viewer)
            ->get('/warga/dashboard?tab=hasil')
            ->assertOk()
            ->assertDontSee('Pemenang Resmi per Wilayah');
    }

    /**
     * Hasil seri ditandai "Hasil Imbang" tanpa pemenang tunggal.
     */
    public function test_tie_is_flagged_as_imbang(): void
    {
        $k1 = $this->kandidat('Kandidat A', 1);
        $k2 = $this->kandidat('Kandidat B', 2);

        $sesi = SesiPemilihan::factory()->untukWilayah('03', '02')->create(['status' => 'selesai']);

        foreach ([$k1->id, $k2->id] as $kid) {
            $w = $this->warga('03', '02');
            Vote::factory()->create(['user_id' => $w->id, 'kandidat_id' => $kid, 'sesi_pemilihan_id' => $sesi->id]);
        }

        // Logika imbang: tidak ada pemenang tunggal, ditandai 'imbang'.
        $hasil = \App\Http\Controllers\DashboardController::pemenangPerRt();
        $this->assertCount(1, $hasil);
        $this->assertTrue($hasil[0]['imbang']);
        $this->assertNull($hasil[0]['pemenang_id']);
        $this->assertSame(2, $hasil[0]['total_suara']);

        // Kartu di halaman hasil menampilkan label "Hasil Imbang".
        $viewer = $this->warga('03', '02');

        $this->actingAs($viewer)
            ->get('/warga/dashboard?tab=hasil')
            ->assertOk()
            ->assertSee('Hasil Imbang');
    }

    /**
     * Dua sesi selesai di RT berbeda => dua kartu pemenang berbeda.
     */
    public function test_multiple_finished_sessions_show_multiple_winners(): void
    {
        $k1 = $this->kandidat('Juara RW02', 1);

        $sesiRt1 = SesiPemilihan::factory()->untukWilayah('01', '02')->create(['status' => 'selesai']);
        $sesiRt2 = SesiPemilihan::factory()->untukWilayah('02', '02')->create(['status' => 'selesai']);

        $w1 = $this->warga('01', '02');
        Vote::factory()->create(['user_id' => $w1->id, 'kandidat_id' => $k1->id, 'sesi_pemilihan_id' => $sesiRt1->id]);
        $w2 = $this->warga('02', '02');
        Vote::factory()->create(['user_id' => $w2->id, 'kandidat_id' => $k1->id, 'sesi_pemilihan_id' => $sesiRt2->id]);

        $viewer = $this->warga('01', '02');

        $this->actingAs($viewer)
            ->get('/warga/dashboard?tab=hasil')
            ->assertOk()
            ->assertSee('Pemenang Resmi per Wilayah')
            ->assertSee('RT 01 / RW 02')
            ->assertSee('RT 02 / RW 02');
    }
}
