@php
    /*
     | Antrean Admin dirender server lebih dulu agar tampilan pertama sudah
     | benar tanpa kedip. Setelah itu, polling kotak masuk (tiap 4 detik saat
     | ada antrean) yang memperbarui store `queue`, sehingga lonceng di topbar
     | dan badge di sidebar selalu sinkron tanpa perlu refresh halaman.
     */
    $antreanAdmin = \App\Models\Conversation::waitingForAdmin()
        ->with('customer')
        ->orderByDesc('last_message_at')
        ->limit(3)
        ->get();

    $activeOrdersCount = \App\Models\Order::whereIn('status', [
        \App\Models\Order::STATUS_PENDING,
        \App\Models\Order::STATUS_AWAITING_PAYMENT,
    ])->count();

    $antreanSeed = [
        'count' => \App\Models\Conversation::waitingForAdmin()->count(),
        'orders_count' => $activeOrdersCount,
        'sound_url' => \App\Models\PaymentSetting::current()->notifSoundUrl(),
        'items' => $antreanAdmin->map(fn ($conversation) => [
            'id' => $conversation->id,
            'name' => $conversation->customer?->displayName() ?? 'Pelanggan',
            'intent' => $conversation->last_intent,
            'confidence' => $conversation->last_confidence !== null ? (float) $conversation->last_confidence : null,
            'status' => $conversation->status,
        ])->values()->all(),
    ];
    $adminLogo = \App\Models\PaymentSetting::current()->logoUrl();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Dipakai app.js untuk mengirim header X-CSRF-TOKEN pada setiap POST admin. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Admin CS') — Kebun Sayur</title>
    @if ($adminLogo)
        <link rel="icon" type="image/png" href="{{ $adminLogo }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23008236' stroke-width='2'><path d='M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z'/><path d='M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z'/></svg>">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @include('partials.font-overrides', ['scope' => 'admin'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        // Cegah browser menampilkan halaman panel bekas dari bfcache saat tombol Back ditekan setelah logout
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                // Timpa entri riwayat agar langsung ke halaman depan tanpa loop login
                window.location.replace("{{ route('landing') }}");
            }
        });
    </script>
