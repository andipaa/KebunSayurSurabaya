{{-- Widget Chatbot Pelanggan — Alpine + Tailwind, aksesibel (role=log) dan kini memanggil REST API Laravel --}}
<div x-data="chatbot"
     class="fixed bottom-5 right-5 z-40 flex flex-col items-end gap-3 transition-opacity duration-150"
     :class="$store.cart && $store.cart.open ? 'pointer-events-none opacity-0 invisible' : ''">

    {{-- Panel percakapan --}}
    <div id="chatbot-panel" x-show="open" x-cloak
         x-transition:enter="transition ease-[var(--ease-expressive)] duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-[var(--ease-productive)] duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="flex h-[min(84vh,640px)] w-[min(94vw,430px)] origin-bottom-right flex-col overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-2xl">

        {{-- Header Hijau Gelap --}}
        <div class="flex items-center gap-3 bg-brand-800 px-4 py-3.5 text-white">
            <span class="relative grid size-10 shrink-0 place-items-center rounded-2xl bg-white/15 text-white shadow-2xs" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3.5" y="7" width="17" height="12" rx="3.5" /><path d="M12 7V3.5M9 13h.01M15 13h.01" />
                </svg>
                <span class="absolute -bottom-0.5 -right-0.5 size-3 rounded-full border-2 border-brand-800 bg-accent-400"
                      title="Asisten AI aktif"></span>
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-white">Asisten AI Kebun Sayur</p>
                <p class="flex items-center gap-1.5 text-xs text-brand-200 font-medium">
                    <span class="size-1.5 rounded-full bg-accent-400 motion-safe:animate-pulse"></span>
                    <span x-text="waitingForAdmin ? 'Menunggu Admin' : (adminJoined ? 'Admin bergabung' : 'Online 24/7')"></span>
                </p>
            </div>
            <button type="button" @click="close()" class="rounded-xl p-1.5 text-brand-200 hover:bg-white/10 hover:text-white transition-colors"
                    aria-label="Tutup percakapan">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18" />
                </svg>
            </button>
        </div>

        {{-- Banner galat --}}
        <p x-show="error" x-cloak role="alert"
           class="border-b border-danger/20 bg-rose-50 px-4 py-2 text-xs font-medium text-danger"
           x-text="error"></p>

        {{-- Log pesan (live region) --}}
        <div x-ref="log" role="log" aria-live="polite" aria-relevant="additions text"
             class="flex-1 space-y-3 overflow-y-auto bg-[#F2F3FF] px-4 py-4">

            {{-- Skeleton saat memuat riwayat dari server --}}
            <div x-show="loading" x-cloak role="status" class="space-y-3">
                <span class="sr-only">Memuat riwayat percakapan</span>
                <div class="skeleton h-8 w-3/5"></div>
                <div class="skeleton ml-auto h-8 w-2/5"></div>
                <div class="skeleton h-8 w-2/3"></div>
            </div>

            <template x-for="(m, i) in messages" :key="m.id ?? ('lokal-' + i)">
                <div>
                    {{-- Pesan Asisten AI --}}
                    <template x-if="m.kind === 'bot'">
                        <div class="flex items-end gap-2 motion-safe:animate-[var(--animate-message-in)]">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <rect x="4" y="7" width="16" height="11" rx="3" /><path d="M12 7V3.5" />
                                </svg>
                            </span>
                            <div :class="(m.order_form || m.order_summary || m.location_card) ? 'w-full max-w-[94%]' : 'max-w-[82%]'">
                                <div class="space-y-2 rounded-2xl rounded-bl-sm bg-white px-3.5 py-2.5 text-sm text-brand-950 shadow-sm">
                                    <p class="whitespace-pre-line leading-relaxed" x-html="formatMessage(m.text)"></p>

                                    {{-- FORM PEMESANAN INTERAKTIF (MULTI-ITEM) --}}
                                    <template x-if="m.order_form && !m.order_submitted">
                                        <div x-data="{
                                                products: m.order_form.products || [],
                                                items: [
                                                    {
                                                        product_id: m.order_form.selected_product_id || (m.order_form.products?.[0]?.id ?? null),
                                                        qty: m.order_form.selected_qty || 1
                                                    }
                                                ],
                                                customerName: m.order_form.customer_name || '',
                                                phone: m.order_form.phone || '',
                                                shippingType: 'kurir',
                                                courierCost: Number(m.order_form.courier_cost || 0),
                                                deliveryHours: m.order_form.delivery_hours || '05.00 – 10.00 WIB',
                                                operationalHours: m.order_form.operational_hours || 'Senin – Sabtu : 07.00 – 17.00 WIB',
                                                address: '',
                                                paymentMethod: 'cod',
                                                note: '',
                                                getProduct(id) {
                                                    return this.products.find(p => p.id == id) || this.products[0] || null;
                                                },
                                                addItem() {
                                                    // Pilih produk yang belum ada di list jika memungkinkan
                                                    const usedIds = this.items.map(it => Number(it.product_id));
                                                    const available = this.products.find(p => !usedIds.includes(p.id)) || this.products[0];
                                                    if (available) {
                                                        const defaultQty = available.unit === 'gram' ? 100 : 1;
                                                        this.items.push({ product_id: available.id, qty: defaultQty });
                                                    }
                                                },
                                                removeItem(index) {
                                                    if (this.items.length > 1) {
                                                        this.items.splice(index, 1);
                                                    }
                                                },
                                                changeItemQty(index, dir) {
                                                    const it = this.items[index];
                                                    if (!it) return;
                                                    const p = this.getProduct(it.product_id);
                                                    const step = p && p.unit === 'gram' ? 50 : 1;
                                                    const delta = dir * step;
                                                    const min = p && p.unit === 'gram' ? 50 : 1;
                                                    const max = p ? Number(p.stock) : 99999;
                                                    const next = Math.max(min, Number(it.qty) + delta);
                                                    it.qty = Math.min(next, max);
                                                },
                                                get subtotalAll() {
                                                    return this.items.reduce((sum, it) => {
                                                        const p = this.getProduct(it.product_id);
                                                        return sum + (p ? Math.round(Number(p.price) * Number(it.qty)) : 0);
                                                    }, 0);
                                                },
                                                get ongkir() {
                                                    return this.shippingType === 'kurir' ? this.courierCost : 0;
                                                },
                                                get totalAll() {
                                                    return this.subtotalAll + this.ongkir;
                                                },
                                                formatRupiah(num) {
                                                    return 'Rp' + (num || 0).toLocaleString('id-ID');
                                                },
                                                doSubmit() {
                                                    if (this.items.length === 0) {
                                                         alert('Pilih minimal satu sayuran.');
                                                         return;
                                                    }
                                                    for (const it of this.items) {
                                                         if (!it.product_id || !it.qty || it.qty <= 0) {
                                                             alert('Mohon periksa kembali pilihan sayuran dan jumlah pesanan Anda.');
                                                             return;
                                                         }
                                                    }
                                                    if (!this.customerName.trim()) {
                                                         alert('Mohon isi nama lengkap penerima.');
                                                         return;
                                                     }
                                                    if (!this.phone.trim()) {
                                                         alert('Mohon isi nomor telepon / WhatsApp penerima.');
                                                         return;
                                                     }
                                                    if (this.shippingType === 'kurir' && !this.address.trim()) {
                                                         alert('Mohon isi alamat pengiriman di Surabaya.');
                                                         return;
                                                    }
                                                    submitOrder({
                                                         items: this.items.map(it => ({
                                                             product_id: it.product_id,
                                                             quantity: it.qty
                                                         })),
                                                         customer_name: this.customerName,
                                                         phone: this.phone,
                                                         shipping_type: this.shippingType,
                                                         shipping_address: this.shippingType === 'pickup' ? 'Ambil Sendiri di Kebun Wonocolo' : this.address,
                                                         payment_method: this.paymentMethod,
                                                         note: this.note
                                                    }, m);
                                                }
                                             }"
                                             class="mt-3 overflow-hidden rounded-2xl border border-brand-200 bg-brand-50/50 p-3 text-xs text-brand-950 space-y-3">

                                            {{-- Header Form --}}
                                            <div class="flex items-center justify-between border-b border-brand-200/80 pb-2">
                                                <div class="flex items-center gap-1.5 font-bold text-brand-900">
                                                    <span class="text-base">🥬</span>
                                                    <span>Formulir Pesanan Sayur</span>
                                                </div>
                                                <span class="rounded-full bg-brand-200/70 px-2 py-0.5 text-[10px] font-semibold text-brand-800">
                                                    Panen Hari Ini
                                                </span>
                                            </div>

                                            {{-- Daftar Item Sayuran --}}
                                            <div class="space-y-2">
                                                <label class="block font-semibold text-brand-900 text-[11px]">Pilihan Sayuran:</label>

                                                <template x-for="(item, idx) in items" :key="idx">
                                                    <div class="rounded-xl border border-brand-200/90 bg-white p-2.5 space-y-2">
                                                        <div class="flex items-center justify-between gap-1">
                                                            <span class="font-bold text-[11px] text-brand-900" x-text="`Sayur #${idx + 1}`"></span>
                                                            <template x-if="items.length > 1">
                                                                <button type="button" @click="removeItem(idx)"
                                                                        class="text-[11px] font-semibold text-rose-600 hover:text-rose-800 flex items-center gap-0.5">
                                                                    ✕ Hapus
                                                                </button>
                                                            </template>
                                                        </div>

                                                        {{-- Select Sayuran --}}
                                                        <select x-model="item.product_id"
                                                                @change="const p = getProduct(item.product_id); if (p && p.unit === 'gram' && Number(item.qty) < 50) item.qty = 100;"
                                                                class="w-full rounded-lg border border-brand-200 bg-brand-50/50 px-2.5 py-1.5 text-xs font-medium focus:border-brand-500 focus:bg-white focus:outline-none">
                                                            <template x-for="p in products" :key="p.id">
                                                                <option :value="p.id" x-text="`${p.name} — ${p.formatted_price} (Sisa ${p.formatted_stock} ${p.unit})`"></option>
                                                            </template>
                                                        </select>

                                                        {{-- Stepper Qty & Subtotal Baris --}}
                                                        <div class="flex items-center justify-between pt-1">
                                                            <div class="flex items-center gap-1">
                                                                <button type="button" @click="changeItemQty(idx, -1)"
                                                                        class="grid size-6 place-items-center rounded border border-brand-200 bg-brand-50 text-xs font-bold hover:bg-brand-100">−</button>
                                                                <input type="number"
                                                                       :step="getProduct(item.product_id)?.unit === 'gram' ? 50 : 1"
                                                                       :min="getProduct(item.product_id)?.unit === 'gram' ? 50 : 1"
                                                                       :max="getProduct(item.product_id) ? getProduct(item.product_id).stock : 99999"
                                                                       x-model.number="item.qty"
                                                                       class="w-14 py-0.5 text-center font-bold text-xs rounded border border-brand-200">
                                                                <button type="button" @click="changeItemQty(idx, 1)"
                                                                        class="grid size-6 place-items-center rounded border border-brand-200 bg-brand-50 text-xs font-bold hover:bg-brand-100">+</button>
                                                                <span class="text-[11px] text-brand-900/70 font-medium ml-1"
                                                                      x-text="getProduct(item.product_id) ? getProduct(item.product_id).unit : 'pack'"></span>
                                                            </div>

                                                            <div class="text-right">
                                                                <span class="font-extrabold text-brand-800 text-xs"
                                                                      x-text="formatRupiah((getProduct(item.product_id)?.price || 0) * (item.qty || 0))"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </template>

                                                {{-- Tombol Tambah Sayur Lain --}}
                                                <button type="button" @click="addItem()"
                                                        class="w-full rounded-xl border border-dashed border-brand-300 bg-white py-2 text-center text-xs font-bold text-brand-700 hover:bg-brand-50 hover:border-brand-500 transition-colors flex items-center justify-center gap-1.5 shadow-2xs">
                                                    <span class="text-sm font-extrabold">+</span>
                                                    <span>Tambah Sayur Lain</span>
                                                </button>
                                            </div>

                                            {{-- Total Belanja Gabungan --}}
                                            <div class="flex items-center justify-between rounded-xl bg-brand-100/70 px-3 py-2 border border-brand-200">
                                                <span class="font-bold text-brand-950 uppercase text-[11px]">Total Belanja (<span x-text="items.length"></span> jenis):</span>
                                                <span class="font-extrabold text-brand-800 text-sm" x-text="formatRupiah(totalAll)"></span>
                                            </div>

                                            {{-- Data Pelanggan & Pengiriman --}}
                                            <div class="space-y-2">
                                                <div>
                                                    <label class="block font-semibold text-brand-900 text-[11px] mb-0.5">Nama Pemesan:</label>
                                                    <input type="text" x-model="customerName" placeholder="mis. Budi Santoso"
                                                           class="w-full rounded-xl border border-brand-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block font-semibold text-brand-900 text-[11px] mb-0.5">No. Telepon / WhatsApp:</label>
                                                    <input type="tel" x-model="phone" placeholder="mis. 08123456789"
                                                           class="w-full rounded-xl border border-brand-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                                                </div>

                                                {{-- Opsi Pengiriman: Kurir vs Ambil Sendiri --}}
                                                <div>
                                                    <label class="block font-semibold text-brand-900 text-[11px] mb-1">Metode Pengiriman:</label>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <label class="relative flex cursor-pointer flex-col rounded-xl border p-2 text-left transition-all"
                                                               :class="shippingType === 'kurir' ? 'border-brand-600 bg-brand-100/60 ring-1 ring-brand-600' : 'border-brand-200 bg-white hover:bg-brand-50/50'">
                                                            <input type="radio" value="kurir" x-model="shippingType" class="sr-only">
                                                            <span class="font-bold text-xs text-brand-950 flex items-center justify-between">
                                                                <span>🛵 Diantar Kurir</span>
                                                                <span class="text-[10px] text-brand-700" x-text="courierCost > 0 ? formatRupiah(courierCost) : 'Gratis'"></span>
                                                            </span>
                                                            <span class="text-[9px] text-brand-900/60 mt-0.5" x-text="`Kirim: ${deliveryHours}`"></span>
                                                        </label>

                                                        <label class="relative flex cursor-pointer flex-col rounded-xl border p-2 text-left transition-all"
                                                               :class="shippingType === 'pickup' ? 'border-brand-600 bg-brand-100/60 ring-1 ring-brand-600' : 'border-brand-200 bg-white hover:bg-brand-50/50'">
                                                            <input type="radio" value="pickup" x-model="shippingType" class="sr-only">
                                                            <span class="font-bold text-xs text-brand-950 flex items-center justify-between">
                                                                <span>🏪 Ambil Sendiri</span>
                                                                <span class="text-[10px] text-emerald-700 font-bold">Gratis</span>
                                                            </span>
                                                            <span class="text-[9px] text-brand-900/60 mt-0.5">Ambil di Kebun</span>
                                                        </label>
                                                    </div>
                                                </div>

                                                <template x-if="shippingType === 'kurir'">
                                                    <div class="space-y-1">
                                                        <label class="block font-semibold text-brand-900 text-[11px]">Alamat Lengkap Pengiriman (Surabaya):</label>
                                                        <textarea x-model="address" rows="2" placeholder="Jl. Ketintang Baru No. 10, Wonocolo, Surabaya"
                                                                  class="w-full resize-none rounded-xl border border-brand-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none"></textarea>
                                                        <p class="text-[10px] text-brand-700 font-medium">
                                                            ℹ️ Pengiriman pukul <strong x-text="deliveryHours"></strong>. Pesanan lewat jam tersebut dikirim besok pagi.
                                                        </p>
                                                    </div>
                                                </template>

                                                <template x-if="shippingType === 'pickup'">
                                                    <div class="rounded-xl border border-brand-200 bg-white p-2.5 text-[11px] text-brand-900 space-y-1">
                                                        <p class="font-bold text-brand-950 flex items-center gap-1">
                                                            <span>📍</span> Ambil di: Kebun Sayur Surabaya
                                                        </p>
                                                        <p class="text-brand-900/70">Jl. Injoko Gayung Kebonsari No. 10A, Wonocolo, Surabaya.</p>
                                                        <p class="text-[10px] text-emerald-800 font-semibold" x-text="`Buka: ${operationalHours}`"></p>
                                                    </div>
                                                </template>

                                                <div>
                                                    <label class="block font-semibold text-brand-900 text-[11px] mb-0.5">Catatan Tambahan (Opsional):</label>
                                                    <input type="text" x-model="note" placeholder="mis. Titip di satpam / Pilih sayur daun muda"
                                                           class="w-full rounded-xl border border-brand-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                                                </div>
                                            </div>

                                            {{-- Metode Pembayaran: menyesuaikan metode pemenuhan --}}
                                            <div>
                                                <label class="block font-semibold text-brand-900 text-[11px] mb-1">Metode Pembayaran:</label>
                                                <div class="rounded-xl border border-brand-300 bg-white p-2.5 shadow-2xs">
                                                    <div class="flex items-start gap-2.5">
                                                        <span class="grid size-6 place-items-center rounded-lg bg-brand-700 text-white text-xs font-bold shrink-0 mt-0.5">✓</span>
                                                        <div>
                                                            <p class="font-bold text-xs text-brand-950"
                                                               x-text="shippingType === 'pickup' ? 'Bayar di Kasir Kebun (Saat Ambil)' : 'Bayar di Tempat (Saat Sayur Tiba)'"></p>
                                                            <p class="text-[10px] text-brand-900/70 leading-snug mt-0.5"
                                                               x-text="shippingType === 'pickup'
                                                                   ? 'Sayuran dipanen & ditimbang riil sebelum diambil. Pembayaran dilakukan di kasir kebun saat Anda mengambil pesanan (Tunai / QRIS / Transfer).'
                                                                   : 'Sayuran dipanen, ditimbang riil, dan dikirim duluan. Anda dapat membayar tunai atau transfer ke kurir setelah sayur diterima di lokasi.'"></p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Tombol Kirim Pesanan --}}
                                            <button type="button" @click="doSubmit()" :disabled="sending"
                                                    class="btn-primary w-full !py-2.5 text-xs font-bold shadow-md">
                                                <span x-show="!sending">Kirim Pesanan Sekarang →</span>
                                                <span x-show="sending">Memproses pesanan...</span>
                                            </button>
                                        </div>
                                    </template>

                                    {{-- FORM SUDAH DI-SUBMIT --}}
                                    <template x-if="m.order_form && m.order_submitted">
                                        <div class="mt-2 rounded-xl border border-emerald-200 bg-emerald-50 p-2.5 text-center text-xs text-emerald-800">
                                            ✓ Formulir pesanan ini telah berhasil dikirim.
                                        </div>
                                    </template>

                                    {{-- RINGKASAN PESANAN (STRUK ORDER) --}}
                                    <template x-if="m.order_summary">
                                        <div class="mt-3 overflow-hidden rounded-2xl border border-brand-200 bg-white text-xs shadow-xs">
                                            <div class="bg-brand-800 px-3.5 py-2.5 text-white flex items-center justify-between">
                                                <span class="font-bold tracking-wide">Struk Pesanan Online</span>
                                                <span class="font-mono text-[11px] font-semibold bg-white/20 px-2 py-0.5 rounded" x-text="m.order_summary.invoice_no"></span>
                                            </div>
                                            <div class="p-3.5 space-y-2 text-brand-950">
                                                {{-- Multi-item list --}}
                                                <template x-if="m.order_summary.items && m.order_summary.items.length">
                                                    <div class="border-b border-dashed border-brand-100 pb-2 space-y-1">
                                                        <template x-for="(it, iIdx) in m.order_summary.items" :key="iIdx">
                                                            <div class="flex justify-between items-center text-xs">
                                                                <span class="font-medium text-brand-950" x-text="it.name"></span>
                                                                <span class="font-bold text-brand-800" x-text="`${it.qty} ${it.unit} (Rp${Number(it.subtotal).toLocaleString('id-ID')})`"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>

                                                {{-- Single item fallback --}}
                                                <template x-if="!m.order_summary.items || !m.order_summary.items.length">
                                                    <div class="flex justify-between border-b border-dashed border-brand-100 pb-2">
                                                        <span class="font-semibold" x-text="m.order_summary.product_name"></span>
                                                        <span class="font-bold text-brand-800" x-text="`${m.order_summary.qty || ''} ${m.order_summary.unit || ''}`"></span>
                                                    </div>
                                                </template>
                                                <div class="flex justify-between text-brand-900/70 text-[11px]">
                                                    <span>Penerima:</span>
                                                    <span class="font-medium text-brand-950" x-text="m.order_summary.customer_name"></span>
                                                </div>
                                                <div class="flex justify-between text-brand-900/70 text-[11px]">
                                                    <span>No. HP:</span>
                                                    <span class="font-medium text-brand-950" x-text="m.order_summary.phone"></span>
                                                </div>
                                                <div class="flex justify-between text-brand-900/70 text-[11px]">
                                                    <span>Metode Kirim:</span>
                                                    <span class="font-bold text-brand-950" x-text="m.order_summary.shipping_type === 'pickup' ? 'Ambil di Kebun (Pickup)' : 'Diantar Kurir Kebun'"></span>
                                                </div>
                                                <div class="text-brand-900/70 text-[11px]">
                                                    <span x-text="m.order_summary.shipping_type === 'pickup' ? 'Lokasi Pengambilan:' : 'Alamat Pengiriman:'"></span>
                                                    <p class="font-medium text-brand-950 mt-0.5" x-text="m.order_summary.shipping_address"></p>
                                                </div>
                                                <template x-if="Number(m.order_summary.shipping_cost) > 0">
                                                    <div class="flex justify-between text-brand-900/70 text-[11px]">
                                                        <span>Ongkir Kurir:</span>
                                                        <span class="font-medium text-brand-950" x-text="'Rp' + Number(m.order_summary.shipping_cost).toLocaleString('id-ID')"></span>
                                                    </div>
                                                </template>
                                                <div class="flex justify-between items-center border-t border-brand-100 pt-2">
                                                    <span class="font-bold text-xs uppercase">Total Pembayaran:</span>
                                                    <span class="text-sm font-extrabold text-brand-700" x-text="'Rp' + Number(m.order_summary.total).toLocaleString('id-ID')"></span>
                                                </div>
                                                <div class="flex justify-between items-center border-t border-dashed border-brand-100 pt-1.5 text-[11px]">
                                                    <span class="text-brand-900/70">Metode:</span>
                                                    <span class="font-bold text-brand-900">Bayar saat Sayur Tiba (COD)</span>
                                                </div>
                                            </div>

                                            {{-- Info Alur Pengiriman & Pembayaran di Tempat --}}
                                            <div class="border-t border-brand-100 bg-brand-50/70 p-3 text-center space-y-1">
                                                <p class="text-xs font-bold text-brand-950 flex items-center justify-center gap-1.5">
                                                    <span>🚚</span> <span>Pesanan Berhasil Dicatat</span>
                                                </p>
                                                <p class="text-[11px] text-brand-900/80 leading-relaxed"
                                                   x-text="m.order_summary.shipping_type === 'pickup'
                                                        ? 'Sayuran segar Anda akan disiapkan dan ditimbang riil oleh tim kebun. Pembayaran dilakukan di kasir kebun saat pengambilan.'
                                                        : 'Sayuran segar Anda akan dipanen, ditimbang riil, dan segera diantar kurir kebun (05.00–10.00 WIB). Pembayaran dapat dititipkan ke kurir saat sayur tiba.'"></p>
                                            </div>

                                            {{-- Tombol Konfirmasi ke WhatsApp Toko --}}
                                            <template x-if="m.order_summary.wa_link">
                                                <div class="border-t border-brand-100 bg-white p-3 space-y-1.5">
                                                    <a :href="m.order_summary.wa_link" target="_blank" rel="noopener noreferrer"
                                                       class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#00652C] px-3 py-2.5 text-xs font-extrabold text-white shadow-xs hover:bg-[#004d22] transition-colors">
                                                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z" />
                                                        </svg>
                                                        <span>Kirim Konfirmasi ke WhatsApp</span>
                                                    </a>
                                                    <p class="text-[10px] text-brand-900/60 leading-snug">
                                                        Rincian pesanan sudah terisi otomatis. Cukup tekan <strong>Kirim</strong> di WhatsApp.
                                                    </p>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    {{-- KARTU LOKASI GOOGLE MAPS --}}
                                    <template x-if="m.location_card">
                                        <div class="mt-3 overflow-hidden rounded-2xl border border-brand-200 bg-white shadow-xs">
                                            <div class="bg-brand-800 px-3.5 py-2.5 text-white flex items-center justify-between">
                                                <div class="flex items-center gap-1.5 font-bold text-xs">
                                                    <span>📍</span>
                                                    <span x-text="m.location_card.title || 'Lokasi Kebun Sayur Surabaya'"></span>
                                                </div>
                                                <span class="rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-semibold text-brand-100">
                                                    Buka Tiap Hari
                                                </span>
                                            </div>

                                            {{-- Display Map --}}
                                            <div class="relative w-full h-44 bg-brand-50 overflow-hidden border-b border-brand-100">
                                                <iframe
                                                    :src="m.location_card.embed_url"
                                                    class="w-full h-full border-0"
                                                    loading="lazy"
                                                    allowfullscreen
                                                    referrerpolicy="no-referrer-when-downgrade">
                                                </iframe>
                                            </div>

                                            <div class="p-3 space-y-2.5">
                                                <div class="flex items-start gap-2 text-xs text-brand-950">
                                                    <span class="text-brand-700 shrink-0 mt-0.5">🏡</span>
                                                    <p class="leading-relaxed font-medium" x-text="m.location_card.address"></p>
                                                </div>

                                                <a :href="m.location_card.maps_url"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="flex items-center justify-center gap-2 w-full rounded-xl bg-brand-700 hover:bg-brand-800 text-white font-bold text-xs py-2.5 px-3 shadow-xs transition-colors">
                                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z"></path>
                                                        <circle cx="12" cy="10" r="3"></circle>
                                                    </svg>
                                                    <span>Buka di Google Maps ↗</span>
                                                </a>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="m.image">
                                        <div class="mt-2 overflow-hidden rounded-xl border border-brand-200 bg-brand-50 p-2 text-center">
                                            <a :href="m.image" target="_blank" rel="noopener noreferrer" class="group block">
                                                <img :src="m.image" alt="Lampiran Gambar" class="mx-auto max-h-48 rounded-lg bg-white shadow-xs transition-transform group-hover:scale-105">
                                            </a>
                                            <div class="mt-1.5 flex items-center justify-center gap-2 border-t border-brand-100 pt-1 text-[11px]">
                                                <a :href="m.image" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 hover:underline">Lihat Penuh ↗</a>
                                                <span class="text-brand-300">·</span>
                                                <a :href="'/unduh-berkas?path=' + encodeURIComponent(m.image)" class="font-semibold text-emerald-700 hover:underline">Unduh ⬇</a>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                <p class="mt-0.5 text-[10px] text-brand-900/50" x-text="m.time"></p>
                            </div>
                        </div>
                    </template>

                    {{-- Pesan pelanggan --}}
                    <template x-if="m.kind === 'user'">
                        <div class="flex justify-end motion-safe:animate-[var(--animate-message-in)]">
                            <div class="max-w-[78%]">
                                <div class="space-y-2 rounded-2xl rounded-br-sm bg-brand-700 px-3.5 py-2.5 text-sm text-white shadow-sm">
                                    <template x-if="m.image">
                                        <div class="overflow-hidden rounded-xl border border-brand-500 bg-white/10 p-1 text-center">
                                            <a :href="m.image" target="_blank" rel="noopener noreferrer" class="block">
                                                <img :src="m.image" alt="Bukti Pembayaran" class="max-h-48 w-full rounded-lg object-cover">
                                            </a>
                                        </div>
                                    </template>
                                    <p class="whitespace-pre-line" x-text="m.text"></p>
                                </div>
                                <p class="mt-0.5 text-right text-[10px] text-brand-900/50" x-text="m.time"></p>
                            </div>
                        </div>
                    </template>

                    {{-- Balasan Admin manusia --}}
                    <template x-if="m.kind === 'agent'">
                        <div class="flex items-end gap-2 motion-safe:animate-[var(--animate-message-in)]">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-950 text-[10px] font-bold text-white" aria-hidden="true">A</span>
                            <div class="max-w-[78%]">
                                <div class="space-y-2 rounded-2xl rounded-bl-sm border border-brand-200 bg-brand-100 px-3.5 py-2.5 text-sm text-brand-950 shadow-sm">
                                    <p class="whitespace-pre-line leading-relaxed" x-html="formatMessage(m.text)"></p>
                                    <template x-if="m.image">
                                        <div class="mt-2 overflow-hidden rounded-xl border border-brand-200 bg-white p-2 text-center">
                                            <a :href="m.image" target="_blank" rel="noopener noreferrer" class="group block">
                                                <img :src="m.image" alt="Lampiran Admin" class="mx-auto max-h-48 rounded-lg bg-white shadow-xs transition-transform group-hover:scale-105">
                                            </a>
                                            <div class="mt-1.5 flex items-center justify-center gap-2 border-t border-brand-100 pt-1 text-[11px]">
                                                <a :href="m.image" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 hover:underline">Lihat Penuh ↗</a>
                                                <span class="text-brand-300">·</span>
                                                <a :href="'/unduh-berkas?path=' + encodeURIComponent(m.image)" class="font-semibold text-emerald-700 hover:underline">Unduh ⬇</a>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                <p class="mt-0.5 text-[10px] font-medium text-brand-900/60">
                                    Admin Kebun Sayur · <span x-text="m.time"></span>
                                </p>
                            </div>
                        </div>
                    </template>

                    {{-- Catatan sistem (eskalasi & penutupan sesi) --}}
                    <template x-if="m.kind === 'system'">
                        <div class="my-2 flex justify-center motion-safe:animate-[var(--animate-message-in)]">
                            <div class="inline-flex max-w-[92%] items-center gap-2 rounded-full border px-3.5 py-1.5 shadow-2xs text-center"
                                 :class="m.text && m.text.toLowerCase().includes('selesai')
                                     ? 'border-slate-200 bg-white/95 text-slate-700'
                                     : 'border-amber-200/90 bg-amber-50/95 text-amber-950'">
                                <span class="grid size-4 shrink-0 place-items-center rounded-full text-[10px] font-bold"
                                      :class="m.text && m.text.toLowerCase().includes('selesai') ? 'bg-slate-100 text-slate-600' : 'bg-amber-200/80 text-amber-800'"
                                      x-text="m.text && m.text.toLowerCase().includes('selesai') ? '✓' : 'ℹ'"></span>
                                <p class="text-[11px] font-semibold leading-snug"
                                   x-text="m.text && (m.text.includes('keyakinan Asisten AI') || m.text.includes('berada di bawah ambang'))
                                       ? 'Percakapan diteruskan ke Admin karena di luar konteks.'
                                       : m.text"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Indikator Asisten menyusun jawaban --}}
            <div x-show="sending" class="flex items-center gap-2" role="status" aria-label="Asisten AI sedang menyusun jawaban">
                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="4" y="7" width="16" height="11" rx="3" /><path d="M12 7V3.5" />
                    </svg>
                </span>
                <span class="flex items-center gap-1 rounded-2xl rounded-bl-sm bg-white px-3.5 py-3 shadow-sm">
                    <span class="size-1.5 rounded-full bg-brand-500 motion-safe:animate-[var(--animate-typing)]"></span>
                    <span class="size-1.5 rounded-full bg-brand-500 motion-safe:animate-[var(--animate-typing)] [animation-delay:150ms]"></span>
                    <span class="size-1.5 rounded-full bg-brand-500 motion-safe:animate-[var(--animate-typing)] [animation-delay:300ms]"></span>
                </span>
            </div>
        </div>

        {{-- Tombol cepat --}}
        <div class="flex flex-wrap gap-2 border-t border-slate-100 bg-white px-3 py-2.5">
            <template x-for="q in quickReplies" :key="q.label">
                <button type="button" @click="send(q.text)"
                        class="rounded-full border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-900 transition-colors duration-150 hover:bg-brand-100 disabled:opacity-50"
                        x-bind:disabled="sending" x-text="q.label"></button>
            </template>
        </div>

        {{-- Banner status: percakapan ada di antrean Admin --}}
        <div x-show="waitingForAdmin" x-cloak class="border-t border-warning/30 bg-amber-50 px-4 py-2.5">
            <p class="text-xs font-semibold text-warning">
                Percakapan ini sedang menunggu Admin kami. Anda tetap bisa menulis pesan.
            </p>
        </div>

        {{-- Banner status: Admin manusia sudah mengambil alih --}}
        <div x-show="adminJoined" x-cloak class="border-t border-brand-200 bg-brand-50 px-4 py-2.5">
            <p class="text-xs font-semibold text-brand-900">
                Admin Kebun Sayur sudah bergabung dan akan membalas pesan Anda.
            </p>
        </div>

        {{-- Kolom tulis --}}
        <form @submit.prevent="send()" class="flex items-end gap-2 border-t border-slate-100 bg-white p-3">
            {{-- Tombol upload bukti bayar --}}
            <input type="file" x-ref="fileInput" @change="uploadImage($event)" accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden">
            <button type="button" @click="$refs.fileInput.click()"
                    :disabled="sending"
                    class="rounded-xl border border-brand-200 bg-brand-50 p-2.5 text-brand-900 transition-colors hover:bg-brand-100 disabled:opacity-50"
                    title="Kirim Bukti Pembayaran / Gambar"
                    aria-label="Unggah bukti bayar">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                    <polyline points="21 15 16 10 5 21"></polyline>
                </svg>
            </button>

            <label for="chatbot-input" class="sr-only">Tulis pesan</label>
            <textarea id="chatbot-input" x-model="input" rows="1" maxlength="1000"
                      @keydown.enter.prevent="send()"
                      placeholder="Tulis pesan atau kirim bukti…"
                      class="field-sizing-content max-h-28 flex-1 resize-none rounded-xl border border-brand-200 bg-brand-50 px-3 py-2.5 text-sm text-brand-950 placeholder:text-brand-900/50 focus:border-brand-500 focus:bg-white focus:outline-none"></textarea>
            <button type="submit" class="btn-primary !px-3 !py-2.5" x-bind:disabled="sending || input.trim() === ''" aria-label="Kirim pesan">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M4 12 20 4l-4 16-4-6-8-2Z" />
                </svg>
            </button>
        </form>
    </div>

    {{-- Tombol Float Keranjang Belanja (Mengambang Tepat di Atas CS AI) --}}
    <div x-show="$store.cart && $store.cart.count > 0 && !$store.cart.open" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-3 scale-90"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-3 scale-90"
         class="relative">
        <button type="button" @click="$store.cart.toggle()"
                class="group flex items-center gap-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white pl-4 pr-3.5 py-2.5 shadow-xl transition-all duration-150 hover:scale-105 active:scale-95"
                aria-label="Buka Keranjang Belanja">
            <div class="relative">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="8" cy="21" r="1"></circle>
                    <circle cx="19" cy="21" r="1"></circle>
                    <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                </svg>
                <span class="absolute -top-2 -right-2.5 grid size-4.5 place-items-center rounded-full bg-rose-600 text-[10px] font-extrabold text-white shadow-xs"
                      x-text="$store.cart.count"></span>
            </div>
            <div class="text-left font-bold text-xs pr-1">
                <p class="text-[9px] text-emerald-100 uppercase tracking-wider font-semibold leading-none">Keranjang</p>
                <p class="leading-tight mt-0.5 text-xs font-extrabold" x-text="'Rp' + Number($store.cart.total).toLocaleString('id-ID')"></p>
            </div>
        </button>
    </div>

    {{-- Tombol launcher --}}
    <div class="relative">
        <span x-data="{ show: true }" x-init="setTimeout(() => show = false, 2600)"
              x-show="show" x-cloak
              class="absolute inset-0 rounded-full bg-accent-500 motion-safe:animate-ping" aria-hidden="true"></span>

        <button type="button" @click="toggle()"
                class="relative grid size-14 place-items-center rounded-full bg-brand-700 text-white shadow-lg transition-transform duration-150 ease-[var(--ease-productive)] hover:bg-brand-800 hover:scale-105"
                :aria-expanded="open.toString()" aria-controls="chatbot-panel" aria-label="Buka Asisten AI Kebun Sayur">
            <svg x-show="!open" viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                <path d="M21 12a8 8 0 0 1-8 8H7l-4 3v-6a8 8 0 0 1 8-8h2a8 8 0 0 1 8 3Z" />
            </svg>
            <svg x-show="open" x-cloak viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="m6 6 12 12M18 6 6 18" />
            </svg>
        </button>
    </div>
</div>
