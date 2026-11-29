@extends('layouts.admin')

@section('title', 'Analitik Layanan Pelanggan')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6" x-data="analyticsPanel">

        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Analitik Layanan Pelanggan</h1>
                <p class="mt-1 text-sm text-brand-900/70">
                    Seluruh angka di halaman ini dihitung dari tabel <span class="font-semibold">conversations</span> dan
                    <span class="font-semibold">messages</span> — bukan data contoh.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2" x-data="{ openMenu: false }">
                <span class="chip" x-show="summary" x-cloak
                      x-text="'Periode ' + (summary?.periode?.dari ?? '') + ' s/d ' + (summary?.periode?.sampai ?? '')"></span>

                {{-- Dropdown Unduh Laporan (PDF & CSV) --}}
                <div class="relative inline-block text-left" @click.outside="openMenu = false">
                    <button type="button" @click="openMenu = !openMenu" :disabled="exporting"
                            class="btn-primary !bg-[#00652C] hover:!bg-[#004d22] flex items-center gap-2 shadow-xs">
                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 3v12m0 0-4-4m4 4 4-4M4 21h16" />
                        </svg>
                        <span x-text="exporting ? 'Menyiapkan…' : 'Unduh Laporan'"></span>
                        <svg viewBox="0 0 20 20" fill="currentColor" class="size-4 transition-transform duration-150" :class="openMenu ? 'rotate-180' : ''">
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

                        {{-- Opsi 1: Unduh / Cetak Dokumen PDF --}}
                        <button type="button" @click="openMenu = false; openPrintPdf()"
                                class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-800 hover:bg-[#F2F3FF] hover:text-[#00652C] transition-colors text-left">
                            <span class="grid size-7 place-items-center rounded-lg bg-rose-50 text-rose-600 font-bold">
                                📄
                            </span>
                            <div>
                                <span class="block">Unduh Dokumen PDF</span>
                                <span class="block text-[10px] text-slate-400 font-normal">Format cetak A4 resmi</span>
                            </div>
                        </button>

                        {{-- Opsi 2: Unduh Spreadsheet CSV --}}
                        <button type="button" @click="openMenu = false; startExport()"
                                class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-800 hover:bg-[#F2F3FF] hover:text-[#00652C] transition-colors text-left">
                            <span class="grid size-7 place-items-center rounded-lg bg-emerald-50 text-emerald-600 font-bold">
                                📊
                            </span>
                            <div>
                                <span class="block">Unduh Spreadsheet (CSV)</span>
                                <span class="block text-[10px] text-slate-400 font-normal">Untuk Excel &amp; data olah</span>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filter Rentang Tanggal & Tombol Cepat --}}
        <div class="rounded-2xl border border-brand-100 bg-white p-4 shadow-xs">
            <form @submit.prevent="loadSummary()" class="flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="filter-dari" class="block text-[11px] font-semibold text-brand-900">Dari Tanggal</label>
                        <input id="filter-dari" type="date" x-model="dari"
                               class="mt-1 rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs focus:border-brand-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="filter-sampai" class="block text-[11px] font-semibold text-brand-900">Sampai Tanggal</label>
                        <input id="filter-sampai" type="date" x-model="sampai"
                               class="mt-1 rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs focus:border-brand-500 focus:outline-none">
                    </div>
                    <button type="submit" :disabled="loading" class="btn-primary !text-xs !py-2.5">
                        <span x-text="loading ? 'Memuat…' : 'Tampilkan Analitik'"></span>
                    </button>
                </div>

                {{-- Pintasan Cepat --}}
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="text-[11px] text-brand-900/60 font-medium mr-1">Pintasan:</span>
                    <button type="button" @click="setRange('today')"
                            class="rounded-lg px-2.5 py-1 font-semibold transition-colors bg-slate-100 text-slate-600 hover:bg-slate-200">
                        Hari Ini
                    </button>
                    <button type="button" @click="setRange('7days')"
                            class="rounded-lg px-2.5 py-1 font-semibold transition-colors bg-slate-100 text-slate-600 hover:bg-slate-200">
                        7 Hari
                    </button>
                    <button type="button" @click="setRange('30days')"
                            class="rounded-lg px-2.5 py-1 font-semibold transition-colors bg-slate-100 text-slate-600 hover:bg-slate-200">
                        30 Hari
                    </button>
                    <button type="button" @click="setRange('month')"
                            class="rounded-lg px-2.5 py-1 font-semibold transition-colors bg-slate-100 text-slate-600 hover:bg-slate-200">
                        Bulan Ini
                    </button>
                </div>
            </form>
        </div>

        {{-- Galat --}}
        <p x-show="error" x-cloak role="alert" class="card border-danger/30 bg-rose-50 p-4 text-sm font-medium text-danger" x-text="error"></p>

        {{-- Progres ekspor (proses, bukan skeleton) --}}
        <div x-show="exporting" x-cloak class="card p-4">
            <div class="flex items-center justify-between text-sm font-semibold text-brand-900">
                <span>Menyiapkan berkas laporan…</span>
                <span x-text="progress + '%'"></span>
            </div>
            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-brand-100" role="progressbar"
                 aria-label="Progres ekspor laporan" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="progress">
                <div class="h-full rounded-full bg-brand-700 transition-[width] duration-150 ease-linear" :style="'width:' + progress + '%'"></div>
            </div>
        </div>

        {{-- KPI --}}
        <section aria-label="Ringkasan indikator" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div class="card p-4">
                <p class="text-xs font-medium text-brand-900/70">Total Percakapan</p>
                <p class="mt-2 text-2xl font-extrabold text-brand-950" x-data="counter()" x-effect="animateTo(kpi.total_percakapan ?? 0)" x-text="display()"></p>
                <p class="mt-1 text-xs font-medium text-info" x-text="(kpi.pesan_pelanggan ?? 0) + ' pesan pelanggan'"></p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium text-brand-900/70">Tingkat Penyelesaian Bot</p>
                <p class="mt-2 flex items-baseline gap-1 text-2xl font-extrabold text-brand-950">
                    <span x-data="counter()" x-effect="animateTo(kpi.tingkat_penyelesaian_bot ?? 0, 1)" x-text="display()"></span>
                    <span class="text-sm font-semibold text-brand-900/70">%</span>
                </p>
                <p class="mt-1 text-xs font-medium text-success" x-text="'Target ≥ 60% · ' + (kpi.dieskalasi ?? 0) + ' dieskalasi'"></p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium text-brand-900/70">Rata-rata Confidence</p>
                <p class="mt-2 text-2xl font-extrabold text-brand-950" x-data="counter()" x-effect="animateTo(kpi.rata_confidence ?? 0, 2)" x-text="display()"></p>
                <p class="mt-1 text-xs font-medium text-info" x-text="'Ambang ' + (summary?.ambang_confidence ?? 0.7)"></p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium text-brand-900/70">Pesan Dijawab Bot</p>
                <p class="mt-2 text-2xl font-extrabold text-brand-950" x-data="counter()" x-effect="animateTo(kpi.dijawab_bot ?? 0)" x-text="display()"></p>
                <p class="mt-1 text-xs font-medium text-success">Tersimpan di tabel messages</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium text-brand-900/70">Rata-rata Waktu Jawab</p>
                <p class="mt-2 flex items-baseline gap-1 text-2xl font-extrabold text-brand-950">
                    <span x-text="rataResponse"></span><span class="text-sm font-semibold text-brand-900/70">s</span>
                </p>
                <p class="mt-1 text-xs font-medium text-info" x-text="'Latensi Asisten AI (' + (kpi.rata_response_ms ?? '—') + ' ms)'"></p>
            </div>
        </section>

        {{-- TREN 7 HARI — dipindah dari Kotak Masuk agar halaman itu murni operasional --}}
        <section class="card p-4" aria-label="Tren percakapan 7 hari">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-brand-950">Tren 7 Hari</h2>
                    <p class="text-xs text-brand-900/70">Balasan Asisten AI dan percakapan yang dieskalasi, dihitung per hari.</p>
                </div>
                <span class="chip">Bot vs Eskalasi</span>
            </div>
            <div class="mt-4 h-64" role="status" x-show="loading">
                <span class="sr-only">Memuat grafik tren</span>
                <div class="skeleton h-full w-full"></div>
            </div>
            <div class="mt-4 h-64" x-show="!loading" x-cloak>
                <canvas x-ref="trend" role="img"
                        aria-label="Grafik garis jumlah percakapan yang dijawab bot dan yang dieskalasi ke admin selama tujuh hari terakhir"></canvas>
            </div>
            <p class="mt-3 text-xs text-brand-900/70" x-show="!loading" x-cloak
               x-text="'Tingkat penyelesaian bot: ' + (kpi.tingkat_penyelesaian_bot ?? 0) + '% · rata-rata confidence ' + (kpi.rata_confidence ?? '—') + '.'"></p>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="card p-4" aria-label="Distribusi intent terpopuler">
                <h2 class="font-bold text-brand-950">Intent Terpopuler</h2>
                <p class="text-xs text-brand-900/70">Dihitung dari kolom intent pada balasan Asisten AI.</p>
                <div class="mt-4 h-72" role="status" x-show="loading">
                    <span class="sr-only">Memuat grafik intent</span>
                    <div class="skeleton h-full w-full"></div>
                </div>
                <div class="mt-4 h-72" x-show="!loading" x-cloak>
                    <canvas x-ref="doughnut" role="img" aria-label="Diagram donat distribusi intent paling sering ditanyakan pelanggan"></canvas>
                </div>
            </section>

            <section class="card p-4" aria-label="Percakapan per kanal">
                <h2 class="font-bold text-brand-950">Percakapan per Kanal</h2>
                <p class="text-xs text-brand-900/70">Dihitung dari kolom channel pada tabel conversations.</p>
                <div class="mt-4 h-72" role="status" x-show="loading">
                    <span class="sr-only">Memuat grafik kanal</span>
                    <div class="skeleton h-full w-full"></div>
                </div>
                <div class="mt-4 h-72" x-show="!loading" x-cloak>
                    <canvas x-ref="bar" role="img" aria-label="Diagram batang jumlah percakapan menurut kanal masuk"></canvas>
                </div>
            </section>
        </div>

        {{-- Tabel performa per intent --}}
        <section class="card overflow-hidden" aria-label="Rincian performa per intent">
            <div class="flex items-center justify-between gap-3 border-b border-brand-100 px-4 py-3">
                <h2 class="font-bold text-brand-950">Performa per Intent</h2>
                <span class="chip">Semua hitungan berasal dari database</span>
            </div>

            <template x-if="loading">
                <div role="status" class="space-y-3 p-4">
                    <span class="sr-only">Memuat tabel performa</span>
                    <div class="skeleton h-4 w-1/3"></div>
                    <div class="skeleton h-4 w-2/3"></div>
                    <div class="skeleton h-4 w-1/2"></div>
                </div>
            </template>

            <template x-if="!loading">
                <div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] text-left text-sm">
                            <caption class="sr-only">Rincian jumlah percakapan, rata-rata confidence, dan status per intent</caption>
                            <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-900/70">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Intent</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Dijawab Bot</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Rata-rata Confidence</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-brand-100">
                                <template x-for="row in intents" :key="row.intent">
                                    <tr class="transition-colors duration-150 hover:bg-brand-50/60">
                                        <th scope="row" class="px-4 py-3 font-semibold text-brand-950" x-text="row.label"></th>
                                        <td class="px-4 py-3 text-brand-900/80" x-text="row.jumlah"></td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-2">
                                                <span class="font-semibold text-brand-950" x-text="row.rata_confidence"></span>
                                                <span class="hidden h-1.5 w-24 overflow-hidden rounded-full bg-brand-100 sm:block">
                                                    <span class="block h-full rounded-full"
                                                          :class="row.rata_confidence < (summary?.ambang_confidence ?? 0.7) ? 'bg-warning' : 'bg-success'"
                                                          :style="'width:' + (row.rata_confidence * 100) + '%'"></span>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                                                  :class="row.status === 'Tinggi' ? 'bg-brand-100 text-brand-950' : 'bg-amber-50 text-warning'">
                                                <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                    <path x-show="row.status === 'Tinggi'" d="m5 13 4 4L19 7" />
                                                    <path x-show="row.status !== 'Tinggi'" d="M12 8v5m0 3h.01" />
                                                </svg>
                                                <span x-text="row.status"></span>
                                            </span>
                                        </td>
                                    </tr>
                                </template>

                                <template x-if="intents.length === 0">
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-brand-900/70">
                                            Belum ada data. Mulai percakapan lewat widget chatbot untuk mengisi laporan ini.
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <p class="border-t border-brand-100 px-4 py-3 text-xs text-brand-900/70">
                        Status memakai ikon + teks, bukan hanya warna — agar tetap terbaca oleh pengguna dengan buta warna.
                    </p>
                </div>
            </template>
        </section>
    </div>
@endsection
