<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN_CS,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_delete_conversation_and_it_is_marked_finished(): void
    {
        $customer = Customer::create([
            'session_token' => 'del-sess-' . uniqid(),
            'name' => 'Budi Hapus',
            'phone' => '0812000111',
        ]);

        $conversation = Conversation::create([
            'customer_id' => $customer->id,
            'channel' => 'web',
            'status' => Conversation::STATUS_WAITING,
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender' => Message::SENDER_CUSTOMER,
            'body' => 'Saya mau pesan sayur.',
        ]);

        $order = Order::create([
            'invoice_no' => 'INV-DEL-001',
            'conversation_id' => $conversation->id,
            'customer_id' => $customer->id,
            'customer_name' => 'Budi Hapus',
            'phone' => '0812000111',
            'total' => 10000,
            'payment_method' => 'cod',
            'status' => Order::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin())
            ->deleteJson("/api/conversations/{$conversation->id}")
            ->assertOk()
            ->assertJsonPath('deleted', true)
            ->assertJsonPath('id', $conversation->id);

        // Hilang dari daftar admin, ditandai selesai, tetapi tidak dihapus permanen.
        $this->assertSoftDeleted('conversations', [
            'id' => $conversation->id,
            'status' => Conversation::STATUS_CLOSED,
        ]);

        // Data pesanan tetap utuh dan tautannya tidak rusak.
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'conversation_id' => $conversation->id,
        ]);

        // Riwayat pesan tetap tersimpan untuk audit.
        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id]);
    }

    public function test_bulk_delete_only_removes_selected_conversations(): void
    {
        $admin = $this->admin();

        $a = Conversation::create(['channel' => 'web', 'status' => Conversation::STATUS_WAITING]);
        $b = Conversation::create(['channel' => 'web', 'status' => Conversation::STATUS_WAITING]);
        $c = Conversation::create(['channel' => 'web', 'status' => Conversation::STATUS_WAITING]);

        $this->actingAs($admin)
            ->deleteJson('/api/conversations', ['ids' => [$a->id, $b->id]])
            ->assertOk()
            ->assertJsonPath('deleted', true)
            ->assertJsonPath('count', 2);

        $this->assertSoftDeleted('conversations', ['id' => $a->id, 'status' => Conversation::STATUS_CLOSED]);
        $this->assertSoftDeleted('conversations', ['id' => $b->id, 'status' => Conversation::STATUS_CLOSED]);
        $this->assertDatabaseHas('conversations', ['id' => $c->id, 'deleted_at' => null]);
    }

    public function test_guest_cannot_delete_conversation(): void
    {
        $conversation = Conversation::create([
            'channel' => 'web',
            'status' => Conversation::STATUS_WAITING,
        ]);

        $this->deleteJson("/api/conversations/{$conversation->id}")->assertUnauthorized();
        $this->deleteJson('/api/conversations', ['ids' => [$conversation->id]])->assertUnauthorized();

        $this->assertDatabaseHas('conversations', ['id' => $conversation->id, 'deleted_at' => null]);
    }

    public function test_notification_count_drops_after_deleting_waiting_conversation(): void
    {
        $admin = $this->admin();

        $conversation = Conversation::create([
            'channel' => 'web',
            'status' => Conversation::STATUS_WAITING,
        ]);

        $this->actingAs($admin)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('count', 1);

        $this->actingAs($admin)
            ->deleteJson("/api/conversations/{$conversation->id}")
            ->assertOk();

        $this->actingAs($admin)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('count', 0);
    }

    public function test_customer_widget_sees_no_active_conversation_after_admin_deletes_it(): void
    {
        $customer = Customer::create([
            'session_token' => 'del-widget-' . uniqid(),
            'name' => 'Siti Hapus',
        ]);

        $conversation = Conversation::create([
            'customer_id' => $customer->id,
            'channel' => 'web',
            'status' => Conversation::STATUS_WAITING,
        ]);

        $this->actingAs($this->admin())
            ->deleteJson("/api/conversations/{$conversation->id}")
            ->assertOk();

        $this->getJson("/api/chat/{$customer->session_token}")
            ->assertOk()
            ->assertJsonPath('conversation', null)
            ->assertJsonPath('messages', []);
    }
}
