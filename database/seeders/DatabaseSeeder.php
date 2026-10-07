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
            'password' => Hash::make('warga123'),
            'role' => 'warga',
        ]);

        // Beranda dashboard data: session settings, paslon, DPT, demo votes, and logs.
        $this->call([
            PengaturanSeeder::class,
            KandidatSeeder::class,
            WargaSeeder::class,
            PemungutanSuaraSeeder::class,
            LogAktivitasSeeder::class,
        ]);
    }
}
