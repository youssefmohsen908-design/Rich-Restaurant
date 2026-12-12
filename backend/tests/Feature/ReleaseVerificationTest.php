<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReleaseVerificationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_payment_and_order_events_email_verified_customers_only_once_per_state_change(): void
    {
        config(['verification.provider' => 'resend', 'verification.resend_key' => 'test', 'verification.from_address' => 'sender@example.test']);
        Http::fake(['https://api.resend.com/emails' => Http::response(['id' => 'test'], 201)]);
        Http::preventStrayRequests();
        $user = User::factory()->create(['email' => 'customer@example.test', 'email_verified_at' => now()]);
        $manager = User::factory()->create(['role' => 'manager']);
        $category = Category::create(['name' => 'Meals', 'slug' => 'meals', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Test item', 'price' => 10, 'is_available' => true]);
        $service = app(OrderService::class);
        $order = $service->place($user, ['name' => $user->name, 'phone' => $user->phone, 'address' => 'Test address', 'payment_method' => 'cod'], null, [$product->id => ['quantity' => 1]], (string) Str::uuid());
        foreach (['accepted', 'preparing', 'ready', 'completed'] as $status) {
            $service->transition($order, $status, $status === 'completed' ? 'paid' : null, $manager);
        }
        $service->transition($order, 'completed', 'paid', $manager);
        Http::assertSentCount(3);
        foreach (['Order received', 'Payment received', 'Order completed'] as $subject) {
            Http::assertSent(fn ($request) => str_contains($request['subject'], $subject) && $request['to'] === ['customer@example.test']);
        }
    }

    public function test_mismatched_images_and_receipts_are_rejected_without_a_file_written(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Meals', 'slug' => 'meals', 'is_active' => true]);
        $file = UploadedFile::fake()->createWithContent('unknown.png', 'not a valid raster image');
        $this->actingAs($admin)->post(route('admin.products.store'), ['category_id' => $category->id, 'name' => 'Test', 'price' => 5, 'image' => $file])
            ->assertSessionHasErrors('image');
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->actingAs(User::factory()->create())->post(route('orders.store'), ['name' => 'Test', 'phone' => '0500000000', 'address' => 'Test address',
            'payment_method' => 'cod', 'idempotency_key' => (string) Str::uuid(),
            'receipt' => UploadedFile::fake()->createWithContent('invalid.pdf', 'not a PDF')])->assertSessionHasErrors('receipt');
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_new_arabic_and_english_messages_have_the_same_keys(): void
    {
        $ar = require resource_path('lang/ar/messages.php');
        $en = require resource_path('lang/en/messages.php');
        foreach (['authenticator_code', 'add_verification_email', 'demo_verification_hint', 'verification_code', 'review_login', 'was_this_you', 'payment_in_progress', 'sold_out'] as $key) {
            $this->assertArrayHasKey($key, $ar);
            $this->assertArrayHasKey($key, $en);
            $this->assertNotSame($ar[$key], $en[$key]);
        }
    }

    public function test_compound_questions_combine_grounded_answers_without_changing_the_cart(): void
    {
        $this->postJson(route('assistant.reply'), ['message' => 'فين طلبي؟ وامتى تفتحوا؟'])->assertOk()
            ->assertJsonPath('link', '/profile/orders')->assertJsonFragment(['local' => true]);
        $this->postJson(route('assistant.reply'), ['message' => 'How do I track my order? What are your opening hours?'])->assertOk()
            ->assertSee('Opening hours')->assertSee('My Orders');
        $this->assertEmpty(session('cart', []));
    }

    public function test_postgres_rejects_invalid_order_states(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL constraint test');
        }
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('orders')->insert(['order_number' => 'fixture', 'customer_name' => 'Fixture', 'phone' => '0500000000', 'address' => 'Fixture',
            'payment_method' => 'cod', 'total' => 0, 'payment_status' => 'unknown']);
    }
}
