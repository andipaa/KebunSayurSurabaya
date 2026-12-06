<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Customer;
use App\Services\Chatbot\ChatService;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sisi pelanggan (widget chatbot).
 */
class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    /**
     * POST /api/chat — pesan masuk dari widget.
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_token' => ['required', 'string', 'max:64'],
            'message' => ['required', 'string', 'max:1000'],
            'channel' => ['nullable', 'string', 'max:30'],
        ]);

        $result = $this->chat->handleIncoming(
            $validated['session_token'],
            $validated['message'],
            $validated['channel'] ?? 'web',
        );

        return response()->json([
            'conversation' => new ConversationResource($result['conversation']),
            'customer_message' => isset($result['customer_message']) ? new MessageResource($result['customer_message']) : null,
            'reply' => $result['bot_message'] ? new MessageResource($result['bot_message']) : null,
            'escalated' => $result['escalated'],
        ]);
    }

    /**
     * POST /api/chat/upload — unggah gambar/bukti bayar dari pelanggan.
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_token' => ['required', 'string', 'max:64'],
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'], // maks 5MB
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        $file = $request->file('image');
        $path = $file->store('payments', 'public');
        $url = '/storage/' . $path;

        $result = $this->chat->handleIncomingImage(
            $validated['session_token'],
            $url,
            $validated['caption'] ?? null,
            'web'
        );

        return response()->json([
            'conversation' => new ConversationResource($result['conversation']),
            'customer_message' => new MessageResource($result['customer_message']),
            'reply' => new MessageResource($result['bot_message']),
            'escalated' => $result['escalated'],
        ]);
    }

    /**
     * POST /api/chat/order — pemesanan langsung dari form chatbot (single / multi-item).
     */
    public function order(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_token' => ['required', 'string', 'max:64'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.01'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'numeric', 'min:0.01'],
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'shipping_type' => ['nullable', 'in:kurir,pickup'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', 'in:qris,transfer,cod'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        // Standarisasi items jika dikirim dalam bentuk single item
        if (empty($validated['items']) && ! empty($validated['product_id'])) {
            $validated['items'] = [
                [
                    'product_id' => (int) $validated['product_id'],
                    'quantity' => (float) ($validated['quantity'] ?? 1),
                ],
            ];
        }

        if (empty($validated['items'])) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan pilih minimal satu sayuran untuk dipesan.',
            ], 422);
        }

        try {
            $result = $this->chat->createOrderFromChat($validated['session_token'], $validated);

            return response()->json([
                'success' => true,
                'order' => $result['order'],
                'wa_link' => app(WhatsAppService::class)->waLink($result['order']),
                'conversation' => new ConversationResource($result['conversation']),
                'reply' => new MessageResource($result['bot_message']),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }
    }

    /**
     * GET /api/chat/{sessionToken} — riwayat percakapan.
     * Dipakai widget saat halaman dimuat ulang: inilah bukti percakapan
     * benar-benar tersimpan di database, bukan hanya di memori browser.
     */
    public function history(string $sessionToken): JsonResponse
    {
        $customer = Customer::where('session_token', $sessionToken)->first();

        $conversation = $customer?->conversations()->latest('id')->first();

        if (! $conversation) {
            return response()->json([
                'conversation' => null,
                'messages' => [],
            ]);
        }

        return response()->json([
            'conversation' => new ConversationResource($conversation->load('customer', 'assignedUser')),
            'messages' => MessageResource::collection($conversation->messages()->orderBy('id')->get()),
        ]);
    }
}
