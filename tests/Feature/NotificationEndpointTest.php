<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationEndpointTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(): User
    {
        return User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);
    }

    private function percakapanMenunggu(string $nama = 'Budi Santoso'): Conversation
    {
        $customer = Customer::create([
            'name' => $nama,
            'phone' => '081234567890',
            'session_token' => 'notif-' . uniqid(),
            'channel' => 'web',
        ]);

        return Conversation::create([
            'customer_id' => $customer->id,
            'channel' => 'web',
            'status' => Conversation::STATUS_WAITING,
            'last_intent' => 'tanya_stok',
            'last_confidence' => 0.42,
            'last_message_at' => now(),
        ]);
    }

    public function test_guest_cannot_access_notification_endpoint(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
    }

    public function test_notification_endpoint_returns_counts_for_cashier(): void
    {
        $kasir = $this->kasir();
        $this->percakapanMenunggu();
        $this->percakapanMenunggu('Siti Aminah');

        Order::create([
            'invoice_no' => 'INV-NOTIF-0001',
            'customer_name' => 'Pelanggan Online',
            'shipping_type' => 'pickup',
            'shipping_cost' => 0,
            'subtotal' => 10000,
            'discount' => 0,
            'total' => 10000,
            'payment_method' => 'transfer',
            'status' => Order::STATUS_PENDING,
        ]);

        $response = $this->actingAs($kasir)->getJson('/api/notifications');

        $response->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('orders_count', 1)
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.status', Conversation::STATUS_WAITING);

        $this->assertArrayHasKey('sound_url', $response->json());
    }

    public function test_notification_endpoint_exposes_custom_sound_url(): void
    {
        $kasir = $this->kasir();

        PaymentSetting::current()->update([
            'notif_sound_path' => '/storage/sounds/notif-toko.mp3',
        ]);

        $response = $this->actingAs($kasir)->getJson('/api/notifications');

        $response->assertOk();
        $this->assertStringContainsString('/berkas/', $response->json('sound_url'));
        $this->assertStringContainsString('notif-toko.mp3', $response->json('sound_url'));
    }
}
