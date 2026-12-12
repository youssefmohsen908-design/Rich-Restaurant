<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcilePaymob extends Command
{
    protected $signature = 'rich:reconcile-paymob {order} {--bind= : Verified Paymob order ID} {--clear : Release only after confirming no prior link can charge} {--mark-full-refund : Record a full refund already verified in Paymob, no funds moved}';

    protected $description = 'Inspect an ambiguous Paymob intention, or record verified gateway reconciliation.';

    public function handle(): int
    {
        $candidate = Order::where('order_number', $this->argument('order'))->where('payment_method', 'card')->first();
        if (! $candidate) {
            $this->error('Card order not found.');
            return self::FAILURE;
        }
        $id = $this->option('bind');
        $clear = $this->option('clear');
        $this->table(['Order', 'Status', 'Gateway order', 'Attempt', 'Reserved'], [[
            $candidate->order_number, $candidate->payment_status, $candidate->paymob_order_id ?? '-', $candidate->payment_attempts, $candidate->paymob_intention_reserved_at ?? '-',
        ]]);
        if ($this->option('mark-full-refund')) {
            if ($id || $clear || ! $this->confirm('Confirmed in Paymob that this exact transaction was fully refunded? This records the refund; it does not issue one.')) {
                return self::FAILURE;
            }
            return app(\App\Services\OrderService::class)->recordVerifiedFullRefund($candidate) ? self::SUCCESS : self::FAILURE;
        }
        if (! $id && ! $clear) {
            return self::SUCCESS;
        }
        if (($id !== null && ($clear || ! preg_match('/^\d{1,18}$/D', $id))) || ! $this->confirm('Confirmed in Paymob: right merchant, reference and amount; for --clear no old link can charge?')) {
            return self::FAILURE;
        }
        return DB::transaction(function () use ($candidate, $id, $clear): int {
            $order = Order::whereKey($candidate->id)->lockForUpdate()->firstOrFail();
            if (! in_array($order->payment_status, ['pending_payment', 'failed'], true) || $order->paymob_intention_reserved_at?->gt(now()->subMinutes(2))
                || ($id && $order->paymob_order_id && $order->paymob_order_id !== $id)) {
                $this->error('State changed, settled, or the current request may still be running. Nothing changed.');
                return self::FAILURE;
            }
            $order->forceFill(['paymob_order_id' => $clear ? null : $id, 'paymob_client_secret' => null,
                'paymob_intention_at' => null, 'paymob_intention_reserved_at' => null])->save();
            ActivityLog::record('payment.reconciled', $order, ['action' => $clear ? 'clear' : 'bind']);
            return self::SUCCESS;
        });
    }
}
