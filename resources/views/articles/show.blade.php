@extends('layouts.site')

@section('title', $article->title . ' — Kebun Sayur Surabaya')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 space-y-8">

    {{-- Navigasi Breadcrumbs & Tombol Kembali --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="flex items-center gap-2 text-xs text-brand-900/60">
            <a href="{{ route('landing') }}" class="hover:text-brand-950">Home</a>
            <span>/</span>
            <a href="{{ route('articles.index') }}" class="hover:text-brand-950">Edukasi &amp; Tips</a>
            <span>/</span>
            <span class="text-brand-950 font-semibold truncate max-w-xs">{{ $article->title }}</span>
        </nav>

        <a href="{{ route('articles.index') }}"
           class="inline-flex items-center gap-1.5 rounded-full border border-indigo-100 bg-[#F2F3FF] px-3.5 py-1.5 text-xs font-bold text-[#00652C] hover:bg-[#00652C] hover:text-white transition-all shadow-2xs">
            <span>←</span>
            <span>Semua Artikel</span>
        </a>
    </div>

    {{-- Artikel Header --}}
    <div class="space-y-4">
        <div class="flex items-center gap-2.5">
            <span class="rounded-full bg-brand-100 text-brand-800 text-[11px] font-extrabold px-3 py-1">
                {{ $article->category }}
            </span>
            <span class="text-xs text-brand-900/60">
                {{ $article->published_at ? $article->published_at->translatedFormat('d F Y') : '' }}
            </span>
            <span class="text-xs text-brand-900/40">•</span>
            <span class="text-xs text-brand-900/60 font-medium">{{ $article->readingTime() }}</span>
        </div>

        <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-brand-950 leading-tight">
            {{ $article->title }}
        </h1>

        <div class="flex items-center justify-between border-y border-brand-100 py-3">
            <div class="flex items-center gap-2.5 text-xs">
                <span class="grid size-8 place-items-center rounded-full bg-brand-700 text-white font-bold text-xs">
                    {{ strtoupper(substr($article->author?->name ?? 'K', 0, 1)) }}
                </span>
                <div>
                    <span class="font-bold text-brand-950 block">{{ $article->author?->name ?? 'Tim Ahli Kebun' }}</span>
                    <span class="text-[10px] text-brand-900/60">Praktisi Hidroponik Surabaya</span>
                </div>
            </div>

            {{-- Tombol Bagikan WhatsApp --}}
            <a href="https://api.whatsapp.com/send?text={{ urlencode($article->title . ' - ' . url()->current()) }}"
               target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-900 hover:bg-emerald-100 transition-colors shadow-2xs">
                <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/><path d="m15 6 2.5-2.5M17.5 3.5H14M17.5 3.5V7"/></svg>
                <span>Bagikan ke WhatsApp</span>
            </a>
        </div>
    </div>

    {{-- Foto Sampul --}}
    @if ($article->image)
        <div class="rounded-3xl overflow-hidden border border-brand-200 bg-brand-50 shadow-md">
            <img src="{{ $article->imageUrl() }}" alt="{{ $article->title }}"
                 class="w-full max-h-[460px] object-cover">
        </div>
    @endif

    {{-- Konten Utama Artikel --}}
    <div class="prose max-w-none text-brand-950/90 text-sm sm:text-base leading-relaxed space-y-4 font-normal">
        @if ($article->excerpt)
            <p class="text-base sm:text-lg font-semibold text-brand-900 border-l-4 border-brand-600 pl-4 py-1 italic bg-brand-50/50 rounded-r-xl">
                {{ $article->excerpt }}
            </p>
        @endif

        <div class="whitespace-pre-line space-y-4">
            {!! nl2br(e($article->body)) !!}
        </div>
    </div>

    {{-- Banner Belanja Sayur Segar --}}
    <div class="rounded-3xl border border-brand-200 bg-linear-to-r from-brand-50 via-white to-brand-50 p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between gap-6 shadow-sm">
        <div class="space-y-1 text-center sm:text-left">
            <span class="text-xs font-bold text-brand-700 uppercase tracking-wide">Panen Segar Setiap Hari</span>
            <h3 class="text-lg sm:text-xl font-extrabold text-brand-950">Ingin Sayur Hidroponik Segar &amp; Bersih?</h3>
            <p class="text-xs text-brand-900/70 max-w-md">
                Pesan langsung lewat keranjang online kami. Dipanen di hari yang sama, timbang riil di tempat, bayar COD saat tiba.
            </p>
        </div>
        <a href="{{ route('landing') }}#produk" class="btn-primary !text-xs !py-3 !px-5 whitespace-nowrap shadow-md">
            Pesan Sayur Sekarang →
        </a>
    </div>

    {{-- Artikel Terkait --}}
    @if ($relatedArticles->isNotEmpty())
        <div class="space-y-4 pt-6 border-t border-brand-100">
            <h3 class="font-extrabold text-lg text-brand-950">Baca Artikel Terkait Lainnya</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                @foreach ($relatedArticles as $rel)
                    <a href="{{ route('articles.show', $rel->slug) }}" class="card p-4 hover:border-brand-300 transition-colors space-y-2 block group">
                        <span class="text-[10px] font-bold text-brand-700 block">{{ $rel->category }}</span>
                        <h4 class="text-xs font-bold text-brand-950 group-hover:text-brand-700 line-clamp-2">
                            {{ $rel->title }}
                        </h4>
                        <span class="text-[10px] text-brand-900/50 block">{{ $rel->readingTime() }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
