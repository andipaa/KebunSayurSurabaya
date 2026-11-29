@extends('layouts.admin')

@section('title', 'Kasir')

@section('content')
    @php
        $dataProduk = $produk->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'category' => $p->category ?: 'Lainnya',
            'unit' => $p->unit,
            'price' => (float) $p->price,
            'stock' => (float) $p->stock,
            'status' => $p->stockStatus(),
            'image_url' => $p->imageUrl(),
        ])->values();
    @endphp

    <div class="mx-auto max-w-7xl" x-data="pos(@js($dataProduk), @js($namaAwal), @js($percakapan?->id))">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Kasir</h1>
                <p class="mt-1 text-sm text-brand-900/70">
                    Pilih produk, atur jumlah, lalu simpan. Stok berkurang otomatis dan tercatat di riwayat.
                </p>
                @if ($percakapan)
                    <p class="mt-1 text-xs font-semibold text-brand-700">
                        Ditautkan ke percakapan pelanggan {{ $namaAwal ?: 'tanpa nama' }}.
                    </p>
                @endif
            </div>
            <div class="flex items-center gap-2">
                <span class="chip">{{ $transaksiHariIni }} transaksi hari ini</span>
                <a href="{{ route('orders.index') }}" class="btn-ghost">Daftar Pesanan</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-sm text-danger" role="alert">
                <p class="font-semibold">Transaksi belum tersimpan:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-5 grid gap-5 xl:grid-cols-[1fr_380px]">

            {{-- Katalog --}}
            <section class="card p-4" aria-label="Katalog produk">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[220px] flex-1">
                        <label for="cari-produk" class="block text-xs font-semibold text-brand-900">Cari produk</label>
                        <input id="cari-produk" type="search" x-model="q" placeholder="Ketik nama atau SKU…"
                               class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                    </div>
                    <button type="button" @click="kategori = 'semua'"
                            :class="kategori === 'semua' ? 'btn-primary' : 'btn-ghost'" class="!px-3 !py-2 text-xs">Semua</button>
                    <template x-for="k in kategoriList" :key="k">
                        <button type="button" @click="kategori = k"
                                :class="kategori === k ? 'btn-primary' : 'btn-ghost'" class="!px-3 !py-2 text-xs" x-text="k"></button>
                    </template>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
                    <template x-for="p in produkTersaring" :key="p.id">
                        <button type="button" @click="tambah(p)"
                                :disabled="p.stock <= 0"
                                class="group flex gap-3 rounded-xl border border-brand-100 bg-white p-2.5 text-left transition-colors duration-150 hover:border-brand-300 hover:bg-brand-50 disabled:cursor-not-allowed disabled:opacity-50">
                            <div class="size-16 shrink-0 overflow-hidden rounded-lg bg-brand-50 border border-brand-100">
                                <img :src="p.image_url" :alt="p.name" class="h-full w-full object-cover transition-transform group-hover:scale-105" loading="lazy">
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-1">
                                    <span class="truncate text-sm font-bold text-brand-950" x-text="p.name"></span>
                                    <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[9px] font-bold"
                                          :class="p.status === 'habis' ? 'bg-rose-50 text-danger' : (p.status === 'menipis' ? 'bg-amber-50 text-warning' : (p.status === 'berlebih' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-brand-700'))"
                                          x-text="p.status === 'habis' ? 'Habis' : (p.status === 'menipis' ? 'Menipis' : (p.status === 'berlebih' ? 'Berlebih' : 'Aman'))"></span>
                                </div>
                                <p class="text-[11px] text-brand-900/60" x-text="p.category"></p>
                                <div class="mt-1 flex items-baseline justify-between">
                                    <p class="text-sm font-extrabold text-brand-800" x-text="rupiah(p.price)"></p>
                                    <p class="text-[10px] text-brand-900/60">
                                        Stok <span x-text="angka(p.stock)"></span> <span x-text="p.unit"></span>
                                    </p>
                                </div>
                            </div>
                        </button>
                    </template>

                    <template x-if="produkTersaring.length === 0">
                        <p class="col-span-full py-8 text-center text-sm text-brand-900/60">
                            Tidak ada produk yang cocok.
                        </p>
                    </template>
                </div>
            </section>

            {{-- Keranjang --}}
            <section class="card h-fit xl:sticky xl:top-24" aria-label="Keranjang transaksi">
                <div class="flex items-center justify-between border-b border-brand-100 px-4 py-3">
                    <h2 class="font-bold text-brand-950">Keranjang</h2>
                    <button type="button" x-show="cart.length > 0" x-cloak @click="kosongkan()"
                            class="text-xs font-semibold text-danger hover:underline">Kosongkan</button>
                </div>

                <form method="POST" action="{{ route('pos.store') }}" enctype="multipart/form-data" class="p-4" x-data="{ proofPreview: null, zoomQris: false }">
                    @csrf
                    <input type="hidden" name="conversation_id" :value="conversationId ?? ''">

                    <div class="space-y-2">
                        <template x-for="(item, i) in cart" :key="item.id">
                            <div class="rounded-xl border border-brand-100 bg-brand-50/60 p-2.5">
                                <input type="hidden" :name="'items[' + i + '][product_id]'" :value="item.id">
                                <input type="hidden" :name="'items[' + i + '][qty]'" :value="item.qty">

                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-brand-950" x-text="item.name"></p>
                                        <p class="text-[11px] text-brand-900/60">
                                            <span x-text="rupiah(item.price)"></span>/<span x-text="item.unit"></span>
                                        </p>
                                    </div>
                                    <button type="button" @click="hapus(i)" class="text-xs font-semibold text-danger hover:underline">Hapus</button>
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1">
                                        <button type="button" @click="kurangi(i)"
                                                class="grid size-7 place-items-center rounded-lg border border-brand-200 bg-white text-sm font-bold text-brand-900 hover:bg-brand-50">−</button>
                                        <input type="number" step="0.01" min="0.01" x-model.number="item.qty"
                                               class="w-16 rounded-lg border border-brand-200 bg-white px-2 py-1 text-center text-sm focus:border-brand-500 focus:outline-none">
                                        <button type="button" @click="tambahQty(i)"
                                                class="grid size-7 place-items-center rounded-lg border border-brand-200 bg-white text-sm font-bold text-brand-900 hover:bg-brand-50">+</button>
                                    </div>
                                    <p class="text-sm font-bold text-brand-800" x-text="rupiah(item.price * (item.qty || 0))"></p>
                                </div>
                                <p class="mt-1 text-[11px] text-warning" x-show="item.qty > item.stock" x-cloak>
                                    Melebihi stok tersedia (<span x-text="angka(item.stock)"></span>).
                                </p>
                            </div>
                        </template>

                        <p x-show="cart.length === 0" class="rounded-xl border border-dashed border-brand-200 px-3 py-8 text-center text-sm text-brand-900/60">
                            Keranjang kosong. Klik produk di sebelah kiri.
                        </p>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="customer_name" class="block text-xs font-semibold text-brand-900">Nama pelanggan</label>
                            <input id="customer_name" name="customer_name" type="text" maxlength="120" x-model="customerName"
                                   placeholder="Opsional"
                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                        </div>
                        <div>
                            <label for="payment_method" class="block text-xs font-semibold text-brand-900">Metode bayar</label>
                            <select id="payment_method" name="payment_method" x-model="metode"
                                    class="mt-1 w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                                <option value="tunai">Tunai</option>
                                <option value="transfer">Transfer</option>
                                <option value="qris">QRIS</option>
                                <option value="cod">COD</option>
                            </select>
                        </div>
                    </div>

                    {{-- Panduan Pembayaran Non-Tunai (QRIS / Transfer) --}}
                    <div x-show="metode === 'qris'" x-cloak class="mt-3 rounded-xl border border-brand-200 bg-brand-50/70 p-3 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-brand-950 flex items-center gap-1.5">
                                <svg viewBox="0 0 24 24" class="size-4 text-brand-700" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="14" width="7" height="7"></rect>
                                    <rect x="3" y="14" width="7" height="7"></rect>
                                </svg>
                                Scan QRIS Toko
                            </span>
                            <a href="{{ route('payment-settings.index') }}" class="text-[10px] font-semibold text-brand-700 hover:underline">
                                Ubah QRIS ⚙
                            </a>
                        </div>
                        <div class="mt-2.5 flex items-center gap-3">
                            <div class="relative size-20 shrink-0 cursor-zoom-in group" @click="zoomQris = true" title="Ketuk untuk perbesar penuh">
                                <img src="{{ $paymentSetting->qrisImageUrl() }}" alt="QRIS Toko"
                                     class="size-full rounded-lg border border-brand-200 bg-white object-contain p-1 shadow-xs group-hover:scale-105 transition-transform">
                                <span class="absolute -bottom-1 -right-1 bg-brand-900 text-white text-[9px] font-bold px-1 rounded shadow-2xs">🔍</span>
                            </div>
                            <div class="space-y-1 text-brand-900/80">
                                <p class="font-bold text-brand-950">{{ $paymentSetting->qris_merchant_name }}</p>
                                @if ($paymentSetting->qris_nmid)
                                    <p class="text-[11px] font-mono">NMID: {{ $paymentSetting->qris_nmid }}</p>
                                @endif
                                <p class="text-[10px] text-brand-900/60 leading-tight">Ketuk gambar QR untuk perbesar penuh agar mudah di-scan pembeli.</p>
                            </div>
                        </div>
                    </div>

                    {{-- Lightbox Zoom QRIS POS --}}
                    <div x-show="zoomQris" x-cloak
                         class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-black/90 p-4 backdrop-blur-md"
                         @keydown.escape.window="zoomQris = false"
                         @click="zoomQris = false">
                        <div class="relative max-w-sm w-full rounded-3xl bg-white p-5 shadow-2xl text-center space-y-3" @click.stop>
                            <div class="flex items-center justify-between border-b border-brand-100 pb-2">
                                <span class="text-xs font-extrabold text-brand-950 uppercase tracking-wide">Scan QRIS Kasir</span>
                                <button type="button" @click="zoomQris = false" class="rounded-lg p-1 text-brand-400 hover:text-brand-950 font-bold">
                                    ✕
                                </button>
                            </div>
                            <div class="bg-white p-2 rounded-2xl border-2 border-brand-300 shadow-inner">
                                <img src="{{ $paymentSetting->qrisImageUrl() }}" alt="QRIS Kasir Layar Penuh"
                                     class="w-full max-h-[60vh] object-contain mx-auto rounded-xl">
                            </div>
                            <div>
                                <p class="font-extrabold text-xs text-brand-950">{{ $paymentSetting->qris_merchant_name }}</p>
                                @if ($paymentSetting->qris_nmid)
                                    <p class="text-[10px] text-brand-900/60 font-mono">NMID: {{ $paymentSetting->qris_nmid }}</p>
                                @endif
                            </div>
                            <button type="button" @click="zoomQris = false" class="btn-primary w-full !text-xs !py-2">
                                Tutup
                            </button>
                        </div>
                    </div>

                    <div x-show="metode === 'transfer'" x-cloak class="mt-3 rounded-xl border border-brand-200 bg-brand-50/70 p-3 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-brand-950 flex items-center gap-1.5">
                                <svg viewBox="0 0 24 24" class="size-4 text-brand-700" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                </svg>
                                Rekening Transfer Toko
                            </span>
                            <a href="{{ route('payment-settings.index') }}" class="text-[10px] font-semibold text-brand-700 hover:underline">
                                Ubah Rekening ⚙
                            </a>
                        </div>
                        <div class="rounded-lg bg-white p-2 border border-brand-200 space-y-1.5 text-[11px]">
                            @if ($paymentSetting->bca_account_no)
                                <div class="flex justify-between items-center">
                                    <span class="font-semibold text-brand-950">BCA: <code class="font-mono font-bold text-brand-800">{{ $paymentSetting->bca_account_no }}</code></span>
                                    <span class="text-[10px] text-brand-900/60">a.n {{ $paymentSetting->bca_account_name }}</span>
                                </div>
                            @endif
                            @if ($paymentSetting->mandiri_account_no)
                                <div class="flex justify-between items-center border-t border-brand-100 pt-1">
                                    <span class="font-semibold text-brand-950">Mandiri: <code class="font-mono font-bold text-brand-800">{{ $paymentSetting->mandiri_account_no }}</code></span>
                                    <span class="text-[10px] text-brand-900/60">a.n {{ $paymentSetting->mandiri_account_name }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="discount" class="block text-xs font-semibold text-brand-900">Diskon (Rp)</label>
                        <input id="discount" name="discount" type="number" step="1" min="0" x-model.number="diskon"
                               class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                    </div>

                    <div class="mt-4 space-y-1.5 rounded-xl bg-brand-50 p-3 text-sm">
                        <div class="flex justify-between text-brand-900/80">
                            <span>Subtotal</span>
                            <span x-text="rupiah(subtotal)"></span>
                        </div>
                        <div class="flex justify-between text-brand-900/80" x-show="diskon > 0" x-cloak>
                            <span>Diskon</span>
                            <span x-text="'− ' + rupiah(diskon)"></span>
                        </div>
                        <div class="flex justify-between border-t border-brand-200 pt-1.5 text-base font-extrabold text-brand-950">
                            <span>Total</span>
                            <span x-text="rupiah(total)"></span>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="paid" class="block text-xs font-semibold text-brand-900">Uang diterima (Rp)</label>
                        <div class="mt-1 flex gap-2">
                            <input id="paid" name="paid" type="number" step="1" min="0" x-model.number="dibayar" required
                                   class="w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                            <button type="button" @click="dibayar = total"
                                    class="shrink-0 rounded-xl border border-brand-200 px-3 py-2 text-xs font-semibold text-brand-900 hover:bg-brand-50">
                                Uang pas
                            </button>
                        </div>
                        <p class="mt-1.5 text-sm font-semibold" :class="kembalian < 0 ? 'text-danger' : 'text-brand-800'">
                            Kembalian: <span x-text="rupiah(kembalian)"></span>
                        </p>
                    </div>

                    <div class="mt-3">
                        <label for="note" class="block text-xs font-semibold text-brand-900">Catatan (opsional)</label>
                        <input id="note" name="note" type="text" maxlength="255" x-model="catatan"
                               class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                    </div>

                    {{-- Upload Bukti Pembayaran (Transfer / QRIS) --}}
                    <div class="mt-3" x-show="metode === 'qris' || metode === 'transfer' || metode === 'cod'" x-cloak>
                        <label class="block text-xs font-semibold text-brand-900">
                            Unggah Bukti Transfer / QRIS <span class="font-normal text-brand-900/60">(Opsional)</span>
                        </label>
                        <div class="mt-1 flex items-center gap-3">
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-dashed border-brand-300 bg-brand-50/60 px-3 py-2 text-xs font-semibold text-brand-800 transition-colors hover:bg-brand-100">
                                <svg viewBox="0 0 24 24" class="size-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                                <span>Pilih Gambar</span>
                                <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden"
                                       @change="const file = $event.target.files[0]; if (file) { proofPreview = URL.createObjectURL(file); } else { proofPreview = null; }">
                            </label>
                            <span class="text-[11px] text-brand-900/60 truncate max-w-[140px]" x-show="!proofPreview">Belum ada file</span>
                            <span class="text-[11px] font-semibold text-brand-700" x-show="proofPreview" x-cloak>File dipilih</span>
                        </div>
                        <template x-if="proofPreview">
                            <div class="mt-2 relative inline-block rounded-lg border border-brand-200 bg-white p-1">
                                <img :src="proofPreview" alt="Pratinjau Bukti" class="h-20 w-20 rounded object-cover">
                                <button type="button" @click="proofPreview = null; $el.closest('form').querySelector('input[name=payment_proof]').value = ''"
                                        class="absolute -top-1.5 -right-1.5 grid size-5 place-items-center rounded-full bg-danger text-white text-[10px] font-bold shadow hover:bg-red-700" title="Hapus foto">
                                    ✕
                                </button>
                            </div>
                        </template>
                    </div>

                    <button type="submit"
                            class="btn-primary mt-4 w-full"
                            :disabled="cart.length === 0 || total <= 0 || kembalian < 0"
                            :class="(cart.length === 0 || total <= 0 || kembalian < 0) ? 'opacity-60' : ''">
                        Simpan Transaksi
                    </button>
                </form>
            </section>
        </div>
    </div>
@endsection
