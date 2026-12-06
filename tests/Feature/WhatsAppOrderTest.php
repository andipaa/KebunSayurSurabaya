<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\IntentSeeder::class);
    }

    private function produk(string $sku, string $nama, float $harga, string $unit = 'pack'): Product
    {
        return Product::firstOrCreate(
            ['sku' => $sku],
            [
                'name' => $nama,
                'category' => 'Sayuran Daun',
                'unit' => $unit,
                'price' => $harga,
                'stock' => 20,
                'is_active' => true,
            ]
        );
    }

    public function test_phone_number_is_normalized_to_international_format(): void
    {
        $service = new WhatsAppService();

        $this->assertSame('6281234567890', $service->normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', $service->normalizePhone('081234567890'));
        $this->assertSame('6281234567890', $service->normalizePhone('6281234567890'));
        $this->assertSame('6281234567890', $service->normalizePhone('+62 812 3456 7890'));
        $this->assertSame('', $service->normalizePhone(null));
    }

    public function test_order_api_returns_whatsapp_link_for_checkout(): void
    {
        $produk = $this->produk('TEST-WA1', 'Bayam Hijau', 5000);

        $response = $this->postJson('/api/chat/order', [
            'session_token' => 'wa-sess-' . uniqid(),
            'items' => [
                ['product_id' => $produk->id, 'quantity' => 1],
            ],
            'customer_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'shipping_address' => 'Jl. Injoko No. 10A, Wonocolo',
            'payment_method' => 'transfer',
            'shipping_type' => 'kurir',
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $waLink = $response->json('wa_link');

        $this->assertNotNull($waLink);
        $this->assertStringStartsWith('https://wa.me/628135795482?text=', $waLink);
        $this->assertStringContainsString('INV-', $waLink);
        $this->assertStringContainsString('Bayam%20Hijau', $waLink);

        // Ringkasan pesanan di chatbot juga membawa tautan yang sama.
        $this->assertSame($waLink, $response->json('reply.meta.order_summary.wa_link'));
    }

    public function test_recap_uses_pickup_label_and_omits_zero_shipping_cost(): void
    {
        $produk = $this->produk('TEST-WA2', 'Pakcoy Segar', 7500);

        $order = new Order([
            'invoice_no' => 'INV-TEST-0001',
            'customer_name' => 'Siti Aminah',
            'phone' => '081311112222',
            'shipping_type' => 'pickup',
            'shipping_cost' => 0,
            'subtotal' => 7500,
            'discount' => 0,
            'total' => 7500,
            'payment_method' => 'qris',
            'note' => null,
        ]);
        $order->setRelation('items', collect([
            new \App\Models\OrderItem([
                'product_name' => $produk->name,
                'unit' => $produk->unit,
                'price' => 7500,
                'qty' => 1,
                'subtotal' => 7500,
            ]),
        ]));

        $recap = (new WhatsAppService())->orderRecap($order);

        $this->assertStringContainsString('Ambil sendiri di Kebun Wonocolo', $recap);
        $this->assertStringNotContainsString('Ongkir', $recap);
        $this->assertStringNotContainsString('Alamat', $recap);
        $this->assertStringNotContainsString('Catatan', $recap);
        $this->assertStringContainsString('QRIS', $recap);
        $this->assertStringContainsString('Total     : Rp7.500', $recap);
    }

    public function test_recap_includes_delivery_address_note_and_shipping_cost(): void
    {
        $order = new Order([
            'invoice_no' => 'INV-TEST-0002',
            'customer_name' => 'Andi Pratama',
            'phone' => '081355556666',
            'shipping_type' => 'kurir',
            'shipping_cost' => 5000,
            'subtotal' => 20000,
            'discount' => 2000,
            'total' => 23000,
            'payment_method' => 'tunai',
            'shipping_address' => 'Jl. Gayung Kebonsari No. 5',
            'note' => 'Tolong dipisah ya kak',
        ]);
        $order->setRelation('items', collect([
            new \App\Models\OrderItem([
                'product_name' => 'Cabai Rawit',
                'unit' => '100g',
                'price' => 3200,
                'qty' => 5,
                'subtotal' => 16000,
            ]),
        ]));

        $recap = (new WhatsAppService())->orderRecap($order);

        $this->assertStringContainsString('Diantar kurir', $recap);
        $this->assertStringContainsString('Ongkir    : Rp5.000', $recap);
        $this->assertStringContainsString('Diskon    : -Rp2.000', $recap);
        $this->assertStringContainsString('Jl. Gayung Kebonsari No. 5', $recap);
        $this->assertStringContainsString('Tolong dipisah ya kak', $recap);
        $this->assertStringContainsString('Tunai', $recap);
    }
}
