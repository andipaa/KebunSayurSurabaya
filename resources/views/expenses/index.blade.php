@extends('layouts.admin')

@section('title', 'Pengeluaran Kas')

@section('content')
<div class="mx-auto max-w-7xl space-y-6" x-data="{ showModal: false, previewProof: null, proofModalImg: null }">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Pengeluaran Kas Toko</h1>
            <p class="text-sm text-brand-900/70">
                Catat biaya operasional, pembelian suplai pupuk/bibit, kemasan packing, dan bensin kurir.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.index', ['tanggal' => $hari->toDateString()]) }}" class="btn-ghost !text-xs">
                📊 Lihat Arus Kas Laporan
            </a>
            <button type="button" @click="showModal = true" class="btn-primary !text-xs !py-2.5 !px-4 shadow-sm flex items-center gap-1.5">
                <span class="text-base leading-none">+</span>
                <span>Catat Pengeluaran Baru</span>
            </button>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-2xs">
            ✓ {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs font-semibold text-rose-800 space-y-1">
            <p class="font-bold">Terjadi kesalahan input:</p>
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filter Tanggal & Kategori --}}
    <div class="card p-4">
        <form method="GET" action="{{ route('expenses.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4">
                <label for="tanggal" class="block text-xs font-semibold text-brand-900 mb-1">Pilih Tanggal</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ $hari->toDateString() }}"
                       class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
            </div>

            <div class="sm:col-span-5">
                <label for="kategori" class="block text-xs font-semibold text-brand-900 mb-1">Filter Kategori</label>
                <select id="kategori" name="kategori"
                        class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    <option value="">Semua Kategori Biaya</option>
                    @foreach ($kategoriList as $key => $label)
                        <option value="{{ $key }}" @selected($kategoriFilter === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3 flex gap-2">
                <button type="submit" class="btn-primary !text-xs !py-2.5 flex-1 text-center">
                    Filter Data
                </button>
                @if (request()->has('kategori') || request('tanggal') !== today()->toDateString())
                    <a href="{{ route('expenses.index') }}" class="btn-ghost !text-xs !py-2.5 px-3">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Kartu Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="card p-4 border-l-4 border-l-rose-500">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Pengeluaran Hari Ini ({{ $hari->format('d M Y') }})</p>
            <p class="mt-1 text-2xl font-extrabold text-rose-600">Rp{{ number_format($totalPengeluaranHari, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-brand-900/60">{{ $expenses->count() }} transaksi biaya tercatat</p>
        </div>

        <div class="card p-4 border-l-4 border-l-amber-500">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Total Pengeluaran Bulan Ini ({{ $hari->translatedFormat('F Y') }})</p>
            <p class="mt-1 text-2xl font-extrabold text-brand-950">Rp{{ number_format($totalBulanIni, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-brand-900/60">Akumulasi pengeluaran operasional</p>
        </div>

        <div class="card p-4 bg-brand-50/50 flex flex-col justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Kategori Terbanyak</p>
                <p class="mt-1 text-sm font-bold text-brand-950">
                    {{ $expenses->groupBy('category')->sortByDesc->count()->keys()->first() ? ($kategoriList[$expenses->groupBy('category')->sortByDesc->count()->keys()->first()] ?? '—') : 'Belum ada data' }}
                </p>
            </div>
            <p class="text-[11px] text-brand-900/70 mt-2">Seluruh pengeluaran otomatis memotong laba kasir di laporan.</p>
        </div>
    </div>

    {{-- Tabel Pengeluaran --}}
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-brand-100 px-4 py-3 bg-white">
            <h2 class="font-bold text-brand-950 text-sm">Daftar Pengeluaran ({{ $hari->format('d/m/Y') }})</h2>
            <span class="rounded-full bg-brand-100 text-brand-800 text-[11px] font-bold px-2.5 py-0.5">
                {{ $expenses->count() }} Data
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-brand-50/70 uppercase tracking-wide text-brand-900/70 text-[10px] border-b border-brand-100">
                    <tr>
                        <th class="px-4 py-3 font-bold">Waktu</th>
                        <th class="px-4 py-3 font-bold">Kategori</th>
                        <th class="px-4 py-3 font-bold">Rincian Pengeluaran</th>
                        <th class="px-4 py-3 font-bold">Dicatat Oleh</th>
                        <th class="px-4 py-3 font-bold">Struk / Bukti</th>
                        <th class="px-4 py-3 text-right font-bold">Nominal (Rp)</th>
                        <th class="px-4 py-3 text-center font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-100">
                    @forelse ($expenses as $item)
                        <tr class="hover:bg-brand-50/40 transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap text-brand-900/70 font-mono text-[11px]">
                                {{ $item->created_at->format('H:i') }} WIB
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="rounded-full bg-rose-50 border border-rose-200 text-rose-800 px-2 py-0.5 text-[10px] font-bold">
                                    {{ $item->categoryLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-brand-950 font-medium max-w-xs break-words">
                                {{ $item->description }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-brand-900/70 text-[11px]">
                                {{ $item->user?->name ?? 'Kasir / Sistem' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($item->receiptProofUrl())
                                    <button type="button" @click="proofModalImg = '{{ $item->receiptProofUrl() }}'"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-brand-700 hover:text-brand-950 hover:underline">
                                        <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                            <circle cx="8.5" cy="8.5" r="1.5"/>
                                            <polyline points="21 15 16 10 5 21"/>
                                        </svg>
                                        <span>Lihat Foto</span>
                                    </button>
                                @else
                                    <span class="text-brand-900/40 text-[11px]">Tidak ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right font-extrabold text-rose-600 text-sm">
                                - Rp{{ number_format((float) $item->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <form method="POST" action="{{ route('expenses.destroy', $item) }}" onsubmit="return confirm('Hapus catatan pengeluaran ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 p-1 rounded-lg hover:bg-rose-50" title="Hapus catatan">
                                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M3 6h18m-2 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                        </svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-brand-900/60">
                                Tidak ada catatan pengeluaran kas pada tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah Pengeluaran Baru --}}
    <div x-show="showModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs"
         @keydown.escape.window="showModal = false">
        <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl border border-brand-200 space-y-4"
             @click.outside="showModal = false">
            <div class="flex items-center justify-between border-b border-brand-100 pb-3">
                <div class="flex items-center gap-2">
                    <span class="grid size-8 place-items-center rounded-xl bg-rose-600 text-white font-bold text-sm">💸</span>
                    <div>
                        <h3 class="font-extrabold text-base text-brand-950">Catat Pengeluaran Kas</h3>
                        <p class="text-[11px] text-brand-900/70">Beban suplai kebun, bibit, nutrisi, atau biaya kurir.</p>
                    </div>
                </div>
                <button type="button" @click="showModal = false" class="rounded-xl p-1 text-brand-400 hover:text-brand-950 font-bold">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="spent_at" class="block text-xs font-semibold text-brand-900 mb-1">Tanggal Pengeluaran:</label>
                        <input type="date" id="spent_at" name="spent_at" value="{{ $hari->toDateString() }}" required
                               class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="modal_kategori" class="block text-xs font-semibold text-brand-900 mb-1">Kategori Biaya:</label>
                        <select id="modal_kategori" name="category" required
                                class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                            @foreach ($kategoriList as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="amount" class="block text-xs font-semibold text-brand-900 mb-1">Nominal Biaya (Rp):</label>
                    <div class="relative">
                        <span class="absolute left-3 top-2 text-xs font-bold text-brand-900/60">Rp</span>
                        <input type="number" id="amount" name="amount" min="500" step="500" required placeholder="mis. 45000"
                               class="w-full rounded-xl border border-brand-200 bg-white pl-9 pr-3 py-2 text-sm font-bold text-rose-600 focus:border-brand-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-brand-900 mb-1">Keterangan / Rincian Pengeluaran:</label>
                    <input type="text" id="description" name="description" required placeholder="mis. Beli nutrisi AB Mix 5 liter & botol spray"
                           class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                </div>

                <div>
                    <label for="receipt_proof" class="block text-xs font-semibold text-brand-900 mb-1">Foto Nota / Kuitansi (Opsional):</label>
                    <input type="file" id="receipt_proof" name="receipt_proof" accept="image/jpeg,image/png,image/webp"
                           @change="const file = $event.target.files[0]; if (file) { previewProof = URL.createObjectURL(file) }"
                           class="block w-full text-xs text-brand-900 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                    <template x-if="previewProof">
                        <div class="mt-2 text-center">
                            <img :src="previewProof" class="size-24 object-cover rounded-xl border border-brand-200 mx-auto">
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-brand-100">
                    <button type="button" @click="showModal = false" class="btn-ghost !text-xs !py-2">
                        Batal
                    </button>
                    <button type="submit" class="btn-primary !bg-rose-600 hover:!bg-rose-700 !text-xs !py-2 !px-4">
                        Simpan Pengeluaran
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Lightbox Preview Foto Struk --}}
    <div x-show="proofModalImg" x-cloak
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
         @keydown.escape.window="proofModalImg = null"
         @click="proofModalImg = null">
        <div class="relative max-w-lg w-full rounded-3xl bg-white p-4 shadow-2xl space-y-3" @click.stop>
            <div class="flex items-center justify-between border-b border-brand-100 pb-2">
                <span class="text-xs font-extrabold text-brand-950">Foto Kuitansi / Bukti Nota</span>
                <button type="button" @click="proofModalImg = null" class="rounded-lg p-1 text-brand-400 hover:text-brand-950 font-bold">
                    ✕
                </button>
            </div>
            <img :src="proofModalImg" class="w-full max-h-[70vh] object-contain rounded-xl bg-brand-50 border border-brand-200">
        </div>
    </div>

    @include('partials.log-cleanup', [
        'logRoute'       => 'log.expenses.destroy',
        'logLabel'       => 'pengeluaran',
        'logItems'       => $semuaExpenseLog,
        'logDateCol'     => 'spent_at',
        'logExtraHeader' => 'Keterangan',
        'logDescCol'     => 'description',
    ])
</div>
@endsection
