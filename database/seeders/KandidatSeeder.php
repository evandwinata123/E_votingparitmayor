<?php

namespace Database\Seeders;

use App\Models\Kandidat;
use Illuminate\Database\Seeder;

class KandidatSeeder extends Seeder
{
    /**
     * Seed the competing candidate pairs (paslon) for the current period.
     */
    public function run(): void
    {
        $paslon = [
            [
                'no_urut' => 1,
                'nama_ketua' => 'Ahmad Fauzi, S.Kom',
                'nama_wakil' => 'Siti Rahmawati, S.E',
                'visi_misi' => 'Mewujudkan tata kelola kelurahan yang transparan, digital, dan responsif terhadap kebutuhan warga.',
            ],
            [
                'no_urut' => 2,
                'nama_ketua' => 'Muhammad Rizki, S.E',
                'nama_wakil' => 'Dewi Lestari, S.Pd',
                'visi_misi' => 'Meningkatkan kesejahteraan warga melalui pemberdayaan ekonomi kerakyatan dan pelayanan publik 24 jam.',
            ],
            [
                'no_urut' => 3,
                'nama_ketua' => 'Hendra Gunawan',
                'nama_wakil' => 'Nur Aisyah, A.Md',
                'visi_misi' => 'Memperkuat gotong royong dan kebersamaan warga untuk Parit Mayor yang aman, bersih, dan berdaya saing.',
            ],
        ];

        foreach ($paslon as $data) {
            Kandidat::query()->updateOrCreate(['no_urut' => $data['no_urut']], $data);
        }
    }
}
