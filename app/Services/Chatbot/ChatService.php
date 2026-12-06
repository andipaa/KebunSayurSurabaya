<?php

namespace App\Services\Chatbot;

use App\Enums\AnswerSource;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Intent;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Ai\AiManager;
use App\Services\Ai\AiReply;
use Illuminate\Support\Facades\DB;

/**
 * Otak alur percakapan: menyimpan pesan, memanggil AI, menimpa jawaban
 * dengan data pasti dari database sesuai kebijakan `answer_source`,
 * lalu menentukan eskalasi ke admin.
 */
class ChatService
{
    public function __construct(
        private readonly AiManager $ai,
        private readonly ProductFulfillment $fulfilment,
    ) {}

    public function confidenceThreshold(): float
    {
        return $this->ai->confidenceThreshold();
    }

    public function customerFor(string $sessionToken, string $channel = 'web'): Customer
    {
        return Customer::firstOrCreate(
            ['session_token' => $sessionToken],
            ['channel' => $channel],
        );
    }

    public function activeConversationFor(Customer $customer, string $channel = 'web'): Conversation
    {
        return $customer->conversations()
            ->where('status', '!=', Conversation::STATUS_CLOSED)
            ->latest('id')
            ->first()
            ?? $customer->conversations()->create([
                'channel' => $channel,
                'status' => Conversation::STATUS_BOT,
            ]);
    }

    /**
     * Proses satu pesan pelanggan dari awal sampai balasan tersimpan di database.
     *
     * @return array{conversation: Conversation, bot_message: ?Message, escalated: bool}
     */
    public function handleIncoming(string $sessionToken, string $text, string $channel = 'web'): array
    {
        return DB::transaction(function () use ($sessionToken, $text, $channel) {
            $customer = $this->customerFor($sessionToken, $channel);
            $customer->forceFill(['last_seen_at' => now()])->save();

            $conversation = $this->activeConversationFor($customer, $channel);

            // Ambil riwayat SEBELUM pesan baru disimpan agar tidak dobel.
            $history = $this->history($conversation);

            $customerMessage = $this->storeMessage($conversation, [
                'sender' => Message::SENDER_CUSTOMER,
                'body' => $text,
            ]);

            // Bila admin manusia sudah mengambil alih, bot berhenti membalas.
            if ($conversation->fresh()->isHandled()) {
                return [
                    'conversation' => $conversation->fresh(),
                    'customer_message' => $customerMessage,
                    'bot_message' => null,
                    'escalated' => false,
                ];
            }

            $reply = $this->ai->detect($text, ['history' => $history]);

            // Deteksi apakah pesan adalah permintaan pemesanan / pembelian sayur.
            $meta = $reply->meta ?? [];
            if ($this->fulfilment->isOrderRequest($text, $reply->intent)) {
                $parsed = $this->fulfilment->parseOrderDetails($text);
                $formPayload = $this->fulfilment->orderFormPayload($parsed['product'], $parsed['quantity']);
                $formPayload['customer_name'] = $customer->name ?? '';
                $formPayload['phone'] = $customer->phone ?? '';

                $meta['order_form'] = $formPayload;

                $replyText = $parsed['product']
                    ? "Siap! Formulir pemesanan untuk **{$parsed['product']->name}** sudah saya siapkan di bawah. Silakan lengkapi data pengiriman dan pilih metode pembayaran (QRIS, Transfer Bank, atau COD)."
                    : "Tentu! Silakan pilih sayuran dan lengkapi formulir pemesanan di bawah ini. Tim kami akan menyiapkan sayur segar langsung dari kebun.";

                $reply = new \App\Services\Ai\AiReply(
                    intent: 'cara_order',
                    confidence: 0.95,
                    text: $replyText,
                    provider: 'fulfilment',
                    meta: $meta,
                );
            } else {
                // Kebijakan jawaban: katalog FAQ-lah yang menentukan sumber kalimat,
                // bukan model bahasa. Lihat App\Enums\AnswerSource.
                $reply = $this->applyAnswerPolicy($reply, $text);
                if (! empty($reply->meta)) {
                    $meta = array_merge($meta, $reply->meta);
                }
            }

            // Lampirkan kartu lokasi interaktif jika pertanyaan mengenai lokasi kebun
            $lowerText = mb_strtolower($text);
            if ($reply->intent === 'lokasi' || str_contains($lowerText, 'lokasi') || str_contains($lowerText, 'alamat') || str_contains($lowerText, 'maps') || str_contains($lowerText, 'peta')) {
                $meta['location_card'] = [
                    'title' => 'Kebun Sayur Surabaya',
                    'address' => 'Injoko, Jl. Gayung Kebonsari XI No.15, Ketintang, Kec. Gayungan, Surabaya, Jawa Timur 60235',
                    'maps_url' => 'https://maps.app.goo.gl/pEGtUowDX9Q9esci7',
                    'embed_url' => 'https://maps.google.com/maps?q=Gayung+Kebonsari+XI+No.15,+Surabaya&t=&z=16&ie=UTF8&iwloc=&output=embed',
                ];
            }

            $escalated = $reply->needsEscalation($this->confidenceThreshold());

            $botMessage = $this->storeMessage($conversation, [
                'sender' => Message::SENDER_BOT,
                'body' => $reply->text,
                'intent' => $reply->intent,
                'confidence' => $reply->confidence,
                'provider' => $reply->provider,
                'response_ms' => $reply->meta['latency_ms'] ?? null,
                'meta' => $meta,
            ]);

            if ($escalated) {
                $this->storeMessage($conversation, [
                    'sender' => Message::SENDER_SYSTEM,
                    'body' => $this->escalationNote($reply),
                ]);
            }

            // Sekali masuk antrean Admin, percakapan TETAP di sana sampai
            // benar-benar diambil alih. Tanpa aturan ini, pesan berikutnya yang
            // berkeyakinan tinggi bisa menghapusnya dari antrean tanpa jejak.
            $sedangMenunggu = $conversation->fresh()->isWaitingForAdmin();

            $conversation->forceFill([
                'status' => ($escalated || $sedangMenunggu)
                    ? Conversation::STATUS_WAITING
                    : Conversation::STATUS_BOT,
                'last_intent' => $reply->intent,
                'last_confidence' => $reply->confidence,
                'last_message_at' => now(),
            ])->save();

            return [
                'conversation' => $conversation->fresh(),
                'customer_message' => $customerMessage,
                'bot_message' => $botMessage,
                'escalated' => $escalated,
            ];
        });
    }

