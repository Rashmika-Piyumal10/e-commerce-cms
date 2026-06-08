<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasUuids, BelongsToStore;

    protected $fillable = [
        'store_id', 'code', 'type', 'value_cents', 'usage_limit',
        'used_count', 'starts_at', 'ends_at', 'status',
    ];

    protected $casts = [
        'value_cents' => 'int',
        'usage_limit' => 'int',
        'used_count' => 'int',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];
}
