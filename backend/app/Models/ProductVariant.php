<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    use HasUuids, BelongsToStore;

    protected $fillable = [
        'store_id', 'product_id', 'sku', 'price_cents', 'compare_at_price_cents',
        'inventory_quantity', 'option1', 'option2', 'option3', 'position',
    ];

    protected $casts = [
        'price_cents' => 'int',
        'compare_at_price_cents' => 'int',
        'inventory_quantity' => 'int',
        'position' => 'int',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
