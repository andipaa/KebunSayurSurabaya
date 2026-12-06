@php
    use App\Models\User;

    $user = auth()->user();

    /*
     | Menu dibatasi sesuai peran (users.role):
     |   admin_cs -> Kotak Masuk, Kelola Stok (lihat), FAQ & Intent
     |   kasir    -> Kotak Masuk, Kelola Stok, Kasir (Submenu: POS, Pesanan, Laporan, Metode Bayar)
     |   pemilik  -> semuanya
     */
    $canKasir = $user && in_array($user->role, [User::ROLE_KASIR, User::ROLE_PEMILIK], true);
    $kasirActive = request()->routeIs('pos.*', 'orders.*', 'expenses.*', 'reports.*', 'payment-settings.*');

    $semua = [
        [
            'label' => 'Kotak Masuk',
            'route' => 'dashboard',
            'icon' => 'M4 5h16v12H7l-3 3V5Z',
            'roles' => [User::ROLE_ADMIN_CS, User::ROLE_PEMILIK, User::ROLE_KASIR],
        ],
        [
            'label' => 'Kelola Stok',
            'route' => 'stocks.index',
            'icon' => 'M3 7l9-4 9 4-9 4-9-4Zm0 5l9 4 9-4M3 17l9 4 9-4',
            'roles' => [User::ROLE_ADMIN_CS, User::ROLE_KASIR, User::ROLE_PEMILIK],
        ],
        [
            'label' => 'FAQ & Intent',
            'route' => 'intents.index',
            'icon' => 'M12 17h.01M9.1 9a3 3 0 1 1 4 2.8c-.7.4-1.1 1-1.1 1.7v.5',
            'roles' => [User::ROLE_ADMIN_CS, User::ROLE_PEMILIK],
        ],
        [
            'label' => 'Kelola Artikel',
            'route' => 'admin.articles.index',
            'pattern' => 'admin.articles.*',
            'icon' => 'M19 20H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v1m2 13a2 2 0 0 1-2-2V7m2 13a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z',
            'roles' => [User::ROLE_ADMIN_CS, User::ROLE_PEMILIK],
        ],
        [
            'label' => 'Kelola Galeri',
            'route' => 'admin.galleries.index',
            'pattern' => 'admin.galleries.*',
            'icon' => 'M4 16l4.586-4.586a2 2 0 0 1 2.828 0L16 16m-2-2l1.586-1.586a2 2 0 0 1 2.828 0L20 14m-6-6h.01M6 20h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2z',
            'roles' => [User::ROLE_ADMIN_CS, User::ROLE_PEMILIK],
        ],
        [
            'label' => 'Analitik Bot',
            'route' => 'analytics',
            'icon' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
            'roles' => [User::ROLE_PEMILIK],
        ],
    ];

    $items = array_values(array_filter(
        $semua,
        fn (array $item) => $user && in_array($user->role, $item['roles'], true),
    ));

    $kasirSubmenus = [
        [
            'label' => 'Layar Kasir (POS)',
            'route' => 'pos.index',
            'pattern' => 'pos.*',
            'icon' => 'M3 4h18v4H3V4Zm2 4v12h14V8M9 12h6M9 16h6',
        ],
        [
            'label' => 'Daftar Pesanan',
            'route' => 'orders.index',
            'pattern' => ['orders.index', 'orders.show'],
            'icon' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6M9 12h6',
        ],
        [
            'label' => 'Kelola Pesanan',
            'route' => 'orders.manage',
            'pattern' => 'orders.manage*',
            'icon' => 'M4 5h16v14H4V5Zm0 5h16M9 5v14M13 9h4M13 13h4',
        ],
        [
            'label' => 'Pengeluaran Kas',
            'route' => 'expenses.index',
            'pattern' => 'expenses.*',
            'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Laporan Kasir',
            'route' => 'reports.index',
            'pattern' => 'reports.*',
            'icon' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
        ],
        [
            'label' => 'Pengaturan Toko',
            'route' => 'payment-settings.index',
            'pattern' => 'payment-settings.*',
            'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 0 0 3-3V8a3 3 0 0 0-3-3H6a3 3 0 0 0-3 3v8a3 3 0 0 0 3 3Z',
        ],
    ];

    $appLogo = \App\Models\PaymentSetting::current()->logoUrl();
@endphp

