<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Keuangan &amp; Arus Kas — PT Kebun Sayur Surabaya</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23008236' stroke-width='2'><path d='M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z'/><path d='M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z'/></svg>">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @include('partials.font-overrides', ['scope' => 'print'])
    @vite(['resources/css/app.css'])

    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 0;
            }
            body {
                background: white !important;
                color: #0f172a !important;
                font-size: 10pt;
                padding: 1.5cm 1.8cm !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .page-break {
                page-break-before: always;
            }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased p-4 sm:p-8 font-sans">

    {{-- Kontrol Bar Cetak (Tidak Tampil Saat Print) --}}
    <div class="no-print mx-auto max-w-4xl mb-6 flex items-center justify-between gap-4 rounded-2xl bg-white p-4 border border-indigo-100 shadow-sm">
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.index', ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00652C] hover:underline">
                <span>← Kembali ke Laporan Kasir</span>
            </a>
            <span class="text-slate-300">|</span>
            <span class="text-xs text-slate-500">Pratinjau Dokumen Cetak / PDF</span>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="window.print()" class="btn-primary !bg-[#00652C] hover:!bg-[#004d22] !text-xs !py-2 !px-4 flex items-center gap-2 shadow-sm">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                    <rect x="6" y="14" width="12" height="8" rx="1" />
                </svg>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    {{-- Kertas Dokumen Laporan (Ukuran A4) --}}
    <main class="mx-auto max-w-4xl bg-white p-8 sm:p-12 rounded-3xl border border-indigo-100/80 shadow-md print:border-0 print:shadow-none print:p-0">

        {{-- 1. Kop Laporan --}}
        @php
            $reportLogo = \App\Models\PaymentSetting::current()->logoUrl();
        @endphp
        <header class="border-b-2 border-[#00652C] pb-6 flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    @if ($reportLogo)
                        <img src="{{ $reportLogo }}" alt="Logo" class="size-11 shrink-0 rounded-xl object-contain border border-slate-200 p-1">
                    @else
                        <span class="grid size-10 place-items-center rounded-xl bg-[#00652C] text-white">
                            <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" />
                                <path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" />
                            </svg>
                        </span>
                    @endif
                    <div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight leading-none">
                            PT. KEBUN SAYUR SURABAYA
                        </h1>
                        <p class="text-xs text-slate-500 font-medium mt-1">
                            Sistem Hidroponik Bersih Wonocolo · Rekapitulasi Kasir &amp; Arus Kas
                        </p>
                    </div>
                </div>
                <div class="mt-4">
                    <h2 class="text-base sm:text-lg font-bold text-[#00652C]">
                        Laporan Keuangan Penjualan &amp; Arus Kas
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Periode: <strong>{{ $dari->translatedFormat('d F Y') }}</strong>
                        @if (!$isSatuHari)
                            s/d <strong>{{ $sampai->translatedFormat('d F Y') }}</strong>
                        @else
                            (Laporan Harian)
                        @endif
                    </p>
                </div>
            </div>

            <div class="text-right shrink-0 text-xs text-slate-500 space-y-1">
                <span class="inline-block rounded-md bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-[#00652C] border border-emerald-200">
                    STATUS: FINAL LUNAS
                </span>
                <p>Dicetak: {{ now()->translatedFormat('d M Y, H:i') }} WIB</p>
                <p>Operator: <strong>{{ auth()->user()->name ?? 'Kasir / Pemilik' }}</strong></p>
            </div>
        </header>

        {{-- 2. Ringkasan Arus Kas (Net Cashflow) --}}
        <section class="mt-8">
            <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">
                1. Ringkasan Arus Kas (Cash Flow)
            </h3>
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                {{-- Omzet Masuk --}}
                <div class="rounded-2xl border border-indigo-100 bg-[#FAF8FF] p-4">
                    <p class="text-[11px] font-semibold text-slate-500">Pemasukan (Omzet Penjualan)</p>
                    <p class="mt-1 text-2xl font-extrabold text-[#00652C]">Rp{{ number_format($omzet, 0, ',', '.') }}</p>
                    <p class="text-[10px] text-slate-500 mt-0.5">{{ $jumlah }} transaksi penjualan lunas</p>
                </div>

                {{-- Pengeluaran Toko --}}
                <div class="rounded-2xl border border-indigo-100 bg-[#FAF8FF] p-4">
                    <p class="text-[11px] font-semibold text-slate-500">Pengeluaran Kas Toko</p>
                    <p class="mt-1 text-2xl font-extrabold text-rose-600">- Rp{{ number_format($totalPengeluaran, 0, ',', '.') }}</p>
                    <p class="text-[10px] text-slate-500 mt-0.5">{{ count($pengeluaranList) }} catatan biaya operasional</p>
                </div>

                {{-- Kas Bersih --}}
                <div class="rounded-2xl border border-indigo-100 {{ $kasBersih >= 0 ? 'bg-emerald-50/50' : 'bg-rose-50/50' }} p-4">
                    <p class="text-[11px] font-semibold text-slate-500">Kas Bersih (Net Cashflow)</p>
                    <p class="mt-1 text-2xl font-extrabold {{ $kasBersih >= 0 ? 'text-emerald-800' : 'text-rose-700' }}">
                        Rp{{ number_format($kasBersih, 0, ',', '.') }}
                    </p>
                    <p class="text-[10px] {{ $kasBersih >= 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-0.5 font-medium">
                        {{ $kasBersih >= 0 ? 'Surplus Kas Periode Ini' : 'Defisit Kas Periode Ini' }}
                    </p>
                </div>
            </div>

            {{-- Detail Tambahan --}}
            <div class="mt-3 flex flex-wrap items-center justify-between text-xs bg-slate-50 rounded-xl px-4 py-2.5 border border-slate-200">
                <span>Rata-rata Penjualan per Struk: <strong>Rp{{ number_format($rataRata, 0, ',', '.') }}</strong></span>
                <span>Pesanan Dibatalkan / Void: <strong>{{ $jumlahDibatalkan }} transaksi</strong></span>
            </div>
        </section>

        {{-- 3. Rincian Pemasukan per Metode Bayar --}}
        <section class="mt-8">
            <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">
                2. Rincian Pemasukan per Metode Pembayaran
            </h3>
            <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="px-3.5 py-2.5">Metode Bayar</th>
                            <th class="px-3.5 py-2.5 text-center">Jumlah Transaksi</th>
                            <th class="px-3.5 py-2.5 text-right">Total Nominal</th>
                            <th class="px-3.5 py-2.5 text-right">Porsi Omzet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($perMetode as $m)
                            <tr>
                                <td class="px-3.5 py-2.5 font-bold text-slate-900">{{ $m['metode'] }}</td>
                                <td class="px-3.5 py-2.5 text-center font-medium">{{ $m['jumlah'] }} transaksi</td>
                                <td class="px-3.5 py-2.5 text-right font-extrabold text-[#00652C]">Rp{{ number_format($m['total'], 0, ',', '.') }}</td>
                                <td class="px-3.5 py-2.5 text-right text-slate-500 font-mono">
                                    {{ $omzet > 0 ? round(($m['total'] / $omzet) * 100, 1) : 0 }}%
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3.5 py-3 text-center text-slate-400 italic">Belum ada transaksi lunas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 4. Rekap Penjualan Sayur Terlaris --}}
        <section class="mt-8">
            <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">
                3. Rekapitulasi Sayuran Terjual
            </h3>
            <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="px-3.5 py-2.5">Nama Sayur / Produk</th>
                            <th class="px-3.5 py-2.5 text-center">Total Kuantitas Terjual</th>
                            <th class="px-3.5 py-2.5 text-right">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($produkTerlaris as $p)
                            <tr>
                                <td class="px-3.5 py-2.5 font-bold text-slate-900">{{ $p->product_name }}</td>
                                <td class="px-3.5 py-2.5 text-center font-semibold text-slate-800">
                                    {{ $p->total_qty % 1 === 0 ? (int)$p->total_qty : $p->total_qty }} {{ $p->unit }}
                                </td>
                                <td class="px-3.5 py-2.5 text-right font-extrabold text-[#00652C]">Rp{{ number_format($p->total_omzet, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-3.5 py-3 text-center text-slate-400 italic">Tidak ada produk terjual pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 5. Rincian Pengeluaran Toko --}}
        @if (count($pengeluaranList) > 0)
        <section class="mt-8">
            <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">
                4. Rincian Pengeluaran Kas Toko
            </h3>
            <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="px-3.5 py-2">Tanggal</th>
                            <th class="px-3.5 py-2">Kategori</th>
                            <th class="px-3.5 py-2">Keterangan</th>
                            <th class="px-3.5 py-2">Pencatat</th>
                            <th class="px-3.5 py-2 text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($pengeluaranList as $e)
                            <tr>
                                <td class="px-3.5 py-2 font-mono text-slate-500">{{ $e->spent_at ? $e->spent_at->format('d/m/Y') : '-' }}</td>
                                <td class="px-3.5 py-2 font-semibold text-slate-800">{{ $e->categoryLabel() }}</td>
                                <td class="px-3.5 py-2 text-slate-600">{{ $e->description }}</td>
                                <td class="px-3.5 py-2 text-slate-500">{{ $e->user?->name ?? 'Kasir' }}</td>
                                <td class="px-3.5 py-2 text-right font-bold text-rose-600">Rp{{ number_format($e->amount, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        @endif

        {{-- Footer Otomatis --}}
        <footer class="mt-12 pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-400">
            <p>© {{ date('Y') }} PT. Kebun Sayur Surabaya · Dicetak otomatis dari Modul Kasir &amp; Arus Kas</p>
            <p>Dokumen Laporan Resmi Digital</p>
        </footer>

    </main>

    @if (request()->query('print') == 1)
        <script>
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 500);
            });
        </script>
    @endif

</body>
</html>
