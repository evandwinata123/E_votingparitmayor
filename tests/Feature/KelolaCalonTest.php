<?php

namespace Tests\Feature;

use App\Models\Kandidat;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KelolaCalonTest extends TestCase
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
        $response = $this->get('/admin/kelola-calon');
        $response->assertRedirect('/login');
    }

    public function test_warga_cannot_access_kelola_calon(): void
    {
        $response = $this->actingAs($this->warga())->get('/admin/kelola-calon');
        $response->assertRedirect('/warga/dashboard');
    }

    public function test_admin_can_view_kelola_calon_page(): void
    {
        Kandidat::factory()->create([
            'no_urut' => 1,
            'nama_ketua' => 'Calon Ketua Satu',
            'nama_wakil' => 'Calon Wakil Satu',
            'visi_misi' => 'Mewujudkan kelurahan maju dan transparan.',
        ]);

        $response = $this->actingAs($this->admin())->get('/admin/kelola-calon');

        $response->assertOk()
            ->assertSee('Manajemen Pasangan Calon')
            ->assertSee('Calon Ketua Satu')
            ->assertSee('Calon Wakil Satu')
            ->assertSee('Tambah paslon');
    }

    public function test_superadmin_can_view_kelola_calon_page(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/admin/kelola-calon');

        $response->assertOk()
            ->assertSee('Manajemen Pasangan Calon');
    }

    public function test_admin_can_create_new_kandidat(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/kelola-calon', [
            'no_urut' => 1,
            'nama_ketua' => 'Ahmad Fauzi, S.Kom',
            'nama_wakil' => 'Siti Rahmawati, S.E',
            'visi_misi' => 'Visi misi digitalisasi kelurahan.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('kandidat', [
            'no_urut' => 1,
            'nama_ketua' => 'Ahmad Fauzi, S.Kom',
            'nama_wakil' => 'Siti Rahmawati, S.E',
            'visi_misi' => 'Visi misi digitalisasi kelurahan.',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'tambah_calon',
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_can_create_kandidat_with_duplicate_no_urut(): void
    {
        // Aturan terkini: nomor urut paslon BOLEH sama antar pasangan calon.
        $admin = $this->admin();
        Kandidat::factory()->create(['no_urut' => 1]);

        $response = $this->actingAs($admin)->post('/admin/kelola-calon', [
            'no_urut' => 1,
            'nama_ketua' => 'Ketua Lain',
            'nama_wakil' => 'Wakil Lain',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame(2, \App\Models\Kandidat::where('no_urut', 1)->count());
    }

    public function test_admin_can_update_kandidat(): void
    {
        $admin = $this->admin();
        $kandidat = Kandidat::factory()->create([
            'no_urut' => 2,
            'nama_ketua' => 'Nama Lama',
            'nama_wakil' => 'Wakil Lama',
        ]);

        $response = $this->actingAs($admin)->put("/admin/kelola-calon/{$kandidat->id}", [
            'no_urut' => 2,
            'nama_ketua' => 'Nama Baru',
            'nama_wakil' => 'Wakil Baru',
            'visi_misi' => 'Visi misi baru yang diperbarui.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $kandidat->refresh();
        $this->assertSame('Nama Baru', $kandidat->nama_ketua);
        $this->assertSame('Wakil Baru', $kandidat->nama_wakil);
        $this->assertSame('Visi misi baru yang diperbarui.', $kandidat->visi_misi);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'ubah_calon',
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_can_upload_and_replace_kandidat_photo(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $photo = UploadedFile::fake()->image('paslon.jpg');

        $response = $this->actingAs($admin)->post('/admin/kelola-calon', [
            'no_urut' => 5,
            'nama_ketua' => 'Ketua Foto',
            'nama_wakil' => 'Wakil Foto',
            'foto' => $photo,
        ]);

        $response->assertRedirect();
        $kandidat = Kandidat::query()->where('no_urut', 5)->first();
        $this->assertNotNull($kandidat->foto);
        Storage::disk('public')->assertExists($kandidat->foto);

        // Replace photo
        $newPhoto = UploadedFile::fake()->image('paslon-baru.png');
        $responseUpdate = $this->actingAs($admin)->put("/admin/kelola-calon/{$kandidat->id}", [
            'no_urut' => 5,
            'nama_ketua' => 'Ketua Foto',
            'nama_wakil' => 'Wakil Foto',
            'foto' => $newPhoto,
        ]);

        $responseUpdate->assertRedirect();
        $kandidat->refresh();
        Storage::disk('public')->assertExists($kandidat->foto);
    }

    public function test_admin_can_delete_unvoted_kandidat(): void
    {
        $admin = $this->admin();
        $kandidat = Kandidat::factory()->create();

        $response = $this->actingAs($admin)->delete("/admin/kelola-calon/{$kandidat->id}");
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('kandidat', ['id' => $kandidat->id]);
    }

    public function test_admin_cannot_accidentally_delete_voted_kandidat_without_force(): void
    {
        $admin = $this->admin();
        $kandidat = Kandidat::factory()->create();
        $warga = User::factory()->create(['role' => 'warga']);
        Vote::factory()->create(['user_id' => $warga->id, 'kandidat_id' => $kandidat->id]);

        $response = $this->actingAs($admin)->delete("/admin/kelola-calon/{$kandidat->id}");
        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('kandidat', ['id' => $kandidat->id]);

        // Force delete
        $responseForce = $this->actingAs($admin)->delete("/admin/kelola-calon/{$kandidat->id}", ['force' => '1']);
        $responseForce->assertRedirect();
        $responseForce->assertSessionHas('success');
        $this->assertDatabaseMissing('kandidat', ['id' => $kandidat->id]);
    }
}
