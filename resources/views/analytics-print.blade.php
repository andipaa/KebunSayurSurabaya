<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Analitik Layanan Pelanggan — PT Kebun Sayur Surabaya</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23008236' stroke-width='2'><path d='M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z'/><path d='M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z'/></svg>">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @include('partials.font-overrides', ['scope' => 'print'])
    @vite(['resources/css/app.css'])

    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 0; /* Menghapus margin printer browser untuk menghilangkan URL & Title otomatis */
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

    {{-- Bar Navigasi / Kontrol Cetak (Tidak Tampil Saat Print) --}}
    <div class="no-print mx-auto max-w-4xl mb-6 flex items-center justify-between gap-4 rounded-2xl bg-white p-4 border border-indigo-100 shadow-sm">
        <div class="flex items-center gap-2">
            <a href="{{ route('analytics') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00652C] hover:underline">
                <span>← Kembali ke Analitik</span>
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
            $analyticsLogo = \App\Models\PaymentSetting::current()->logoUrl();
        @endphp
        <header class="border-b-2 border-[#00652C] pb-6 flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    @if ($analyticsLogo)
                        <img src="{{ $analyticsLogo }}" alt="Logo" class="size-11 shrink-0 rounded-xl object-contain border border-slate-200 p-1">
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
                            Sistem Hidroponik Bersih Wonocolo · Hotline Layanan &amp; Asisten AI 24/7
                        </p>
                    </div>
                </div>
                <div class="mt-4">
                    <h2 class="text-base sm:text-lg font-bold text-[#00652C]">
                        Laporan Kinerja Layanan Pelanggan &amp; Asisten AI
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Periode: <strong>{{ \Carbon\Carbon::parse($data['periode']['dari'])->translatedFormat('d F Y') }}</strong>
                        @if ($data['periode']['dari'] !== $data['periode']['sampai'])
                            s/d <strong>{{ \Carbon\Carbon::parse($data['periode']['sampai'])->translatedFormat('d F Y') }}</strong> ({{ $data['periode']['hari'] }} Hari)
                        @else
                            (Laporan Harian)
                        @endif
                    </p>
                </div>
            </div>

            <div class="text-right shrink-0 text-xs text-slate-500 space-y-1">
                <span class="inline-block rounded-md bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-[#00652C] border border-emerald-200">
                    STATUS: VALID &amp; AKTIF
                </span>
                <p>Dicetak: {{ now()->translatedFormat('d M Y, H:i') }} WIB</p>
                <p>Oleh: <strong>{{ auth()->user()->name ?? 'Pemilik Kebun' }}</strong></p>
            </div>
        </header>

        {{-- 2. Ringkasan KPI Utama (Grid Kotak Bersih) --}}
        <section class="mt-8">
            <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">
                1. Indikator Kinerja Utama (KPI)
            </h3>
            <div class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                <div class="rounded-2xl border border-indigo-100 bg-[#FAF8FF] p-4 text-center">
                    <p class="text-[11px] font-semibold text-slate-500">Total Percakapan</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $data['kpi']['total_percakapan'] }}</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">{{ $data['kpi']['pesan_pelanggan'] }} pesan pembeli</p>
                </div>
                <div class="rounded-2xl border border-indigo-100 bg-[#FAF8FF] p-4 text-center">
                    <p class="text-[11px] font-semibold text-slate-500">Tingkat Selesai Bot</p>
                    <p class="mt-1 text-2xl font-extrabold text-[#00652C]">{{ $data['kpi']['tingkat_penyelesaian_bot'] }}%</p>
                    <p class="text-[10px] text-emerald-600 font-medium mt-0.5">Target &ge; 60%</p>
                </div>
                <div class="rounded-2xl border border-indigo-100 bg-[#FAF8FF] p-4 text-center">
                    <p class="text-[11px] font-semibold text-slate-500">Akurasi Confidence</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900">
                        {{ $data['kpi']['rata_confidence'] !== null ? round($data['kpi']['rata_confidence'] * 100, 1).'%' : '-' }}
                    </p>
                    <p class="text-[10px] text-slate-400 mt-0.5">Ambang {{ $data['ambang_confidence'] * 100 }}%</p>
                </div>
                <div class="rounded-2xl border border-indigo-100 bg-[#FAF8FF] p-4 text-center">
                    <p class="text-[11px] font-semibold text-slate-500">Kecepatan Respons</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900">
                        {{ $data['kpi']['rata_response_ms'] !== null ? number_format($data['kpi']['rata_response_ms'] / 1000, 2, ',', '.') : '-' }}s
                    </p>
                    <p class="text-[10px] text-slate-400 mt-0.5">Rata-rata respons</p>
                </div>
            </div>

            {{-- Detail Sekunder --}}
            <div class="mt-3 flex flex-wrap items-center justify-between text-xs bg-slate-50 rounded-xl px-4 py-2.5 border border-slate-200">
                <span>🤖 Pesan dijawab tuntas oleh bot: <strong>{{ $data['kpi']['dijawab_bot'] }} pesan</strong></span>
                <span>👤 Dialihkan / Dieskalasi ke staf CS: <strong>{{ $data['kpi']['dieskalasi'] }} sesi</strong></span>
            </div>
        </section>

        {{-- 3. Topik Pertanyaan Pelanggan (Intent) --}}
        <section class="mt-8">
            <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">
                2. Distribusi Topik Pertanyaan (Intent Detection)
            </h3>
            <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[10px] tracking-wider">
                        <tr>
                            <th class="px-3.5 py-2.5">Topik Pertanyaan (Label)</th>
                            <th class="px-3.5 py-2.5">Kode Intent</th>
                            <th class="px-3.5 py-2.5 text-center">Jumlah Ditanyakan</th>
                            <th class="px-3.5 py-2.5 text-center">Akurasi (Confidence)</th>
                            <th class="px-3.5 py-2.5 text-right">Status Evaluasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($data['intents'] as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3.5 py-2.5 font-bold text-slate-900">{{ $row['label'] }}</td>
                                <td class="px-3.5 py-2.5 font-mono text-slate-500 text-[11px]">{{ $row['intent'] }}</td>
                                <td class="px-3.5 py-2.5 text-center font-semibold text-slate-800">{{ $row['jumlah'] }} Pesan</td>
                                <td class="px-3.5 py-2.5 text-center font-semibold">{{ round($row['rata_confidence'] * 100, 1) }}%</td>
                                <td class="px-3.5 py-2.5 text-right">
                                    <span class="inline-flex rounded-md px-2 py-0.5 text-[10px] font-bold {{ $row['status'] === 'Tinggi' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">
                                        {{ $row['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3.5 py-4 text-center text-slate-400 italic">Belum ada data pertanyaan pelanggan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 4. Tren Harian & Kanal Masuk --}}
        <section class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-6">
            {{-- Tabel Tren Harian --}}
            <div class="sm:col-span-2">
                <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">
                    3. Riwayat Tren Aktivitas Harian
                </h3>
                <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[10px]">
                            <tr>
                                <th class="px-3 py-2">Hari / Tanggal</th>
                                <th class="px-3 py-2 text-center">Dijawab Bot</th>
                                <th class="px-3 py-2 text-center">Eskalasi CS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($data['tren']['labels'] as $idx => $label)
                                <tr>
                                    <td class="px-3 py-2 font-medium text-slate-800">{{ $label }}</td>
                                    <td class="px-3 py-2 text-center font-bold text-[#00652C]">{{ $data['tren']['dijawab_bot'][$idx] ?? 0 }}</td>
                                    <td class="px-3 py-2 text-center font-semibold text-slate-600">{{ $data['tren']['dieskalasi'][$idx] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Distribusi Kanal --}}
            <div>
                <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">
                    4. Kanal Masuk
                </h3>
                <div class="mt-3 space-y-2">
                    @forelse ($data['kanal'] as $k)
                        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
                            <span class="font-bold text-slate-800 uppercase">{{ $k['kanal'] }}</span>
                            <span class="font-extrabold text-[#00652C]">{{ $k['jumlah'] }} sesi</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic">Tidak ada data kanal.</p>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Footer / Catatan Kaki Otomatis Dokumen --}}
        <footer class="mt-12 pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-400">
            <p>© {{ date('Y') }} PT. Kebun Sayur Surabaya · Dicetak otomatis dari Dashboard Analitik Internal</p>
            <p>Halaman 1 dari 1 · Dokumen Resmi Digital</p>
        </footer>

    </main>

    {{-- Script Otomatis Cetak Saat Membuka Jika Ada Parameter ?print=1 --}}
    @if (request()->query('print') == 1)
        <script>
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 500);
            });
        </script>
    @endif

</body>
</html>