    /**
     * Pelanggan mengirim berkas gambar (bukti bayar, foto sayur, dll).
     * Otomatis dialihkan ke antrean Admin/Kasir untuk verifikasi.
     *
     * @return array{conversation: Conversation, customer_message: Message, bot_message: Message, escalated: bool}
     */
    public function handleIncomingImage(string $sessionToken, string $imageUrl, ?string $caption = null, string $channel = 'web'): array
    {
        return DB::transaction(function () use ($sessionToken, $imageUrl, $caption, $channel) {
            $customer = $this->customerFor($sessionToken, $channel);
            $customer->forceFill(['last_seen_at' => now()])->save();

            $conversation = $this->activeConversationFor($customer, $channel);

            $textBody = $caption ? $caption : 'Mengirim lampiran bukti pembayaran.';

            // Cari pesanan aktif terakhir milik pelanggan ini yang belum lunas
            $activeOrder = \App\Models\Order::where('customer_id', $customer->id)
                ->whereIn('status', [\App\Models\Order::STATUS_AWAITING_PAYMENT, \App\Models\Order::STATUS_PENDING])
                ->latest('id')
                ->first();

            if ($activeOrder) {
                $activeOrder->update([
                    'payment_proof' => $imageUrl,
                    'status' => \App\Models\Order::STATUS_PENDING,
                ]);
            }

            $customerMessage = $this->storeMessage($conversation, [
                'sender' => Message::SENDER_CUSTOMER,
                'body' => $textBody,
                'meta' => [
                    'image' => $imageUrl,
                    'type' => 'payment_proof',
                    'order_id' => $activeOrder?->id,
                    'invoice_no' => $activeOrder?->invoice_no,
                ],
            ]);

            $botReplyText = $activeOrder
                ? "Terima kasih! Bukti transfer untuk pesanan **{$activeOrder->invoice_no}** sudah kami terima. Kasir kami sedang memverifikasi pembayaran Anda. Mohon tunggu sebentar ya kak!"
                : 'Terima kasih! Bukti pembayaran sudah kami terima. Kasir/Admin kami sedang memverifikasi dan akan segera memproses pesanan Anda.';

            $botMessage = $this->storeMessage($conversation, [
                'sender' => Message::SENDER_BOT,
                'body' => $botReplyText,
                'intent' => 'bukti_bayar',
                'confidence' => 1.0,
                'provider' => 'system',
            ]);

            $systemNote = $activeOrder
                ? "Pelanggan mengunggah bukti pembayaran untuk pesanan {$activeOrder->invoice_no}. Menunggu konfirmasi kasir."
                : 'Pelanggan mengirim bukti transfer/pembayaran. Menunggu konfirmasi kasir.';

            $this->storeMessage($conversation, [
                'sender' => Message::SENDER_SYSTEM,
                'body' => $systemNote,
            ]);

            $conversation->forceFill([
                'status' => Conversation::STATUS_WAITING,
                'last_intent' => 'bukti_bayar',
                'last_confidence' => 1.0,
                'last_message_at' => now(),
            ])->save();

            return [
                'conversation' => $conversation->fresh(),
                'customer_message' => $customerMessage,
                'bot_message' => $botMessage,
                'escalated' => true,
            ];
        });
    }

