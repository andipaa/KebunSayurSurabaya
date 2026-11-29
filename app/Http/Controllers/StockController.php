<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Kelola stok & harga produk.
 *
 * Halaman ini adalah "tangan" manusia untuk tabel `products` — sumber angka
 * yang dipakai landing page maupun jawaban chatbot. Karena itu setiap
 * perubahan stok dicatat ke `stock_movements`.
 */
class StockController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $kategoriPilihan = trim((string) $request->query('category', ''));
        $status = (string) $request->query('status', 'semua');

        $query = Product::query()->orderBy('name');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('name', 'like', "%{$cari}%")
                    ->orWhere('sku', 'like', "%{$cari}%")
                    ->orWhere('category', 'like', "%{$cari}%");
            });
        }

        if ($kategoriPilihan !== '') {
            $query->where('category', $kategoriPilihan);
        }

        match ($status) {
            'habis' => $query->where('stock', '<=', 0),
            'menipis' => $query->where('stock', '>', 0)
                ->where(function ($sub) {
                    $sub->whereColumn('stock', '<=', 'min_stock')
                        ->orWhere(function ($fallback) {
                            $fallback->whereNull('min_stock')->where('stock', '<=', Product::LOW_STOCK_THRESHOLD);
                        });
                }),
            'berlebih' => $query->where('stock', '>', 0)
                ->where(function ($sub) {
                    $sub->whereColumn('stock', '>', 'overstock_threshold')
                        ->orWhere(function ($fallback) {
                            $fallback->whereNull('overstock_threshold')->where('stock', '>', 50.0);
                        });
                }),
            'aman' => $query->where('stock', '>', 0)
                ->where(function ($sub) {
                    $sub->where(function ($minSub) {
                        $minSub->whereColumn('stock', '>', 'min_stock')
                            ->orWhere(function ($f) {
                                $f->whereNull('min_stock')->where('stock', '>', Product::LOW_STOCK_THRESHOLD);
                            });
                    })->where(function ($overSub) {
                        $overSub->whereColumn('stock', '<=', 'overstock_threshold')
                            ->orWhere(function ($f) {
                                $f->whereNull('overstock_threshold')->where('stock', '<=', 50.0);
                            });
                    });
                }),
            'nonaktif' => $query->where('is_active', false),
            default => null,
        };

        $produk = $query->get();

        $kategori = Product::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $ringkasan = [
            'total' => Product::count(),
            'aman' => Product::where('stock', '>', 0)
                ->where(function ($sub) {
                    $sub->where(function ($minSub) {
                        $minSub->whereColumn('stock', '>', 'min_stock')
                            ->orWhere(function ($f) {
                                $f->whereNull('min_stock')->where('stock', '>', Product::LOW_STOCK_THRESHOLD);
                            });
                    })->where(function ($overSub) {
                        $overSub->whereColumn('stock', '<=', 'overstock_threshold')
                            ->orWhere(function ($f) {
                                $f->whereNull('overstock_threshold')->where('stock', '<=', 50.0);
                            });
                    });
                })->count(),
            'menipis' => Product::where('stock', '>', 0)
                ->where(function ($sub) {
                    $sub->whereColumn('stock', '<=', 'min_stock')
                        ->orWhere(function ($fallback) {
                            $fallback->whereNull('min_stock')->where('stock', '<=', Product::LOW_STOCK_THRESHOLD);
                        });
                })->count(),
            'berlebih' => Product::where('stock', '>', 0)
                ->where(function ($sub) {
                    $sub->whereColumn('stock', '>', 'overstock_threshold')
                        ->orWhere(function ($fallback) {
                            $fallback->whereNull('overstock_threshold')->where('stock', '>', 50.0);
                        });
                })->count(),
            'habis' => Product::where('stock', '<=', 0)->count(),
            'nilai' => (float) Product::query()->sum(DB::raw('price * stock')),
        ];

        $riwayat = StockMovement::with(['product', 'user'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('stocks.index', [
            'produk'        => $produk,
            'kategori'      => $kategori,
            'ringkasan'     => $ringkasan,
            'riwayat'       => $riwayat,
            'cari'          => $cari,
            'status'        => $status,
            // Admin CS hanya boleh melihat; Kasir & Pemilik boleh mengubah.
            'bisaUbah'      => $request->user()?->isKasir() || $request->user()?->isPemilik(),
            'semuaStockLog' => $request->user()?->isPemilik()
                ? StockMovement::with('product')->select('id', 'product_id', 'type', 'created_at')->latest('id')->limit(500)->get()->map(fn($m) => (object)[
                    'id'         => $m->id,
                    'created_at' => $m->created_at,
                    'desc'       => ($m->product->name ?? '?') . ' (' . $m->typeLabel() . ')',
                ])
                : collect(),
        ]);
    }

    public function history(Request $request): View
    {
        $gerak = StockMovement::with(['product', 'user'])
            ->latest('id')
            ->paginate(30);

        return view('stocks.history', [
            'gerak' => $gerak,
            'produk' => Product::orderBy('name')->get(['id', 'name', 'unit']),
        ]);
    }

    public function productHistory(Product $product): View
    {
        $gerak = $product->movements()
            ->with('user')
            ->latest('id')
            ->paginate(30);

        return view('stocks.history', [
            'gerak' => $gerak,
            'produk' => Product::orderBy('name')->get(['id', 'name', 'unit']),
            'terpilih' => $product,
        ]);
    }

    /**
     * Ubah data master produk: nama, kategori, satuan, harga, stok, dan gambar.
     *
     * Perubahan stok lewat form ini dicatat sebagai "opname" karena sifatnya
     * koreksi angka, bukan penambahan/pengurangan barang yang jelas asalnya.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'unit' => ['required', 'in:pack,gram'],
            'pack_size_gram' => ['nullable', 'required_if:unit,pack', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'overstock_threshold' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        $imagePath = $product->image;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = Str::slug($validated['name']) . '.' . $file->getClientOriginalExtension();
            $destDir = public_path('images/products');
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            if ($file->move($destDir, $filename)) {
                $imagePath = '/images/products/' . $filename;
            }
        }

        DB::transaction(function () use ($request, $product, $validated, $imagePath) {
            $terkunci = Product::whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            $stokLama = (float) $terkunci->stock;
            $stokBaru = (float) $validated['stock'];
            $selisih = round($stokBaru - $stokLama, 2);

            $terkunci->fill([
                'name' => $validated['name'],
                'category' => $validated['category'] ?? null,
                'unit' => $validated['unit'],
                'pack_size_gram' => $validated['unit'] === 'pack' ? ($validated['pack_size_gram'] ?? 250) : null,
                'price' => $validated['price'],
                'stock' => $stokBaru,
                'min_stock' => $validated['min_stock'] ?? 5.0,
                'overstock_threshold' => $validated['overstock_threshold'] ?? 50.0,
                'image' => $imagePath,
                'is_active' => $request->boolean('is_active'),
            ])->save();

            if (abs($selisih) > 0.0001) {
                self::catatGerak(
                    $terkunci,
                    $request->user()?->id,
                    StockMovement::TYPE_OPNAME,
                    $selisih,
                    $stokLama,
                    $stokBaru,
                    $validated['note'] ?? 'Penyesuaian lewat form kelola stok',
                );
            }
        });

        return redirect()
            ->route('stocks.index')
            ->with('status', "Data {$product->name} berhasil diperbarui.");
    }

    /**
     * Tambah produk baru ke katalog.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sku'                 => ['required', 'string', 'max:40', 'unique:products,sku'],
            'name'                => ['required', 'string', 'max:120'],
            'category'            => ['nullable', 'string', 'max:60'],
            'unit'                => ['required', 'in:pack,gram'],
            'pack_size_gram'      => ['nullable', 'required_if:unit,pack', 'integer', 'min:1'],
            'price'               => ['required', 'numeric', 'min:0'],
            'stock'               => ['required', 'numeric', 'min:0'],
            'min_stock'           => ['nullable', 'numeric', 'min:0'],
            'overstock_threshold' => ['nullable', 'numeric', 'min:0'],
            'image'               => ['nullable', 'image', 'max:2048'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = Str::slug($validated['name']) . '.' . $file->getClientOriginalExtension();
            $destDir = public_path('images/products');
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            if ($file->move($destDir, $filename)) {
                $imagePath = '/images/products/' . $filename;
            }
        }

        DB::transaction(function () use ($request, $validated, $imagePath) {
            $produk = Product::create([
                'sku'                 => strtoupper($validated['sku']),
                'name'                => $validated['name'],
                'category'            => $validated['category'] ?? null,
                'unit'                => $validated['unit'],
                'pack_size_gram'      => $validated['unit'] === 'pack' ? ($validated['pack_size_gram'] ?? 250) : null,
                'price'               => $validated['price'],
                'stock'               => $validated['stock'],
                'min_stock'           => $validated['min_stock'] ?? 5.0,
                'overstock_threshold' => $validated['overstock_threshold'] ?? 50.0,
                'image'               => $imagePath,
                'is_active'           => true,
            ]);

            if ((float) $validated['stock'] > 0) {
                self::catatGerak(
                    $produk,
                    $request->user()?->id,
                    'masuk',
                    (float) $validated['stock'],
                    0,
                    (float) $validated['stock'],
                    'Stok awal saat produk ditambahkan',
                );
            }
        });

        return redirect()
            ->route('stocks.index')
            ->with('status', "Produk {$validated['name']} berhasil ditambahkan.");
    }

    /**
     * Stok masuk / keluar cepat (mis. restock dari supplier atau barang rusak).
     */
    public function adjust(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:masuk,keluar'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $product, $validated) {
            $terkunci = Product::whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            $stokLama = (float) $terkunci->stock;
            $jumlah = (float) $validated['quantity'];
            $selisih = $validated['type'] === 'masuk' ? $jumlah : -$jumlah;
            $stokBaru = round($stokLama + $selisih, 2);

            if ($stokBaru < 0) {
                abort(422, 'Stok tidak boleh minus. Kurangi jumlahnya.');
            }

            $terkunci->forceFill(['stock' => $stokBaru])->save();

            self::catatGerak(
                $terkunci,
                $request->user()?->id,
                $validated['type'],
                $selisih,
                $stokLama,
                $stokBaru,
                $validated['note'] ?? null,
            );
        });

        return redirect()
            ->route('stocks.index')
            ->with('status', "Stok {$product->name} berhasil diperbarui.");
    }

    /**
     * Satu tempat penulisan riwayat stok, supaya POS & halaman stok konsisten.
     */
    public static function catatGerak(
        Product $product,
        ?int $userId,
        string $type,
        float $quantity,
        float $stockBefore,
        float $stockAfter,
        ?string $note = null,
    ): StockMovement {
        return StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'note' => $note,
        ]);
    }
}
