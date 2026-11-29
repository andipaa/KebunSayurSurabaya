<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transaksi penjualan yang dibuat Kasir di layar POS.
     *
     * Harga & nama produk disalin ke `order_items` saat transaksi terjadi,
     * sehingga struk lama tidak berubah bila katalog diperbarui kemudian.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 40)->unique();

            $table->foreignId('kasir_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();

            // Nama pelanggan bebas (untuk pembeli walk-in yang tidak punya akun chat).
            $table->string('customer_name', 120)->nullable();

            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('paid', 12, 2)->default(0);
            $table->decimal('change', 12, 2)->default(0);

            // tunai | transfer | qris | cod
            $table->string('payment_method', 20)->default('tunai');

            // dibayar | dibatalkan
            $table->string('status', 20)->default('dibayar')->index();

            $table->string('note', 255)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
