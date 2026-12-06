<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Layar Kasir (POS): pilih produk, susun keranjang, bayar, simpan transaksi.
 *
 * Semua penulisan berjalan dalam satu transaksi database: order, rincian,
 * pengurangan stok, dan catatan riwayat stok. Bila satu langkah gagal,
 * tidak ada stok yang "setengah berkurang".
 */
class PosController extends Controller
{
    public function index(Request $request): View
    {
        $produk = Product::active()->orderBy('name')->get();

        $kategori = $produk
            ->pluck('category')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        // Bila dibuka dari Kotak Masuk, nama pelanggan & percakapan ikut dibawa.
        $percakapan = null;
        $namaAwal = '';

        if ($idPercakapan = $request->integer('conversation')) {
            $percakapan = \App\Models\Conversation::with('customer')->find($idPercakapan);
            $namaAwal = $percakapan?->customer?->displayName() ?? '';
        }

        return view('pos.index', [
            'produk' => $produk,
            'kategori' => $kategori,
            'transaksiHariIni' => Order::paid()->whereDate('created_at', today())->count(),
            'percakapan' => $percakapan,
            'namaAwal' => $namaAwal,
            'paymentSetting' => \App\Models\PaymentSetting::current(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'paid' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:tunai,transfer,qris,cod'],
            'payment_proof' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'items.required' => 'Keranjang masih kosong. Pilih minimal satu produk.',
            'items.min' => 'Keranjang masih kosong. Pilih minimal satu produk.',
        ]);

        $order = DB::transaction(function () use ($request, $validated) {
            $baris = [];
            $subtotal = 0.0;

            foreach ($validated['items'] as $item) {
                $produk = Product::whereKey($item['product_id'])->lockForUpdate()->first();

                if (! $produk || ! $produk->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Ada produk yang sudah tidak dijual. Muat ulang halaman kasir.',
                    ]);
                }

                $qty = (float) $item['qty'];
                $stok = (float) $produk->stock;

                if ($qty > $stok) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$produk->name} tinggal {$produk->formattedStock()} {$produk->unit}.",
                    ]);
                }

                $harga = (float) $produk->price;
                $subtotalBaris = round($harga * $qty, 2);
                $subtotal += $subtotalBaris;

                $baris[] = [
                    'produk' => $produk,
                    'qty' => $qty,
                    'harga' => $harga,
                    'subtotal' => $subtotalBaris,
                ];
            }

            $subtotal = round($subtotal, 2);
            $diskon = min(round((float) ($validated['discount'] ?? 0), 2), $subtotal);
            $total = round($subtotal - $diskon, 2);
            $dibayar = round((float) $validated['paid'], 2);

            if ($dibayar < $total) {
                throw ValidationException::withMessages([
                    'paid' => 'Uang diterima kurang dari total tagihan (Rp'.number_format($total, 0, ',', '.').').',
                ]);
            }

            $buktiPath = null;
            if ($request->hasFile('payment_proof')) {
                $file = $request->file('payment_proof');
                $simpan = $file->store('orders', 'public');
                $buktiPath = '/storage/' . $simpan;
            }

            $order = Order::create([
                'invoice_no' => $this->invoiceBaru(),
                'kasir_id' => $request->user()->id,
                'customer_name' => $validated['customer_name'] ?? null,
                'conversation_id' => $validated['conversation_id'] ?? null,
                'shipping_type' => 'pickup',
                'shipping_cost' => 0,
                'shipping_address' => 'Beli di Tempat (Kasir Kebun)',
                'subtotal' => $subtotal,
                'discount' => $diskon,
                'total' => $total,
                'paid' => $dibayar,
                'change' => round($dibayar - $total, 2),
                'payment_method' => $validated['payment_method'],
                'payment_proof' => $buktiPath,
                'status' => Order::STATUS_PAID,
                'note' => $validated['note'] ?? null,
            ]);

            foreach ($baris as $b) {
                $order->items()->create([
                    'product_id' => $b['produk']->id,
                    'product_name' => $b['produk']->name,
                    'unit' => $b['produk']->unit,
                    'price' => $b['harga'],
                    'qty' => $b['qty'],
                    'subtotal' => $b['subtotal'],
                ]);

                $stokLama = (float) $b['produk']->stock;
                $stokBaru = round($stokLama - $b['qty'], 2);

                $b['produk']->forceFill(['stock' => $stokBaru])->save();

                StockController::catatGerak(
                    $b['produk'],
                    $request->user()->id,
                    StockMovement::TYPE_OUT,
                    -$b['qty'],
                    $stokLama,
                    $stokBaru,
                    "Penjualan {$order->invoice_no}",
                );
            }

            return $order;
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Transaksi {$order->invoice_no} berhasil disimpan.");
    }

    /**
     * Nomor invoice harian: INV-20261110-0001.
     */
    private function invoiceBaru(): string
    {
        $prefix = 'INV-'.now()->format('Ymd').'-';

        // withTrashed: pesanan yang dihapus (soft delete) tetap memakai nomor
        // invoice unik, jadi urutan hari ini tidak boleh mengulang nomornya.
        $terakhir = Order::withTrashed()
            ->where('invoice_no', 'like', $prefix.'%')
            ->lockForUpdate()
            ->count();

        do {
            $terakhir++;
            $nomor = $prefix.str_pad((string) $terakhir, 4, '0', STR_PAD_LEFT);
        } while (Order::withTrashed()->where('invoice_no', $nomor)->exists() && $terakhir < 9999);

        return $nomor;
    }
}
