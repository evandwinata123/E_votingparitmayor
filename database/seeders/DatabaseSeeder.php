<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::query()->updateOrCreate(['email' => 'superadmin@kelurahan.test'], [
            'name' => 'Super Admin',
            'nik' => '6171010101010001',
            'password' => Hash::make('superadmin123'),
            'role' => 'superadmin',
        ]);

        User::query()->updateOrCreate(['email' => 'admin@kelurahan.test'], [
            'name' => 'Admin Kelurahan',
            'nik' => '6171010101010002',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        User::query()->updateOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'nik' => '6171010101010003',
            'no_kk' => '6171010101011000',
            'rt' => '01',
            'rw' => '01',
            'alamat' => 'Jl. Parit Mayor No. 01, RT 01/RW 01',
            'password' => Hash::make('warga123'),
            'role' => 'warga',
            'verified_at' => now(),
        ]);

        // Beranda dashboard data: session settings and the paslon (candidate pairs).
        $this->call([
            PengaturanSeeder::class,
            KandidatSeeder::class,
        ]);
    }
}
