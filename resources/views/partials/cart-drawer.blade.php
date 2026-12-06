{{-- Drawer / Modal Keranjang Belanja Pelanggan --}}
@php
    $cartSetting = \App\Models\PaymentSetting::current();
@endphp
<div x-data
     x-init="
        $store.cart.courier_cost = {{ (float) $cartSetting->courier_cost }};
        $store.cart.delivery_hours = '{{ addslashes($cartSetting->delivery_hours ?? '05.00 – 10.00 WIB') }}';
        $store.cart.operational_hours = '{{ addslashes($cartSetting->operational_hours ?? 'Senin – Sabtu : 07.00 – 17.00 WIB') }}';
     "
     x-show="$store.cart.open"
     x-cloak
     x-effect="if (!$store.cart.open) $store.cart.resetSuccess()"
     class="relative z-[70]"
     aria-labelledby="slide-over-cart-title"
     role="dialog"
     aria-modal="true"
     @keydown.escape.window="$store.cart.open = false">

    {{-- Backdrop gelap lembut --}}
    <div x-show="$store.cart.open"
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-950/45 backdrop-blur-sm transition-opacity"
         @click="$store.cart.open = false"></div>

    <div class="fixed inset-0 overflow-hidden" @click.self="$store.cart.open = false">
        <div class="absolute inset-0 overflow-hidden" @click.self="$store.cart.open = false">
            <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full sm:p-3.5">
                <div x-show="$store.cart.open"
                     x-transition:enter="transform transition ease-out duration-300 sm:duration-400"
                     x-transition:enter-start="translate-x-full opacity-70"
                     x-transition:enter-end="translate-x-0 opacity-100"
                     x-transition:leave="transform transition ease-in duration-250 sm:duration-300"
                     x-transition:leave-start="translate-x-0 opacity-100"
                     x-transition:leave-end="translate-x-full opacity-70"
                     @click.outside="$store.cart.open = false"
                     class="pointer-events-auto w-screen max-w-md">

                    {{-- Modern Floating Sheet Container --}}
                    <div class="flex h-full flex-col overflow-hidden rounded-t-3xl sm:rounded-3xl border border-indigo-100/90 bg-[#FAF8FF] shadow-2xl ring-1 ring-black/5">
                        {{-- Header Sheet Modern --}}
                        <div class="bg-[#00652C] px-5 py-4 text-white flex items-center justify-between shrink-0 shadow-xs">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 place-items-center rounded-2xl bg-white/15 text-lg shadow-inner"><svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1" /><circle cx="19" cy="21" r="1" /><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12" /></svg></span>
                                <div>
                                    <h2 id="slide-over-cart-title" class="text-base font-extrabold tracking-tight leading-tight">
                                        Keranjang Belanja Sayur
                                    </h2>
                                    <p class="text-xs text-emerald-100 font-medium">
                                        <template x-if="!$store.cart.success">
                                            <span><span x-text="$store.cart.count" class="font-bold text-white"></span> sayur segar dipilih</span>
                                        </template>
                                        <template x-if="$store.cart.success">
                                            <span class="font-bold text-white">Pesanan berhasil dicatat</span>
                                        </template>
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="$store.cart.open = false"
                                    class="rounded-xl p-2 text-emerald-100 hover:bg-white/15 hover:text-white transition-all active:scale-95"
                                    aria-label="Tutup keranjang">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path d="M18 6 6 18M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {{-- Panel Sukses: Pesanan Tersimpan + Konfirmasi WhatsApp --}}
                        <template x-if="$store.cart.success">
                            <div class="flex-1 overflow-y-auto p-6">
                                <div class="flex flex-col items-center text-center space-y-4 py-6">
                                    <span class="grid size-16 place-items-center rounded-full bg-emerald-100 text-emerald-700">
                                        <svg viewBox="0 0 24 24" class="size-8" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                    </span>

                                    <div class="space-y-1">
                                        <h3 class="text-lg font-extrabold text-slate-900">Pesanan Berhasil Dibuat</h3>
                                        <p class="text-xs text-slate-500">Pesanan Anda sudah otomatis tercatat di kasir kami.</p>
                                    </div>

                                    <template x-if="$store.cart.invoice_no">
                                        <div class="rounded-xl border border-indigo-100 bg-[#F2F3FF] px-4 py-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">No. Pesanan</span>
                                            <p class="text-sm font-extrabold text-[#00652C]" x-text="$store.cart.invoice_no"></p>
                                        </div>
                                    </template>

                                    <div class="w-full rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 text-left space-y-2">
                                        <p class="text-xs font-bold text-emerald-900">Langkah terakhir: konfirmasi ke WhatsApp toko</p>
                                        <p class="text-[11px] leading-relaxed text-emerald-800/80">
                                            WhatsApp terbuka dengan rincian pesanan sudah terisi. Cukup tekan tombol <strong>Kirim</strong> agar admin kami langsung menerima pesanan Anda.
                                        </p>
                                    </div>

                                    <template x-if="$store.cart.wa_link">
                                        <a :href="$store.cart.wa_link" target="_blank" rel="noopener noreferrer"
                                           class="btn-primary !bg-[#00652C] hover:!bg-[#004d22] w-full !py-3.5 text-xs font-extrabold shadow-lg shadow-[#00652C]/25 flex items-center justify-center gap-2 rounded-2xl">
                                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z" />
                                            </svg>
                                            <span>Kirim Konfirmasi ke WhatsApp</span>
                                        </a>
                                    </template>

                                    <p class="text-[10px] text-slate-400 leading-relaxed">
                                        Kalau WhatsApp tidak terbuka otomatis (popup diblokir), gunakan tombol di atas.
                                        Pesanan tetap kami proses meskipun konfirmasi WA terlewat.
                                    </p>

                                    <button type="button" @click="$store.cart.resetSuccess(); $store.cart.open = false"
                                            class="text-xs font-semibold text-slate-500 hover:text-slate-800 underline underline-offset-2">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </template>

                        {{-- Isi Keranjang --}}
                        <div x-show="!$store.cart.success" class="flex-1 overflow-y-auto p-5 space-y-4">
                            {{-- Kondisi Kosong --}}
                            <template x-if="$store.cart.items.length === 0">
                                <div class="py-20 text-center space-y-3">
                                    <span class="text-5xl block animate-bounce"><svg viewBox="0 0 24 24" class="mx-auto size-12 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" /><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12" /></svg></span>
                                    <h3 class="font-bold text-slate-900 text-base">Keranjang Anda Masih Kosong</h3>
                                    <p class="text-xs text-slate-500 max-w-xs mx-auto leading-relaxed font-normal">
                                        Pilih sayuran segar hasil panen hari ini di bagian katalog, lalu klik tombol "+ Tambah".
                                    </p>
                                    <a href="{{ url('/#produk') }}" @click="$store.cart.open = false"
                                       class="btn-primary !bg-[#00652C] hover:!bg-[#004d22] mt-3 !text-xs !py-2.5 !px-5 shadow-xs inline-flex items-center justify-center gap-1.5">
                                        <span>Lihat Katalog Sayur</span>
                                        <span>→</span>
                                    </a>
                                </div>
                            </template>

                            {{-- Kondisi Ada Sayur --}}
                            <template x-if="$store.cart.items.length > 0">
                                <div class="space-y-4">
                                    {{-- Sub-header item & Tombol Kosongkan Semua --}}
                                    <div class="flex items-center justify-between pb-0.5">
                                        <span class="text-xs font-extrabold text-slate-800 uppercase tracking-wide">
                                            Daftar Sayur (<span x-text="$store.cart.items.length"></span>)
                                        </span>
                                        <button type="button" @click="if (confirm('Kosongkan semua sayuran dari keranjang belanja?')) $store.cart.clear()"
                                                class="text-xs font-semibold text-rose-600 hover:text-rose-800 flex items-center gap-1 hover:underline transition-colors">
                                            <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            </svg>
                                            <span>Kosongkan Semua</span>
                                        </button>
                                    </div>

                                    {{-- Daftar Produk Kartu Melayang --}}
                                    <div class="space-y-2.5">
                                        <template x-for="item in $store.cart.items" :key="item.id">
                                            <div class="flex items-center gap-3 rounded-2xl border border-indigo-100/90 bg-white p-3 shadow-2xs hover:border-[#00652C]/30 transition-all">
                                                {{-- Gambar Thumbnail --}}
                                                <img :src="item.image_url" :alt="item.name"
                                                     class="size-16 rounded-xl object-cover border border-slate-100 bg-slate-50 shrink-0">

                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-start justify-between gap-1">
                                                        <h4 class="font-extrabold text-xs text-slate-900 truncate" x-text="item.name"></h4>
                                                        <button type="button" @click="$store.cart.removeItem(item.id)"
                                                                class="text-slate-400 hover:text-rose-600 text-xs p-1 leading-none rounded-md hover:bg-rose-50 transition-colors"
                                                                title="Hapus item">
                                                            ✕
                                                        </button>
                                                    </div>
                                                    <p class="text-[11px] text-slate-500 font-medium">
                                                        <template x-if="item.unit === 'gram'">
                                                            <span>Rp<span x-text="Math.round(Number(item.price) * 100).toLocaleString('id-ID')"></span>/100g</span>
                                                        </template>
                                                        <template x-if="item.unit !== 'gram'">
                                                            <span>Rp<span x-text="Math.round(Number(item.price)).toLocaleString('id-ID')"></span>/<span x-text="item.unit"></span></span>
                                                        </template>
                                                    </p>

                                                    {{-- Stepper Qty Modern & Subtotal Baris --}}
                                                    <div class="flex items-center justify-between mt-2 pt-1 border-t border-slate-50">
                                                        <div class="flex items-center gap-1 rounded-xl bg-[#F2F3FF] p-0.5 border border-indigo-100/70">
                                                            <button type="button"
                                                                    @click="$store.cart.updateQty(item.id, Number(item.qty) - (item.unit === 'gram' ? 100 : 1))"
                                                                    class="grid size-6 place-items-center rounded-lg bg-white border border-indigo-200 text-xs font-extrabold text-slate-800 hover:bg-[#FAF8FF] active:scale-95 transition-all shadow-2xs">
                                                                −
                                                            </button>
                                                            <input type="number" :step="item.unit === 'gram' ? 50 : 1" :min="item.unit === 'gram' ? 50 : 1" :max="item.stock"
                                                                   x-model.number="item.qty"
                                                                   @change="$store.cart.updateQty(item.id, item.qty)"
                                                                   class="w-12 py-0.5 text-center text-xs font-extrabold bg-transparent text-slate-900 focus:outline-none">
                                                            <button type="button"
                                                                    @click="$store.cart.updateQty(item.id, Number(item.qty) + (item.unit === 'gram' ? 100 : 1))"
                                                                    :disabled="Number(item.qty) >= Number(item.stock)"
                                                                    class="grid size-6 place-items-center rounded-lg bg-[#00652C] text-xs font-extrabold text-white hover:bg-[#004d22] disabled:opacity-40 active:scale-95 transition-all shadow-2xs">
                                                                +
                                                            </button>
                                                            <span class="text-[10px] text-slate-500 font-semibold pr-1.5" x-text="item.unit"></span>
                                                        </div>

                                                        <span class="font-extrabold text-xs text-[#00652C]"
                                                              x-text="'Rp' + Math.round(Number(item.price) * Number(item.qty)).toLocaleString('id-ID')"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Subtotal Summary Pill --}}
                                    <div class="flex items-center justify-between rounded-2xl bg-[#F2F3FF] px-4 py-3 border border-indigo-100 shadow-2xs">
                                        <span class="font-extrabold text-xs text-slate-800 uppercase tracking-wide">Total Belanja:</span>
                                        <span class="font-extrabold text-[#00652C] text-base"
                                              x-text="'Rp' + Number($store.cart.total).toLocaleString('id-ID')"></span>
                                    </div>

                                    {{-- Form Data Pengiriman Modern --}}
                                    <div class="rounded-3xl border border-indigo-100/90 bg-white p-4 sm:p-5 space-y-3.5 shadow-2xs">
                                        <h4 class="font-bold text-xs text-slate-900 flex items-center gap-1.5 border-b border-slate-100 pb-2.5">
                                            <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z" /><circle cx="12" cy="10" r="3" /></svg>
                                            <span>Data Penerima &amp; Alamat Kirim</span>
                                        </h4>

                                        <div>
                                            <label class="block font-semibold text-slate-700 text-[11px] mb-1">Nama Lengkap:</label>
                                            <input type="text" x-model="$store.cart.customer_name" placeholder="mis. Budi Santoso"
                                                   class="w-full rounded-xl border border-indigo-100 bg-[#FAF8FF] px-3.5 py-2 text-xs focus:border-[#00652C] focus:bg-white focus:outline-none transition-colors">
                                        </div>

                                        <div>
                                            <label class="block font-semibold text-slate-700 text-[11px] mb-1">No. WhatsApp / Telepon:</label>
                                            <input type="tel" x-model="$store.cart.phone" placeholder="mis. 081234567890"
                                                   class="w-full rounded-xl border border-indigo-100 bg-[#FAF8FF] px-3.5 py-2 text-xs focus:border-[#00652C] focus:bg-white focus:outline-none transition-colors">
                                        </div>

                                        {{-- Pilihan Metode Pengiriman: Kurir vs Ambil Sendiri --}}
                                        <div>
                                            <label class="block font-semibold text-slate-700 text-[11px] mb-1">Pilihan Pengiriman:</label>
                                            <div class="grid grid-cols-2 gap-2">
                                                <label class="relative flex cursor-pointer flex-col rounded-xl border p-2.5 text-left transition-all"
                                                       :class="$store.cart.shipping_type === 'kurir' ? 'border-[#00652C] bg-[#F2F3FF] ring-1 ring-[#00652C]' : 'border-indigo-100 bg-white hover:bg-[#F2F3FF]'">
                                                    <input type="radio" value="kurir" x-model="$store.cart.shipping_type" class="sr-only">
                                                    <span class="font-bold text-xs text-slate-900 flex items-center justify-between">
                                                        <span class="inline-flex items-center gap-1"><svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 18H3c-.6 0-1-.4-1-1V7c0-.6.4-1 1-1h10c.6 0 1 .4 1 1v11" /><path d="M14 9h4l4 4v4c0 .6-.4 1-1 1h-2" /><circle cx="7" cy="18" r="2" /><path d="M9 18h6" /><circle cx="17" cy="18" r="2" /></svg> Diantar Kurir</span>
                                                        <span class="text-[10px] text-[#00652C] font-bold" x-text="$store.cart.courier_cost > 0 ? 'Rp' + Number($store.cart.courier_cost).toLocaleString('id-ID') : 'Gratis'"></span>
                                                    </span>
                                                    <span class="text-[9px] text-slate-500 mt-0.5" x-text="`Kirim: ${$store.cart.delivery_hours}`"></span>
                                                </label>

                                                <label class="relative flex cursor-pointer flex-col rounded-xl border p-2.5 text-left transition-all"
                                                       :class="$store.cart.shipping_type === 'pickup' ? 'border-[#00652C] bg-[#F2F3FF] ring-1 ring-[#00652C]' : 'border-indigo-100 bg-white hover:bg-[#F2F3FF]'">
                                                    <input type="radio" value="pickup" x-model="$store.cart.shipping_type" class="sr-only">
                                                    <span class="font-bold text-xs text-slate-900 flex items-center justify-between">
                                                        <span class="inline-flex items-center gap-1"><svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7" /><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8" /><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4" /><path d="M2 7h20" /></svg> Ambil Sendiri</span>
                                                        <span class="text-[10px] text-[#00652C] font-bold">Gratis</span>
                                                    </span>
                                                    <span class="text-[9px] text-slate-500 mt-0.5">Ambil di Kebun</span>
                                                </label>
                                            </div>
                                        </div>

                                        <template x-if="$store.cart.shipping_type === 'kurir'">
                                            <div class="space-y-1">
                                                <label class="block font-semibold text-slate-700 text-[11px]">Alamat Pengiriman (Area Surabaya):</label>
                                                <textarea x-model="$store.cart.shipping_address" rows="2"
                                                          placeholder="Jl. Ketintang Baru No. 10, Wonocolo, Surabaya"
                                                          class="w-full resize-none rounded-xl border border-indigo-100 bg-[#FAF8FF] px-3.5 py-2 text-xs focus:border-[#00652C] focus:bg-white focus:outline-none transition-colors"></textarea>
                                                <p class="text-[10px] text-[#00652C] font-medium">
                                                    ℹ️ Pengiriman pukul <strong x-text="$store.cart.delivery_hours"></strong>. Order lewat jam tersebut dikirim besok pagi.
                                                </p>
                                            </div>
                                        </template>

                                        <template x-if="$store.cart.shipping_type === 'pickup'">
                                            <div class="rounded-xl border border-indigo-100 bg-[#F2F3FF] p-2.5 text-[11px] text-slate-800 space-y-1">
                                                <p class="font-bold text-slate-900 flex items-center gap-1">
                                                    <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z" /><circle cx="12" cy="10" r="3" /></svg> Ambil di: Kebun Sayur Surabaya
                                                </p>
                                                <p class="text-slate-600">Jl. Injoko Gayung Kebonsari No. 10A, Wonocolo, Surabaya.</p>
                                                <p class="text-[10px] text-[#00652C] font-semibold" x-text="`Buka: ${$store.cart.operational_hours}`"></p>
                                            </div>
                                        </template>

                                        {{-- Metode Pembayaran: menyesuaikan metode pemenuhan --}}
                                        <div>
                                            <label class="block font-semibold text-slate-700 text-[11px] mb-1">Metode Pembayaran:</label>
                                            <div class="rounded-xl border border-indigo-100 bg-[#F2F3FF] p-2.5">
                                                <div class="flex items-start gap-2.5">
                                                    <span class="grid size-6 place-items-center rounded-lg bg-[#00652C] text-white text-xs font-bold shrink-0 mt-0.5">✓</span>
                                                    <div>
                                                        <p class="font-bold text-xs text-slate-900"
                                                           x-text="$store.cart.shipping_type === 'pickup' ? 'Bayar di Kasir Kebun (Saat Ambil)' : 'Bayar di Tempat (Saat Sayur Tiba)'"></p>
                                                        <p class="text-[10px] text-slate-600 leading-snug mt-0.5"
                                                           x-text="$store.cart.shipping_type === 'pickup'
                                                               ? 'Sayuran dipanen & ditimbang riil sebelum diambil. Pembayaran dilakukan di kasir kebun saat Anda mengambil pesanan (Tunai / QRIS / Transfer).'
                                                               : 'Sayuran dipanen, ditimbang riil, dan dikirim duluan. Anda dapat membayar tunai atau transfer ke kurir setelah sayur diterima di lokasi.'"></p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block font-semibold text-slate-700 text-[11px] mb-1">Catatan Tambahan (Opsional):</label>
                                            <input type="text" x-model="$store.cart.note" placeholder="mis. pagar hitam samping pos satpam"
                                                   class="w-full rounded-xl border border-indigo-100 bg-[#FAF8FF] px-3.5 py-1.5 text-xs focus:border-[#00652C] focus:bg-white focus:outline-none transition-colors">
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Footer Sheet Modern Melayang --}}
                        <template x-if="$store.cart.items.length > 0">
                            <div class="border-t border-indigo-100/80 bg-white p-4 sm:p-5 space-y-3 shadow-lg shrink-0">
                                <template x-if="$store.cart.error">
                                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-2.5 text-xs text-rose-800 font-semibold"
                                         x-text="$store.cart.error"></div>
                                </template>

                                <template x-if="Number($store.cart.ongkir) > 0">
                                    <div class="flex items-center justify-between text-xs font-semibold text-slate-600">
                                        <span>Ongkir Kurir Kebun:</span>
                                        <span class="font-bold text-slate-900" x-text="'Rp' + Number($store.cart.ongkir).toLocaleString('id-ID')"></span>
                                    </div>
                                </template>

                                <div class="flex items-center justify-between text-xs font-semibold text-slate-700">
                                    <span>Total Pembayaran:</span>
                                    <span class="text-lg font-extrabold text-[#00652C]"
                                          x-text="'Rp' + Number($store.cart.total).toLocaleString('id-ID')"></span>
                                </div>

                                <button type="button" @click="$store.cart.checkout()"
                                        :disabled="$store.cart.submitting"
                                        class="btn-utama btn-primary !bg-[#00652C] hover:!bg-[#004d22] w-full !py-3.5 text-xs font-extrabold shadow-lg shadow-[#00652C]/25 flex items-center justify-center gap-2 rounded-2xl active:scale-98 transition-all">
                                    <span x-show="!$store.cart.submitting">Checkout &amp; Kirim Pesanan →</span>
                                    <span x-show="$store.cart.submitting">Memproses Pesanan...</span>
                                </button>
                                <p class="text-[10px] text-center text-slate-400">
                                    Pesanan Anda otomatis tercatat di kasir &amp; struk tampil di chatbot kami.
                                </p>
                            </div>
                        </template>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
