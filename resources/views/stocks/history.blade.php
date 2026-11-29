@extends('layouts.admin')

@section('title', 'Riwayat Perubahan Stok')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">

        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Riwayat Perubahan Stok</h1>
                <p class="mt-1 max-w-2xl text-sm text-brand-900/70">
                    Catatan siapa mengubah stok, kapan, berapa banyak, dan alasannya. Dipakai untuk menelusuri
                    selisih saat stok opname.
                </p>
            </div>
            <a href="{{ route('stocks.index') }}" class="btn-ghost">Kembali ke Kelola Stok</a>
        </div>

        @isset($terpilih)
            <div class="card flex flex-wrap items-center gap-3 px-4 py-3">
                <p class="text-sm text-brand-900">
                    Menampilkan riwayat untuk
                    <span class="font-bold text-brand-950">{{ $terpilih->name }}</span>
                    (stok sekarang {{ $terpilih->formattedStock() }} {{ $terpilih->unit }}).
                </p>
                <a href="{{ route('stocks.history') }}" class="ml-auto text-xs font-semibold text-brand-700 hover:text-brand-800">Tampilkan semua produk</a>
            </div>
        @endisset

        <section class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-brand-50/70 text-xs uppercase tracking-wide text-brand-900/70">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold">Waktu</th>
                            <th class="px-4 py-2.5 font-semibold">Produk</th>
                            <th class="px-4 py-2.5 font-semibold">Jenis</th>
                            <th class="px-4 py-2.5 font-semibold">Perubahan</th>
                            <th class="px-4 py-2.5 font-semibold">Stok</th>
                            <th class="px-4 py-2.5 font-semibold">Oleh</th>
                            <th class="px-4 py-2.5 font-semibold">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-100">
                        @forelse ($gerak as $g)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 text-brand-900/80">
                                    {{ $g->created_at?->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-4 py-3 font-semibold text-brand-950">
                                    @if ($g->product)
                                        <a href="{{ route('stocks.product', $g->product) }}" class="hover:text-brand-700">{{ $g->product->name }}</a>
                                    @else
                                        <span class="text-brand-900/50">Produk dihapus</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold
                                        @class([
                                            'bg-emerald-50 text-brand-700' => $g->type === \App\Models\StockMovement::TYPE_IN,
                                            'bg-rose-50 text-danger' => $g->type === \App\Models\StockMovement::TYPE_OUT,
                                            'bg-amber-50 text-warning' => $g->type === \App\Models\StockMovement::TYPE_OPNAME,
                                        ])">
                                        {{ $g->typeLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono font-semibold {{ (float) $g->quantity >= 0 ? 'text-brand-700' : 'text-danger' }}">
                                    {{ $g->formattedQuantity() }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-brand-900/80">
                                    {{ rtrim(rtrim(number_format((float) $g->stock_before, 2, ',', '.'), '0'), ',') }}
                                    →
                                    <span class="font-semibold text-brand-950">{{ rtrim(rtrim(number_format((float) $g->stock_after, 2, ',', '.'), '0'), ',') }}</span>
                                </td>
                                <td class="px-4 py-3 text-brand-900/80">{{ $g->user?->name ?? 'Sistem' }}</td>
                                <td class="px-4 py-3 text-brand-900/70">{{ $g->note ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-brand-900/60">
                                    Belum ada perubahan stok tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($gerak->hasPages())
                <div class="border-t border-brand-100 px-4 py-3">
                    {{ $gerak->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
