<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_view_catalog_page_with_active_products(): void
    {
        Product::create([
            'name' => 'Selada Romaine Segar',
            'sku' => 'SLD-ROM',
            'category' => 'Selada',
            'price' => 15000,
            'stock' => 20,
            'unit' => 'pack',
            'is_active' => true,
        ]);

        $response = $this->get('/katalog');
        $response->assertStatus(200);
        $response->assertSee('Selada Romaine Segar');
        $response->assertSee('Katalog Sayuran Hidroponik Surabaya');
    }

    public function test_catalog_can_filter_by_search_query_and_category(): void
    {
        Product::create([
            'name' => 'Bayam Hijau',
            'sku' => 'BYM-01',
            'category' => 'Bayam',
            'price' => 10000,
            'stock' => 15,
            'unit' => 'pack',
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'Kangkung Hidroponik',
            'sku' => 'KKG-01',
            'category' => 'Kangkung',
            'price' => 8000,
            'stock' => 10,
            'unit' => 'pack',
            'is_active' => true,
        ]);

        // Search query
        $searchResponse = $this->get('/katalog?q=Bayam');
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Bayam Hijau');
        $searchResponse->assertDontSee('Kangkung Hidroponik');

        // Category filter
        $categoryResponse = $this->get('/katalog?category=Kangkung');
        $categoryResponse->assertStatus(200);
        $categoryResponse->assertSee('Kangkung Hidroponik');
        $categoryResponse->assertDontSee('Bayam Hijau');
    }
}
