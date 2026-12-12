<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Support\Receipts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderService
{
    /**
     * Creates an order from the session cart inside one transaction.
     * Products are row-locked (in id order, to avoid deadlocks) so concurrent
     * checkouts cannot oversell limited stock. Totals are always recomputed
     * from the database prices, never from client input.
     */
    public function place(User $user, array $data, ?UploadedFile $receipt, array $cart, string $idempotencyKey): Order
    {
        $isCard = ($data['payment_method'] ?? null) === 'card';
        $initialPayment = $isCard ? 'pending_payment' : 'awaiting_review';
        // Card payments are proven by the gateway, never by an uploaded file.
        $receiptPath = ($isCard || ! $receipt) ? null : Receipts::store($receipt);

        try {
            return DB::transaction(function () use ($user, $data, $cart, $idempotencyKey, $receiptPath, $initialPayment) {
                $ids = array_map('intval', array_keys($cart));
                sort($ids);

                $products = Product::whereIn('id', $ids)
                    ->where('is_available', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($ids === [] || $products->count() !== count($ids)) {
                    throw ValidationException::withMessages(['cart' => __('messages.item_unavailable')]);
                }

                $subtotalCents = 0;
                $lines = [];
                foreach ($ids as $id) {
                    $product = $products[$id];
                    $qty = max(1, min(50, (int) ($cart[$id]['quantity'] ?? 1)));

                    if ($product->stock_quantity !== null && $product->stock_quantity < $qty) {
                        throw ValidationException::withMessages([
                            'cart' => __('messages.out_of_stock', ['name' => $product->name]),
                        ]);
                    }

                    $subtotalCents += (int) round(((float) $product->price) * 100) * $qty;
                    $lines[] = [$product, $qty];
                }

                $subtotal = $subtotalCents / 100;
                $deliveryFee = static::deliveryFee($subtotal);

                $order = Order::create([
                    'user_id' => $user->id,
                    'order_number' => $this->newOrderNumber(),
                    'customer_name' => $data['name'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'payment_method' => $data['payment_method'],
                    'subtotal' => $subtotal,
                    'delivery_fee' => $deliveryFee,
                    'total' => round($subtotal + $deliveryFee, 2),
                    'status' => 'pending',
                    'payment_status' => $initialPayment,
                    'receipt_path' => $receiptPath,
                    'idempotency_key' => $idempotencyKey,
                ]);

                foreach ($lines as [$product, $qty]) {
                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'product_name_en' => $product->name_en,
                        'unit_price' => $product->price,
                        'quantity' => $qty,
                    ]);
                    if ($product->stock_quantity !== null) {
                        $product->decrement('stock_quantity', $qty);
                    }
                }

                $this->record($order, 'status', null, 'pending', $user, null);
                $this->record($order, 'payment', null, $initialPayment, $user, null);
                $this->notifyOrder($order, 'received', $user);

                return $order;
            });
        } catch (Throwable $e) {
            // Do not leave an orphan receipt file behind when the order was not created.
            Receipts::delete($receiptPath);
            throw $e;
        }
    }

    /** Human-readable order reference; re-rolled if it ever collides, so a clash can never be mistaken for a double submit. */
    private function newOrderNumber(): string
    {
        do {
            $number = 'RCH-' . now()->format('ymd') . '-' . Str::upper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    /**
     * Applies a verified Paymob "transaction processed" callback ($obj = body['obj']).
     * Idempotent: Paymob retries callbacks, and the same transaction must never be applied twice.
     */
    public function applyGatewayResult(array $obj): ?Order
    {
        // The signature proves the message came from Paymob, not that it belongs to OUR card integration:
        // when several integrations / merchants share the HMAC secret, only the configured ones may settle an order.
        $integrations = array_map('intval', (array) config('paymob.integration_ids', []));
        if ($integrations === [] || ! in_array((int) data_get($obj, 'integration_id'), $integrations, true)) {
            logger()->warning('Paymob callback for a different integration', ['integration' => data_get($obj, 'integration_id')]);

            return null;
        }

        return DB::transaction(function () use ($obj) {
            $paymobOrderId = (string) data_get($obj, 'order.id', '');
            $order = $paymobOrderId !== ''
                ? Order::where('paymob_order_id', $paymobOrderId)->lockForUpdate()->first()
                : null;

            // Only the signed gateway order ID is authoritative. If a notification beats persistence, retry it.
            if (! $order || $order->payment_method !== 'card') {
                if (Order::whereNotNull('paymob_intention_reserved_at')->where('paymob_intention_reserved_at', '>', now()->subMinutes(2))->exists()) {
                    abort(503, 'Payment reference not recorded yet');
                }
                logger()->warning('Paymob callback for an unbound order', ['paymob_order' => $paymobOrderId]);
                return null;
            }
            $txId = (string) data_get($obj, 'id', '');
            $success = $obj['success'] === true && $obj['error_occured'] === false;
            $pending = $obj['pending'] === true;
            $refunded = $obj['is_refunded'] === true || $obj['is_voided'] === true;
            $expected = (int) round(((float) $order->total) * 100);
            if ((int) $obj['amount_cents'] !== $expected || $obj['currency'] !== strtoupper((string) config('rich.currency', 'AED'))) {
                logger()->critical('Paymob amount or currency mismatch', ['order' => $order->order_number]);
                return $order;
            }
            if ($pending) {
                return $order;
            }
            if ($refunded) {
                if ($success && $order->payment_status === 'paid') {
                    // An updated original transaction can report a partial refund with the original sale amount.
                    // The refund-total field is not signed. Only a signed successful child refund of the exact
                    // order total, or an actual void of the known original transaction, is enough here.
                    $fullRefund = $obj['is_refunded'] && $obj['has_parent_transaction'] && $txId !== $order->paymob_transaction_id;
                    $void = $obj['is_voided'] && $txId === $order->paymob_transaction_id;
                    if ($fullRefund || $void) {
                        $this->setGatewayPayment($order, 'refunded', null, 'gateway full refund/void');
                    } else {
                        logger()->warning('Paymob refund needs reconciliation', ['order' => $order->order_number, 'transaction' => $txId]);
                    }
                }
                return $order;
            }
            if ($obj['is_auth'] && ! $obj['is_capture']) {
                return $order;
            }
            if (! in_array($order->payment_status, ['pending_payment', 'failed'], true)) {
                return $order;
            }
            if (! $success) {
                if ($order->payment_status !== 'failed') {
                    $this->setGatewayPayment($order, 'failed', null, 'declined by gateway');
                }
                return $order;
            }
            if ($txId !== '' && DB::getDriverName() === 'pgsql') {
                // Serialize the same gateway transaction ID across different orders; unique index is the final guard.
                DB::selectOne('select pg_advisory_xact_lock(hashtextextended(?, 62939))', [$txId]);
            }
            if ($txId === '' || Order::where('paymob_transaction_id', $txId)->whereKeyNot($order->getKey())->exists()) {
                logger()->critical('Paymob transaction id missing or already used', ['order' => $order->order_number]);
                return $order;
            }

            $note = in_array($order->status, ['rejected', 'cancelled'], true)
                ? 'paid after the order was cancelled: refund needed'
                : null;
            if ($note) {
                logger()->warning('Paymob payment arrived for a cancelled order', ['order' => $order->order_number]);
            }
            $this->setGatewayPayment($order, 'paid', $txId, $note);

            return $order;
        });
    }

    public function recordVerifiedFullRefund(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $current = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($current->payment_method !== 'card' || $current->payment_status !== 'paid' || ! $current->paymob_transaction_id) {
                return false;
            }
            $this->setGatewayPayment($current, 'refunded', null, 'full refund confirmed in gateway dashboard');
            ActivityLog::record('payment.refund_reconciled', $current);
            return true;
        });
    }

    private function setGatewayPayment(Order $order, string $to, ?string $txId, ?string $note): void
    {
        $from = $order->payment_status;
        $order->payment_status = $to;
        $order->paid_at = $to === 'paid' ? now() : ($to === 'refunded' ? $order->paid_at : null);
        if ($txId !== null) {
            $order->paymob_transaction_id = $txId;
        }
        if ($to === 'paid') {
            $order->paymob_client_secret = null;
        }
        $order->save();
        if (in_array($to, ['paid', 'refunded'], true)) {
            $this->notifyOrder($order, $to);
        }
        $this->record($order, 'payment', $from, $to, null, $note);
    }

    /** Cancels card orders nobody paid for and returns their stock. Returns how many were cancelled. */
    public function cancelUnpaidCardOrders(): int
    {
        $cutoff = now()->subMinutes((int) config('paymob.unpaid_expiry_minutes', 60));
        $count = 0;

        Order::where('payment_method', 'card')
            ->whereIn('payment_status', ['pending_payment', 'failed'])
            ->where('status', 'pending')
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($orders) use (&$count) {
                foreach ($orders as $candidate) {
                    DB::transaction(function () use ($candidate, &$count) {
                        $order = Order::whereKey($candidate->id)->lockForUpdate()->first();
                        // A payment may have landed while we were waiting for the lock.
                        if (! $order || $order->status !== 'pending' || ! in_array($order->payment_status, ['pending_payment', 'failed'], true)) {
                            return;
                        }
                        $this->record($order, 'status', $order->status, 'cancelled', null, 'card payment not completed in time');
                        if ($order->payment_status === 'pending_payment') {
                            $this->record($order, 'payment', 'pending_payment', 'failed', null, 'card payment not completed in time');
                            $order->payment_status = 'failed';
                        }
                        $order->status = 'cancelled';
                        $this->restoreStock($order);
                        $order->save();
                        $count++;
                    });
                }
            });

        return $count;
    }

    /** Delivery fee for a given subtotal, from config/rich.php (never from client input). */
    public static function deliveryFee(float $subtotal): float
    {
        $fee = max(0.0, (float) config('rich.delivery.fee', 0));
        $freeOver = config('rich.delivery.free_over');

        return ($freeOver !== null && $subtotal >= (float) $freeOver) ? 0.0 : round($fee, 2);
    }

    /**
     * Applies a status and/or payment-status change, enforcing the order state
     * machine and payment verification rules, and writes history + activity log.
     */
    public function transition(Order $order, ?string $newStatus, ?string $newPayment, User $actor, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $newPayment, $actor, $note) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $changes = [];

            if ($newStatus !== null && $newStatus !== $order->status) {
                if (! in_array($newStatus, $order->allowedTransitions(), true)) {
                    throw ValidationException::withMessages(['status' => __('messages.invalid_transition')]);
                }
                // A card order is only worked on once the gateway has confirmed the payment.
                if ($order->payment_method === 'card' && $newStatus === 'accepted' && $order->payment_status !== 'paid') {
                    throw ValidationException::withMessages(['status' => __('messages.card_not_paid_yet')]);
                }
                $this->record($order, 'status', $order->status, $newStatus, $actor, $note);
                $changes['status'] = [$order->status, $newStatus];
                $order->status = $newStatus;

                if (in_array($newStatus, ['rejected', 'cancelled'], true)) {
                    $this->restoreStock($order);
                }
            }

            if ($newPayment !== null && $newPayment !== $order->payment_status) {
                $this->assertPaymentChangeAllowed($order, $newPayment, $actor);
                $this->record($order, 'payment', $order->payment_status, $newPayment, $actor, $note);
                $changes['payment_status'] = [$order->payment_status, $newPayment];
                $order->payment_status = $newPayment;
                $order->paid_at = $newPayment === 'paid' ? now() : null;
            }

            if ($changes !== []) {
                $order->save();
                ActivityLog::record('order.updated', $order, $changes);
                if (($changes['payment_status'][1] ?? null) === 'paid') {
                    $this->notifyOrder($order, 'paid');
                }
                if (($changes['status'][1] ?? null) === 'completed') {
                    $this->notifyOrder($order, 'completed');
                }
            }

            return $order;
        });
    }

    private function assertPaymentChangeAllowed(Order $order, string $newPayment, User $actor): void
    {
        abort_unless($actor->hasPermission('payments.verify'), 403);

        // Card payments are changed only by Paymob's signed callback, never by hand.
        if ($order->payment_method === 'card') {
            throw ValidationException::withMessages(['payment_status' => __('messages.card_gateway_only')]);
        }

        if ($order->payment_status === 'paid') {
            throw ValidationException::withMessages(['payment_status' => __('messages.payment_locked')]);
        }

        if ($newPayment !== 'paid') {
            return;
        }

        if (in_array($order->status, ['rejected', 'cancelled'], true)) {
            throw ValidationException::withMessages(['payment_status' => __('messages.payment_not_allowed')]);
        }

        if ($order->payment_method === 'cod') {
            // Cash is only collected when the order is on its way / delivered.
            if (! in_array($order->status, ['ready', 'completed'], true)) {
                throw ValidationException::withMessages(['payment_status' => __('messages.payment_not_allowed')]);
            }
        } elseif (! $order->receipt_path) {
            // Transfers/wallets need a receipt to review before payment counts as successful.
            throw ValidationException::withMessages(['payment_status' => __('messages.receipt_required_to_mark_paid')]);
        }
    }

    private function restoreStock(Order $order): void
    {
        if ($order->stock_restored) {
            return;
        }
        foreach ($order->items()->whereNotNull('product_id')->orderBy('product_id')->get() as $item) {
            Product::whereKey($item->product_id)
                ->whereNotNull('stock_quantity')
                ->increment('stock_quantity', $item->quantity);
        }
        $order->stock_restored = true;
    }

    /**
     * E-mails about an order. The customer is told about every step (needs a verified e-mail);
     * the admin accounts are told when a CARD payment is confirmed and when an order is delivered.
     * Nothing is sent until a mail provider key is configured (AccountMail::configured).
     */
    private function notifyOrder(Order $order, string $event, ?User $user = null): void
    {
        $mail = app(AccountMail::class);
        $card = $order->payment_method === 'card';
        $number = AccountMail::plain($order->order_number, 40);

        $user ??= $order->user;
        if ($user?->email_verified_at && $user->email) {
            $subject = match ($event) {
                'paid' => $card ? 'Card payment received / تم استلام الدفع بالبطاقة' : 'Payment received / تم استلام الدفع',
                'refunded' => 'Payment refunded / تم رد الدفع',
                'completed' => 'Order completed - delivered / اكتمل طلبك وتم توصيله',
                default => 'Order received / تم استلام طلبك',
            };
            $url = rtrim(config('app.url'), '/') . route('orders.show', $order, false);
            $mail->notify($user->email, 'Rich | ' . $subject, $subject . "\nOrder / الطلب: {$number}\n{$url}");
        }

        $adminSubject = match (true) {
            $event === 'paid' && $card => 'Card payment received / دفع بالبطاقة',
            $event === 'completed' => 'Order delivered / تم توصيل الطلب',
            default => null,
        };
        if ($adminSubject !== null) {
            $url = rtrim(config('app.url'), '/') . route('admin.orders.show', $order, false);
            $mail->notifyAdmins('Rich Admin | ' . $adminSubject, $adminSubject
                . "\nOrder / الطلب: {$number}"
                . "\nCustomer / العميل: " . AccountMail::plain($order->customer_name)
                . "\nTotal / الإجمالي: " . number_format((float) $order->total, 2) . ' AED'
                . "\n{$url}");
        }
    }

    private function record(Order $order, string $type, ?string $from, string $to, ?User $actor, ?string $note): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'type' => $type,
            'from_value' => $from,
            'to_value' => $to,
            'user_id' => $actor?->id,
            'note' => $note,
        ]);
    }
}
