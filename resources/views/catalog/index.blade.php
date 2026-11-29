@extends('layouts.site')

@section('title', 'Katalog Sayuran Hidroponik Segar — Kebun Sayur Surabaya')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 space-y-8"
     x-data="{
        items: {{ $productsPayload->toJson() }},
        tanyaProduk(p) {
            const pesan = 'Halo, saya ingin tanya ketersediaan ' + p.name + ' apakah stoknya masih ada?';
            window.dispatchEvent(new CustomEvent('open-chat', { detail: { message: pesan } }));
        }
     }">

    {{-- Header Banner --}}
    <div class="rounded-3xl bg-linear-to-br from-brand-900 via-brand-800 to-brand-950 p-8 sm:p-12 text-white shadow-xl relative overflow-hidden">
        <div class="relative z-10 max-w-2xl space-y-3">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-brand-200 backdrop-blur-xs">
                <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg> Panen Segar Setiap Hari
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                Katalog Sayuran Hidroponik Surabaya
            </h1>
            <p class="text-sm text-brand-100/80 leading-relaxed">
                Pilih aneka sayuran daun renyah, sayur buah, dan herba sehat. Dipanen langsung dari instalasi pipa kebun kami di Wonocolo Surabaya dengan jaminan bebas pestisida kimia sintetis.
            </p>
        </div>
        <div class="absolute -right-8 -bottom-8 opacity-10 pointer-events-none">
            <svg viewBox="0 0 24 24" class="size-32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 21h10"/><path d="M12 21a9 9 0 0 0 9-9H3a9 9 0 0 0 9 9Z"/><path d="M12 12c0-2.5 1.2-4.4 3.5-5.5.3 2.3-.7 4.2-2.4 5.2"/><path d="M12 12c-.4-2-1.7-3.4-3.7-4.1.1 2 1.2 3.5 2.8 4.1"/></svg>
        </div>
    </div>

    {{-- Filter Kategori & Pencarian — Server-side via form GET --}}
    <form method="GET" action="{{ route('catalog.index') }}" id="filter-form"
          class="card p-4 sm:p-5 border border-indigo-100/80 bg-white shadow-2xs">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">

            {{-- Sisi Kiri: Dropdown Kategori + Pencarian --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 max-w-2xl">
                {{-- Dropdown Kategori --}}
                <div class="relative w-full sm:w-56 shrink-0">
                    <select name="category"
                            onchange="this.form.submit()"
                            class="w-full appearance-none rounded-xl border border-indigo-100 bg-[#F2F3FF] px-3.5 py-2 pr-9 text-xs font-bold text-slate-800 focus:border-[#00652C] focus:bg-white focus:outline-none cursor-pointer shadow-2xs">
                        <option value="semua" @selected($kategori === '' || $kategori === 'semua')>Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected($kategori === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                    <svg viewBox="0 0 24 24" class="pointer-events-none absolute right-3 top-2.5 size-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </div>

                {{-- Input Pencarian (debounce 400ms lalu submit) --}}
                <div class="relative w-full sm:flex-1">
                    <input type="search" name="q" value="{{ $cari }}"
                           placeholder="Cari bayam, selada, tomat..."
                           class="w-full rounded-xl border border-indigo-100 bg-white px-3.5 py-2 pl-9 text-xs focus:border-[#00652C] focus:outline-none shadow-2xs"
                           x-data="{}"
                           x-on:input.debounce.400ms="$el.closest('form').submit()">
                    <svg viewBox="0 0 24 24" class="absolute left-3 top-2.5 size-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" />
                    </svg>
                </div>

                {{-- Tombol Reset --}}
                @if ($cari || ($kategori && $kategori !== 'semua'))
                    <a href="{{ route('catalog.index') }}"
                       class="rounded-xl border border-indigo-100 px-3 py-2 text-xs font-semibold text-slate-500 hover:bg-[#F2F3FF] hover:text-[#00652C] transition-colors shrink-0 text-center">
                        Reset
                    </a>
                @endif
            </div>

            {{-- Sisi Kanan: Kembali ke Beranda --}}
            <div class="shrink-0 flex items-center pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100 justify-end">
                <a href="{{ route('landing') }}#produk"
                   class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00652C] hover:text-[#004d22] hover:underline transition-colors py-1">
                    <span>← Kembali ke Beranda</span>
                </a>
            </div>

        </div>
    </form>

    {{-- Grid Produk --}}
    <div id="grid-produk" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <template x-for="p in items" :key="p.id">
            <article class="card kartu-poles group flex flex-col overflow-hidden border border-indigo-100/80 bg-white hover:border-[#00652C]/40 transition-all duration-200 hover:-translate-y-1 hover:shadow-md">
                {{-- Foto Sayur --}}
                <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100">
                    <img :src="p.image_url"
                         :alt="'Foto sayur ' + p.name"
                         loading="lazy"
                         class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">

                    <div class="absolute inset-0 bg-gradient-to-t from-black/35 via-transparent to-transparent pointer-events-none"></div>

                    {{-- Badge Kategori --}}
                    <span class="absolute top-2.5 left-2.5 rounded-md bg-white/95 px-2 py-0.5 text-[10px] font-bold text-slate-900 shadow-xs backdrop-blur-xs"
                          x-text="p.category"></span>

                    {{-- Badge Status Stok --}}
                    <span class="absolute top-2.5 right-2.5 rounded-md px-2 py-0.5 text-[10px] font-bold shadow-xs backdrop-blur-xs"
                          :class="p.status === 'habis' ? 'bg-rose-100 text-rose-800' : (p.status === 'menipis' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900')"
                          x-text="p.status === 'habis' ? 'Habis' : (p.status === 'menipis' ? 'Stok Menipis' : 'Stok Tersedia')">
                    </span>
                </div>

                {{-- Konten Kartu --}}
                <div class="flex flex-1 flex-col p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base" x-text="p.name"></h3>
                            <template x-if="p.unit === 'pack' && p.pack_size_gram">
                                <span class="text-[11px] font-semibold text-[#00652C]" x-text="'±' + p.pack_size_gram + ' gram / pack'"></span>
                            </template>
                        </div>
                        <span class="chip shrink-0 !text-[10px] !px-2 !py-0.5"
                              x-text="(p.stock % 1 === 0 ? parseInt(p.stock) : p.stock) + ' ' + p.unit"></span>
                    </div>

                    <div class="mt-3 flex items-baseline justify-between">
                        <div>
                            <p class="text-lg font-extrabold text-[#00652C]">
                                <template x-if="p.unit === 'gram'">
                                    <span x-text="'Rp' + Math.round(Number(p.price) * 100).toLocaleString('id-ID') + ' / 100g'"></span>
                                </template>
                                <template x-if="p.unit !== 'gram'">
                                    <span x-text="'Rp' + Number(p.price).toLocaleString('id-ID') + ' / ' + p.unit"></span>
                                </template>
                            </p>
                            <template x-if="p.unit === 'gram'">
                                <span class="text-[10px] text-slate-400" x-text="'(Rp' + Number(p.price).toFixed(0) + '/g)'"></span>
                            </template>
                        </div>
                        <span class="text-[11px] text-slate-400 font-mono" x-text="p.sku"></span>
                    </div>

                    {{-- Tombol Keranjang Belanja --}}
                    <div class="mt-4 pt-3 border-t border-slate-100 mt-auto space-y-2">
                        {{-- Jika Habis --}}
                        <template x-if="p.status === 'habis' || Number(p.stock) <= 0">
                            <button type="button" disabled
                                    class="w-full rounded-xl bg-gray-100 py-2 text-center text-xs font-semibold text-gray-400 cursor-not-allowed">
                                Stok Habis Panen
                            </button>
                        </template>

                        {{-- Jika Tersedia --}}
                        <template x-if="p.status !== 'habis' && Number(p.stock) > 0">
                            <div>
                                <template x-if="!$store.cart.getItem(p.id)">
                                    <button type="button" @click="$store.cart.addItem(p, p.unit === 'gram' ? 100 : 1)"
                                            class="btn-primary btn-utama !bg-[#00652C] hover:!bg-[#004d22] w-full !text-xs !py-2 flex items-center justify-center gap-1.5 shadow-xs">
                                        <span class="text-sm font-extrabold">+</span>
                                        <span x-text="p.unit === 'gram' ? 'Tambah 100g' : 'Tambah ke Keranjang'"></span>
                                    </button>
                                </template>

                                <template x-if="$store.cart.getItem(p.id)">
                                    <div class="flex items-center justify-between rounded-xl border border-indigo-100 bg-[#F2F3FF] p-1">
                                        <button type="button" @click="$store.cart.updateQty(p.id, $store.cart.getQty(p.id) - (p.unit === 'gram' ? 100 : 1))"
                                                class="grid size-7 shrink-0 place-items-center rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-800 hover:bg-slate-50 active:scale-95 transition-all">
                                            −
                                        </button>
                                        <div class="flex items-center justify-center gap-1 flex-1 px-1">
                                            <input type="number"
                                                   :step="p.unit === 'gram' ? 50 : 1"
                                                   :min="p.unit === 'gram' ? 50 : 1"
                                                   :max="p.stock"
                                                   :value="$store.cart.getQty(p.id)"
                                                   @change="$store.cart.updateQty(p.id, $event.target.value)"
                                                   class="w-16 py-0.5 text-center font-bold text-xs rounded border border-indigo-100 bg-white text-slate-900 focus:outline-none focus:border-[#00652C]">
                                            <span class="text-[11px] text-slate-600 font-semibold" x-text="p.unit"></span>
                                        </div>
                                        <button type="button" @click="$store.cart.addItem(p, p.unit === 'gram' ? 100 : 1)"
                                                :disabled="$store.cart.getQty(p.id) >= Number(p.stock)"
                                                class="grid size-7 shrink-0 place-items-center rounded-lg bg-[#00652C] text-xs font-bold text-white hover:bg-[#004d22] disabled:opacity-40 active:scale-95 transition-all">
                                            +
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Tanya di Chat --}}
                        <button type="button" @click="tanyaProduk(p)"
                                class="w-full inline-flex items-center justify-center gap-1.5 text-center text-[11px] font-medium text-brand-700 hover:text-brand-900 hover:underline pt-0.5">
                            Tanya sayur ini di chat <svg viewBox="0 0 24 24" class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                        </button>
                    </div>
                </div>
            </article>
        </template>
    </div>

    {{-- Empty State jika Tidak Ada Hasil --}}
    @if ($products->isEmpty())
        <div class="my-12 rounded-3xl border border-dashed border-indigo-200 p-12 text-center bg-[#F2F3FF]/40 space-y-3">
            <svg viewBox="0 0 24 24" class="mx-auto size-10 block" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 21h10"/><path d="M12 21a9 9 0 0 0 9-9H3a9 9 0 0 0 9 9Z"/><path d="M12 12c0-2.5 1.2-4.4 3.5-5.5.3 2.3-.7 4.2-2.4 5.2"/><path d="M12 12c-.4-2-1.7-3.4-3.7-4.1.1 2 1.2 3.5 2.8 4.1"/></svg>
            <p class="font-extrabold text-slate-900 text-base">Sayuran Tidak Ditemukan</p>
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                Sayur yang Anda cari belum tersedia atau kata kunci tidak cocok.
            </p>
            <a href="{{ route('catalog.index') }}"
               class="btn-primary !bg-[#00652C] hover:!bg-[#004d22] !text-xs !py-2 !px-4 inline-flex mt-2">
                Reset Pencarian
            </a>
        </div>
    @endif

    {{-- Pagination --}}
    <div class="pt-2">
        {{ $products->links() }}
    </div>

</div>
@endsection
