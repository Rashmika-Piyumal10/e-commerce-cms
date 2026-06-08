---
name: multi-tenancy
description: How ShopWave isolates data per store (tenant) — global scopes, middleware, route binding, and the patterns that prevent cross-tenant data leaks. Use this skill whenever you're writing or modifying anything that touches tenant data — Eloquent models, controllers, queries, middleware, route definitions, seeders. Use this skill whenever the user mentions "store", "tenant", "subdomain", "custom domain", "store_id", "scope", "isolation", or "multi-tenant". Use this skill before writing ANY query that returns rows that belong to a specific store — getting this wrong is a data-leak security bug.
---

# Multi-Tenancy in ShopWave

ShopWave is single-database, row-level multi-tenant. Every tenant-scoped row has a `store_id`. Every query MUST filter by `store_id`. This skill explains the mechanisms that make that automatic — and how to use them correctly.

## The mental model

> **Every request that touches tenant data has exactly one resolved Store. Every Eloquent query against a tenant-scoped table is auto-filtered by that store's id.**

Three things make this work:

1. **`ResolveStore` middleware** — figures out which Store this request belongs to and stores it on the request.
2. **`BelongsToStore` trait + `BelongsToStoreScope`** — on every tenant Eloquent model, automatically constrains queries to the resolved store and fills `store_id` on create.
3. **Discipline** — don't bypass the scope without a deliberate, commented reason.

## Step 1: The Store resolution middleware

```php
// app/Http/Middleware/ResolveStore.php
namespace App\Http\Middleware;

use App\Models\Store;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ResolveStore
{
    public function handle(Request $request, Closure $next)
    {
        $store = $this->resolve($request);

        if (!$store) {
            throw new NotFoundHttpException('Store could not be resolved.');
        }

        if (!$store->active) {
            abort(403, 'This store is currently disabled.');
        }

        // Make accessible from the global helper + request
        app()->instance('current.store', $store);
        $request->attributes->set('store', $store);

        return $next($request);
    }

    private function resolve(Request $request): ?Store
    {
        $host = strtolower($request->getHost());
        $rootDomain = config('shopwave.root_domain'); // e.g. shopwave.lk

        // 1. Custom domain — exact match
        if (!str_ends_with($host, $rootDomain)) {
            return Store::query()
                ->withoutGlobalScopes()
                ->where('custom_domain', $host)
                ->first();
        }

        // 2. Subdomain of root
        $subdomain = substr($host, 0, -strlen($rootDomain) - 1); // strip ".$rootDomain"
        if ($subdomain && $subdomain !== 'app' && $subdomain !== 'www') {
            return Store::query()
                ->withoutGlobalScopes()
                ->where('slug', $subdomain)
                ->first();
        }

        // 3. X-Store-Slug header (used by admin SPA on app.shopwave.lk)
        if ($slug = $request->header('X-Store-Slug')) {
            return Store::query()->withoutGlobalScopes()->where('slug', $slug)->first();
        }

        // 4. Authenticated user with default store in token
        if ($request->user() && $request->user()->currentAccessToken()?->store_id) {
            return Store::query()
                ->withoutGlobalScopes()
                ->find($request->user()->currentAccessToken()->store_id);
        }

        return null;
    }
}
```

Register in `bootstrap/app.php` (Laravel 11) as a named middleware:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'resolve.store'       => \App\Http\Middleware\ResolveStore::class,
        'ensure.store.member' => \App\Http\Middleware\EnsureStoreMember::class,
    ]);
})
```

## Step 2: Global helper

```php
// app/Support/helpers.php (autoloaded via composer.json "files")
if (!function_exists('store')) {
    function store(): \App\Models\Store {
        return app('current.store');
    }
}
```

Now `store()->id` works anywhere downstream of `ResolveStore`.

## Step 3: The `BelongsToStore` trait

```php
// app/Models/Concerns/BelongsToStore.php
namespace App\Models\Concerns;

use App\Models\Scopes\BelongsToStoreScope;
use App\Models\Store;

trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope(new BelongsToStoreScope);

        static::creating(function ($model) {
            if (empty($model->store_id) && app()->bound('current.store')) {
                $model->store_id = store()->id;
            }
        });
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
```

## Step 4: The global scope

```php
// app/Models/Scopes/BelongsToStoreScope.php
namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BelongsToStoreScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (!app()->bound('current.store')) {
            return; // Console commands / queues set store explicitly via SetStoreContext::run($store, fn()=>...).
        }
        $builder->where($model->qualifyColumn('store_id'), store()->id);
    }
}
```

Note: in console and queue contexts there's no resolved store. Two options:

1. Run your code inside a `SetStoreContext::run($store, fn () => ...)` helper that binds + restores `current.store`.
2. Explicitly use `withoutGlobalScopes` and pass `store_id` manually.

```php
// app/Support/SetStoreContext.php
namespace App\Support;

use App\Models\Store;

