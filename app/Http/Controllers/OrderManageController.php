<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Halaman "Kelola Pesanan": tabel bergaya spreadsheet yang memungkinkan
 * kasir/pemilik mengubah isi pesanan langsung di barisnya (nama pelanggan,
 * sayur & jumlah, pengiriman, status) tanpa membuka detail satu per satu.
 *
 * Semua perubahan tetap menulis ke tabel yang sama dengan POS & Daftar
 * Pesanan, termasuk sinkronisasi stok, mutasi stok, omzet, dan chat pelanggan.
 */
class OrderManageController extends Controller
{
    /** Status yang boleh dipilih dari halaman kelola. */
    private const STATUSES = [
        Order::STATUS_PENDING,
        Order::STATUS_AWAITING_PAYMENT,
        Order::STATUS_CONFIRMED,
        Order::STATUS_SHIPPED,
        Order::STATUS_PAID,
        Order::STATUS_CANCELLED,
    ];

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');

        $query = Order::query()->with('items')->latest('id');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('invoice_no', 'like', "%{$cari}%")
                    ->orWhere('customer_name', 'like', "%{$cari}%")
                    ->orWhere('phone', 'like', "%{$cari}%");
            });
        }

        if (in_array($status, self::STATUSES, true)) {
            $query->where('status', $status);
        }

        $pesanan = $query->paginate(15)->withQueryString();

        $rows = $pesanan->getCollection()->map(fn (Order $order) => [
            'id' => $order->id,
            'invoice_no' => $order->invoice_no,
            'waktu' => $order->created_at?->format('d/m/Y H:i'),
            'customer_name' => $order->customer_name,
            'phone' => $order->phone,
            'shipping_type' => $order->isPickup() ? 'pickup' : 'kurir',
            'shipping_address' => $order->shipping_address,
            'shipping_cost' => (float) $order->shipping_cost,
            'discount' => (float) $order->discount,
            'payment_method' => $order->payment_method,
            'status' => $order->status,
            'note' => $order->note,
            'items' => $order->items->map(fn (OrderItem $item) => [
                'key' => 'i' . $item->id,
                'id' => $item->id,
                'product_id' => $item->product_id ? (int) $item->product_id : '',
                'product_name' => $item->product_name,
                'unit' => $item->unit,
                'price' => (float) $item->price,
                'qty' => (float) $item->qty,
                'subtotal' => (float) $item->subtotal,
            ])->values()->all(),
        ])->values()->all();

        $products = Product::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'unit', 'price', 'stock'])
            ->map(fn (Product $product) => [
                'id' => (int) $product->id,
                'name' => $product->name,
                'unit' => $product->unit,
                'price' => (float) $product->price,
                'stock' => (float) $product->stock,
            ])
            ->values()
            ->all();

        return view('orders.manage', [
            'pesanan' => $pesanan,
            'rows' => $rows,
            'products' => $products,
            'cari' => $cari,
            'status' => $status,
            'statusOptions' => [
                Order::STATUS_PENDING => 'Menunggu Konfirmasi',
                Order::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
                Order::STATUS_CONFIRMED => 'Dikonfirmasi (Disiapkan)',
                Order::STATUS_SHIPPED => 'Siap Diambil / Sedang Dikirim',
                Order::STATUS_PAID => 'Selesai & Lunas',
                Order::STATUS_CANCELLED => 'Dibatalkan',
            ],
        ]);
    }

    /**
     * Simpan perubahan satu baris pesanan (PATCH JSON dari tabel kelola).
     */
    public function update(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'shipping_type' => ['required', 'in:pickup,kurir'],
            'shipping_address' => ['nullable', 'string', 'max:255'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:' . implode(',', self::STATUSES)],
            'note' => ['nullable', 'string', 'max:500'],
            'cancel_reason' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer', 'exists:order_items,id'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01', 'max:100000'],
        ]);

        $hasil = DB::transaction(function () use ($request, $order, $validated) {
            $terkunci = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $terkunci->load('items');

            $lama = $terkunci->items;

            // Snapshot sebelum diedit, dipakai untuk ringkasan chat.
            $sebelum = [
                'nama' => $terkunci->customer_name,
                'status' => $terkunci->status,
                'shipping_type' => $terkunci->shipping_type,
                'items' => $this->snapshotItems($lama),
            ];

            // Stok yang sedang "dipegang" pesanan: tidak dihitung bila batal.
            $stokLama = $this->aggregateStock($lama, ! $terkunci->isCancelled());

            $statusBaru = $validated['status'];
            $shippingType = $validated['shipping_type'];
            $shippingCost = $shippingType === 'pickup' ? 0.0 : round((float) ($validated['shipping_cost'] ?? 0), 2);
            $diskon = round((float) ($validated['discount'] ?? 0), 2);

            $itemsLamaById = $lama->keyBy('id');
            $dipakai = [];
            $subtotal = 0.0;

            foreach ($validated['items'] as $input) {
                $produk = Product::whereKey($input['product_id'])->first();

                if (! $produk) {
                    continue;
                }

                $qty = round((float) $input['qty'], 2);
                if ($qty <= 0) {
                    continue;
                }

                $idItem = isset($input['id']) ? (int) $input['id'] : 0;
                $item = $idItem > 0 ? $itemsLamaById->get($idItem) : null;

                // Ganti jenis sayur = pakai harga & satuan produk baru.
                $gantiProduk = ! $item || (int) $item->product_id !== (int) $produk->id;

                $harga = $gantiProduk ? (float) $produk->price : (float) $item->price;
                $unit = $gantiProduk ? $produk->unit : $item->unit;
                $nama = $gantiProduk ? $produk->name : $item->product_name;

                $subtotalItem = round($harga * $qty, 2);

                if ($item) {
                    $item->forceFill([
                        'product_id' => $produk->id,
                        'product_name' => $nama,
                        'unit' => $unit,
                        'price' => $harga,
                        'qty' => $qty,
                        'subtotal' => $subtotalItem,
                    ])->save();
                } else {
                    $item = OrderItem::create([
                        'order_id' => $terkunci->id,
                        'product_id' => $produk->id,
                        'product_name' => $nama,
                        'unit' => $unit,
                        'price' => $harga,
                        'qty' => $qty,
                        'subtotal' => $subtotalItem,
                    ]);
                }

                $dipakai[] = $item->id;
                $subtotal = round($subtotal + $subtotalItem, 2);
            }

            // Item yang dihapus dari tabel ikut dihapus dari pesanan.
            foreach ($lama as $item) {
                if (! in_array($item->id, $dipakai, true)) {
                    $item->delete();
                }
            }

            $terkunci->load('items');
            $stokBaru = $this->aggregateStock($terkunci->items, $statusBaru !== Order::STATUS_CANCELLED);

            $this->applyStockDelta(
                $request,
                $stokLama,
                $stokBaru,
                "Kelola pesanan {$terkunci->invoice_no}",
            );

            $total = max(0, round($subtotal + $shippingCost - $diskon, 2));

            $data = [
                'customer_name' => $validated['customer_name'],
                'phone' => $validated['phone'] ?? null,
                'shipping_type' => $shippingType,
                'shipping_address' => $shippingType === 'pickup' ? null : ($validated['shipping_address'] ?? null),
                'shipping_cost' => $shippingCost,
                'subtotal' => $subtotal,
                'discount' => $diskon,
                'total' => $total,
                'paid' => $statusBaru === Order::STATUS_PAID ? $total : 0,
                'payment_method' => $validated['payment_method'] ?? $terkunci->payment_method,
                'note' => $validated['note'] ?? null,
                'status' => $statusBaru,
                'kasir_id' => $request->user()->id,
            ];

            if ($statusBaru === Order::STATUS_CANCELLED) {
                $data['cancelled_at'] = $terkunci->cancelled_at ?? now();

                if (! empty($validated['cancel_reason'])) {
                    $data['cancel_reason'] = $validated['cancel_reason'];
                }
            } else {
                $data['cancelled_at'] = null;
                $data['cancel_reason'] = null;
            }

            $terkunci->forceFill($data)->save();
            $terkunci->load('items');

            $ringkasan = $this->ringkasanPerubahan($sebelum, $terkunci);

            $this->kabariChat($request, $terkunci, $ringkasan);

            return [
                'order' => [
                    'id' => $terkunci->id,
                    'invoice_no' => $terkunci->invoice_no,
                    'subtotal' => (float) $terkunci->subtotal,
                    'shipping_cost' => (float) $terkunci->shipping_cost,
                    'discount' => (float) $terkunci->discount,
                    'total' => (float) $terkunci->total,
                    'status' => $terkunci->status,
                    'status_label' => $terkunci->statusLabel(),
                    'items' => $terkunci->items->map(fn (OrderItem $item) => [
                        'key' => 'i' . $item->id,
                        'id' => $item->id,
                        'product_id' => $item->product_id ? (int) $item->product_id : '',
                        'product_name' => $item->product_name,
                        'unit' => $item->unit,
                        'price' => (float) $item->price,
                        'qty' => (float) $item->qty,
                        'subtotal' => (float) $item->subtotal,
                    ])->values()->all(),
                ],
                'perubahan' => $ringkasan,
            ];
        });

        return response()->json([
            'saved' => true,
            'order' => $hasil['order'],
            'notice' => 'Pesanan ' . $hasil['order']['invoice_no'] . ' tersimpan.',
            'perubahan' => $hasil['perubahan'],
        ]);
    }

    /**
     * Hapus banyak pesanan sekaligus dari halaman Kelola Pesanan.
     *
     * Pesanan yang belum dibatalkan akan mengembalikan stoknya lebih dulu
     * (beserta mutasi stok), percakapan terkait ditutup, lalu datanya
     * di-soft-delete supaya hilang dari daftar & laporan tanpa kehilangan arsip.
     */
    public function destroyBulk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct', 'exists:orders,id'],
        ]);

        $jumlah = DB::transaction(function () use ($request, $validated) {
            $orders = Order::whereIn('id', $validated['ids'])
                ->lockForUpdate()
                ->with('items')
                ->get();

            foreach ($orders as $order) {
                // Kembalikan stok hanya bila stoknya masih dipegang pesanan.
                if (! $order->isCancelled()) {
                    $stok = $this->aggregateStock($order->items, true);

                    foreach ($stok as $productId => $qty) {
                        $produk = Product::whereKey($productId)->lockForUpdate()->first();
                        if (! $produk || $qty <= 0) {
                            continue;
                        }

                        $stokSebelum = (float) $produk->stock;
                        $stokSesudah = round($stokSebelum + $qty, 2);

                        $produk->forceFill(['stock' => $stokSesudah])->save();

                        StockController::catatGerak(
                            $produk,
                            $request->user()?->id,
                            StockMovement::TYPE_IN,
                            $qty,
                            $stokSebelum,
                            $stokSesudah,
                            "Hapus pesanan {$order->invoice_no}",
                        );
                    }
                }

                $order->forceFill([
                    'status' => Order::STATUS_CANCELLED,
                    'cancelled_at' => $order->cancelled_at ?? now(),
                ])->save();

                if ($order->conversation_id) {
                    $conversation = Conversation::find($order->conversation_id);

                    if ($conversation && $conversation->status !== Conversation::STATUS_CLOSED) {
                        $conversation->forceFill([
                            'status' => Conversation::STATUS_CLOSED,
                            'closed_at' => now(),
                            'last_message_at' => now(),
                        ])->save();
                    }
                }

                $order->delete();
            }

            return $orders->count();
        });

        return response()->json([
            'deleted' => true,
            'count' => $jumlah,
            'notice' => "{$jumlah} pesanan dihapus dan stok sayur sudah disinkronkan.",
        ]);
    }

    /**
     * Total qty per produk yang sedang dipegang pesanan.
     *
     * @return array<int, float>
     */
    private function aggregateStock(iterable $items, bool $memegangStok): array
    {
        $peta = [];

        if (! $memegangStok) {
            return $peta;
        }

        foreach ($items as $item) {
            $productId = (int) ($item->product_id ?? 0);
            if ($productId <= 0) {
                continue;
            }

            $peta[$productId] = round(($peta[$productId] ?? 0) + (float) $item->qty, 2);
        }

        return $peta;
    }

    /**
     * Selisih stok: positif = dikembalikan ke katalog, negatif = dipotong.
     *
     * @param  array<int, float>  $stokLama
     * @param  array<int, float>  $stokBaru
     */
    private function applyStockDelta(Request $request, array $stokLama, array $stokBaru, string $catatan): void
    {
        $produkIds = array_unique(array_merge(array_keys($stokLama), array_keys($stokBaru)));

        foreach ($produkIds as $productId) {
            $selisih = round(($stokLama[$productId] ?? 0) - ($stokBaru[$productId] ?? 0), 2);

            if (abs($selisih) < 0.0001) {
                continue;
            }

            $produk = Product::whereKey($productId)->lockForUpdate()->first();
            if (! $produk) {
                continue;
            }

            $stokSebelum = (float) $produk->stock;
            $stokSesudah = round($stokSebelum + $selisih, 2);

            $produk->forceFill(['stock' => $stokSesudah])->save();

            StockController::catatGerak(
                $produk,
                $request->user()?->id,
                $selisih > 0 ? StockMovement::TYPE_IN : StockMovement::TYPE_OUT,
                abs($selisih),
                $stokSebelum,
                $stokSesudah,
                $catatan,
            );
        }
    }

    /**
     * @return array<string, float>
     */
    private function snapshotItems(iterable $items): array
    {
        $peta = [];

        foreach ($items as $item) {
            $kunci = ($item->product_id ?: 'x') . '|' . $item->product_name;
            $peta[$kunci] = round(($peta[$kunci] ?? 0) + (float) $item->qty, 2);
        }

        return $peta;
    }

    /**
     * Ringkasan perubahan dalam bahasa manusia untuk chat pelanggan.
     *
     * @param  array{nama: string, status: string, shipping_type: ?string, items: array<string, float>}  $sebelum
     * @return array<int, string>
     */
    private function ringkasanPerubahan(array $sebelum, Order $sesudah): array
    {
        $baris = [];

        if ($sebelum['nama'] !== $sesudah->customer_name) {
            $baris[] = "Nama pelanggan: {$sebelum['nama']} → {$sesudah->customer_name}";
        }

        if ($sebelum['shipping_type'] !== $sesudah->shipping_type) {
            $baris[] = 'Pengiriman: ' . $this->labelPengiriman($sebelum['shipping_type'])
                . ' → ' . $this->labelPengiriman($sesudah->shipping_type);
        }

        if ($sebelum['status'] !== $sesudah->status) {
            $baris[] = 'Status: ' . $this->labelStatus($sebelum['status'], $sebelum['shipping_type'])
                . ' → ' . $sesudah->statusLabel();
        }

        $sekarang = $this->snapshotItems($sesudah->items);
        $semua = array_unique(array_merge(array_keys($sebelum['items']), array_keys($sekarang)));

        foreach ($semua as $kunci) {
            $qtyLama = $sebelum['items'][$kunci] ?? 0;
            $qtyBaru = $sekarang[$kunci] ?? 0;

            if (abs($qtyLama - $qtyBaru) < 0.0001) {
                continue;
            }

            $nama = explode('|', (string) $kunci, 2)[1] ?? 'Sayur';

            if ($qtyLama <= 0) {
                $baris[] = "+ {$nama} {$this->formatQty($qtyBaru)}";
            } elseif ($qtyBaru <= 0) {
                $baris[] = "- {$nama} dihapus ({$this->formatQty($qtyLama)})";
            } else {
                $baris[] = "{$nama}: {$this->formatQty($qtyLama)} → {$this->formatQty($qtyBaru)}";
            }
        }

        return $baris;
    }

    private function labelStatus(string $status, ?string $shippingType = null): string
    {
        return match ($status) {
            Order::STATUS_PAID => 'Selesai & Lunas',
            Order::STATUS_CANCELLED => 'Dibatalkan',
            Order::STATUS_PENDING => 'Menunggu Konfirmasi',
            Order::STATUS_CONFIRMED => 'Dikonfirmasi (Disiapkan)',
            Order::STATUS_SHIPPED => $shippingType === 'pickup'
                ? 'Siap Diambil di Kebun'
                : 'Sedang Dikirim',
            Order::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
            default => ucfirst($status),
        };
    }

    private function labelPengiriman(?string $shippingType): string
    {
        return $shippingType === 'pickup' ? 'Ambil Sendiri' : 'Kurir Kebun';
    }

    private function formatQty(float $qty): string
    {
        $teks = rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');

        return $teks === '' ? '0' : $teks;
    }

    /**
     * Kirim ringkasan perubahan ke percakapan pelanggan (bila ada).
     *
     * @param  array<int, string>  $ringkasan
     */
    private function kabariChat(Request $request, Order $order, array $ringkasan): void
    {
        if ($ringkasan === [] || ! $order->conversation_id) {
            return;
        }

        $conversation = Conversation::find($order->conversation_id);
        if (! $conversation) {
            return;
        }

        $poin = collect($ringkasan)->map(fn (string $baris) => '• ' . $baris)->implode("\n");

        Message::create([
            'conversation_id' => $conversation->id,
            'sender' => Message::SENDER_BOT,
            'body' => "Halo kak {$order->customer_name}, pesanan **{$order->invoice_no}** telah diperbarui oleh Kasir {$request->user()->name}:\n{$poin}\nTotal tagihan terbaru: **Rp" . number_format((float) $order->total, 0, ',', '.') . '**.',
            'intent' => 'order_diperbarui',
            'confidence' => 1.0,
            'provider' => 'system',
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender' => Message::SENDER_SYSTEM,
            'body' => "Kasir {$request->user()->name} memperbarui pesanan {$order->invoice_no} dari halaman Kelola Pesanan.",
        ]);

        $statusTutup = in_array($order->status, [Order::STATUS_PAID, Order::STATUS_CANCELLED], true);

        $conversation->forceFill([
            'status' => $statusTutup ? Conversation::STATUS_CLOSED : Conversation::STATUS_HANDLED,
            'closed_at' => $statusTutup ? now() : $conversation->closed_at,
            'last_message_at' => now(),
        ])->save();
    }
}
