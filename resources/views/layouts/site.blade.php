@php
    $siteSetting = \App\Models\PaymentSetting::current();
    $siteLogo = $siteSetting->logoUrl();
    $isHome = request()->routeIs('landing');
    $isCatalog = request()->routeIs('catalog.*');
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PT. Kebun Sayur Surabaya')</title>
    <meta name="description" content="@yield('meta', 'Sayur segar dari Kebun Sayur Surabaya. Tanya stok, harga, dan jam buka 24/7 lewat Asisten AI kami.')">

    @if ($siteLogo)
        <link rel="icon" type="image/png" href="{{ $siteLogo }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23008236' stroke-width='2'><path d='M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z'/><path d='M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z'/></svg>">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <link href="https://fonts.bunny.net/css?family=fraunces:500,600,700&display=swap" rel="stylesheet">
    @include('partials.font-overrides', ['scope' => 'public'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Structured Data Schema.org LocalBusiness --}}
    <script type="application/ld+json">
    {
        "&#64;context": "https://schema.org",
        "&#64;type": "LocalBusiness",
        "name": "PT. Kebun Sayur Surabaya",
        "description": "Perkebunan sayuran hidroponik segar panen harian di Surabaya.",
        "telephone": "+6281234567890",
        "address": {
            "&#64;type": "PostalAddress",
            "streetAddress": "Jl. Injoko Gayung Kebonsari No. 10A",
            "addressLocality": "Wonocolo",
            "addressRegion": "Jawa Timur",
            "addressCountry": "ID"
        },
        "openingHours": "Mo-Fr 08:00-15:00",
        "priceRange": "Rp 4.500 - Rp 35.000"
    }
    </script>
