<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'superadmin')
            ->update(['role' => 'admin']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin', 20)->nullable();
            $table->string('status_warga', 20)->default('aktif');
            $table->string('status_verifikasi', 30)->default('menunggu_verifikasi');
            $table->text('catatan_verifikasi')->nullable();
            $table->string('kelurahan', 100)->default('Parit Mayor');
            $table->index(['role', 'rt', 'rw', 'status_verifikasi'], 'users_panitia_area_status_index');
        });

        DB::table('users')
            ->whereNotNull('verified_at')
            ->update(['status_verifikasi' => 'terverifikasi']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'panitia', 'warga') NOT NULL DEFAULT 'admin'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')
            ->where('role', 'panitia')
            ->update(['role' => 'admin']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_panitia_area_status_index');
            $table->dropColumn([
                'tempat_lahir',
                'tanggal_lahir',
                'jenis_kelamin',
                'status_warga',
                'status_verifikasi',
                'catatan_verifikasi',
                'kelurahan',
            ]);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin', 'admin', 'warga') NOT NULL DEFAULT 'admin'");
        }
    }
};
