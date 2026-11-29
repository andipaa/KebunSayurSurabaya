<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_settings', function (Blueprint $table) {
            $table->id();
            $table->string('qris_image')->nullable();
            $table->string('qris_merchant_name', 120)->default('PT. KEBUN SAYUR SURABAYA');
            $table->string('qris_nmid', 60)->default('ID1020261110001');
            $table->string('bca_account_no', 40)->default('829-012-3456');
            $table->string('bca_account_name', 120)->default('PT Kebun Sayur Surabaya');
            $table->string('mandiri_account_no', 40)->default('142-00-9876-5432');
            $table->string('mandiri_account_name', 120)->default('PT Kebun Sayur Surabaya');
            $table->text('other_bank_info')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_settings');
    }
};
