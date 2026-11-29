@extends('layouts.admin')

@section('title', 'Edit Artikel')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Edit Artikel</h1>
            <p class="text-sm text-brand-900/70">Perbarui isi atau judul konten edukasi kebun.</p>
        </div>
        <a href="{{ route('admin.articles.index') }}" class="btn-ghost !text-xs">
            ← Kembali ke Daftar Artikel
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

    <form method="POST" action="{{ route('admin.articles.update', $article) }}" enctype="multipart/form-data" class="card p-6 space-y-5"
          x-data="{ previewImg: null }">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <div>
                <label for="title" class="block text-xs font-bold text-brand-900 mb-1">Judul Artikel:</label>
                <input type="text" id="title" name="title" value="{{ old('title', $article->title) }}" required maxlength="200"
                       class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm font-bold text-brand-950 focus:border-brand-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="category" class="block text-xs font-semibold text-brand-900 mb-1">Kategori Konten:</label>
                    <select id="category" name="category" required
                            class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                        <option value="Tips Hidroponik" @selected(old('category', $article->category) === 'Tips Hidroponik')>Tips Hidroponik</option>
                        <option value="Edukasi Sayur" @selected(old('category', $article->category) === 'Edukasi Sayur')>Edukasi Sayur & Gizi</option>
                        <option value="Resep Olahan" @selected(old('category', $article->category) === 'Resep Olahan')>Resep Olahan Segar</option>
                        <option value="Kabar Kebun" @selected(old('category', $article->category) === 'Kabar Kebun')>Kabar & Kegiatan Kebun</option>
                    </select>
                </div>

                <div>
                    <label for="image" class="block text-xs font-semibold text-brand-900 mb-1">Foto Sampul (Ganti jika perlu):</label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"
                           @change="const f = $event.target.files[0]; if (f) { previewImg = URL.createObjectURL(f) }"
                           class="block w-full text-xs text-brand-900 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                </div>
            </div>

            <div class="rounded-xl border border-brand-200 bg-brand-50/50 p-2 text-center max-w-sm">
                <span class="text-[10px] font-bold text-brand-900/60 block mb-1">Foto Sampul Saat Ini:</span>
                <img :src="previewImg ? previewImg : '{{ $article->imageUrl() }}'" class="h-40 w-full object-cover rounded-lg border border-brand-200">
            </div>

            <div>
                <label for="excerpt" class="block text-xs font-semibold text-brand-900 mb-1">Ringkasan Singkat (Lead / Excerpt):</label>
                <textarea id="excerpt" name="excerpt" rows="2" maxlength="500"
                          class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">{{ old('excerpt', $article->excerpt) }}</textarea>
            </div>

            <div>
                <label for="body" class="block text-xs font-bold text-brand-900 mb-1">Isi Artikel Lengkap:</label>
                <textarea id="body" name="body" rows="12" required
                          class="w-full rounded-xl border border-brand-200 bg-white p-3 text-xs leading-relaxed font-normal focus:border-brand-500 focus:outline-none">{{ old('body', $article->body) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="published_at" class="block text-xs font-bold text-brand-900 mb-1">Tanggal Terbit / Upload:</label>
                    <input type="datetime-local" id="published_at" name="published_at"
                           value="{{ old('published_at', $article->published_at ? $article->published_at->format('Y-m-d\TH:i') : ($article->created_at ? $article->created_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i'))) }}"
                           class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    <p class="text-[10px] text-brand-900/50 mt-1">Bisa diubah ke tanggal kustom.</p>
                </div>

                <div class="rounded-xl border border-brand-200 bg-brand-50/50 p-3 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-brand-950 block">Status Publikasi</span>
                        <span class="text-[11px] text-brand-900/60">Aktifkan agar dapat dibaca pengunjung di website.</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $article->is_published)) class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-600"></div>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-3 border-t border-brand-100">
            <a href="{{ route('admin.articles.index') }}" class="btn-ghost !text-xs !py-2.5">
                Batal
            </a>
            <button type="submit" class="btn-primary !text-xs !py-2.5 !px-6 shadow-sm">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
