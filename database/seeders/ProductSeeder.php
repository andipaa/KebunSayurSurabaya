<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Katalog produk = sumber kebenaran stok & harga untuk fulfillment chatbot.
     */
    public function run(): void
    {
        $produk = [
            ['sku' => 'KS-BYM', 'name' => 'Bayam', 'category' => 'Sayuran Daun', 'image' => '/images/products/bayam.jpg', 'unit' => 'pack', 'pack_size_gram' => 250, 'price' => 5000, 'stock' => 40],
            ['sku' => 'KS-KGK', 'name' => 'Kangkung', 'category' => 'Sayuran Daun', 'image' => '/images/products/kangkung.jpg', 'unit' => 'pack', 'pack_size_gram' => 250, 'price' => 4500, 'stock' => 35],
            ['sku' => 'KS-WRT', 'name' => 'Wortel', 'category' => 'Sayuran Umbi', 'image' => '/images/products/wortel.jpg', 'unit' => 'gram', 'pack_size_gram' => null, 'price' => 14, 'stock' => 20000], // Rp14/gram = Rp1.400/100g
            ['sku' => 'KS-TMT', 'name' => 'Tomat', 'category' => 'Sayuran Buah', 'image' => '/images/products/tomat.jpg', 'unit' => 'gram', 'pack_size_gram' => null, 'price' => 12, 'stock' => 25000], // Rp12/gram = Rp1.200/100g
            ['sku' => 'KS-BRK', 'name' => 'Brokoli', 'category' => 'Sayuran Bunga', 'image' => '/images/products/brokoli.jpg', 'unit' => 'gram', 'pack_size_gram' => null, 'price' => 18, 'stock' => 12000], // Rp18/gram = Rp1.800/100g
            ['sku' => 'KS-CBR', 'name' => 'Cabai Rawit', 'category' => 'Bumbu', 'image' => '/images/products/cabai-rawit.jpg', 'unit' => 'gram', 'pack_size_gram' => null, 'price' => 32, 'stock' => 9000], // Rp32/gram = Rp3.200/100g
            ['sku' => 'KS-KTG', 'name' => 'Kentang', 'category' => 'Sayuran Umbi', 'image' => '/images/products/kentang.jpg', 'unit' => 'gram', 'pack_size_gram' => null, 'price' => 15, 'stock' => 30000], // Rp15/gram = Rp1.500/100g
            ['sku' => 'KS-TMW', 'name' => 'Timun', 'category' => 'Sayuran Buah', 'image' => '/images/products/timun.jpg', 'unit' => 'gram', 'pack_size_gram' => null, 'price' => 9, 'stock' => 18000], // Rp9/gram = Rp900/100g
        ];

        foreach ($produk as $data) {
            Product::updateOrCreate(['sku' => $data['sku']], $data + ['is_active' => true]);
        }
    }
}
