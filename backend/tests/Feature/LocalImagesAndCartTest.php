<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalImagesAndCartTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $a = []): Product
    {
        $c = Category::firstOrCreate(['slug' => 'grills'], ['name' => 'Grills', 'sort_order' => 1, 'is_active' => true]);

        return Product::create($a + ['category_id' => $c->id, 'name' => 'Kofta', 'description' => 'x', 'price' => 10, 'is_available' => true, 'is_featured' => false]);
    }

    public function test_image_import_refuses_unsafe_addresses(): void
    {
        foreach (['http://example.com/a.jpg', 'https://127.0.0.1/a.jpg', 'https://localhost/a.jpg', 'https://user:pw@example.com/a.jpg'] as $url) {
            try {
                Media::publicAddresses($url);
                $this->fail("$url should be refused");
            } catch (\RuntimeException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function test_add_to_cart_answers_json_with_the_new_count(): void
    {
        $p = $this->product();
        $this->postJson('/cart/items', ['product_id' => $p->id, 'quantity' => 2])->assertOk()->assertJsonPath('count', 2);
    }

    public function test_unavailable_product_cannot_be_added_via_json(): void
    {
        $p = $this->product(['is_available' => false]);
        $this->postJson('/cart/items', ['product_id' => $p->id])->assertStatus(422);
    }

    public function test_home_slider_uses_two_second_interval(): void
    {
        \App\Models\Banner::create(['title' => 'B', 'image_path' => 'banners/1.jpg', 'link_url' => '/menu', 'is_active' => true, 'sort_order' => 1]);
        $this->get('/')->assertOk()->assertSee('data-interval="2000"', false);
    }
}
