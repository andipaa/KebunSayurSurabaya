<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Chatbot\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sisi Admin CS: daftar percakapan, detail, ambil alih, kirim balasan.
 */
class ConversationController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    /**
     * GET /api/conversations
     */
    public function index(Request $request): JsonResponse
    {
        $query = Conversation::query()
            ->with(['customer', 'assignedUser'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $conversations = $query->limit(50)->get();

        $activeOrdersCount = \App\Models\Order::whereIn('status', [
            \App\Models\Order::STATUS_PENDING,
            \App\Models\Order::STATUS_AWAITING_PAYMENT,
        ])->count();

        return response()->json([
            'data' => ConversationResource::collection($conversations),
            'meta' => [
                'total' => Conversation::count(),
                'hari_ini' => Conversation::whereDate('created_at', today())->count(),
                'dijawab_bot' => Conversation::where('status', Conversation::STATUS_BOT)->count(),
                'menunggu_admin' => Conversation::where('status', Conversation::STATUS_WAITING)->count(),
                'ditangani_admin' => Conversation::where('status', Conversation::STATUS_HANDLED)->count(),
                'orders_active' => $activeOrdersCount,
            ],
        ]);
    }

    /**
     * GET /api/conversations/{conversation}
     */
    public function show(Conversation $conversation): JsonResponse
    {
        $conversation->load(['customer', 'assignedUser']);

        return response()->json([
            'conversation' => new ConversationResource($conversation),
            'messages' => MessageResource::collection($conversation->messages()->orderBy('id')->get()),
        ]);
    }

    /**
     * POST /api/conversations/{conversation}/takeover
     * Admin mengambil alih percakapan dari Asisten AI.
     */
    public function takeover(Request $request, Conversation $conversation): JsonResponse
    {
        $admin = $this->resolveAdmin($request);

        $conversation = $this->chat->takeover($conversation, $admin);

        return response()->json([
            'conversation' => new ConversationResource($conversation->load('customer', 'assignedUser')),
            'messages' => MessageResource::collection($conversation->messages()->orderBy('id')->get()),
            'notice' => "Percakapan kini ditangani {$admin->name}.",
        ]);
    }

    /**
     * POST /api/conversations/{conversation}/messages
     * Admin/Kasir membalas sebagai manusia (bisa teks, gambar, atau keduanya).
     */
    public function store(Request $request, Conversation $conversation): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        if (empty($validated['message']) && ! $request->hasFile('image')) {
            return response()->json([
                'message' => 'Pesan atau gambar harus diisi.',
            ], 422);
        }

        $admin = $this->resolveAdmin($request);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = $file->store('chat-attachments', 'public');
            $imageUrl = '/storage/' . $path;
        }

        $text = $validated['message'] ?? ($imageUrl ? 'Mengirim lampiran gambar.' : '');

        $this->chat->adminReply($conversation, $admin, $text, $imageUrl);

        $conversation->refresh()->load(['customer', 'assignedUser']);

        return response()->json([
            'conversation' => new ConversationResource($conversation),
            'messages' => MessageResource::collection($conversation->messages()->orderBy('id')->get()),
        ], 201);
    }

    /**
     * POST /api/conversations/{conversation}/close
     * Admin menandai percakapan selesai tanpa perlu membalas lebih dulu.
     */
    public function close(Request $request, Conversation $conversation): JsonResponse
    {
        $conversation = $this->chat->close($conversation, $this->resolveAdmin($request));

        return response()->json([
            'conversation' => new ConversationResource($conversation->load('customer', 'assignedUser')),
            'messages' => MessageResource::collection($conversation->messages()->orderBy('id')->get()),
            'notice' => 'Percakapan ditandai selesai.',
        ]);
    }

    /**
     * Admin yang melakukan aksi = pengguna yang sedang masuk.
     *
     * Sebelum halaman login ada, admin ditentukan dari input `user_id` atau
     * admin CS pertama. Cara itu keliru begitu autentikasi tersedia: bila
     * Dimas mengambil alih percakapan, yang tercatat justru Budi (admin
     * dengan id terkecil).
     */
    private function resolveAdmin(Request $request): User
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Hanya pengguna yang sudah masuk yang dapat menangani percakapan.');
        }

        return $user;
    }
}
