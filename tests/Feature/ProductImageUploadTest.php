<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Image uploads from the admin panel: only real images, random names, nothing stored when validation fails. */
class ProductImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->forceFill(['role' => 'admin'])->save();

        return $u;
    }

    private function form(UploadedFile $image): array
    {
        $category = Category::firstOrCreate(['slug' => 'meals'], ['name' => 'Meals']);

        return ['category_id' => $category->id, 'name' => 'Dish', 'price' => '5.00', 'is_available' => 1, 'image' => $image];
    }

    /**
     * A real file on disk whose CONTENT is not an image but whose NAME and declared type say it is.
     * (UploadedFile::fake()->createWithContent() would trust the extension, so it cannot play the attacker here.)
     */
    private function forged(string $name, string $content, string $declaredMime): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'forged');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, $declaredMime, null, true);
    }

    private function assertNothingWasStoredOrCreated(): void
    {
        $this->assertSame(0, Product::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_script_disguised_as_a_jpeg_is_rejected(): void
    {
        Storage::fake('public');
        $file = $this->forged('shell.php.jpg', '<?php system($_GET["c"]); ?>', 'image/jpeg');

        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->form($file))->assertSessionHasErrors('image');

        $this->assertNothingWasStoredOrCreated();
    }

    public function test_svg_files_are_rejected_because_they_can_carry_scripts(): void
    {
        Storage::fake('public');
        $file = $this->forged('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'image/svg+xml');

        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->form($file))->assertSessionHasErrors('image');

        $this->assertNothingWasStoredOrCreated();
    }

    public function test_files_over_4_mb_and_huge_dimensions_are_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), $this->form(UploadedFile::fake()->image('big.jpg', 100, 100)->size(5000)))->assertSessionHasErrors('image');
        $this->actingAs($admin)->post(route('admin.products.store'), $this->form(UploadedFile::fake()->image('wide.jpg', 7000, 10)))->assertSessionHasErrors('image');

        $this->assertNothingWasStoredOrCreated();
    }

    public function test_a_valid_image_is_stored_under_a_random_name_never_the_uploaded_one(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->form(UploadedFile::fake()->image('my photo.jpg', 300, 200)))->assertSessionHasNoErrors();

        $path = Product::firstOrFail()->image_path;
        $this->assertMatchesRegularExpression('#^products/[A-Za-z0-9]{40}\.jpe?g$#', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringNotContainsString('photo', $path);
    }

    public function test_replacing_an_image_removes_the_old_file_and_deleting_the_product_removes_the_current_one(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.products.store'), $this->form(UploadedFile::fake()->image('a.jpg', 100, 100)));
        $product = Product::firstOrFail();
        $old = $product->image_path;

        $this->actingAs($admin)->put(route('admin.products.update', $product), $this->form(UploadedFile::fake()->image('b.jpg', 100, 100)))->assertSessionHasNoErrors();

        $new = $product->fresh()->image_path;
        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product));
        Storage::disk('public')->assertMissing($new);
    }
}
