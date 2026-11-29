<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buku catatan perubahan stok.
     *
     * Setiap penyesuaian stok (restock, penjualan, stok opname) dicatat di sini
     * agar stok yang "aneh" bisa dilacak: siapa mengubah, kapan, berapa, dan
     * alasannya. Stok produk sendiri tetap disimpan di tabel `products`.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // masuk | keluar | opname
            $table->string('type', 20)->index();

            // Positif = stok bertambah, negatif = berkurang.
            $table->decimal('quantity', 12, 2);
            $table->decimal('stock_before', 12, 2);
            $table->decimal('stock_after', 12, 2);

            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
