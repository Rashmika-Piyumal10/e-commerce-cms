<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Support\StoreContext;
use Closure;
use Illuminate\Http\Request;

class ResolveStoreOptional
{
    public function handle(Request $request, Closure $next)
    {
        $slug = $request->header('X-Store-Slug');

        if ($slug) {
            $store = Store::query()->where('slug', $slug)->first();
            if ($store && $store->active) {
                StoreContext::set($store);
                $request->attributes->set('store', $store);
            }
        }

        return $next($request);
    }
}
