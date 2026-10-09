<?php

namespace Tests\Feature;

use App\Models\Kandidat;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasilVotingTest extends TestCase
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
        $response = $this->get('/admin/hasil-voting');
        $response->assertRedirect('/login');
    }

    public function test_warga_cannot_access_hasil_voting(): void
    {
        $response = $this->actingAs($this->warga())->get('/admin/hasil-voting');
        $response->assertRedirect('/warga/dashboard');
    }

    public function test_admin_and_superadmin_can_view_hasil_voting_page(): void
    {
        Setting::setValue('voting_status', 'dibuka');

        $k1 = Kandidat::factory()->create([
            'no_urut' => 1,
            'nama_ketua' => 'Ahmad Suhendra',
            'nama_wakil' => 'Bambang Kusuma',
        ]);

        $k2 = Kandidat::factory()->create([
            'no_urut' => 2,
            'nama_ketua' => 'Citra Dewi',
            'nama_wakil' => 'Doni Prasetyo',
        ]);

        $warga1 = User::factory()->create(['role' => 'warga', 'rt' => '01', 'rw' => '01']);
        $warga2 = User::factory()->create(['role' => 'warga', 'rt' => '02', 'rw' => '01']);

        Vote::factory()->create(['user_id' => $warga1->id, 'kandidat_id' => $k1->id]);

        $response = $this->actingAs($this->admin())->get('/admin/hasil-voting');
        $response->assertOk()
            ->assertSee('Hasil Perhitungan Suara')
            ->assertSee('Ahmad Suhendra')
            ->assertSee('Citra Dewi')
            ->assertSee('SHA-256 Ledger Hash Signature')
            ->assertSee('Tingkat Partisipasi')
            ->assertSee('Ekspor CSV')
            ->assertSee('Cetak Laporan');

        $superResponse = $this->actingAs($this->superAdmin())->get('/admin/hasil-voting');
        $superResponse->assertOk()->assertSee('Hasil Perhitungan Suara');
    }

    public function test_hasil_voting_calculates_winner_and_breakdown(): void
    {
        Setting::setValue('voting_status', 'selesai');

        $k1 = Kandidat::factory()->create([
            'no_urut' => 1,
            'nama_ketua' => 'Calon Unggul',
            'nama_wakil' => 'Wakil Unggul',
        ]);

        $k2 = Kandidat::factory()->create([
            'no_urut' => 2,
            'nama_ketua' => 'Calon Kedua',
            'nama_wakil' => 'Wakil Kedua',
        ]);

        $w1 = User::factory()->create(['role' => 'warga', 'rt' => '01', 'rw' => '01']);
        $w2 = User::factory()->create(['role' => 'warga', 'rt' => '01', 'rw' => '01']);
        $w3 = User::factory()->create(['role' => 'warga', 'rt' => '02', 'rw' => '02']);

        Vote::factory()->create(['user_id' => $w1->id, 'kandidat_id' => $k1->id]);
        Vote::factory()->create(['user_id' => $w2->id, 'kandidat_id' => $k1->id]);
        Vote::factory()->create(['user_id' => $w3->id, 'kandidat_id' => $k2->id]);

        $response = $this->actingAs($this->admin())->get('/admin/hasil-voting');
        $response->assertOk()
            ->assertSee('Pemenang Sah')
            ->assertSee('Calon Unggul');
    }

    public function test_hasil_voting_json_data_endpoint_returns_valid_structure(): void
    {
        $k1 = Kandidat::factory()->create(['no_urut' => 1]);
        $w1 = User::factory()->create(['role' => 'warga']);
        Vote::factory()->create(['user_id' => $w1->id, 'kandidat_id' => $k1->id]);

        $response = $this->actingAs($this->admin())->getJson('/admin/hasil-voting/data');

        $response->assertOk()
            ->assertJsonStructure([
                'session' => ['judul', 'status', 'status_label'],
                'summary' => ['total_dpt', 'total_suara_masuk', 'total_belum_memilih', 'turnout_percentage'],
                'kandidats',
                'breakdown_wilayah',
                'hourly_trend',
                'rekap_rw',
                'audit' => ['block_id', 'integrity_hash', 'algorithm', 'last_updated'],
            ]);
    }

    public function test_admin_can_export_hasil_voting_csv(): void
    {
        $k1 = Kandidat::factory()->create([
            'no_urut' => 1,
            'nama_ketua' => 'Ahmad Suhendra',
            'nama_wakil' => 'Bambang Kusuma',
        ]);

        $w1 = User::factory()->create(['role' => 'warga', 'rt' => '01', 'rw' => '01']);
        Vote::factory()->create(['user_id' => $w1->id, 'kandidat_id' => $k1->id]);

        $response = $this->actingAs($this->admin())->get('/admin/hasil-voting/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type') ?? '');
    }
}
