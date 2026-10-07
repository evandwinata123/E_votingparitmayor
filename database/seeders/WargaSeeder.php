<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class WargaSeeder extends Seeder
{
    /**
     * Seed the resident voter roll (DPT) spread across RT 01-12 / RW 01-04.
     */
    public function run(): void
    {
        $firstNames = [
            'Ahmad', 'Budi', 'Siti', 'Dewi', 'Rudi', 'Andi', 'Joko', 'Sri', 'Hendra', 'Lina',
            'Muhammad', 'Rina', 'Agus', 'Yanti', 'Dedi', 'Ratna', 'Eko', 'Fitri', 'Hendra', 'Maya',
            'Rizki', 'Nurul', 'Bayu', 'Intan', 'Fajar', 'Putri', 'Irfan', 'Ayu', 'Rangga', 'Selvi',
        ];

        $lastNames = [
            'Santoso', 'Wijaya', 'Permata', 'Saputra', 'Hidayat', 'Nugroho', 'Susanto', 'Rahayu', 'Kusuma', 'Pratama',
            'Halim', 'Anggraini', 'Setiawan', 'Maulana', 'Hakim', 'Puspita', 'Firmansyah', 'Utami', 'Sanjaya', 'Lestari',
        ];

        // 12 neighborhoods: RW 01 holds RT 01-03, RW 02 holds RT 04-06, and so on.
        $wilayah = [];
        for ($rt = 1; $rt <= 12; $rt++) {
            $wilayah[] = [
                'rt' => str_pad((string) $rt, 2, '0', STR_PAD_LEFT),
                'rw' => str_pad((string) (int) ceil($rt / 3), 2, '0', STR_PAD_LEFT),
            ];
        }

        $index = 0;

        foreach ($wilayah as $area) {
            for ($position = 0; $position < 10; $position++) {
                $index++;

                $name = $firstNames[($index - 1) % count($firstNames)]
                    .' '
                    .$lastNames[intdiv($index - 1, count($firstNames)) % count($lastNames)];

                // updateOrCreate keeps the roll idempotent and self-healing when
                // re-seeded (e.g. a role or RT/RW drifted outside the seeder).
                User::query()->updateOrCreate(['email' => 'warga'.$index.'@paritmayor.test'], [
                    'name' => $name,
                    'nik' => '617101'.str_pad((string) $index, 10, '0', STR_PAD_LEFT),
                    'password' => 'password',
                    'role' => 'warga',
                    'rt' => $area['rt'],
                    'rw' => $area['rw'],
                    'verified_at' => now()->subDays(($index % 4) + 1)->subMinutes($index % 50),
                    'last_active_at' => now()->subMinutes((($index * 17) % 300) + 3),
                ]);
            }
        }
    }
}
