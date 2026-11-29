<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar intent. Dua fungsi:
     * 1. Dipakai RuleBasedProvider (fallback offline) lewat kolom `keywords`.
     * 2. Dipakai sebagai katalog label & contoh kalimat bila nanti pindah ke
     *    Dialogflow (import intents) atau saat admin mengelola FAQ.
     */
    public function up(): void
    {
        Schema::create('intents', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();   // nama mesin, mis. "cek_stok"
            $table->string('label', 120);           // nama manusia, mis. "Cek Stok"
            $table->text('description')->nullable();
            $table->json('keywords')->nullable();          // pemicu deteksi
            $table->json('sample_utterances')->nullable(); // contoh kalimat
            $table->text('response_template')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intents');
    }
};
