<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah atribut kepegawaian pada tabel users.
     * role dibatasi ke 3 peran sesuai kebutuhan proyek:
     *   admin_cs  -> petugas customer service
     *   pemilik   -> pemilik/manajer (melihat analitik)
     *   kasir     -> operator POS
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('kasir')->after('email')->index();
            $table->string('phone', 30)->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('phone');
            $table->timestamp('last_seen_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'phone', 'is_active', 'last_seen_at']);
        });
    }
};