</head>
<body class="tampilan-publik bg-[#FAF8FF] font-sans text-brand-950 antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-800 focus:px-4 focus:py-2 focus:text-white">
        Lewati ke konten utama
    </a>

    {{-- Topbar --}}
    <header x-data="{ mobileNav: false, tergulir: false }" @scroll.window="tergulir = window.scrollY > 8" :class="tergulir && 'header-tergulir'" class="sticky top-0 z-40 border-b border-indigo-100/70 bg-[#FAF8FF]/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8 py-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('landing') }}#home" class="flex items-center gap-2.5 group">
                    @if ($siteLogo)
                        <img src="{{ $siteLogo }}" alt="Logo" class="size-9.5 shrink-0 rounded-xl object-contain bg-white border border-indigo-100 p-1 shadow-xs group-hover:scale-105 transition-transform">
                    @else
                        <span class="grid size-9.5 place-items-center rounded-xl bg-[#00652C] text-white shadow-xs group-hover:bg-[#004d22] transition-colors" aria-hidden="true">
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" /><path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" />
                            </svg>
                        </span>
                    @endif
                    <div class="leading-tight">
                        <span class="block text-sm font-bold tracking-tight text-slate-900 group-hover:text-[#00652C] transition-colors">Kebun Sayur Surabaya</span>
                        <span class="block text-[11px] font-semibold text-[#00652C]">Pusat Hidroponik Segar &amp; Terpercaya</span>
                    </div>
                </a>

                {{-- Status Live Panen / Buka --}}
                <div class="hidden sm:flex items-center gap-2 rounded-full border border-emerald-200 bg-[#F2F3FF] px-2.5 py-1 text-xs font-semibold text-[#00652C]">
                    <span class="relative flex size-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-[#00652C]"></span>
                    </span>
                    <span>Buka {{ $siteSetting->operational_hours ?? 'Senin – Sabtu 07.00 – 17.00 WIB' }}</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                {{-- Menu Navigasi Desktop (Struktur Lama, Pewarnaan & Tipografi Figma) --}}
                <nav class="hidden items-center gap-1.5 text-xs font-semibold md:flex" aria-label="Navigasi utama">
                    <a href="{{ route('landing') }}#home"
                       class="rounded-xl px-3 py-1.5 transition-all {{ $isHome ? 'bg-[#F2F3FF] text-[#00652C] font-bold shadow-2xs' : 'text-slate-700 hover:bg-[#F2F3FF] hover:text-[#00652C]' }}">
                        Home
                    </a>
                    <a href="{{ route('catalog.index') }}"
                       class="rounded-xl px-3 py-1.5 transition-all {{ $isCatalog ? 'bg-[#F2F3FF] text-[#00652C] font-bold shadow-2xs' : 'text-slate-700 hover:bg-[#F2F3FF] hover:text-[#00652C]' }}">
                        Katalog Sayur
                    </a>

                    {{-- Dropdown Informasi --}}
                    <div class="relative" x-data="{ infoOpen: false }" @click.outside="infoOpen = false">
                        <button type="button" @click="infoOpen = !infoOpen"
                                class="inline-flex items-center gap-1 rounded-xl px-3 py-1.5 text-slate-700 hover:bg-[#F2F3FF] hover:text-[#00652C] transition-colors focus:outline-none">
                            <span>Informasi</span>
                            <svg viewBox="0 0 20 20" fill="currentColor"
                                 :class="infoOpen ? 'rotate-180' : ''"
                                 class="size-4 transition-transform duration-150 text-slate-500">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>

                        <div x-show="infoOpen" x-cloak
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-52 rounded-2xl border border-indigo-100/70 bg-white p-2 shadow-xl z-50 space-y-1 text-xs">
                            <a href="{{ route('galleries.index') }}" @click="infoOpen = false"
                               class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-slate-800 hover:bg-[#F2F3FF] hover:text-[#00652C] font-semibold transition-colors {{ request()->routeIs('galleries.*') ? 'bg-[#F2F3FF] text-[#00652C] font-bold' : '' }}">
                                <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5" /><rect x="2" y="6" width="14" height="12" rx="2" /></svg>
                                <span>Galeri &amp; Video</span>
                            </a>
                            <a href="{{ route('articles.index') }}" @click="infoOpen = false"
                               class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-slate-800 hover:bg-[#F2F3FF] hover:text-[#00652C] font-semibold transition-colors {{ request()->routeIs('articles.*') ? 'bg-[#F2F3FF] text-[#00652C] font-bold' : '' }}">
                                <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0V9" /><path d="M18 14h-8" /><path d="M15 18h-5" /><path d="M10 6h8v4h-8V6Z" /></svg>
                                <span>Artikel &amp; Edukasi</span>
                            </a>
                            <a href="{{ route('landing') }}#tentang" @click="infoOpen = false"
                               class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-slate-800 hover:bg-[#F2F3FF] hover:text-[#00652C] font-semibold transition-colors border-t border-slate-100 pt-2">
                                <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" /><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12" /></svg>
                                <span>Tentang Kami</span>
                            </a>
                        </div>
                    </div>
                </nav>

                {{-- Tombol Keranjang di Header --}}
                <button type="button" @click="$store.cart.toggle()"
                        class="relative flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white hover:bg-[#F2F3FF] px-3 py-1.5 text-xs font-semibold text-slate-800 transition-all shadow-2xs active:scale-95">
                    <svg viewBox="0 0 24 24" class="size-4 text-[#00652C]" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="8" cy="21" r="1"></circle>
                        <circle cx="19" cy="21" r="1"></circle>
                        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                    </svg>
                    <span class="hidden sm:inline">Keranjang</span>
                    <span x-show="$store.cart && $store.cart.count > 0" x-text="$store.cart.count"
                          class="rounded-full bg-[#00652C] px-1.5 py-0.2 text-[10px] font-extrabold text-white"></span>
                </button>

                {{-- Tombol hamburger navigasi mobile --}}
                <div class="flex items-center md:hidden">
                    <button type="button" @click="mobileNav = !mobileNav"
                            class="grid size-10 place-items-center rounded-xl border border-slate-200 text-slate-800 hover:bg-slate-50"
                            :aria-expanded="mobileNav.toString()" aria-label="Buka menu navigasi">
                        <svg x-show="!mobileNav" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg x-show="mobileNav" x-cloak viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M18 6 6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Panel navigasi mobile interaktif --}}
        <div x-show="mobileNav" x-cloak @click.outside="mobileNav = false"
             x-transition:enter="transition duration-150 ease-[var(--ease-expressive)]"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition duration-100 ease-[var(--ease-productive)]"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="border-t border-indigo-100/70 bg-[#FAF8FF] px-4 py-3 shadow-lg md:hidden">
            <nav class="flex flex-col space-y-1 text-xs font-semibold text-slate-800" aria-label="Navigasi mobile">
                <a href="{{ route('landing') }}#home" @click="mobileNav = false" class="rounded-lg px-3 py-2 hover:bg-[#F2F3FF] {{ $isHome ? 'bg-[#F2F3FF] text-brand-700 font-bold' : '' }}">Home</a>
                <a href="{{ route('catalog.index') }}" @click="mobileNav = false" class="rounded-lg px-3 py-2 hover:bg-[#F2F3FF] {{ $isCatalog ? 'bg-[#F2F3FF] text-brand-700 font-bold' : '' }}">Katalog Sayur</a>
                <a href="{{ route('galleries.index') }}" @click="mobileNav = false" class="rounded-lg px-3 py-2 hover:bg-[#F2F3FF] flex items-center justify-between">
                    <span>Galeri &amp; Video</span>
                    <svg viewBox="0 0 24 24" class="size-3.5 text-brand-600" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5" /><rect x="2" y="6" width="14" height="12" rx="2" /></svg>
                </a>
                <a href="{{ route('articles.index') }}" @click="mobileNav = false" class="rounded-lg px-3 py-2 hover:bg-[#F2F3FF] flex items-center justify-between">
                    <span>Artikel &amp; Edukasi</span>
                    <svg viewBox="0 0 24 24" class="size-3.5 text-brand-600" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0V9" /><path d="M18 14h-8" /><path d="M15 18h-5" /><path d="M10 6h8v4h-8V6Z" /></svg>
                </a>
                <a href="{{ route('landing') }}#tentang" @click="mobileNav = false" class="rounded-lg px-3 py-2 hover:bg-[#F2F3FF] flex items-center justify-between border-t border-slate-100 pt-2">
                    <span>Tentang Kami</span>
                    <svg viewBox="0 0 24 24" class="size-3.5 text-brand-600" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" /><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12" /></svg>
                </a>
            </nav>
        </div>
    </header>

    <main id="main">
        @yield('content')
    </main>

    <footer class="mt-24 border-t border-brand-800 bg-brand-900 text-brand-100">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <div class="flex items-center gap-2">
                    @if ($siteLogo)
                        <img src="{{ $siteLogo }}" alt="Logo" class="size-8 shrink-0 rounded-lg object-contain bg-white p-0.5 shadow-xs">
                    @else
                        <span class="grid size-8 place-items-center rounded-lg bg-[#00652C] text-white" aria-hidden="true">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" /><path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" />
                            </svg>
                        </span>
                    @endif
                    <p class="font-extrabold text-white">Kebun Sayur Surabaya</p>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-brand-100/75">
                    Perkebunan hidroponik bersih &amp; segar panen setiap hari di Surabaya. Terintegrasi AI Chatbot 24/7 untuk kemudahan cek stok, harga, dan order langsung.
                </p>

                {{-- Tautan Media Sosial Resmi --}}
                <div class="mt-4 pt-3 border-t border-white/10">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-white mb-2">Ikuti Media Sosial</p>
                    <div class="flex items-center gap-2.5">
                        {{-- Instagram --}}
                        <a href="https://www.instagram.com/kebunsayursurabaya"
                           target="_blank" rel="noopener noreferrer"
                           title="Instagram @kebunsayursurabaya"
                           class="grid size-8 place-items-center rounded-xl bg-white border border-slate-200 text-slate-700 shadow-2xs transition-all hover:scale-110 hover:border-pink-500 hover:bg-pink-50 hover:text-pink-600">
                            <span class="sr-only">Instagram</span>
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="20" height="20" x="2" y="2" rx="5" ry="5"/>
                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                                <line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>
                            </svg>
                        </a>

                        {{-- TikTok --}}
                        <a href="https://www.tiktok.com/@kebunsayursurabaya"
                           target="_blank" rel="noopener noreferrer"
                           title="TikTok @kebunsayursurabaya"
                           class="grid size-8 place-items-center rounded-xl bg-white border border-slate-200 text-slate-700 shadow-2xs transition-all hover:scale-110 hover:border-black hover:bg-black hover:text-white">
                            <span class="sr-only">TikTok</span>
                            <svg viewBox="0 0 24 24" class="size-4" fill="currentColor">
                                <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.298-.002.595.042.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66a6.34 6.34 0 0 0 10.82 4.47 6.27 6.27 0 0 0 1.89-4.46V8.75a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-.89-.18z"/>
                            </svg>
                        </a>

                        {{-- YouTube --}}
                        <a href="https://www.youtube.com/@Kebunsayursby"
                           target="_blank" rel="noopener noreferrer"
                           title="YouTube @Kebunsayursby"
                           class="grid size-8 place-items-center rounded-xl bg-white border border-slate-200 text-slate-700 shadow-2xs transition-all hover:scale-110 hover:border-rose-500 hover:bg-rose-50 hover:text-rose-600">
                            <span class="sr-only">YouTube</span>
                            <svg viewBox="0 0 24 24" class="size-4" fill="currentColor">
                                <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-white">Jam Layanan</p>
                <ul class="mt-3 space-y-1.5 text-xs text-brand-100/75">
                    <li><strong class="text-white">Jam Operasional:</strong> Senin – Sabtu: 07.00 – 17.00 WIB</li>
                    <li><strong class="text-white">Pengiriman Kurir:</strong> Pagi 05.00 – 10.00 WIB</li>
                    <li><strong class="text-white">Hari Minggu:</strong> Libur Operasional</li>
                    <li><strong class="text-white">Asisten AI:</strong> Aktif 24 Jam Nonstop</li>
                </ul>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-white">Navigasi Halaman</p>
                <ul class="mt-3 space-y-2 text-xs text-brand-100/75">
                    <li><a href="{{ route('landing') }}#home" class="transition-colors hover:text-white">Home</a></li>
                    <li><a href="{{ route('catalog.index') }}" class="transition-colors hover:text-white">Katalog Sayur</a></li>
                    <li><a href="{{ route('galleries.index') }}" class="transition-colors hover:text-white">Galeri &amp; Video</a></li>
                    <li><a href="{{ route('articles.index') }}" class="transition-colors hover:text-white">Artikel &amp; Edukasi</a></li>
                    <li><a href="{{ route('landing') }}#tentang" class="transition-colors hover:text-white">Tentang Kami</a></li>
                </ul>
            </div>
            <div class="card p-4 border border-indigo-100/70 bg-white">
                <p class="text-xs font-bold text-slate-900">Butuh info stok segar hari ini?</p>
                <p class="mt-1 text-xs text-slate-500">Asisten AI kami terhubung langsung ke sistem kasir kebun secara live.</p>
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-chat'))" data-chat-launch class="btn-primary mt-3 w-full !text-xs !bg-[#00652C] hover:!bg-[#004d22]">
                    Mulai Chat Sekarang
                </button>
            </div>
        </div>
        <div class="border-t border-white/10 py-5 text-center text-xs text-brand-100/60">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 sm:flex-row">
                <p>&copy; {{ date('Y') }} Kebun Sayur Surabaya — Hidroponik Segar Langsung dari Kebun</p>
                <div class="flex items-center gap-4 text-[11px]">
                    <a href="{{ route('login') }}" class="text-brand-100/50 transition-colors hover:text-white hover:underline">Akses Staf Internal</a>
                </div>
            </div>
        </div>
    </footer>

    @include('partials.cart-drawer')
    @include('partials.chatbot')
</body>
</html>
