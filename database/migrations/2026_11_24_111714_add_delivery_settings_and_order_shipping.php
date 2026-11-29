<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->decimal('courier_cost', 10, 2)->default(0)->after('other_bank_info');
            $table->string('delivery_hours', 100)->default('05.00 – 10.00 WIB')->after('courier_cost');
            $table->string('operational_hours', 100)->default('Senin – Sabtu : 07.00 – 17.00 WIB')->after('delivery_hours');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_type', 30)->default('kurir')->after('shipping_address');
            $table->decimal('shipping_cost', 10, 2)->default(0)->after('shipping_type');
        });
    }

    public function down(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->dropColumn(['courier_cost', 'delivery_hours', 'operational_hours']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_type', 'shipping_cost']);
        });
    }
};