    public function takeover(Conversation $conversation, User $admin): Conversation
    {
        $conversation->forceFill([
            'status' => Conversation::STATUS_HANDLED,
            'assigned_user_id' => $admin->id,
        ])->save();

        $this->storeMessage($conversation, [
            'sender' => Message::SENDER_SYSTEM,
            'body' => "Admin {$admin->name} telah mengambil alih percakapan ini.",
        ]);

        return $conversation->fresh();
    }

    public function adminReply(Conversation $conversation, User $admin, string $text, ?string $imageUrl = null): Message
    {
        if (! $conversation->isHandled()) {
            $conversation = $this->takeover($conversation, $admin);
        }

        $payload = [
            'sender' => Message::SENDER_ADMIN,
            'user_id' => $admin->id,
            'body' => $text,
        ];

        if ($imageUrl) {
            $payload['meta'] = ['image' => $imageUrl];
        }

        $message = $this->storeMessage($conversation, $payload);

        $conversation->forceFill([
            'status' => Conversation::STATUS_HANDLED,
            'last_message_at' => now(),
        ])->save();

        return $message;
    }

    public function close(Conversation $conversation, ?User $admin = null): Conversation
    {
        $conversation->forceFill([
            'status' => Conversation::STATUS_CLOSED,
            'closed_at' => now(),
        ])->save();

        // Jejak siapa yang menutup tercatat di riwayat, bukan hilang begitu saja.
        if ($admin) {
            $this->storeMessage($conversation, [
                'sender' => Message::SENDER_SYSTEM,
                'body' => "Percakapan ditandai selesai oleh {$admin->name}.",
            ]);
        }

        return $conversation->fresh();
    }

