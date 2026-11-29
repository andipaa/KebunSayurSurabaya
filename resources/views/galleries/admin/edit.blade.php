@extends('layouts.admin')

@section('title', 'Edit Konten Galeri')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Edit Konten Galeri</h1>
            <p class="text-sm text-brand-900/70">Perbarui informasi, file, atau tautan video.</p>
        </div>
        <a href="{{ route('admin.galleries.index') }}" class="btn-ghost !text-xs">
            ← Kembali ke Galeri
        </a>
    </div>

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

    <form method="POST" action="{{ route('admin.galleries.update', $gallery) }}" enctype="multipart/form-data" class="card p-6 space-y-5"
          x-data="{
                type: '{{ old('type', $gallery->type) }}',
                sourceType: '{{ old('source_type', $gallery->source_type) }}',
                updateSource() {
                    if (this.type === 'foto') {
                        this.sourceType = 'file_foto';
                    } else if (this.type === 'video' && this.sourceType === 'file_foto') {
                        this.sourceType = 'youtube';
                    }
                }
          }">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            {{-- Preview Media Saat Ini --}}
            <div class="rounded-xl border border-brand-200 bg-brand-50/50 p-3 flex items-center gap-4">
                <img src="{{ $gallery->getThumbnailUrl() }}" class="size-20 rounded-lg object-cover border border-brand-200 shrink-0">
                <div class="text-xs space-y-1">
                    <span class="rounded px-2.5 py-0.5 text-[10px] font-bold shadow-xs {{ $gallery->getBadgeColor() }}">
                        {{ $gallery->getBadgeLabel() }}
                    </span>
                    <p class="font-bold text-brand-950">{{ $gallery->title }}</p>
                    @if ($gallery->video_url)
                        <p class="text-[10px] text-brand-700 truncate font-mono max-w-md">{{ $gallery->video_url }}</p>
                    @endif
                </div>
            </div>

            {{-- Jenis Konten --}}
            <div>
                <label class="block text-xs font-bold text-brand-900 mb-2">Pilih Jenis Konten:</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="relative flex cursor-pointer items-center justify-center gap-2 rounded-xl border p-3 text-center text-xs font-bold transition-all"
                           :class="type === 'foto' ? 'border-brand-600 bg-brand-50 text-brand-900 ring-1 ring-brand-600' : 'border-brand-200 bg-white text-brand-700 hover:bg-brand-50/50'">
                        <input type="radio" name="type" value="foto" x-model="type" @change="updateSource()" class="sr-only">
                        <span>📷 Foto Dokumentasi Kebun</span>
                    </label>

                    <label class="relative flex cursor-pointer items-center justify-center gap-2 rounded-xl border p-3 text-center text-xs font-bold transition-all"
                           :class="type === 'video' ? 'border-brand-600 bg-brand-50 text-brand-900 ring-1 ring-brand-600' : 'border-brand-200 bg-white text-brand-700 hover:bg-brand-50/50'">
                        <input type="radio" name="type" value="video" x-model="type" @change="updateSource()" class="sr-only">
                        <span>🎥 Video Multimedia (YouTube / TikTok / File)</span>
                    </label>
                </div>
            </div>

            {{-- Sumber Media --}}
            <div x-show="type === 'video'" class="space-y-2">
                <label for="source_type" class="block text-xs font-semibold text-brand-900">Sumber Video:</label>
                <select id="source_type" name="source_type" x-model="sourceType"
                        class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    <option value="youtube">YouTube (Video Biasa, Shorts, atau youtu.be)</option>
                    <option value="instagram">Instagram (Reels / Postingan Video)</option>
                    <option value="tiktok">TikTok (Link postingan video)</option>
                    <option value="file_video">Unggah File Video (MP4/WebM lokal)</option>
                </select>
            </div>

            <input type="hidden" name="source_type" :value="sourceType" x-if="type === 'foto'">

            {{-- Judul Konten --}}
            <div>
                <label for="title" class="block text-xs font-bold text-brand-900 mb-1">Judul Konten:</label>
                <input type="text" id="title" name="title" value="{{ old('title', $gallery->title) }}" required maxlength="150"
                       class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm font-bold text-brand-950 focus:border-brand-500 focus:outline-none">
            </div>

            {{-- Input URL Video --}}
            <div x-show="type === 'video' && (sourceType === 'youtube' || sourceType === 'tiktok' || sourceType === 'instagram')" class="space-y-1">
                <label for="video_url" class="block text-xs font-semibold text-brand-900">
                    URL Video Sosmed:
                </label>
                <input type="url" id="video_url" name="video_url" value="{{ old('video_url', $gallery->video_url) }}"
                       placeholder="https://www.youtube.com/watch?v=..., https://www.instagram.com/reel/..., atau https://www.tiktok.com/@..."
                       class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
            </div>

            {{-- Upload File Foto / Video Pengganti --}}
            <div x-show="type === 'foto' || sourceType === 'file_video'" class="space-y-1"
                 x-data="{
                     mediaFileName: '',
                     onMediaChange(e) {
                         this.mediaFileName = e.target.files?.[0]?.name || '';
                     },
                     resetMedia() {
                         this.$refs.mediaInput.value = '';
                         this.mediaFileName = '';
                     }
                 }">
                <div class="flex items-center justify-between">
                    <label for="file_media" class="block text-xs font-semibold text-brand-900">
                        <span x-text="type === 'foto' ? 'Ganti File Foto (JPG, PNG, WebP):' : 'Ganti File Video (MP4, WebM):'"></span>
                    </label>
                    <button type="button" x-show="mediaFileName" @click="resetMedia()"
                            class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 hover:text-rose-800 transition-colors">
                        <span>✕ Batalkan ganti file</span>
                    </button>
                </div>
                <input type="file" id="file_media" name="file_media" x-ref="mediaInput"
                       @change="onMediaChange($event)"
                       :accept="type === 'foto' ? 'image/jpeg,image/png,image/webp' : 'video/mp4,video/webm'"
                       class="block w-full text-xs text-brand-900 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                <template x-if="mediaFileName">
                    <p class="text-[11px] text-brand-700 font-medium flex items-center gap-1.5">
                        <span>📎 File baru terpilih:</span>
                        <span class="font-bold underline truncate max-w-sm" x-text="mediaFileName"></span>
                    </p>
                </template>
            </div>

            {{-- Thumbnail Pengganti --}}
            <div x-show="type === 'video'" class="space-y-1"
                 x-data="{
                     thumbFileName: '',
                     onThumbChange(e) {
                         this.thumbFileName = e.target.files?.[0]?.name || '';
                     },
                     resetThumb() {
                         this.$refs.thumbInput.value = '';
                         this.thumbFileName = '';
                     }
                 }">
                <div class="flex items-center justify-between">
                    <label for="thumbnail_file" class="block text-xs font-semibold text-brand-900">
                        Ganti Foto Sampul / Thumbnail Video:
                    </label>
                    <button type="button" x-show="thumbFileName" @click="resetThumb()"
                            class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 hover:text-rose-800 transition-colors">
                        <span>✕ Batalkan ganti thumbnail</span>
                    </button>
                </div>
                <input type="file" id="thumbnail_file" name="thumbnail_file" x-ref="thumbInput"
                       @change="onThumbChange($event)"
                       accept="image/jpeg,image/png,image/webp"
                       class="block w-full text-xs text-brand-900 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                <template x-if="thumbFileName">
                    <p class="text-[11px] text-brand-700 font-medium flex items-center gap-1.5">
                        <span>🖼️ Sampul baru terpilih:</span>
                        <span class="font-bold underline truncate max-w-sm" x-text="thumbFileName"></span>
                    </p>
                </template>
            </div>

            {{-- Keterangan / Deskripsi --}}
            <div>
                <label for="description" class="block text-xs font-semibold text-brand-900 mb-1">Keterangan Singkat:</label>
                <textarea id="description" name="description" rows="3" maxlength="1000"
                          class="w-full rounded-xl border border-brand-200 bg-white p-3 text-xs leading-relaxed focus:border-brand-500 focus:outline-none">{{ old('description', $gallery->description) }}</textarea>
            </div>

            {{-- Urutan & Pengaturan Tampil --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                <div>
                    <label for="order_column" class="block text-xs font-semibold text-brand-900 mb-1">Nomor Urutan Tampil:</label>
                    <input type="number" id="order_column" name="order_column" value="{{ old('order_column', $gallery->order_column) }}" min="0"
                           class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    <p class="text-[10px] text-brand-900/50 mt-1">Urutan tampil di galeri.</p>
                </div>

                <div>
                    <label for="created_at" class="block text-xs font-semibold text-brand-900 mb-1">Tanggal Upload:</label>
                    <input type="datetime-local" id="created_at" name="created_at"
                           value="{{ old('created_at', $gallery->created_at ? $gallery->created_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                           class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    <p class="text-[10px] text-brand-900/50 mt-1">Bisa diubah ke tanggal kustom.</p>
                </div>

                <div class="space-y-3">
                    <label class="flex items-center gap-2 cursor-pointer pt-2">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $gallery->is_featured)) class="rounded border-brand-300 text-brand-700 focus:ring-brand-500">
                        <span class="text-xs font-bold text-brand-950">Tampilkan di Carousel Beranda</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $gallery->is_active)) class="rounded border-brand-300 text-brand-700 focus:ring-brand-500">
                        <span class="text-xs font-bold text-brand-950">Status Aktif (Publik)</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-3 border-t border-brand-100">
            <a href="{{ route('admin.galleries.index') }}" class="btn-ghost !text-xs !py-2.5">
                Batal
            </a>
            <button type="submit" class="btn-primary !text-xs !py-2.5 !px-6 shadow-sm">
                Simpan Perubahan →
            </button>
        </div>
    </form>
</div>
@endsection
