<?php

namespace App\Services\Chatbot;

use App\Models\Product;

/**
 * Fulfillment: menjawab pertanyaan stok & harga dengan data PASTI
 * dari tabel `products`.
 *
 * Mengapa harus dipisah dari AI? Karena harga/stok adalah data keuangan:
 * bila model bahasa mengarangnya, pelanggan dirugikan dan sistem kasir
 * kehilangan kredibilitas. Prinsipnya: AI untuk bahasa, database untuk angka.
 *
 * Kelas ini dipanggil hanya untuk intent yang kolom `intents.answer_source`-nya
 * bernilai `produk`. Daftar intent-nya TIDAK lagi di-hardcode di sini, agar
 * Admin CS bisa mengaturnya dari halaman FAQ & Intent.
 */
class ProductFulfillment
{
    public function answer(string $intent, string $message): string
    {
        $product = $this->findProduct($message);

        return match ($intent) {
            'cek_stok' => $this->stockAnswer($product),
            'harga' => $this->priceAnswer($product),
            'cara_order', 'order', 'pesan' => $this->orderAnswer($product, $message),
            default => '',
        };
    }

    /**
     * Deteksi apakah pesan pelanggan bermaksud untuk memesan/membeli sayur.
     */
    public function isOrderRequest(string $message, string $intent = ''): bool
    {
        if (in_array($intent, ['cara_order', 'order', 'pesan'], true)) {
            return true;
        }

        $text = mb_strtolower($message);
        $orderKeywords = ['beli', 'pesan', 'order', 'mau beli', 'mau pesan', 'ambil', 'borong', 'checkout', 'pesan sayur'];

        foreach ($orderKeywords as $kw) {
            if (str_contains($text, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parsing detail produk dan kuantitas dari kalimat pemesanan.
     * Contoh: "mau beli wortel 2kg" -> product: Wortel, qty: 2.
     *
     * @return array{product: ?Product, quantity: float}
     */
    public function parseOrderDetails(string $message): array
    {
        $product = $this->findProduct($message);
        $text = mb_strtolower($message);

        $qty = 1.0;
        // Cari angka kuantitas: misal "2kg", "2 kg", "2.5kg", "2,5 ikat", "2 ikat", atau angka setelah kata beli/pesan
        if (preg_match('/(?:beli|pesan|order|ambil)?\s*(?:sayur\s+)?(?:[a-z0-9\-]+\s+)?([0-9]+(?:[\.,][0-9]+)?)\s*(?:kg|kilo|ikat|ons|gram|pack|bungkus|buah|bj|biji)?/i', $text, $matches)) {
            $parsedNum = (float) str_replace(',', '.', $matches[1]);
            if ($parsedNum > 0) {
                $qty = $parsedNum;
            }
        } elseif (preg_match('/([0-9]+(?:[\.,][0-9]+)?)\s*(?:kg|kilo|ikat|ons|gram|pack|bungkus|buah|bj|biji)/i', $text, $matches)) {
            $parsedNum = (float) str_replace(',', '.', $matches[1]);
            if ($parsedNum > 0) {
                $qty = $parsedNum;
            }
        }

        // Batasi qty maksimal sisa stok jika produk ada
        if ($product && $product->stock > 0) {
            $qty = min($qty, (float) $product->stock);
        }

        return [
            'product' => $product,
            'quantity' => $qty,
        ];
    }

    /**
     * Susun payload daftar produk aktif untuk form pesanan di chatbot.
     *
     * @return array{products: array<int, mixed>, selected_product_id: ?int, selected_qty: float}
     */
    public function orderFormPayload(?Product $selectedProduct = null, float $defaultQty = 1.0): array
    {
        $products = Product::active()
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(function (Product $p) {
                $displayPrice = $p->unit === 'gram'
                    ? 'Rp' . number_format($p->price * 100, 0, ',', '.') . '/100g'
                    : 'Rp' . number_format($p->price, 0, ',', '.') . '/pack';

                $unitDesc = $p->unit === 'pack' && $p->pack_size_gram
                    ? "pack (±{$p->pack_size_gram}g)"
                    : $p->unit;

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'category' => $p->category ?: 'Sayuran',
                    'price' => (float) $p->price,
                    'formatted_price' => $displayPrice,
                    'unit' => $p->unit,
                    'pack_size_gram' => $p->pack_size_gram,
                    'unit_desc' => $unitDesc,
                    'stock' => (float) $p->stock,
                    'formatted_stock' => $p->formattedStock(),
                    'image_url' => $p->imageUrl(),
                ];
            })
            ->values()
            ->all();

        $selectedId = $selectedProduct?->id;
        if (! $selectedId && count($products) > 0) {
            $selectedId = $products[0]['id'];
        }

        $defaultQtyFinal = $defaultQty > 0
            ? $defaultQty
            : ($selectedProduct && $selectedProduct->unit === 'gram' ? 100.0 : 1.0);

        $setting = \App\Models\PaymentSetting::current();

        return [
            'products' => $products,
            'selected_product_id' => $selectedId,
            'selected_qty' => $defaultQtyFinal,
            'courier_cost' => (float) $setting->courier_cost,
            'delivery_hours' => $setting->delivery_hours ?? '05.00 – 10.00 WIB',
            'operational_hours' => $setting->operational_hours ?? 'Senin – Sabtu : 07.00 – 17.00 WIB',
        ];
    }

    private function orderAnswer(?Product $product, string $message): string
    {
        if ($product) {
            return "Siap! Formulir pemesanan untuk {$product->name} sudah saya siapkan di bawah ini. Silakan lengkapi data penerima dan pilih metode pembayaran (QRIS, Transfer, atau COD).";
        }

        return 'Tentu! Silakan isi formulir pesanan di bawah ini dengan memilih sayur yang Anda inginkan, data pengiriman, dan metode pembayaran (QRIS, Transfer Bank, atau COD).';
    }

    /**
     * Cari produk yang disebut pelanggan (nama atau SKU).
     * Nama terpanjang dicek lebih dulu agar "Cabai Rawit" menang atas "Cabai".
     */
    public function findProduct(string $message): ?Product
    {
        $text = mb_strtolower($message);

        return Product::active()
            ->get()
            ->sortByDesc(fn (Product $product) => mb_strlen($product->name))
            ->first(fn (Product $product) => str_contains($text, mb_strtolower($product->name))
                || str_contains($text, mb_strtolower($product->sku)));
    }

    private function stockAnswer(?Product $product): string
    {
        if ($product) {
            if (! $product->inStock()) {
                return "Stok sayuran {$product->name} hari ini sedang habis panen. Ingin saya hubungkan dengan Admin kami agar diberitahu saat panen berikutnya?";
            }

            $priceText = $product->unit === 'gram'
                ? 'Rp' . number_format($product->price * 100, 0, ',', '.') . '/100 gram'
                : 'Rp' . number_format($product->price, 0, ',', '.') . '/pack' . ($product->pack_size_gram ? " (±{$product->pack_size_gram}g)" : '');

            return sprintf(
                "Stok %s siap panen hari ini: %s %s\nHarga: %s\n\nKetik \"mau beli %s\" atau klik tombol Pesan Sayur untuk memesan langsung ya!",
                $product->name,
                $this->formatNumber($product->stock),
                $product->unit,
                $priceText,
                mb_strtolower($product->name),
            );
        }

        $listProduk = Product::active()
            ->orderBy('name')
            ->get();

        if ($listProduk->isEmpty()) {
            return "Saat ini kebun kami sedang dalam masa tanam baru. Belum ada sayuran yang siap dipanen hari ini.";
        }

        $lines = ["Hasil panen kebun segar hari ini:\n"];
        foreach ($listProduk as $p) {
            $priceText = $p->unit === 'gram'
                ? 'Rp' . number_format($p->price * 100, 0, ',', '.') . '/100g'
                : 'Rp' . number_format($p->price, 0, ',', '.') . '/pack' . ($p->pack_size_gram ? " (±{$p->pack_size_gram}g)" : '');

            $status = $p->inStock()
                ? "tersedia {$this->formatNumber($p->stock)} {$p->unit} ({$priceText})"
                : "(habis panen)";
            $lines[] = "• {$p->name}: {$status}";
        }

        $lines[] = "\nIngin memesan? Klik tombol 🛒 Pesan Sayur di bawah atau ketik sayur yang Anda mau!";

        return implode("\n", $lines);
    }

    private function priceAnswer(?Product $product): string
    {
        if ($product) {
            return sprintf(
                'Harga %s %s per %s.',
                $product->name,
                $product->formattedPrice(),
                $product->unit,
            );
        }

        $daftar = Product::active()->get()
            ->map(fn (Product $product) => sprintf(
                '%s %s/%s',
                $product->name,
                $product->formattedPrice(),
                $product->unit,
            ))
            ->implode(', ');

        return 'Daftar harga hari ini: '.$daftar.'. Harga ini mengikuti sistem kasir, jadi tidak akan berbeda saat pembayaran.';
    }

    private function formatNumber(float|string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    }
}
