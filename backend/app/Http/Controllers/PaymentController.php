<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class PaymentController extends Controller
{
    public function start(Order $order, PaymobService $paymob): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 403);
        if (! $paymob->enabled()) {
            return redirect()->route('orders.show', $order)->withErrors(['payment' => __('messages.card_unavailable')]);
        }
        try {
            $plan = DB::transaction(function () use ($order): array {
                $current = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if (! $this->payable($current)) {
                    return [];
                }
                if ($current->paymob_client_secret && $current->paymob_intention_at?->gt(now()->subMinutes(50))) {
                    return ['secret' => $current->paymob_client_secret];
                }
                // Never automatically create a second intention if a request might have succeeded, or an old
                // hosted link might still accept a charge. Confirm its state in Paymob before releasing it.
                if ($current->paymob_intention_reserved_at || $current->paymob_order_id) {
                    return ['blocked' => true];
                }
                $current->forceFill(['payment_attempts' => $current->payment_attempts + 1, 'paymob_intention_reserved_at' => now()])->save();
                return ['current' => $current, 'attempt' => (int) $current->payment_attempts];
            });
            if ($plan === []) {
                return redirect()->route('orders.show', $order);
            }
            if (! empty($plan['blocked'])) {
                return $this->pending($order);
            }
            $secret = $plan['secret'] ?? null;
            if ($secret === null) {
                // HTTP is outside all row locks. Reservation is committed first, then the result is bound under a recheck.
                $result = $paymob->createIntention($plan['current'], $plan['attempt']);
                $secret = DB::transaction(function () use ($order, $plan, $result): ?string {
                    $current = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                    if ((int) $current->payment_attempts !== $plan['attempt'] || ! $current->paymob_intention_reserved_at) {
                        return null;
                    }
                    $current->forceFill(['paymob_order_id' => $result['intention_order_id'], 'paymob_intention_reserved_at' => null,
                        'paymob_intention_at' => now(), 'paymob_client_secret' => $this->payable($current) ? $result['client_secret'] : null])->save();
                    return $current->paymob_client_secret;
                });
            }
        } catch (Throwable $error) {
            // A timeout may conceal a successful request. Leave the reservation for reconciliation, never send a second charge blindly.
            logger()->error('Paymob start requires reconciliation', ['order' => $order->order_number, 'error_type' => get_class($error)]);
            return $this->pending($order);
        }
        return $secret === null ? redirect()->route('orders.show', $order) : redirect()->away($paymob->checkoutUrl($secret))->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    private function payable(Order $order): bool
    {
        return $order->payment_method === 'card' && $order->status === 'pending'
            && in_array($order->payment_status, ['pending_payment', 'failed'], true);
    }

    private function pending(Order $order): RedirectResponse
    {
        return redirect()->route('orders.show', $order)->withErrors(['payment' => __('messages.payment_in_progress')]);
    }
}
