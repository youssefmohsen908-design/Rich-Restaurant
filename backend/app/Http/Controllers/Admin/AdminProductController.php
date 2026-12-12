<?php

namespace App\Http\Controllers\Admin;

use App\Support\Db;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProductFlagsRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminProductController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $like = '%' . addcslashes($q, '%_\\') . '%';

        $products = Product::with('category')
            ->when($q !== '', fn ($w) => $w->where('name', Db::like(), $like))
            ->when($request->integer('category'), fn ($w, $id) => $w->where('category_id', $id))
            ->when($request->query('state') === 'hidden', fn ($w) => $w->where('is_available', false))
            ->when($request->query('state') === 'visible', fn ($w) => $w->where('is_available', true))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_available' => true, 'is_featured' => false]),
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['image_path'] = Media::resolve($request, null, 'products');
        $product = Product::create($data);
        ActivityLog::record('product.created', $product, ['name' => $product->name, 'price' => $product->price]);

        return redirect()->route('admin.products.index')->with('success', __('تمت إضافة الصنف.'));
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $before = $product->only(['name', 'price', 'category_id', 'is_available', 'is_featured', 'stock_quantity']);
        $data = $this->validated($request);
        $data['image_path'] = Media::resolve($request, $product->image_path, 'products');
        $product->update($data);
        ActivityLog::record('product.updated', $product, ['before' => $before, 'after' => $product->only(array_keys($before))]);

        return redirect()->route('admin.products.index')->with('success', __('تم حفظ تعديلات الصنف.'));
    }

    /** Quick availability / featured toggle from the product list. */
    public function flags(UpdateProductFlagsRequest $request, Product $product): RedirectResponse
    {
        $before = $product->only(['is_available', 'is_featured']);
        $product->update($request->validated());
        ActivityLog::record('product.flags_updated', $product, ['before' => $before, 'after' => $request->validated()]);

        return back()->with('success', __('messages.product_updated'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        // Past orders keep their own copy of the name and price (order_items.product_name / unit_price).
        ActivityLog::record('product.deleted', $product, ['name' => $product->name]);
        Media::delete($product->image_path);
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', __('تم حذف الصنف.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'image' => Media::RULES_FILE,
            'image_url' => Media::RULES_URL,
        ]);

        unset($data['image'], $data['image_url']);
        // The admin types prices in USD; the database and the storefront keep AED.
        $data['price'] = \App\Support\Money::adminToAed((float) $data['price']);
        $data['is_available'] = $request->boolean('is_available');
        $data['is_featured'] = $request->boolean('is_featured');
        // Empty stock field = unlimited.
        $data['stock_quantity'] = $request->filled('stock_quantity') ? (int) $request->input('stock_quantity') : null;

        return $data;
    }
}