</head>
<body x-data x-init="$store.motion.init(); $store.queue.seed(@js($antreanSeed)); $store.queue.boot({ ownInbox: {{ request()->routeIs('dashboard') ? 'true' : 'false' }} })" class="bg-slate-50/80 font-sans text-slate-900 antialiased">
    <a href="#admin-main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[#00652C] focus:px-4 focus:py-2 focus:text-white">
        Lewati ke konten utama
    </a>

    <div x-data="{ collapsed: $persist(false).as('ks-sidebar-collapsed'), mobileDrawer: false }" class="min-h-screen">
        {{-- Backdrop untuk drawer mobile --}}
        <div x-show="mobileDrawer" x-cloak @click="mobileDrawer = false"
             x-transition:enter="transition-opacity duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity duration-150"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-40 bg-slate-950/40 backdrop-blur-xs lg:hidden" aria-hidden="true"></div>

        @include('partials.admin-sidebar')

        <div :class="collapsed ? 'lg:pl-20' : 'lg:pl-64'" class="transition-[padding] duration-150 ease-[var(--ease-productive)]">
            {{-- Topbar --}}
            <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
                <div class="flex items-center gap-3 px-4 py-3">
                    {{-- Tombol buka sidebar di HP --}}
                    <button type="button" @click="mobileDrawer = true"
                            class="rounded-lg border border-slate-200 p-2 text-slate-700 hover:bg-slate-50 lg:hidden"
                            aria-label="Buka menu samping">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <button type="button" @click="collapsed = !collapsed"
                            class="hidden rounded-lg border border-slate-200 p-2 text-slate-700 hover:bg-slate-50 lg:inline-flex"
                            :aria-expanded="(!collapsed).toString()" aria-label="Lipat atau bentangkan menu samping">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="relative flex-1 max-w-md">
                        <label for="admin-search" class="sr-only">Cari percakapan atau pelanggan</label>
                        <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
                        </svg>
                        <input id="admin-search" type="search" placeholder="Cari percakapan atau pelanggan…"
                               x-model="$store.queue.query"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-9 pr-3 text-sm placeholder:text-slate-400 focus:border-[#00652C] focus:bg-white focus:outline-none transition-colors">
                    </div>

                    <div class="ml-auto flex items-center gap-2">
                        <button type="button" @click="$store.motion.toggle()"
                                class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                :aria-pressed="$store.motion.reduced.toString()">
                            <span x-text="$store.motion.reduced ? 'Animasi: hemat' : 'Animasi: normal'"></span>
                        </button>

                        {{-- Notifikasi: daftar nyata percakapan yang menunggu Admin.
                             Isinya dari store `queue` sehingga ikut polling,
                             bukan hasil render sekali saat halaman dibuka. --}}
                        <div x-data="{ open: false }" class="relative">
                            <button type="button" @click="open = !open"
                                    class="relative rounded-lg border border-slate-200 p-2 text-slate-700 hover:bg-slate-50"
                                    :aria-expanded="open.toString()"
                                    :aria-label="'Notifikasi — ' + $store.queue.count + ' percakapan menunggu Admin'">
                                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                    <path d="M18 8a6 6 0 1 0-12 0c0 7-3 8-3 8h18s-3-1-3-8" /><path d="M13.7 21a2 2 0 0 1-3.4 0" />
                                </svg>
                                <span x-show="$store.queue.count > 0" x-cloak class="absolute right-1.5 top-1.5 size-2.5 rounded-full bg-danger">
                                    <span class="absolute inset-0 rounded-full bg-danger motion-safe:animate-ping"></span>
                                </span>
                                <span x-show="$store.queue.count > 0" x-cloak class="sr-only"
                                      x-text="$store.queue.count + ' percakapan menunggu Admin'"></span>
                            </button>

                            <div x-show="open" x-cloak @click.outside="open = false"
                                 x-transition:enter="transition ease-[var(--ease-expressive)] duration-150"
                                 x-transition:enter-start="opacity-0 -translate-y-2"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition duration-100"
                                 x-transition:leave-end="opacity-0 -translate-y-2"
                                 class="card absolute right-0 z-40 mt-2 w-72 p-2">
                                <p class="px-2 py-1.5 text-xs font-semibold text-brand-900/70">
                                    Menunggu Admin (<span x-text="$store.queue.count"></span>)
                                </p>

                                <template x-for="item in $store.queue.items" :key="item.id">
                                    <a href="{{ route('dashboard') }}" class="block rounded-lg px-2 py-2 hover:bg-brand-50">
                                        <p class="text-sm font-semibold text-brand-950" x-text="item.name"></p>
                                        <p class="text-xs text-brand-900/70">
                                            Intent: <span x-text="item.intent ?? '—'"></span> ·
                                            confidence <span x-text="item.confidence === null ? '—' : item.confidence.toFixed(2).replace('.', ',')"></span>
                                        </p>
                                    </a>
                                </template>

                                <p x-show="$store.queue.items.length === 0" x-cloak class="px-2 py-2 text-xs text-brand-900/60">
                                    Tidak ada percakapan yang menunggu Admin. Asisten AI masih menangani semuanya.
                                </p>

                                {{-- Pesanan baru menunggu konfirmasi kasir --}}
                                <template x-if="$store.queue.ordersCount > 0">
                                    <a href="{{ route('orders.index') }}"
                                       class="mt-1 flex items-center gap-2 rounded-lg border border-rose-100 bg-rose-50 px-2 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                        <span class="grid size-6 place-items-center rounded-full bg-rose-500 text-white text-[10px] font-bold"
                                              x-text="$store.queue.ordersCount"></span>
                                        <span>Pesanan menunggu konfirmasi kasir</span>
                                    </a>
                                </template>

                                {{-- Pengaturan notifikasi per perangkat (suara & Windows) --}}
                                <div class="mt-1 space-y-1.5 border-t border-slate-100 pt-2">
                                    <div class="flex items-center justify-between px-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-brand-900/60">Notifikasi</span>
                                        <button type="button" @click="$store.queue.testSound()"
                                                class="text-[11px] font-bold text-brand-700 hover:underline">
                                            Tes suara
                                        </button>
                                    </div>

                                    <label class="flex cursor-pointer items-center justify-between gap-2 rounded-lg px-2 py-1.5 hover:bg-brand-50">
                                        <span class="text-xs font-medium text-brand-900">Suara notifikasi</span>
                                        <input type="checkbox" class="size-4 accent-brand-700"
                                               :checked="!$store.queue.prefs.muted"
                                               @change="$store.queue.setMuted(!$event.target.checked)">
                                    </label>

                                    <div class="px-2"
                                         x-show="!$store.queue.prefs.muted" x-cloak>
                                        <div class="flex items-center justify-between text-[11px] font-medium text-brand-900/70">
                                            <span>Volume</span>
                                            <span x-text="Math.round($store.queue.prefs.volume * 100) + '%'"></span>
                                        </div>
                                        <input type="range" min="0" max="100" step="5"
                                               class="mt-1 w-full accent-brand-700"
                                               :value="$store.queue.prefs.volume * 100"
                                               @input="$store.queue.setVolume($event.target.value / 100)">
                                    </div>

                                    <button type="button" @click="$store.queue.enableDesktop()"
                                            class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-[11px] font-semibold text-brand-900 transition-colors hover:bg-brand-50"
                                            x-text="$store.queue.desktopLabel"></button>

                                    @if (in_array(auth()->user()->role, ['kasir', 'pemilik'], true))
                                        <a href="{{ route('payment-settings.index') }}"
                                           class="block rounded-lg px-2 py-1.5 text-[11px] font-semibold text-brand-700 hover:bg-brand-50 hover:underline">
                                            Atur nada notifikasi di Pengaturan Toko →
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Menu pengguna (data dari akun yang sedang masuk) --}}
                        <div x-data="{ open: false }" class="relative">
                            <button type="button" @click="open = !open"
                                    class="flex items-center gap-2.5 rounded-xl border border-brand-200 py-1.5 pl-1.5 pr-3 hover:bg-brand-50"
                                    :aria-expanded="open.toString()" aria-haspopup="menu" aria-label="Menu akun">
                                <span class="grid size-8 place-items-center rounded-lg bg-brand-700 text-sm font-bold text-white">
                                    {{ auth()->user()->initials() }}
                                </span>
                                <span class="hidden text-left leading-tight sm:block">
                                    <span class="block text-xs font-semibold text-brand-950">{{ auth()->user()->name }}</span>
                                    <span class="block text-[11px] text-brand-900/70">{{ auth()->user()->roleLabel() }}</span>
                                </span>
                            </button>

                            <div x-show="open" x-cloak @click.outside="open = false"
                                 x-transition:enter="transition ease-[var(--ease-expressive)] duration-150"
                                 x-transition:enter-start="opacity-0 -translate-y-2"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition duration-100"
                                 x-transition:leave-end="opacity-0 -translate-y-2"
                                 class="card absolute right-0 z-40 mt-2 w-60 p-2" role="menu">
                                <p class="truncate px-2 py-1.5 text-xs font-semibold text-brand-900/70">{{ auth()->user()->email }}</p>

                                <a href="{{ route('profile.edit') }}" role="menuitem"
                                   class="block rounded-lg px-2 py-2 text-sm font-medium text-brand-900 hover:bg-brand-50">
                                    ✏️ Profil Saya
                                </a>

                                @if (auth()->user()->isPemilik())
                                <a href="{{ route('users.index') }}" role="menuitem"
                                   class="block rounded-lg px-2 py-2 text-sm font-medium text-brand-900 hover:bg-brand-50">
                                    👥 Kelola Akun
                                </a>
                                @endif

                                <a href="{{ route('landing') }}" role="menuitem"
                                   class="block rounded-lg px-2 py-2 text-sm font-medium text-brand-900 hover:bg-brand-50">
                                    Lihat situs publik
                                </a>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" role="menuitem"
                                            class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-sm font-semibold text-danger hover:bg-rose-50">
                                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
                                        </svg>
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main id="admin-main" class="p-4 lg:p-6">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Toast notifikasi dalam-web (pojok kanan bawah), hidup dari store `queue`. --}}
    <div class="pointer-events-none fixed bottom-4 right-4 z-[90] flex w-[min(92vw,360px)] flex-col gap-2 sm:bottom-6 sm:right-6"
         aria-live="polite" aria-atomic="false">
        <template x-for="toast in $store.queue.toasts" :key="toast.id">
            <a :href="toast.url" @click="$store.queue.dismissToast(toast.id)"
               x-transition:enter="transition ease-out duration-200"
               x-transition:enter-start="opacity-0 translate-y-2"
               x-transition:enter-end="opacity-100 translate-y-0"
               x-transition:leave="transition ease-in duration-150"
               x-transition:leave-start="opacity-100 translate-y-0"
               x-transition:leave-end="opacity-0 translate-y-2"
               class="pointer-events-auto flex items-start gap-3 rounded-2xl border border-brand-100 bg-white p-3 shadow-lg">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl text-white"
                      :class="toast.kind === 'order' ? 'bg-rose-500' : 'bg-[#00652C]'">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M18 8a6 6 0 1 0-12 0c0 7-3 8-3 8h18s-3-1-3-8" /><path d="M13.7 21a2 2 0 0 1-3.4 0" />
                    </svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-extrabold text-brand-950" x-text="toast.title"></span>
                    <span class="mt-0.5 block text-[11px] leading-snug text-brand-900/70" x-text="toast.body"></span>
                </span>
                <button type="button" class="shrink-0 text-brand-900/40 hover:text-brand-900"
                        @click.stop.prevent="$store.queue.dismissToast(toast.id)" aria-label="Tutup notifikasi">
                    <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M18 6 6 18M6 6l12 12" />
                    </svg>
                </button>
            </a>
        </template>
    </div>
</body>
</html>
