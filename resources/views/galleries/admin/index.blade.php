@extends('layouts.admin')

@section('title', 'Kelola Galeri & Video')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Kelola Galeri &amp; Video</h1>
            <p class="text-sm text-brand-900/70">
                Atur foto dokumentasi kebun dan video edukasi/sosmed (YouTube, TikTok, atau unggah langsung) untuk web publik.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('galleries.index') }}" target="_blank" class="btn-ghost !text-xs">
                🌐 Lihat di Website ↗
            </a>
            <a href="{{ route('admin.galleries.create') }}" class="btn-primary !text-xs !py-2.5 !px-4 shadow-sm flex items-center gap-1.5">
                <span class="text-base leading-none">+</span>
                <span>Tambah Konten Galeri</span>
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
        <form method="GET" action="{{ route('admin.galleries.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6">
                <label for="q" class="block text-xs font-semibold text-brand-900 mb-1">Cari Judul / Keterangan</label>
                <input id="q" name="q" type="search" value="{{ $cari }}" placeholder="mis. Panen, Instalasi, Selada..."
                       class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
            </div>

            <div class="sm:col-span-4">
                <label for="type" class="block text-xs font-semibold text-brand-900 mb-1">Filter Jenis Konten</label>
                <select id="type" name="type"
                        class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    <option value="">Semua Jenis (Foto &amp; Video)</option>
                    <option value="foto" @selected($tipe === 'foto')>Hanya Foto</option>
                    <option value="video" @selected($tipe === 'video')>Hanya Video</option>
                </select>
            </div>

            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="btn-primary !text-xs !py-2.5 flex-1 text-center">
                    Cari
                </button>
                @if ($cari || $tipe)
                    <a href="{{ route('admin.galleries.index') }}" class="btn-ghost !text-xs !py-2.5 px-3">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Grid Konten Galeri --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($galleries as $item)
            <div class="card overflow-hidden flex flex-col justify-between hover:border-brand-300 transition-colors">
                <div>
                    <div class="relative aspect-video w-full bg-brand-950 overflow-hidden">
                        <img src="{{ $item->getThumbnailUrl() }}" alt="{{ $item->title }}"
                             class="h-full w-full object-cover">

                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent pointer-events-none"></div>

                        <span class="absolute top-3 left-3 rounded-md px-2.5 py-0.5 text-[10px] font-bold shadow-xs {{ $item->getBadgeColor() }}">
                            {{ $item->getBadgeLabel() }}
                        </span>

                        @if ($item->is_featured)
                            <span class="absolute top-3 right-3 rounded-md bg-amber-400 text-amber-950 px-2 py-0.5 text-[9px] font-bold shadow-xs">
                                ⭐ Tampil Beranda
                            </span>
                        @endif

                        @if ($item->type === 'video')
                            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                                <span class="size-10 rounded-full bg-white/80 text-brand-950 flex items-center justify-center shadow-lg">
                                    ▶
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 space-y-1.5">
                        <div class="flex items-center justify-between text-[11px] text-brand-900/60 font-medium">
                            <span class="inline-flex items-center gap-1 font-semibold text-slate-700">Urutan: #{{ $item->order_column }}</span>
                            <span class="{{ $item->is_active ? 'text-emerald-700 font-bold' : 'text-slate-500' }}">
                                {{ $item->is_active ? '● Aktif' : '○ Nonaktif' }}
                            </span>
                        </div>
                        <h2 class="text-sm font-extrabold text-brand-950 line-clamp-2 leading-snug">
                            {{ $item->title }}
                        </h2>
                        @if ($item->description)
                            <p class="text-xs text-brand-900/70 line-clamp-2 leading-relaxed">
                                {{ $item->description }}
                            </p>
                        @endif
                        @if ($item->video_url)
                            <p class="text-[10px] text-brand-700 truncate font-mono">
                                🔗 {{ $item->video_url }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="p-4 pt-2 border-t border-brand-100 flex items-center justify-between text-xs">
                    <span class="text-[11px] text-slate-600 font-medium flex items-center gap-1" title="Tanggal Upload">
                        <svg class="size-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>{{ $item->created_at ? $item->created_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                    </span>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.galleries.edit', $item) }}" class="rounded-lg border border-brand-200 px-2 py-1 text-[11px] font-semibold text-brand-800 hover:bg-brand-50">
                            Edit
                        </a>
                        <form method="POST" action="{{ route('admin.galleries.destroy', $item) }}" onsubmit="return confirm('Hapus konten galeri ini?')">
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
                <span class="text-3xl block mb-2">📸</span>
                <p class="font-bold text-sm text-brand-950">Belum Ada Konten Galeri</p>
                <p class="text-xs mt-1">Tambahkan foto atau link video YouTube/TikTok pertama Anda.</p>
                <a href="{{ route('admin.galleries.create') }}" class="btn-primary !text-xs mt-4 inline-flex">
                    + Tambah Konten Galeri
                </a>
            </div>
        @endforelse
    </div>

    @if ($galleries->hasPages())
        <div class="pt-2">
            {{ $galleries->links() }}
        </div>
    @endif
</div>
@endsection
