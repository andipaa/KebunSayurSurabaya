@extends('layouts.site')

@section('title', 'Edukasi & Tips Sayur Hidroponik — Kebun Sayur Surabaya')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 space-y-8">

    {{-- Header Banner --}}
    <div class="rounded-3xl bg-linear-to-br from-brand-900 via-brand-800 to-brand-950 p-8 sm:p-12 text-white shadow-xl relative overflow-hidden">
        <div class="relative z-10 max-w-2xl space-y-3">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-brand-200 backdrop-blur-xs">
                <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/></svg> Edukasi &amp; Tips Hidroponik
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                Pintar Memilih &amp; Merawat Sayur Hidroponik
            </h1>
            <p class="text-sm text-brand-100/80 leading-relaxed">
                Kumpulan panduan praktis dari kebun kami: cara simpan sayur tahan lama, kreasi resep salad segar, hingga tips budidaya hidroponik di pekarangan rumah.
            </p>
        </div>
        <div class="absolute -right-10 -bottom-10 opacity-10 pointer-events-none">
            <svg viewBox="0 0 24 24" class="size-32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
        </div>
    </div>

    {{-- Filter Tab & Link Kembali ke Beranda --}}
    <div class="space-y-4 border-b border-brand-100 pb-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('articles.index') }}"
                   class="rounded-full px-4 py-1.5 text-xs font-bold transition-colors {{ empty($kategori) ? 'bg-[#00652C] text-white' : 'bg-[#F2F3FF] text-slate-700 hover:bg-[#00652C] hover:text-white' }}">
                    Semua Topik
                </a>
                @foreach ($categories as $cat)
                    <a href="{{ route('articles.index', ['category' => $cat]) }}"
                       class="rounded-full px-4 py-1.5 text-xs font-bold transition-colors {{ $kategori === $cat ? 'bg-[#00652C] text-white' : 'bg-[#F2F3FF] text-slate-700 hover:bg-[#00652C] hover:text-white' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>

            <a href="{{ route('landing') }}#articles" class="text-xs font-semibold text-[#00652C] hover:text-[#004d22] hover:underline">
                ← Kembali ke Beranda
            </a>
        </div>

        {{-- Form Pencarian Artikel --}}
        <div>
            <form method="GET" action="{{ route('articles.index') }}" class="flex items-center gap-2">
                @if ($kategori)
                    <input type="hidden" name="category" value="{{ $kategori }}">
                @endif
                <input type="search" name="q" value="{{ $cari }}" placeholder="Cari artikel..."
                       class="rounded-xl border border-indigo-100 bg-white px-3.5 py-1.5 text-xs focus:border-[#00652C] focus:outline-none w-56 sm:w-72 shadow-2xs">
                <button type="submit" class="btn-primary !bg-[#00652C] hover:!bg-[#004d22] !text-xs !py-1.5 !px-3.5">Cari</button>
            </form>
        </div>
    </div>

    {{-- Grid Kartu Artikel --}}
    <div id="grid-artikel" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($articles as $art)
            <article class="card kartu-poles overflow-hidden flex flex-col justify-between hover:shadow-lg transition-all group">
                <div>
                    <a href="{{ route('articles.show', $art->slug) }}" class="block relative h-48 w-full bg-brand-100 overflow-hidden">
                        <img src="{{ $art->imageUrl() }}" alt="{{ $art->title }}"
                             class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300">
                        <span class="absolute top-3 left-3 rounded-full bg-white/90 backdrop-blur-xs px-2.5 py-0.5 text-[10px] font-bold text-brand-950 shadow-2xs">
                            {{ $art->category }}
                        </span>
                    </a>

                    <div class="p-5 space-y-2">
                        <p class="text-[11px] text-brand-900/60 font-medium flex items-center gap-2">
                            <span>{{ $art->published_at ? $art->published_at->translatedFormat('d M Y') : '' }}</span>
                            <span>•</span>
                            <span>{{ $art->readingTime() }}</span>
                        </p>
                        <h2 class="text-base font-extrabold text-brand-950 group-hover:text-brand-700 transition-colors line-clamp-2 leading-snug">
                            <a href="{{ route('articles.show', $art->slug) }}">
                                {{ $art->title }}
                            </a>
                        </h2>
                        <p class="text-xs text-brand-900/75 line-clamp-3 leading-relaxed">
                            {{ $art->excerpt }}
                        </p>
                    </div>
                </div>

                <div class="p-5 pt-0">
                    <a href="{{ route('articles.show', $art->slug) }}"
                       class="text-xs font-bold text-brand-700 group-hover:text-brand-900 inline-flex items-center gap-1">
                        <span>Baca Selengkapnya</span>
                        <span class="transition-transform group-hover:translate-x-1">→</span>
                    </a>
                </div>
            </article>
        @empty
            <div class="col-span-full py-16 text-center space-y-3">
                <svg viewBox="0 0 24 24" class="mx-auto size-10 block" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/></svg>
                <p class="font-extrabold text-brand-950 text-base">Belum Ada Artikel yang Sesuai</p>
                <p class="text-xs text-brand-900/60 max-w-md mx-auto">
                    Artikel dengan topik yang Anda cari belum tersedia. Coba gunakan kata kunci lain atau lihat semua artikel.
                </p>
                <a href="{{ route('articles.index') }}" class="btn-primary !text-xs inline-flex mt-2">
                    Kembali ke Semua Artikel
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
