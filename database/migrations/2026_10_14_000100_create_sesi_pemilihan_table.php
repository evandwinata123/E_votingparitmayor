<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel "sesi_pemilihan" merepresentasikan satu sesi/jadwal pemungutan suara
     * untuk wilayah tertentu (RT/RW) pada rentang waktu tertentu. Memungkinkan
     * admin menjadwalkan banyak pemilihan sekaligus, misalnya:
     *   - Senin  : RT 01 / RW 02
     *   - Selasa : RT 02 / RW 02
     * Setiap sesi memiliki daftar paslon (kandidat_ids) yang dapat dicoblos.
     */
    public function up(): void
    {
        Schema::create('sesi_pemilihan', function (Blueprint $table) {
            $table->id();
            $table->string('nama');                          // mis. "Ketua RT 01 / RW 02"
            $table->string('rt', 20)->nullable();            // null => berlaku semua RT
            $table->string('rw', 20)->nullable();            // null => berlaku semua RW
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('status')->default('scheduled');  // scheduled|dibuka|ditutup|selesai
            $table->json('kandidat_ids')->nullable();        // paslon yang tampil di sesi ini
            $table->timestamps();

            $table->index(['rt', 'rw']);
            $table->index(['start_at', 'end_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sesi_pemilihan');
    }
};
