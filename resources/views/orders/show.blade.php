@extends('layouts.admin')

@section('title', 'Detail Transaksi')

@section('content')
    <style>
        @media print {
            aside, header, .print\:hidden { display: none !important; }
            main { padding: 0 !important; }
            body { background: #fff !important; }
        }
    </style>

    <div class="mx-auto max-w-3xl space-y-5">

        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <div>
                <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">← Kembali ke daftar pesanan</a>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-brand-950">Detail Transaksi</h1>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('orders.manage', ['q' => $pesanan->invoice_no]) }}"
                   class="btn-ghost border border-brand-200 bg-white">
                    Kelola Pesanan
                </a>
                <button type="button" onclick="window.print()" class="btn-ghost">Cetak Struk</button>

                {{-- Tahap 1: Konfirmasi Pesanan --}}
                @if (in_array($pesanan->status, [\App\Models\Order::STATUS_PENDING, \App\Models\Order::STATUS_AWAITING_PAYMENT], true))
                    <form method="POST" action="{{ route('orders.confirm', $pesanan) }}"
                          onsubmit="return confirm('Konfirmasi pesanan {{ $pesanan->invoice_no }}? Sayuran akan mulai disiapkan dan ditimbang.');">
                        @csrf
                        <button type="submit" class="btn-primary !bg-indigo-600 hover:!bg-indigo-700 flex items-center gap-1.5 shadow-xs">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.2">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            <span>{{ $pesanan->isPickup() ? 'Konfirmasi & Mulai Disiapkan' : 'Konfirmasi Pesanan' }}</span>
                        </button>
                    </form>
                {{-- Tahap 2: Siap Diproses — Kirim (kurir) atau Tandai Siap Diambil (pickup) --}}
                @elseif ($pesanan->status === \App\Models\Order::STATUS_CONFIRMED)
                    @if ($pesanan->isPickup())
                        <form method="POST" action="{{ route('orders.ship', $pesanan) }}"
                              onsubmit="return confirm('Tandai pesanan {{ $pesanan->invoice_no }} sudah ditimbang dan siap diambil di kebun?');">
                            @csrf
                            <button type="submit" class="btn-primary !bg-emerald-600 hover:!bg-emerald-700 flex items-center gap-1.5 shadow-xs">
                                <span>🏪</span>
                                <span>Tandai Siap Diambil</span>
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('orders.ship', $pesanan) }}"
                              onsubmit="return confirm('Kirim pesanan {{ $pesanan->invoice_no }} ke alamat pembeli via kurir?');">
                            @csrf
                            <button type="submit" class="btn-primary !bg-sky-600 hover:!bg-sky-700 flex items-center gap-1.5 shadow-xs">
                                <span>🚚</span>
                                <span>Kirim Pesanan (Kurir)</span>
                            </button>
                        </form>
                    @endif
                @endif

                @unless ($pesanan->isCancelled())
                    @if ($pesanan->phone)
                        <a href="{{ app(\App\Services\WhatsApp\WhatsAppService::class)->waLink($pesanan) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-800 hover:bg-emerald-100">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z" />
                            </svg>
                            <span>Kirim ke WA</span>
                        </a>
                    @endif

                    <div x-data="{ batalOpen: false, alasan: '' }">
                        <button type="button" @click="batalOpen = true"
                                class="rounded-xl border border-danger/30 px-4 py-2.5 text-sm font-semibold text-danger hover:bg-rose-50">
                            Batalkan
                        </button>

                        {{-- Modal alasan pembatalan --}}
                        <div x-show="batalOpen" x-cloak style="display: none;"
                             class="fixed inset-0 z-50 flex items-center justify-center p-4 print:hidden"
                             role="dialog" aria-modal="true" aria-label="Batalkan pesanan">
                            <div class="absolute inset-0 bg-slate-900/50" @click="batalOpen = false"></div>

                            <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                                    <div>
                                        <h3 class="text-base font-extrabold text-slate-900">Batalkan Pesanan</h3>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Stok akan dikembalikan dan percakapan pelanggan otomatis ditandai selesai.
                                        </p>
                                    </div>
                                    <button type="button" @click="batalOpen = false"
                                            class="grid size-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                                            aria-label="Tutup">
                                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M18 6 6 18M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>

                                <form method="POST" action="{{ route('orders.cancel', $pesanan) }}" class="mt-4 space-y-4">
                                    @csrf

                                    <div class="space-y-2">
                                        <p class="text-xs font-bold text-slate-700">Alasan cepat (opsional):</p>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach (['Stok habis', 'Alamat di luar jangkauan', 'Pembayaran tidak diterima', 'Permintaan pelanggan'] as $pilihan)
                                                <button type="button" @click="alasan = '{{ $pilihan }}'"
                                                        :class="alasan === '{{ $pilihan }}' ? 'border-rose-400 bg-rose-50 text-rose-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                                        class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-colors">
                                                    {{ $pilihan }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div>
                                        <label for="cancel_reason" class="block text-xs font-bold text-slate-700 mb-1.5">
                                            Alasan pembatalan (opsional):
                                        </label>
                                        <textarea id="cancel_reason" name="cancel_reason" rows="2" x-model="alasan"
                                                  maxlength="255"
                                                  placeholder="mis. Stok habis setelah pengecekan fisik"
                                                  class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:border-rose-400 focus:ring-2 focus:ring-rose-200 focus:outline-none"></textarea>
                                        <p class="mt-1 text-[11px] text-slate-500">Alasan ini ikut dikirim ke pelanggan melalui chat.</p>
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-1">
                                        <button type="button" @click="batalOpen = false"
                                                class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                            Kembali
                                        </button>
                                        <button type="submit"
                                                class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-rose-700">
                                            Ya, Batalkan Pesanan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endunless
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-900 print:hidden" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($pesanan->isCancelled())
            <div class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-sm font-semibold text-danger print:hidden" role="alert">
                Transaksi ini dibatalkan pada {{ $pesanan->cancelled_at?->format('d/m/Y H:i') }}. Stok sudah dikembalikan.
                @if ($pesanan->cancel_reason)
                    <span class="mt-1 block text-xs font-medium text-rose-700">Alasan: {{ $pesanan->cancel_reason }}</span>
                @endif
            </div>
        @endif

        {{-- Stepper Alur Pesanan & Pengiriman COD --}}
        <div class="card p-4 print:hidden space-y-3">
            <div class="flex items-center justify-between border-b border-brand-100 pb-2">
                <div class="flex items-center gap-2">
                    <span class="text-base">📋</span>
                    <h3 class="text-xs font-bold text-brand-950">Alur Proses Pesanan</h3>
                </div>
                <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold {{ $pesanan->statusBadge() }}">
                    Status: {{ $pesanan->statusLabel() }}
                </span>
            </div>

            @if ($pesanan->isPickup())
                {{-- Alur 4 Tahap untuk Ambil Sendiri di Kebun --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
                    {{-- Step 1: Pesanan Masuk --}}
                    <div class="rounded-xl p-2.5 border {{ in_array($pesanan->status, [\App\Models\Order::STATUS_PENDING, \App\Models\Order::STATUS_AWAITING_PAYMENT], true) ? 'border-amber-400 bg-amber-50/80 font-bold text-amber-950' : 'border-brand-100 bg-brand-50/40 text-brand-900/60' }}">
                        <div class="flex items-center gap-1.5">
                            <span class="size-5 rounded-full grid place-items-center text-[10px] {{ in_array($pesanan->status, [\App\Models\Order::STATUS_PENDING, \App\Models\Order::STATUS_AWAITING_PAYMENT], true) ? 'bg-amber-600 text-white' : 'bg-brand-200 text-brand-800' }}">1</span>
                            <span>Pesanan Masuk</span>
                        </div>
                        <p class="mt-1 text-[10px] font-normal leading-tight">Cek stok fisik &amp; sesuaikan timbangan riil.</p>
                    </div>

                    {{-- Step 2: Dikonfirmasi & Disiapkan --}}
                    <div class="rounded-xl p-2.5 border {{ $pesanan->status === \App\Models\Order::STATUS_CONFIRMED ? 'border-indigo-400 bg-indigo-50/80 font-bold text-indigo-950' : 'border-brand-100 bg-brand-50/40 text-brand-900/60' }}">
                        <div class="flex items-center gap-1.5">
                            <span class="size-5 rounded-full grid place-items-center text-[10px] {{ $pesanan->status === \App\Models\Order::STATUS_CONFIRMED ? 'bg-indigo-600 text-white' : 'bg-brand-200 text-brand-800' }}">2</span>
                            <span>Dikonfirmasi (Disiapkan)</span>
                        </div>
                        <p class="mt-1 text-[10px] font-normal leading-tight">Sayuran dipanen, ditimbang riil &amp; dipacking.</p>
                    </div>

                    {{-- Step 3: Siap Diambil --}}
                    <div class="rounded-xl p-2.5 border {{ $pesanan->status === \App\Models\Order::STATUS_SHIPPED ? 'border-emerald-400 bg-emerald-50/80 font-bold text-emerald-950' : 'border-brand-100 bg-brand-50/40 text-brand-900/60' }}">
                        <div class="flex items-center gap-1.5">
                            <span class="size-5 rounded-full grid place-items-center text-[10px] {{ $pesanan->status === \App\Models\Order::STATUS_SHIPPED ? 'bg-emerald-600 text-white' : 'bg-brand-200 text-brand-800' }}">3</span>
                            <span>Siap Diambil</span>
                        </div>
                        <p class="mt-1 text-[10px] font-normal leading-tight">Silakan ambil di kebun pada jam operasional.</p>
                    </div>

                    {{-- Step 4: Selesai & Lunas --}}
                    <div class="rounded-xl p-2.5 border {{ $pesanan->status === \App\Models\Order::STATUS_PAID ? 'border-emerald-400 bg-emerald-50/80 font-bold text-emerald-950' : 'border-brand-100 bg-brand-50/40 text-brand-900/60' }}">
                        <div class="flex items-center gap-1.5">
                            <span class="size-5 rounded-full grid place-items-center text-[10px] {{ $pesanan->status === \App\Models\Order::STATUS_PAID ? 'bg-emerald-600 text-white' : 'bg-brand-200 text-brand-800' }}">4</span>
                            <span>Selesai &amp; Lunas</span>
                        </div>
                        <p class="mt-1 text-[10px] font-normal leading-tight">Pembeli mengambil sayur &amp; bayar di kasir.</p>
                    </div>
                </div>
            @else
                {{-- Alur 4 Tahap untuk Diantar Kurir Kebun --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
                    {{-- Step 1 --}}
                    <div class="rounded-xl p-2.5 border {{ in_array($pesanan->status, [\App\Models\Order::STATUS_PENDING, \App\Models\Order::STATUS_AWAITING_PAYMENT], true) ? 'border-amber-400 bg-amber-50/80 font-bold text-amber-950' : 'border-brand-100 bg-brand-50/40 text-brand-900/60' }}">
                        <div class="flex items-center gap-1.5">
                            <span class="size-5 rounded-full grid place-items-center text-[10px] {{ in_array($pesanan->status, [\App\Models\Order::STATUS_PENDING, \App\Models\Order::STATUS_AWAITING_PAYMENT], true) ? 'bg-amber-600 text-white' : 'bg-brand-200 text-brand-800' }}">1</span>
                            <span>Pesanan Masuk</span>
                        </div>
                        <p class="mt-1 text-[10px] font-normal leading-tight">Cek stok fisik &amp; sesuaikan timbangan riil.</p>
                    </div>

                    {{-- Step 2 --}}
                    <div class="rounded-xl p-2.5 border {{ $pesanan->status === \App\Models\Order::STATUS_CONFIRMED ? 'border-indigo-400 bg-indigo-50/80 font-bold text-indigo-950' : 'border-brand-100 bg-brand-50/40 text-brand-900/60' }}">
                        <div class="flex items-center gap-1.5">
                            <span class="size-5 rounded-full grid place-items-center text-[10px] {{ $pesanan->status === \App\Models\Order::STATUS_CONFIRMED ? 'bg-indigo-600 text-white' : 'bg-brand-200 text-brand-800' }}">2</span>
                            <span>Dikonfirmasi</span>
                        </div>
                        <p class="mt-1 text-[10px] font-normal leading-tight">Sayuran sedang disiapkan &amp; dipacking.</p>
                    </div>

                    {{-- Step 3 --}}
                    <div class="rounded-xl p-2.5 border {{ $pesanan->status === \App\Models\Order::STATUS_SHIPPED ? 'border-sky-400 bg-sky-50/80 font-bold text-sky-950' : 'border-brand-100 bg-brand-50/40 text-brand-900/60' }}">
                        <div class="flex items-center gap-1.5">
                            <span class="size-5 rounded-full grid place-items-center text-[10px] {{ $pesanan->status === \App\Models\Order::STATUS_SHIPPED ? 'bg-sky-600 text-white' : 'bg-brand-200 text-brand-800' }}">3</span>
                            <span>Sedang Dikirim</span>
                        </div>
                        <p class="mt-1 text-[10px] font-normal leading-tight">Kurir dalam perjalanan membawa sayur.</p>
                    </div>

                    {{-- Step 4 --}}
                    <div class="rounded-xl p-2.5 border {{ $pesanan->status === \App\Models\Order::STATUS_PAID ? 'border-emerald-400 bg-emerald-50/80 font-bold text-emerald-950' : 'border-brand-100 bg-brand-50/40 text-brand-900/60' }}">
                        <div class="flex items-center gap-1.5">
                            <span class="size-5 rounded-full grid place-items-center text-[10px] {{ $pesanan->status === \App\Models\Order::STATUS_PAID ? 'bg-emerald-600 text-white' : 'bg-brand-200 text-brand-800' }}">4</span>
                            <span>Selesai &amp; Lunas</span>
                        </div>
                        <p class="mt-1 text-[10px] font-normal leading-tight">Uang COD/transfer diterima kasir.</p>
                    </div>
                </div>
            @endif
        </div>

        {{-- Form Koreksi Timbangan Riil Kasir (Khusus pesanan belum lunas) --}}
        @if ($pesanan->status !== \App\Models\Order::STATUS_PAID && ! $pesanan->isCancelled())
            <div class="card mx-auto max-w-md p-4 bg-emerald-50/40 border-brand-200 print:hidden" x-data="{ openEdit: false }">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="grid size-7 place-items-center rounded-lg bg-brand-700 text-white text-xs font-bold shadow-xs">⚖️</span>
                        <div>
                            <h3 class="text-xs font-bold text-brand-950">Timbangan Riil Hasil Panen</h3>
                            <p class="text-[11px] text-brand-900/70">Sesuaikan berat aktual timbangan fisik kebun jika berbeda dari estimasi pembeli.</p>
                        </div>
                    </div>
                    <button type="button" @click="openEdit = !openEdit"
                            class="rounded-lg border border-brand-300 bg-white px-2.5 py-1 text-xs font-semibold text-brand-800 hover:bg-brand-50 shadow-2xs">
                        <span x-text="openEdit ? 'Tutup' : 'Sesuaikan'"></span>
                    </button>
                </div>

                <form x-show="openEdit" x-cloak method="POST" action="{{ route('orders.adjustWeights', $pesanan) }}" class="mt-3 space-y-3 border-t border-brand-200/60 pt-3">
                    @csrf
                    @method('PATCH')

                    <div class="space-y-2">
                        @foreach ($pesanan->items as $index => $item)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-brand-200/80 bg-white p-2.5">
                                <input type="hidden" name="items[{{ $index }}][item_id]" value="{{ $item->id }}">
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-brand-950 truncate">{{ $item->product_name }}</p>
                                    <p class="text-[10px] text-brand-900/60">
                                        Harga: Rp{{ number_format((float) $item->price, 0, ',', '.') }}/{{ $item->unit }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <input type="number"
                                           name="items[{{ $index }}][qty]"
                                           value="{{ (float) $item->qty }}"
                                           step="{{ $item->unit === 'gram' ? '1' : '0.1' }}"
                                           min="1"
                                           required
                                           class="w-20 rounded-lg border border-brand-300 bg-brand-50/50 px-2 py-1 text-center text-xs font-bold text-brand-950 focus:border-brand-500 focus:bg-white focus:outline-none">
                                    <span class="text-xs font-bold text-brand-900/80">{{ $item->unit }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="rounded-lg bg-amber-50 border border-amber-200/80 p-2 text-[11px] text-amber-900 leading-tight">
                        💡 <strong>Catatan:</strong> Menyimpan timbangan riil otomatis mengoreksi total tagihan, memotong/menyesuaikan stok katalog kebun, dan mengirim notifikasi ke chat pelanggan.
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="openEdit = false" class="btn-ghost !text-xs !py-1.5">Batal</button>
                        <button type="submit" class="btn-primary !text-xs !py-1.5">Simpan Timbangan Riil</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Panel Penyelesaian Pembayaran & Upload Bukti Pembayaran oleh Kasir --}}
        @if ($pesanan->status !== \App\Models\Order::STATUS_PAID && ! $pesanan->isCancelled())
            @php
                $paymentSetting = \App\Models\PaymentSetting::current();
            @endphp
            <div class="card mx-auto max-w-md p-4 bg-white border-brand-200 print:hidden space-y-3 shadow-xs" x-data="{ showPaymentModal: false, copied: '', zoomQris: false }">
                <div class="flex items-center justify-between border-b border-brand-100 pb-2">
                    <div class="flex items-center gap-2">
                        <span class="grid size-7 place-items-center rounded-lg bg-emerald-600 text-white text-xs font-bold">💳</span>
                        <div>
                            <h3 class="text-xs font-bold text-brand-950">Penyelesaian Pembayaran</h3>
                            <p class="text-[11px] text-brand-900/70">
                                {{ $pesanan->shipping_type === 'pickup' ? 'Pembeli mengambil sayur di meja kasir kebun (Tunai / QRIS / Transfer).' : 'Pembeli ingin bayar non-tunai saat tiba atau kurir menyetor hasil COD.' }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Tombol Buka QRIS & No Rekening untuk disodorkan ke Pembeli --}}
                <button type="button" @click="showPaymentModal = true"
                        class="w-full flex items-center justify-center gap-2 rounded-xl border-2 border-emerald-300 bg-emerald-50 hover:bg-emerald-100 py-2.5 px-3 text-xs font-bold text-emerald-950 shadow-xs transition-all active:scale-98">
                    <span class="text-base">📱</span>
                    <span>Tampilkan QRIS &amp; No Rekening ke Pembeli</span>
                </button>

                {{-- Modal Pop-up QRIS & Rekening Toko --}}
                <div x-show="showPaymentModal" x-cloak
                     class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs"
                     @keydown.escape.window="showPaymentModal = false">
                    <div class="w-full max-w-sm rounded-3xl bg-white p-5 shadow-2xl border border-brand-200 space-y-4"
                         @click.outside="showPaymentModal = false">
                        <div class="flex items-center justify-between border-b border-brand-100 pb-2.5">
                            <div>
                                <h4 class="font-extrabold text-sm text-brand-950">Pembayaran Non-Tunai</h4>
                                <p class="text-[10px] text-brand-900/60">Scan QRIS atau Transfer Rekening</p>
                            </div>
                            <button type="button" @click="showPaymentModal = false"
                                    class="rounded-xl p-1.5 text-brand-400 hover:bg-brand-100 hover:text-brand-950 transition-colors">
                                ✕
                            </button>
                        </div>

                        {{-- Total yang harus dibayar --}}
                        <div class="rounded-xl bg-brand-50 p-2.5 text-center border border-brand-200/80">
                            <span class="text-[11px] text-brand-900/70 block font-medium">Total yang Perlu Dibayar:</span>
                            <span class="text-lg font-black text-brand-800">Rp{{ number_format((float) $pesanan->total, 0, ',', '.') }}</span>
                        </div>

                        {{-- Gambar QRIS Besar (Bisa diklik untuk perbesar lagi) --}}
                        <div class="text-center space-y-1.5">
                            <div class="relative mx-auto size-52 rounded-2xl border-2 border-brand-300 bg-white p-2.5 shadow-sm flex items-center justify-center cursor-zoom-in group"
                                 @click="zoomQris = true" title="Ketuk untuk perbesar penuh">
                                <img src="{{ $paymentSetting->qrisImageUrl() }}" alt="QRIS Toko"
                                     class="size-full object-contain rounded-xl group-hover:scale-105 transition-transform">
                                <div class="absolute bottom-2 right-2 rounded-md bg-brand-950/80 px-2 py-0.5 text-[10px] font-bold text-white shadow-xs flex items-center gap-1">
                                    <svg viewBox="0 0 24 24" class="size-3" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                        <line x1="11" y1="8" x2="11" y2="14"></line>
                                        <line x1="8" y1="11" x2="14" y2="11"></line>
                                    </svg>
                                    <span>Perbesar</span>
                                </div>
                            </div>
                            <p class="font-bold text-xs text-brand-950">{{ $paymentSetting->qris_merchant_name }}</p>
                            @if ($paymentSetting->qris_nmid)
                                <p class="text-[10px] text-brand-900/60 font-mono">NMID: {{ $paymentSetting->qris_nmid }}</p>
                            @endif
                            <p class="text-[10px] text-brand-900/70">Ketuk gambar QR di atas untuk tampilan layar penuh.</p>
                        </div>

                        {{-- Pilihan Transfer Bank --}}
                        <div class="space-y-2 border-t border-brand-100 pt-3">
                            <p class="text-[11px] font-bold text-brand-950">Atau Transfer ke Rekening Toko:</p>

                            @if ($paymentSetting->bca_account_no)
                                <div class="flex items-center justify-between rounded-xl border border-brand-200 bg-brand-50/50 p-2 text-xs">
                                    <div>
                                        <p class="font-bold text-brand-950 text-[11px]">BCA: <span class="font-mono text-brand-800">{{ $paymentSetting->bca_account_no }}</span></p>
                                        <p class="text-[10px] text-brand-900/60">a.n {{ $paymentSetting->bca_account_name }}</p>
                                    </div>
                                    <button type="button"
                                            @click="navigator.clipboard.writeText('{{ preg_replace('/[^0-9]/', '', $paymentSetting->bca_account_no) }}'); copied = 'bca'; setTimeout(() => copied = '', 2000)"
                                            class="rounded-lg border border-brand-200 bg-white px-2 py-1 text-[10px] font-bold text-brand-800 hover:bg-brand-100 shadow-2xs">
                                        <span x-text="copied === 'bca' ? '✓ Tersalin' : 'Salin'"></span>
                                    </button>
                                </div>
                            @endif

                            @if ($paymentSetting->mandiri_account_no)
                                <div class="flex items-center justify-between rounded-xl border border-brand-200 bg-brand-50/50 p-2 text-xs">
                                    <div>
                                        <p class="font-bold text-brand-950 text-[11px]">Mandiri: <span class="font-mono text-brand-800">{{ $paymentSetting->mandiri_account_no }}</span></p>
                                        <p class="text-[10px] text-brand-900/60">a.n {{ $paymentSetting->mandiri_account_name }}</p>
                                    </div>
                                    <button type="button"
                                            @click="navigator.clipboard.writeText('{{ preg_replace('/[^0-9]/', '', $paymentSetting->mandiri_account_no) }}'); copied = 'mandiri'; setTimeout(() => copied = '', 2000)"
                                            class="rounded-lg border border-brand-200 bg-white px-2 py-1 text-[10px] font-bold text-brand-800 hover:bg-brand-100 shadow-2xs">
                                        <span x-text="copied === 'mandiri' ? '✓ Tersalin' : 'Salin'"></span>
                                    </button>
                                </div>
                            @endif
                        </div>

                        <button type="button" @click="showPaymentModal = false"
                                class="btn-primary w-full !py-2 text-xs font-bold">
                            Tutup Tampilan QRIS
                        </button>
                    </div>
                </div>

                {{-- Lightbox Zoom QRIS Layar Penuh --}}
                <div x-show="zoomQris" x-cloak
                     class="fixed inset-0 z-[70] flex flex-col items-center justify-center bg-black/90 p-4 backdrop-blur-md"
                     @keydown.escape.window="zoomQris = false"
                     @click="zoomQris = false">
                    <div class="relative max-w-sm w-full rounded-3xl bg-white p-5 shadow-2xl text-center space-y-3" @click.stop>
                        <div class="flex items-center justify-between border-b border-brand-100 pb-2">
                            <span class="text-xs font-extrabold text-brand-950 uppercase tracking-wide">Scan QRIS Toko</span>
                            <button type="button" @click="zoomQris = false" class="rounded-lg p-1 text-brand-400 hover:text-brand-950 font-bold">
                                ✕
                            </button>
                        </div>
                        <div class="rounded-xl bg-brand-50 p-2 text-center border border-brand-200">
                            <span class="text-[10px] text-brand-900/70 block">Total Tagihan:</span>
                            <span class="text-base font-black text-brand-800">Rp{{ number_format((float) $pesanan->total, 0, ',', '.') }}</span>
                        </div>
                        <div class="bg-white p-2 rounded-2xl border-2 border-brand-300 shadow-inner">
                            <img src="{{ $paymentSetting->qrisImageUrl() }}" alt="QRIS Toko Layar Penuh"
                                 class="w-full max-h-[55vh] object-contain mx-auto rounded-xl">
                        </div>
                        <div>
                            <p class="font-extrabold text-xs text-brand-950">{{ $paymentSetting->qris_merchant_name }}</p>
                            @if ($paymentSetting->qris_nmid)
                                <p class="text-[10px] text-brand-900/60 font-mono">NMID: {{ $paymentSetting->qris_nmid }}</p>
                            @endif
                        </div>
                        <button type="button" @click="zoomQris = false" class="btn-primary w-full !text-xs !py-2">
                            Tutup Zoom
                        </button>
                    </div>
                </div>

                {{-- Form Selesaikan Transaksi & Upload Bukti --}}
                <form method="POST" action="{{ route('orders.complete', $pesanan) }}" enctype="multipart/form-data" class="space-y-3 pt-1 border-t border-brand-100">
                    @csrf
                    <div>
                        <label class="block font-semibold text-brand-900 text-[11px] mb-1">
                            Foto Bukti Pembayaran (Opsional):
                        </label>
                        <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp"
                               class="block w-full text-xs text-brand-900 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                        <p class="mt-1 text-[10px] text-brand-900/60">
                            {{ $pesanan->isPickup()
                                ? 'Foto bukti pembayaran di kasir kebun (opsional).'
                                : 'Foto struk tanda terima COD atau tangkapan layar bukti transfer kurir.' }}
                        </p>
                    </div>

                    <div class="flex justify-between items-center pt-2 border-t border-brand-100">
                        <div>
                            <span class="text-[10px] text-brand-900/70 block">Total Tagihan:</span>
                            <span class="text-sm font-extrabold text-brand-950">Rp{{ number_format((float) $pesanan->total, 0, ',', '.') }}</span>
                        </div>
                        <button type="submit"
                                onclick="return confirm('Tandai pesanan ini telah diterima pembeli dan pembayaran telah lunas?');"
                                class="btn-primary !bg-emerald-600 hover:!bg-emerald-700 !text-xs !py-2.5 !px-4 shadow-xs">
                            ✓ Selesaikan &amp; Tandai Lunas
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Struk --}}
        <article class="card mx-auto max-w-md p-6 print:max-w-none print:border-0 print:shadow-none">
            <header class="border-b border-dashed border-brand-200 pb-3 text-center">
                <h2 class="text-lg font-extrabold text-brand-950">Kebun Sayur Surabaya</h2>
                <p class="text-[11px] text-brand-900/70">Injoko, Jl. Gayung Kebonsari XI No.15, Ketintang</p>
                <p class="text-[11px] text-brand-900/70">Surabaya, Jawa Timur 60235</p>
            </header>

            <dl class="mt-3 space-y-1 text-xs text-brand-900/80">
                <div class="flex justify-between"><dt>Invoice</dt><dd class="font-mono font-semibold text-brand-950">{{ $pesanan->invoice_no }}</dd></div>
                <div class="flex justify-between"><dt>Waktu</dt><dd>{{ $pesanan->created_at?->format('d/m/Y H:i') }}</dd></div>
                <div class="flex justify-between"><dt>Kasir</dt><dd>{{ $pesanan->kasir?->name ?? '— (Online Chat)' }}</dd></div>
                <div class="flex justify-between"><dt>Pelanggan</dt><dd class="font-semibold text-brand-950">{{ $pesanan->nameForReceipt() }}</dd></div>
                @if ($pesanan->phone)
                    <div class="flex justify-between"><dt>No. Telepon / WA</dt><dd><a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $pesanan->phone) }}" target="_blank" class="text-brand-700 hover:underline">{{ $pesanan->phone }}</a></dd></div>
                @endif
                <div class="flex justify-between border-t border-dashed border-brand-100 pt-1">
                    <dt class="font-medium text-brand-900/60">Metode Kirim</dt>
                    <dd class="font-bold {{ $pesanan->shipping_type === 'pickup' ? 'text-emerald-800' : 'text-brand-950' }}">
                        {{ $pesanan->shipping_type === 'pickup' ? '🏪 Ambil di Kebun (Pickup)' : '🛵 Diantar Kurir Kebun' }}
                    </dd>
                </div>
                @if ($pesanan->shipping_address)
                    <div>
                        <dt class="font-medium text-brand-900/60">{{ $pesanan->shipping_type === 'pickup' ? 'Lokasi Ambil:' : 'Alamat Kirim:' }}</dt>
                        <dd class="mt-0.5 text-brand-950 font-medium">{{ $pesanan->shipping_address }}</dd>
                    </div>
                @endif
                <div class="flex justify-between border-t border-dashed border-brand-100 pt-1"><dt>Pembayaran</dt><dd class="font-medium uppercase">{{ $pesanan->paymentLabel() }}</dd></div>
                <div class="flex justify-between items-center"><dt>Status</dt><dd><span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $pesanan->statusBadge() }}">{{ $pesanan->statusLabel() }}</span></dd></div>
            </dl>

            <table class="mt-4 w-full text-left text-xs">
                <thead class="border-y border-dashed border-brand-200 text-brand-900/70">
                    <tr>
                        <th class="py-1.5 font-semibold">Item</th>
                        <th class="py-1.5 text-center font-semibold">Qty</th>
                        <th class="py-1.5 text-right font-semibold">Harga</th>
                        <th class="py-1.5 text-right font-semibold">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-100">
                    @foreach ($pesanan->items as $item)
                        <tr>
                            <td class="py-1.5 text-brand-950">{{ $item->product_name }}</td>
                            <td class="py-1.5 text-center">
                                {{ rtrim(rtrim(number_format((float) $item->qty, 2, ',', '.'), '0'), ',') }} {{ $item->unit }}
                            </td>
                            <td class="py-1.5 text-right">Rp{{ number_format((float) $item->price, 0, ',', '.') }}</td>
                            <td class="py-1.5 text-right font-semibold">Rp{{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-3 space-y-1 border-t border-dashed border-brand-200 pt-2 text-xs">
                <div class="flex justify-between"><span>Subtotal</span><span>Rp{{ number_format((float) $pesanan->subtotal, 0, ',', '.') }}</span></div>
                @if ((float) $pesanan->shipping_cost > 0)
                    <div class="flex justify-between"><span>Ongkir Kurir</span><span>+ Rp{{ number_format((float) $pesanan->shipping_cost, 0, ',', '.') }}</span></div>
                @endif
                @if ((float) $pesanan->discount > 0)
                    <div class="flex justify-between"><span>Diskon</span><span>− Rp{{ number_format((float) $pesanan->discount, 0, ',', '.') }}</span></div>
                @endif
                <div class="flex justify-between text-sm font-extrabold text-brand-950"><span>Total</span><span>Rp{{ number_format((float) $pesanan->total, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Diterima ({{ $pesanan->paymentLabel() }})</span><span>Rp{{ number_format((float) $pesanan->paid, 0, ',', '.') }}</span></div>
                @if ($pesanan->payment_method === 'tunai')
                    <div class="flex justify-between"><span>Kembalian</span><span>Rp{{ number_format((float) $pesanan->change, 0, ',', '.') }}</span></div>
                @else
                    <div class="flex justify-between font-semibold text-brand-700"><span>Status Non-Tunai</span><span>LUNAS</span></div>
                @endif
            </div>

            @if ($pesanan->note)
                <p class="mt-3 border-t border-dashed border-brand-200 pt-2 text-[11px] text-brand-900/70">
                    Catatan: {{ $pesanan->note }}
                </p>
            @endif

            <p class="mt-4 text-center text-[11px] text-brand-900/60">Terima kasih sudah berbelanja. Sayur segar setiap hari.</p>
        </article>

        @if ($pesanan->payment_proof)
            <div class="card mx-auto mt-4 max-w-md p-4 print:hidden">
                <div class="flex items-center justify-between border-b border-brand-100 pb-2">
                    <h3 class="text-xs font-bold text-brand-950 flex items-center gap-1.5">
                        <svg viewBox="0 0 24 24" class="size-4 text-brand-700" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                        Lampiran Bukti Pembayaran
                    </h3>
                    <div class="flex items-center gap-2 text-[11px]">
                        <a href="{{ route('file.view', ['path' => ltrim($pesanan->payment_proof, '/') ]) }}" target="_blank" rel="noopener noreferrer"
                           class="font-semibold text-brand-700 hover:underline">
                            Lihat Penuh ↗
                        </a>
                        <span class="text-brand-300">·</span>
                        <a href="{{ route('file.download', ['path' => $pesanan->payment_proof]) }}"
                           class="font-semibold text-emerald-700 hover:underline flex items-center gap-1">
                            <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            Unduh
                        </a>
                    </div>
                </div>
                <div class="mt-3 text-center">
                    <a href="{{ route('file.view', ['path' => ltrim($pesanan->payment_proof, '/') ]) }}" target="_blank" rel="noopener noreferrer">
                        <img src="{{ route('file.view', ['path' => ltrim($pesanan->payment_proof, '/') ]) }}" alt="Bukti Pembayaran {{ $pesanan->invoice_no }}"
                             class="mx-auto max-h-72 rounded-xl border border-brand-200 object-contain shadow-xs transition-transform hover:scale-[1.02]">
                    </a>
                </div>
            </div>
        @endif
    </div>
@endsection
