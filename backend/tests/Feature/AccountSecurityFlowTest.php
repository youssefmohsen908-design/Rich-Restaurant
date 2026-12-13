<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AccountSecurityFlowTest extends TestCase
{
    use DatabaseMigrations;

    private array $codes = [];
    private array $links = [];
    private array $subjects = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['verification.required' => true, 'verification.provider' => 'resend', 'verification.resend_key' => 'test-key',
            'verification.from_address' => 'sender@example.test', 'verification.admin_alert_email' => 'admin@example.test']);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $data = $request->data();
            $this->subjects[] = $data['subject'];
            if (preg_match('/\b(\d{6})\b/', $data['text'] ?? $data['textContent'] ?? '', $match)) {
                $this->codes[] = $match[1];
            }
            if (preg_match('~(/account/review/[a-zA-Z0-9]{64})~', $data['text'] ?? '', $match)) {
                $this->links[] = $match[1];
            }
            return Http::response(['id' => 'test-message'], 201);
        });
    }

    private function form(): array
    {
        return ['name' => 'Verified User', 'email' => 'USER@example.test', 'phone' => '0501112233', 'address' => 'Test address',
            'password' => 'LongPass3210', 'password_confirmation' => 'LongPass3210'];
    }

    public function test_signup_waits_for_the_code_and_binds_the_email(): void
    {
        $this->post(route('register.store'), $this->form())->assertRedirect(route('register.verify'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'user@example.test']);
        $this->get(route('register.verify'))->assertOk();
        $this->post(route('register.verify.store'), ['code' => 'wrong'])->assertSessionHasErrors('code');
        $this->post(route('register.verify.store'), ['code' => $this->codes[0]])->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertNotNull(User::where('email', 'user@example.test')->firstOrFail()->email_verified_at);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.resend.com/emails' && $request->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_brevo_mode_delivers_a_code_using_the_selected_provider(): void
    {
        config(['verification.provider' => 'brevo', 'verification.brevo_key' => 'brevo-test']);
        $this->post(route('register.store'), $this->form())->assertRedirect(route('register.verify'));
        Http::assertSent(fn ($request) => $request->url() === 'https://api.brevo.com/v3/smtp/email' && $request->hasHeader('api-key', 'brevo-test'));
        $this->post(route('register.verify.store'), ['code' => $this->codes[0]])->assertRedirect(route('home'));
    }

    public function test_demo_code_is_local_only_and_does_not_claim_email_ownership(): void
    {
        config(['verification.resend_key' => null, 'verification.brevo_key' => null, 'verification.demo' => true]);
        $this->post(route('register.store'), $this->form())->assertStatus(503);
        $this->app->detectEnvironment(fn () => 'local');
        config(['app.env' => 'local']);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $local = ['HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost'];
        $this->withServerVariables($local)->post('http://localhost' . route('register.store', [], false), $this->form())->assertRedirect(route('register.verify'));
        $this->withServerVariables($local)->post('http://localhost' . route('register.verify.store', [], false), ['code' => 'anything goes'])->assertRedirect(route('home'));
        $this->assertNull(User::where('email', 'user@example.test')->firstOrFail()->email_verified_at);
        Http::assertNothingSent();
    }

    public function test_staff_password_first_then_a_separate_emailed_code(): void
    {
        $staff = User::factory()->create(['name' => 'Staff Test', 'phone' => '0500000123', 'password' => 'LongStaff321', 'role' => 'admin', 'email' => 'staff@example.test', 'email_verified_at' => now()]);
        $base = ['name' => $staff->name, 'phone' => $staff->phone, 'password' => 'LongStaff321'];
        $this->get(route('admin.login'))->assertOk()->assertDontSee('name="totp"', false)->assertDontSee('one-time-code');
        $this->post(route('admin.login.store'), array_merge($base, ['password' => 'WrongPass12345']))->assertSessionHasErrors();
        $this->assertGuest();
        $this->post(route('admin.login.store'), $base)->assertRedirect(route('admin.verify'));
        $this->assertGuest();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.verify'))->assertOk()->assertSee('one-time-code');
        $this->post(route('admin.verify.store'), ['code' => 'bad'])->assertSessionHasErrors('code');
        $this->post(route('admin.verify.store'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->post(route('admin.verify.store'), ['code' => $this->codes[0]])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
        $this->post(route('admin.logout'))->assertRedirect();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_reporting_new_device_requires_password_change_and_invalidates_previous_session(): void
    {
        $user = User::factory()->create(['name' => 'Account Test', 'phone' => '0500012322', 'email' => 'customer@example.test', 'email_verified_at' => now(), 'password' => 'LongPass3210']);
        $this->post(route('login.store'), ['name' => $user->name, 'phone' => $user->phone, 'password' => 'LongPass3210'])->assertRedirect();
        $link = $this->links[0];
        $this->get($link)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertNull($user->fresh()->password_change_required_at);
        $this->post($link, ['decision' => 'no'])->assertRedirect($link);
        $this->assertNotNull($user->fresh()->password_change_required_at);
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->post($link . '/password', ['password' => 'NewerPass3210', 'password_confirmation' => 'NewerPass3210'])->assertRedirect(route('login'));
        $this->assertNull($user->fresh()->password_change_required_at);
        $this->assertTrue(Hash::check('NewerPass3210', $user->fresh()->password));
        $this->get($link)->assertGone();
    }
}

