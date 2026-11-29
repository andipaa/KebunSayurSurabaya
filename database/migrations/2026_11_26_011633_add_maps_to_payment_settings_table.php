<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->text('maps_embed_url')->nullable()->after('company_profile_pdf');
            $table->string('maps_directions_url', 500)->nullable()->after('maps_embed_url');
        });
    }

    public function down(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->dropColumn(['maps_embed_url', 'maps_directions_url']);
        });
    }
};
