<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticlePublicController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('category', ''));

        $query = Article::published()->latest('published_at');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('title', 'like', "%{$cari}%")
                    ->orWhere('excerpt', 'like', "%{$cari}%");
            });
        }

        if ($kategori !== '') {
            $query->where('category', $kategori);
        }

        $articles = $query->paginate(9)->withQueryString();

        $categories = Article::published()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');

        $latestArticles = Article::published()->latest('published_at')->limit(4)->get();

        return view('articles.index', compact('articles', 'categories', 'latestArticles', 'cari', 'kategori'));
    }

    public function show(string $slug): View
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();

        $relatedArticles = Article::published()
            ->where('id', '!=', $article->id)
            ->where('category', $article->category)
            ->latest('published_at')
            ->limit(3)
            ->get();

        if ($relatedArticles->isEmpty()) {
            $relatedArticles = Article::published()
                ->where('id', '!=', $article->id)
                ->latest('published_at')
                ->limit(3)
                ->get();
        }

        $featuredProducts = Product::active()->inStock()->limit(4)->get();

        return view('articles.show', compact('article', 'relatedArticles', 'featuredProducts'));
    }
}
