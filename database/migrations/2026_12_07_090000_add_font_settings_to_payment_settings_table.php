<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->string('font_sans', 60)->nullable()->after('logo_path');
            $table->string('font_display', 60)->nullable()->after('font_sans');
            $table->boolean('font_scope_public')->default(true)->after('font_display');
            $table->boolean('font_scope_admin')->default(false)->after('font_scope_public');
            $table->boolean('font_scope_print')->default(false)->after('font_scope_admin');
        });
    }

    public function down(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->dropColumn([
                'font_sans',
                'font_display',
                'font_scope_public',
                'font_scope_admin',
                'font_scope_print',
            ]);
        });
    }
};
