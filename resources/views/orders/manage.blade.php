@extends('layouts.admin')

@section('title', 'Kelola Pesanan')

@section('content')
    <style>
        @keyframes ks-row-active-pulse {
            0%, 100% { outline-color: rgba(41, 175, 85, 1); }
            50% { outline-color: rgba(41, 175, 85, 0.3); }
        }

        #tabel-kelola-pesanan tr.ks-row-active {
            outline: 2px solid var(--color-brand-500);
            outline-offset: -2px;
            animation: ks-row-active-pulse 1.6s ease-in-out infinite;
        }

        #tabel-kelola-pesanan tr.ks-row-active > td:first-child {
            box-shadow: inset 4px 0 0 0 var(--color-brand-700);
        }

        #tabel-kelola-pesanan tr.ks-row-dirty {
            outline: 1px solid #fbbf24;
            outline-offset: -1px;
        }

        @media (prefers-reduced-motion: reduce) {
            #tabel-kelola-pesanan tr.ks-row-active {
                animation: none;
            }
        }
    </style>

    <div class="mx-auto max-w-[1400px] space-y-5">

        {{-- Header --}}
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">← Kembali ke daftar pesanan</a>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-brand-950">Kelola Pesanan</h1>
                <p class="mt-1 text-sm text-brand-900/70">
                    Ubah nama pelanggan, sayur & jumlah, pengiriman, dan status langsung di baris tabel.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-brand-900/70">
                <span class="rounded-lg border border-brand-200 bg-white px-2 py-1">
                    <kbd class="rounded bg-brand-100 px-1.5 py-0.5 font-mono text-[10px]">Tab</kbd> pindah kolom
                </span>
                <span class="rounded-lg border border-brand-200 bg-white px-2 py-1">
                    <kbd class="rounded bg-brand-100 px-1.5 py-0.5 font-mono text-[10px]">Enter</kbd> simpan baris
                </span>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-900" role="status">
                {{ session('status') }}
            </div>
        @endif

        {{-- Filter --}}
        <form method="GET" action="{{ route('orders.manage') }}" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[220px] flex-1">
                <label for="q" class="block text-xs font-semibold text-brand-900">Cari</label>
                <input id="q" name="q" type="search" value="{{ $cari }}" placeholder="Invoice, nama, atau no. HP…"
                       class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
            </div>
            <div>
                <label for="status" class="block text-xs font-semibold text-brand-900">Status</label>
                <select id="status" name="status"
                        class="mt-1 rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <option value="semua" @selected($status === 'semua')>Semua Status</option>
                    @foreach ($statusOptions as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary">Terapkan</button>
            @if ($cari !== '' || $status !== 'semua')
                <a href="{{ route('orders.manage') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Reset</a>
            @endif
        </form>

        {{-- Tabel kelola --}}
        @php $rowIds = array_map(fn ($row) => (int) $row['id'], $rows); @endphp
        <section class="card overflow-hidden" x-data>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-brand-100 bg-brand-50/40 px-4 py-2.5">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-brand-900">
                    <input type="checkbox"
                           class="size-4 rounded border-brand-300 text-brand-700 focus:ring-brand-500"
                           :checked="$store.orderManage.allSelected({{ Js::from($rowIds) }})"
                           @change="$store.orderManage.toggleAll($event.target.checked, {{ Js::from($rowIds) }})">
                    Pilih semua
                    <span x-show="$store.orderManage.selected.length > 0" x-cloak class="font-normal text-brand-900/60">
                        (<span x-text="$store.orderManage.selected.length"></span> dipilih)
                    </span>
                </label>

                <button type="button"
                        x-show="$store.orderManage.selected.length > 0" x-cloak
                        :disabled="$store.orderManage.deleting"
                        @click="$store.orderManage.destroySelected()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100 disabled:opacity-60">
                    <span x-show="!$store.orderManage.deleting">
                        Hapus Terpilih (<span x-text="$store.orderManage.selected.length"></span>)
                    </span>
                    <span x-show="$store.orderManage.deleting" x-cloak>Menghapus…</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table id="tabel-kelola-pesanan" class="w-full min-w-[1180px] text-left text-sm">
                    <thead class="bg-brand-50/70 text-[11px] uppercase tracking-wide text-brand-900/70">
                        <tr>
                            <th class="w-10 px-3 py-2.5 font-semibold"><span class="sr-only">Pilih</span></th>
                            <th class="px-3 py-2.5 font-semibold">Aksi</th>
                            <th class="px-3 py-2.5 font-semibold">Pelanggan</th>
                            <th class="px-3 py-2.5 font-semibold">Sayur &amp; Jumlah</th>
                            <th class="px-3 py-2.5 font-semibold">Invoice</th>
                            <th class="px-3 py-2.5 font-semibold">Pengiriman</th>
                            <th class="px-3 py-2.5 font-semibold">Status</th>
                            <th class="px-3 py-2.5 text-right font-semibold">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-100">
                        @forelse ($rows as $row)
                            <tr x-data="orderRow({{ Js::from($row) }})"
                                @focusin="if ($event.target.type !== 'checkbox') editing = true"
                                @focusout="if (!$el.contains($event.relatedTarget)) editing = false"
                                @keydown.enter="onRowEnter($event)"
                                :class="editing
                                    ? 'ks-row-active ' + (status === 'dibatalkan' ? 'bg-rose-100/70' : '')
                                    : (dirty ? 'ks-row-dirty bg-amber-50/70' : (status === 'dibatalkan' ? 'bg-rose-100/70' : 'bg-white'))"
                                class="align-top transition-colors duration-200">
                                {{-- Pilih --}}
                                <td class="px-3 py-2.5">
                                    <input type="checkbox"
                                           class="size-4 rounded border-brand-300 text-brand-700 focus:ring-brand-500"
                                           :checked="$store.orderManage.isSelected(id)"
                                           @change="$store.orderManage.toggle(id)"
                                           :aria-label="`Pilih pesanan ${invoice}`">
                                </td>

                                {{-- Aksi --}}
                                <td class="px-3 py-2.5">
                                    <button type="button" @click="save()" :disabled="saving || !dirty"
                                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold transition-colors"
                                            :class="dirty ? 'bg-brand-700 text-white hover:bg-brand-800 shadow-xs' : 'border border-brand-200 bg-white text-brand-900/50'">
                                        <span x-show="!saving" x-text="dirty ? 'Simpan' : 'Tersimpan'"></span>
                                        <span x-show="saving" x-cloak>Menyimpan…</span>
                                    </button>

                                    <button type="button" x-show="dirty && !saving" x-cloak
                                            @click="resetEdit()" tabindex="-1"
                                            class="mt-1 block w-full rounded-lg border border-brand-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-brand-900/70 hover:bg-brand-50">
                                        Batal edit
                                    </button>

                                    <p x-show="state === 'saved'" x-cloak
                                       class="mt-1 text-[10px] font-semibold text-success">✓ Tersimpan</p>
                                    <p x-show="state === 'error'" x-cloak
                                       class="mt-1 max-w-[140px] text-[10px] font-semibold text-rose-600" x-text="error"></p>
                                </td>

                                {{-- Pelanggan --}}
                                <td class="px-3 py-2.5">
                                    <input type="text" x-model="customer_name" @input="touch()"
                                           aria-label="Nama pelanggan"
                                           class="w-full min-w-[150px] rounded-lg border border-brand-200 bg-white px-2 py-1 text-xs font-semibold text-brand-950 focus:border-brand-500 focus:outline-none">
                                    <input type="tel" x-model="phone" @input="touch()"
                                           aria-label="No. HP pelanggan" placeholder="No. HP"
                                           class="mt-1 w-full rounded-lg border border-brand-200 bg-brand-50/50 px-2 py-1 text-[11px] text-brand-900/80 focus:border-brand-500 focus:bg-white focus:outline-none">
                                </td>

                                {{-- Sayur & Jumlah --}}
                                <td class="px-3 py-2.5">
                                    <div class="space-y-1.5">
                                        <template x-for="(item, index) in items" :key="item.key">
                                            <div class="flex items-center gap-1.5">
                                                <select x-model.number="item.product_id" @change="pickProduct(item)"
                                                        aria-label="Jenis sayur"
                                                        class="min-w-0 flex-1 rounded-lg border border-brand-200 bg-white px-2 py-1 text-xs text-brand-950 focus:border-brand-500 focus:outline-none">
                                                    <option :value="0">— pilih sayur —</option>
                                                    <template x-for="p in products" :key="p.id">
                                                        <option :value="p.id" x-text="p.name"></option>
                                                    </template>
                                                </select>

                                                <input type="number" x-model.number="item.qty" @input="touch()"
                                                       :step="item.unit === 'gram' ? '100' : '1'"
                                                       :min="item.unit === 'gram' ? '0' : '1'"
                                                       aria-label="Jumlah"
                                                       class="w-16 rounded-lg border border-brand-200 bg-white px-1.5 py-1 text-right text-xs font-semibold text-brand-950 focus:border-brand-500 focus:outline-none">

                                                <span class="w-8 shrink-0 text-[10px] font-medium text-brand-900/60"
                                                      x-text="item.unit"></span>

                                                <button type="button" @click="removeItem(index)" tabindex="-1"
                                                        aria-label="Hapus sayur"
                                                        class="grid size-6 shrink-0 place-items-center rounded-md border border-rose-200 text-rose-600 hover:bg-rose-50">
                                                    <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path d="M18 6 6 18M6 6l12 12" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </template>

                                        <button type="button" @click="addItem()"
                                                class="text-[11px] font-bold text-brand-700 hover:text-brand-800">
                                            + Tambah sayur
                                        </button>
                                    </div>
                                </td>

                                {{-- Invoice --}}
                                <td class="px-3 py-2.5">
                                    <a href="{{ route('orders.show', $row['id']) }}"
                                       class="font-mono text-xs font-bold text-brand-950 hover:text-brand-700">
                                        {{ $row['invoice_no'] }}
                                    </a>
                                    <p class="mt-0.5 text-[10px] text-brand-900/60">{{ $row['waktu'] }}</p>
                                </td>

                                {{-- Pengiriman --}}
                                <td class="px-3 py-2.5">
                                    <select x-model="shipping_type" @change="touch()"
                                            aria-label="Metode pengiriman"
                                            class="w-full min-w-[150px] rounded-lg border border-brand-200 bg-white px-2 py-1 text-xs font-semibold text-brand-950 focus:border-brand-500 focus:outline-none">
                                        <option value="kurir">🛵 Kurir Kebun</option>
                                        <option value="pickup">🏪 Ambil Sendiri</option>
                                    </select>

                                    <div x-show="shipping_type === 'kurir'" x-cloak class="mt-1 space-y-1">
                                        <input type="text" x-model="shipping_address" @input="touch()"
                                               aria-label="Alamat kirim" placeholder="Alamat kirim"
                                               class="w-full rounded-lg border border-brand-200 bg-brand-50/50 px-2 py-1 text-[11px] text-brand-900/80 focus:border-brand-500 focus:bg-white focus:outline-none">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[10px] font-semibold text-brand-900/70">Ongkir</span>
                                            <input type="number" x-model.number="shipping_cost" @input="touch()"
                                                   min="0"
                                                   aria-label="Ongkos kirim"
                                                   class="w-20 rounded-lg border border-brand-200 bg-white px-1.5 py-1 text-right text-[11px] font-semibold text-brand-950 focus:border-brand-500 focus:outline-none">
                                        </div>
                                    </div>

                                    <select x-model="payment_method" @change="touch()"
                                            aria-label="Metode pembayaran"
                                            class="mt-1 w-full rounded-lg border border-brand-200 bg-white px-2 py-1 text-[11px] text-brand-900/80 focus:border-brand-500 focus:outline-none">
                                        <option value="tunai">Tunai</option>
                                        <option value="cod">Bayar di Tempat (COD)</option>
                                        <option value="transfer">Transfer</option>
                                        <option value="qris">QRIS</option>
                                    </select>
                                </td>

                                {{-- Status --}}
                                <td class="px-3 py-2.5">
                                    <select x-model="status" @change="touch()"
                                            aria-label="Status pesanan"
                                            class="w-full min-w-[215px] rounded-lg border border-brand-200 bg-white px-2 py-1 text-xs font-semibold text-brand-950 focus:border-brand-500 focus:outline-none">
                                        <option value="menunggu_konfirmasi">Menunggu Konfirmasi</option>
                                        <option value="menunggu_pembayaran">Menunggu Pembayaran</option>
                                        <option value="dikonfirmasi">Dikonfirmasi (Disiapkan)</option>
                                        <option value="dikirim" x-text="shippedLabel"></option>
                                        <option value="dibayar">Selesai &amp; Lunas</option>
                                        <option value="dibatalkan">Dibatalkan</option>
                                    </select>

                                    <p class="mt-1 text-[10px] font-medium text-brand-900/60" x-text="stageLabel"></p>

                                    <div class="mt-1 flex items-center justify-between gap-1.5">
                                        <span class="text-[10px] font-semibold text-brand-900/70">Diskon</span>
                                        <input type="number" x-model.number="discount" @input="touch()"
                                               min="0"
                                               aria-label="Diskon"
                                               class="w-20 rounded-lg border border-brand-200 bg-white px-1.5 py-1 text-right text-[11px] font-semibold text-brand-950 focus:border-brand-500 focus:outline-none">
                                    </div>
                                </td>

                                {{-- Total --}}
                                <td class="px-3 py-2.5 text-right">
                                    <span class="whitespace-nowrap text-sm font-extrabold text-brand-950" x-text="totalLabel"></span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-brand-900/60">
                                    Belum ada pesanan yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($pesanan->hasPages())
                <div class="border-t border-brand-100 px-4 py-3">{{ $pesanan->links() }}</div>
            @endif
        </section>

        <p class="text-[11px] text-brand-900/60">
            Perubahan langsung tersimpan ke database: stok katalog, mutasi stok, total tagihan, laporan kasir,
            dan ringkasan chat pelanggan ikut diperbarui otomatis. Menghapus pesanan akan mengembalikan stoknya
            lebih dulu, lalu menyimpannya sebagai arsip (tidak tampil di daftar & laporan).
        </p>
    </div>

    <script>
        window.ksOrderProducts = @js($products);
    </script>
@endsection
