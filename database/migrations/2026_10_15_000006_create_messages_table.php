<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Setiap balon pesan dalam percakapan.
     * Tabel inilah sumber data seluruh halaman analitik:
     * intent terpopuler, % dijawab bot, rata-rata confidence, waktu respons.
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender', 20)->index(); // customer|bot|admin|system
            $table->text('body');
            $table->string('intent', 60)->nullable();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->string('provider', 30)->nullable(); // llm|rule_based|dialogflow
            $table->unsignedInteger('response_ms')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
