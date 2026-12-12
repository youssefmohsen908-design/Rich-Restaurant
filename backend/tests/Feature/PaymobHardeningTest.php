<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Paymob callbacks that are correctly signed but must still not change an order. */
class PaymobHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'paymob.enabled' => true, 'paymob.secret_key' => 'sk_test_x', 'paymob.public_key' => 'pk_test_x',
            'paymob.hmac_secret' => 'hmac_test_secret', 'paymob.integration_ids' => [123456],
        ]);
    }

    private function cardOrder(): Order
    {
        $category = Category::firstOrCreate(['slug' => 'meals'], ['name' => 'Meals']);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Grilled Chicken', 'price' => 125.50, 'is_available' => true, 'stock_quantity' => 10]);

        $this->actingAs(User::factory()->create())->withSession(['cart' => [$product->id => ['quantity' => 2]]])
            ->post(route('orders.store'), [
                'name' => 'Customer', 'phone' => '01000000000', 'address' => 'Cairo, test street 1',
                'payment_method' => 'card', 'idempotency_key' => (string) Str::uuid(),
            ])->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    private function callbackObj(Order $order, array $override = []): array
    {
        if (! $order->paymob_order_id) {
            $order->forceFill(['paymob_order_id' => (string) ($override['order']['id'] ?? (10000 + $order->id))])->save();
        }
        return array_replace_recursive([
            'id' => 987654321, 'pending' => false, 'amount_cents' => (int) round($order->total * 100), 'success' => true,
            'is_auth' => false, 'is_capture' => false, 'is_standalone_payment' => true, 'is_voided' => false, 'is_refunded' => false,
            'is_3d_secure' => true, 'integration_id' => 123456, 'has_parent_transaction' => false, 'owner' => 1,
            'created_at' => '2026-12-08T10:00:00.000000', 'currency' => 'AED', 'error_occured' => false,
            'order' => ['id' => (int) $order->paymob_order_id, 'merchant_order_id' => $order->order_number],
            'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'],
        ], $override);
    }

    /** Independent implementation of Paymob's documented signature (same field order as the Paymob docs). */
    private function sign(array $o): string
    {
        $b = fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : (string) $v;
        $s = $o['source_data'];
        $str = implode('', array_map($b, [
            $o['amount_cents'], $o['created_at'], $o['currency'], $o['error_occured'], $o['has_parent_transaction'], $o['id'],
            $o['integration_id'], $o['is_3d_secure'], $o['is_auth'], $o['is_capture'], $o['is_refunded'], $o['is_standalone_payment'],
            $o['is_voided'], $o['order']['id'], $o['owner'], $o['pending'], $s['pan'], $s['sub_type'], $s['type'], $o['success'],
        ]));

        return hash_hmac('sha512', $str, 'hmac_test_secret');
    }

    private function postCallback(array $obj)
    {
        return $this->postJson('/webhooks/paymob?hmac=' . $this->sign($obj), ['type' => 'TRANSACTION', 'obj' => $obj]);
    }

    public function test_a_replayed_success_callback_cannot_turn_a_refunded_order_back_into_paid(): void
    {
        $order = $this->cardOrder();
        $success = $this->callbackObj($order);

        $this->postCallback($success)->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);

        $this->postCallback($this->callbackObj($order, ['is_refunded' => true, 'has_parent_transaction' => true, 'id' => 987654322]))->assertOk();
        $this->assertSame('refunded', $order->fresh()->payment_status);

        // Paymob (or anyone holding an old genuine message) sends the original success callback again.
        $this->postCallback($success)->assertOk();

        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->id)->where('type', 'payment')->where('to_value', 'paid')->count());
    }

    public function test_a_signed_callback_from_another_integration_is_ignored(): void
    {
        $order = $this->cardOrder();

        $this->postCallback($this->callbackObj($order, ['integration_id' => 999999]))->assertOk();

        $order->refresh();
        $this->assertSame('pending_payment', $order->payment_status);
        $this->assertNull($order->paid_at);
        $this->assertNull($order->paymob_transaction_id);
    }

    public function test_one_gateway_transaction_can_settle_only_one_order_and_the_webhook_still_answers_ok(): void
    {
        $first = $this->cardOrder();
        $second = $this->cardOrder();

        $this->postCallback($this->callbackObj($first))->assertOk();
        $this->postCallback($this->callbackObj($second, ['order' => ['id' => 556]]))->assertOk();   // same transaction id 987654321

        $this->assertSame('paid', $first->fresh()->payment_status);
        $this->assertSame('pending_payment', $second->fresh()->payment_status);
        $this->assertNull($second->fresh()->paymob_transaction_id);
    }

    public function test_the_payment_session_secret_is_wiped_once_the_order_is_paid(): void
    {
        $order = $this->cardOrder();
        $order->forceFill(['paymob_client_secret' => 'cs_test_secret', 'paymob_order_id' => '555', 'paymob_intention_at' => now()])->save();

        $this->postCallback($this->callbackObj($order))->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNull($order->paymob_client_secret);
    }

    public function test_wrong_amount_or_currency_never_marks_the_order_paid(): void
    {
        $order = $this->cardOrder();

        $this->postCallback($this->callbackObj($order, ['amount_cents' => 100]))->assertOk();
        $this->assertSame('pending_payment', $order->fresh()->payment_status);

        $retry = $this->cardOrder();
        $this->postCallback($this->callbackObj($retry, ['currency' => 'USD', 'id' => 111]))->assertOk();
        $this->assertNotSame('paid', $retry->fresh()->payment_status);
    }

    public function test_a_callback_without_a_valid_signature_changes_nothing(): void
    {
        $order = $this->cardOrder();
        $obj = $this->callbackObj($order);

        $this->postJson('/webhooks/paymob?hmac=' . str_repeat('0', 128), ['type' => 'TRANSACTION', 'obj' => $obj])->assertStatus(401);
        $this->postJson('/webhooks/paymob', ['type' => 'TRANSACTION', 'obj' => $obj])->assertStatus(401);

        $this->assertSame('pending_payment', $order->fresh()->payment_status);
    }

    public function test_a_declined_callback_cannot_undo_a_payment_that_already_succeeded(): void
    {
        $order = $this->cardOrder();
        $this->postCallback($this->callbackObj($order))->assertOk();

        $this->postCallback($this->callbackObj($order, ['success' => false, 'id' => 222]))->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
    }
    public function test_refund_metadata_on_original_transaction_does_not_count_as_full_refund(): void
    {
        $order = $this->cardOrder();
        $this->postCallback($this->callbackObj($order))->assertOk();
        $this->postCallback($this->callbackObj($order, ['is_refunded' => true, 'refunded_amount_cents' => (int) ($order->total * 100)]))->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_paymob_id_not_unsigned_merchant_reference_matches_the_order(): void
    {
        $order = $this->cardOrder();
        $obj = $this->callbackObj($order);
        $order->forceFill(['paymob_order_id' => '123654'])->save();
        $this->postCallback($obj)->assertOk();
        $this->assertSame('pending_payment', $order->fresh()->payment_status);
    }
}
