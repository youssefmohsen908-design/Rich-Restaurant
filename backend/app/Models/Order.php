<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'order_number', 'customer_name', 'phone', 'address', 'payment_method',
        'subtotal', 'delivery_fee', 'total', 'status', 'payment_status', 'receipt_path',
        'idempotency_key', 'paid_at', 'stock_restored',
        'paymob_order_id', 'paymob_client_secret', 'paymob_transaction_id', 'paymob_intention_at', 'payment_attempts',
    ];

    protected $hidden = ['paymob_client_secret'];

    protected $casts = [
        'total' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'paymob_client_secret' => 'encrypted',
        'paymob_intention_reserved_at' => 'datetime',
        'paid_at' => 'datetime',
        'paymob_intention_at' => 'datetime',
        'stock_restored' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return list<string> */
    public function allowedTransitions(): array
    {
        return config('rich.order_transitions.' . $this->status, []);
    }
}
