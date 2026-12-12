<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Walks EVERY parameter-less GET page of the admin panel and checks who may open it, straight from config/rich.php:
 * guests go to the admin login, customers get 403, staff roles get exactly the pages their permissions allow.
 * A new admin page without a permission rule shows up here as "open to every staff account".
 */
class AdminAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<array{0:string,1:?string}> [route name, required permission or null] */
    private function adminPages(): array
    {
        $pages = [];
        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! str_starts_with($name, 'admin.') || in_array($name, ['admin.login', 'admin.verify'], true) || ! in_array('GET', $route->methods(), true) || $route->parameterNames() !== []) {
                continue;
            }
            $permission = collect($route->gatherMiddleware())->first(fn ($m) => is_string($m) && str_starts_with($m, 'permission:'));
            $pages[] = [$name, $permission ? substr($permission, strlen('permission:')) : null];
        }

        return $pages;
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_admin' => $role === 'admin'])->save();

        return $user;
    }

    private function mayOpen(string $role, ?string $permission): bool
    {
        if ($role === 'customer') {
            return false;
        }
        $granted = (array) config("rich.roles.{$role}", []);

        return $permission === null || in_array('*', $granted, true) || in_array($permission, $granted, true);
    }

    public function test_the_matrix_covers_the_main_admin_pages(): void
    {
        $names = array_column($this->adminPages(), 0);
        foreach (['admin.dashboard', 'admin.orders.index', 'admin.products.index', 'admin.categories.index', 'admin.banners.index', 'admin.payments.edit', 'admin.complaints.index', 'admin.activity', 'admin.password.edit'] as $expected) {
            $this->assertContains($expected, $names);
        }
    }

    public function test_guests_are_always_sent_to_the_admin_login(): void
    {
        foreach ($this->adminPages() as [$name]) {
            $this->get(route($name))->assertRedirect(route('admin.login'));
        }
    }

    public function test_every_admin_page_follows_the_role_permissions(): void
    {
        foreach (['customer', 'staff', 'manager', 'admin'] as $role) {
            $user = $this->userWithRole($role);

            foreach ($this->adminPages() as [$name, $permission]) {
                $response = $this->actingAs($user)->get(route($name));

                if ($this->mayOpen($role, $permission)) {
                    $this->assertTrue($response->isSuccessful(), "{$role} should open {$name}, got {$response->getStatusCode()}");
                } else {
                    $this->assertSame(403, $response->getStatusCode(), "{$role} must NOT open {$name}");
                }
            }
        }
    }

    public function test_payment_settings_are_admin_only(): void
    {
        foreach (['staff', 'manager'] as $role) {
            $this->actingAs($this->userWithRole($role))->get(route('admin.payments.edit'))->assertForbidden();
            $this->actingAs($this->userWithRole($role))->put(route('admin.payments.update'), [])->assertForbidden();
        }
    }

    public function test_the_role_cannot_be_changed_through_the_profile_form(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->patch(route('profile.update'), ['name' => 'New Name', 'role' => 'admin', 'is_admin' => 1])->assertSessionHasNoErrors();

        $customer->refresh();
        $this->assertSame('customer', $customer->role ?? 'customer');
        $this->assertFalse($customer->isStaff());
    }

    public function test_admin_ip_allow_list_hides_the_whole_area_from_other_addresses(): void
    {
        config(['rich.admin_ips' => ['203.0.113.7']]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])->get(route('admin.login'))->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->get(route('admin.login'))->assertOk();
    }
}
