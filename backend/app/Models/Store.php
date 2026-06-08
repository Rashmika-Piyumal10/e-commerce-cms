<?php

namespace App\Models;

use App\Domain\Store\StoreStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Store extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'slug', 'name', 'custom_domain', 'plan_code', 'status',
        'owner_id', 'settings', 'active', 'currency', 'country',
        'timezone', 'stripe_customer_id', 'stripe_subscription_id', 'trial_ends_at',
    ];

    protected $casts = [
        'settings' => 'array',
        'active' => 'bool',
        'status' => StoreStatus::class,
        'trial_ends_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_code', 'code');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'store_user')
            ->withPivot('role', 'permissions', 'invited_at', 'accepted_at')
            ->withTimestamps();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function collections(): HasMany
    {
        return $this->hasMany(Collection::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    public function theme()
    {
        return $this->hasOne(Theme::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
