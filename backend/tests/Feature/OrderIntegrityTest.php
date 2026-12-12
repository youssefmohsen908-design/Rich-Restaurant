<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Order placement: server-side prices, no duplicates, no overselling, no access to other people's orders. */
class OrderIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function product(float|string $price = 50, ?int $stock = null, bool $available = true): Product
    {
        $category = Category::firstOrCreate(['slug' => 'meals'], ['name' => 'Meals']);

        return Product::create(['category_id' => $category->id, 'name' => 'Test Burger', 'price' => $price, 'is_available' => $available, 'stock_quantity' => $stock]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Customer', 'phone' => '01000000000', 'address' => 'Cairo, test street 1',
            'payment_method' => 'cod', 'idempotency_key' => (string) Str::uuid(),
        ], $override);
    }

    private function order(User $user, Product $product, int $qty = 1, array $override = []): void
    {
        $this->actingAs($user)->withSession(['cart' => [$product->id => ['quantity' => $qty]]])
            ->post(route('orders.store'), $this->payload($override))->assertRedirect();
    }

    public function test_the_customer_cannot_choose_prices_fees_status_or_owner(): void
    {
        $product = $this->product(40);
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->order($user, $product, 2, ['total' => 1, 'subtotal' => 1, 'delivery_fee' => -50, 'status' => 'completed', 'payment_status' => 'paid', 'user_id' => $other->id, 'unit_price' => 0.01]);

        $order = Order::firstOrFail();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('pending', $order->status);
        $this->assertSame('awaiting_review', $order->payment_status);
        $this->assertSame('80.00', $order->total);
        $this->assertSame('80.00', $order->subtotal);
        $this->assertSame('0.00', $order->delivery_fee);
        $this->assertSame('40.00', $order->items()->firstOrFail()->unit_price);
    }

    public function test_totals_are_exact_to_the_cent(): void
    {
        $this->order(User::factory()->create(), $this->product('19.99'), 3);
        $this->assertSame('59.97', Order::firstOrFail()->total);

        \App\Models\OrderStatusHistory::query()->delete();
        Order::query()->delete();
        $this->order(User::factory()->create(), $this->product('0.10'), 3);
        $this->assertSame('0.30', Order::firstOrFail()->total);
    }

    public function test_the_price_is_taken_when_the_order_is_placed_not_when_the_item_was_added_to_the_cart(): void
    {
        $product = $this->product(50);
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['cart' => [$product->id => ['quantity' => 1]]]);

        $product->update(['price' => 65]);
        $this->post(route('orders.store'), $this->payload())->assertRedirect();

        $this->assertSame('65.00', Order::firstOrFail()->total);
    }

    public function test_an_idempotency_key_used_by_someone_else_creates_no_order_and_keeps_the_cart(): void
    {
        $product = $this->product(20, 10);
        $key = (string) Str::uuid();
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->order($first, $product, 1, ['idempotency_key' => $key]);
        $this->assertSame(1, Order::count());
        $this->assertSame(9, $product->fresh()->stock_quantity);

        $this->actingAs($second)->withSession(['cart' => [$product->id => ['quantity' => 2]]])
            ->post(route('orders.store'), $this->payload(['idempotency_key' => $key]))
            ->assertRedirect(route('checkout'))
            ->assertSessionHasErrors('cart')
            ->assertSessionHas('cart');

        $this->assertSame(1, Order::count());
        $this->assertSame(9, $product->fresh()->stock_quantity, 'the failed attempt must not take stock');
    }

    public function test_the_same_user_submitting_twice_gets_the_same_order(): void
    {
        $product = $this->product(20, 10);
        $user = User::factory()->create();
        $payload = $this->payload();

        $this->actingAs($user)->withSession(['cart' => [$product->id => ['quantity' => 2]]])->post(route('orders.store'), $payload);
        $this->withSession(['cart' => [$product->id => ['quantity' => 2]]])->post(route('orders.store'), $payload)->assertRedirect(route('orders.show', Order::firstOrFail()));

        $this->assertSame(1, Order::count());
        $this->assertSame(8, $product->fresh()->stock_quantity);
    }

    public function test_limited_stock_cannot_be_oversold(): void
    {
        $product = $this->product(20, 1);

        $this->actingAs(User::factory()->create())->withSession(['cart' => [$product->id => ['quantity' => 2]]])
            ->post(route('orders.store'), $this->payload())
            ->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    public function test_an_unavailable_item_in_the_cart_blocks_the_order(): void
    {
        $product = $this->product(20, null, false);

        $this->actingAs(User::factory()->create())->withSession(['cart' => [$product->id => ['quantity' => 1]]])
            ->post(route('orders.store'), $this->payload())
            ->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
    }

    public function test_order_numbers_are_unique_and_have_the_expected_shape(): void
    {
        $product = $this->product(10);
        $this->order(User::factory()->create(), $product);
        $this->order(User::factory()->create(), $product);

        $numbers = Order::pluck('order_number');
        $this->assertCount(2, $numbers->unique());
        foreach ($numbers as $number) {
            $this->assertMatchesRegularExpression('/^RCH-\d{6}-[A-Z0-9]{6}$/', $number);
        }
    }

    public function test_a_customer_cannot_view_or_pay_for_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $this->order($owner, $this->product(10));
        $order = Order::firstOrFail();

        $this->actingAs($stranger)->get(route('orders.show', $order))->assertForbidden();
        $this->post(route('orders.pay', $order))->assertForbidden();

        $this->actingAs($owner)->get(route('orders.show', $order))->assertOk();
    }

    public function test_guests_cannot_place_or_view_orders(): void
    {
        $this->post(route('orders.store'), $this->payload())->assertRedirect(route('login'));
        $this->get(route('checkout'))->assertRedirect(route('login'));
        $this->assertSame(0, Order::count());
    }
}
