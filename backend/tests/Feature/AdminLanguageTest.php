<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLanguageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->forceFill(['role' => 'admin'])->save();

        return $u;
    }

    public function test_admin_panel_follows_the_english_switch(): void
    {
        $admin = $this->admin();
        $this->get(route('language.switch', 'en'))->assertRedirect();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Dashboard')
            ->assertSee('عربي', false);
    }

    public function test_admin_panel_is_arabic_by_default(): void
    {
        config(['app.locale' => 'ar']);
        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('الرئيسية');
    }
}
