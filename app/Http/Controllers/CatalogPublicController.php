<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogPublicController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('category', 'semua'));

        $query = Product::active();

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('name', 'like', "%{$cari}%")
                    ->orWhere('sku', 'like', "%{$cari}%")
                    ->orWhere('category', 'like', "%{$cari}%");
            });
        }

        if ($kategori !== '' && $kategori !== 'semua') {
            $query->where('category', $kategori);
        }

        $products = $query->orderBy('name')->paginate(8)->withQueryString();

        $categories = Product::active()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $productsPayload = $products->getCollection()->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'category' => $p->category,
            'price' => (float) $p->price,
            'stock' => (float) $p->stock,
            'min_stock' => $p->min_stock !== null ? (float) $p->min_stock : null,
            'overstock_threshold' => $p->overstock_threshold !== null ? (float) $p->overstock_threshold : null,
            'unit' => $p->unit,
            'unit_label' => $p->unit_label,
            'pack_size_gram' => $p->pack_size_gram,
            'status' => $p->stockStatus(),
            'image_url' => $p->imageUrl(),
        ]);

        return view('catalog.index', compact('products', 'categories', 'cari', 'kategori', 'productsPayload'));
    }
}
