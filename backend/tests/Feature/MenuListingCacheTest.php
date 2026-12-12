<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuListingCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_plain_listing_is_cached_and_refreshes_when_the_catalogue_changes(): void
    {
        $category = Category::create(['slug' => 'grills', 'name' => 'Grills', 'is_active' => true, 'sort_order' => 1]);
        $a = Product::create(['category_id' => $category->id, 'name' => 'Alpha Kebab', 'price' => 100, 'is_available' => true]);

        $this->get('/menu')->assertOk()->assertSee('Alpha Kebab');
        // Second visit is served from cache and still renders correctly (also with a query string and a category).
        $this->get('/menu')->assertOk()->assertSee('Alpha Kebab');
        $this->get('/menu/grills?sort=price_asc')->assertOk()->assertSee('Alpha Kebab');

        // An admin change flushes the cache version, so customers see the new dish immediately.
        Product::create(['category_id' => $category->id, 'name' => 'Beta Salad', 'price' => 200, 'is_available' => true]);
        $this->get('/menu')->assertOk()->assertSee('Beta Salad');

        // Searches bypass the cache.
        $this->get('/menu?q=Beta')->assertOk()->assertSee('Beta Salad')->assertDontSee('Alpha Kebab');
    }
}
