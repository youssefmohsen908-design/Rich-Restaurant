<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $category = Category::create($data);
        ActivityLog::record('category.created', $category, ['name' => $category->name]);

        return back()->with('success', __('تمت إضافة القسم.'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        // The slug stays the same on rename so existing menu links keep working.
        $category->update($this->validated($request));
        ActivityLog::record('category.updated', $category, ['name' => $category->name]);

        return back()->with('success', __('تم حفظ القسم.'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        // products.category_id cascades on delete, so never delete a category that still has products.
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => __('لا يمكن حذف قسم يحتوي على أصناف. انقل الأصناف إلى قسم آخر أو احذفها أولاً، أو أخفِ القسم بدلاً من حذفه.')]);
        }

        ActivityLog::record('category.deleted', $category, ['name' => $category->name]);
        $category->delete();

        return back()->with('success', __('تم حذف القسم.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'description_en' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . Str::lower(Str::random(4));
        }

        return $slug;
    }
}
