<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Daftar & detail transaksi kasir, termasuk pembatalan.
 */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');
        $tanggal = (string) $request->query('tanggal', '');

        $query = Order::query()->with(['kasir', 'items'])->latest('id');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('invoice_no', 'like', "%{$cari}%")
                    ->orWhere('customer_name', 'like', "%{$cari}%");
            });
        }

        if (in_array($status, [
            Order::STATUS_PAID,
            Order::STATUS_CANCELLED,
            Order::STATUS_PENDING,
            Order::STATUS_AWAITING_PAYMENT,
            Order::STATUS_CONFIRMED,
            Order::STATUS_SHIPPED,
        ], true)) {
            $query->where('status', $status);
        }

        if ($tanggal !== '') {
            $query->whereDate('created_at', $tanggal);
        }

        $ringkasan = [
            'jumlah' => Order::paid()->whereDate('created_at', today())->count(),
            'omzet' => (float) Order::paid()->whereDate('created_at', today())->sum('total'),
            'menunggu' => Order::whereIn('status', [Order::STATUS_PENDING, Order::STATUS_AWAITING_PAYMENT])->count(),
            'dibatalkan' => Order::where('status', Order::STATUS_CANCELLED)->whereDate('created_at', today())->count(),
        ];

        return view('orders.index', [
            'pesanan'       => $query->paginate(20)->withQueryString(),
            'ringkasan'     => $ringkasan,
            'cari'          => $cari,
            'status'        => $status,
            'tanggal'       => $tanggal,
            'semuaOrderLog' => auth()->user()?->isPemilik()
                ? Order::select('id', 'invoice_no', 'created_at')->latest('id')->limit(500)->get()
                : collect(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'kasir']);

        return view('orders.show', ['pesanan' => $order]);
    }

    /**
     * Batalkan transaksi & kembalikan stok. Riwayat stok tetap mencatat
     * pengembalian itu supaya alurnya bisa diaudit.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($order->isCancelled()) {
            return back()->with('status', 'Transaksi ini sudah dibatalkan sebelumnya.');
        }

        $validated = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $alasan = trim((string) ($validated['cancel_reason'] ?? ''));

        DB::transaction(function () use ($request, $order, $alasan) {
            $terkunci = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($terkunci->isCancelled()) {
                return;
            }

            foreach ($terkunci->items as $item) {
                $produk = $item->product;

                if (! $produk) {
                    continue;
                }

                $stokLama = (float) $produk->stock;
                $stokBaru = round($stokLama + (float) $item->qty, 2);

                $produk->forceFill(['stock' => $stokBaru])->save();

                StockController::catatGerak(
                    $produk,
                    $request->user()?->id,
                    StockMovement::TYPE_IN,
                    (float) $item->qty,
                    $stokLama,
                    $stokBaru,
                    "Pembatalan {$terkunci->invoice_no}",
                );
            }

            $terkunci->forceFill([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancel_reason' => $alasan !== '' ? $alasan : null,
            ])->save();

            // Tutup percakapan pelanggan agar kotak masuk ikut tertandai selesai,
            // sama seperti alur pesanan yang diselesaikan dan dilunasi.
            if ($terkunci->conversation_id) {
                $conversation = \App\Models\Conversation::find($terkunci->conversation_id);

                if ($conversation && $conversation->status !== \App\Models\Conversation::STATUS_CLOSED) {
                    $nama = $terkunci->customer_name ?: 'kak';

                    $pesan = "Halo kak {$nama}, mohon maaf pesanan **{$terkunci->invoice_no}** tidak dapat kami proses dan telah dibatalkan."
                        . ($alasan !== '' ? " Alasan: {$alasan}." : '')
                        . ' Stok sayur sudah dikembalikan ke katalog. Jika ingin memesan ulang atau ada pertanyaan, silakan balas chat ini ya kak.';

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_BOT,
                        'body' => $pesan,
                        'intent' => 'order_dibatalkan',
                        'confidence' => 1.0,
                        'provider' => 'system',
                    ]);

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_SYSTEM,
                        'body' => "Kasir {$request->user()->name} membatalkan pesanan {$terkunci->invoice_no}"
                            . ($alasan !== '' ? " (alasan: {$alasan})" : '')
                            . ' dan mengembalikan stok.',
                    ]);

                    $conversation->forceFill([
                        'status' => \App\Models\Conversation::STATUS_CLOSED,
                        'closed_at' => now(),
                        'last_message_at' => now(),
                    ])->save();
                }
            }
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Transaksi {$order->invoice_no} dibatalkan dan stok dikembalikan.");
    }

    /**
     * Tahap 1: Konfirmasi pesanan oleh kasir (cek stok fisik & sayur disiapkan).
     */
    public function confirm(Request $request, Order $order): RedirectResponse
    {
        if ($order->isCancelled()) {
            return back()->with('status', 'Transaksi yang sudah dibatalkan tidak dapat dikonfirmasi.');
        }

        if ($order->status === Order::STATUS_PAID) {
            return back()->with('status', 'Transaksi ini sudah selesai dan lunas.');
        }

        DB::transaction(function () use ($request, $order) {
            $terkunci = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $terkunci->forceFill([
                'status' => Order::STATUS_CONFIRMED,
                'kasir_id' => $request->user()->id,
            ])->save();

            if ($terkunci->conversation_id) {
                $conversation = \App\Models\Conversation::find($terkunci->conversation_id);
                if ($conversation) {
                    $pesan = $terkunci->isPickup()
                        ? "Halo kak {$terkunci->customer_name}, pesanan **{$terkunci->invoice_no}** telah dikonfirmasi oleh Kasir {$request->user()->name}.\nSayuran segar Anda sedang dipanen, ditimbang riil, dan dipacking. Kami akan mengabari lagi begitu pesanan **siap diambil** di Kebun Sayur Surabaya."
                        : "Halo kak {$terkunci->customer_name}, pesanan **{$terkunci->invoice_no}** telah dikonfirmasi oleh Kasir {$request->user()->name}.\nSayuran segar Anda sedang disiapkan dan dipacking oleh tim kebun kami.";

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_BOT,
                        'body' => $pesan,
                        'intent' => 'order_dikonfirmasi',
                        'confidence' => 1.0,
                        'provider' => 'system',
                    ]);

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_SYSTEM,
                        'body' => $terkunci->isPickup()
                            ? "Kasir {$request->user()->name} mengonfirmasi pesanan {$terkunci->invoice_no}. Sayuran sedang disiapkan & ditimbang untuk diambil di kebun."
                            : "Kasir {$request->user()->name} mengonfirmasi pesanan {$terkunci->invoice_no}. Sayuran sedang disiapkan untuk pengiriman kurir.",
                    ]);

                    $conversation->forceFill([
                        'status' => \App\Models\Conversation::STATUS_HANDLED,
                        'last_message_at' => now(),
                    ])->save();
                }
            }
        });

        $suksesMsg = $order->isPickup()
            ? "Pesanan {$order->invoice_no} berhasil dikonfirmasi dan sedang disiapkan. Tandai \"Siap Diambil\" setelah penimbangan selesai."
            : "Pesanan {$order->invoice_no} berhasil dikonfirmasi dan sedang disiapkan.";

        return back()->with('status', $suksesMsg);
    }

    /**
     * Tahap 2: Pesanan siap diproses — diantar kurir (kurir) atau siap diambil (pickup).
     */
    public function ship(Request $request, Order $order): RedirectResponse
    {
        if ($order->isCancelled()) {
            return back()->with('status', 'Transaksi yang sudah dibatalkan tidak dapat diproses.');
        }

        if ($order->status === Order::STATUS_PAID) {
            return back()->with('status', 'Transaksi ini sudah selesai dan lunas.');
        }

        $pickup = $order->isPickup();

        DB::transaction(function () use ($request, $order, $pickup) {
            $terkunci = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $terkunci->forceFill([
                'status' => Order::STATUS_SHIPPED,
                'kasir_id' => $request->user()->id,
            ])->save();

            if ($terkunci->conversation_id) {
                $conversation = \App\Models\Conversation::find($terkunci->conversation_id);

                if ($conversation) {
                    if ($pickup) {
                        $setting = \App\Models\PaymentSetting::current();

                        $pesan = "Halo kak {$terkunci->customer_name}, pesanan **{$terkunci->invoice_no}** sudah selesai ditimbang dan **SIAP DIAMBIL** di Kebun Sayur Surabaya.\n"
                            . "Lokasi: Jl. Injoko Gayung Kebonsari No. 10A, Wonocolo, Surabaya.\n"
                            . "Jam buka: {$setting->operational_hours}.\n"
                            . 'Total yang dibayarkan di kasir: **Rp' . number_format((float) $terkunci->total, 0, ',', '.') . '** (Tunai / QRIS / Transfer).';

                        $intent = 'order_siap_diambil';
                        $systemBody = "Kasir {$request->user()->name} menandai pesanan {$terkunci->invoice_no} SIAP DIAMBIL di kebun.";
                    } else {
                        $pesan = "Halo kak {$terkunci->customer_name}, pesanan **{$terkunci->invoice_no}** sedang dalam perjalanan diantar kurir ke alamat Anda:\n{$terkunci->shipping_address}.\nTotal yang perlu dibayarkan saat sayur tiba: **Rp" . number_format((float) $terkunci->total, 0, ',', '.') . '** (Tunai / Transfer ke Kurir).';

                        $intent = 'order_dikirim';
                        $systemBody = "Kasir {$request->user()->name} memperbarui status pesanan {$terkunci->invoice_no} menjadi Dalam Pengiriman.";
                    }

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_BOT,
                        'body' => $pesan,
                        'intent' => $intent,
                        'confidence' => 1.0,
                        'provider' => 'system',
                    ]);

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_SYSTEM,
                        'body' => $systemBody,
                    ]);

                    $conversation->forceFill([
                        'status' => \App\Models\Conversation::STATUS_HANDLED,
                        'last_message_at' => now(),
                    ])->save();
                }
            }
        });

        $pesanSukses = $pickup
            ? "Pesanan {$order->invoice_no} ditandai SIAP DIAMBIL di kebun."
            : "Pesanan {$order->invoice_no} berhasil diubah statusnya menjadi Sedang Dikirim.";

        return back()->with('status', $pesanSukses);
    }

    /**
     * Tahap 3: Pesanan sampai di lokasi, customer bayar, kasir upload bukti & selesaikan lunas.
     */
    public function complete(Request $request, Order $order): RedirectResponse
    {
        if ($order->status === Order::STATUS_PAID) {
            return back()->with('status', 'Transaksi ini sudah selesai dan lunas.');
        }

        if ($order->isCancelled()) {
            return back()->with('status', 'Transaksi yang sudah dibatalkan tidak dapat diselesaikan.');
        }

        $request->validate([
            'payment_proof' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $buktiPath = null;
        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $simpan = $file->store('orders', 'public');
            $buktiPath = '/storage/' . $simpan;
        }

        DB::transaction(function () use ($request, $order, $buktiPath) {
            $terkunci = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $updateData = [
                'status' => Order::STATUS_PAID,
                'kasir_id' => $request->user()->id,
                'paid' => $terkunci->total,
            ];

            if ($buktiPath) {
                $updateData['payment_proof'] = $buktiPath;
            }

            $terkunci->forceFill($updateData)->save();

            if ($terkunci->conversation_id) {
                $conversation = \App\Models\Conversation::find($terkunci->conversation_id);
                if ($conversation) {
                    $pesan = $terkunci->isPickup()
                        ? "Halo kak {$terkunci->customer_name}, pesanan **{$terkunci->invoice_no}** telah diambil di kebun dan pembayaran telah dicatat lunas oleh Kasir {$request->user()->name}.\nTerima kasih banyak telah berbelanja sayur segar hidroponik di Kebun Sayur Surabaya!"
                        : "Halo kak {$terkunci->customer_name}, pesanan **{$terkunci->invoice_no}** telah diterima dan pembayaran telah dicatat lunas oleh Kasir {$request->user()->name}.\nTerima kasih banyak telah berbelanja sayur segar hidroponik di Kebun Sayur Surabaya!";

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_BOT,
                        'body' => $pesan,
                        'intent' => 'order_selesai',
                        'confidence' => 1.0,
                        'provider' => 'system',
                    ]);

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_SYSTEM,
                        'body' => "Kasir {$request->user()->name} menyelesaikan pesanan {$terkunci->invoice_no} dan mencatat pembayaran lunas" . ($buktiPath ? " (dengan bukti pembayaran)." : "."),
                    ]);

                    $conversation->forceFill([
                        'status' => \App\Models\Conversation::STATUS_CLOSED,
                        'closed_at' => now(),
                        'last_message_at' => now(),
                    ])->save();
                }
            }
        });

        return back()->with('status', "Pesanan {$order->invoice_no} berhasil diselesaikan dan dicatat lunas.");
    }

    /**
     * Penyesuaian gramasi timbangan riil oleh kasir sebelum verifikasi pesanan.
     * Mengupdate qty order_items, total pesanan, memotong/mengembalikan stok produk,
     * serta mencatat mutasi stok dan pesan pemberitahuan di chat pelanggan.
     */
    public function adjustWeights(Request $request, Order $order): RedirectResponse
    {
        if ($order->status === Order::STATUS_PAID) {
            return back()->with('status', 'Pesanan yang sudah lunas tidak dapat diubah timbangannya.');
        }

        if ($order->isCancelled()) {
            return back()->with('status', 'Pesanan yang sudah dibatalkan tidak dapat diubah timbangannya.');
        }

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.item_id' => ['required', 'integer', 'exists:order_items,id'],
            'items.*.qty' => ['required', 'numeric', 'min:1'],
        ]);

        $logPerubahan = [];

        DB::transaction(function () use ($request, $order, $validated, &$logPerubahan) {
            $terkunciOrder = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $totalSubtotalBaru = 0.0;

            foreach ($validated['items'] as $inputItem) {
                $orderItem = \App\Models\OrderItem::where('order_id', $terkunciOrder->id)
                    ->where('id', $inputItem['item_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $orderItem) {
                    continue;
                }

                $qtyLama = (float) $orderItem->qty;
                $qtyBaru = round((float) $inputItem['qty'], 2);

                if ($qtyLama === $qtyBaru) {
                    $totalSubtotalBaru += (float) $orderItem->subtotal;
                    continue;
                }

                $selisihQty = round($qtyBaru - $qtyLama, 2); // positif = kelebihan berat, negatif = kurang
                $hargaPerUnit = (float) $orderItem->price;
                $subtotalBaru = round($hargaPerUnit * $qtyBaru, 2);

                // Update item order
                $orderItem->update([
                    'qty' => $qtyBaru,
                    'subtotal' => $subtotalBaru,
                ]);

                $totalSubtotalBaru += $subtotalBaru;

                // Update stok produk & catat mutasi jika ada produknya
                if ($orderItem->product_id) {
                    $product = Product::whereKey($orderItem->product_id)->lockForUpdate()->first();
                    if ($product) {
                        $stokLama = (float) $product->stock;
                        // Jika selisih positif (+100g), stok produk berkurang lagi 100g
                        $stokBaru = round($stokLama - $selisihQty, 2);
                        $product->forceFill(['stock' => $stokBaru])->save();

                        StockController::catatGerak(
                            $product,
                            $request->user()?->id,
                            $selisihQty > 0 ? StockMovement::TYPE_OUT : StockMovement::TYPE_IN,
                            -$selisihQty,
                            $stokLama,
                            $stokBaru,
                            "Koreksi timbangan riil {$terkunciOrder->invoice_no} ({$orderItem->product_name}: {$qtyLama} -> {$qtyBaru} {$orderItem->unit})",
                        );
                    }
                }

                $logPerubahan[] = "{$orderItem->product_name}: {$qtyLama} {$orderItem->unit} -> {$qtyBaru} {$orderItem->unit}";
            }

            // Hitung ulang total order (tetap menghormati ongkir & diskon).
            $totalBaru = max(0, round(
                $totalSubtotalBaru + (float) $terkunciOrder->shipping_cost - (float) $terkunciOrder->discount,
                2,
            ));

            $terkunciOrder->forceFill([
                'subtotal' => $totalSubtotalBaru,
                'total' => $totalBaru,
            ])->save();

            // Notifikasi ke percakapan chat jika ada perubahan
            if (! empty($logPerubahan) && $terkunciOrder->conversation_id) {
                $conversation = \App\Models\Conversation::find($terkunciOrder->conversation_id);
                if ($conversation) {
                    $rincianTeks = implode(', ', $logPerubahan);
                    $pesan = "Halo kak {$terkunciOrder->customer_name}, pesanan sayur Anda telah ditimbang riil oleh kebun:\n• {$rincianTeks}\nTotal tagihan disesuaikan menjadi **Rp" . number_format($totalSubtotalBaru, 0, ',', '.') . "**.";

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_BOT,
                        'body' => $pesan,
                        'intent' => 'penyesuaian_timbangan',
                        'confidence' => 1.0,
                        'provider' => 'system',
                    ]);

                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'sender' => \App\Models\Message::SENDER_SYSTEM,
                        'body' => "Kasir {$request->user()->name} menyesuaikan timbangan riil pesanan {$terkunciOrder->invoice_no} ({$rincianTeks}). Total baru: Rp" . number_format($totalSubtotalBaru, 0, ',', '.'),
                    ]);
                }
            }
        });

        return back()->with('status', 'Timbangan riil pesanan berhasil disimpan, total tagihan dan stok produk telah disinkronkan.');
    }
}
