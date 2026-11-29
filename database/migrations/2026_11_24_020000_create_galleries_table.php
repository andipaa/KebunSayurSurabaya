<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galleries', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('type', 20)->default('foto'); // 'foto' | 'video'
            $table->string('source_type', 30)->default('file_foto'); // 'file_foto' | 'file_video' | 'youtube' | 'tiktok'
            $table->string('media_path')->nullable(); // file path untuk upload lokal
            $table->string('thumbnail')->nullable(); // cover untuk video atau gambar
            $table->string('video_url', 500)->nullable(); // URL asli YouTube / TikTok
            $table->string('embed_id', 100)->nullable(); // ID video untuk embed iframe
            $table->text('description')->nullable();
            $table->boolean('is_featured')->default(true); // Tampil di carousel beranda
            $table->boolean('is_active')->default(true);
            $table->integer('order_column')->default(0);
            $table->timestamps();

            $table->index('type');
            $table->index('is_active');
            $table->index('is_featured');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galleries');
    }
};
