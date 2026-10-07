<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class LogAktivitasSeeder extends Seeder
{
    /**
     * Seed the recent admin activity feed (logins, verifications, edits).
     */
    public function run(): void
    {
        if (ActivityLog::query()->exists()) {
            return;
        }

        $superadmin = User::query()->where('role', 'superadmin')->first();
        $admin = User::query()->where('role', 'admin')->first();

        $logs = [
            ['user_id' => $superadmin?->id, 'action' => 'login', 'description' => 'Super Admin melakukan login ke sistem', 'created_at' => now()->subMinutes(18)],
            ['user_id' => $admin?->id, 'action' => 'login', 'description' => 'Admin Kelurahan melakukan login ke sistem', 'created_at' => now()->subMinutes(46)],
            ['user_id' => $admin?->id, 'action' => 'verify', 'description' => 'Admin Kelurahan memverifikasi 5 warga baru DPT', 'created_at' => now()->subHours(2)],
            ['user_id' => $superadmin?->id, 'action' => 'update', 'description' => 'Super Admin memperbarui data calon paslon nomor urut 2', 'created_at' => now()->subHours(3)],
            ['user_id' => $admin?->id, 'action' => 'login', 'description' => 'Admin Kelurahan melakukan login ke sistem', 'created_at' => now()->subDay()->subHours(1)],
            ['user_id' => $superadmin?->id, 'action' => 'login', 'description' => 'Super Admin melakukan login ke sistem', 'created_at' => now()->subDay()->subHours(4)],
            ['user_id' => $admin?->id, 'action' => 'verify', 'description' => 'Admin Kelurahan memverifikasi 8 warga baru DPT', 'created_at' => now()->subDay()->subHours(6)],
        ];

        foreach ($logs as $log) {
            ActivityLog::query()->create($log);
        }
    }
}
