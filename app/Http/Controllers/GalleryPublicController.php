<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryPublicController extends Controller
{
    public function index(Request $request): View
    {
        $kategori = trim((string) $request->query('tab', 'semua')); // semua | video | foto

        $query = Gallery::active()->orderBy('order_column')->latest('id');

        if ($kategori === 'video') {
            $query->where('type', 'video');
        } elseif ($kategori === 'foto') {
            $query->where('type', 'foto');
        }

        $galleries = $query->paginate(9)->withQueryString();

        $counts = [
            'semua' => Gallery::active()->count(),
            'video' => Gallery::active()->where('type', 'video')->count(),
            'foto' => Gallery::active()->where('type', 'foto')->count(),
        ];

        return view('galleries.index', compact('galleries', 'kategori', 'counts'));
    }
}
