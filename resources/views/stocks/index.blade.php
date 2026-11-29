@extends('layouts.admin')

@section('title', 'Kelola Stok & Harga')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">

        {{-- Judul --}}
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Kelola Stok &amp; Harga</h1>
                <p class="mt-1 max-w-2xl text-sm text-brand-900/70">
                    Angka di halaman ini adalah sumber yang sama dengan katalog di situs publik dan jawaban
                    Asisten AI. Setiap perubahan langsung berlaku di keduanya.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('stocks.history') }}" class="btn-ghost">Riwayat Perubahan</a>
                @if ($bisaUbah)
                    <button type="button" x-data @click="$dispatch('buka-tambah-produk')"
                            class="btn-primary">
                        + Tambah Produk
                    </button>
                @else
                    <span class="chip">Hanya lihat</span>
                @endif
            </div>
        </div>

        {{-- Modal Tambah Produk --}}
        @if ($bisaUbah)
        <div x-data="{ buka: false }"
             @buka-tambah-produk.window="buka = true"
             x-show="buka" x-cloak
             @keydown.escape.window="buka = false"
             class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-brand-950/40 p-4 backdrop-blur-xs"
             role="dialog" aria-modal="true" aria-label="Tambah Produk Baru">
            <div @click.outside="buka = false"
                 class="my-8 w-full max-w-lg rounded-2xl bg-white p-5 text-left shadow-xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-extrabold text-brand-950">Tambah Produk Baru</h3>
                        <p class="text-xs text-brand-900/60">Produk akan langsung tampil di katalog dan POS kasir</p>
                    </div>
                    <button type="button" @click="buka = false"
                            class="rounded-lg border border-brand-200 px-2 py-1 text-xs font-semibold text-brand-900 hover:bg-brand-50">
                        Tutup
                    </button>
                </div>

                <form method="POST" action="{{ route('stocks.store') }}" enctype="multipart/form-data"
                      class="mt-5 space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-brand-900" for="new-name">Nama Produk</label>
                            <input id="new-name" name="name" type="text" required maxlength="120" placeholder="mis. Selada Keriting"
                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-brand-900" for="new-sku">SKU (Kode Produk)</label>
                            <input id="new-sku" name="sku" type="text" required maxlength="40" placeholder="mis. KS-SLD"
                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-brand-900" for="new-category">Kategori</label>
                            <input id="new-category" name="category" type="text" maxlength="60" placeholder="mis. Sayuran Daun"
                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                        </div>
                        <div x-data="{ unitType: 'pack' }">
                            <label class="block text-xs font-semibold text-brand-900" for="new-unit">Satuan</label>
                            <select id="new-unit" name="unit" required x-model="unitType"
                                    class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                                <option value="pack">Pack (Kemasan Pouch/Bungkus)</option>
                                <option value="gram">Gram (Timbangan/Curah)</option>
                            </select>

                            {{-- Input Isi Berat Bersih jika Pack --}}
                            <div x-show="unitType === 'pack'" class="mt-2 rounded-lg bg-emerald-50/70 p-2.5 border border-emerald-200">
                                <label class="block text-[11px] font-bold text-emerald-950" for="new-pack-size">
                                    Isi Bersih per Pack (gram):
                                </label>
                                <div class="mt-1 flex items-center gap-1.5">
                                    <input id="new-pack-size" name="pack_size_gram" type="number" min="1" step="1" value="250"
                                           placeholder="250"
                                           class="w-24 rounded-lg border border-emerald-300 bg-white px-2.5 py-1 text-xs font-bold text-brand-950 focus:outline-none">
                                    <span class="text-xs text-emerald-900/70 font-semibold">gram / pack</span>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-brand-900" for="new-price">
                                Harga Satuan (Rp)
                            </label>
                            <input id="new-price" name="price" type="number" step="0.01" min="0" required placeholder="5000"
                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                            <p class="mt-1 text-[11px] text-brand-900/60">Untuk pack: Rp per pack. Untuk gram: Rp per gram (mis. Rp14 untuk Rp1.400/100g).</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-brand-900" for="new-stock">Stok Awal</label>
                            <input id="new-stock" name="stock" type="number" step="0.01" min="0" required placeholder="0"
                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                            <p class="mt-1 text-[11px] text-brand-900/60">Untuk pack: jumlah pack. Untuk gram: jumlah gram (mis. 5000 untuk 5 kg).</p>
                        </div>

                        {{-- Pengaturan Ambang Batas Stok (Threshold) --}}
                        <div class="sm:col-span-2 rounded-xl border border-brand-200 bg-brand-50/70 p-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-brand-950">⚙️ Pengaturan Ambang Batas Stok (Alert Level)</span>
                                <span class="text-[10px] text-brand-900/60">Sesuaikan dengan ketahanan simpan sayur</span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-amber-900" for="new-min-stock">
                                        Batas Menipis (Bare Minimum)
                                    </label>
                                    <input id="new-min-stock" name="min_stock" type="number" step="0.01" min="0" value="5"
                                           class="mt-1 w-full rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-xs font-bold text-amber-950 focus:outline-none">
                                    <span class="text-[10px] text-brand-900/60 block mt-0.5">Stok ≤ angka ini → tanda "Menipis"</span>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-blue-900" for="new-overstock">
                                        Batas Berlebih (Overstock)
                                    </label>
                                    <input id="new-overstock" name="overstock_threshold" type="number" step="0.01" min="0" value="50"
                                           class="mt-1 w-full rounded-lg border border-blue-300 bg-white px-2.5 py-1.5 text-xs font-bold text-blue-950 focus:outline-none">
                                    <span class="text-[10px] text-brand-900/60 block mt-0.5">Stok > angka ini → tanda "Berlebih"</span>
                                </div>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-brand-900" for="new-image">Foto Produk (opsional)</label>
                            <input id="new-image" name="image" type="file" accept="image/*"
                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm text-brand-900 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-brand-800 hover:file:bg-brand-200">
                            <p class="mt-1 text-[11px] text-brand-900/50">Maks. 2 MB. JPG, PNG, WEBP. Jika kosong, gambar default dipakai.</p>
                        </div>
                    </div>
                    <div class="flex justify-end pt-1">
                        <button type="submit" class="btn-primary">Simpan Produk Baru</button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        @if (session('status'))
            <div role="alert"
                 class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-900">
                {{ session('status') }}
            </div>
        @endif

        {{-- Quick Stat Bar (Ringkasan Status Stok) --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <a href="{{ route('stocks.index') }}"
               class="card p-3 transition-colors hover:border-brand-300 {{ !request('status') || request('status') === 'semua' ? 'border-brand-500 bg-brand-50/40' : '' }}">
                <span class="text-[11px] font-semibold text-brand-900/70 block">Total Sayur</span>
                <span class="text-xl font-black text-brand-950">{{ $ringkasan['total'] }}</span>
            </a>
            <a href="{{ route('stocks.index', ['status' => 'aman']) }}"
               class="card p-3 border-l-4 border-l-emerald-500 transition-colors hover:border-brand-300 {{ request('status') === 'aman' ? 'border-emerald-500 bg-emerald-50/40' : '' }}">
                <span class="text-[11px] font-semibold text-emerald-800 block">Stok Aman</span>
                <span class="text-xl font-black text-emerald-700">{{ $ringkasan['aman'] }}</span>
            </a>
            <a href="{{ route('stocks.index', ['status' => 'menipis']) }}"
               class="card p-3 border-l-4 border-l-amber-500 transition-colors hover:border-brand-300 {{ request('status') === 'menipis' ? 'border-amber-500 bg-amber-50/40' : '' }}">
                <span class="text-[11px] font-semibold text-amber-800 block">Menipis (Min)</span>
                <span class="text-xl font-black text-amber-700">{{ $ringkasan['menipis'] }}</span>
            </a>
            <a href="{{ route('stocks.index', ['status' => 'berlebih']) }}"
               class="card p-3 border-l-4 border-l-blue-500 transition-colors hover:border-brand-300 {{ request('status') === 'berlebih' ? 'border-blue-500 bg-blue-50/40' : '' }}">
                <span class="text-[11px] font-semibold text-blue-800 block">Overstock</span>
                <span class="text-xl font-black text-blue-700">{{ $ringkasan['berlebih'] }}</span>
            </a>
            <a href="{{ route('stocks.index', ['status' => 'habis']) }}"
               class="card p-3 border-l-4 border-l-rose-500 transition-colors hover:border-brand-300 {{ request('status') === 'habis' ? 'border-rose-500 bg-rose-50/40' : '' }}">
                <span class="text-[11px] font-semibold text-rose-800 block">Habis (0)</span>
                <span class="text-xl font-black text-rose-600">{{ $ringkasan['habis'] }}</span>
            </a>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('stocks.index') }}"
              class="card flex flex-wrap items-end gap-3 p-4">
            <div class="flex-1 min-w-[180px]">
                <label class="block text-xs font-semibold text-brand-900" for="q">Cari produk</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}"
                       placeholder="Nama atau SKU…"
                       class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-brand-900" for="category">Kategori</label>
                <select id="category" name="category"
                        class="mt-1 rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k }}" @selected(request('category') === $k)>{{ $k }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-brand-900" for="status">Status</label>
                <select id="status" name="status"
                        class="mt-1 rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <option value="">Semua status</option>
                    <option value="aman" @selected(request('status') === 'aman')>Stok Aman</option>
                    <option value="menipis" @selected(request('status') === 'menipis')>Stok Menipis (Bare Minimum)</option>
                    <option value="berlebih" @selected(request('status') === 'berlebih')>Stok Berlebih (Overstock)</option>
                    <option value="habis" @selected(request('status') === 'habis')>Stok Habis (0)</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <button type="submit" class="btn-primary">Filter</button>
            @if (request()->hasAny(['q','category','status']))
                <a href="{{ route('stocks.index') }}" class="btn-ghost">Reset</a>
            @endif
        </form>

        {{-- Tabel Produk --}}
        <section class="card overflow-hidden" aria-label="Daftar produk">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-brand-100 bg-brand-50/60 text-xs font-bold uppercase tracking-wide text-brand-900/70">
                        <tr>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-left">Harga</th>
                            <th class="px-4 py-3 text-left">Stok</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            @if ($bisaUbah)
                                <th class="px-4 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-100">
                        @forelse ($produk as $p)
                            @php
                                $statusKey = $p->stockStatus();
                                $badge = match ($statusKey) {
                                    'habis' => 'bg-rose-100 text-rose-800 border border-rose-200',
                                    'menipis' => 'bg-amber-100 text-amber-800 border border-amber-200',
                                    'berlebih' => 'bg-blue-100 text-blue-800 border border-blue-200',
                                    default => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
                                };
                            @endphp
                            <tr class="hover:bg-brand-50/50 transition-colors" x-data="{ buka: false }">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}"
                                             class="size-10 rounded-xl border border-brand-100 object-cover">
                                        <div>
                                            <p class="font-semibold text-brand-950">{{ $p->name }}</p>
                                            <p class="text-xs text-brand-900/60 font-mono">{{ $p->sku }}</p>
                                            @if ($p->category)
                                                <span class="chip text-[10px]">{{ $p->category }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($p->unit === 'gram')
                                        <span class="font-semibold text-brand-950">Rp{{ number_format($p->price * 100, 0, ',', '.') }}</span>
                                        <span class="text-brand-900/60">/ 100g</span>
                                        <span class="block text-[10px] text-brand-900/50">(Rp{{ number_format($p->price, 2, ',', '.') }}/g)</span>
                                    @else
                                        <span class="font-semibold text-brand-950">Rp{{ number_format($p->price, 0, ',', '.') }}</span>
                                        <span class="text-brand-900/60">/ pack</span>
                                        @if ($p->pack_size_gram)
                                            <span class="block text-[10px] text-emerald-800 font-semibold">(±{{ $p->pack_size_gram }}g)</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-semibold text-brand-950">{{ $p->formattedStock() }}</span>
                                        <span class="text-brand-900/60">{{ $p->unit }}</span>
                                    </div>
                                    <span class="block text-[10px] text-brand-900/50 mt-0.5">
                                        Min: {{ rtrim(rtrim((string) ($p->min_stock ?? 5), '0'), '.') }} | Max: {{ rtrim(rtrim((string) ($p->overstock_threshold ?? 50), '0'), '.') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $badge }}">
                                        {{ $p->stockLabel() }}
                                    </span>
                                </td>
                                @if ($bisaUbah)
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" @click="buka = true"
                                                class="rounded-lg border border-brand-200 px-2.5 py-1.5 text-xs font-semibold text-brand-900 hover:bg-brand-50">
                                            Kelola
                                        </button>

                                        {{-- Panel kelola (modal) --}}
                                        <div x-show="buka" x-cloak @keydown.escape.window="buka = false"
                                             class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-brand-950/40 p-4 backdrop-blur-xs"
                                             role="dialog" aria-modal="true" aria-label="Kelola {{ $p->name }}">
                                            <div @click.outside="buka = false"
                                                 class="my-8 w-full max-w-lg rounded-2xl bg-white p-5 text-left shadow-xl">
                                                <div class="flex items-start justify-between gap-3">
                                                    <div>
                                                        <h3 class="text-lg font-extrabold text-brand-950">{{ $p->name }}</h3>
                                                        <p class="text-xs text-brand-900/60">SKU <span class="font-mono">{{ $p->sku }}</span></p>
                                                    </div>
                                                    <button type="button" @click="buka = false"
                                                            class="rounded-lg border border-brand-200 px-2 py-1 text-xs font-semibold text-brand-900 hover:bg-brand-50">
                                                        Tutup
                                                    </button>
                                                </div>

                                                {{-- Stok masuk / keluar cepat --}}
                                                <form method="POST" action="{{ route('stocks.adjust', $p) }}"
                                                      class="mt-4 rounded-xl border border-brand-200 bg-brand-50/60 p-3">
                                                    @csrf
                                                    <p class="text-xs font-bold uppercase tracking-wide text-brand-900/70">Stok Masuk / Keluar</p>
                                                    <div class="mt-2 grid gap-2 sm:grid-cols-[110px_1fr_auto]">
                                                        <select name="type" aria-label="Jenis pergerakan stok"
                                                                class="rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                                                            <option value="masuk">Masuk (+)</option>
                                                            <option value="keluar">Keluar (−)</option>
                                                        </select>
                                                        <input name="quantity" type="number" step="0.01" min="0.01" required
                                                               placeholder="Jumlah ({{ $p->unit }})" aria-label="Jumlah"
                                                               class="rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                                                        <button type="submit" class="btn-primary">Simpan</button>
                                                    </div>
                                                    <input name="note" type="text" maxlength="255" placeholder="Catatan, mis. restock supplier"
                                                           class="mt-2 w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                                                </form>

                                                {{-- Data master: harga & stok final --}}
                                                <form method="POST" action="{{ route('stocks.update', $p) }}"
                                                      enctype="multipart/form-data"
                                                      class="mt-4 space-y-3">
                                                    @csrf
                                                    @method('PUT')
                                                    <p class="text-xs font-bold uppercase tracking-wide text-brand-900/70">Data Produk</p>

                                                    <div class="grid gap-3 sm:grid-cols-2">
                                                        <div class="sm:col-span-2">
                                                            <label class="block text-xs font-semibold text-brand-900" for="name-{{ $p->id }}">Nama produk</label>
                                                            <input id="name-{{ $p->id }}" name="name" type="text" required value="{{ $p->name }}" maxlength="120"
                                                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-semibold text-brand-900" for="category-{{ $p->id }}">Kategori</label>
                                                            <input id="category-{{ $p->id }}" name="category" type="text" value="{{ $p->category }}" maxlength="60"
                                                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                                                        </div>
                                                        <div x-data="{ editUnit: '{{ $p->unit }}' }">
                                                            <label class="block text-xs font-semibold text-brand-900" for="unit-{{ $p->id }}">Satuan</label>
                                                            <select id="unit-{{ $p->id }}" name="unit" required x-model="editUnit"
                                                                    class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                                                                <option value="pack" {{ $p->unit === 'pack' ? 'selected' : '' }}>Pack</option>
                                                                <option value="gram" {{ $p->unit === 'gram' ? 'selected' : '' }}>Gram</option>
                                                            </select>

                                                            <div x-show="editUnit === 'pack'" class="mt-2 rounded-lg bg-emerald-50/70 p-2 border border-emerald-200">
                                                                <label class="block text-[11px] font-bold text-emerald-950" for="pack-size-{{ $p->id }}">
                                                                    Isi Bersih per Pack (gram):
                                                                </label>
                                                                <div class="mt-1 flex items-center gap-1.5">
                                                                    <input id="pack-size-{{ $p->id }}" name="pack_size_gram" type="number" min="1" step="1"
                                                                           value="{{ $p->pack_size_gram ?? 250 }}"
                                                                           class="w-24 rounded-lg border border-emerald-300 bg-white px-2 py-1 text-xs font-bold text-brand-950 focus:outline-none">
                                                                    <span class="text-xs text-emerald-900/70 font-semibold">gram / pack</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-semibold text-brand-900" for="price-{{ $p->id }}">Harga / satuan (Rp)</label>
                                                            <input id="price-{{ $p->id }}" name="price" type="number" step="0.01" min="0" required value="{{ (float) $p->price }}"
                                                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                                                            <p class="mt-0.5 text-[10px] text-brand-900/60">Pack: per pack. Gram: per 1 gram.</p>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-semibold text-brand-900" for="stock-{{ $p->id }}">Stok ({{ $p->unit }})</label>
                                                            <input id="stock-{{ $p->id }}" name="stock" type="number" step="0.01" min="0" required value="{{ (float) $p->stock }}"
                                                                   class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                                                        </div>
                                                    </div>

                                                    {{-- Pengaturan Ambang Batas Stok (Threshold) --}}
                                                    <div class="rounded-xl border border-brand-200 bg-brand-50/70 p-3 space-y-2">
                                                        <div class="flex items-center justify-between">
                                                            <span class="text-xs font-bold text-brand-950">⚙️ Ambang Batas Stok Produk</span>
                                                            <span class="text-[10px] text-brand-900/60">Satuan: {{ $p->unit }}</span>
                                                        </div>
                                                        <div class="grid grid-cols-2 gap-3">
                                                            <div>
                                                                <label class="block text-[11px] font-semibold text-amber-900" for="min-stock-{{ $p->id }}">
                                                                    Batas Menipis (Bare Minimum)
                                                                </label>
                                                                <input id="min-stock-{{ $p->id }}" name="min_stock" type="number" step="0.01" min="0"
                                                                       value="{{ (float) ($p->min_stock ?? 5.0) }}"
                                                                       class="mt-1 w-full rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-xs font-bold text-amber-950 focus:outline-none">
                                                                <span class="text-[10px] text-brand-900/60 block mt-0.5">Stok ≤ angka ini → "Menipis"</span>
                                                            </div>
                                                            <div>
                                                                <label class="block text-[11px] font-semibold text-blue-900" for="overstock-{{ $p->id }}">
                                                                    Batas Berlebih (Overstock)
                                                                </label>
                                                                <input id="overstock-{{ $p->id }}" name="overstock_threshold" type="number" step="0.01" min="0"
                                                                       value="{{ (float) ($p->overstock_threshold ?? 50.0) }}"
                                                                       class="mt-1 w-full rounded-lg border border-blue-300 bg-white px-2.5 py-1.5 text-xs font-bold text-blue-950 focus:outline-none">
                                                                <span class="text-[10px] text-brand-900/60 block mt-0.5">Stok > angka ini → "Berlebih"</span>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    {{-- Gambar Produk --}}
                                                    <div>
                                                        <label class="block text-xs font-semibold text-brand-900">Gambar Produk</label>
                                                        <div class="mt-2 flex items-center gap-3">
                                                            <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}"
                                                                 class="size-14 rounded-xl border border-brand-100 object-cover">
                                                            <div class="flex-1">
                                                                <input name="image" type="file" accept="image/*"
                                                                       class="w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-xs text-brand-900 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-1 file:text-[11px] file:font-semibold file:text-brand-800 hover:file:bg-brand-200">
                                                                <p class="mt-1 text-[10px] text-brand-900/50">Maks. 2 MB. Biarkan kosong untuk tidak mengganti gambar.</p>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div>
                                                        <label class="block text-xs font-semibold text-brand-900" for="note-{{ $p->id }}">Catatan perubahan stok (opsional)</label>
                                                        <input id="note-{{ $p->id }}" name="note" type="text" maxlength="255"
                                                               placeholder="Alasan koreksi angka stok"
                                                               class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                                                    </div>

                                                    <label class="flex items-center gap-2 text-sm text-brand-900">
                                                        <input type="checkbox" name="is_active" value="1" @checked($p->is_active)
                                                               class="size-4 rounded border-brand-300 text-brand-700 focus:ring-brand-500">
                                                        Tampilkan di katalog publik
                                                    </label>

                                                    <div class="flex items-center justify-between gap-2 pt-1">
                                                        <a href="{{ route('stocks.product', $p) }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">
                                                            Lihat riwayat produk ini
                                                        </a>
                                                        <button type="submit" class="btn-primary">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bisaUbah ? 5 : 4 }}" class="px-4 py-10 text-center text-sm text-brand-900/70">
                                    Tidak ada produk yang cocok dengan filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Riwayat terakhir --}}
        <section class="card overflow-hidden" aria-label="Riwayat perubahan stok terakhir">
            <div class="flex items-center justify-between gap-3 border-b border-brand-100 px-4 py-3">
                <h2 class="font-bold text-brand-950">Perubahan Stok Terakhir</h2>
                <a href="{{ route('stocks.history') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Lihat semua</a>
            </div>

            <ul class="divide-y divide-brand-100">
                @forelse ($riwayat as $gerak)
                    <li class="flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 text-sm">
                        <span class="font-semibold text-brand-950">{{ $gerak->product?->name ?? 'Produk dihapus' }}</span>
                        <span class="chip">{{ $gerak->type }}</span>
                        <span class="{{ $gerak->quantity >= 0 ? 'text-brand-700' : 'text-red-600' }} font-mono font-semibold">
                            {{ $gerak->quantity >= 0 ? '+' : '' }}{{ number_format($gerak->quantity, 2) }}
                        </span>
                        @if ($gerak->note)
                            <span class="text-brand-900/60">— {{ $gerak->note }}</span>
                        @endif
                        <span class="ml-auto text-xs text-brand-900/50">{{ $gerak->created_at->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-brand-900/70">Belum ada riwayat perubahan stok.</li>
                @endforelse
            </ul>
        </section>

        @include('partials.log-cleanup', [
            'logRoute'       => 'log.stocks.destroy',
            'logLabel'       => 'riwayat stok',
            'logItems'       => $semuaStockLog,
            'logDateCol'     => 'created_at',
            'logExtraHeader' => 'Produk & Tipe',
            'logDescCol'     => 'desc',
        ])

    </div>
@endsection
