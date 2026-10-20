<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah tabel "votes" agar mendukung multi-sesi:
     *   - Hapus UNIQUE pada user_id (dulu: 1 warga hanya bisa memilih sekali
     *     seumur hidup sistem). Kini 1 warga boleh memilih sekali PER SESI.
     *   - Tambah kolom sesi_pemilihan_id (nullable, agar vote lama tetap sah).
     *   - Tambah UNIQUE gabungan (sesi_pemilihan_id, user_id) => 1 warga
     *     1 suara untuk setiap sesi.
     *
     * Migration ini defensif (aman untuk DB yang sudah berjalan maupun fresh
     * install, serta kompatibel MySQL produksi & SQLite test).
     */
    public function up(): void
    {
        // 1. MySQL: index UNIQUE user_id dipakai oleh foreign key, jadi FK harus
        //    dilepas lebih dulu sebelum unique index bisa di-drop.
        if ($this->foreignKeyExists('votes', 'votes_user_id_foreign')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->dropForeign('votes_user_id_foreign');
            });
        }

        // 2. Hapus UNIQUE lama pada user_id bila masih ada.
        if ($this->indexExists('votes', 'votes_user_id_unique')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->dropUnique('votes_user_id_unique');
            });
        }

        // 3. Pasang kembali FK user_id (Laravel otomatis membuat index biasa).
        if (! $this->foreignKeyExists('votes', 'votes_user_id_foreign')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        // 4. Tambahkan kolom sesi_pemilihan_id (nullable => backward compatible).
        if (! Schema::hasColumn('votes', 'sesi_pemilihan_id')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->foreignId('sesi_pemilihan_id')
                    ->nullable()
                    ->after('kandidat_id')
                    ->constrained('sesi_pemilihan')
                    ->nullOnDelete();
            });
        }

        // 5. Tambahkan UNIQUE gabungan (sesi_pemilihan_id, user_id).
        if (! $this->indexExists('votes', 'votes_sesi_pemilihan_id_user_id_unique')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->unique(['sesi_pemilihan_id', 'user_id'], 'votes_sesi_pemilihan_id_user_id_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if ($this->indexExists('votes', 'votes_sesi_pemilihan_id_user_id_unique')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->dropUnique('votes_sesi_pemilihan_id_user_id_unique');
            });
        }

        if (Schema::hasColumn('votes', 'sesi_pemilihan_id')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->dropConstrainedForeignId('sesi_pemilihan_id');
            });
        }

        // Kembalikan UNIQUE lama pada user_id (lepas FK dulu agar index biasa
        // yang dibuat untuk FK tidak menghalangi pembuatan UNIQUE).
        if ($this->foreignKeyExists('votes', 'votes_user_id_foreign')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->dropForeign('votes_user_id_foreign');
            });
        }

        if (! $this->indexExists('votes', 'votes_user_id_unique')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->unique('user_id', 'votes_user_id_unique');
            });
        }

        if (! $this->foreignKeyExists('votes', 'votes_user_id_foreign')) {
            Schema::table('votes', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    /**
     * Periksa apakah sebuah index ada pada tabel (kompatibel MySQL & SQLite).
     */
    private function indexExists(string $table, string $indexName): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Periksa apakah sebuah foreign key ada pada tabel (kompatibel MySQL & SQLite).
     */
    private function foreignKeyExists(string $table, string $foreignKey): bool
    {
        foreach (Schema::getForeignKeys($table) as $fk) {
            if (($fk['name'] ?? null) === $foreignKey) {
                return true;
            }
        }

        return false;
    }
};