    /**
     * Buat pesanan baru langsung dari form pemesanan interaktif di chatbot.
     *
     * @param array{product_id: int, quantity: float, customer_name: string, phone: string, shipping_address: string, payment_method: string, note?: ?string} $data
     * @return array{order: \App\Models\Order, conversation: Conversation, bot_message: Message}
     */
    public function createOrderFromChat(string $sessionToken, array $data, string $channel = 'web'): array
    {
        return DB::transaction(function () use ($sessionToken, $data, $channel) {
            $customer = $this->customerFor($sessionToken, $channel);
            $customer->forceFill([
                'name' => $data['customer_name'],
                'phone' => $data['phone'],
                'last_seen_at' => now(),
            ])->save();

            $conversation = $this->activeConversationFor($customer, $channel);

            // Olah seluruh baris item pesanan
            $itemsData = $data['items'] ?? [];
            if (empty($itemsData) && ! empty($data['product_id'])) {
                $itemsData = [
                    [
                        'product_id' => (int) $data['product_id'],
                        'quantity' => (float) ($data['quantity'] ?? 1),
                    ],
                ];
            }

            if (empty($itemsData)) {
                throw new \InvalidArgumentException('Silakan pilih minimal satu sayuran.');
            }

            $orderLines = [];
            $totalSubtotal = 0.0;

            foreach ($itemsData as $rawItem) {
                $productId = (int) $rawItem['product_id'];
                $qty = round((float) $rawItem['quantity'], 2);

                if ($qty <= 0) {
                    continue;
                }

                $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();

                if (! $product->is_active) {
                    throw new \InvalidArgumentException("Sayuran {$product->name} sedang tidak dijual.");
                }

                $stokTersedia = (float) $product->stock;
                if ($qty > $stokTersedia) {
                    throw new \InvalidArgumentException("Stok {$product->name} tidak mencukupi (sisa {$product->formattedStock()} {$product->unit}).");
                }

                $price = (float) $product->price;
                $lineSubtotal = round($price * $qty, 2);
                $totalSubtotal += $lineSubtotal;

                $orderLines[] = [
                    'product' => $product,
                    'price' => $price,
                    'qty' => $qty,
                    'unit' => $product->unit,
                    'subtotal' => $lineSubtotal,
                    'stok_lama' => $stokTersedia,
                ];
            }

            if (empty($orderLines)) {
                throw new \InvalidArgumentException('Tidak ada sayuran yang valid untuk dipesan.');
            }

            $invoiceNo = 'INV-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));
            $isCod = $data['payment_method'] === 'cod';
            $initialStatus = $isCod ? \App\Models\Order::STATUS_PENDING : \App\Models\Order::STATUS_AWAITING_PAYMENT;

            $shippingType = $data['shipping_type'] ?? 'kurir';
            $setting = \App\Models\PaymentSetting::current();
            $shippingCost = $shippingType === 'kurir' ? (float) $setting->courier_cost : 0.0;
            $grandTotal = round($totalSubtotal + $shippingCost, 2);

            $order = \App\Models\Order::create([
                'invoice_no' => $invoiceNo,
                'kasir_id' => null,
                'customer_id' => $customer->id,
                'conversation_id' => $conversation->id,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'shipping_type' => $shippingType,
                'shipping_cost' => $shippingCost,
                'shipping_address' => $data['shipping_address'],
                'subtotal' => $totalSubtotal,
                'discount' => 0,
                'total' => $grandTotal,
                'paid' => 0,
                'change' => 0,
                'payment_method' => $data['payment_method'],
                'status' => $initialStatus,
                'note' => $data['note'] ?? null,
            ]);

            $summaryItems = [];
            $chatDesc = [];

            foreach ($orderLines as $line) {
                \App\Models\OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'price' => $line['price'],
                    'qty' => $line['qty'],
                    'unit' => $line['unit'],
                    'subtotal' => $line['subtotal'],
                ]);

                // Kurangi stok
                $p = $line['product'];
                $p->stock = round($line['stok_lama'] - $line['qty'], 2);
                $p->save();

                \App\Models\StockMovement::create([
                    'product_id' => $p->id,
                    'user_id' => null,
                    'type' => 'keluar',
                    'quantity' => -$line['qty'],
                    'stock_before' => $line['stok_lama'],
                    'stock_after' => $p->stock,
                    'note' => "Pesanan online chatbot {$order->invoice_no}",
                ]);

                $summaryItems[] = [
                    'name' => $p->name,
                    'qty' => $line['qty'],
                    'unit' => $line['unit'],
                    'price' => $line['price'],
                    'subtotal' => $line['subtotal'],
                ];

                $chatDesc[] = "• {$p->name} ({$line['qty']} {$line['unit']})";
            }

            // Catat pesan customer di chat
            $itemsText = implode("\n", $chatDesc);
            $shippingLabel = $shippingType === 'pickup' ? 'Ambil Sendiri di Kebun (Pickup)' : 'Diantar Kurir Kebun';
            $this->storeMessage($conversation, [
                'sender' => Message::SENDER_CUSTOMER,
                'body' => "Saya memesan sayur segar:\n{$itemsText}\nPengiriman: {$shippingLabel}\nAlamat: {$data['shipping_address']}\nMetode: " . strtoupper($data['payment_method']),
            ]);

            // Meta ringkasan order
            $firstProduct = $orderLines[0]['product'];
            $orderSummary = [
                'id' => $order->id,
                'invoice_no' => $order->invoice_no,
                'items' => $summaryItems,
                'product_name' => count($summaryItems) === 1 ? $firstProduct->name : ($firstProduct->name . ' + ' . (count($summaryItems) - 1) . ' lainnya'),
                'subtotal' => $totalSubtotal,
                'shipping_cost' => $shippingCost,
                'shipping_type' => $shippingType,
                'total' => $grandTotal,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'shipping_address' => $data['shipping_address'],
                'payment_method' => $data['payment_method'],
                'status' => $initialStatus,
                'wa_link' => app(\App\Services\WhatsApp\WhatsAppService::class)->waLink($order),
            ];

            $botBody = $shippingType === 'pickup'
                ? "Pesanan Anda berhasil dicatat dengan nomor **{$order->invoice_no}**! Tim kebun kami akan menyiapkan & menimbang pesanan Anda. Sayuran dapat diambil langsung di Kebun Wonocolo (Senin–Sabtu 07.00–17.00 WIB)."
                : "Pesanan Anda berhasil dicatat dengan nomor **{$order->invoice_no}**! Tim kebun kami akan menyiapkan & menimbang pesanan Anda. Pengiriman kurir dilakukan pukul {$setting->delivery_hours} (pesanan di atas jam tersebut dikirim besok pagi).";

            $botMessage = $this->storeMessage($conversation, [
                'sender' => Message::SENDER_BOT,
                'body' => $botBody,
                'intent' => 'order_dibuat',
                'confidence' => 1.0,
                'provider' => 'system',
                'meta' => [
                    'order_summary' => $orderSummary,
                    'qris' => $data['payment_method'] === 'qris',
                ],
            ]);

            $this->storeMessage($conversation, [
                'sender' => Message::SENDER_SYSTEM,
                'body' => "Pesanan baru {$order->invoice_no} senilai Rp" . number_format($grandTotal, 0, ',', '.') . " (" . strtoupper($data['payment_method']) . ", {$shippingLabel}) dibuat oleh pelanggan. Menunggu konfirmasi kasir.",
            ]);

            $conversation->forceFill([
                'status' => Conversation::STATUS_WAITING,
                'last_intent' => 'order_dibuat',
                'last_confidence' => 1.0,
                'last_message_at' => now(),
            ])->save();

            return [
                'order' => $order,
                'conversation' => $conversation->fresh(),
                'bot_message' => $botMessage,
            ];
        });
    }

    /**
     * Terapkan sumber jawaban yang dipilih Admin CS di halaman FAQ & Intent.
     *
     * Inilah satu-satunya tempat yang memutuskan sebuah kalimat boleh ditulis
     * AI atau harus diambil dari database. Karena katalognya ada di database
     * (bukan di kode), Admin CS bisa menambah jawaban baru tanpa deploy.
     */
    private function applyAnswerPolicy(AiReply $reply, string $text): AiReply
    {
        $intent = Intent::where('name', $reply->intent)->first();

        // Intent di luar katalog: serahkan ke AI, eskalasi mengikuti ambang keyakinan.
        if (! $intent) {
            return $reply;
        }

        return match ($intent->answerSource()) {
            AnswerSource::Produk => $reply->withText(
                $this->fulfilment->answer($intent->name, $text)
            ),

            // Kalimat tetap dari database. Bila templatnya kosong, JANGAN timpa
            // jawaban AI dengan teks kosong — biarkan AI yang menjawab.
            AnswerSource::Templat => ($kalimat = $intent->authoritativeAnswer())
                ? $reply->withText($kalimat)
                : $reply,

            // Katalog yang menentukan eskalasi, bukan penilaian model bahasa.
            AnswerSource::Admin => $reply->flaggingForHuman(),

            AnswerSource::Ai => $reply,
        };
    }

    /**
     * Catatan sistem saat percakapan dieskalasi ke admin.
     */
    private function escalationNote(AiReply $reply): string
    {
        return 'Percakapan diteruskan ke Admin karena di luar konteks.';
    }

    private function storeMessage(Conversation $conversation, array $attributes): Message
    {
        $message = $conversation->messages()->create($attributes);

        $conversation->forceFill([
            'message_count' => $conversation->messages()->count(),
            'last_message_at' => $message->created_at ?? now(),
        ])->save();

        return $message;
    }

    /**
     * Riwayat singkat untuk konteks model bahasa (maksimal 6 giliran terakhir).
     */
    private function history(Conversation $conversation): array
    {
        return $conversation->messages()
            ->whereIn('sender', [Message::SENDER_CUSTOMER, Message::SENDER_BOT])
            ->latest('id')
            ->limit(6)
            ->get()
            ->reverse()
            ->map(fn (Message $message) => [
                'role' => $message->sender === Message::SENDER_CUSTOMER ? 'customer' : 'bot',
                'content' => $message->body,
            ])
            ->values()
            ->all();
    }
}
