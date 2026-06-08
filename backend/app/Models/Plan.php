<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasUuids;

    protected $fillable = [
        'code', 'name', 'stripe_price_id', 'monthly_price_cents',
        'currency', 'product_limit', 'ai_credits', 'custom_domain_allowed', 'features',
    ];

    protected $casts = [
        'monthly_price_cents' => 'int',
        'product_limit' => 'int',
        'ai_credits' => 'int',
        'custom_domain_allowed' => 'bool',
        'features' => 'array',
    ];
}
