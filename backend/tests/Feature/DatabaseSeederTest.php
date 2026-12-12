<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The seeder must match the schema and be safe to run again on a live restaurant database. */
class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_creates_the_menu_and_a_second_run_creates_nothing_new(): void
    {
        $this->seed(DatabaseSeeder::class);

        $counts = [Category::count(), Product::count(), Banner::count()];
        $this->assertSame(6, $counts[0]);
        $this->assertGreaterThan(20, $counts[1]);
        $this->assertSame(3, $counts[2]);
        $this->assertSame(0, Product::whereNull('name_en')->count());
        $this->assertSame(0, Product::where('price', '<=', 0)->count());

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [Category::count(), Product::count(), Banner::count()]);
    }

    public function test_reseeding_never_overwrites_what_the_restaurant_edited_in_the_admin_panel(): void
    {
        $this->seed(DatabaseSeeder::class);

        $espresso = Product::where('name', 'إسبريسو')->firstOrFail();
        $espresso->update(['price' => 99.50, 'is_available' => false, 'is_featured' => false, 'image_path' => 'products/mine.jpg', 'name_en' => 'House espresso', 'stock_quantity' => 7]);
        $grills = Category::where('slug', 'grills')->firstOrFail();
        $grills->update(['name' => 'مشاوي الفحم', 'sort_order' => 9, 'is_active' => false]);
        $banner = Banner::where('title', 'مشاوي ريتش')->firstOrFail();
        $banner->update(['image_path' => 'banners/mine.jpg', 'is_active' => false]);

        $this->seed(DatabaseSeeder::class);

        $espresso->refresh();
        $this->assertEquals(99.50, (float) $espresso->price);
        $this->assertFalse($espresso->is_available);
        $this->assertFalse($espresso->is_featured);
        $this->assertSame('products/mine.jpg', $espresso->image_path);
        $this->assertSame('House espresso', $espresso->name_en);
        $this->assertSame(7, $espresso->stock_quantity);

        $grills->refresh();
        $this->assertSame('مشاوي الفحم', $grills->name);
        $this->assertSame(9, $grills->sort_order);
        $this->assertFalse($grills->is_active);

        $banner->refresh();
        $this->assertSame('banners/mine.jpg', $banner->image_path);
        $this->assertFalse($banner->is_active);
    }

    public function test_seeding_fills_missing_english_text_but_keeps_everything_else_of_an_existing_dish(): void
    {
        $category = Category::create(['name' => 'المشروبات الساخنة', 'slug' => 'hot-drinks', 'sort_order' => 4]);
        $dish = Product::create(['category_id' => $category->id, 'name' => 'إسبريسو', 'price' => 10, 'is_available' => true]);

        $this->seed(DatabaseSeeder::class);

        $dish->refresh();
        $this->assertSame('Espresso', $dish->name_en);
        $this->assertEquals(10.00, (float) $dish->price);
        $this->assertSame(4, $category->fresh()->sort_order);
        $this->assertSame(1, Product::where('name', 'إسبريسو')->count());
    }

    public function test_sections_added_by_the_restaurant_are_left_alone_unless_cleanup_is_requested(): void
    {
        $custom = Category::create(['name' => 'الحلويات', 'slug' => 'desserts', 'sort_order' => 7, 'is_active' => true]);
        $cake = Product::create(['category_id' => $custom->id, 'name' => 'كيكة', 'price' => 20, 'is_available' => true]);

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue($custom->fresh()->is_active);
        $this->assertTrue($cake->fresh()->is_available);

        config(['rich.seed_retire_unlisted' => true]);
        $this->seed(DatabaseSeeder::class);

        $this->assertFalse($custom->fresh()->is_active);
        $this->assertFalse($cake->fresh()->is_available);
        $this->assertSame(1, Category::where('slug', 'desserts')->count(), 'hidden, never deleted');
    }
}
