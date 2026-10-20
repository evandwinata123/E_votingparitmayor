<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Nomor urut paslon diperbolehkan sama (tidak harus unik), sehingga
     * unique index pada kolom no_urut di tabel kandidat perlu dihapus.
     * Guard index agar tetap aman baik untuk database yang sudah berjalan
     * maupun untuk instalasi baru (fresh).
     */
    public function up(): void
    {
        $indexes = array_column(Schema::getIndexes('kandidat'), 'name');

        if (in_array('kandidat_no_urut_unique', $indexes, true)) {
            Schema::table('kandidat', function (Blueprint $table) {
                $table->dropUnique(['no_urut']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $indexes = array_column(Schema::getIndexes('kandidat'), 'name');

        if (! in_array('kandidat_no_urut_unique', $indexes, true)) {
            Schema::table('kandidat', function (Blueprint $table) {
                $table->unique('no_urut');
            });
        }
    }
};
