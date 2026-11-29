<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('pack_size_gram')->nullable()->after('unit')->comment('Isi berat bersih per pack (dalam gram), khusus satuan pack');
        });

        // Konversi data lama: 'ikat' jadi 'pack' dengan default 250 gram, 'kg' jadi 'gram' (stok * 1000, price / 1000)
        \Illuminate\Support\Facades\DB::table('products')->where('unit', 'ikat')->update([
            'unit' => 'pack',
            'pack_size_gram' => 250,
        ]);

        $kgProducts = \Illuminate\Support\Facades\DB::table('products')->where('unit', 'kg')->get();
        foreach ($kgProducts as $p) {
            \Illuminate\Support\Facades\DB::table('products')->where('id', $p->id)->update([
                'unit' => 'gram',
                'stock' => round(((float) $p->stock) * 1000, 2),
                'price' => round(((float) $p->price) / 1000, 2), // harga per 1 gram (misal Rp14.000/kg jadi Rp14/gram)
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('pack_size_gram');
        });
    }
};
