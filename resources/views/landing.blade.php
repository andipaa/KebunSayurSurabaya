@extends('layouts.site')

@section('title', 'Kebun Sayur Surabaya — Sayur Hidroponik Segar & Asisten AI 24/7')

@section('content')
    {{-- 1. SECTION HOME --}}
    <section id="home" class="relative overflow-hidden scroll-mt-20">
        {{-- Background Foto Kebun Asli + Pelapis Gradasi Kontras Menggunakan Soft Tint (#FAF8FF) --}}
        <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
            <img src="{{ asset('images/kebun-hero.webp') }}"
                 alt="Kebun Sayur Surabaya"
                 class="h-full w-full object-cover object-bottom filter brightness-[0.98] contrast-[1.05]">
            <div class="absolute inset-0 bg-gradient-to-r from-[#FAF8FF]/95 via-[#FAF8FF]/80 to-[#FAF8FF]/45"></div>
            <div class="absolute inset-0 bg-gradient-to-b from-[#FAF8FF]/85 via-transparent to-[#FAF8FF]"></div>
        </div>

        <div class="mx-auto grid max-w-7xl items-center gap-8 lg:gap-12 px-4 sm:px-6 lg:px-8 py-12 lg:grid-cols-2 lg:py-16">
            <div x-data="{ shown: false }" x-intersect.once="shown = true">
                <div :class="shown && 'reveal-in'" class="reveal space-y-4">
                    {{-- Badge Status --}}
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F2F3FF] border border-indigo-100 px-3.5 py-1 text-xs font-bold text-[#00652C] shadow-2xs">
                            <svg class="size-3.5 text-[#00652C] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" /><path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" />
                            </svg>
                            <span>Sayur Segar Hidroponik Surabaya • Dipetik Setiap Pagi</span>
                        </span>
                    </div>

                    {{-- Heading Utama --}}
                    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl lg:text-[40px] xl:text-[44px] leading-[1.18]">
                        Sayuran Hidroponik Segar Langsung Dari Kebun Kota Surabaya
                    </h1>

                    {{-- Deskripsi --}}
                    <p class="max-w-xl text-sm sm:text-base leading-relaxed text-slate-600 font-normal">
                        Bebas pestisida kimia sintetis, dipanen langsung sesuai pesanan Anda di area Surabaya &amp; Sidoarjo. Timbangan akurat pasca-panen, daun renyah bersih dengan sistem NFT modern ramah lingkungan.
                    </p>

                    {{-- Tombol Aksi --}}
                    <div class="pt-1 flex flex-wrap items-center gap-3">
                        <a href="#produk"
                           class="btn-utama inline-flex items-center gap-2 rounded-2xl bg-[#00652C] hover:bg-[#004d22] active:scale-98 text-white px-5 py-3 text-xs sm:text-sm font-bold shadow-md shadow-[#00652C]/20 transition-all">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M7 10l5-6 5 6" />
                                <path d="M3 10h18l-2 10H5L3 10z" />
                                <path d="M10 14v4" />
                                <path d="M14 14v4" />
                            </svg>
                            <span>Pesan Sayur Sekarang</span>
                        </a>

                        <a href="{{ \App\Models\PaymentSetting::current()->companyProfileUrl() }}" download
                           class="inline-flex items-center gap-2 rounded-2xl bg-white hover:bg-[#F2F3FF] active:scale-98 border border-slate-200 text-slate-800 px-5 py-3 text-xs sm:text-sm font-bold shadow-2xs transition-all">
                            <svg viewBox="0 0 24 24" class="size-4 text-[#00652C]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                <polyline points="7 10 12 15 17 10" />
                                <line x1="12" y1="15" x2="12" y2="3" />
                            </svg>
                            <span>Unduh Company Profile (PDF)</span>
                        </a>
                    </div>

                    {{-- 3 Trust Badges --}}
                    <div class="pt-2 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-bold text-slate-800">
                        <div class="flex items-center gap-1.5">
                            <svg viewBox="0 0 24 24" class="size-4 text-[#00652C] shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                            <span>100% Bebas Pestisida</span>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <svg viewBox="0 0 24 24" class="size-4 text-[#00652C] shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z" />
                            </svg>
                            <span>Sirkulasi Air Bersih &amp; Terfilter</span>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <svg viewBox="0 0 24 24" class="size-4 text-[#00652C] shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="5" cy="18" r="3" />
                                <circle cx="19" cy="18" r="3" />
                                <path d="M12 18V9l4-4h4" />
                                <path d="M9 18l4-9" />
                            </svg>
                            <span>Same-Day Surabaya Delivery</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kartu preview chat interaktif (Pilihan B: Clean Modern Light Header) --}}
            <div x-data="{ shown: false }" x-intersect.once="shown = true" class="relative w-full max-w-md xl:max-w-lg lg:ml-auto">
                <div :class="shown && 'reveal-in'" class="reveal rounded-3xl border border-slate-200/90 bg-white shadow-xl overflow-hidden">
                    {{-- Header Hijau Gelap --}}
                    <div class="flex items-center gap-3 bg-brand-800 px-5 py-4 text-white">
                        <span class="grid size-10 place-items-center rounded-2xl bg-white/15 text-white shadow-2xs" aria-hidden="true">
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3.5" y="7" width="17" height="12" rx="3.5" /><path d="M12 7V3.5M9 13h.01M15 13h.01" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-bold text-white">Asisten AI Kebun Sayur</p>
                            <p class="text-xs text-brand-200 flex items-center gap-1.5 font-medium">
                                <span class="size-2 rounded-full bg-accent-400 animate-pulse"></span> Online 24/7 Terhubung POS
                            </p>
                        </div>
                    </div>

                    {{-- Isi Chat Percakapan --}}
                    <div class="space-y-3 bg-[#F2F3FF] p-4">
                        <p class="w-fit max-w-[80%] rounded-2xl rounded-bl-sm bg-white px-3.5 py-2.5 text-xs text-slate-800 shadow-xs border border-slate-100">
                            Halo! Mau cari sayur segar apa hari ini? Stok panen baru saja diperbarui dari kasir.
                        </p>
                        <p class="ml-auto w-fit max-w-[80%] rounded-2xl rounded-br-sm bg-brand-800 px-3.5 py-2.5 text-xs text-white shadow-xs">
                            Bayam masih ada berapa ikat dan harganya berapa?
                        </p>
                        <div class="w-fit max-w-[85%] rounded-2xl rounded-bl-sm bg-white p-3 text-xs text-slate-800 shadow-xs border border-slate-100 space-y-2">
                            <p>Bayam segar tersedia <strong class="text-brand-800">40 ikat</strong> panen pagi ini seharga <strong class="text-brand-800">Rp5.000 / ikat</strong>.</p>
                            <div class="rounded-lg bg-emerald-50/70 p-2 text-[11px] text-slate-800 border border-emerald-200/80 flex items-center justify-between">
                                <span class="inline-flex items-center gap-1"><svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" /><path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" /></svg>Bayam (KS-BYM)</span>
                                <span class="font-bold text-brand-700">Stok Siap</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 pt-1">
                            <span class="size-1.5 rounded-full bg-brand-500 motion-safe:animate-[var(--animate-typing)]"></span>
                            <span class="size-1.5 rounded-full bg-brand-500 motion-safe:animate-[var(--animate-typing)] [animation-delay:150ms]"></span>
                            <span class="size-1.5 rounded-full bg-brand-500 motion-safe:animate-[var(--animate-typing)] [animation-delay:300ms]"></span>
                        </div>
                    </div>

                    {{-- Footer Tombol Chat --}}
                    <div class="border-t border-slate-100 bg-white p-3.5">
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-chat'))" data-chat-launch
                                class="w-full rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 active:scale-98 py-2.5 text-center text-xs font-bold text-brand-800 transition-all shadow-2xs">
                            Coba Tanya Langsung di Sini &rarr;
                        </button>
                    </div>
                </div>
                <p class="mt-3 text-center text-xs text-slate-500">Simulasi percakapan pelanggan dengan Asisten AI</p>
            </div>
        </div>
    </section>

    {{-- 1.5 SECTION KEUNGGULAN (4 FITUR UTAMA SESUAI FIGMA) --}}
    <section class="bg-white mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {{-- Kartu 1: 100% Bebas Pestisida --}}
            <div class="rounded-3xl border border-indigo-100/80 bg-white p-6 sm:p-7 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <span class="grid size-12 place-items-center rounded-2xl bg-[#F2F3FF] text-[#00652C] shadow-2xs" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" /><path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" />
                        </svg>
                    </span>
                    <p class="mt-5 text-3xl sm:text-4xl font-extrabold tracking-tight text-[#00652C]">100%</p>
                    <h3 class="mt-1 text-base font-bold text-slate-900">Bebas Pestisida</h3>
                </div>
                <p class="mt-3 text-xs sm:text-[13px] leading-relaxed text-slate-500 font-normal">
                    Ditanam dalam green house tertutup higienis anti-hama dengan nutrisi alami.
                </p>
            </div>

            {{-- Kartu 2: Hari-H Panen Segar Subuh --}}
            <div class="rounded-3xl border border-indigo-100/80 bg-white p-6 sm:p-7 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <span class="grid size-12 place-items-center rounded-2xl bg-[#F2F3FF] text-[#00652C] shadow-2xs" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </span>
                    <p class="mt-5 text-3xl sm:text-4xl font-extrabold tracking-tight text-[#00652C]">Hari–H</p>
                    <h3 class="mt-1 text-base font-bold text-slate-900">Panen Segar Subuh</h3>
                </div>
                <p class="mt-3 text-xs sm:text-[13px] leading-relaxed text-slate-500 font-normal">
                    Sayur baru dipotong setelah slot pesanan masuk agar kesegaran dan kerenyahan maksimal.
                </p>
            </div>

            {{-- Kartu 3: Presisi Timbang Aktual --}}
            <div class="rounded-3xl border border-indigo-100/80 bg-white p-6 sm:p-7 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <span class="grid size-12 place-items-center rounded-2xl bg-[#F2F3FF] text-[#00652C] shadow-2xs" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 22h14"></path>
                            <path d="M5 2h14"></path>
                            <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"></path>
                            <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"></path>
                            <circle cx="12" cy="12" r="1.5"></circle>
                        </svg>
                    </span>
                    <p class="mt-5 text-3xl sm:text-4xl font-extrabold tracking-tight text-[#00652C]">Presisi</p>
                    <h3 class="mt-1 text-base font-bold text-slate-900">Timbang Aktual</h3>
                </div>
                <p class="mt-3 text-xs sm:text-[13px] leading-relaxed text-slate-500 font-normal">
                    Bayar pasca-konfirmasi! Anda hanya membayar gramasi nyata yang ditimbang di kebun.
                </p>
            </div>

            {{-- Kartu 4: 15+ Varietas Sayur --}}
            <div class="rounded-3xl border border-indigo-100/80 bg-white p-6 sm:p-7 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <span class="grid size-12 place-items-center rounded-2xl bg-[#F2F3FF] text-[#00652C] shadow-2xs" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M7 15h10l-1.5 6h-7L7 15Z"></path>
                            <path d="M12 9v6"></path>
                            <path d="M12 9a4 4 0 0 1 4-4c0 3-2 4-4 4Z"></path>
                            <path d="M12 11a4 4 0 0 0-4-4c0 3 2 4 4 4Z"></path>
                        </svg>
                    </span>
                    <p class="mt-5 text-3xl sm:text-4xl font-extrabold tracking-tight text-[#00652C]">10+</p>
                    <h3 class="mt-1 text-base font-bold text-slate-900">Varietas Sayur</h3>
                </div>
                <p class="mt-3 text-xs sm:text-[13px] leading-relaxed text-slate-500 font-normal">
                    Mulai dari Selada, Pakcoy, Bayam, Kangkung, Sawi hingga Tomat, Timun, dan Wortel segar.
                </p>
            </div>
        </div>
    </section>

    {{-- 2. SECTION PRODUK --}}
    @php
        $semuaProduk = \App\Models\Product::active()->orderBy('name')->get();
        $kategoriList = $semuaProduk->pluck('category')->filter()->unique()->values();
        $produkJson = $semuaProduk->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'category' => $p->category ?? 'Lainnya',
                'price' => (float) $p->price,
                'stock' => (float) $p->stock,
                'unit' => $p->unit,
                'image_url' => $p->imageUrl(),
                'status' => (float) $p->stock <= 0 ? 'habis' : ((float) $p->stock <= 5 ? 'menipis' : 'aman'),
            ];
        });
    @endphp

    <section id="produk" class="bg-[#FAF8FF] px-4 py-16 sm:py-20 scroll-mt-20"
             x-data="{
                kategori: 'semua',
                cari: '',
                items: {{ Js::from($produkJson) }},
                currentCluster: 0,
                get tersaring() {
                    return this.items.filter(item => {
                        const cocokKategori = this.kategori === 'semua' || item.category === this.kategori;
                        const cocokCari = !this.cari.trim() ||
                            item.name.toLowerCase().includes(this.cari.toLowerCase()) ||
                            item.category.toLowerCase().includes(this.cari.toLowerCase());
                        return cocokKategori && cocokCari;
                    });
                },
                get clusters() {
                    const list = this.tersaring;
                    const res = [];
                    for (let i = 0; i < list.length; i += 8) {
                        res.push(list.slice(i, i + 8));
                    }
                    return res;
                },
                checkProductScroll() {
                    const el = this.$refs.productSlider;
                    if (!el) return;
                    const w = el.clientWidth || 1;
                    this.currentCluster = Math.round(el.scrollLeft / w);
                },
                goToCluster(idx) {
                    const el = this.$refs.productSlider;
                    if (!el) return;
                    this.currentCluster = idx;
                    el.scrollTo({ left: idx * el.clientWidth, behavior: 'smooth' });
                },
                prevCluster() {
                    if (this.currentCluster > 0) {
                        this.goToCluster(this.currentCluster - 1);
                    }
                },
                nextCluster() {
                    if (this.currentCluster < this.clusters.length - 1) {
                        this.goToCluster(this.currentCluster + 1);
                    }
                },
                tanyaProduk(p) {
                    const pesan = 'Halo, saya ingin tanya ketersediaan ' + p.name + ' apakah stoknya masih ada?';
                    window.dispatchEvent(new CustomEvent('open-chat', { detail: { message: pesan } }));
                }
             }">

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="max-w-xl">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F2F3FF] border border-indigo-100 px-3 py-1 text-xs font-bold text-[#00652C]">
                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" /><path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" /></svg> Katalog Kebun Sayur
                </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Sayur Segar Panen Hari Ini</h2>
                <p class="mt-2 text-sm text-slate-600">Stok riil dan harga selalu akurat dari sistem kasir. Klik tombol chat untuk langsung bertanya ke Asisten AI.</p>
            </div>

            {{-- Kotak Pencarian Instan, Link Semua Produk, & Navigasi Panah --}}
            <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <div class="relative w-full sm:w-60">
                    <input id="cari-sayur" type="search" x-model="cari" @input="currentCluster = 0; $refs.productSlider && ($refs.productSlider.scrollLeft = 0)" placeholder="Cari bayam, selada..."
                           class="w-full rounded-xl border border-indigo-100 bg-white px-3.5 py-2 pl-9 text-xs focus:border-[#00652C] focus:outline-none shadow-2xs">
                    <svg viewBox="0 0 24 24" class="absolute left-3 top-2.5 size-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" />
                    </svg>
                </div>
                <a href="{{ route('catalog.index') }}" class="btn-primary !bg-[#00652C] hover:!bg-[#004d22] !text-xs !py-2 !px-4 whitespace-nowrap text-center shadow-xs">
                    Semua Sayur →
                </a>

                {{-- Tombol Navigasi Panah Slider Sayur (Menggeser per Himpunan 8 Sayur) --}}
                <div class="hidden sm:flex items-center gap-1.5 pl-1" x-show="clusters.length > 1">
                    <button type="button" @click="prevCluster()"
                            :disabled="currentCluster === 0"
                            :class="currentCluster === 0 ? 'opacity-40 cursor-not-allowed bg-white text-slate-400 border-indigo-100' : 'bg-white text-slate-800 border-indigo-200 hover:bg-[#F2F3FF] hover:text-[#00652C] shadow-xs active:scale-95'"
                            class="grid size-9 place-items-center rounded-full border transition-all"
                            aria-label="Geser ke 8 sayur sebelumnya">
                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <button type="button" @click="nextCluster()"
                            :disabled="currentCluster >= clusters.length - 1"
                            :class="currentCluster >= clusters.length - 1 ? 'opacity-40 cursor-not-allowed bg-white text-slate-400 border-indigo-100' : 'bg-white text-slate-800 border-indigo-200 hover:bg-[#F2F3FF] hover:text-[#00652C] shadow-xs active:scale-95'"
                            class="grid size-9 place-items-center rounded-full border transition-all"
                            aria-label="Geser ke 8 sayur berikutnya">
                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Filter Kategori Pills --}}
        <div class="mt-6 flex flex-wrap items-center gap-2">
            <button type="button" @click="kategori = 'semua'; currentCluster = 0; $refs.productSlider && ($refs.productSlider.scrollLeft = 0)"
                    :class="kategori === 'semua' ? 'bg-[#00652C] text-white shadow-xs' : 'bg-white border border-indigo-100/80 text-slate-700 hover:bg-[#F2F3FF] hover:text-[#00652C]'"
                    class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors duration-150">
                Semua Kategori ({{ count($semuaProduk) }})
            </button>
            @foreach ($kategoriList as $k)
                <button type="button" @click="kategori = '{{ $k }}'; currentCluster = 0; $refs.productSlider && ($refs.productSlider.scrollLeft = 0)"
                        :class="kategori === '{{ $k }}' ? 'bg-[#00652C] text-white shadow-xs' : 'bg-white border border-indigo-100/80 text-slate-700 hover:bg-[#F2F3FF] hover:text-[#00652C]'"
                        class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors duration-150">
                    {{ $k }}
                </button>
            @endforeach
        </div>

        {{-- Carousel Slider Produk Sayur (1 Slide = 8 Kartu: 2 Baris x 4 Kolom) --}}
        <div class="mt-8 relative">
            <div x-ref="productSlider" @scroll.passive="checkProductScroll()"
                 style="scroll-snap-type: x mandatory;"
                 class="flex w-full items-start overflow-x-auto pb-4 scroll-smooth no-scrollbar gap-6">
                <template x-for="(cluster, cIdx) in clusters" :key="cIdx">
                    <div style="scroll-snap-align: start; scroll-snap-stop: always;"
                         class="w-full min-w-full max-w-full shrink-0 basis-full snap-start grid grid-cols-2 md:grid-cols-4 content-start auto-rows-max gap-4 sm:gap-5 px-1">
                        <template x-for="p in cluster" :key="p.id">
                            <article class="card kartu-poles group flex flex-col min-w-0 overflow-hidden border border-indigo-100/80 bg-white hover:border-[#00652C]/40 transition-all duration-200 hover:-translate-y-1">
                                {{-- Foto Sayur --}}
                                <div class="relative h-36 sm:h-44 w-full overflow-hidden bg-slate-100">
                                    <img :src="p.image_url"
                                         :alt="'Foto sayur ' + p.name"
                                         loading="lazy"
                                         class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">

                                    <div class="absolute inset-0 bg-gradient-to-t from-black/35 via-transparent to-transparent pointer-events-none"></div>

                                    <span class="absolute top-2.5 left-2.5 rounded-md bg-white/95 px-2 py-0.5 text-[10px] font-bold text-slate-900 shadow-xs backdrop-blur-xs"
                                          x-text="p.category"></span>

                                    <span class="absolute top-2.5 right-2.5 rounded-md px-2 py-0.5 text-[10px] font-bold shadow-xs backdrop-blur-xs"
                                          :class="p.status === 'habis' ? 'bg-rose-100 text-rose-800' : (p.status === 'menipis' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900')"
                                          x-text="p.status === 'habis' ? 'Habis' : (p.status === 'menipis' ? 'Stok Menipis' : 'Stok Tersedia')">
                                    </span>
                                </div>

                                {{-- Konten Kartu --}}
                                <div class="flex flex-1 flex-col p-3.5 sm:p-4">
                                    <div class="flex items-start justify-between gap-1.5">
                                        <div class="min-w-0 flex-1">
                                            <h3 class="font-bold text-slate-900 text-sm sm:text-base truncate" :title="p.name" x-text="p.name"></h3>
                                        </div>
                                        <span class="chip shrink-0 !text-[10px] !px-2 !py-0.5"
                                              x-text="(p.stock % 1 === 0 ? parseInt(p.stock) : p.stock) + ' ' + p.unit"></span>
                                    </div>

                                    <div class="mt-2.5 flex items-baseline justify-between">
                                        <div>
                                            <p class="text-base sm:text-lg font-extrabold text-[#00652C]">
                                                <template x-if="p.unit === 'gram'">
                                                    <span x-text="'Rp' + Math.round(Number(p.price) * 100).toLocaleString('id-ID') + ' / 100g'"></span>
                                                </template>
                                                <template x-if="p.unit !== 'gram'">
                                                    <span x-text="'Rp' + Number(p.price).toLocaleString('id-ID') + ' / ' + p.unit"></span>
                                                </template>
                                            </p>
                                        </div>
                                        <span class="text-[11px] text-slate-400 font-mono" x-text="p.sku"></span>
                                    </div>

                                    {{-- Tombol Keranjang Belanja --}}
                                    <div class="mt-3.5 pt-2.5 border-t border-slate-100 mt-auto space-y-1.5">
                                        <template x-if="p.status === 'habis' || Number(p.stock) <= 0">
                                            <button type="button" disabled
                                                    class="w-full rounded-xl bg-gray-100 py-2 text-center text-xs font-semibold text-gray-400 cursor-not-allowed">
                                                Stok Habis Panen
                                            </button>
                                        </template>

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

                                        <button type="button" @click="tanyaProduk(p)"
                                                class="w-full text-center text-[11px] font-medium text-[#00652C] hover:text-[#004d22] hover:underline pt-0.5">
                                            Tanya sayur ini di chat <svg class="inline size-3.5 -mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /></svg>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Dot Indicator Navigasi Halaman Sayur --}}
            <div class="flex items-center justify-center gap-2 mt-4" x-show="clusters.length > 1">
                <template x-for="(c, i) in clusters" :key="i">
                    <button type="button" @click="goToCluster(i)"
                            class="h-2 rounded-full transition-all duration-300"
                            :class="currentCluster === i ? 'w-8 bg-[#00652C]' : 'w-2 bg-slate-300 hover:bg-slate-400'"
                            :aria-label="'Buka kumpulan sayur ' + (i + 1)"></button>
                </template>
            </div>
        </div>
    </section>

    {{-- 3. SECTION GALLERY & VIDEO MULTIMEDIA INTERAKTIF --}}
    @php
        $galleriesPayload = ($featuredGalleries ?? collect())->values()->map(function ($g) {
            return [
                'type' => $g->type,
                'source_type' => $g->source_type,
                'platform' => $g->getBadgeLabel(),
                'title' => $g->title,
                'desc' => $g->description ?? '',
                'badge' => $g->getBadgeLabel(),
                'color' => $g->getBadgeColor(),
                'url' => $g->video_url,
                'instagram_url' => $g->getInstagramPermalink(),
                'embed_url' => $g->getEmbedUrl(),
                'media_url' => $g->getMediaUrl(),
                'thumb' => $g->getThumbnailUrl(),
                'date' => $g->created_at ? $g->created_at->translatedFormat('d M Y') : null,
            ];
        });
    @endphp
    <section id="gallery" class="border-t border-indigo-100/60 bg-white py-16 sm:py-20 scroll-mt-20"
             x-data="{
                activeVideo: null,
                items: {{ $galleriesPayload->toJson() }},
                openMedia(item) {
                    this.activeVideo = item;
                    if (item.source_type === 'instagram') {
                        this.$nextTick(() => {
                            if (window.instgrm) {
                                window.instgrm.Embeds.process();
                            } else {
                                const s = document.createElement('script');
                                s.src = 'https://www.instagram.com/embed.js';
                                s.async = true;
                                s.onload = () => {
                                    if (window.instgrm) window.instgrm.Embeds.process();
                                };
                                document.head.appendChild(s);
                            }
                        });
                    }
                },
                canScrollLeft: false,
                canScrollRight: true,
                checkScroll() {
                    const el = this.$refs.gallerySlider;
                    if (!el) return;
                    this.canScrollLeft = el.scrollLeft > 15;
                    this.canScrollRight = el.scrollLeft < (el.scrollWidth - el.clientWidth - 15);
                },
                scroll(amount) {
                    this.$refs.gallerySlider.scrollBy({ left: amount, behavior: 'smooth' });
                }
             }">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            {{-- Header Section Galeri --}}
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-widest text-[#00652C]">
                        TRANSPARANSI DARI BENIH HINGGA MEJA
                    </span>
                    <h2 class="mt-2 text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
                        Galeri Hidroponik &amp; Aktivitas Kebun
                    </h2>
                </div>

                <div class="flex items-center gap-4 self-start md:self-auto">
                    <a href="{{ route('galleries.index') }}" class="text-sm font-bold text-[#00652C] hover:text-[#004d22] hover:underline flex items-center gap-1.5 transition-colors">
                        <span>Lihat Seluruh Galeri &amp; Dokumentasi</span>
                        <span aria-hidden="true">→</span>
                    </a>

                    {{-- Tombol Navigasi Desktop Panah Kiri & Kanan --}}
                    <div class="hidden sm:flex items-center gap-2">
                        <button type="button" @click="scroll(-380)"
                                :disabled="!canScrollLeft"
                                :class="!canScrollLeft ? 'opacity-40 cursor-not-allowed bg-white text-slate-400 border-indigo-100' : 'bg-white text-slate-800 border-indigo-200 hover:bg-[#F2F3FF] hover:text-[#00652C] shadow-xs active:scale-95'"
                                class="grid size-10 place-items-center rounded-full border transition-all"
                                aria-label="Geser galeri ke kiri">
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                        </button>
                        <button type="button" @click="scroll(380)"
                                :disabled="!canScrollRight"
                                :class="!canScrollRight ? 'opacity-40 cursor-not-allowed bg-white text-slate-400 border-indigo-100' : 'bg-white text-slate-800 border-indigo-200 hover:bg-[#F2F3FF] hover:text-[#00652C] shadow-xs active:scale-95'"
                                class="grid size-10 place-items-center rounded-full border transition-all"
                                aria-label="Geser galeri ke kanan">
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Slider Carousel Horizontal --}}
            <div class="mt-8 relative">
                <div x-ref="gallerySlider" @scroll.passive="checkScroll()"
                     class="flex gap-5 overflow-x-auto pb-4 snap-x snap-mandatory scroll-smooth no-scrollbar">
                    <template x-for="(item, idx) in items" :key="idx">
                        <div @click="openMedia(item)"
                             class="kartu-poles shrink-0 w-[82vw] sm:w-[360px] md:w-[380px] h-[380px] sm:h-[420px] snap-start group relative rounded-3xl overflow-hidden cursor-pointer shadow-sm transition-all duration-300">

                            {{-- Gambar Latar Penuh --}}
                            <img :src="item.thumb" :alt="item.title"
                                 loading="lazy"
                                 class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105">

                            {{-- Gradient Overlay Gelap dari Bawah ke Atas --}}
                            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-black/10 transition-opacity group-hover:opacity-95"></div>

                            {{-- Badge Platform (Instagram / YouTube / TikTok / Foto Kebun) --}}
                            <div class="absolute top-5 left-5 z-10">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 text-[11px] font-extrabold tracking-wide text-white uppercase shadow-md"
                                      :class="item.color"
                                      x-text="item.badge"></span>
                            </div>

                            {{-- Icon Play di Tengah jika Video --}}
                            <template x-if="item.type === 'video'">
                                <div class="absolute inset-0 m-auto size-14 rounded-full bg-white/90 backdrop-blur-xs text-[#00652C] flex items-center justify-center shadow-2xl group-hover:scale-110 group-hover:bg-[#00652C] group-hover:text-white transition-all z-10 pointer-events-none">
                                    <svg viewBox="0 0 24 24" class="size-7 ml-0.5 fill-current" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                </div>
                            </template>

                            {{-- Teks & Informasi di Bagian Bawah Kartu --}}
                            <div class="absolute inset-x-0 bottom-0 p-6 sm:p-7 z-10 flex flex-col justify-end space-y-2">
                                <h3 class="text-lg sm:text-xl font-extrabold text-white leading-snug drop-shadow-sm group-hover:text-emerald-200 transition-colors"
                                    x-text="item.title"></h3>
                                <p class="text-xs sm:text-sm text-slate-200 leading-relaxed font-normal line-clamp-2 drop-shadow-xs"
                                    x-text="item.desc"></p>

                                <div class="pt-2 flex items-center justify-between text-xs text-emerald-300 font-semibold">
                                    <span class="flex items-center gap-1 group-hover:translate-x-1 transition-transform">
                                        <span>Lihat detail &amp; dokumentasi</span>
                                        <span>→</span>
                                    </span>
                                    <span class="text-[11px] text-white/80 font-medium" x-text="item.date ? item.date : 'Wonocolo, SBY'"></span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Hint Geser di Layar HP --}}
                <p class="sm:hidden mt-3 text-center text-xs text-slate-500 font-medium">
                    <svg class="inline size-3.5 -mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="m12 5 7 7-7 7" /></svg> Geser kartu ke samping untuk melihat fasilitas lainnya
                </p>
            </div>

            {{-- Modal Popup Universal Video & Foto Viewer (LANGSUNG PLAY) --}}
            <div x-show="activeVideo" x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 backdrop-blur-xs p-4"
                 @keydown.escape.window="activeVideo = null">
                <div class="relative w-full max-w-3xl rounded-2xl bg-white p-5 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto"
                     @click.outside="activeVideo = null">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="text-[10px] font-bold uppercase rounded-md px-2 py-0.5 inline-block"
                                  :class="activeVideo ? activeVideo.color : 'text-brand-600'"
                                  x-text="activeVideo ? activeVideo.platform : ''"></span>
                            <h4 class="font-extrabold text-brand-950 text-base sm:text-lg mt-1" x-text="activeVideo ? activeVideo.title : ''"></h4>
                        </div>
                        <button type="button" @click="activeVideo = null"
                                class="rounded-lg p-1.5 text-brand-400 hover:bg-brand-50 hover:text-brand-900 text-lg leading-none">
                            ✕
                        </button>
                    </div>

                    {{-- Container Media --}}
                    <div>
                        {{-- Khusus Instagram: Embed Resmi Meta via embed.js (Bebas Blokir Firefox) --}}
                        <template x-if="activeVideo && activeVideo.type === 'video' && activeVideo.source_type === 'instagram'">
                            <div class="space-y-3">
                                <div class="w-full flex justify-center py-2 bg-brand-50/50 rounded-xl overflow-y-auto max-h-[65vh]">
                                    <blockquote class="instagram-media w-full"
                                                :data-instgrm-permalink="activeVideo.instagram_url || activeVideo.url"
                                                data-instgrm-version="14"
                                                style="max-width:540px; min-width:326px; width:100%; margin: 0 auto; border-radius: 12px; background: white;">
                                    </blockquote>
                                </div>
                                <div class="text-center">
                                    <a :href="activeVideo.instagram_url || activeVideo.url" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-700 hover:text-brand-950 hover:underline">
                                        <span>Buka langsung di Instagram</span>
                                        <span>↗</span>
                                    </a>
                                </div>
                            </div>
                        </template>

                        {{-- Jika Video YouTube / TikTok (Embed Iframe) --}}
                        <template x-if="activeVideo && activeVideo.type === 'video' && activeVideo.source_type !== 'instagram' && activeVideo.embed_url">
                            <div class="aspect-video w-full rounded-xl overflow-hidden bg-black shadow-inner">
                                <iframe :src="activeVideo ? activeVideo.embed_url : ''"
                                        class="w-full h-full border-0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                        allowfullscreen></iframe>
                            </div>
                        </template>

                        {{-- Jika Video File Lokal MP4 --}}
                        <template x-if="activeVideo && activeVideo.type === 'video' && activeVideo.source_type === 'file_video' && activeVideo.media_url">
                            <div class="aspect-video w-full rounded-xl overflow-hidden bg-black">
                                <video :src="activeVideo ? activeVideo.media_url : ''" controls autoplay class="w-full h-full object-contain"></video>
                            </div>
                        </template>

                        {{-- Jika Foto --}}
                        <template x-if="activeVideo && activeVideo.type === 'foto'">
                            <div class="rounded-xl overflow-hidden bg-brand-50 max-h-[60vh] flex items-center justify-center">
                                <img :src="activeVideo ? (activeVideo.media_url || activeVideo.thumb) : ''"
                                     :alt="activeVideo ? activeVideo.title : ''"
                                     class="max-h-[60vh] w-auto max-w-full object-contain rounded-lg">
                            </div>
                        </template>
                    </div>

                    <div x-show="activeVideo && activeVideo.desc" class="rounded-xl bg-brand-50/70 p-3 text-xs text-brand-900/80 leading-relaxed">
                        <p x-text="activeVideo ? activeVideo.desc : ''"></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION ARTIKEL & EDUKASI KEBUN --}}
    @if (!empty($articles) && count($articles) > 0)
        <section id="articles" class="border-t border-indigo-100/60 bg-[#FAF8FF] py-16 sm:py-20 scroll-mt-20"
                 x-data="{
                    canScrollLeft: false,
                    canScrollRight: true,
                    init() {
                        this.$nextTick(() => this.checkScroll());
                    },
                    checkScroll() {
                        const el = this.$refs.articleSlider;
                        if (!el) return;
                        this.canScrollLeft = el.scrollLeft > 15;
                        this.canScrollRight = el.scrollLeft < (el.scrollWidth - el.clientWidth - 15);
                    },
                    scroll(amount) {
                        this.$refs.articleSlider.scrollBy({ left: amount, behavior: 'smooth' });
                    }
                 }">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                    <div>
                        <span class="text-xs font-extrabold uppercase tracking-widest text-[#00652C]">
                            POJOK EDUKASI &amp; KOMUNITAS
                        </span>
                        <h2 class="mt-2 text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
                            Tips Sayur, Nutrisi &amp; Media Kebun
                        </h2>
                        <p class="mt-2 text-sm text-slate-600 max-w-2xl font-normal">
                            Pelajari cara mengolah sayuran hidroponik dan ikuti update panen live harian kami.
                        </p>
                    </div>

                    {{-- Link Lihat Semua Artikel & Navigasi Panah --}}
                    <div class="flex items-center gap-4 self-start md:self-auto shrink-0">
                        <a href="{{ route('articles.index') }}"
                           class="text-sm font-bold text-[#00652C] hover:text-[#004d22] hover:underline flex items-center gap-1.5 transition-colors">
                            <span>Lihat Semua Artikel</span>
                            <span aria-hidden="true">→</span>
                        </a>

                        {{-- Tombol Navigasi Desktop Panah Kiri & Kanan --}}
                        <div class="hidden sm:flex items-center gap-2">
                            <button type="button" @click="scroll(-400)"
                                    :disabled="!canScrollLeft"
                                    :class="!canScrollLeft ? 'opacity-40 cursor-not-allowed bg-white text-slate-400 border-indigo-100' : 'bg-white text-slate-800 border-indigo-200 hover:bg-[#F2F3FF] hover:text-[#00652C] shadow-xs active:scale-95'"
                                    class="grid size-10 place-items-center rounded-full border transition-all"
                                    aria-label="Geser artikel ke kiri">
                                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                            </button>
                            <button type="button" @click="scroll(400)"
                                    :disabled="!canScrollRight"
                                    :class="!canScrollRight ? 'opacity-40 cursor-not-allowed bg-white text-slate-400 border-indigo-100' : 'bg-white text-slate-800 border-indigo-200 hover:bg-[#F2F3FF] hover:text-[#00652C] shadow-xs active:scale-95'"
                                    class="grid size-10 place-items-center rounded-full border transition-all"
                                    aria-label="Geser artikel ke kanan">
                                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Horizontal Carousel Slider Artikel --}}
                <div class="relative">
                    <div x-ref="articleSlider" @scroll.passive="checkScroll()"
                         class="flex gap-6 overflow-x-auto pb-4 snap-x snap-mandatory scroll-smooth no-scrollbar">
                        @foreach ($articles as $art)
                            <article class="kartu-poles shrink-0 w-[84vw] sm:w-[380px] md:w-[400px] snap-start rounded-3xl border border-indigo-100/80 bg-white p-5 sm:p-6 shadow-xs transition-all duration-300 flex flex-col justify-between group">
                                <div>
                                    {{-- Thumbnail Foto dengan Badge Kategori Mengambang --}}
                                    <a href="{{ route('articles.show', $art->slug) }}" class="block relative aspect-[16/10] w-full rounded-2xl bg-slate-100 overflow-hidden">
                                        <img src="{{ $art->imageUrl() }}" alt="{{ $art->title }}"
                                             loading="lazy"
                                             class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-500">

                                        {{-- Pill Kategori di Atas Kiri Gambar --}}
                                        <span class="absolute top-3 left-3 rounded-xl bg-white/95 backdrop-blur-md px-3 py-1 text-[11px] font-extrabold text-slate-800 shadow-sm border border-slate-200/50">
                                            {{ $art->category }}
                                        </span>
                                    </a>

                                    <div class="mt-5 space-y-2">
                                        <p class="text-xs text-slate-400 font-medium">
                                            Dipublikasikan {{ $art->published_at ? $art->published_at->diffForHumans() : 'baru saja' }}
                                        </p>
                                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900 group-hover:text-[#00652C] transition-colors leading-snug">
                                            <a href="{{ route('articles.show', $art->slug) }}">
                                                {{ $art->title }}
                                            </a>
                                        </h3>
                                        <p class="text-xs sm:text-[13px] text-slate-500 line-clamp-3 leading-relaxed font-normal">
                                            {{ $art->excerpt }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-6 pt-4 border-t border-slate-100">
                                    <a href="{{ route('articles.show', $art->slug) }}"
                                       class="text-xs sm:text-sm font-bold text-[#00652C] group-hover:underline inline-flex items-center gap-1.5 transition-colors">
                                        <span>Baca Selengkapnya</span>
                                        <span class="group-hover:translate-x-1 transition-transform" aria-hidden="true">&gt;</span>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Hint Geser di HP --}}
                    <p class="sm:hidden mt-2 text-center text-xs text-slate-500 font-medium">
                        <svg class="inline size-3.5 -mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="m12 5 7 7-7 7" /></svg> Geser artikel ke samping untuk membaca tips lainnya
                    </p>
                </div>
            </div>
        </section>
    @endif

    {{-- 4. SECTION TENTANG KAMI & LOKASI KEBUN --}}
    <section id="tentang" class="border-t border-indigo-100/60 bg-white py-16 sm:py-20 scroll-mt-20">
        <div class="mx-auto max-w-6xl px-4">
            <div class="grid gap-12 lg:grid-cols-2 items-center">
                <div x-data="{ shown: false }" x-intersect.once="shown = true">
                    <div :class="shown && 'reveal-in'" class="reveal">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F2F3FF] border border-indigo-100 px-3 py-1 text-xs font-bold text-[#00652C]"><svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" /><path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" /></svg> Tentang PT. Kebun Sayur Surabaya</span>
                        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                            Pelopor Sayuran Hidroponik Segar &amp; Layanan AI di Surabaya
                        </h2>
                        <p class="mt-4 text-sm leading-relaxed text-slate-600">
                            Berdiri di Wonocolo, Surabaya, kami berdedikasi menyediakan sayuran sehat panen setiap hari untuk keluarga, restoran, dan katering di Surabaya. Seluruh tanaman kami dibudidayakan secara modern dengan nutrisi air terukur dan tanpa pestisida kimia sintetis.
                        </p>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">
                            Kami memadukan keramahan perkebunan lokal dengan teknologi mutakhir: Asisten AI siap membantu Anda mengecek stok real-time langsung dari mesin kasir kebun kapan pun Anda membutuhkannya.
                        </p>

                        <div class="mt-8 grid grid-cols-2 gap-4">
                            <div class="rounded-2xl border border-indigo-100/80 bg-white p-5 shadow-xs">
                                <p class="text-3xl font-extrabold text-[#00652C]">100%</p>
                                <p class="mt-1 text-xs font-bold text-slate-900">Bebas Pestisida Berbahaya</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Higienis, aman untuk bayi &amp; lansia.</p>
                            </div>
                            <div class="rounded-2xl border border-indigo-100/80 bg-white p-5 shadow-xs">
                                <p class="text-3xl font-extrabold text-[#00652C]">06.00</p>
                                <p class="mt-1 text-xs font-bold text-slate-900">Waktu Panen Pagi Harian</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Daun tetap renyah saat tiba di rumah.</p>
                            </div>
                        </div>

                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <a href="#produk" class="btn-primary btn-utama !bg-[#00652C] hover:!bg-[#004d22] !px-5 !py-2.5 text-xs shadow-xs">Pesan Sayur Sekarang</a>
                            <a href="{{ \App\Models\PaymentSetting::current()->companyProfileUrl() }}" download
                               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white hover:bg-[#F2F3FF] px-5 py-2.5 text-xs font-bold text-slate-800 shadow-2xs transition-colors">
                                <span>Unduh Company Profile (PDF)</span>
                                <span>↓</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Detail Lokasi & Kontak --}}
                <div class="rounded-3xl border border-indigo-100/80 bg-white p-7 shadow-xs space-y-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#00652C]">Kunjungi Kebun Kami</span>
                        <h3 class="mt-1 text-xl font-bold text-slate-900">Lokasi Kebun Fisik &amp; Kasir</h3>
                        <p class="mt-1 text-xs text-slate-500">Buka Senin–Sabtu bagi pelanggan yang ingin memilih langsung di instalasi hidroponik.</p>
                    </div>

                    <div class="space-y-4 text-xs text-slate-800">
                        <div class="flex items-start gap-3 bg-[#F2F3FF] p-3.5 rounded-2xl border border-indigo-100/60 shadow-2xs">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-[#00652C] font-bold text-sm shadow-2xs"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" /></svg></span>
                            <div>
                                <strong class="block text-sm text-slate-900">Alamat Kebun:</strong>
                                <p class="mt-0.5 text-slate-600 leading-relaxed">Jl. Injoko Gayung Kebonsari No. 10A, Kec. Wonocolo, Kota Surabaya, Jawa Timur 60235</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 bg-[#F2F3FF] p-3.5 rounded-2xl border border-indigo-100/60 shadow-2xs">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-[#00652C] font-bold text-sm shadow-2xs"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" /></svg></span>
                            <div>
                                <strong class="block text-sm text-slate-900">Jam Operasional Kasir:</strong>
                                <p class="mt-0.5 text-slate-600">Senin – Sabtu : 07.00 – 17.00 WIB (Hari Minggu libur)</p>
                                <p class="mt-0.5 text-[11px] text-[#00652C] font-semibold"><svg class="inline size-3.5 -mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5" cy="18" r="3" /><circle cx="19" cy="18" r="3" /><path d="M12 18V9l4-4h4" /><path d="M9 18l4-9" /></svg> Pengiriman Kurir Kebun: 05.00 – 10.00 WIB</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 bg-[#F2F3FF] p-3.5 rounded-2xl border border-indigo-100/60 shadow-2xs">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-[#00652C] font-bold text-sm shadow-2xs"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2" /><path d="M2 10h20" /></svg></span>
                            <div>
                                <strong class="block text-sm text-slate-900">Metode Pembayaran:</strong>
                                <p class="mt-0.5 text-slate-600">QRIS Semua Bank &amp; E-Wallet, Transfer Bank, Tunai / COD di tempat.</p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <a href="{{ $setting->maps_directions_url ?: 'https://maps.app.goo.gl/pEGtUowDX9Q9esci7' }}" target="_blank" rel="noopener noreferrer"
                           class="w-full !text-xs !py-3 flex items-center justify-center gap-2 rounded-xl bg-[#F2F3FF] hover:bg-white border border-indigo-100/80 text-[#00652C] font-bold shadow-2xs transition-all">
                            <span>Petunjuk Arah Google Maps</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Embed Google Maps --}}
            <div class="mt-10 overflow-hidden rounded-2xl border border-indigo-100/80 shadow-xs bg-white">
                <iframe
                    src="{{ $setting->maps_embed_url ?: 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d247.95!2d112.7278!3d-7.3376!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd7f9e2d1f1a1a1%3A0x0!2sJl.%20Injoko%20Gayung%20Kebonsari%2C%20Wonocolo%2C%20Surabaya!5e0!3m2!1sid!2sid!4v1699999999999!5m2!1sid!2sid' }}"
                    width="100%"
                    height="300"
                    style="border:0;"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    title="Lokasi Kebun Sayur Surabaya di Google Maps"
                    class="w-full">
                </iframe>
                <div class="flex items-center justify-between gap-3 border-t border-indigo-100/60 bg-white px-4 py-3">
                    <p class="text-xs text-slate-500"><svg class="inline size-3.5 -mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" /></svg> Jl. Injoko Gayung Kebonsari No. 10A, Wonocolo, Surabaya</p>
                    <a href="{{ $setting->maps_directions_url ?: 'https://maps.app.goo.gl/pEGtUowDX9Q9esci7' }}" target="_blank" rel="noopener noreferrer"
                       class="shrink-0 text-xs font-semibold text-[#00652C] hover:underline">
                        Buka di Maps &rarr;
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. SECTION FAQ ACCORDION --}}
    <section class="faq-poles border-t border-indigo-100/60 bg-[#FAF8FF] py-16 sm:py-20"
             x-data="{
                aktif: 1,
                toggle(id) {
                    this.aktif = this.aktif === id ? null : id;
                }
             }">
        <div class="mx-auto max-w-4xl px-4">
            <div class="text-center" x-data="{ shown: false }" x-intersect.once="shown = true">
                <div :class="shown && 'reveal-in'" class="reveal">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F2F3FF] border border-indigo-100 px-3 py-1 text-xs font-bold text-[#00652C]"><svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" /><path d="M12 17h.01" /></svg> Tanya Jawab</span>
                    <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Pertanyaan yang Sering Diajukan</h2>
                    <p class="mt-2 text-sm text-slate-600">Informasi praktis seputar pemesanan, jadwal panen, pengiriman, dan pembayaran sayur hidroponik.</p>
                </div>
            </div>

            <div class="mt-10 space-y-3">
                {{-- FAQ 1 --}}
                <div class="card overflow-hidden border border-indigo-100/80 bg-white shadow-xs">
                    <button type="button" @click="toggle(1)"
                            class="flex w-full items-center justify-between p-4 text-left font-bold transition-colors"
                            :class="aktif === 1 ? 'text-[#00652C] bg-[#F2F3FF]/40' : 'text-slate-900 hover:bg-[#F2F3FF]/30'">
                        <span class="text-sm">Bagaimana cara memesan sayur di Kebun Sayur Surabaya?</span>
                        <svg viewBox="0 0 24 24" class="size-4 shrink-0 transition-transform duration-200"
                             :class="aktif === 1 ? 'rotate-180 text-[#00652C]' : 'text-slate-400'" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                    <div class="accordion-collapse" :class="aktif === 1 && 'is-open'">
                        <div class="accordion-content px-4 pb-4 text-xs leading-relaxed text-slate-600">
                            Pilih sayuran di katalog produk, tentukan jumlah atau gramasi, lalu selesaikan pemesanan tanpa perlu bayar di awal. Anda juga dapat langsung bertanya atau memesan melalui Asisten AI via obrolan chat. Pesanan akan segera dicek dan dipanenkan oleh petugas kebun.
                        </div>
                    </div>
                </div>

                {{-- FAQ 2 --}}
                <div class="card overflow-hidden border border-indigo-100/80 bg-white shadow-xs">
                    <button type="button" @click="toggle(2)"
                            class="flex w-full items-center justify-between p-4 text-left font-bold transition-colors"
                            :class="aktif === 2 ? 'text-[#00652C] bg-[#F2F3FF]/40' : 'text-slate-900 hover:bg-[#F2F3FF]/30'">
                        <span class="text-sm">Kapan jam operasional kebun dan kapan sayur dipanen?</span>
                        <svg viewBox="0 0 24 24" class="size-4 shrink-0 transition-transform duration-200"
                             :class="aktif === 2 ? 'rotate-180 text-[#00652C]' : 'text-slate-400'" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                    <div class="accordion-collapse" :class="aktif === 2 && 'is-open'">
                        <div class="accordion-content px-4 pb-4 text-xs leading-relaxed text-slate-600">
                            Kebun dan kasir kami buka setiap <strong>Senin – Sabtu pukul 07.00 – 17.00 WIB</strong> (Hari Minggu libur). Seluruh sayuran dipanen segar subuh setiap hari pukul <strong>05.00 – 06.00 WIB</strong> untuk memastikan kerenyahan maksimal saat tiba di rumah Anda.
                        </div>
                    </div>
                </div>

                {{-- FAQ 3 --}}
                <div class="card overflow-hidden border border-indigo-100/80 bg-white shadow-xs">
                    <button type="button" @click="toggle(3)"
                            class="flex w-full items-center justify-between p-4 text-left font-bold transition-colors"
                            :class="aktif === 3 ? 'text-[#00652C] bg-[#F2F3FF]/40' : 'text-slate-900 hover:bg-[#F2F3FF]/30'">
                        <span class="text-sm">Mengapa pembayaran dilakukan setelah sayur selesai ditimbang riil?</span>
                        <svg viewBox="0 0 24 24" class="size-4 shrink-0 transition-transform duration-200"
                             :class="aktif === 3 ? 'rotate-180 text-[#00652C]' : 'text-slate-400'" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                    <div class="accordion-collapse" :class="aktif === 3 && 'is-open'">
                        <div class="accordion-content px-4 pb-4 text-xs leading-relaxed text-slate-600">
                            Sayuran hidroponik memiliki bobot alami yang sedikit bervariasi setiap panen. Untuk mencegah pembeli rugi gramasi, petugas green house kami akan menimbang riil sayuran Anda dan mengirimkan foto timbangan beserta nota tagihan akurat via WhatsApp sebelum Anda membayar. 100% adil dan transparan.
                        </div>
                    </div>
                </div>

                {{-- FAQ 4 --}}
                <div class="card overflow-hidden border border-indigo-100/80 bg-white shadow-xs">
                    <button type="button" @click="toggle(4)"
                            class="flex w-full items-center justify-between p-4 text-left font-bold transition-colors"
                            :class="aktif === 4 ? 'text-[#00652C] bg-[#F2F3FF]/40' : 'text-slate-900 hover:bg-[#F2F3FF]/30'">
                        <span class="text-sm">Bagaimana metode pengiriman dan apakah melayani seluruh Surabaya?</span>
                        <svg viewBox="0 0 24 24" class="size-4 shrink-0 transition-transform duration-200"
                             :class="aktif === 4 ? 'rotate-180 text-[#00652C]' : 'text-slate-400'" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                    <div class="accordion-collapse" :class="aktif === 4 && 'is-open'">
                        <div class="accordion-content px-4 pb-4 text-xs leading-relaxed text-slate-600">
                            Kami melayani pengiriman kurir kebun ke seluruh wilayah Surabaya (Pusat, Barat, Timur, Selatan, Utara) dan wilayah Sidoarjo perbatasan mulai pukul <strong>05.00 – 10.00 WIB</strong>. Anda juga dapat memilih opsi <strong>Ambil Sendiri di Kebun (Pickup)</strong> langsung di Wonocolo Surabaya.
                        </div>
                    </div>
                </div>

                {{-- FAQ 5 --}}
                <div class="card overflow-hidden border border-indigo-100/80 bg-white shadow-xs">
                    <button type="button" @click="toggle(5)"
                            class="flex w-full items-center justify-between p-4 text-left font-bold transition-colors"
                            :class="aktif === 5 ? 'text-[#00652C] bg-[#F2F3FF]/40' : 'text-slate-900 hover:bg-[#F2F3FF]/30'">
                        <span class="text-sm">Metode pembayaran apa saja yang diterima?</span>
                        <svg viewBox="0 0 24 24" class="size-4 shrink-0 transition-transform duration-200"
                             :class="aktif === 5 ? 'rotate-180 text-[#00652C]' : 'text-slate-400'" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                    <div class="accordion-collapse" :class="aktif === 5 && 'is-open'">
                        <div class="accordion-content px-4 pb-4 text-xs leading-relaxed text-slate-600">
                            Kami menerima pembayaran non-tunai melalui <strong>QRIS (Semua Bank &amp; E-Wallet seperti GoPay, OVO, Dana)</strong>, <strong>Transfer Rekening Bank (BCA &amp; Mandiri)</strong>, serta <strong>Tunai / COD</strong> saat kurir tiba atau langsung di kasir kebun.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
