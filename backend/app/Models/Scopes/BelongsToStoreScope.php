<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BelongsToStoreScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! app()->bound('current.store')) {
            return;
        }

        $builder->where(
            $model->qualifyColumn('store_id'),
            app('current.store')->id,
        );
    }
}
