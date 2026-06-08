<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasUuids, BelongsToStore;

    protected $fillable = [
        'store_id', 'email', 'first_name', 'last_name', 'phone',
        'accepts_marketing', 'total_spent_cents', 'orders_count',
    ];

    protected $casts = [
        'accepts_marketing' => 'bool',
        'total_spent_cents' => 'int',
        'orders_count' => 'int',
    ];

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
