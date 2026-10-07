<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class PengaturanSeeder extends Seeder
{
    /**
     * Seed the voting session settings shown on the beranda banner.
     */
    public function run(): void
    {
        Setting::setValue('voting_status', 'dibuka');
        Setting::setValue('voting_end_time', '16:00');
        Setting::setValue('voting_title', 'Pemilihan Kepala Kelurahan Parit Mayor');
        Setting::setValue('encryption_status', 'aktif');
    }
}
