<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rt', 20)->nullable()->after('nik');
            $table->string('rw', 20)->nullable()->after('rt');
            $table->timestamp('verified_at')->nullable()->after('rw');
            $table->timestamp('last_active_at')->nullable()->after('verified_at');

            $table->index(['role', 'rt', 'rw']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'rt', 'rw']);
            $table->dropColumn(['rt', 'rw', 'verified_at', 'last_active_at']);
        });
    }
};
