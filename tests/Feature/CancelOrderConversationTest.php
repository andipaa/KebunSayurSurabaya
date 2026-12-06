<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancelOrderConversationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\IntentSeeder::class);
    }

    private function kasir(): User
    {
        return User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);
    }

    private function buatOrderChat(User $kasir, string $nama = 'Budi Tester'): Order
    {
        $produk = Product::firstOrCreate(
            ['sku' => 'TEST-CXL' . uniqid()],
            [
                'name' => 'Bayam Hijau',
                'category' => 'Sayuran Daun',
                'unit' => 'pack',
                'price' => 5000,
                'stock' => 20,
                'is_active' => true,
            ]
        );

        $response = $this->postJson('/api/chat/order', [
            'session_token' => 'cancel-sess-' . uniqid(),
            'items' => [
                ['product_id' => $produk->id, 'quantity' => 2],
            ],
            'customer_name' => $nama,
            'phone' => '081234567890',
            'shipping_address' => 'Wonocolo, Surabaya',
            'payment_method' => 'transfer',
        ]);

        $response->assertOk();

        return Order::where('customer_name', $nama)->latest('id')->firstOrFail();
    }

    public function test_cancelling_chat_order_closes_conversation_and_stores_reason(): void
    {
        $kasir = $this->kasir();
        $order = $this->buatOrderChat($kasir);

        $this->assertNotNull($order->conversation_id);

        $conversation = Conversation::findOrFail($order->conversation_id);
        $this->assertNotSame(Conversation::STATUS_CLOSED, $conversation->status);

        $jumlahPesanAwal = Message::where('conversation_id', $conversation->id)->count();

        $response = $this->actingAs($kasir)->post(route('orders.cancel', $order), [
            'cancel_reason' => 'Stok habis setelah pengecekan',
        ]);

        $response->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $conversation->refresh();

        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame('Stok habis setelah pengecekan', $order->cancel_reason);
        $this->assertNotNull($order->cancelled_at);

        // Kotak masuk ikut tertandai selesai.
        $this->assertSame(Conversation::STATUS_CLOSED, $conversation->status);
        $this->assertNotNull($conversation->closed_at);

        // Dua pesan baru: satu untuk pelanggan, satu jejak audit admin.
        $this->assertSame($jumlahPesanAwal + 2, Message::where('conversation_id', $conversation->id)->count());

        $pesanPelanggan = Message::where('conversation_id', $conversation->id)
            ->where('sender', Message::SENDER_BOT)
            ->where('intent', 'order_dibatalkan')
            ->first();

        $this->assertNotNull($pesanPelanggan);
        $this->assertStringContainsString('Stok habis setelah pengecekan', $pesanPelanggan->body);

        $pesanSistem = Message::where('conversation_id', $conversation->id)
            ->where('sender', Message::SENDER_SYSTEM)
            ->latest('id')
            ->first();

        $this->assertNotNull($pesanSistem);
        $this->assertStringContainsString($order->invoice_no, $pesanSistem->body);
    }

    public function test_cancelling_without_reason_still_closes_conversation(): void
    {
        $kasir = $this->kasir();
        $order = $this->buatOrderChat($kasir, 'Pelanggan Tanpa Alasan');

        $this->actingAs($kasir)->post(route('orders.cancel', $order))->assertRedirect();

        $order->refresh();
        $conversation = Conversation::findOrFail($order->conversation_id);

        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertNull($order->cancel_reason);
        $this->assertSame(Conversation::STATUS_CLOSED, $conversation->status);
    }

    public function test_cancelling_pos_order_without_conversation_does_not_error(): void
    {
        $kasir = $this->kasir();

        $produk = Product::firstOrCreate(
            ['sku' => 'TEST-POS1'],
            [
                'name' => 'Kangkung Segar',
                'category' => 'Sayuran Daun',
                'unit' => 'pack',
                'price' => 4500,
                'stock' => 10,
                'is_active' => true,
            ]
        );

        $order = Order::create([
            'invoice_no' => 'INV-POS-0001',
            'kasir_id' => $kasir->id,
            'customer_name' => 'Pembeli Toko',
            'shipping_type' => 'pickup',
            'shipping_cost' => 0,
            'subtotal' => 4500,
            'discount' => 0,
            'total' => 4500,
            'paid' => 4500,
            'change' => 0,
            'payment_method' => 'tunai',
            'status' => Order::STATUS_PAID,
        ]);

        $order->items()->create([
            'product_id' => $produk->id,
            'product_name' => $produk->name,
            'unit' => $produk->unit,
            'price' => 4500,
            'qty' => 1,
            'subtotal' => 4500,
        ]);

        $this->assertNull($order->conversation_id);

        $this->actingAs($kasir)
            ->post(route('orders.cancel', $order), ['cancel_reason' => 'Salah input'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame('Salah input', $order->cancel_reason);
    }

    public function test_cancelling_twice_does_not_send_duplicate_messages(): void
    {
        $kasir = $this->kasir();
        $order = $this->buatOrderChat($kasir, 'Pelanggan Dobel');

        $this->actingAs($kasir)->post(route('orders.cancel', $order), ['cancel_reason' => 'Stok habis']);
        $jumlahPesan = Message::where('conversation_id', $order->conversation_id)->count();

        $this->actingAs($kasir)->post(route('orders.cancel', $order), ['cancel_reason' => 'Stok habis']);

        $this->assertSame(
            $jumlahPesan,
            Message::where('conversation_id', $order->conversation_id)->count()
        );
    }
}
