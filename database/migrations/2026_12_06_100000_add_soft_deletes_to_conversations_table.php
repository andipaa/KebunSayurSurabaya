<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penghapusan percakapan dari Kotak Masuk memakai soft delete.
 *
 * Tujuannya: riwayat chat hilang dari daftar admin, percakapan ditandai
 * selesai, tetapi data pesanan yang tertaut dan riwayat untuk audit tetap
 * aman (tidak dihapus permanen).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
