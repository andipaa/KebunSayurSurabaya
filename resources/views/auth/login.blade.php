@php
    $loginLogo = \App\Models\PaymentSetting::current()->logoUrl();
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Panel Kebun Sayur Surabaya</title>
    @if ($loginLogo)
        <link rel="icon" type="image/png" href="{{ $loginLogo }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23008236' stroke-width='2'><path d='M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z'/><path d='M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z'/></svg>">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <link href="https://fonts.bunny.net/css?family=fraunces:500,600,700&display=swap" rel="stylesheet">
    @include('partials.font-overrides', ['scope' => 'public'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ showPass: false }"
      x-init="$store.motion.init()"
      class="tampilan-publik min-h-screen bg-brand-50/60 font-sans text-brand-950 antialiased flex flex-col justify-between selection:bg-brand-500 selection:text-white">

    <main class="flex-1 grid lg:grid-cols-12 min-h-screen">
        {{-- Sisi Kiri: Visual Branding Kebun (Hidden di Mobile, Lebar di Desktop) --}}
        <section class="relative hidden lg:flex lg:col-span-5 xl:col-span-6 flex-col justify-between overflow-hidden p-10 xl:p-14 text-white" aria-hidden="true">
            {{-- Foto Kebun Background --}}
            <img src="{{ asset('images/login-bg.webp') }}" alt=""
                 class="pointer-events-none absolute inset-0 h-full w-full object-cover"
                 aria-hidden="true">
            {{-- Overlay Hijau Semi-Transparan --}}
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-[#00652C]/85 via-[#00652C]/75 to-[#004d22]/90"></div>
            {{-- Vignette bawah supaya teks tetap kontras --}}
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-48 bg-gradient-to-t from-black/40 to-transparent"></div>

            {{-- Top Branding Header --}}
            <div class="relative z-10 flex items-center justify-between">
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-3 group">
                    @if ($loginLogo)
                        <img src="{{ $loginLogo }}" alt="Logo" class="size-11 shrink-0 rounded-2xl object-contain bg-white/90 p-1.5 shadow-md group-hover:scale-105 transition-transform">
                    @else
                        <span class="grid size-11 place-items-center rounded-2xl bg-white/15 backdrop-blur-md border border-white/20 text-white shadow-md group-hover:scale-105 transition-transform">
                            <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" />
                                <path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" />
                            </svg>
                        </span>
                    @endif
                    <div>
                        <span class="block text-lg font-extrabold tracking-tight text-white leading-tight">Kebun Sayur</span>
                        <span class="block text-xs font-medium text-brand-200/80">Surabaya Hidroponik</span>
                    </div>
                </a>

                <a href="{{ route('landing') }}"
                   class="inline-flex items-center gap-1.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 px-3.5 py-1.5 text-xs font-medium text-white transition-all backdrop-blur-xs">
                    <span>← Beranda</span>
                </a>
            </div>

            {{-- Center Content: Showcase Nilai & Sistem Terpadu --}}
            <div class="relative z-10 max-w-lg my-auto py-12">
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-500/20 border border-brand-400/30 px-3 py-1 text-xs font-bold text-brand-200 uppercase tracking-wider mb-4 backdrop-blur-xs">
                    <span class="size-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Sistem Operasional Terpadu
                </span>

                <h1 class="text-3xl xl:text-4xl font-extrabold tracking-tight text-white leading-tight">
                    Pusat Manajemen Kasir POS &amp; Layanan Pelanggan
                </h1>

                <p class="mt-4 text-sm xl:text-base text-brand-100/90 leading-relaxed font-normal">
                    Kelola pesanan sayuran segar, transaksi kasir toko kebun, inventaris stok panen, dan komunikasi pelanggan dalam satu dashboard terintegrasi.
                </p>

                <div class="mt-8 space-y-3.5">
                    <div class="flex items-start gap-3 rounded-2xl bg-white/10 border border-white/10 p-3.5 backdrop-blur-md">
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-emerald-500/20 text-emerald-300 text-sm">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" /><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12" /></svg>
                        </span>
                        <div>
                            <strong class="block text-xs font-bold text-white">Kasir POS &amp; Timbangan Riil</strong>
                            <p class="text-[11px] text-brand-100/80 mt-0.5">Penyesuaian gramasi hasil panen otomatis sinkron ke stok dan nominal struk.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-2xl bg-white/10 border border-white/10 p-3.5 backdrop-blur-md">
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-sky-500/20 text-sky-300 text-sm">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2" /><path d="M15 18h-5" /><path d="M15 8h4l3 5v4a1 1 0 0 1-1 1h-2" /><circle cx="7" cy="18" r="2" /><circle cx="18" cy="18" r="2" /></svg>
                        </span>
                        <div>
                            <strong class="block text-xs font-bold text-white">Kurir Kebun &amp; Pengambilan Langsung</strong>
                            <p class="text-[11px] text-brand-100/80 mt-0.5">Pemisahan alur pengiriman kurir kebun (pagi) vs pengambilan langsung di kebun.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-2xl bg-white/10 border border-white/10 p-3.5 backdrop-blur-md">
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-amber-500/20 text-amber-300 text-sm">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8V4H8" /><rect x="4" y="8" width="16" height="12" rx="2" /><path d="M2 14h2" /><path d="M20 14h2" /><path d="M15 13v2" /><path d="M9 13v2" /></svg>
                        </span>
                        <div>
                            <strong class="block text-xs font-bold text-white">Asisten AI &amp; Eskalasi Otomatis</strong>
                            <p class="text-[11px] text-brand-100/80 mt-0.5">Layanan tanya jawab otomatis 24/7 dan serah terima ke CS saat pelanggan butuh bantuan.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Sisi Kiri --}}
            <div class="relative z-10 pt-4 border-t border-white/10 flex items-center justify-between text-xs text-brand-200/70">
                <p>© {{ date('Y') }} PT. Kebun Sayur Surabaya. All rights reserved.</p>
                <span>v2.5 Stable</span>
            </div>
        </section>

        {{-- Sisi Kanan: Form Card Login Responsif Mobile & Desktop --}}
        <section class="lg:col-span-7 xl:col-span-6 flex flex-col justify-between p-6 sm:p-10 md:p-14">
            {{-- Mobile Only Top Bar --}}
            <div class="flex items-center justify-between lg:hidden mb-6">
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5">
                    @if ($loginLogo)
                        <img src="{{ $loginLogo }}" alt="Logo" class="size-9 shrink-0 rounded-xl object-contain bg-white border border-brand-200 p-1 shadow-xs">
                    @else
                        <span class="grid size-9 place-items-center rounded-xl bg-brand-700 text-white shadow-xs">
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" />
                                <path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" />
                            </svg>
                        </span>
                    @endif
                    <span class="font-extrabold text-sm text-brand-950">Kebun Sayur</span>
                </a>

                <a href="{{ route('landing') }}"
                   class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 hover:text-brand-800">
                    <span>← Ke Beranda</span>
                </a>
            </div>

            {{-- Card Form Tengah --}}
            <div class="w-full max-w-md mx-auto my-auto py-4">
                <div class="bg-white rounded-3xl border border-brand-200/80 p-6 sm:p-9 shadow-xl shadow-brand-950/5 space-y-6">
                    <div>
                        <div class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-100 text-brand-800 text-xl font-bold mb-3">
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" /></svg>
                        </div>
                        <h2 class="text-2xl font-extrabold tracking-tight text-brand-950">Masuk ke Panel</h2>
                        <p class="mt-1 text-xs sm:text-sm text-brand-900/60 leading-relaxed">
                            Akses panel khusus staf kasir, customer service, dan manajemen kebun.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                        @csrf

                        {{-- Email Field --}}
                        <div>
                            <label for="email" class="block text-xs font-bold text-brand-950 mb-1.5">
                                Alamat Email
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-brand-900/40">
                                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="2" y="4" width="20" height="16" rx="2" />
                                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                    </svg>
                                </span>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                                       autocomplete="username" x-ref="emailInput"
                                       class="w-full rounded-xl border border-brand-200 bg-white pl-10 pr-3.5 py-2.5 text-xs sm:text-sm text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all @error('email') border-danger ring-2 ring-danger/20 @enderror"
                                       placeholder="nama@kebunsayur.test">
                            </div>
                            @error('email')
                                <p class="mt-1.5 text-xs font-semibold text-danger flex items-center gap-1" role="alert">
                                    <span>⚠️</span> <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Password Field --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-xs font-bold text-brand-950">
                                    Kata Sandi
                                </label>
                            </div>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-brand-900/40">
                                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                    </svg>
                                </span>
                                <input id="password" name="password" :type="showPass ? 'text' : 'password'" required
                                       autocomplete="current-password" x-ref="passInput"
                                       class="w-full rounded-xl border border-brand-200 bg-white pl-10 pr-10 py-2.5 text-xs sm:text-sm text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all"
                                       placeholder="••••••••">
                                <button type="button" @click="showPass = !showPass"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-brand-900/40 hover:text-brand-900 transition-colors"
                                        :title="showPass ? 'Sembunyikan sandi' : 'Tampilkan sandi'">
                                    <template x-if="!showPass">
                                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </template>
                                    <template x-if="showPass">
                                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="m9.88 9.88 4.24 4.24m.9-4.24-4.24 4.24" />
                                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                                            <line x1="2" y1="2" x2="22" y2="22" />
                                        </svg>
                                    </template>
                                </button>
                            </div>
                        </div>

                        {{-- Remember Me --}}
                        <div class="flex items-center justify-between pt-0.5">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="remember" value="1"
                                       class="size-4 rounded-md border-brand-300 text-brand-700 focus:ring-brand-500 cursor-pointer">
                                <span class="text-xs font-semibold text-brand-900">Ingat sesi saya</span>
                            </label>
                        </div>

                        {{-- Submit Button --}}
                        <button type="submit"
                                class="btn-utama w-full py-2.5 shadow-md shadow-brand-700/20 cursor-pointer">
                            <span>Masuk ke Dashboard</span>
                            <span class="text-xs">→</span>
                        </button>
                    </form>
                </div>

                {{-- Back to Home Link --}}
                <div class="mt-5 text-center">
                    <a href="{{ route('landing') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-800 hover:text-brand-950 transition-colors">
                        <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M15 6l-6 6 6 6" /></svg>
                        <span>Kembali ke Beranda Kebun Sayur Surabaya</span>
                    </a>
                </div>
            </div>

            {{-- Footer Mobile Only --}}
            <div class="text-center text-xs text-brand-900/50 lg:hidden pt-4">
                <p>© {{ date('Y') }} PT. Kebun Sayur Surabaya</p>
            </div>
        </section>
    </main>

</body>
</html>
