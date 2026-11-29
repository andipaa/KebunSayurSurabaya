<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom `answer_source`: penentu SIAPA yang berhak menulis
     * kalimat jawaban untuk sebuah intent.
     *
     *   produk  -> tabel `products` (angka pasti, mis. stok & harga)
     *   templat -> kolom `response_template` di database (kalimat pasti)
     *   ai      -> disusun model bahasa (mis. sapaan)
     *   admin   -> selalu diteruskan ke admin manusia (mis. keluhan)
     *
     * Sebelum kolom ini ada, daftar intent "data" masih di-hardcode di
     * ProductFulfillment::DATA_INTENTS — akibatnya templat intent lain
     * (jam buka, pengiriman, pembayaran) diabaikan begitu AI menyala.
     */
    public function up(): void
    {
        Schema::table('intents', function (Blueprint $table) {
            $table->string('answer_source', 20)
                ->default('templat')
                ->after('response_template')
                ->index();
        });

        // Backfill untuk basis data yang sudah terisi, supaya `migrate`
        // saja (tanpa `migrate:fresh`) tetap menghasilkan data yang benar.
        DB::table('intents')->whereIn('name', ['cek_stok', 'harga'])->update(['answer_source' => 'produk']);
        DB::table('intents')->where('name', 'keluhan')->update(['answer_source' => 'admin']);
        DB::table('intents')->where('name', 'sapaan')->update(['answer_source' => 'ai']);
    }

    public function down(): void
    {
        Schema::table('intents', function (Blueprint $table) {
            $table->dropIndex(['answer_source']);
            $table->dropColumn('answer_source');
        });
    }
};
