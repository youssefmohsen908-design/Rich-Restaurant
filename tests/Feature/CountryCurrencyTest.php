<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CountryCurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        $c = Category::create(['name' => 'Grills', 'slug' => 'grills', 'sort_order' => 1, 'is_active' => true]);

        return Product::create(['category_id' => $c->id, 'name' => 'Kebab', 'description' => 'x', 'price' => 100, 'is_available' => true]);
    }

    public function test_prices_are_shown_in_aed_by_default(): void
    {
        $this->assertSame('100.00 AED', Money::format(100.0, 'AE'));
    }

    public function test_conversion_uses_the_currency_decimals_of_the_country(): void
    {
        $this->assertSame('1,360.00 EGP', Money::format(100.0, 'EG'));
        $this->assertSame('10.500 OMR', Money::format(100.0, 'OM'));
    }

    public function test_guest_country_choice_is_kept_in_the_session_and_changes_the_menu(): void
    {
        $this->product();
        $this->post(route('country.switch'), ['country' => 'EG'])->assertRedirect();
        $this->assertSame('EG', Money::current());

        $this->get(route('menu'))->assertOk()->assertSee('1,360.00 EGP');
    }

    public function test_an_unknown_country_is_rejected(): void
    {
        $this->post(route('country.switch'), ['country' => 'XX'])->assertSessionHasErrors('country');
    }

    public function test_signed_in_user_country_is_saved_to_the_account(): void
    {
        $user = User::factory()->create(['phone' => '+971500000001']);
        $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'country' => 'SA'])->assertRedirect();

        $this->assertSame('SA', $user->fresh()->country);
        $this->assertSame('SA', Money::current());
    }

    public function test_admin_amounts_are_shown_in_usd(): void
    {
        $this->assertSame('$10.00', \App\Support\Money::adminFormat(36.725));
        $this->assertSame('10.00', \App\Support\Money::adminInput(36.725));
    }
}
