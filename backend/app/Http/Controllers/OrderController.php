<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function checkout(): View|RedirectResponse
    {
        $cart = session('cart', []);
        if (empty($cart)) {
            return redirect()->route('menu');
        }
        $products = Product::whereIn('id', array_keys($cart))->where('is_available', true)->get()->keyBy('id');
        $items = collect($cart)
            ->map(fn ($item, $id) => ['product' => $products->get((int) $id), 'quantity' => (int) $item['quantity']])
            ->filter(fn ($row) => $row['product'] !== null)
            ->values();
        if ($items->isEmpty()) {
            return redirect()->route('cart')->withErrors(['cart' => __('messages.cart_checkout_unavailable')]);
        }
        $subtotal = $items->sum(fn ($row) => $row['product']->price * $row['quantity']);
        $deliveryFee = \App\Services\OrderService::deliveryFee((float) $subtotal);
        $total = $subtotal + $deliveryFee;

        $paymentMethods = PaymentMethod::enabled();

        return view('checkout', compact('items', 'subtotal', 'deliveryFee', 'total', 'paymentMethods'));
    }

    public function store(StoreOrderRequest $request, OrderService $orders): RedirectResponse
    {
        $user = $request->user();
        $key = $request->validated('idempotency_key');

        // Double submit / refresh: return the order that was already created.
        $existing = Order::where('user_id', $user->id)->where('idempotency_key', $key)->first();
        if ($existing) {
            return redirect()->route('orders.show', $existing);
        }

        $cart = session('cart', []);
        if (empty($cart)) {
            return redirect()->route('menu')->withErrors(['cart' => __('messages.cart_empty')]);
        }

        try {
            $order = $orders->place($user, $request->validated(), $request->file('receipt'), $cart, $key);
        } catch (UniqueConstraintViolationException $e) {
            // Two identical submissions raced; the other one won. Any other unique clash is a real error, not a duplicate.
            $order = Order::where('user_id', $user->id)->where('idempotency_key', $key)->first();
            if (! $order) {
                report($e);

                return redirect()->route('checkout')->withErrors(['cart' => __('messages.order_failed')]);
            }
        }

        session()->forget('cart');

        $message = $order->payment_method === 'card' ? __('messages.order_created_card') : __('messages.order_created');

        return redirect()->route('orders.show', $order)->with('success', $message);
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 403);
        $order->load('items', 'histories');

        return view('orders.show', compact('order'));
    }
}
