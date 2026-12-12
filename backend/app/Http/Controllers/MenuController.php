<?php

namespace App\Http\Controllers;

use App\Support\CatalogCache;
use App\Support\Db;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request, ?string $category = null): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'sort' => 'nullable|in:newest,price_asc,price_desc,name',
            'min' => 'nullable|numeric|min:0|max:100000',
            'max' => 'nullable|numeric|min:0|max:100000',
        ]);

        $categories = CatalogCache::remember('categories', fn () => Category::where('is_active', true)->orderBy('sort_order')->get());
        $selected = $category ? $categories->firstWhere('slug', $category) : null;
        // An unknown or hidden category is a real 404 (no duplicate "all products" page for SEO).
        abort_if($category !== null && $selected === null, 404);
        $q = trim((string) ($filters['q'] ?? ''));
        $sort = $filters['sort'] ?? 'newest';

        $needle = '%'.$this->like($q).'%';
        $query = Product::where('is_available', true)->whereHas('category', fn ($category) => $category->where('is_active', true))
            ->with('category')
            ->when($selected, fn ($query) => $query->where('category_id', $selected->id))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', Db::like(), $needle)
                ->orWhere('description', Db::like(), $needle)
                ->orWhere('name_en', Db::like(), $needle)
                ->orWhere('description_en', Db::like(), $needle)))
            ->when(isset($filters['min']), fn ($query) => $query->where('price', '>=', $filters['min']))
            ->when(isset($filters['max']), fn ($query) => $query->where('price', '<=', $filters['max']));

        $query = match ($sort) {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        // Plain browsing (no search / price filter) is the bulk of the traffic and identical for everyone:
        // cache each category/sort/page for a short window. Deep pages and filtered searches are not cached,
        // so nobody can fill the cache with endless key variations.
        $page = max(1, (int) $request->query('page', 1));
        $plain = $q === '' && ! isset($filters['min']) && ! isset($filters['max']) && $page <= 50;
        $products = $plain
            ? CatalogCache::remember('menu.' . ($selected?->slug ?? 'all') . '.' . $sort . '.' . $page, fn () => $query->paginate(12), 60)
            : $query->paginate(12);

        return view('menu.index', [
            'categories' => $categories,
            'selected' => $selected,
            'products' => $products->withPath(url()->current())->appends($request->except('page')),
        ]);
    }

    public function show(Product $product): View
    {
        $product->load('category');
        abort_unless($product->is_available && $product->category?->is_active, 404);

        $related = CatalogCache::remember('related.' . $product->id, fn () => Product::where('is_available', true)
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with('category')
            ->limit(4)
            ->get());

        return view('menu.show', compact('product', 'related'));
    }

    /** Escape LIKE wildcards so user input is matched literally. */
    private function like(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
