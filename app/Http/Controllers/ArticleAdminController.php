<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArticleAdminController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('category', ''));

        $query = Article::with('author')->latest('id');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('title', 'like', "%{$cari}%")
                    ->orWhere('excerpt', 'like', "%{$cari}%");
            });
        }

        if ($kategori !== '') {
            $query->where('category', $kategori);
        }

        $articles = $query->paginate(12)->withQueryString();

        $categories = Article::query()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');

        return view('articles.admin.index', compact('articles', 'categories', 'cari', 'kategori'));
    }

    public function create(): View
    {
        return view('articles.admin.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:60'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = $file->store('articles', 'public');
            $imagePath = '/storage/' . $path;
        }

        $slug = Str::slug($validated['title']);
        if (Article::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::random(5);
        }

        $isPublished = $request->boolean('is_published', true);
        $publishedAt = $isPublished
            ? (!empty($validated['published_at']) ? $validated['published_at'] : now())
            : null;

        Article::create([
            'author_id' => $request->user()?->id,
            'title' => $validated['title'],
            'slug' => $slug,
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'] ?? Str::limit(strip_tags($validated['body']), 140),
            'body' => $validated['body'],
            'image' => $imagePath,
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ]);

        return redirect()->route('admin.articles.index')->with('status', 'Artikel berhasil diterbitkan.');
    }

    public function edit(Article $article): View
    {
        return view('articles.admin.edit', compact('article'));
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:60'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $imagePath = $article->image;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = $file->store('articles', 'public');
            $imagePath = '/storage/' . $path;
        }

        $isPublished = $request->boolean('is_published');
        $publishedAt = $isPublished
            ? (!empty($validated['published_at']) ? $validated['published_at'] : ($article->published_at ?? now()))
            : null;

        $article->update([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'] ?? Str::limit(strip_tags($validated['body']), 140),
            'body' => $validated['body'],
            'image' => $imagePath,
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ]);

        return redirect()->route('admin.articles.index')->with('status', 'Artikel berhasil diperbarui.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        return redirect()->route('admin.articles.index')->with('status', 'Artikel berhasil dihapus.');
    }
}
