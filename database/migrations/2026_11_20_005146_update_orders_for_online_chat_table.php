<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('kasir_id')->nullable()->change();
            $table->string('phone', 30)->nullable()->after('customer_name');
            $table->text('shipping_address')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['phone', 'shipping_address']);
            $table->foreignId('kasir_id')->nullable(false)->change();
        });
    }
};
