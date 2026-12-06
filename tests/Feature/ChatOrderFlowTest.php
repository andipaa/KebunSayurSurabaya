<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\IntentSeeder::class);
    }

    public function test_chatbot_provides_order_form_when_user_asks_to_buy_vegetable(): void
    {
        $product = Product::firstOrCreate(
            ['sku' => 'TEST-WRT'],
            [
                'name' => 'Wortel Brastagi',
                'category' => 'Sayuran Umbi',
                'unit' => 'kg',
                'price' => 15000,
                'stock' => 20,
                'is_active' => true,
            ]
        );

        $sessionToken = 'test-session-' . uniqid();

        $response = $this->postJson('/api/chat', [
            'session_token' => $sessionToken,
            'message' => 'saya mau beli wortel 2kg',
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertNotNull($data['reply']);
        $this->assertArrayHasKey('meta', $data['reply']);
        $this->assertArrayHasKey('order_form', $data['reply']['meta']);
        $this->assertEquals($product->id, $data['reply']['meta']['order_form']['selected_product_id']);
        $this->assertEquals(2.0, $data['reply']['meta']['order_form']['selected_qty']);
    }

    public function test_user_can_submit_multi_item_order_via_chat_form(): void
    {
        $product1 = Product::firstOrCreate(
            ['sku' => 'TEST-PKC2'],
            [
                'name' => 'Pakcoy Hidroponik',
                'category' => 'Sayuran Daun',
                'unit' => 'ikat',
                'price' => 5000,
                'stock' => 10,
                'is_active' => true,
            ]
        );

        $product2 = Product::firstOrCreate(
            ['sku' => 'TEST-WRT2'],
            [
                'name' => 'Wortel Manis',
                'category' => 'Sayuran Umbi',
                'unit' => 'kg',
                'price' => 12000,
                'stock' => 15,
                'is_active' => true,
            ]
        );

        $sessionToken = 'test-session-' . uniqid();

        $response = $this->postJson('/api/chat/order', [
            'session_token' => $sessionToken,
            'items' => [
                ['product_id' => $product1->id, 'quantity' => 2],
                ['product_id' => $product2->id, 'quantity' => 1.5],
            ],
            'customer_name' => 'Dewi Multi',
            'phone' => '081234567899',
            'shipping_address' => 'Wonocolo, Surabaya',
            'payment_method' => 'transfer',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $order = Order::where('customer_name', 'Dewi Multi')->latest('id')->first();
        $this->assertNotNull($order);
        // (2 * 5000) + (1.5 * 12000) = 10000 + 18000 = 28000
        $this->assertEquals(28000, (float) $order->total);
        $this->assertEquals('kurir', $order->shipping_type);
        $this->assertEquals(0, (float) $order->shipping_cost);
        $this->assertCount(2, $order->items);
        $this->assertEquals(8, (float) $product1->fresh()->stock);
        $this->assertEquals(13.5, (float) $product2->fresh()->stock);
    }

    public function test_user_can_submit_order_with_pickup_option(): void
    {
        $product = Product::firstOrCreate(
            ['sku' => 'TEST-PKP1'],
            [
                'name' => 'Kailan Fresh',
                'category' => 'Sayuran Daun',
                'unit' => 'pack',
                'price' => 7000,
                'stock' => 10,
                'is_active' => true,
            ]
        );

        $response = $this->postJson('/api/chat/order', [
            'session_token' => 'pickup-sess-' . uniqid(),
            'product_id' => $product->id,
            'quantity' => 2,
            'customer_name' => 'Andi Pickup',
            'phone' => '08987654321',
            'shipping_type' => 'pickup',
            'shipping_address' => 'Ambil Sendiri di Kebun Wonocolo',
            'payment_method' => 'cod',
        ]);

        $response->assertStatus(200)->assertJsonPath('success', true);
        $order = Order::where('customer_name', 'Andi Pickup')->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals('pickup', $order->shipping_type);
        $this->assertEquals(0, (float) $order->shipping_cost);
        $this->assertEquals(14000, (float) $order->total);
    }

    public function test_chatbot_replies_stock_with_neat_bulleted_list(): void
    {
        Product::firstOrCreate(
            ['sku' => 'TEST-BYM'],
            [
                'name' => 'Bayam Hijau',
                'unit' => 'pack',
                'pack_size_gram' => 250,
                'price' => 4000,
                'stock' => 8,
                'is_active' => true,
            ]
        );

        $sessionToken = 'test-session-' . uniqid();

        $response = $this->postJson('/api/chat', [
            'session_token' => $sessionToken,
            'message' => 'stok sayur hari ini apa saja yang tersedia?',
        ]);

        $response->assertStatus(200);
        $text = $response->json('reply.body');

        $this->assertStringContainsString('• Bayam Hijau', $text);
        $this->assertStringContainsString('tersedia 8 pack', $text);
    }

    public function test_chatbot_provides_location_card_and_maps_link(): void
    {
        $sessionToken = 'test-session-' . uniqid();

        $response = $this->postJson('/api/chat', [
            'session_token' => $sessionToken,
            'message' => 'lokasi kebun sayur di mana?',
        ]);

        $response->assertStatus(200);
        $reply = $response->json('reply');

        $this->assertNotNull($reply['meta']['location_card']);
        $this->assertEquals('https://maps.app.goo.gl/pEGtUowDX9Q9esci7', $reply['meta']['location_card']['maps_url']);
        $this->assertStringContainsString('embed', $reply['meta']['location_card']['embed_url']);
    }

    public function test_user_can_submit_order_via_chat_form(): void
    {
        $product = Product::firstOrCreate(
            ['sku' => 'TEST-PKC'],
            [
                'name' => 'Pakcoy Hidroponik',
                'category' => 'Sayuran Daun',
                'unit' => 'ikat',
                'price' => 5000,
                'stock' => 10,
                'is_active' => true,
            ]
        );

        $initialStock = (float) $product->stock;
        $sessionToken = 'test-session-' . uniqid();

        $response = $this->postJson('/api/chat/order', [
            'session_token' => $sessionToken,
            'product_id' => $product->id,
            'quantity' => 2,
            'customer_name' => 'Budi Tester',
            'phone' => '081234567890',
            'shipping_address' => 'Jl. Ketintang Madya No. 5, Surabaya',
            'payment_method' => 'qris',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $order = Order::where('customer_name', 'Budi Tester')->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals(Order::STATUS_AWAITING_PAYMENT, $order->status);
        $this->assertEquals(10000, (float) $order->total);
        $this->assertEquals('qris', $order->payment_method);
        $this->assertEquals($initialStock - 2, (float) $product->fresh()->stock);
    }

    public function test_uploading_payment_proof_links_to_order_and_sets_pending_status(): void
    {
        Storage::fake('public');

        $sessionToken = 'test-session-' . uniqid();
        $customer = Customer::create([
            'session_token' => $sessionToken,
            'name' => 'Siti Tester',
            'phone' => '08987654321',
        ]);

        $order = Order::create([
            'invoice_no' => 'INV-TEST-001',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'phone' => $customer->phone,
            'shipping_address' => 'Surabaya',
            'subtotal' => 20000,
            'total' => 20000,
            'payment_method' => 'transfer',
            'status' => Order::STATUS_AWAITING_PAYMENT,
        ]);

        $file = UploadedFile::fake()->create('bukti_transfer.jpg', 50, 'image/jpeg');

        $response = $this->postJson('/api/chat/upload', [
            'session_token' => $sessionToken,
            'image' => $file,
        ]);

        $response->assertStatus(200);

        $order->refresh();
        $this->assertNotNull($order->payment_proof);
        $this->assertEquals(Order::STATUS_PENDING, $order->status);
    }

    public function test_cashier_can_confirm_payment_and_finalize_order(): void
    {
        $kasir = User::firstOrCreate(
            ['email' => 'kasir@kebunsayur.test'],
            [
                'name' => 'Kasir Utama',
                'password' => bcrypt('password'),
                'role' => 'kasir',
                'is_active' => true,
            ]
        );

        $order = Order::create([
            'invoice_no' => 'INV-TEST-CONFIRM',
            'customer_name' => 'Pelanggan Uji',
            'total' => 30000,
            'paid' => 0,
            'payment_method' => 'qris',
            'status' => Order::STATUS_PENDING,
        ]);

        // Tahap 1: Kasir Konfirmasi Pesanan
        $response = $this->actingAs($kasir)->post("/kasir/pesanan/{$order->id}/konfirmasi");
        $response->assertRedirect();
        $order->refresh();
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->status);
        $this->assertEquals($kasir->id, $order->kasir_id);

        // Tahap 2: Kasir Kirim Pesanan ke Kurir
        $responseShip = $this->actingAs($kasir)->post("/kasir/pesanan/{$order->id}/kirim");
        $responseShip->assertRedirect();
        $order->refresh();
        $this->assertEquals(Order::STATUS_SHIPPED, $order->status);

        // Tahap 3: Kasir Selesaikan & Tandai Lunas
        $responseComplete = $this->actingAs($kasir)->post("/kasir/pesanan/{$order->id}/selesai");
        $responseComplete->assertRedirect();
        $order->refresh();
        $this->assertEquals(Order::STATUS_PAID, $order->status);
        $this->assertEquals(30000, (float) $order->paid);
    }

    public function test_pickup_order_flows_through_four_distinct_stages(): void
    {
        $kasir = User::firstOrCreate(
            ['email' => 'kasir@kebunsayur.test'],
            [
                'name' => 'Kasir Utama',
                'password' => bcrypt('password'),
                'role' => 'kasir',
                'is_active' => true,
            ]
        );

        $order = Order::create([
            'invoice_no' => 'INV-TEST-PICKUP',
            'customer_name' => 'Pelanggan Ambil',
            'shipping_address' => 'Ambil Sendiri di Kebun Wonocolo',
            'shipping_type' => 'pickup',
            'shipping_cost' => 0,
            'total' => 20000,
            'paid' => 0,
            'payment_method' => 'cod',
            'status' => Order::STATUS_PENDING,
        ]);

        // Tahap 1: Menunggu konfirmasi.
        $this->assertSame('Menunggu Konfirmasi', $order->statusLabel());

        // Tahap 2: Dikonfirmasi & disiapkan (bukan langsung "siap diambil").
        $this->actingAs($kasir)->post("/kasir/pesanan/{$order->id}/konfirmasi")->assertRedirect();
        $order->refresh();
        $this->assertSame(Order::STATUS_CONFIRMED, $order->status);
        $this->assertSame('Dikonfirmasi (Disiapkan)', $order->statusLabel());

        // Tahap 3: Tandai siap diambil — memakai endpoint kirim yang sama.
        $this->actingAs($kasir)->post("/kasir/pesanan/{$order->id}/kirim")->assertRedirect();
        $order->refresh();
        $this->assertSame(Order::STATUS_SHIPPED, $order->status);
        $this->assertSame('Siap Diambil di Kebun', $order->statusLabel());

        // Tahap 4: Selesai & lunas di kasir.
        $this->actingAs($kasir)->post("/kasir/pesanan/{$order->id}/selesai")->assertRedirect();
        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame('Selesai & Lunas', $order->statusLabel());
        $this->assertSame(20000.0, (float) $order->paid);
    }

    public function test_courier_order_still_labels_shipped_as_sedang_dikirim(): void
    {
        $order = Order::create([
            'invoice_no' => 'INV-TEST-KURIR',
            'customer_name' => 'Pelanggan Kurir',
            'shipping_address' => 'Jl. Ketintang No. 1',
            'shipping_type' => 'kurir',
            'total' => 15000,
            'payment_method' => 'cod',
            'status' => Order::STATUS_SHIPPED,
        ]);

        $this->assertSame('Sedang Dikirim', $order->statusLabel());
    }

    public function test_cashier_can_complete_order_with_payment_proof(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $conversation = \App\Models\Conversation::create([
            'customer_id' => null,
            'channel' => 'web',
            'status' => \App\Models\Conversation::STATUS_WAITING,
        ]);

        $order = Order::create([
            'invoice_no' => 'INV-TEST-PROOF-KASIR',
            'conversation_id' => $conversation->id,
            'customer_name' => 'Pak Joko',
            'phone' => '081234567888',
            'shipping_address' => 'Surabaya',
            'subtotal' => 25000,
            'total' => 25000,
            'payment_method' => 'cod',
            'payment_proof' => null,
            'status' => Order::STATUS_SHIPPED,
        ]);

        $file = \Illuminate\Http\UploadedFile::fake()->create('bukti_cod.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($kasir)->post("/kasir/pesanan/{$order->id}/selesai", [
            'payment_proof' => $file,
        ]);

        $response->assertRedirect();
        $order->refresh();
        $this->assertEquals(Order::STATUS_PAID, $order->status);
        $this->assertNotNull($order->payment_proof);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender' => \App\Models\Message::SENDER_SYSTEM,
            'body' => "Kasir {$kasir->name} menyelesaikan pesanan {$order->invoice_no} dan mencatat pembayaran lunas (dengan bukti pembayaran).",
        ]);
    }

    public function test_cashier_can_adjust_real_vegetable_weight_and_sync_stock(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $product = Product::firstOrCreate(
            ['sku' => 'TEST-WRT-TIMBANG'],
            [
                'name' => 'Wortel Hidroponik Timbang',
                'category' => 'Sayuran',
                'unit' => 'gram',
                'price' => 15,
                'stock' => 5000,
                'is_active' => true,
            ]
        );
        $product->update(['stock' => 5000, 'price' => 15]);

        $conversation = \App\Models\Conversation::create([
            'channel' => 'web',
            'status' => \App\Models\Conversation::STATUS_WAITING,
        ]);

        $order = Order::create([
            'invoice_no' => 'INV-TIMBANG-001',
            'conversation_id' => $conversation->id,
            'customer_name' => 'Bu Ani',
            'phone' => '081234567999',
            'shipping_address' => 'Surabaya',
            'subtotal' => 15000, // 1000g * 15
            'total' => 15000,
            'payment_method' => 'transfer',
            'status' => Order::STATUS_AWAITING_PAYMENT,
        ]);

        $orderItem = \App\Models\OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit' => 'gram',
            'price' => 15,
            'qty' => 1000, // awal pesan 1000g
            'subtotal' => 15000,
        ]);

        // Kasir menimbang riil ternyata 1.100 gram (ada kelebihan 100g)
        $response = $this->actingAs($kasir)->patch("/kasir/pesanan/{$order->id}/sesuaikan-timbangan", [
            'items' => [
                [
                    'item_id' => $orderItem->id,
                    'qty' => 1100,
                ],
            ],
        ]);

        $response->assertRedirect();
        $order->refresh();
        $orderItem->refresh();
        $product->refresh();

        // Cek qty & total baru
        $this->assertEquals(1100, (float) $orderItem->qty);
        $this->assertEquals(16500, (float) $orderItem->subtotal); // 1100 * 15
        $this->assertEquals(16500, (float) $order->total);

        // Cek stok katalog terpotong selisih 100g: 5000 - 100 = 4900g
        $this->assertEquals(4900, (float) $product->stock);

        // Cek pencatatan mutasi kartu stok
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $kasir->id,
            'type' => \App\Models\StockMovement::TYPE_OUT,
        ]);

        // Cek pesan pemberitahuan ke chat
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender' => \App\Models\Message::SENDER_BOT,
            'intent' => 'penyesuaian_timbangan',
        ]);
    }
}
