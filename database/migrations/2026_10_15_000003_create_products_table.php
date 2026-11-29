<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Katalog produk — sumber kebenaran tunggal untuk stok & harga.
     * Dipakai oleh fulfillment chatbot: AI TIDAK boleh mengarang harga,
     * semua angka diambil dari tabel ini.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name', 120);
            $table->string('category', 60)->nullable()->index();
            $table->string('unit', 20)->default('kg');
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('stock', 12, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