<aside :class="[
           collapsed ? 'lg:w-20' : 'lg:w-64',
           mobileDrawer ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
       ]"
       class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200/80 bg-white transition-all duration-200 ease-[var(--ease-productive)] shadow-xs"
       aria-label="Menu utama"
       x-data="{ kasirOpen: @json($kasirActive) }">
    <div class="flex items-center justify-between gap-2.5 px-4 py-4 border-b border-slate-100">
        <div class="flex items-center gap-2.5">
            @if ($appLogo)
                <img src="{{ $appLogo }}" alt="Logo" class="size-9 shrink-0 rounded-xl object-contain bg-white border border-slate-200/80 p-1 shadow-2xs">
            @else
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-[#00652C] text-white shadow-xs" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" /><path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" />
                    </svg>
                </span>
            @endif
            <span :class="collapsed ? 'lg:hidden' : ''" class="leading-tight">
                <span class="block text-sm font-extrabold text-slate-900">Kebun Sayur</span>
                <span class="block text-[11px] text-slate-500 font-medium">Panel Customer Service</span>
            </span>
        </div>
        <button type="button" @click="mobileDrawer = false"
                class="grid size-9 place-items-center rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 lg:hidden"
                aria-label="Tutup menu samping">
            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav class="flex-1 space-y-1.5 px-2.5 py-3 overflow-y-auto">
        {{-- Item 1: Kotak Masuk --}}
        @php
            $itemKotakMasuk = collect($items)->firstWhere('route', 'dashboard');
        @endphp
        @if ($itemKotakMasuk)
            @php $activeKm = request()->routeIs('dashboard'); @endphp
            <a href="{{ route('dashboard') }}"
               @class([
                   'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-all duration-150',
                   'bg-[#00652C] text-white shadow-xs' => $activeKm,
                   'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! $activeKm,
               ])
               @if ($activeKm) aria-current="page" @endif
               :class="collapsed && 'lg:justify-center lg:px-2'"
               title="Kotak Masuk">
                <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="{{ $itemKotakMasuk['icon'] }}" />
                </svg>
                <span :class="collapsed ? 'lg:hidden' : ''">Kotak Masuk</span>
                <span class="sr-only">Kotak Masuk</span>

                <span x-show="$store.queue.count > 0" x-cloak
                      :class="collapsed ? 'lg:hidden' : ''"
                      class="ml-auto rounded-full px-2 py-0.5 text-[11px] font-bold {{ $activeKm ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-900' }}"
                      :title="$store.queue.count + ' percakapan menunggu admin'"
                      x-text="$store.queue.count"></span>
            </a>
        @endif

        {{-- Item 2: Kelola Stok --}}
        @php
            $itemStok = collect($items)->firstWhere('route', 'stocks.index');
        @endphp
        @if ($itemStok)
            @php $activeStok = request()->routeIs('stocks.*'); @endphp
            <a href="{{ route('stocks.index') }}"
               @class([
                   'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-all duration-150',
                   'bg-[#00652C] text-white shadow-xs' => $activeStok,
                   'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! $activeStok,
               ])
               @if ($activeStok) aria-current="page" @endif
               :class="collapsed && 'lg:justify-center lg:px-2'"
               title="Kelola Stok">
                <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="{{ $itemStok['icon'] }}" />
                </svg>
                <span :class="collapsed ? 'lg:hidden' : ''">Kelola Stok</span>
                <span class="sr-only">Kelola Stok</span>
            </a>
        @endif

        {{-- Item 3: Menu Kasir (Dropdown Accordion) --}}
        @if ($canKasir)
            <div class="space-y-1">
                <button type="button"
                        @click="if (collapsed) { collapsed = false; kasirOpen = true; } else { kasirOpen = !kasirOpen; }"
                        @class([
                            'group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors duration-150',
                            'bg-brand-100/70 text-brand-950 font-bold' => $kasirActive && ! $activeKm && ! $activeStok,
                            'text-brand-900 hover:bg-brand-50' => ! ($kasirActive && ! $activeKm && ! $activeStok),
                        ])
                        :class="collapsed && 'lg:justify-center lg:px-2'"
                        title="Kasir">
                    <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M3 4h18v4H3V4Zm2 4v12h14V8M9 12h6M9 16h6" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''" class="flex-1 text-left">Kasir</span>
                    <span x-show="!kasirOpen && $store.queue.ordersCount > 0" x-cloak
                          :class="collapsed ? 'lg:hidden' : ''"
                          class="mr-1 rounded-full bg-rose-500 px-1.5 py-0.2 text-[10px] font-bold text-white animate-pulse"
                          x-text="$store.queue.ordersCount"></span>
                    <svg viewBox="0 0 20 20" fill="currentColor"
                         :class="[
                             collapsed ? 'lg:hidden' : '',
                             kasirOpen ? 'rotate-180 text-brand-900' : 'text-brand-500'
                         ]"
                         class="size-4 shrink-0 transition-transform duration-200">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                {{-- Submenu Items --}}
                <div x-show="kasirOpen" x-cloak
                     :class="collapsed ? 'lg:hidden' : ''"
                     class="pl-4 pr-1 space-y-1 border-l-2 border-brand-100 ml-4.5 my-1">
                    @foreach ($kasirSubmenus as $sub)
                        @php
                            $subActive = request()->routeIs(...(array) $sub['pattern']);
                        @endphp
                        <a href="{{ route($sub['route']) }}"
                           @class([
                               'flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs font-medium transition-colors',
                               'bg-brand-700 text-white font-bold shadow-2xs' => $subActive,
                               'text-brand-900/80 hover:bg-brand-100/70 hover:text-brand-950' => ! $subActive,
                           ])
                           @if ($subActive) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="{{ $sub['icon'] }}" />
                            </svg>
                            <span>{{ $sub['label'] }}</span>

                            @if ($sub['route'] === 'orders.index')
                                <span x-show="$store.queue.ordersCount > 0" x-cloak
                                      class="ml-auto rounded-full px-1.5 py-0.2 text-[10px] font-bold {{ $subActive ? 'bg-white/20 text-white' : 'bg-rose-500 text-white animate-pulse' }}"
                                      :title="$store.queue.ordersCount + ' pesanan baru perlu diproses'"
                                      x-text="$store.queue.ordersCount"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Item 4: FAQ & Intent --}}
        @php
            $itemIntent = collect($items)->firstWhere('route', 'intents.index');
        @endphp
        @if ($itemIntent)
            @php $activeIntent = request()->routeIs('intents.*'); @endphp
            <a href="{{ route('intents.index') }}"
               @class([
                   'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-all duration-150',
                   'bg-[#00652C] text-white shadow-xs' => $activeIntent,
                   'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! $activeIntent,
               ])
               @if ($activeIntent) aria-current="page" @endif
               :class="collapsed && 'lg:justify-center lg:px-2'"
               title="FAQ & Intent">
                <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="{{ $itemIntent['icon'] }}" />
                </svg>
                <span :class="collapsed ? 'lg:hidden' : ''">FAQ &amp; Intent</span>
                <span class="sr-only">FAQ &amp; Intent</span>
            </a>
        @endif

        {{-- Item 5: Kelola Artikel --}}
        @php
            $itemArtikel = collect($items)->firstWhere('route', 'admin.articles.index');
        @endphp
        @if ($itemArtikel)
            @php $activeArtikel = request()->routeIs('admin.articles.*'); @endphp
            <a href="{{ route('admin.articles.index') }}"
               @class([
                   'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-all duration-150',
                   'bg-[#00652C] text-white shadow-xs' => $activeArtikel,
                   'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! $activeArtikel,
               ])
               @if ($activeArtikel) aria-current="page" @endif
               :class="collapsed && 'lg:justify-center lg:px-2'"
               title="Kelola Artikel">
                <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="{{ $itemArtikel['icon'] }}" />
                </svg>
                <span :class="collapsed ? 'lg:hidden' : ''">Kelola Artikel</span>
                <span class="sr-only">Kelola Artikel</span>
            </a>
        @endif

        {{-- Item 6: Kelola Galeri --}}
        @php
            $itemGaleri = collect($items)->firstWhere('route', 'admin.galleries.index');
        @endphp
        @if ($itemGaleri)
            @php $activeGaleri = request()->routeIs('admin.galleries.*'); @endphp
            <a href="{{ route('admin.galleries.index') }}"
               @class([
                   'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-all duration-150',
                   'bg-[#00652C] text-white shadow-xs' => $activeGaleri,
                   'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! $activeGaleri,
               ])
               @if ($activeGaleri) aria-current="page" @endif
               :class="collapsed && 'lg:justify-center lg:px-2'"
               title="Kelola Galeri">
                <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="{{ $itemGaleri['icon'] }}" />
                </svg>
                <span :class="collapsed ? 'lg:hidden' : ''">Kelola Galeri</span>
                <span class="sr-only">Kelola Galeri</span>
            </a>
        @endif

        {{-- Item 7: Analitik Bot --}}
        @php
            $itemAnalitik = collect($items)->firstWhere('route', 'analytics');
        @endphp
        @if ($itemAnalitik)
            @php $activeAnalitik = request()->routeIs('analytics'); @endphp
            <a href="{{ route('analytics') }}"
               @class([
                   'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-all duration-150',
                   'bg-[#00652C] text-white shadow-xs' => $activeAnalitik,
                   'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! $activeAnalitik,
               ])
               @if ($activeAnalitik) aria-current="page" @endif
               :class="collapsed && 'lg:justify-center lg:px-2'"
               title="Analitik Bot">
                <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="{{ $itemAnalitik['icon'] }}" />
                </svg>
                <span :class="collapsed ? 'lg:hidden' : ''">Analitik Bot</span>
                <span class="sr-only">Analitik Bot</span>
            </a>
        @endif
    </nav>

    <div class="border-t border-slate-100 p-3">
        <a href="{{ route('landing') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors" title="Lihat situs publik">
            <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M14 3h7v7M21 3l-9 9M10 5H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5" />
            </svg>
            <span :class="collapsed ? 'lg:hidden' : ''">Lihat situs</span>
            <span class="sr-only">Lihat situs publik</span>
        </a>
    </div>
</aside>
