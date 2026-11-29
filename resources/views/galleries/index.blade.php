@extends('layouts.site')

@section('title', 'Galeri & Video Dokumentasi Kebun — Kebun Sayur Surabaya')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 space-y-10"
     x-data="{
        activeModal: false,
        modalItem: null,
        openMedia(item) {
            this.modalItem = item;
            this.activeModal = true;
            if (item.source_type === 'instagram') {
                this.$nextTick(() => {
                    if (window.instgrm) {
                        window.instgrm.Embeds.process();
                    } else {
                        const s = document.createElement('script');
                        s.src = 'https://www.instagram.com/embed.js';
                        s.async = true;
                        s.onload = () => {
                            if (window.instgrm) window.instgrm.Embeds.process();
                        };
                        document.head.appendChild(s);
                    }
                });
            }
        },
        closeMedia() {
            this.activeModal = false;
            this.modalItem = null;
        }
     }">

    {{-- Header Banner --}}
    <div class="rounded-3xl bg-linear-to-br from-brand-900 via-brand-800 to-brand-950 p-8 sm:p-12 text-white shadow-xl relative overflow-hidden">
        <div class="relative z-10 max-w-2xl space-y-3">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-brand-200 backdrop-blur-xs">
                <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5"/><rect x="2" y="6" width="14" height="12" rx="2"/></svg> Dokumentasi &amp; Video Kebun
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                Galeri Multimedia Kebun Sayur Surabaya
            </h1>
            <p class="text-sm text-brand-100/80 leading-relaxed">
                Jelajahi video aktivitas panen pagi, instalasi hidroponik modern di Wonocolo, dan keseruan edukasi berkebun ramah lingkungan tanpa pestisida kimia.
            </p>
        </div>
        <div class="absolute -right-8 -bottom-8 opacity-10 pointer-events-none">
            <svg viewBox="0 0 24 24" class="size-32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
        </div>
    </div>

    {{-- Filter Tab --}}
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-brand-100 pb-5">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('galleries.index', ['tab' => 'semua']) }}"
               class="rounded-full px-4 py-1.5 text-xs font-bold transition-colors {{ $kategori === 'semua' ? 'bg-brand-700 text-white' : 'bg-brand-50 text-brand-900/80 hover:bg-brand-100' }}">
                Semua Konten ({{ $counts['semua'] }})
            </a>
            <a href="{{ route('galleries.index', ['tab' => 'video']) }}"
               class="rounded-full px-4 py-1.5 text-xs font-bold transition-colors flex items-center gap-1 {{ $kategori === 'video' ? 'bg-brand-700 text-white' : 'bg-brand-50 text-brand-900/80 hover:bg-brand-100' }}">
                <span>Video Sosmed</span>
                <span class="rounded-full bg-rose-500 text-white text-[9px] px-1 py-0.2">{{ $counts['video'] }}</span>
            </a>
            <a href="{{ route('galleries.index', ['tab' => 'foto']) }}"
               class="rounded-full px-4 py-1.5 text-xs font-bold transition-colors {{ $kategori === 'foto' ? 'bg-brand-700 text-white' : 'bg-brand-50 text-brand-900/80 hover:bg-brand-100' }}">
                Foto Kebun ({{ $counts['foto'] }})
            </a>
        </div>

        <a href="{{ route('landing') }}#gallery" class="text-xs font-semibold text-brand-700 hover:text-brand-900">
            ← Kembali ke Beranda
        </a>
    </div>

    {{-- Grid Konten Galeri --}}
    <div id="grid-galeri" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($galleries as $item)
            @php
                $itemPayload = [
                    'id' => $item->id,
                    'title' => $item->title,
                    'type' => $item->type,
                    'source_type' => $item->source_type,
                    'badge' => $item->getBadgeLabel(),
                    'color' => $item->getBadgeColor(),
                    'description' => $item->description,
                    'thumb' => $item->getThumbnailUrl(),
                    'media_url' => $item->getMediaUrl(),
                    'embed_url' => $item->getEmbedUrl(),
                    'instagram_url' => $item->getInstagramPermalink(),
                    'video_url' => $item->video_url,
                ];
            @endphp
            <div class="card kartu-poles overflow-hidden flex flex-col justify-between hover:shadow-lg transition-all group border border-brand-100 cursor-pointer"
                 @click="openMedia({{ json_encode($itemPayload) }})">
                <div>
                    <div class="relative aspect-video w-full bg-brand-950 overflow-hidden">
                        <img src="{{ $item->getThumbnailUrl() }}" alt="{{ $item->title }}"
                             loading="lazy"
                             class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-500">

                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent pointer-events-none"></div>

                        {{-- Badge Sumber --}}
                        <span class="absolute top-3 left-3 rounded-md px-2.5 py-0.5 text-[10px] font-bold shadow-xs {{ $item->getBadgeColor() }}">
                            {{ $item->getBadgeLabel() }}
                        </span>

                        @if ($item->type === 'video')
                            <div class="absolute inset-0 flex items-center justify-center">
                                <span class="size-12 rounded-full bg-white/90 text-brand-950 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                                    <svg viewBox="0 0 24 24" class="size-6 ml-0.5 fill-current" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                </span>
                            </div>
                        @else
                            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                <span class="rounded-full bg-black/60 text-white px-3 py-1 text-xs font-semibold backdrop-blur-xs">
                                    <svg viewBox="0 0 24 24" class="size-3.5 shrink-0 inline-block align-[-2px]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg> Perbesar Foto
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 space-y-1.5">
                        <h2 class="text-sm font-extrabold text-brand-950 group-hover:text-brand-700 transition-colors line-clamp-2 leading-snug">
                            {{ $item->title }}
                        </h2>
                        @if ($item->description)
                            <p class="text-xs text-brand-900/70 line-clamp-2 leading-relaxed">
                                {{ $item->description }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="p-4 pt-0 flex items-center justify-between text-xs font-bold text-brand-700">
                    <span>{{ $item->type === 'video' ? 'Tonton Video ▶' : 'Lihat Detail 🔎' }}</span>
                    <span class="text-[10px] text-brand-900/40 font-normal">{{ $item->created_at->format('d M Y') }}</span>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center space-y-3">
                <svg viewBox="0 0 24 24" class="mx-auto size-10 block" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5"/><rect x="2" y="6" width="14" height="12" rx="2"/></svg>
                <p class="font-extrabold text-brand-950 text-base">Belum Ada Konten Galeri</p>
                <p class="text-xs text-brand-900/60 max-w-md mx-auto">
                    Dokumentasi galeri untuk kategori ini sedang disiapkan oleh tim kebun.
                </p>
                <a href="{{ route('galleries.index') }}" class="btn-primary !text-xs inline-flex mt-2">
                    Lihat Semua Konten
                </a>
            </div>
        @endforelse
    </div>

    @if ($galleries->hasPages())
        <div class="pt-2">
            {{ $galleries->links() }}
        </div>
    @endif

    {{-- Modal Universal Video & Foto Viewer --}}
    <div x-show="activeModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 backdrop-blur-xs p-4"
         @keydown.escape.window="closeMedia()">
        <div class="relative w-full max-w-3xl rounded-2xl bg-white p-5 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto"
             @click.outside="closeMedia()">

            {{-- Header Modal --}}
            <div class="flex items-start justify-between gap-4">
                <div>
                    <span class="text-[10px] font-bold uppercase rounded-md px-2 py-0.5 inline-block"
                          :class="modalItem ? modalItem.color : 'text-brand-600'"
                          x-text="modalItem ? modalItem.badge : ''"></span>
                    <h3 class="font-extrabold text-brand-950 text-base sm:text-lg mt-1" x-text="modalItem ? modalItem.title : ''"></h3>
                </div>
                <button type="button" @click="closeMedia()"
                        class="rounded-lg p-1.5 text-brand-400 hover:bg-brand-50 hover:text-brand-900 text-lg leading-none">
                    ✕
                </button>
            </div>

            {{-- Player Video / Preview Foto --}}
            <template x-if="modalItem && modalItem.type === 'video'">
                <div class="space-y-3">
                    {{-- Khusus Instagram: Embed Resmi Meta via embed.js (Bebas Blokir Firefox) --}}
                    <template x-if="modalItem.source_type === 'instagram'">
                        <div class="space-y-3">
                            <div class="w-full flex justify-center py-2 bg-brand-50/50 rounded-xl overflow-y-auto max-h-[65vh]">
                                <blockquote class="instagram-media w-full"
                                            :data-instgrm-permalink="modalItem.instagram_url || modalItem.video_url"
                                            data-instgrm-version="14"
                                            style="max-width:540px; min-width:326px; width:100%; margin: 0 auto; border-radius: 12px; background: white;">
                                </blockquote>
                            </div>
                            <div class="text-center">
                                <a :href="modalItem.instagram_url || modalItem.video_url" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-700 hover:text-brand-950 hover:underline">
                                    <span>Buka langsung di Instagram</span>
                                    <span>↗</span>
                                </a>
                            </div>
                        </div>
                    </template>

                    {{-- Embed Iframe (YouTube / TikTok) --}}
                    <template x-if="modalItem.source_type !== 'instagram' && modalItem.embed_url">
                        <div class="aspect-video w-full rounded-xl overflow-hidden bg-black shadow-inner">
                            <iframe :src="modalItem.embed_url"
                                    class="w-full h-full border-0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen></iframe>
                        </div>
                    </template>

                    {{-- Native MP4 Player --}}
                    <template x-if="modalItem.source_type === 'file_video' && modalItem.media_url">
                        <div class="aspect-video w-full rounded-xl overflow-hidden bg-black">
                            <video :src="modalItem.media_url" controls autoplay class="w-full h-full object-contain"></video>
                        </div>
                    </template>

                    {{-- Fallback jika link eksternal tidak punya embed --}}
                    <template x-if="!modalItem.embed_url && modalItem.source_type !== 'file_video' && modalItem.source_type !== 'instagram'">
                        <div class="aspect-video w-full rounded-xl overflow-hidden bg-brand-950 flex flex-col items-center justify-center p-6 text-center text-white space-y-3">
                            <svg viewBox="0 0 24 24" class="mx-auto size-8 block" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5"/><rect x="2" y="6" width="14" height="12" rx="2"/></svg>
                            <p class="text-xs text-white/80 max-w-xs" x-text="modalItem.description || 'Tonton video resmi di media sosial kami.'"></p>
                            <a :href="modalItem.video_url || '#'" target="_blank" rel="noopener noreferrer"
                               class="btn-primary !text-xs !py-2 !px-4 shadow-md inline-flex items-center gap-1.5">
                                <span>Buka di Aplikasi</span>
                                <span x-text="modalItem.badge"></span>
                                <span>↗</span>
                            </a>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Tampilan Foto Penuh --}}
            <template x-if="modalItem && modalItem.type === 'foto'">
                <div class="rounded-xl overflow-hidden bg-brand-50 max-h-[60vh] flex items-center justify-center">
                    <img :src="modalItem.media_url || modalItem.thumb" :alt="modalItem.title"
                         class="max-h-[60vh] w-auto max-w-full object-contain rounded-lg">
                </div>
            </template>

            {{-- Deskripsi Konten --}}
            <div x-show="modalItem && modalItem.description" class="rounded-xl bg-brand-50/70 p-3 text-xs text-brand-900/80 leading-relaxed">
                <p x-text="modalItem ? modalItem.description : ''"></p>
            </div>
        </div>
    </div>

</div>
@endsection
