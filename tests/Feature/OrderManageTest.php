<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManageTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_KASIR,
            'is_active' => true,
        ]);
    }

    private function produk(string $nama = 'Bayam Hijau', float $harga = 100, float $stok = 1000): Product
    {
        return Product::create([
            'sku' => 'MNG-' . uniqid(),
            'name' => $nama,
            'category' => 'Sayuran Daun',
            'unit' => 'gram',
            'price' => $harga,
            'stock' => $stok,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<int, array{product: Product, qty: float}>  $items
     */
    private function pesanan(User $kasir, array $items, array $override = []): Order
    {
        $subtotal = 0;

        foreach ($items as $baris) {
            $subtotal += (float) $baris['product']->price * (float) $baris['qty'];
        }

        $order = Order::create(array_merge([
            'invoice_no' => 'INV-MNG-' . uniqid(),
            'kasir_id' => $kasir->id,
            'customer_name' => 'Budi Tester',
            'phone' => '081234567890',
            'shipping_type' => 'kurir',
            'shipping_address' => 'Wonocolo, Surabaya',
            'shipping_cost' => 0,
            'subtotal' => $subtotal,
            'discount' => 0,
            'total' => $subtotal,
            'paid' => 0,
            'payment_method' => 'cod',
            'status' => Order::STATUS_PENDING,
        ], $override));

        foreach ($items as $baris) {
            $order->items()->create([
                'product_id' => $baris['product']->id,
                'product_name' => $baris['product']->name,
                'unit' => $baris['product']->unit,
                'price' => (float) $baris['product']->price,
                'qty' => (float) $baris['qty'],
                'subtotal' => (float) $baris['product']->price * (float) $baris['qty'],
            ]);
        }

        return $order->load('items');
    }

    private function payload(Order $order, array $items, array $override = []): array
    {
        return array_merge([
            'customer_name' => $order->customer_name,
            'phone' => $order->phone,
            'shipping_type' => $order->shipping_type,
            'shipping_address' => $order->shipping_address,
            'shipping_cost' => (float) $order->shipping_cost,
            'discount' => (float) $order->discount,
            'payment_method' => $order->payment_method,
            'status' => $order->status,
            'items' => $items,
        ], $override);
    }

    public function test_kasir_can_view_manage_page(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk();
        $this->pesanan($kasir, [['product' => $produk, 'qty' => 200]]);

        $this->actingAs($kasir)
            ->get(route('orders.manage'))
            ->assertOk()
            ->assertSee('Kelola Pesanan')
            ->assertSee('Budi Tester');
    }

    public function test_admin_cs_cannot_access_manage_page(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_CS,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('orders.manage'))->assertForbidden();
    }

    public function test_update_qty_syncs_stock_and_total(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk(stok: 1000);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 200]]);
        $item = $order->items->first();

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 300],
            ]))
            ->assertOk()
            ->assertJsonPath('saved', true)
            ->assertJsonPath('order.total', 30000);

        $this->assertDatabaseHas('order_items', ['id' => $item->id, 'qty' => 300]);
        $this->assertDatabaseHas('products', ['id' => $produk->id, 'stock' => 900]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'total' => 30000, 'paid' => 0]);
    }

    public function test_adding_and_removing_items_syncs_stock(): void
    {
        $kasir = $this->kasir();
        $bayam = $this->produk('Bayam', 100, 1000);
        $kangkung = $this->produk('Kangkung', 200, 500);

        $order = $this->pesanan($kasir, [['product' => $bayam, 'qty' => 200]]);
        $itemBayam = $order->items->first();

        // Tambah Kangkung 50 gram.
        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $itemBayam->id, 'product_id' => $bayam->id, 'qty' => 200],
                ['id' => null, 'product_id' => $kangkung->id, 'qty' => 50],
            ]))
            ->assertOk();

        $this->assertDatabaseHas('products', ['id' => $kangkung->id, 'stock' => 450]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'total' => 30000]);

        // Hapus Kangkung -> stok kembali 500.
        $order->refresh()->load('items');
        $itemBayam = $order->items->firstWhere('product_id', $bayam->id);

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $itemBayam->id, 'product_id' => $bayam->id, 'qty' => 200],
            ]))
            ->assertOk();

        $this->assertDatabaseHas('products', ['id' => $kangkung->id, 'stock' => 500]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'total' => 20000]);
    }

    public function test_cancelling_and_reactivating_order_moves_stock_correctly(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk(stok: 1000);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 200]]);
        $item = $order->items->first();

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 200],
            ], ['status' => Order::STATUS_CANCELLED]))
            ->assertOk();

        $this->assertDatabaseHas('products', ['id' => $produk->id, 'stock' => 1200]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => Order::STATUS_CANCELLED]);

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 200],
            ], ['status' => Order::STATUS_CONFIRMED]))
            ->assertOk();

        $this->assertDatabaseHas('products', ['id' => $produk->id, 'stock' => 1000]);
    }

    public function test_shipping_cost_and_discount_are_applied(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk(harga: 100);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 100]]);
        $item = $order->items->first();

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 100],
            ], [
                'shipping_cost' => 5000,
                'discount' => 1000,
            ]))
            ->assertOk()
            ->assertJsonPath('order.total', 14000);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'subtotal' => 10000,
            'shipping_cost' => 5000,
            'discount' => 1000,
            'total' => 14000,
        ]);
    }

    public function test_paid_status_sets_paid_amount(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk(harga: 500);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 2]], [
            'status' => Order::STATUS_SHIPPED,
        ]);
        $item = $order->items->first();

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 2],
            ], ['status' => Order::STATUS_PAID]))
            ->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PAID,
            'total' => 1000,
            'paid' => 1000,
        ]);
    }

    public function test_update_writes_chat_summary(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk();
        $conversation = Conversation::create([
            'channel' => 'web',
            'status' => Conversation::STATUS_HANDLED,
        ]);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 200]], [
            'conversation_id' => $conversation->id,
        ]);
        $item = $order->items->first();

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 250],
            ]))
            ->assertOk();

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'intent' => 'order_diperbarui',
        ]);

        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'status' => Conversation::STATUS_HANDLED,
        ]);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk();
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 100]]);
        $item = $order->items->first();

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 100],
            ], ['status' => 'ngawur']))
            ->assertStatus(422);
    }

    public function test_guest_cannot_update_order(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk();
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 100]]);
        $item = $order->items->first();

        $this->patchJson(route('orders.manage.update', $order), $this->payload($order, [
            ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 100],
        ]))->assertUnauthorized();
    }

    public function test_bulk_delete_restores_stock_and_soft_deletes_order(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk(stok: 1000);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 200]]);

        $this->actingAs($kasir)
            ->deleteJson(route('orders.manage.destroy-bulk'), ['ids' => [$order->id]])
            ->assertOk()
            ->assertJsonPath('deleted', true)
            ->assertJsonPath('count', 1);

        $this->assertSoftDeleted('orders', ['id' => $order->id]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_CANCELLED,
        ]);
        $this->assertDatabaseHas('products', ['id' => $produk->id, 'stock' => 1200]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $produk->id,
            'type' => StockMovement::TYPE_IN,
            'quantity' => 200,
        ]);
    }

    public function test_bulk_delete_does_not_double_restore_stock_for_cancelled_order(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk(stok: 1200);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 200]], [
            'status' => Order::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $this->actingAs($kasir)
            ->deleteJson(route('orders.manage.destroy-bulk'), ['ids' => [$order->id]])
            ->assertOk();

        $this->assertSoftDeleted('orders', ['id' => $order->id]);
        $this->assertDatabaseHas('products', ['id' => $produk->id, 'stock' => 1200]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_bulk_delete_closes_linked_conversation(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk();
        $conversation = Conversation::create([
            'channel' => 'web',
            'status' => Conversation::STATUS_HANDLED,
        ]);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 100]], [
            'conversation_id' => $conversation->id,
        ]);

        $this->actingAs($kasir)
            ->deleteJson(route('orders.manage.destroy-bulk'), ['ids' => [$order->id]])
            ->assertOk();

        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'status' => Conversation::STATUS_CLOSED,
        ]);
    }

    public function test_admin_cs_cannot_bulk_delete_orders(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_CS,
            'is_active' => true,
        ]);
        $kasir = $this->kasir();
        $produk = $this->produk();
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 100]]);

        $this->actingAs($admin)
            ->deleteJson(route('orders.manage.destroy-bulk'), ['ids' => [$order->id]])
            ->assertForbidden();

        $this->assertNotSoftDeleted('orders', ['id' => $order->id]);
    }

    public function test_invoice_number_does_not_repeat_after_soft_deleted_order(): void
    {
        $kasir = $this->kasir();
        $prefix = 'INV-' . now()->format('Ymd') . '-';

        $order = Order::create([
            'invoice_no' => $prefix . '0001',
            'kasir_id' => $kasir->id,
            'customer_name' => 'Arsip',
            'shipping_type' => 'kurir',
            'shipping_cost' => 0,
            'subtotal' => 0,
            'discount' => 0,
            'total' => 0,
            'paid' => 0,
            'payment_method' => 'tunai',
            'status' => Order::STATUS_CANCELLED,
        ]);

        $order->delete();

        $method = new \ReflectionMethod(\App\Http\Controllers\PosController::class, 'invoiceBaru');
        $method->setAccessible(true);
        $invoiceBaru = $method->invoke(app(\App\Http\Controllers\PosController::class));

        $this->assertSame($prefix . '0002', $invoiceBaru);
    }

    public function test_chat_summary_uses_pickup_label_for_shipped_status(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk();
        $conversation = Conversation::create([
            'channel' => 'web',
            'status' => Conversation::STATUS_HANDLED,
        ]);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 100]], [
            'shipping_type' => 'pickup',
            'conversation_id' => $conversation->id,
        ]);
        $item = $order->items->first();

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 100],
            ], ['status' => Order::STATUS_SHIPPED]))
            ->assertOk();

        $pesan = Message::where('conversation_id', $conversation->id)
            ->where('intent', 'order_diperbarui')
            ->latest('id')
            ->firstOrFail();

        $this->assertStringContainsString('Siap Diambil di Kebun', $pesan->body);
        $this->assertStringNotContainsString('Sedang Dikirim', $pesan->body);
    }

    public function test_chat_summary_mentions_shipping_type_change(): void
    {
        $kasir = $this->kasir();
        $produk = $this->produk();
        $conversation = Conversation::create([
            'channel' => 'web',
            'status' => Conversation::STATUS_HANDLED,
        ]);
        $order = $this->pesanan($kasir, [['product' => $produk, 'qty' => 100]], [
            'conversation_id' => $conversation->id,
        ]);
        $item = $order->items->first();

        $this->actingAs($kasir)
            ->patchJson(route('orders.manage.update', $order), $this->payload($order, [
                ['id' => $item->id, 'product_id' => $produk->id, 'qty' => 100],
            ], ['shipping_type' => 'pickup']))
            ->assertOk();

        $pesan = Message::where('conversation_id', $conversation->id)
            ->where('intent', 'order_diperbarui')
            ->latest('id')
            ->firstOrFail();

        $this->assertStringContainsString('Pengiriman: Kurir Kebun → Ambil Sendiri', $pesan->body);
    }
}
