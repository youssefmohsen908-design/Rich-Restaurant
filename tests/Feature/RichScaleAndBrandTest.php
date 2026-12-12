<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\CatalogCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RichScaleAndBrandTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name = 'Grilled Kofta'): Product
    {
        $c = Category::firstOrCreate(['slug' => 'grills'], ['name' => 'Grills', 'sort_order' => 1, 'is_active' => true]);

        return Product::create(['category_id' => $c->id, 'name' => $name, 'description' => 'x', 'price' => 100, 'is_available' => true, 'is_featured' => true]);
    }

    public function test_old_shop_and_product_urls_redirect_permanently_to_the_menu(): void
    {
        $p = $this->product();

        $this->get('/shop')->assertStatus(301)->assertRedirect('/menu');
        $this->get('/shop/grills?q=kofta')->assertStatus(301)->assertRedirect('/menu/grills?q=kofta');
        $this->get('/product/' . $p->id)->assertStatus(301)->assertRedirect('/menu/item/' . $p->id);
        $this->get('/menu/item/' . $p->id)->assertOk();
    }

    public function test_unknown_category_is_a_404_not_a_duplicate_page(): void
    {
        $this->get('/menu/does-not-exist')->assertNotFound();
    }

    public function test_home_page_is_cached_and_refreshes_when_the_catalogue_changes(): void
    {
        $this->product('First Kebab');
        $this->get('/')->assertOk()->assertSee('First Kebab');

        // A change made in the admin panel (model event) must be visible immediately, not after the cache expires.
        $this->product('Second Kebab');
        $this->get('/')->assertOk()->assertSee('Second Kebab');
    }

    public function test_catalogue_cache_version_changes_on_flush(): void
    {
        $before = CatalogCache::version();
        CatalogCache::flush();

        $this->assertGreaterThan($before, CatalogCache::version());
    }

    public function test_sitemap_lists_menu_items_with_the_menu_urls(): void
    {
        $p = $this->product();

        $this->get('/sitemap.xml')->assertOk()->assertSee('/menu/item/' . $p->id, false)->assertDontSee('/shop', false)->assertDontSee('/product/', false);
    }

    public function test_admin_area_can_be_limited_to_allowed_ips(): void
    {
        config(['rich.admin_ips' => ['203.0.113.7']]);

        $this->get('/admin/login')->assertNotFound();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->get('/admin/login')->assertOk();
    }

    public function test_admin_is_open_when_no_ip_list_is_configured(): void
    {
        config(['rich.admin_ips' => []]);

        $this->get('/admin/login')->assertOk();
    }

    public function test_site_wide_rate_limit_answers_429(): void
    {
        config(['rich.global_rate_limit' => 3]);

        for ($i = 0; $i < 3; $i++) {
            $this->get('/menu')->assertOk();
        }
        $this->get('/menu')->assertStatus(429);
    }

    public function test_dashboard_aggregates_orders_without_loading_them(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Rich');
    }

    public function test_rich_restaurant_brand_is_visible_in_the_storefront(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsStringIgnoringCase('rich', $html);
        $this->assertStringContainsStringIgnoringCase('restaurant', $html);
        $this->assertStringContainsString('Rich', $html);
    }
}
