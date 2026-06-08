<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAddress extends Model
{
    use HasUuids, BelongsToStore;

    protected $fillable = [
        'store_id', 'customer_id', 'line1', 'line2', 'city', 'region',
        'country', 'postal_code', 'is_default',
    ];

    protected $casts = ['is_default' => 'bool'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
