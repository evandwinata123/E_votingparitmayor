<?php

namespace Tests\Feature;

use App\Models\Kandidat;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KelolaWargaTest extends TestCase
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
        return User::factory()->create(['role' => 'warga', 'rt' => '01', 'rw' => '01']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/admin/kelola-warga');
        $response->assertRedirect('/login');
    }

    public function test_warga_cannot_access_kelola_warga(): void
    {
        $response = $this->actingAs($this->warga())->get('/admin/kelola-warga');
        $response->assertRedirect('/warga/dashboard');
    }

    public function test_admin_can_view_kelola_warga_page(): void
    {
        $warga1 = User::factory()->create([
            'name' => 'Budi Santoso',
            'nik' => '6171010101010001',
            'role' => 'warga',
            'rt' => '02',
            'rw' => '01',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get('/admin/kelola-warga');

        $response->assertOk()
            ->assertSee('Daftar Pemilih Tetap (DPT)')
            ->assertSee('Budi Santoso')
            ->assertSee('RT 02')
            ->assertSee('Terverifikasi')
            ->assertSee('Tambah warga')
            ->assertSee('Ekspor CSV')
            ->assertSee('Cetak DPT');
    }

    public function test_superadmin_can_view_kelola_warga_page(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/admin/kelola-warga');
        $response->assertOk()->assertSee('Daftar Pemilih Tetap (DPT)');
    }

    public function test_filter_and_search_warga(): void
    {
        $admin = $this->admin();

        $wargaA = User::factory()->create([
            'name' => 'Ahmad Dahlan',
            'nik' => '6171011111111111',
            'role' => 'warga',
            'rt' => '01',
            'rw' => '01',
            'verified_at' => now(),
        ]);

        $wargaB = User::factory()->create([
            'name' => 'Siti Aminah',
            'nik' => '6171012222222222',
            'role' => 'warga',
            'rt' => '05',
            'rw' => '02',
            'verified_at' => null,
        ]);

        // Search by name
        $response = $this->actingAs($admin)->get('/admin/kelola-warga?q=Ahmad');
        $response->assertOk()
            ->assertSee('Ahmad Dahlan')
            ->assertDontSee('Siti Aminah');

        // Filter by RT
        $response = $this->actingAs($admin)->get('/admin/kelola-warga?rt=05');
        $response->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Ahmad Dahlan');

        // Filter by verification status
        $response = $this->actingAs($admin)->get('/admin/kelola-warga?verifikasi=terverifikasi');
        $response->assertOk()
            ->assertSee('Ahmad Dahlan')
            ->assertDontSee('Siti Aminah');
    }

    public function test_admin_can_create_new_warga(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/kelola-warga', [
            'name' => 'Joko Widodo',
            'no_kk' => '6171018888880001',
            'nik' => '6171019999990001',
            'alamat' => 'Jl. Parit Mayor No. 10',
            'email' => 'joko@paritmayor.test',
            'rt' => '03',
            'rw' => '01',
            'password' => 'secret123',
            'verifikasi_langsung' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Joko Widodo',
            'no_kk' => '6171018888880001',
            'nik' => '6171019999990001',
            'alamat' => 'Jl. Parit Mayor No. 10',
            'email' => 'joko@paritmayor.test',
            'role' => 'warga',
            'rt' => '03',
            'rw' => '01',
        ]);

        $created = User::query()->where('nik', '6171019999990001')->first();
        $this->assertNotNull($created->verified_at);
        $this->assertTrue(Hash::check('secret123', $created->password));

        // Check activity log
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'tambah_warga',
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_cannot_create_warga_with_duplicate_nik(): void
    {
        $admin = $this->admin();
        User::factory()->create([
            'nik' => '6171019999990001',
            'role' => 'warga',
        ]);

        $response = $this->actingAs($admin)->post('/admin/kelola-warga', [
            'name' => 'Duplikat Warga',
            'no_kk' => '6171018888880001',
            'nik' => '6171019999990001',
            'alamat' => 'Jl. Parit Mayor No. 12',
            'email' => 'unique@paritmayor.test',
            'rt' => '03',
            'rw' => '01',
        ]);

        $response->assertSessionHasErrors(['nik']);
    }

    public function test_admin_cannot_create_warga_with_duplicate_no_kk(): void
    {
        $admin = $this->admin();
        User::factory()->create([
            'no_kk' => '6171018888880001',
            'role' => 'warga',
        ]);

        $response = $this->actingAs($admin)->post('/admin/kelola-warga', [
            'name' => 'Warga KK Sama',
            'no_kk' => '6171018888880001',
            'nik' => '6171019999990009',
            'alamat' => 'Jl. Parit Mayor No. 15',
            'email' => 'kksama@paritmayor.test',
            'rt' => '03',
            'rw' => '01',
        ]);

        $response->assertSessionHasErrors(['no_kk']);
    }

    public function test_admin_can_update_warga(): void
    {
        $admin = $this->admin();
        $warga = User::factory()->create([
            'name' => 'Nama Lama',
            'no_kk' => '6171017777770001',
            'nik' => '6171018888880001',
            'alamat' => 'Alamat Lama',
            'email' => 'lama@paritmayor.test',
            'role' => 'warga',
            'rt' => '01',
            'rw' => '01',
            'verified_at' => null,
        ]);

        $response = $this->actingAs($admin)->put("/admin/kelola-warga/{$warga->id}", [
            'name' => 'Nama Baru',
            'no_kk' => '6171017777770002',
            'nik' => '6171018888880001',
            'alamat' => 'Alamat Baru',
            'email' => 'baru@paritmayor.test',
            'rt' => '04',
            'rw' => '02',
            'status_verifikasi' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $warga->refresh();
        $this->assertSame('Nama Baru', $warga->name);
        $this->assertSame('6171017777770002', $warga->no_kk);
        $this->assertSame('Alamat Baru', $warga->alamat);
        $this->assertSame('baru@paritmayor.test', $warga->email);
        $this->assertSame('04', $warga->rt);
        $this->assertSame('02', $warga->rw);
        $this->assertNotNull($warga->verified_at);
    }

    public function test_admin_can_toggle_verifikasi_warga(): void
    {
        $admin = $this->admin();
        $warga = User::factory()->create([
            'role' => 'warga',
            'verified_at' => null,
        ]);

        // Toggle on
        $response = $this->actingAs($admin)->post("/admin/kelola-warga/{$warga->id}/toggle-verifikasi");
        $response->assertRedirect();
        $warga->refresh();
        $this->assertNotNull($warga->verified_at);

        // Toggle off
        $response = $this->actingAs($admin)->post("/admin/kelola-warga/{$warga->id}/toggle-verifikasi");
        $response->assertRedirect();
        $warga->refresh();
        $this->assertNull($warga->verified_at);
    }

    public function test_admin_can_reset_password_warga(): void
    {
        $admin = $this->admin();
        $warga = User::factory()->create([
            'role' => 'warga',
            'password' => Hash::make('customOldPassword123'),
        ]);

        $response = $this->actingAs($admin)->post("/admin/kelola-warga/{$warga->id}/reset-password", [
            'new_password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $warga->refresh();
        $this->assertTrue(Hash::check('password', $warga->password));
    }

    public function test_admin_can_delete_unvoted_warga(): void
    {
        $admin = $this->admin();
        $warga = User::factory()->create(['role' => 'warga']);

        $response = $this->actingAs($admin)->delete("/admin/kelola-warga/{$warga->id}");
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $warga->id]);
    }

    public function test_admin_cannot_accidentally_delete_voted_warga_without_force(): void
    {
        $admin = $this->admin();
        $kandidat = Kandidat::factory()->create();
        $warga = User::factory()->create(['role' => 'warga']);
        Vote::factory()->create(['user_id' => $warga->id, 'kandidat_id' => $kandidat->id]);

        $response = $this->actingAs($admin)->delete("/admin/kelola-warga/{$warga->id}");
        $response->assertRedirect();
        $response->assertSessionHas('error');

        // User should still exist
        $this->assertDatabaseHas('users', ['id' => $warga->id]);

        // Force delete works if confirmed
        $responseForce = $this->actingAs($admin)->delete("/admin/kelola-warga/{$warga->id}", ['force' => '1']);
        $responseForce->assertRedirect();
        $responseForce->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $warga->id]);
    }

    public function test_admin_can_export_dpt_to_csv(): void
    {
        $admin = $this->admin();
        User::factory()->count(3)->create(['role' => 'warga']);

        $response = $this->actingAs($admin)->get('/admin/kelola-warga/export');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=', (string) $response->headers->get('content-disposition'));
    }

    public function test_admin_can_perform_bulk_actions(): void
    {
        $admin = $this->admin();
        $warga1 = User::factory()->create(['role' => 'warga', 'verified_at' => null]);
        $warga2 = User::factory()->create(['role' => 'warga', 'verified_at' => null]);

        // Bulk verify
        $response = $this->actingAs($admin)->post('/admin/kelola-warga/bulk', [
            'action' => 'verifikasi',
            'ids' => [$warga1->id, $warga2->id],
        ]);

        $response->assertRedirect();
        $warga1->refresh();
        $warga2->refresh();
        $this->assertNotNull($warga1->verified_at);
        $this->assertNotNull($warga2->verified_at);

        // Bulk cancel verification
        $response = $this->actingAs($admin)->post('/admin/kelola-warga/bulk', [
            'action' => 'batal_verifikasi',
            'ids' => [$warga1->id, $warga2->id],
        ]);

        $response->assertRedirect();
        $warga1->refresh();
        $warga2->refresh();
        $this->assertNull($warga1->verified_at);
        $this->assertNull($warga2->verified_at);
    }

    public function test_admin_can_reset_warga_vote(): void
    {
        $admin = $this->admin();
        $kandidat = Kandidat::factory()->create();
        $warga = User::factory()->create(['role' => 'warga']);
        $vote = Vote::factory()->create(['user_id' => $warga->id, 'kandidat_id' => $kandidat->id]);

        $this->assertTrue($warga->hasVoted());

        $response = $this->actingAs($admin)->post("/admin/kelola-warga/{$warga->id}/reset-vote");
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertFalse($warga->fresh()->hasVoted());
        $this->assertDatabaseMissing('votes', ['id' => $vote->id]);

        // Activity log recorded
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'batalkan_voting',
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_can_bulk_reset_warga_votes(): void
    {
        $admin = $this->admin();
        $kandidat = Kandidat::factory()->create();
        $warga1 = User::factory()->create(['role' => 'warga']);
        $warga2 = User::factory()->create(['role' => 'warga']);
        Vote::factory()->create(['user_id' => $warga1->id, 'kandidat_id' => $kandidat->id]);
        Vote::factory()->create(['user_id' => $warga2->id, 'kandidat_id' => $kandidat->id]);

        $response = $this->actingAs($admin)->post('/admin/kelola-warga/bulk', [
            'action' => 'batal_voting',
            'ids' => [$warga1->id, $warga2->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertFalse($warga1->fresh()->hasVoted());
        $this->assertFalse($warga2->fresh()->hasVoted());
    }
}
