@extends('layouts.admin')

@section('title', 'Kelola Artikel Edukasi')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Kelola Artikel Edukasi</h1>
            <p class="text-sm text-brand-900/70">
                Tulis tips menanam hidroponik, resep olahan sayur, atau edukasi gizi untuk website publik.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('articles.index') }}" target="_blank" class="btn-ghost !text-xs">
                🌐 Lihat di Website ↗
            </a>
            <a href="{{ route('admin.articles.create') }}" class="btn-primary !text-xs !py-2.5 !px-4 shadow-sm flex items-center gap-1.5">
                <span class="text-base leading-none">+</span>
                <span>Tulis Artikel Baru</span>
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-2xs">
            ✓ {{ session('status') }}
        </div>
    @endif

    {{-- Filter & Pencarian --}}
    <div class="card p-4">
        <form method="GET" action="{{ route('admin.articles.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6">
                <label for="q" class="block text-xs font-semibold text-brand-900 mb-1">Cari Judul / Cuplikan</label>
                <input id="q" name="q" type="search" value="{{ $cari }}" placeholder="mis. Selada, Nutrisi..."
                       class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
            </div>

            <div class="sm:col-span-4">
                <label for="category" class="block text-xs font-semibold text-brand-900 mb-1">Filter Kategori</label>
                <select id="category" name="category"
                        class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected($kategori === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="btn-primary !text-xs !py-2.5 flex-1 text-center">
                    Cari
                </button>
                @if ($cari || $kategori)
                    <a href="{{ route('admin.articles.index') }}" class="btn-ghost !text-xs !py-2.5 px-3">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Daftar Artikel Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($articles as $art)
            <div class="card overflow-hidden flex flex-col justify-between hover:border-brand-300 transition-colors">
                <div>
                    <div class="relative h-44 w-full bg-brand-100 overflow-hidden">
                        <img src="{{ $art->imageUrl() }}" alt="{{ $art->title }}"
                             class="h-full w-full object-cover">
                        <span class="absolute top-3 left-3 rounded-full bg-white/90 backdrop-blur-xs px-2.5 py-0.5 text-[10px] font-bold text-brand-950 shadow-2xs">
                            {{ $art->category }}
                        </span>
                        @if ($art->is_published)
                            <span class="absolute top-3 right-3 rounded-full bg-emerald-600 text-white px-2 py-0.5 text-[9px] font-bold shadow-2xs">
                                Tayang
                            </span>
                        @else
                            <span class="absolute top-3 right-3 rounded-full bg-slate-600 text-white px-2 py-0.5 text-[9px] font-bold shadow-2xs">
                                Draft
                            </span>
                        @endif
                    </div>

                    <div class="p-4 space-y-2">
                        <div class="flex items-center justify-between text-[11px] text-slate-500 font-medium">
                            <span class="flex items-center gap-1">
                                <svg class="size-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>{{ $art->published_at ? $art->published_at->translatedFormat('d M Y') : ($art->created_at ? $art->created_at->translatedFormat('d M Y') : 'Draft') }}</span>
                            </span>
                            <span>{{ $art->readingTime() }}</span>
                        </div>
                        <h2 class="text-sm font-extrabold text-brand-950 line-clamp-2 leading-snug">
                            {{ $art->title }}
                        </h2>
                        <p class="text-xs text-brand-900/70 line-clamp-3 leading-relaxed">
                            {{ $art->excerpt }}
                        </p>
                    </div>
                </div>

                <div class="p-4 pt-2 border-t border-brand-100 flex items-center justify-between text-xs">
                    <span class="text-[11px] text-brand-900/60">
                        Oleh: {{ $art->author?->name ?? 'Tim Kebun' }}
                    </span>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.articles.edit', $art) }}" class="rounded-lg border border-brand-200 px-2 py-1 text-[11px] font-semibold text-brand-800 hover:bg-brand-50">
                            Edit
                        </a>
                        <form method="POST" action="{{ route('admin.articles.destroy', $art) }}" onsubmit="return confirm('Hapus artikel ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full card p-10 text-center text-brand-900/60">
                <span class="text-3xl block mb-2">📰</span>
                <p class="font-bold text-sm text-brand-950">Belum Ada Artikel</p>
                <p class="text-xs mt-1">Mulai tulis artikel pertama untuk mengedukasi pelanggan kebun.</p>
                <a href="{{ route('admin.articles.create') }}" class="btn-primary !text-xs mt-4 inline-flex">
                    + Buat Artikel Pertama
                </a>
            </div>
        @endforelse
    </div>

    @if ($articles->hasPages())
        <div class="pt-2">
            {{ $articles->links() }}
        </div>
    @endif
</div>
@endsection
