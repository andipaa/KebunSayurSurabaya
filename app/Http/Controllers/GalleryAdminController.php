<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryAdminController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $tipe = trim((string) $request->query('type', ''));

        $query = Gallery::query()->orderBy('order_column')->latest('id');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('title', 'like', "%{$cari}%")
                    ->orWhere('description', 'like', "%{$cari}%");
            });
        }

        if ($tipe !== '') {
            $query->where('type', $tipe);
        }

        $galleries = $query->paginate(12)->withQueryString();

        return view('galleries.admin.index', compact('galleries', 'cari', 'tipe'));
    }

    public function create(): View
    {
        $nextOrder = ((int) Gallery::max('order_column')) + 1;
        return view('galleries.admin.create', compact('nextOrder'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:foto,video'],
            'source_type' => ['required', 'in:file_foto,file_video,youtube,tiktok,instagram'],
            'file_media' => ['nullable', 'file', 'max:25600'], // max 25MB
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'order_column' => ['nullable', 'integer'],
            'created_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $mediaPath = null;
        if ($request->hasFile('file_media')) {
            $mediaPath = '/storage/' . $request->file('file_media')->store('gallery', 'public');
        }

        $thumbnailPath = null;
        if ($request->hasFile('thumbnail_file')) {
            $thumbnailPath = '/storage/' . $request->file('thumbnail_file')->store('gallery/thumbs', 'public');
        }

        $orderColumn = isset($validated['order_column']) && $validated['order_column'] !== null && $validated['order_column'] !== ''
            ? (int) $validated['order_column']
            : ((int) Gallery::max('order_column')) + 1;

        $createdAt = !empty($validated['created_at']) ? $validated['created_at'] : now();

        Gallery::create([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'source_type' => $validated['source_type'],
            'media_path' => $mediaPath,
            'thumbnail' => $thumbnailPath,
            'video_url' => $validated['video_url'] ?? null,
            'description' => $validated['description'] ?? null,
            'order_column' => $orderColumn,
            'created_at' => $createdAt,
            'is_featured' => $request->boolean('is_featured', true),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.galleries.index')->with('status', 'Konten galeri berhasil ditambahkan.');
    }

    public function edit(Gallery $gallery): View
    {
        return view('galleries.admin.edit', compact('gallery'));
    }

    public function update(Request $request, Gallery $gallery): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:foto,video'],
            'source_type' => ['required', 'in:file_foto,file_video,youtube,tiktok,instagram'],
            'file_media' => ['nullable', 'file', 'max:25600'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'order_column' => ['nullable', 'integer'],
            'created_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $mediaPath = $gallery->media_path;
        if ($request->hasFile('file_media')) {
            $mediaPath = '/storage/' . $request->file('file_media')->store('gallery', 'public');
        }

        $thumbnailPath = $gallery->thumbnail;
        if ($request->hasFile('thumbnail_file')) {
            $thumbnailPath = '/storage/' . $request->file('thumbnail_file')->store('gallery/thumbs', 'public');
        }

        $createdAt = !empty($validated['created_at']) ? $validated['created_at'] : $gallery->created_at;

        $gallery->update([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'source_type' => $validated['source_type'],
            'media_path' => $mediaPath,
            'thumbnail' => $thumbnailPath,
            'video_url' => $validated['video_url'] ?? null,
            'description' => $validated['description'] ?? null,
            'order_column' => (int) ($validated['order_column'] ?? 0),
            'created_at' => $createdAt,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.galleries.index')->with('status', 'Konten galeri berhasil diperbarui.');
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        $gallery->delete();

        return redirect()->route('admin.galleries.index')->with('status', 'Konten galeri berhasil dihapus.');
    }
}
