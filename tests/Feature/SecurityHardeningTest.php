<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_responses_carry_security_headers_and_a_csp_without_unsafe_inline_scripts(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\/=]+'/", $csp);
    }

    public function test_admin_pages_are_never_cached(): void
    {
        $this->get(route('admin.login'))->assertHeader('Cache-Control');
        $this->assertStringContainsString('no-store', $this->get(route('admin.login'))->headers->get('Cache-Control'));
    }

    public function test_weak_passwords_are_rejected_at_registration(): void
    {
        $base = ['name' => 'A', 'phone' => '01011112222', 'address' => 'x'];
        $this->post(route('register.store'), $base + ['password' => 'short1', 'password_confirmation' => 'short1'])
            ->assertSessionHasErrors('password');
        $this->post(route('register.store'), $base + ['password' => 'onlylettersonly', 'password_confirmation' => 'onlylettersonly'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['phone' => '01011112222']);
    }

    public function test_registered_password_is_stored_hashed_never_in_plain_text(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Strong', 'phone' => '01033334444', 'address' => 'x',
            'password' => 'GoodPassw0rd99', 'password_confirmation' => 'GoodPassw0rd99',
        ])->assertRedirect();

        $stored = User::where('phone', '01033334444')->value('password');
        $this->assertNotSame('GoodPassw0rd99', $stored);
        $this->assertTrue(Hash::check('GoodPassw0rd99', $stored));
        $this->assertTrue(str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2'));
    }

    public function test_login_is_locked_after_repeated_failures_for_the_same_account(): void
    {
        RateLimiter::clear('login');
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['name' => $user->name, 'phone' => $user->phone, 'password' => 'wrong'])->assertSessionHasErrors('phone');
        }

        // 6th attempt is throttled even with the correct password.
        $this->post(route('login.store'), ['name' => $user->name, 'phone' => $user->phone, 'password' => 'password-for-tests'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_role_cannot_be_mass_assigned_through_registration(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Sneaky', 'phone' => '01055556666', 'address' => 'x',
            'password' => 'GoodPassw0rd99', 'password_confirmation' => 'GoodPassw0rd99',
            'role' => 'admin', 'is_admin' => 1,
        ]);

        $user = User::where('phone', '01055556666')->first();
        $this->assertNotNull($user);
        $this->assertFalse($user->isStaff());
    }

    public function test_customer_can_register_and_log_in_with_name_phone_and_password(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Sara Ali', 'phone' => '+20 100 777 8888', 'address' => 'Cairo',
            'password' => 'GoodPassw0rd99', 'password_confirmation' => 'GoodPassw0rd99',
        ])->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', ['name' => 'Sara Ali', 'phone' => '+201007778888']);
        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login.store'), ['name' => 'sara ali', 'phone' => '+201007778888', 'password' => 'GoodPassw0rd99'])
            ->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_one_account_is_limited_across_many_ip_addresses(): void
    {
        RateLimiter::clear('login');
        $user = User::factory()->create();

        // 20 wrong guesses (4 x the per-account limit), each from a different address: no per-IP bucket fills up,
        // but the ceiling for this phone number across ALL addresses does.
        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.$i"])
                ->post(route('login.store'), ['name' => $user->name, 'phone' => $user->phone, 'password' => 'wrong'])
                ->assertSessionHasErrors('phone');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
            ->post(route('login.store'), ['name' => $user->name, 'phone' => $user->phone, 'password' => 'password-for-tests'])
            ->assertStatus(429);
        $this->assertGuest();
    }

    public function test_login_fails_when_any_of_name_phone_or_password_is_wrong(): void
    {
        RateLimiter::clear('login');
        $user = User::factory()->create(['name' => 'Omar Hassan']);

        foreach ([
            ['name' => 'Omar Hassan', 'phone' => $user->phone, 'password' => 'wrong-password-1'],
            ['name' => 'Another Name', 'phone' => $user->phone, 'password' => 'password-for-tests'],
            ['name' => 'Omar Hassan', 'phone' => '01099999999', 'password' => 'password-for-tests'],
        ] as $attempt) {
            $this->post(route('login.store'), $attempt)->assertSessionHasErrors('phone');
            $this->assertGuest();
        }
    }

    public function test_a_phone_number_can_only_be_registered_once(): void
    {
        $existing = User::factory()->create(['phone' => '01022223333']);

        $this->post(route('register.store'), [
            'name' => 'Copy', 'phone' => '010-2222-3333', 'address' => 'x',
            'password' => 'GoodPassw0rd99', 'password_confirmation' => 'GoodPassw0rd99',
        ])->assertSessionHasErrors('phone');
        $this->assertSame(1, User::where('phone', $existing->phone)->count());
    }
}
