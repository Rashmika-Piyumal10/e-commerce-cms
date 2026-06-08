<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasUuids, BelongsToStore;

    protected $fillable = [
        'store_id', 'customer_id', 'token', 'items', 'totals',
        'currency', 'expires_at',
    ];

    protected $casts = [
        'items' => 'array',
        'totals' => 'array',
        'expires_at' => 'datetime',
    ];
}
