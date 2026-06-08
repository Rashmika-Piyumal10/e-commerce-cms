<?php

namespace App\Models\Concerns;

use App\Models\Scopes\BelongsToStoreScope;
use App\Models\Store;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope(new BelongsToStoreScope);

        static::creating(function ($model) {
            if (empty($model->store_id) && app()->bound('current.store')) {
                $model->store_id = app('current.store')->id;
            }
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
