@extends('layouts.admin')

@section('title', 'Laporan Kasir & Keuangan')

@section('content')
<div class="mx-auto max-w-7xl space-y-6" x-data="reportCharts(@js($chartSayur), @js($chartArusKas))">

    {{-- Header & Filter --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Laporan Kasir &amp; Arus Kas</h1>
            <p class="mt-1 text-sm text-brand-900/70">
                Ringkasan omzet penjualan, pengeluaran kas toko, dan sayur terlaris untuk
                @if ($isSatuHari)
                    tanggal <strong>{{ $dari->translatedFormat('l, d F Y') }}</strong>.
                @else
                    periode <strong>{{ $dari->translatedFormat('d F Y') }}</strong> s/d <strong>{{ $sampai->translatedFormat('d F Y') }}</strong>.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2" x-data="{ openMenu: false }">
            <a href="{{ route('expenses.index', ['tanggal' => $dari->toDateString()]) }}" class="btn-ghost !text-xs !py-2.5">
                💸 Kelola Pengeluaran
            </a>

            {{-- Dropdown Unduh Laporan --}}
            <div class="relative inline-block text-left" @click.outside="openMenu = false">
                <button type="button" @click="openMenu = !openMenu"
                        class="btn-primary !bg-[#00652C] hover:!bg-[#004d22] flex items-center gap-2 !text-xs !py-2.5 shadow-xs">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 3v12m0 0-4-4m4 4 4-4M4 21h16" />
                    </svg>
                    <span>Unduh Laporan</span>
                    <svg viewBox="0 0 20 20" fill="currentColor" class="size-3.5 transition-transform duration-150" :class="openMenu ? 'rotate-180' : ''">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div x-show="openMenu" x-cloak x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="transform opacity-0 scale-95"
                     x-transition:enter-end="transform opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="transform opacity-100 scale-100"
                     x-transition:leave-end="transform opacity-0 scale-95"
                     class="absolute right-0 z-30 mt-2 w-56 origin-top-right rounded-2xl bg-white p-2 shadow-xl border border-indigo-100 focus:outline-none">
                    <a href="{{ route('reports.print', ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(), 'print' => 1]) }}"
                       target="_blank" @click="openMenu = false"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-800 hover:bg-[#F2F3FF] hover:text-[#00652C] transition-colors">
                        <span class="grid size-7 place-items-center rounded-lg bg-rose-50 text-rose-600 font-bold">📄</span>
                        <div>
                            <span class="block">Unduh Dokumen PDF</span>
                            <span class="block text-[10px] text-slate-400 font-normal">Format cetak A4 resmi</span>
                        </div>
                    </a>
                    <a href="{{ route('reports.exportCsv', ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]) }}"
                       @click="openMenu = false"
                       class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-800 hover:bg-[#F2F3FF] hover:text-[#00652C] transition-colors text-left">
                        <span class="grid size-7 place-items-center rounded-lg bg-emerald-50 text-emerald-600 font-bold">📊</span>
                        <div>
                            <span class="block">Unduh Spreadsheet (CSV)</span>
                            <span class="block text-[10px] text-slate-400 font-normal">Untuk Excel &amp; pembukuan</span>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Rentang Tanggal & Tombol Cepat --}}
    <div class="rounded-2xl border border-brand-100 bg-white p-4 shadow-xs">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="dari" class="block text-[11px] font-semibold text-brand-900">Dari Tanggal</label>
                    <input id="dari" name="dari" type="date" value="{{ $dari->toDateString() }}"
                           class="mt-1 rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs focus:border-brand-500 focus:outline-none">
                </div>
                <div>
                    <label for="sampai" class="block text-[11px] font-semibold text-brand-900">Sampai Tanggal</label>
                    <input id="sampai" name="sampai" type="date" value="{{ $sampai->toDateString() }}"
                           class="mt-1 rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs focus:border-brand-500 focus:outline-none">
                </div>
                <button type="submit" class="btn-primary !text-xs !py-2.5">Tampilkan Laporan</button>
            </div>

            {{-- Pintasan Cepat --}}
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="text-[11px] text-brand-900/60 font-medium mr-1">Pintasan:</span>
                <a href="{{ route('reports.index', ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]) }}"
                   class="rounded-lg px-2.5 py-1 font-semibold transition-colors {{ $isSatuHari && $dari->isToday() ? 'bg-[#00652C] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Hari Ini
                </a>
                <a href="{{ route('reports.index', ['dari' => today()->subDays(6)->toDateString(), 'sampai' => today()->toDateString()]) }}"
                   class="rounded-lg px-2.5 py-1 font-semibold transition-colors {{ $dari->toDateString() === today()->subDays(6)->toDateString() && $sampai->toDateString() === today()->toDateString() ? 'bg-[#00652C] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    7 Hari
                </a>
                <a href="{{ route('reports.index', ['dari' => today()->startOfMonth()->toDateString(), 'sampai' => today()->toDateString()]) }}"
                   class="rounded-lg px-2.5 py-1 font-semibold transition-colors {{ $dari->toDateString() === today()->startOfMonth()->toDateString() && $sampai->toDateString() === today()->toDateString() ? 'bg-[#00652C] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Bulan Ini
                </a>
            </div>
        </form>
    </div>

    {{-- KPI Cards Arus Kas Utama --}}
    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan keuangan">
        {{-- Omzet Masuk --}}
        <div class="card p-4 border-l-4 border-l-brand-600">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Pemasukan (Omzet)</p>
            <p class="mt-1 text-2xl font-extrabold text-brand-700">Rp{{ number_format($omzet, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-brand-900/60">{{ $jumlah }} transaksi penjualan lunas</p>
        </div>

        {{-- Pengeluaran Kas Keluar --}}
        <div class="card p-4 border-l-4 border-l-rose-500">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Pengeluaran Kas</p>
            <p class="mt-1 text-2xl font-extrabold text-rose-600">- Rp{{ number_format($totalPengeluaran, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-brand-900/60">{{ $pengeluaranList->count() }} biaya operasional / suplai</p>
        </div>

        {{-- Kas Bersih (Net Cashflow) --}}
        <div class="card p-4 border-l-4 {{ $kasBersih >= 0 ? 'border-l-emerald-500 bg-emerald-50/30' : 'border-l-rose-600 bg-rose-50/30' }}">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Kas Bersih (Net)</p>
            <p class="mt-1 text-2xl font-extrabold {{ $kasBersih >= 0 ? 'text-emerald-800' : 'text-rose-700' }}">
                {{ $kasBersih < 0 ? '-' : '' }}Rp{{ number_format(abs($kasBersih), 0, ',', '.') }}
            </p>
            <p class="mt-1 text-[11px] font-medium {{ $kasBersih >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                {{ $kasBersih >= 0 ? '✓ Arus kas surplus hari ini' : '⚠️ Arus kas defisit hari ini' }}
            </p>
        </div>

        {{-- Rata-rata Penjualan --}}
        <div class="card p-4 border-l-4 border-l-brand-400">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Rata-rata / Transaksi</p>
            <p class="mt-1 text-2xl font-extrabold text-brand-950">Rp{{ number_format($rataRata, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-brand-900/60">{{ $jumlahDibatalkan }} pesanan dibatalkan</p>
        </div>
    </section>

    {{-- Section Visualisasi Grafik --}}
    <div class="grid gap-5 lg:grid-cols-12">
        {{-- Grafik 1: Top 5 Sayur Terlaris (Donut Chart) --}}
        <section class="card p-5 lg:col-span-5 flex flex-col justify-between" aria-label="Grafik sayur terlaris">
            <div>
                <div class="flex items-center justify-between border-b border-brand-100 pb-3">
                    <div>
                        <h2 class="font-extrabold text-sm text-brand-950">Top 5 Sayur Terlaris</h2>
                        <p class="text-[11px] text-brand-900/60">5 sayur paling laku + gabungan lainnya</p>
                    </div>

                    {{-- Toggle Qty vs Omzet --}}
                    <div class="inline-flex rounded-xl bg-brand-100/80 p-0.5 text-xs">
                        <button type="button" @click="setMode('qty')"
                                :class="mode === 'qty' ? 'bg-white font-bold text-brand-950 shadow-2xs' : 'text-brand-900/70 hover:text-brand-950'"
                                class="rounded-lg px-2.5 py-1 transition-all">
                            Jumlah (Item)
                        </button>
                        <button type="button" @click="setMode('omzet')"
                                :class="mode === 'omzet' ? 'bg-white font-bold text-brand-950 shadow-2xs' : 'text-brand-900/70 hover:text-brand-950'"
                                class="rounded-lg px-2.5 py-1 transition-all">
                            Omzet (Rp)
                        </button>
                    </div>
                </div>

                @if (count($chartSayur['labels']) > 0)
                    <div class="relative mt-4 h-64 w-full">
                        <canvas x-ref="sayurChartRef"></canvas>
                    </div>
                @else
                    <div class="flex h-64 flex-col items-center justify-center text-center p-4">
                        <span class="text-3xl mb-2">🥬</span>
                        <p class="text-xs font-semibold text-brand-950">Belum Ada Penjualan Sayur</p>
                        <p class="text-[11px] text-brand-900/60 mt-0.5">Transaksi lunas pada tanggal ini belum tersedia.</p>
                    </div>
                @endif
            </div>

            <p class="text-[10px] text-brand-900/50 text-center border-t border-brand-100 pt-2.5 mt-3">
                Sayur di luar peringkat 5 besar otomatis digabung agar grafik tetap mudah dibaca.
            </p>
        </section>

        {{-- Grafik 2: Tren Arus Kas 7 Hari (Pemasukan vs Pengeluaran) --}}
        <section class="card p-5 lg:col-span-7 flex flex-col justify-between" aria-label="Grafik arus kas tujuh hari">
            <div>
                <div class="flex items-center justify-between border-b border-brand-100 pb-3">
                    <div>
                        <h2 class="font-extrabold text-sm text-brand-950">Tren Arus Kas 7 Hari</h2>
                        <p class="text-[11px] text-brand-900/60">Perbandingan pemasukan omzet vs pengeluaran kas</p>
                    </div>
                    <span class="rounded-full bg-brand-50 border border-brand-200 text-brand-900 text-[10px] font-bold px-2 py-0.5">
                        7 Hari Terakhir
                    </span>
                </div>

                <div class="relative mt-4 h-64 w-full">
                    <canvas x-ref="cashflowChartRef"></canvas>
                </div>
            </div>

            <div class="flex items-center justify-center gap-6 border-t border-brand-100 pt-2.5 mt-3 text-[11px]">
                <div class="flex items-center gap-1.5">
                    <span class="size-2.5 rounded-sm bg-[#008236]"></span>
                    <span class="font-medium text-brand-900">Pemasukan Penjualan</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="size-2.5 rounded-sm bg-[#e11d48]"></span>
                    <span class="font-medium text-brand-900">Pengeluaran Biaya / Suplai</span>
                </div>
            </div>
        </section>
    </div>

    {{-- Detail Data: Produk Terlaris & Rincian Pengeluaran Kas --}}
    <div class="grid gap-5 lg:grid-cols-2">
        {{-- Daftar Lengkap Produk Terjual --}}
        <section class="card overflow-hidden" aria-label="Daftar produk terjual">
            <div class="flex items-center justify-between border-b border-brand-100 px-4 py-3 bg-white">
                <div>
                    <h2 class="font-bold text-brand-950 text-sm">Rincian Penjualan Sayur</h2>
                    <p class="text-[11px] text-brand-900/60">Daftar sayur yang terjual pada tanggal ini</p>
                </div>
                <span class="rounded-full bg-brand-100 text-brand-800 text-[11px] font-bold px-2 py-0.5">
                    {{ $produkTerlaris->count() }} jenis
                </span>
            </div>
            <div class="max-h-80 overflow-y-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-brand-50/70 text-[10px] uppercase tracking-wide text-brand-900/70 sticky top-0">
                        <tr>
                            <th class="px-4 py-2.5 font-bold">Sayur / Produk</th>
                            <th class="px-4 py-2.5 text-right font-bold">Volume Terjual</th>
                            <th class="px-4 py-2.5 text-right font-bold">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-100">
                        @forelse ($produkTerlaris as $p)
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-4 py-2.5 font-semibold text-brand-950">{{ $p->product_name }}</td>
                                <td class="px-4 py-2.5 text-right font-medium">
                                    {{ rtrim(rtrim(number_format((float) $p->total_qty, 2, ',', '.'), '0'), ',') }} {{ $p->unit }}
                                </td>
                                <td class="px-4 py-2.5 text-right font-bold text-brand-800">
                                    Rp{{ number_format((float) $p->total_omzet, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-xs text-brand-900/60">Belum ada penjualan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Daftar Pengeluaran Kas Hari Ini --}}
        <section class="card overflow-hidden" aria-label="Rincian pengeluaran kas">
            <div class="flex items-center justify-between border-b border-brand-100 px-4 py-3 bg-white">
                <div>
                    <h2 class="font-bold text-brand-950 text-sm">Pengeluaran Kas Hari Ini</h2>
                    <p class="text-[11px] text-brand-900/60">Biaya operasional, pupuk, benih &amp; transport</p>
                </div>
                <a href="{{ route('expenses.index', ['tanggal' => $hari->toDateString()]) }}"
                   class="text-xs font-bold text-brand-700 hover:text-brand-950 hover:underline">
                    + Catat Baru
                </a>
            </div>
            <div class="max-h-80 overflow-y-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-brand-50/70 text-[10px] uppercase tracking-wide text-brand-900/70 sticky top-0">
                        <tr>
                            <th class="px-4 py-2.5 font-bold">Kategori &amp; Rincian</th>
                            <th class="px-4 py-2.5 font-bold">Dicatat</th>
                            <th class="px-4 py-2.5 text-right font-bold">Nominal (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-100">
                        @forelse ($pengeluaranList as $exp)
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-4 py-2.5">
                                    <span class="inline-block rounded bg-rose-50 border border-rose-200 text-rose-800 text-[9px] font-bold px-1.5 py-0.2 mb-0.5">
                                        {{ $exp->categoryLabel() }}
                                    </span>
                                    <p class="text-brand-950 font-medium text-[11px]">{{ $exp->description }}</p>
                                </td>
                                <td class="px-4 py-2.5 text-brand-900/70 text-[11px] whitespace-nowrap">
                                    {{ $exp->user?->name ?? 'Kasir' }}
                                </td>
                                <td class="px-4 py-2.5 text-right font-bold text-rose-600 whitespace-nowrap">
                                    - Rp{{ number_format((float) $exp->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-xs text-brand-900/60">Tidak ada pengeluaran kas pada tanggal ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Rekap Metode Bayar & Stok --}}
    <div class="grid gap-5 lg:grid-cols-2">
        {{-- Metode bayar --}}
        <section class="card p-4" aria-label="Rekap metode pembayaran">
            <h2 class="font-bold text-brand-950 text-sm">Rekap Metode Pembayaran</h2>
            <ul class="mt-3 divide-y divide-brand-100">
                @forelse ($perMetode as $m)
                    <li class="flex items-center justify-between gap-3 py-2 text-xs">
                        <span class="font-semibold text-brand-950">{{ $m['metode'] }}</span>
                        <span class="text-brand-900/60">{{ $m['jumlah'] }} transaksi</span>
                        <span class="ml-auto font-bold text-brand-800">Rp{{ number_format($m['total'], 0, ',', '.') }}</span>
                    </li>
                @empty
                    <li class="py-4 text-xs text-brand-900/60">Belum ada transaksi pada tanggal ini.</li>
                @endforelse
            </ul>
        </section>

        {{-- Stok Tersimpan --}}
        <section class="card p-4 flex flex-col justify-between" aria-label="Ringkasan stok sayur">
            <div>
                <h2 class="font-bold text-brand-950 text-sm">Status Inventori Kebun</h2>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-brand-50 p-3">
                        <span class="text-[11px] text-brand-900/70 block">Jenis Sayur Aktif</span>
                        <span class="text-xl font-black text-brand-950 mt-1 block">{{ $totalProduk }} varian</span>
                    </div>
                    <div class="rounded-xl bg-brand-50 p-3">
                        <span class="text-[11px] text-brand-900/70 block">Estimasi Nilai Stok</span>
                        <span class="text-xl font-black text-brand-800 mt-1 block">Rp{{ number_format($nilaiStok, 0, ',', '.') }}</span>
                    </div>
                </div>

                @if ($stokMenipis->isNotEmpty())
                    <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/60 p-2.5 text-xs text-amber-900">
                        <span class="font-bold">⚠️ Perhatian Stok Menipis:</span>
                        <span class="text-amber-800">
                            {{ $stokMenipis->pluck('name')->implode(', ') }} (di bawah batas minimum).
                        </span>
                    </div>
                @endif
            </div>

            <div class="mt-4 pt-3 border-t border-brand-100 flex justify-between items-center text-xs">
                <span class="text-brand-900/70">Perlu panen atau perbarui stok?</span>
                <a href="{{ route('stocks.index') }}" class="font-bold text-brand-700 hover:text-brand-950 hover:underline">
                    Buka Kelola Stok →
                </a>
            </div>
        </section>
    </div>

</div>
@endsection