class SetStoreContext
{
    public static function run(Store $store, \Closure $fn): mixed
    {
        $prev = app()->bound('current.store') ? app('current.store') : null;
        app()->instance('current.store', $store);
        try {
            return $fn();
        } finally {
            if ($prev) app()->instance('current.store', $prev);
            else app()->forgetInstance('current.store');
        }
    }
}
```

## Using the trait

Every tenant-scoped Eloquent model:

```php
class Product extends Model
{
    use HasUuids, SoftDeletes, BelongsToStore;
    // ...
}
```

Now this is automatically scoped:

```php
Product::all();                    // SELECT * FROM products WHERE store_id = ? AND deleted_at IS NULL
Product::find($id);                // also scoped — even by id, you can't fetch another store's product
Product::query()->where('status', 'active')->get();
```

And this auto-fills `store_id`:

```php
Product::create(['title' => 'Foo', 'slug' => 'foo', 'price_cents' => 1000, ...]);
```

## Route model binding stays safe

```php
Route::get('/products/{product}', [ProductController::class, 'show']);
```

When Laravel resolves `{product}` to an Eloquent model, the global scope still applies — so requesting another store's product UUID returns 404. **Free safety.**

## Common patterns

### Cross-tenant query (super-admin / analytics)

```php
$totalProductsAcrossAllStores = Product::withoutGlobalScope(BelongsToStoreScope::class)->count();
// CROSS-TENANT INTENTIONAL: super-admin metric, no store context required.
```

### Seeders and factories

In a seeder, you don't have a resolved store. Use `SetStoreContext`:

```php
SetStoreContext::run($demoStore, function () {
    Product::factory()->count(10)->create(); // store_id auto-filled = $demoStore->id
});
```

### Webhook handlers

A Stripe webhook arrives at `/webhooks/stripe` — no subdomain, no header, no auth. The webhook payload tells us which store via metadata. Resolve manually inside the handler:

```php
public function handleCheckoutCompleted(array $event): void
{
    $storeId = $event['data']['object']['metadata']['store_id'] ?? null;
    $store = Store::withoutGlobalScopes()->find($storeId);
    abort_unless($store, 400, 'Unknown store in webhook');

    SetStoreContext::run($store, function () use ($event) {
        // ...create order, fire events, etc., all auto-scoped.
    });
}
```

### Sanctum tokens are also store-scoped

When a user logs into store A, the issued token has `store_id` claim. If the same user has a separate token for store B, switching is just switching which token is sent.

Token issuance:
```php
$token = $user->createToken('admin', ['store:'.$store->id])->plainTextToken;
// Or extend PersonalAccessToken with a custom `store_id` column.
```

## Anti-patterns (these are bugs, not style)

❌ Raw DB facade query on tenant table:
```php
DB::table('products')->where('id', $id)->first(); // NO global scope — could leak another store's product.
```
✅ Always:
```php
Product::find($id);
```

❌ Disabling scope as a workaround for "it's not finding my record":
```php
Product::withoutGlobalScopes()->find($id); // hides the real bug — wrong store context?
```
✅ Diagnose why the store context is wrong instead.

❌ Storing `store_id` redundantly on grandchild tables when the parent already has one.

Example: `product_images.store_id` is **optional** if you always query through `Product`. If you ever query `ProductImage::where(...)` directly, then yes, denormalize `store_id` onto the table AND scope it.

For ShopWave: **add `store_id` to grandchildren only where you actually query them directly** (e.g. `media` is queried for the asset library across-products, so it gets its own `store_id`; `product_images` are only ever loaded through their parent product, so they don't).

❌ Trusting `$request->input('store_id')` from the client.
✅ Server always reads the resolved `store()->id`, never the client's claim.

## Custom domains: the SaaS magic

A merchant wants `shop.acme.com` to serve their ShopWave store.

1. Merchant in admin → Settings → Custom Domain → enters `shop.acme.com`.
2. ShopWave saves to `stores.custom_domain`, status="pending_dns".
3. UI shows: "Point a CNAME from `shop.acme.com` to `cname.shopwave.lk`. We'll verify automatically."
4. A scheduled job (`php artisan domains:verify`) every minute resolves DNS for pending domains and flips them to `verified` when the CNAME matches.
5. ResolveStore's "custom domain" branch matches incoming requests on that host.
6. **HTTPS:** in production, terminate at Cloudflare or a reverse proxy that issues per-domain certs (Cloudflare for SaaS, Caddy's on-demand TLS, etc.). For the webinar we'll mock this and demonstrate it as a feature, not wire up the cert provisioning live.

## Checklist for new tenant-scoped tables

- [ ] Column `store_id CHAR(36) NOT NULL`.
- [ ] Foreign key + ON DELETE cascade to `stores.id` (or restrict — your call).
- [ ] Index on `store_id` plus a composite with the most-queried column.
- [ ] Eloquent model uses `BelongsToStore` trait + `HasUuids` + `SoftDeletes`.
- [ ] No client field for `store_id` in any FormRequest.
- [ ] If queried independently of a parent, the scope is enough; if always loaded via a relation, you can skip `BelongsToStore` on the child but DO keep `store_id` if you ever might query it.

Get tenant isolation right and the rest of the product gets free safety. Get it wrong and a single leaked query becomes a data breach across all your merchants. **Take this seriously.**
