<?php

namespace App\Models;

use App\Domain\Order\OrderStatus;
use App\Domain\Order\PaymentStatus;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasUuids, BelongsToStore;

    protected $fillable = [
        'store_id', 'customer_id', 'number', 'email', 'phone', 'status',
        'subtotal_cents', 'shipping_cents', 'tax_cents', 'discount_cents', 'total_cents',
        'currency', 'payment_status', 'fulfillment_status', 'payment_intent_id',
        'shipping_address', 'billing_address', 'line_items', 'metadata', 'placed_at',
    ];

    protected $casts = [
        'subtotal_cents' => 'int',
        'shipping_cents' => 'int',
        'tax_cents' => 'int',
        'discount_cents' => 'int',
        'total_cents' => 'int',
        'status' => OrderStatus::class,
        'payment_status' => PaymentStatus::class,
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'line_items' => 'array',
        'metadata' => 'array',
        'placed_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
