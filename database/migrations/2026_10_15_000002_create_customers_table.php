<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pelanggan yang menghubungi layanan.
     * session_token = identitas anonim untuk pelanggan web (tanpa login),
     * sehingga riwayat percakapan tetap bisa dilacak antar kunjungan.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('session_token', 64)->unique();
            $table->string('name')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('channel', 30)->default('web')->index();
            $table->text('notes')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
