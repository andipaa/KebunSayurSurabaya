<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockThresholdTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_dynamically_calculates_stock_statuses(): void
    {
        // 1. Habis (stok <= 0)
        $p1 = Product::create([
            'sku' => 'HABIS-01',
            'name' => 'Kangkung Habis',
            'unit' => 'pack',
            'pack_size_gram' => 250,
            'price' => 5000,
            'stock' => 0,
            'min_stock' => 5,
            'overstock_threshold' => 30,
        ]);
        $this->assertEquals('habis', $p1->stockStatus());
        $this->assertEquals('Habis', $p1->stockLabel());

        // 2. Menipis (0 < stock <= min_stock)
        $p2 = Product::create([
            'sku' => 'TIPIS-01',
            'name' => 'Bayam Menipis',
            'unit' => 'pack',
            'pack_size_gram' => 250,
            'price' => 6000,
            'stock' => 4,
            'min_stock' => 5,
            'overstock_threshold' => 30,
        ]);
        $this->assertEquals('menipis', $p2->stockStatus());
        $this->assertEquals('Menipis', $p2->stockLabel());

        // 3. Aman (min_stock < stock <= overstock_threshold)
        $p3 = Product::create([
            'sku' => 'AMAN-01',
            'name' => 'Pakcoy Aman',
            'unit' => 'pack',
            'pack_size_gram' => 250,
            'price' => 7000,
            'stock' => 15,
            'min_stock' => 5,
            'overstock_threshold' => 30,
        ]);
        $this->assertEquals('aman', $p3->stockStatus());
        $this->assertEquals('Aman', $p3->stockLabel());

        // 4. Berlebih (stock > overstock_threshold)
        $p4 = Product::create([
            'sku' => 'LEBIH-01',
            'name' => 'Selada Melimpah',
            'unit' => 'pack',
            'pack_size_gram' => 250,
            'price' => 8000,
            'stock' => 45,
            'min_stock' => 5,
            'overstock_threshold' => 30,
        ]);
        $this->assertEquals('berlebih', $p4->stockStatus());
        $this->assertEquals('Berlebih', $p4->stockLabel());

        // Simulasi stok bertambah saat panen: dari menipis (4) bertambah jadi aman (20)
        $p2->update(['stock' => 20]);
        $this->assertEquals('aman', $p2->stockStatus());

        // Simulasi panen raya: dari aman (20) bertambah jadi overstock (50)
        $p2->update(['stock' => 50]);
        $this->assertEquals('berlebih', $p2->stockStatus());

        // Simulasi terjual habis: dari berlebih (50) jadi 0
        $p2->update(['stock' => 0]);
        $this->assertEquals('habis', $p2->stockStatus());
    }

    public function test_cashier_can_set_custom_thresholds_when_updating_product(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $product = Product::create([
            'sku' => 'TEST-CUST',
            'name' => 'Caisim Organik',
            'unit' => 'pack',
            'pack_size_gram' => 250,
            'price' => 6000,
            'stock' => 12,
            'min_stock' => 5,
            'overstock_threshold' => 30,
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->put("/kelola-stok/{$product->id}", [
            'name' => 'Caisim Organik',
            'unit' => 'pack',
            'pack_size_gram' => 250,
            'price' => 6000,
            'stock' => 12,
            'min_stock' => 15, // Diubah jadi 15 -> stok 12 otomatis jadi menipis
            'overstock_threshold' => 40,
            'is_active' => 1,
        ]);

        $response->assertRedirect();

        $product->refresh();
        $this->assertEquals(15.0, (float) $product->min_stock);
        $this->assertEquals(40.0, (float) $product->overstock_threshold);
        $this->assertEquals('menipis', $product->stockStatus());
    }
}
