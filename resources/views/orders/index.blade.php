@extends('layouts.admin')

@section('title', 'Daftar Pesanan')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">

        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Daftar Pesanan</h1>
                <p class="mt-1 text-sm text-brand-900/70">Semua transaksi kasir, lengkap dengan status dan rinciannya.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('orders.manage') }}"
                   class="btn-ghost border border-brand-200 bg-white !text-sm">
                    Kelola Pesanan
                </a>
                <a href="{{ route('pos.index') }}" class="btn-primary">Buka Kasir</a>
            </div>
        </div>

        <section class="grid gap-4 sm:grid-cols-4" aria-label="Ringkasan hari ini">
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Transaksi Hari Ini</p>
                <p class="mt-1 text-2xl font-extrabold text-brand-950">{{ $ringkasan['jumlah'] }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Omzet Hari Ini</p>
                <p class="mt-1 text-2xl font-extrabold text-brand-700">Rp{{ number_format($ringkasan['omzet'], 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Menunggu Verifikasi</p>
                <p class="mt-1 text-2xl font-extrabold {{ ($ringkasan['menunggu'] ?? 0) > 0 ? 'text-amber-600' : 'text-brand-950' }}">
                    {{ $ringkasan['menunggu'] ?? 0 }}
                </p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-900/60">Dibatalkan</p>
                <p class="mt-1 text-2xl font-extrabold text-danger">{{ $ringkasan['dibatalkan'] }}</p>
            </div>
        </section>

        <form method="GET" action="{{ route('orders.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[200px] flex-1">
                <label for="q" class="block text-xs font-semibold text-brand-900">Cari</label>
                <input id="q" name="q" type="search" value="{{ $cari }}" placeholder="Nomor invoice atau nama pelanggan…"
                       class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
            </div>
            <div>
                <label for="status" class="block text-xs font-semibold text-brand-900">Status</label>
                <select id="status" name="status"
                        class="mt-1 rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    @foreach ([
                        'semua' => 'Semua Status',
                        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
                        'dikonfirmasi' => 'Dikonfirmasi (Disiapkan)',
                        'dikirim' => 'Dikirim / Siap Diambil',
                        'dibayar' => 'Selesai & Lunas',
                        'dibatalkan' => 'Dibatalkan',
                    ] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal" class="block text-xs font-semibold text-brand-900">Tanggal</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ $tanggal }}"
                       class="mt-1 rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
            </div>
            <button type="submit" class="btn-primary">Terapkan</button>
            @if ($cari !== '' || $status !== 'semua' || $tanggal !== '')
                <a href="{{ route('orders.index') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Reset</a>
            @endif
        </form>

        <section class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-brand-50/70 text-xs uppercase tracking-wide text-brand-900/70">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold">Invoice</th>
                            <th class="px-4 py-2.5 font-semibold">Waktu</th>
                            <th class="px-4 py-2.5 font-semibold">Pelanggan</th>
                            <th class="px-4 py-2.5 font-semibold">Kasir</th>
                            <th class="px-4 py-2.5 font-semibold">Bayar</th>
                            <th class="px-4 py-2.5 font-semibold">Total</th>
                            <th class="px-4 py-2.5 font-semibold">Status</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-100">
                        @forelse ($pesanan as $o)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-brand-950">
                                    <a href="{{ route('orders.show', $o) }}" class="hover:text-brand-700">{{ $o->invoice_no }}</a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-brand-900/80">{{ $o->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-brand-900/80">{{ $o->nameForReceipt() }}</td>
                                <td class="px-4 py-3 text-brand-900/80">{{ $o->kasir?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-brand-900/80">
                                    <div class="flex items-center gap-1.5">
                                        <span>{{ $o->paymentLabel() }}</span>
                                        @if ($o->payment_proof)
                                            <a href="{{ route('file.view', ['path' => ltrim($o->payment_proof, '/') ]) }}" target="_blank" rel="noopener noreferrer"
                                               class="rounded bg-brand-100 p-0.5 text-brand-700 hover:bg-brand-200" title="Ada bukti transfer/QRIS">
                                                <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                                    <polyline points="21 15 16 10 5 21"></polyline>
                                                </svg>
                                            </a>
                                        @endif
                                    </div>
                                    <span class="text-[10px] font-medium text-brand-900/60 block mt-0.5">
                                        {{ $o->shipping_type === 'pickup' ? '🏪 Ambil Sendiri' : '🛵 Kurir Kebun' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-semibold text-brand-950">Rp{{ number_format((float) $o->total, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full border px-2.5 py-1 text-[11px] font-bold {{ $o->statusBadge() }}">
                                        {{ $o->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('orders.show', $o) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-brand-200 px-2.5 py-1.5 text-xs font-semibold text-brand-900 hover:bg-brand-50">
                                        @if ($o->status === \App\Models\Order::STATUS_PENDING)
                                            <span class="size-1.5 rounded-full bg-amber-500"></span>
                                            Konfirmasi
                                        @elseif ($o->status === \App\Models\Order::STATUS_CONFIRMED)
                                            <span class="size-1.5 rounded-full bg-indigo-500"></span>
                                            {{ $o->isPickup() ? 'Siap Diambil' : 'Kirim' }}
                                        @elseif ($o->status === \App\Models\Order::STATUS_SHIPPED)
                                            <span class="size-1.5 rounded-full {{ $o->isPickup() ? 'bg-emerald-500' : 'bg-sky-500' }}"></span>
                                            Selesaikan
                                        @else
                                            Detail
                                        @endif
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-brand-900/60">
                                    Belum ada transaksi yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($pesanan->hasPages())
                <div class="border-t border-brand-100 px-4 py-3">{{ $pesanan->links() }}</div>
            @endif
        </section>

        @include('partials.log-cleanup', [
            'logRoute'       => 'log.orders.destroy',
            'logLabel'       => 'pesanan',
            'logItems'       => $semuaOrderLog,
            'logDateCol'     => 'created_at',
            'logExtraHeader' => 'Invoice',
            'logDescCol'     => 'invoice_no',
        ])
    </div>
@endsection
