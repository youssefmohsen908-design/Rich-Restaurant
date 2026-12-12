<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cart = session('cart', []);
        $products = Product::with('category')->whereIn('id', array_keys($cart))->get()->keyBy('id');

        // Items whose product was deleted are dropped from the cart quietly.
        $known = array_intersect_key($cart, $products->all());
        if (count($known) !== count($cart)) {
            session(['cart' => $known]);
            $cart = $known;
        }

        $lines = collect($cart)->map(fn ($item, $id) => [
            'product' => $products[$id],
            'quantity' => (int) ($item['quantity'] ?? 1),
            'available' => (bool) $products[$id]->is_available,
        ])->values();

        // Only items that can still be ordered count towards the totals.
        $subtotal = (float) $lines->where('available', true)->sum(fn ($line) => $line['product']->price * $line['quantity']);
        $deliveryFee = $lines->where('available', true)->isEmpty() ? 0.0 : OrderService::deliveryFee($subtotal);
        $total = $subtotal;

        return view('cart.index', compact('cart', 'products', 'lines', 'subtotal', 'deliveryFee', 'total'));
    }

    public function add(Request $request): RedirectResponse|JsonResponse
    {
        $d = $request->validate(['product_id' => 'required|integer|exists:products,id', 'quantity' => 'nullable|integer|min:1|max:50']);
        $product = Product::where('is_available', true)->find($d['product_id']);

        if (! $product) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('messages.item_unavailable')], 422);
            }
            abort(404);
        }

        $cart = session('cart', []);
        $id = (string) $product->id;
        $cart[$id]['quantity'] = min(50, ($cart[$id]['quantity'] ?? 0) + ($d['quantity'] ?? 1));
        session(['cart' => $cart]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('messages.added_to_cart_named', ['name' => $product->display_name]),
                'count' => static::count($cart),
            ]);
        }

        return back()->with('success', __('messages.added_to_cart'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $d = $request->validate(['quantity' => 'required|integer|min:1|max:50']);
        $cart = session('cart', []);
        if (isset($cart[$product->id])) {
            $cart[$product->id]['quantity'] = $d['quantity'];
            session(['cart' => $cart]);
        }

        return back()->with('success', __('messages.cart_updated'));
    }

    public function remove(Product $product): RedirectResponse
    {
        $cart = session('cart', []);
        unset($cart[$product->id]);
        session(['cart' => $cart]);

        return back()->with('success', __('messages.cart_removed'));
    }

    /** Number of pieces in the cart (what the badge on the cart button shows). */
    public static function count(?array $cart = null): int
    {
        return (int) collect($cart ?? session('cart', []))->sum(fn ($item) => (int) ($item['quantity'] ?? 0));
    }
}
