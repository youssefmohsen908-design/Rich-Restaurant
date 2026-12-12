<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\AccountMail;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAlertsTest extends TestCase
{
    use DatabaseMigrations;

    private function keys(): void
    {
        config(['verification.provider' => 'resend', 'verification.resend_key' => 'test', 'verification.from_address' => 'sender@example.test']);
        Http::fake(['https://api.resend.com/emails' => Http::response(['id' => 'test'], 201)]);
        Http::preventStrayRequests();
    }

    public function test_no_alert_is_sent_until_a_mail_key_is_configured(): void
    {
        Http::fake();
        User::factory()->create(['role' => 'admin', 'email' => 'owner@example.test', 'email_verified_at' => now()]);
        $this->assertSame([], app(AccountMail::class)->adminRecipients());
        app(AccountMail::class)->notifyAdmins('Subject', 'Body');
        Http::assertNothingSent();
    }

    public function test_recipients_are_verified_admins_and_the_alert_address_only(): void
    {
        $this->keys();
        config(['verification.admin_alert_email' => 'alerts@example.test']);
        User::factory()->create(['role' => 'admin', 'email' => 'owner@example.test', 'email_verified_at' => now()]);
        User::factory()->create(['role' => 'admin', 'email' => 'unverified@example.test', 'email_verified_at' => null]);
        User::factory()->create(['role' => 'manager', 'email' => 'manager@example.test', 'email_verified_at' => now()]);
        User::factory()->create(['email' => 'customer@example.test', 'email_verified_at' => now()]);

        $this->assertEqualsCanonicalizing(['owner@example.test', 'alerts@example.test'], app(AccountMail::class)->adminRecipients());
    }

    public function test_delivery_emails_the_customer_and_the_admin(): void
    {
        $this->keys();
        User::factory()->create(['role' => 'admin', 'email' => 'owner@example.test', 'email_verified_at' => now()]);
        $customer = User::factory()->create(['email' => 'customer@example.test', 'email_verified_at' => now()]);
        $manager = User::factory()->create(['role' => 'manager']);
        $category = Category::create(['name' => 'Meals', 'slug' => 'meals', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Test item', 'price' => 10, 'is_available' => true]);
        $service = app(OrderService::class);
        $order = $service->place($customer, ['name' => "Line one\nFake: pay me", 'phone' => $customer->phone, 'address' => 'Test address', 'payment_method' => 'cod'], null, [$product->id => ['quantity' => 1]], (string) Str::uuid());
        foreach (['accepted', 'preparing', 'ready', 'completed'] as $status) {
            $service->transition($order, $status, $status === 'completed' ? 'paid' : null, $manager);
        }

        Http::assertSent(fn ($r) => str_contains($r['subject'], 'Order completed') && $r['to'] === ['customer@example.test']);
        Http::assertSent(fn ($r) => str_contains($r['subject'], 'Rich Admin | Order delivered') && $r['to'] === ['owner@example.test']
            && ! str_contains($r['text'], "\n" . 'Fake: pay me'));
    }

    public function test_the_signup_code_never_goes_to_the_admin(): void
    {
        $this->keys();
        config(['verification.required' => true]);
        User::factory()->create(['role' => 'admin', 'email' => 'owner@example.test', 'email_verified_at' => now()]);
        $this->post(route('register.store'), ['name' => 'New Customer', 'email' => 'new@example.test', 'phone' => '0501112233', 'address' => 'Test address',
            'password' => 'LongPass3210', 'password_confirmation' => 'LongPass3210'])->assertRedirect(route('register.verify'));
        Http::assertSent(fn ($r) => $r['to'] === ['new@example.test'] && preg_match('/\b\d{6}\b/', $r['text']) === 1);
        Http::assertNotSent(fn ($r) => $r['to'] === ['owner@example.test']);
    }

    public function test_the_local_demo_line_is_gone_from_the_verification_pages(): void
    {
        $this->assertStringNotContainsString('demo_verification_hint', file_get_contents(resource_path('views/auth/verify-email.blade.php')));
        $this->assertStringNotContainsString('demo_verification_hint', file_get_contents(resource_path('views/admin/verify.blade.php')));
        $this->assertStringNotContainsString('demo_verification_hint', file_get_contents(resource_path('views/auth/account-email.blade.php')));
    }
}
