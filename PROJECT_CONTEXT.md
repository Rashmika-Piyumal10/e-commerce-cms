# PROJECT_CONTEXT.md — ShopWave (Multi-Tenant E-Commerce CMS)

> **This file is the single source of truth.** Every Claude Code prompt references it.
> If anything contradicts this file, this file wins. If something seems missing, **ask before improvising.**
> Place this file (plus `CLAUDE.md` and the `.claude/skills/` folder) in the project root before running any prompt.

---

## 1. Mission

ShopWave is a **multi-tenant e-commerce SaaS** — a Shopify-class platform that any merchant can sign up for, configure visually with a drag-and-drop page builder, infuse with AI-generated content, and run their entire store on. One codebase. Thousands of storefronts. Zero merchants writing code.

**The three surfaces:**

1. **Admin Dashboard** (`https://app.shopwave.lk` and tenant subdomains `https://<slug>.shopwave.lk/admin`) — merchants manage products, collections, pages, themes, orders, AI assistant.
2. **Storefront** (`https://<slug>.shopwave.lk` or merchant's own `https://shop.acme.com`) — public-facing store rendered from page-builder data + theme.
3. **Marketing / Signup site** (`https://shopwave.lk`) — landing, pricing, signup, plan checkout.

**The differentiator vs Shopify:** AI is woven into the product as a first-class workflow, not bolted on. Merchants generate product copy, SEO, collection descriptions, and page section text directly inside the admin with streamed Claude responses.

**The technical bet:** Clean Architecture + SOLID + strict Eloquent relations on the backend; reusable Composition-API components + Pinia stores on the frontend. The codebase must be readable by a senior engineer and modifiable by a junior one.

---

## 2. Stack (LOCKED — do not substitute)

| Layer | Tech | Why |
|-------|------|-----|
| Language (BE) | **PHP 8.3+** | Modern PHP (readonly props, enums, first-class callable syntax) |
| Framework (BE) | **Laravel 11** | Streamlined skeleton, attribute-based routes optional |
| Database | **MySQL 8.0+** | Boring, indexed, JSON columns supported |
| Cache & Queue | **Redis 7** | Cache, queues, Reverb broadcasting |
| Auth | **Laravel Sanctum** | SPA token auth, no Passport overhead |
| Realtime | **Laravel Reverb** | First-party WebSockets server |
| Payments | **Stripe** + **Laravel Cashier** | Subscriptions for merchant plans, Checkout for storefront orders |
| AI | **Anthropic Claude API** (`claude-sonnet-4-20250514`) | Streamed responses, tool use, vision |
| Storage | Local disk (dev) / **S3-compatible** (prod) | Product images, page builder media |
| HTTP client (BE) | Laravel HTTP client (Guzzle-backed) | Stream-aware for Anthropic SSE |
| Frontend | **Vue 3.4+** with `<script setup>` Composition API | Modern reactive primitives |
| Build | **Vite 5** | Fast HMR |
| State | **Pinia 2** | Vue 3 first-party state, simpler than Vuex |
| Router | **Vue Router 4** | History mode |
| Styling | **Tailwind CSS 3.4** | Utility-first, no UI library — all components in-house |
| Drag-drop | **`vuedraggable@next`** (Sortable.js Vue 3 wrapper) | Page builder section reordering |
| Forms | **Vanilla `<input>` + composables** | No Vee-Validate dep — own it |
| HTTP client (FE) | Native `fetch` wrapped in `useApi()` composable | No Axios |
| Icons | **Lucide Vue** | Tree-shakeable |
| Charts | **Chart.js + vue-chartjs** | Lighter than Recharts equivalents |
| Markdown render | **`marked` + `dompurify`** | For storefront rich-text sections |
| Tests | **PHPUnit** (backend), **Vitest** (frontend) | **Optional during webinar** — skip unless time allows |
| Linting | **PHP CS Fixer + ESLint** | **Skipped during webinar** |
| TypeScript | **NO** — plain JS in frontend | Webinar speed; teach the patterns, not the type wrangling |

**Why not the screenshot's "OpenAI"?** We're using **Anthropic Claude** instead. Better at instruction-following, better streaming UX, and we want students to learn the Anthropic SDK they'll use in their freelance work.

---

## 3. Project Structure

```
shopwave/
├── PROJECT_CONTEXT.md              # ← this file
├── CLAUDE.md                       # Claude Code project rules
├── PROMPTS_CHEATSHEET.md           # Live demo prompt sequence
├── README.md                       # Quick start
├── WEBINAR_RUNBOOK.md              # Presenter notes
├── .claude/
│   └── skills/                     # Modular skill packages Claude Code loads as needed
│       ├── clean-architecture/SKILL.md
│       ├── multi-tenancy/SKILL.md
│       ├── eloquent-patterns/SKILL.md
│       ├── vue3-patterns/SKILL.md
│       ├── anthropic-ai/SKILL.md
│       └── page-builder/SKILL.md
│
├── backend/                        # Laravel 11 API + storefront SSR
│   ├── app/
│   │   ├── Domain/                 # Pure PHP — no framework deps
│   │   │   ├── Catalog/            # Product, Variant, Collection, PriceMoney VO
│   │   │   ├── Storefront/         # Page, Section, Theme, Block types registry
│   │   │   ├── Identity/           # Store, User, Role, Plan
│   │   │   ├── Sales/              # Order, LineItem, Cart, PaymentIntent
│   │   │   ├── Marketing/          # Coupon, Discount
│   │   │   └── AI/                 # GenerationRequest, GenerationKind enum
│   │   │
│   │   ├── Application/            # Use cases — orchestrate domain + infrastructure
│   │   │   ├── Catalog/            # CreateProduct, UpdateInventory, etc. (action classes)
│   │   │   ├── Storefront/         # SavePage, ReorderSections, ApplyTheme
│   │   │   ├── Sales/              # PlaceOrder, FulfillOrder
│   │   │   └── AI/                 # GenerateProductCopy, StreamCollectionDescription
│   │   │
│   │   ├── Infrastructure/         # External world adapters
│   │   │   ├── AI/                 # AnthropicClient.php, StreamingResponse.php
│   │   │   ├── Payments/           # StripeGateway.php
│   │   │   ├── Persistence/        # Eloquent repositories where they add value
│   │   │   └── Storefront/         # CustomDomainResolver.php
│   │   │
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Api/Admin/      # Admin SPA endpoints (auth required)
│   │   │   │   ├── Api/Storefront/ # Public storefront API (cart, checkout)
│   │   │   │   └── Webhooks/       # Stripe, etc.
│   │   │   ├── Middleware/         # ResolveStore, EnsureRole, SetTenantContext
│   │   │   ├── Requests/           # FormRequest validators
│   │   │   └── Resources/          # API Resources (response shaping)
│   │   │
│   │   ├── Models/                 # Eloquent — Infrastructure layer in spirit
│   │   ├── Policies/               # Authorization (per-model gates)
│   │   ├── Providers/
│   │   ├── Console/Commands/
│   │   └── Support/                # ShopWave-wide helpers (Money, Slug)
│   │
│   ├── bootstrap/, config/, database/migrations/, database/seeders/,
│   │   database/factories/, routes/, tests/, public/, storage/
│   ├── .env.example
│   ├── composer.json
│   └── artisan
│
├── frontend/                       # Vue 3 SPA (admin + storefront in one app)
│   ├── src/
│   │   ├── api/                    # API client wrappers grouped by resource
│   │   │   ├── client.js           # useApi() composable, fetch wrapper
│   │   │   ├── products.js
│   │   │   ├── collections.js
│   │   │   ├── pages.js
│   │   │   ├── themes.js
│   │   │   ├── orders.js
│   │   │   ├── ai.js               # streamGeneration() for SSE
│   │   │   └── auth.js
│   │   │
│   │   ├── components/
│   │   │   ├── ui/                 # Base primitives — owned, not imported
│   │   │   │   ├── BaseButton.vue, BaseInput.vue, BaseTextarea.vue,
│   │   │   │   ├── BaseSelect.vue, BaseModal.vue, BaseTable.vue,
│   │   │   │   ├── BaseBadge.vue, BaseCard.vue, BaseToast.vue,
│   │   │   │   ├── BaseDropdown.vue, BaseSwitch.vue, BaseSpinner.vue
│   │   │   ├── forms/              # FormField.vue, ImageUploader.vue,
│   │   │   │                       # MoneyInput.vue, SlugInput.vue, RichTextEditor.vue
│   │   │   ├── layout/             # AdminLayout.vue, AdminSidebar.vue,
│   │   │   │                       # PublicLayout.vue, StorefrontLayout.vue
│   │   │   ├── catalog/            # ProductCard.vue, VariantEditor.vue, CollectionGrid.vue
│   │   │   ├── builder/            # PageCanvas.vue, SectionList.vue, SectionInspector.vue,
│   │   │   │                       # SectionRenderer.vue, BlockPicker.vue, ThemeCustomizer.vue
│   │   │   ├── ai/                 # AiAssistButton.vue, AiStreamPanel.vue, GenerationHistory.vue
│   │   │   └── storefront/         # Section renderers (Hero, ProductGrid, RichText, etc.)
│   │   │
│   │   ├── composables/            # useApi, useAuth, useToast, useDebounce,
│   │   │   │                       # useDraggable, useAiStream, useTheme, useStoreContext
│   │   ├── pages/
│   │   │   ├── public/             # Landing, Pricing, Login, Signup
│   │   │   ├── admin/              # Dashboard, Products, ProductEditor,
│   │   │   │                       # Collections, Pages, PageEditor, Theme,
│   │   │   │                       # Orders, Customers, Settings, Team
│   │   │   └── storefront/         # StorefrontHome, ProductPage, CollectionPage,
│   │   │                           # Cart, Checkout, Account
│   │   ├── router/                 # index.js — admin + storefront route trees
│   │   ├── stores/                 # Pinia — auth, store (tenant), cart, builder, ai
│   │   ├── lib/                    # format.js (money/date), validators.js
│   │   ├── styles/                 # tailwind.css, design-tokens.css (theme CSS vars)
│   │   ├── App.vue, main.js
│   │
│   ├── index.html, vite.config.js, tailwind.config.js, package.json
│
└── docker/                         # docker-compose.yml + dev environment (bonus)
```

`backend/` and `frontend/` are independent npm/composer projects. Root `package.json` uses `concurrently` to run both in dev.

---

## 4. Architecture Overview

```mermaid
flowchart TB
  subgraph FE["🖥 Frontend SPA (Vue 3 + Vite)"]
    ADMIN[Admin Dashboard]
    STORE[Storefront Renderer]
    PINIA[(Pinia Stores)]
    ADMIN -.-> PINIA
    STORE -.-> PINIA
  end

  subgraph BE["⚙️ Laravel 11 Backend"]
    HTTP[Http Layer<br/>Controllers + Middleware]
    APP[Application Layer<br/>Use Cases]
    DOM[Domain Layer<br/>Pure PHP]
    INFRA[Infrastructure<br/>Eloquent + Adapters]
    HTTP --> APP
    APP --> DOM
    APP --> INFRA
    INFRA --> DOM
  end

  subgraph EXT["🌐 External Services"]
    DB[(MySQL)]
    REDIS[(Redis)]
    S3[(S3)]
    STRIPE[Stripe API]
    ANTHROPIC[Anthropic Claude API]
  end

  FE -- REST /api/admin/* --> HTTP
  FE -- REST /api/storefront/* --> HTTP
  FE -- SSE /api/admin/ai/stream --> HTTP

  INFRA --> DB
  INFRA --> REDIS
  INFRA --> S3
  INFRA --> STRIPE
  INFRA --> ANTHROPIC
```

**The flow:**

- HTTP controllers stay **thin** — validate (FormRequest), call a use-case, return a Resource. No business logic.
- Use cases (`app/Application/...`) orchestrate domain operations.
- Domain entities are **pure PHP** — no Eloquent, no Laravel imports. They model the business.
- Eloquent models are infrastructure — they persist domain state.
- For 80% of CRUD, Eloquent + thin controller is fine. **Use the full layered approach only for complex workflows** (placing orders, AI generation, page builder save). Don't over-engineer simple list/detail endpoints.

---

## 5. Multi-Tenancy Strategy

**Tenant = Store.** One store = one merchant's business.

### Resolution order (middleware `app/Http/Middleware/ResolveStore.php`)

1. **Custom domain match** — if request `Host` matches a `Store.custom_domain` row → that store.
2. **Subdomain match** — if `Host` is `<slug>.shopwave.lk` → look up `Store` by slug.
3. **Header `X-Store-Slug`** — used by admin SPA after login on root domain `app.shopwave.lk`.
4. **JWT/Sanctum token has `store_id`** — fallback.
5. **404** if none resolve and the route requires a store.

`request()->attributes->set('store', $store)` and `request()->attributes->set('storeId', $store->id)`. A helper `store()` returns the resolved store anywhere.

### Database isolation

**Single database, `store_id` foreign key on every tenant-scoped table.**

- All tenant-scoped Eloquent models extend `App\Models\Concerns\BelongsToStore` (trait) which:
  - Adds global scope `where('store_id', store()->id)` to every query.
  - Auto-fills `store_id` on `creating` event.
  - Declares the `belongsTo(Store::class)` relation.
- The global scope **must never be silently disabled in product code.** If you need cross-tenant access (admin reports, super-admin), use `Model::withoutGlobalScope(BelongsToStoreScope::class)` and add an explicit comment explaining why.
- Composite indexes: every tenant-scoped table gets `[store_id, <main_query_column>]` indexes.

### Routes

```php
// routes/api.php

Route::middleware(['auth:sanctum', 'resolve.store', 'ensure.store.member'])
    ->prefix('api/admin')
    ->group(base_path('routes/admin.php'));

Route::middleware(['resolve.store'])
    ->prefix('api/storefront')
    ->group(base_path('routes/storefront.php'));
```

### Storefront vs admin domain

- **Admin** routes resolve via subdomain `<slug>.shopwave.lk/admin/*` or `app.shopwave.lk` + `X-Store-Slug` header.
- **Storefront** API (cart, checkout, product browsing) resolves via custom domain OR subdomain.
- A merchant pointing `shop.acme.com` at our IP with a CNAME, plus saving `custom_domain = 'shop.acme.com'`, sees their store served at that domain.

---

## 6. Roles & Permissions

Roles live on the `store_user` pivot — a user can belong to multiple stores in different roles.

| Role | Capabilities |
|---|---|
| `owner` | Everything, including billing, deleting the store, transferring ownership. Exactly one per store. |
| `admin` | Everything except billing & destroying the store. Can manage team members. |
| `staff` | Products, collections, pages, orders. No team, no settings, no theme publish. |
| `viewer` | Read-only across admin. No mutations. |

**Permissions map** lives in `app/Domain/Identity/RolePermissions.php` as a constant. Both server (policies) and client (Pinia auth store) read the same map shape:

```php
const PERMISSIONS = [
    'owner'  => ['*'],
    'admin'  => [
        'catalog:*', 'storefront:*', 'sales:*', 'marketing:*',
        'ai:*', 'team:*', 'settings:read', 'settings:write'
    ],
    'staff'  => [
        'catalog:*', 'storefront:read', 'storefront:edit',
        'sales:read', 'sales:fulfill', 'ai:generate'
    ],
    'viewer' => [
        'catalog:read', 'storefront:read', 'sales:read', 'marketing:read'
    ],
];
```

`can($action)` resolves `catalog:write` against the role's patterns (`catalog:*` matches). Mirror the same function in JS in `frontend/src/lib/permissions.js`.

Enforce server-side via **Policies** (preferred) + middleware for coarse gates. Enforce client-side via `<RoleGate action="catalog:write">` component + sidebar filtering.

---

## 7. Domain Model

```mermaid
classDiagram
  class Store {
    +uuid id
    +string slug
    +string name
    +string custom_domain
    +Plan plan
    +datetime trial_ends_at
    +ThemeSettings theme
  }
  class User { +uuid id +string email +string name }
  class StoreUser { +Role role }
  class Plan { +string code +int price_cents +int product_limit +int ai_credits_monthly }

  class Collection { +uuid id +uuid store_id +string slug +string title +string description +int position }
  class Product {
    +uuid id +uuid store_id +string slug +string title +string description_html
    +int price_cents +string currency +int inventory_qty +bool track_inventory
    +ProductStatus status +array seo
  }
  class ProductImage { +uuid id +string url +int position +string alt }
  class ProductVariant { +uuid id +string sku +int price_cents +int inventory_qty +array option_values }
  class ProductOption { +string name +array values }

  class Page {
    +uuid id +uuid store_id +string slug +string title
    +PageKind kind +PageStatus status
    +array seo
  }
  class Section {
    +uuid id +uuid page_id +string type +int position
    +array settings +array blocks
  }
  class Theme {
    +uuid id +uuid store_id +string name
    +array tokens (colors, fonts, radii, spacing)
    +array layout (header/footer config)
    +bool published
  }

  class Customer { +uuid id +string email +string name +array addresses }
  class Cart {
    +uuid id +uuid store_id +string session_token +array items
    +int subtotal_cents +int discount_cents +int total_cents
  }
  class Order {
    +uuid id +uuid store_id +string number
    +uuid customer_id +array line_items
    +int subtotal_cents +int tax_cents +int shipping_cents +int total_cents
    +OrderStatus status +FulfillmentStatus fulfillment +PaymentStatus payment
    +string stripe_payment_intent_id
  }
  class LineItem { +uuid product_id +uuid variant_id +string title +int qty +int unit_price_cents +int line_total_cents }

  class Coupon { +uuid id +string code +DiscountKind kind +int value +datetime expires_at }

  class AiGeneration {
    +uuid id +uuid store_id +uuid user_id
    +AiKind kind +string target_type +uuid target_id
    +string prompt_summary +int input_tokens +int output_tokens
    +string status
  }

  Store "1" --> "many" StoreUser
  User "1" --> "many" StoreUser
  Store "1" --> "many" Collection
  Store "1" --> "many" Product
  Collection "many" -- "many" Product
  Product "1" --> "many" ProductImage
  Product "1" --> "many" ProductVariant
  Product "1" --> "many" ProductOption
  Store "1" --> "many" Page
  Page "1" --> "many" Section
  Store "1" --> "1" Theme
  Store "1" --> "many" Customer
  Store "1" --> "many" Cart
  Store "1" --> "many" Order
  Order "1" --> "many" LineItem
  Customer "1" --> "many" Order
  Store "1" --> "many" Coupon
  Store "1" --> "many" AiGeneration
```

---

## 8. Database Schema (Key Tables)

**Universal columns on every tenant-scoped table:**
- `id` CHAR(36) PRIMARY KEY (UUID v4 generated in PHP via `Str::uuid()`)
- `store_id` CHAR(36) NOT NULL, INDEX
- `created_at`, `updated_at` TIMESTAMP
- `deleted_at` TIMESTAMP NULL (soft delete via Laravel's `SoftDeletes` trait)

### `stores`
`id, slug (UNIQUE), name, custom_domain (UNIQUE NULL), owner_user_id, plan_code, trial_ends_at, currency (default 'LKR'), country (default 'LK'), timezone, active (BOOL), stripe_customer_id NULL, stripe_subscription_id NULL`

### `users`
`id, email (UNIQUE), name, password, email_verified_at, remember_token`

### `store_user` (pivot)
`store_id, user_id, role ENUM('owner','admin','staff','viewer'), invited_at, accepted_at`. PK `(store_id, user_id)`.

### `plans`
`code (PK varchar), name, price_cents, currency, billing_period ENUM('monthly','yearly'), product_limit, ai_credits_monthly, custom_domain_allowed BOOL, features JSON`

### `collections`
`id, store_id, slug, title, description, image_url, position INT, seo JSON, ...universal`. Composite UNIQUE `(store_id, slug)`.

### `products`
`id, store_id, slug, title, description_html LONGTEXT, vendor, status ENUM('draft','active','archived'), price_cents, compare_at_price_cents NULL, currency, track_inventory BOOL, inventory_qty, weight_grams, seo JSON, ...universal`. Composite UNIQUE `(store_id, slug)`. Index `(store_id, status)`.

### `product_images`
`id, product_id (FK), url, alt, position`.

### `product_options`  (e.g. "Size", "Color")
`id, product_id, name, position`.

### `product_option_values`
`id, product_option_id, value, position`.

### `product_variants`
`id, product_id, sku UNIQUE NULL, price_cents, compare_at_price_cents NULL, inventory_qty, option_value_ids JSON (array of value ids)`.

### `collection_product` (pivot)
`collection_id, product_id, position INT`. PK `(collection_id, product_id)`.

### `pages`
`id, store_id, slug, title, kind ENUM('home','collection','product','cart','custom'), status ENUM('draft','published'), template VARCHAR NULL, seo JSON, ...universal`. Composite UNIQUE `(store_id, slug)`. Pages of kind `home`, `cart` are singletons per store.

### `sections`
`id, page_id (FK), type VARCHAR (e.g. 'hero', 'product_grid'), position INT, settings JSON, blocks JSON, ...universal`. Index `(page_id, position)`.

### `themes`
`id, store_id, name, tokens JSON, layout JSON, published BOOL, ...universal`. One published theme per store at a time.

### `customers`
`id, store_id, email, name, phone, accepts_marketing BOOL, total_spent_cents DEFAULT 0, ...universal`. Composite UNIQUE `(store_id, email)`.

### `customer_addresses`
`id, customer_id, name, line1, line2, city, region, postal_code, country, phone, is_default BOOL`.

### `carts`
`id, store_id, session_token UNIQUE, customer_id NULL, items JSON, subtotal_cents, discount_cents, total_cents, coupon_code NULL, expires_at, ...universal`.

### `orders`
`id, store_id, number (string, e.g. "1001"), customer_id NULL, email, phone, line_items JSON (denormalized snapshot), subtotal_cents, tax_cents, shipping_cents, discount_cents, total_cents, currency, status ENUM('pending','confirmed','cancelled','refunded'), fulfillment_status ENUM('unfulfilled','partial','fulfilled'), payment_status ENUM('pending','paid','failed','refunded'), stripe_payment_intent_id NULL, shipping_address JSON, billing_address JSON, placed_at, ...universal`. Composite UNIQUE `(store_id, number)`. Index `(store_id, created_at)`.

### `coupons`
`id, store_id, code (UNIQUE per store), kind ENUM('percent','fixed','free_shipping'), value INT, minimum_subtotal_cents, expires_at NULL, uses_count, max_uses NULL, ...universal`.

### `ai_generations`
`id, store_id, user_id, kind ENUM('product_copy','seo_meta','collection_copy','section_text'), target_type, target_id, model VARCHAR, prompt_summary, input_tokens, output_tokens, status ENUM('running','completed','failed','cancelled'), error_message NULL, ...universal`. Index `(store_id, created_at)`.

### `media`
`id, store_id, url, mime_type, size_bytes, width, height, alt, ...universal`.

---

## 9. Eloquent Relations (the strong way)

See `.claude/skills/eloquent-patterns/SKILL.md` for the full pattern guide. The non-negotiables:

- **Every relation has an inverse defined.** No one-way relations.
- **Polymorphism only where it genuinely earns its keep** (e.g. `AiGeneration` targets via `target_type/target_id` morph).
- **No raw queries for tenant data.** Always go through the Eloquent model so the global scope fires.
- **Prefer `withWhereHas` / `whereRelation`** over manual joins.
- **Use Eloquent strict mode** (`Model::shouldBeStrict()` in `AppServiceProvider`) — catches N+1 and missing attributes in dev.
- **`HasUuids` trait** on every model (Laravel 11 first-party UUID PK).
- **Casts** declared on every JSON/datetime/money column. `price_cents` casts to `int`; for money math wrap in `Money` value object via accessor.

Example skeleton for `Product`:

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\BelongsToStore;

class Product extends Model
{
    use HasUuids, SoftDeletes, BelongsToStore;

    protected $fillable = [
        'slug','title','description_html','vendor','status',
        'price_cents','compare_at_price_cents','currency',
        'track_inventory','inventory_qty','weight_grams','seo',
    ];

    protected $casts = [
        'price_cents'              => 'int',
        'compare_at_price_cents'   => 'int',
        'inventory_qty'            => 'int',
        'track_inventory'          => 'bool',
        'seo'                      => 'array',
        'status'                   => \App\Domain\Catalog\ProductStatus::class,
    ];

    public function images()      { return $this->hasMany(ProductImage::class)->orderBy('position'); }
    public function options()     { return $this->hasMany(ProductOption::class)->orderBy('position'); }
    public function variants()    { return $this->hasMany(ProductVariant::class); }
    public function collections() { return $this->belongsToMany(Collection::class)->withPivot('position'); }

    public function scopeActive($q)   { return $q->where('status', ProductStatus::Active); }
    public function scopeSearch($q, $term) {
        return $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")
                                       ->orWhere('slug', 'like', "%{$term}%"));
    }
}
```

---

## 10. Clean Architecture Conventions

Detailed in `.claude/skills/clean-architecture/SKILL.md`. The core rules:

1. **Dependencies point inward.** Domain knows nothing of Laravel. Application knows nothing of HTTP. Http knows nothing of domain internals (it goes through use cases).
2. **Use cases are single-purpose action classes** with one public `__invoke(...)` method. Name them with verb-noun (`PlaceOrder`, `GenerateProductCopy`, `ReorderPageSections`). They live in `app/Application/<Bounded Context>/`.
3. **For simple CRUD where no business rule lives** (e.g. listing collections), it's OK for the controller to talk to the model directly — over-engineering is a sin too. The boundary is: **as soon as you have logic beyond "save these fields", extract a use case.**
4. **DTOs are PHP readonly classes** with public typed props. No setters. Use them at use-case boundaries.
5. **No service classes named `Service`.** Use cases > "services". (`PlaceOrder` not `OrderService`.)
6. **Form Requests handle ALL input validation.** Controllers receive a validated FormRequest, call a use case with a DTO.
7. **API Resources shape ALL output.** No leaking raw Eloquent attributes.
8. **Events for side effects.** Placing an order fires `OrderPlaced`; listeners send the receipt email, decrement stock, notify the merchant. Each listener is queueable.

---

## 11. API Endpoints

All under `/api`. Authenticated admin endpoints require `Authorization: Bearer <sanctum_token>` + store context (via subdomain or `X-Store-Slug` header).

### Auth (no store required on signup)
- `POST /api/auth/signup` — body `{ business_name, slug, owner_name, email, password }` → creates Store + Plan(trial) + User(owner) + default Theme + default Pages (home, cart). Returns `{ token, user, store }`.
- `POST /api/auth/login` — body `{ email, password, store_slug? }`. If user belongs to multiple stores and no `store_slug`, returns list to pick. Else `{ token, user, store }`.
- `POST /api/auth/logout` — revokes current token.
- `GET  /api/auth/me` — returns `{ user, store, role, permissions }`.

### Admin
All under `/api/admin/*` with `auth:sanctum`, `resolve.store`, `ensure.store.member` middleware.

- **Collections**: `GET /collections`, `POST /collections`, `GET /collections/{id}`, `PATCH /collections/{id}`, `DELETE /collections/{id}`, `POST /collections/{id}/reorder-products`.
- **Products**: `GET /products?q=&status=&collection_id=`, `POST /products`, `GET /products/{id}`, `PATCH /products/{id}`, `DELETE /products/{id}`, `POST /products/{id}/duplicate`, `POST /products/bulk` `{action, ids}`.
- **Pages**: `GET /pages`, `POST /pages`, `GET /pages/{id}` (with sections), `PATCH /pages/{id}` (header fields + seo), `DELETE /pages/{id}`.
- **Sections**: `POST /pages/{page}/sections`, `PATCH /sections/{id}`, `DELETE /sections/{id}`, `POST /pages/{page}/sections/reorder` `{ids[]}`.
- **Theme**: `GET /theme`, `PATCH /theme` (tokens + layout), `POST /theme/publish`, `POST /theme/preview` (returns a preview token URL).
- **Orders**: `GET /orders?status=&q=`, `GET /orders/{id}`, `POST /orders/{id}/fulfill`, `POST /orders/{id}/cancel`, `POST /orders/{id}/refund`.
- **Customers**: `GET /customers`, `GET /customers/{id}` (with orders).
- **Coupons**: `GET /coupons`, `POST /coupons`, `PATCH /coupons/{id}`, `DELETE /coupons/{id}`.
- **Team**: `GET /team`, `POST /team/invite`, `PATCH /team/{user}`, `DELETE /team/{user}`.
- **Media**: `POST /media` (multipart upload), `GET /media`, `DELETE /media/{id}`.
- **AI**: `POST /ai/generate` (returns generation id + connects to SSE), `GET /ai/stream/{generation}` (SSE), `GET /ai/history`.
- **Reports**: `GET /reports/overview` (KPIs), `GET /reports/sales?from=&to=&group=day|week|month`, `GET /reports/top-products`.
- **Settings**: `GET /settings`, `PATCH /settings`, `POST /settings/custom-domain` (validate + save).

### Storefront (public — no auth)
Under `/api/storefront/*` with `resolve.store` only.

- `GET /products?q=&collection=&page=`, `GET /products/{slug}`.
- `GET /collections`, `GET /collections/{slug}`.
- `GET /pages/{slug}` (returns page + sections, ready to render).
- `GET /theme/current` (published theme tokens).
- `POST /cart` (create), `GET /cart/{token}`, `PATCH /cart/{token}/items`, `POST /cart/{token}/apply-coupon`.
- `POST /checkout/session` (creates Stripe Checkout session from cart) → `{ session_url }`.

### Webhooks
- `POST /webhooks/stripe` — handles `checkout.session.completed`, `payment_intent.succeeded`, `payment_intent.payment_failed`. Verifies signature.

### Conventions
- Success on mutations returns the created/updated resource via API Resource.
- Errors: `{ message, errors? }` with proper status (400/401/403/404/409/422).
- Lists return `{ data: [], meta: { current_page, per_page, total } }` (Laravel paginator).
- Filtering via query params; sorting via `?sort=-created_at`.
- All money fields serialized as integer cents + a string `formatted` field for display.

---

## 12. Page Builder Spec

The visual differentiator. See `.claude/skills/page-builder/SKILL.md` for the full architecture.

### Concepts

- A **Page** has many ordered **Sections**.
- A **Section** has a `type` (one of a registered set) and a `settings` JSON (the data the section needs) plus an optional `blocks` JSON (repeating sub-items).
- The **section registry** (`app/Domain/Storefront/SectionTypes.php`) declares each section type's schema and the renderer component name on the frontend.

### Initial section types (v1)

| Type | Settings | Blocks |
|---|---|---|
| `hero` | `heading, subheading, image_url, cta_label, cta_link, alignment, height` | — |
| `rich_text` | `content_html, alignment, max_width` | — |
| `featured_collection` | `heading, collection_id, columns, max_items` | — |
| `product_grid` | `heading, product_ids[], columns` | — |
| `image_with_text` | `image_url, heading, body, image_side` | — |
| `testimonials` | `heading` | blocks: `[{author, quote, avatar_url}]` |
| `newsletter` | `heading, body, button_label` | — |
| `faq` | `heading` | blocks: `[{question, answer}]` |
| `spacer` | `height` | — |
| `custom_html` | `html` (sanitized) | — |

(Easy to extend: add an entry to `SectionTypes::REGISTRY`, write a Vue renderer in `frontend/src/components/storefront/sections/`, add a settings form in `frontend/src/components/builder/inspectors/`.)

### Builder UX

`frontend/src/pages/admin/PageEditor.vue`:

- **Three columns:** Left = section list (vertical, draggable with vuedraggable). Middle = preview iframe of storefront with `?preview_token=...&page=...`. Right = inspector for the selected section.
- **Add section:** button at bottom of list → BlockPicker modal → click a type → POST `/sections` with default settings → appears in list + iframe refreshes.
- **Reorder:** drag in list → on drop, POST `/pages/{id}/sections/reorder` with new order → iframe refreshes.
- **Edit:** click a section → inspector loads its specific form (field schema from registry). Save patches the section; iframe refreshes via postMessage `{ type: 'section:updated', id }`.
- **Delete:** trash icon → confirm → DELETE.
- **Live preview:** iframe loads `/preview/{store}/{page}` which is a special storefront route requiring a preview token, not auth.

### Theme Customizer (`frontend/src/pages/admin/Theme.vue`)

- Sidebar of token groups: Colors, Typography, Spacing, Borders, Layout.
- Each token bound to a CSS custom property; changes apply live to the preview iframe via postMessage.
- "Publish" button writes the draft to `themes` row with `published=true`.

### CSS variable strategy

Storefront uses CSS custom properties everywhere:
```css
:root {
  --color-primary: #4f46e5;
  --color-text: #0f172a;
  --color-bg: #ffffff;
  --font-heading: 'Inter';
  --font-body: 'Inter';
  --radius-md: 0.5rem;
  --container-max: 1200px;
}
```
Theme tokens are injected via `<style>` block in `<head>` from theme JSON. No build step needed to change themes.

---

## 13. AI Integration (Anthropic)

See `.claude/skills/anthropic-ai/SKILL.md` for full details. The shape:

### Use cases

| Kind | Where | What it generates |
|---|---|---|
| `product_copy` | Product editor → "✨ AI" button on description | A polished product description from title + bullet points + tone |
| `seo_meta` | Product/page/collection SEO panel | `{title, description}` meta optimized for search |
| `collection_copy` | Collection editor | A short paragraph for the collection landing |
| `section_text` | Page builder rich_text section | Marketing copy for a section given the brand voice + intent |

### Backend flow

1. Frontend POSTs `/api/admin/ai/generate` with `{kind, inputs}`. Server validates, creates an `AiGeneration` row with `status=running`, and returns `{generation_id, stream_url}`.
2. Frontend opens an SSE connection to `stream_url` (`/api/admin/ai/stream/{id}`).
3. Server proxies Anthropic streaming response, forwarding events as SSE to the client. After the stream completes, the server updates the `AiGeneration` row with final token counts and `status=completed`.
4. If Anthropic errors mid-stream, server emits a final SSE event `{event: 'error', data: {...}}` and marks the row `failed`.

### Anthropic client

`app/Infrastructure/AI/AnthropicClient.php`:

- Reads `ANTHROPIC_API_KEY` from `.env`.
- `model = 'claude-sonnet-4-20250514'` by default (configurable).
- Method: `streamMessages(array $messages, array $opts): Generator` — yields chunks (each is a parsed Anthropic event).
- Uses Laravel's HTTP client with streaming sink, not raw cURL.

### Prompts per kind

Each kind has a dedicated `app/Application/AI/<Kind>Prompt.php` class that builds the messages array from the inputs DTO. **Keep the prompts in PHP, version-controlled, reviewable.** Example for `product_copy`:

> System: "You are an expert e-commerce copywriter for ShopWave merchants. Write product descriptions that are clear, scannable, sell the benefit not the feature, and end with a confident call-to-action. Keep paragraphs to 2-3 sentences. Use ## subheadings when there are multiple feature groups. Output Markdown only."
>
> User: builds from `{title, bullets, tone, audience, brand_voice?}`.

### Cost & limit guards

- Per-store `ai_credits_monthly` from the plan. Each successful generation deducts credits proportional to tokens.
- A generation that would exceed credits returns `402 PaymentRequired` before opening the stream.

---

## 14. Stripe Integration

### Merchant subscriptions (Cashier)
- Plans seeded from `plans` table — each has a Stripe Price ID stored in `plans.stripe_price_id`.
- Signup creates trial. Upgrade flow: `POST /api/admin/billing/checkout` → Stripe Checkout for subscription → return URL `/admin/settings/billing?status=success`.
- Webhook `customer.subscription.updated` updates `stores.plan_code`.

### Storefront orders (PaymentIntents via Checkout)
- Buyer fills cart → goes to checkout → frontend POSTs `/api/storefront/checkout/session` → backend creates Stripe Checkout Session with line items from cart + Sri Lanka shipping methods + tax → returns `session_url` → frontend redirects.
- After payment, Stripe redirects to `/checkout/success?session_id=...`. Frontend calls `/api/storefront/orders/by-session/{id}` to fetch the order.
- Webhook `checkout.session.completed` is the **source of truth** — it creates the `Order` row (the redirect-based "success page" might never load).

### Webhook handler skeleton

`app/Http/Controllers/Webhooks/StripeWebhookController.php` verifies signature with `STRIPE_WEBHOOK_SECRET`, dispatches by event type to handler methods (`handleCheckoutSessionCompleted`, etc.). Each handler is idempotent — checks if an order already exists for the session before creating.

---

## 15. Admin UI Spec

Detailed pages in PROMPTS_CHEATSHEET.md. The shell:

- **Layout** (`AdminLayout.vue`): left sidebar (240px expanded / 64px collapsed) + topbar + content.
- **Sidebar groups** (filtered by role):
  - **Operate**: Dashboard, Orders, Customers
  - **Catalog**: Products, Collections
  - **Online Store**: Pages, Theme
  - **Marketing**: Coupons
  - **AI**: Assistant (history), Credits
  - **Settings**: Store, Team, Domain, Billing
- **Topbar**: store name + slug, plan badge, "View store" button (opens storefront in new tab), user dropdown.
- **Empty states**: every list page has a friendly illustration when empty + a "Create your first X" CTA.
- **Loading**: skeleton screens for list pages; spinner inside buttons during action.
- **Toast**: top-right, slide-in, autodismiss 4s, success=green / error=red / info=slate.
- **Design tokens**: slate + indigo base, `rounded-xl`, `shadow-sm`, `border-slate-200`. Primary indigo-600. Use design tokens in `frontend/src/styles/design-tokens.css`.
- **Responsive**: sidebar collapses to hamburger drawer below `lg`. Tables become stacked card lists below `md`.

---

## 16. Storefront UI Spec

Public-facing. Renders pages defined in the builder, themed via tokens.

- **Layout** (`StorefrontLayout.vue`): header (logo, nav, cart icon w/count, search), main slot (rendered sections), footer.
- **Pages auto-rendered:**
  - `/` → home page sections.
  - `/collections/{slug}` → collection page sections + a product grid bound to that collection.
  - `/products/{slug}` → product detail (gallery, variants picker, add-to-cart, AI-generated description rendered).
  - `/cart` → cart line items + checkout button.
  - `/pages/{slug}` → custom page.
  - `/account/*` → customer self-serve (login required).
- **Cart**: client-side Pinia store backed by `localStorage`-stored `session_token`; mutations sync to server immediately.
- **Checkout**: redirect to Stripe Checkout (we don't build a checkout form — Stripe handles it for v1).

---

## 17. Environment Variables

`backend/.env`:
```
APP_NAME=ShopWave
APP_ENV=local
APP_KEY=                          # php artisan key:generate
APP_DEBUG=true
APP_URL=http://app.shopwave.test
ROOT_DOMAIN=shopwave.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shopwave
DB_USERNAME=root
DB_PASSWORD=

REDIS_HOST=127.0.0.1
REDIS_PORT=6379

SANCTUM_STATEFUL_DOMAINS=app.shopwave.test,localhost:5173
SESSION_DOMAIN=.shopwave.test

ANTHROPIC_API_KEY=                # fill in before AI demo
ANTHROPIC_MODEL=claude-sonnet-4-20250514

STRIPE_KEY=                       # publishable
STRIPE_SECRET=                    # secret
STRIPE_WEBHOOK_SECRET=

FILESYSTEM_DISK=local             # local in dev, s3 in prod
```

`frontend/.env`:
```
VITE_API_BASE=http://api.shopwave.test/api
VITE_ROOT_DOMAIN=shopwave.test
VITE_STRIPE_PK=                   # publishable key
```

For dev without /etc/hosts trickery: set `ROOT_DOMAIN=shopwave.test`, add `127.0.0.1 shopwave.test app.shopwave.test wave.shopwave.test` to /etc/hosts. Or run on localhost ports and pass `X-Store-Slug` header from frontend.

---

## 18. Build, Run, Distribute

### Local dev
```
cd backend && composer install && cp .env.example .env && php artisan key:generate && php artisan migrate --seed
cd ../frontend && npm install
cd .. && npm install   # root concurrently
npm run dev            # runs backend (artisan serve) + frontend (vite) in parallel
```

### Production-ish
- Backend: Laravel Octane (Swoole or FrankenPHP), `php artisan octane:start`, behind nginx.
- Queues: `php artisan queue:work redis --queue=default,ai,emails`.
- Frontend: `npm run build` → static assets served by nginx or shipped to Cloudflare Pages.
- DB migrations: `php artisan migrate --force`.

### CI/CD
- GitHub Actions: lint + test + build + (optionally) deploy. Bonus material, not part of the 4-hour live build.

---

## 19. Conventions (NEVER violate)

1. **Tenant scoping is sacred.** Every tenant-scoped Eloquent query MUST go through a model with `BelongsToStore` so the global scope fires. If you bypass it intentionally, comment why.
2. **No business logic in controllers.** Validate → call use case → return Resource. That's it.
3. **Money in cents.** Never floats. Display formatting in `frontend/src/lib/format.js` and PHP `App\Support\Money`.
4. **UUID PKs everywhere.** Eloquent `HasUuids` trait. UUIDs are generated client-side too where helpful.
5. **Soft delete on tenant data.** Use `SoftDeletes` trait.
6. **Form Requests for input.** API Resources for output. No exceptions.
7. **No `dd()`, `var_dump()`, `console.log` in committed code.** Errors go to `Log::` / handled toast.
8. **Eloquent strict mode in dev.** Catches N+1 and missing keys early.
9. **No TypeScript in frontend.** Plain JS + JSDoc when types help.
10. **Reusable Vue components in `components/ui/`.** If you find yourself copy-pasting a `<div class="...">`, extract a component.
11. **One Pinia store per concern**, not per page. Stores: `auth`, `store` (tenant context), `cart`, `builder`, `ai`, `toast`. Pages compose stores.
12. **All AI generations recorded.** Even failed ones — the `ai_generations` row is a billing + audit log.

---

## 20. Webinar Demo Plan (target end-state at 4h mark)

By the end:

1. Visit `http://shopwave.test/signup` → sign up "Wave Coffee" (slug `wave`).
2. Land in admin dashboard. Empty state.
3. Theme → tweak primary color from indigo to amber.
4. Collections → create "Drinks", "Beans".
5. Products → create "Ethiopian Yirgacheffe Beans 250g" → click **✨ AI** → AI streams a product description in 6 seconds. Save.
6. Repeat for 1-2 more products.
7. Pages → Home → drag a Hero section in → set heading "Coffee that wakes you up gently" → AI-generate subheading.
8. Drag in `featured_collection` → bind to Beans → save.
9. Drag in `rich_text` → AI-generate a brand-story paragraph.
10. Click "View store" → opens `wave.shopwave.test` → see the storefront with the amber theme, hero, featured products.
11. Add a product to cart → checkout (Stripe test mode) → return to thank-you.
12. Back in admin → Orders → see the order arrive (webhook fired). Mark fulfilled.
13. (If time) Custom domain → save `acme.shopwave-test.lk` → show DNS instructions.
14. (If time) Invite a teammate as `staff` → sign in as them → see limited sidebar.

This is the storyline. Every prompt in PROMPTS_CHEATSHEET.md is designed to advance toward this demo.

---

**END OF PROJECT_CONTEXT.md** — If something here conflicts with future instructions, this file wins.
