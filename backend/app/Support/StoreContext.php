<?php

namespace App\Support;

use App\Models\Store;
use Closure;

class StoreContext
{
    public static function current(): ?Store
    {
        return app()->bound('current.store') ? app('current.store') : null;
    }

    public static function set(Store $store): void
    {
        app()->instance('current.store', $store);
    }

    public static function clear(): void
    {
        if (app()->bound('current.store')) {
            app()->forgetInstance('current.store');
        }
    }

    public static function run(Store $store, Closure $fn): mixed
    {
        $prev = self::current();
        self::set($store);

        try {
            return $fn();
        } finally {
            $prev ? self::set($prev) : self::clear();
        }
    }
}
