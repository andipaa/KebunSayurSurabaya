<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu sesi percakapan pelanggan.
     * status: bot | menunggu_admin | ditangani | selesai
     *   bot            -> masih ditangani Asisten AI
     *   menunggu_admin -> confidence < ambang, menunggu diambil admin
     *   ditangani      -> admin sudah ambil alih
     *   selesai        -> percakapan ditutup
     */
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 30)->default('web')->index();
            $table->string('status', 20)->default('bot')->index();
            $table->string('last_intent', 60)->nullable();
            $table->decimal('last_confidence', 5, 4)->nullable();
            $table->unsignedInteger('message_count')->default(0);
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
