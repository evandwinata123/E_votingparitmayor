<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WargaDataHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PanitiaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function panitia(array $attributes = []): User
    {
        return User::factory()->create([
            'role' => 'panitia',
            'rt' => '001',
            'rw' => '002',
            ...$attributes,
        ]);
    }

    private function warga(array $attributes = []): User
    {
        return User::factory()->create([
            'role' => 'warga',
            'rt' => '001',
            'rw' => '002',
            'nik' => fake()->unique()->numerify('617101##########'),
            'no_kk' => fake()->unique()->numerify('617101##########'),
            ...$attributes,
        ]);
    }

    public function test_admin_can_create_a_panitia_account_with_a_normalized_area(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.panitia.store'), [
                'name' => 'Panitia RT Satu',
                'nik' => '6171010101010011',
                'email' => 'panitia01@paritmayor.test',
                'rt' => '1',
                'rw' => '2',
                'password' => 'panitia-rahasia',
                'password_confirmation' => 'panitia-rahasia',
            ])
            ->assertRedirect(route('admin.panitia.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'panitia01@paritmayor.test',
            'role' => 'panitia',
            'rt' => '001',
            'rw' => '002',
            'kelurahan' => 'Parit Mayor',
        ]);
        $this->assertTrue(Hash::check('panitia-rahasia', User::query()->where('email', 'panitia01@paritmayor.test')->value('password')));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'tambah_panitia',
        ]);
    }

    public function test_panitia_can_login_with_email_but_not_with_nik(): void
    {
        $panitia = $this->panitia([
            'nik' => '6171010101010012',
            'email' => 'panitia-login@paritmayor.test',
            'password' => Hash::make('panitia-rahasia'),
        ]);

        $this->post(route('login.store'), [
            'login' => $panitia->nik,
            'password' => 'panitia-rahasia',
        ])->assertRedirectBackWithErrors(['login']);

        $this->assertGuest();

        $this->post(route('login.store'), [
            'login' => 'PANITIA-LOGIN@PARITMAYOR.TEST',
            'password' => 'panitia-rahasia',
        ])->assertRedirect('/panitia/dashboard');

        $this->assertAuthenticatedAs($panitia);
    }

    public function test_panitia_dashboard_and_list_show_only_the_assigned_rt_and_rw(): void
    {
        $panitia = $this->panitia();
        $assignedResident = $this->warga([
            'name' => 'Warga Wilayah',
            'rt' => '01',
            'rw' => '02',
            'no_kk' => '6171010101011001',
            'alamat' => 'Jalan RT',
        ]);
        $otherRt = $this->warga([
            'name' => 'Warga RT Lain',
            'nik' => '6171010101010021',
            'no_kk' => '6171010101011021',
            'rt' => '002',
            'rw' => '002',
        ]);
        $otherRw = $this->warga([
            'name' => 'Warga RW Lain',
            'nik' => '6171010101010022',
            'no_kk' => '6171010101011022',
            'rt' => '001',
            'rw' => '003',
        ]);

        $this->actingAs($panitia)
            ->get(route('panitia.dashboard'))
            ->assertOk()
            ->assertSee('RT 001 / RW 002')
            ->assertSee('Total warga')
            ->assertSee('1 dari 1 warga')
            ->assertDontSee($otherRt->name)
            ->assertDontSee($otherRw->name);

        $this->get(route('panitia.warga.index'))
            ->assertOk()
            ->assertSee($assignedResident->name)
            ->assertDontSee($otherRt->name)
            ->assertDontSee($otherRw->name);
    }

    public function test_panitia_can_filter_assigned_residents_by_name_and_data_status(): void
    {
        $panitia = $this->panitia();
        $complete = $this->warga([
            'name' => 'Data Sudah Lengkap',
            'nik' => '6171010101010031',
            'no_kk' => '6171010101011031',
            'alamat' => 'Jalan Lengkap',
        ]);
        $incomplete = $this->warga([
            'name' => 'Data Belum Lengkap',
            'nik' => '6171010101010032',
            'no_kk' => null,
            'alamat' => null,
        ]);

        $this->actingAs($panitia)
            ->get(route('panitia.warga.index', ['q' => 'Data Sudah', 'pendataan' => 'sudah']))
            ->assertSee($complete->name)
            ->assertDontSee($incomplete->name);

        $this->get(route('panitia.warga.index', ['q' => $incomplete->nik, 'pendataan' => 'belum']))
            ->assertSee($incomplete->name)
            ->assertDontSee($complete->name);
    }

    public function test_panitia_can_create_and_update_residents_without_changing_their_assigned_area(): void
    {
        $panitia = $this->panitia();

        $this->actingAs($panitia)
            ->post(route('panitia.warga.store'), [
                'nik' => '6171010101010041',
                'no_kk' => '6171010101011041',
                'name' => 'Warga Baru',
                'alamat' => 'Jalan Parit Mayor',
                'status_warga' => 'aktif',
                'password' => 'warga-rahasia',
                'password_confirmation' => 'warga-rahasia',
                'rt' => '009',
                'rw' => '009',
                'kelurahan' => 'Kelurahan Lain',
                'role' => 'admin',
                'status_verifikasi' => 'terverifikasi',
            ])
            ->assertRedirect();

        $warga = User::query()->where('nik', '6171010101010041')->firstOrFail();
        $this->assertSame('warga', $warga->role);
        $this->assertSame('001', $warga->rt);
        $this->assertSame('002', $warga->rw);
        $this->assertSame('Parit Mayor', $warga->kelurahan);
        $this->assertSame('menunggu_verifikasi', $warga->status_verifikasi);
        $this->assertNull($warga->verified_at);
        $this->assertTrue(Hash::check('warga-rahasia', $warga->password));
        $this->assertDatabaseHas('warga_data_histories', [
            'warga_id' => $warga->id,
            'actor_id' => $panitia->id,
            'action' => 'dibuat',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $panitia->id,
            'action' => 'tambah_warga_panitia',
        ]);

        $this->put(route('panitia.warga.update', $warga->id), [
            'nik' => '6171010101010041',
            'no_kk' => '6171010101011041',
            'name' => 'Warga Diperbarui',
            'alamat' => 'Alamat Diperbarui',
            'status_warga' => 'aktif',
            'rt' => '010',
            'rw' => '010',
            'kelurahan' => 'Wilayah Lain',
            'role' => 'panitia',
        ])->assertRedirect(route('panitia.warga.show', $warga->id));

        $this->assertSame('warga', $warga->refresh()->role);
        $this->assertSame('001', $warga->rt);
        $this->assertSame('002', $warga->rw);
        $this->assertSame('Parit Mayor', $warga->kelurahan);
        $this->assertSame('menunggu_verifikasi', $warga->status_verifikasi);
        $this->assertNull($warga->verified_at);
        $this->assertDatabaseHas('warga_data_histories', [
            'warga_id' => $warga->id,
            'action' => 'diperbarui',
        ]);
    }

    public function test_panitia_cannot_access_another_area_residents_by_id(): void
    {
        $panitia = $this->panitia();
        $otherAreaResident = $this->warga([
            'nik' => '6171010101010051',
            'no_kk' => '6171010101011051',
            'rt' => '002',
        ]);

        $this->actingAs($panitia)
            ->get(route('panitia.warga.show', $otherAreaResident->id))
            ->assertNotFound();

        $this->get(route('panitia.warga.edit', $otherAreaResident->id))
            ->assertNotFound();

        $this->put(route('panitia.warga.update', $otherAreaResident->id), [
            'nik' => $otherAreaResident->nik,
            'name' => 'Tidak boleh berubah',
            'status_warga' => 'aktif',
        ])->assertNotFound();

        $this->post(route('panitia.warga.verify', $otherAreaResident->id), [
            'status_verifikasi' => 'terverifikasi',
        ])->assertNotFound();

        $this->delete(route('panitia.warga.destroy', $otherAreaResident->id))
            ->assertNotFound();

        $this->assertSame('warga', $otherAreaResident->refresh()->role);
        $this->assertNotSame('Tidak boleh berubah', $otherAreaResident->name);
        $this->assertDatabaseCount('warga_data_histories', 0);
    }

    public function test_panitia_submission_rejects_invalid_and_duplicate_nik(): void
    {
        $panitia = $this->panitia();
        $existing = $this->warga(['nik' => '6171010101010061']);

        $this->actingAs($panitia)
            ->post(route('panitia.warga.store'), [
                'nik' => '123',
                'name' => 'NIK Tidak Valid',
                'status_warga' => 'aktif',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
            ])
            ->assertSessionHasErrors('nik');

        $this->post(route('panitia.warga.store'), [
            'nik' => $existing->nik,
            'name' => 'NIK Duplikat',
            'status_warga' => 'aktif',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
        ])->assertSessionHasErrors('nik');

        $this->assertDatabaseMissing('users', ['name' => 'NIK Tidak Valid']);
        $this->assertDatabaseMissing('users', ['name' => 'NIK Duplikat']);
    }

    public function test_panitia_verification_requires_a_revision_note_and_syncs_voting_verification(): void
    {
        $panitia = $this->panitia();
        $warga = $this->warga(['status_verifikasi' => 'menunggu_verifikasi', 'verified_at' => null]);

        $this->actingAs($panitia)
            ->post(route('panitia.warga.verify', $warga->id), [
                'status_verifikasi' => 'perlu_diperbaiki',
            ])
            ->assertSessionHasErrors('catatan_verifikasi');

        $this->post(route('panitia.warga.verify', $warga->id), [
            'status_verifikasi' => 'terverifikasi',
        ])->assertRedirect(route('panitia.warga.show', $warga->id));

        $this->assertSame('terverifikasi', $warga->refresh()->status_verifikasi);
        $this->assertNotNull($warga->verified_at);

        $this->post(route('panitia.warga.verify', $warga->id), [
            'status_verifikasi' => 'perlu_diperbaiki',
            'catatan_verifikasi' => 'Periksa kembali alamat.',
        ])->assertRedirect(route('panitia.warga.show', $warga->id));

        $this->assertSame('perlu_diperbaiki', $warga->refresh()->status_verifikasi);
        $this->assertNull($warga->verified_at);
        $this->assertSame('Periksa kembali alamat.', $warga->catatan_verifikasi);
        $this->assertSame(2, WargaDataHistory::query()->where('warga_id', $warga->id)->where('action', 'verifikasi')->count());
    }

    public function test_panitia_report_csv_contains_only_their_area_and_escapes_formula_values(): void
    {
        $panitia = $this->panitia();
        $this->warga([
            'name' => '=1+1',
            'nik' => '6171010101010081',
            'no_kk' => '6171010101011081',
        ]);
        $outside = $this->warga([
            'name' => 'Warga Wilayah Lain',
            'nik' => '6171010101010082',
            'no_kk' => '6171010101011082',
            'rt' => '002',
        ]);

        $this->actingAs($panitia)
            ->get(route('panitia.report'))
            ->assertOk()
            ->assertSee('Laporan pendataan')
            ->assertSee('Status verifikasi');

        $response = $this->get(route('panitia.report.export'))->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Laporan Pendataan Warga', $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringNotContainsString($outside->nik, $csv);
    }

    public function test_non_admin_and_non_panitia_roles_cannot_open_panitia_pages(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('panitia.dashboard'))
            ->assertRedirect('/admin/dashboard');

        $this->actingAs($this->warga())
            ->get(route('panitia.dashboard'))
            ->assertRedirect('/warga/dashboard');
    }
}
