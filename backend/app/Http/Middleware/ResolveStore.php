<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Support\StoreContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ResolveStore
{
    public function handle(Request $request, Closure $next)
    {
        $store = $this->resolve($request);

        if (! $store) {
            throw new NotFoundHttpException('Store could not be resolved.');
        }

        if (! $store->active) {
            abort(403, 'This store is currently disabled.');
        }

        StoreContext::set($store);
        $request->attributes->set('store', $store);

        return $next($request);
    }

    private function resolve(Request $request): ?Store
    {
        $host = strtolower($request->getHost());
        $rootDomain = strtolower((string) config('shopwave.root_domain', env('ROOT_DOMAIN', 'shopwave.local')));

        if ($rootDomain && ! str_ends_with($host, $rootDomain) && ! in_array($host, ['localhost', '127.0.0.1'])) {
            $store = Store::query()->where('custom_domain', $host)->first();
            if ($store) {
                return $store;
            }
        }

        if ($rootDomain && str_ends_with($host, '.'.$rootDomain)) {
            $subdomain = substr($host, 0, -(strlen($rootDomain) + 1));
            if ($subdomain && ! in_array($subdomain, ['app', 'admin', 'www', 'api'])) {
                $store = Store::query()->where('slug', $subdomain)->first();
                if ($store) {
                    return $store;
                }
            }
        }

        if ($slug = $request->header('X-Store-Slug')) {
            return Store::query()->where('slug', $slug)->first();
        }

        if ($request->user()) {
            $storeId = $request->user()->currentAccessToken()?->store_id ?? null;
            if ($storeId) {
                return Store::query()->find($storeId);
            }

            $first = $request->user()->stores()->first();
            if ($first) {
                return $first;
            }
        }

        return null;
    }
}
