# Claude Code Prompts — ShopWave Webinar Cheatsheet

> Copy-paste these prompts into Claude Code **in order**. Keep this file open on a second monitor during the live demo.
>
> **Total target:** ~4 hours of live build, with ~30 minutes of narration buffer.
> **Stack:** Laravel 11 + Vue 3 Composition API + MySQL + Redis + Anthropic Claude API + Stripe.
> **End state:** A multi-tenant Shopify-class CMS where a merchant can sign up, get a `<slug>.shopwave.lk` storefront, create products, build pages by drag-and-drop, generate product copy with Claude AI streamed live into the UI, and accept a real (test-mode) Stripe payment.

---

## Pre-flight — do this BEFORE going live

| Step | Command / Action |
|---|---|
| 1. Create empty project folder | `mkdir shopwave && cd shopwave` |
| 2. Drop in context files | Copy `PROJECT_CONTEXT.md`, `CLAUDE.md`, `.claude/skills/` into the folder |
| 3. MySQL up | `mysql.server start` (or Docker) — DB `shopwave` created, user has CREATE/DROP |
| 4. Redis up | `redis-server` (default port 6379) |
| 5. Anthropic key in env | `export ANTHROPIC_API_KEY=sk-ant-...` (also paste into `backend/.env` after Prompt 1) |
| 6. Stripe test keys ready | `STRIPE_SECRET=sk_test_...`, `STRIPE_WEBHOOK_SECRET=whsec_...` |
| 7. `/etc/hosts` entries for the demo | `127.0.0.1 acme.shopwave.local demo.shopwave.local admin.shopwave.local` |
| 8. PHP 8.3, Composer 2.7+, Node 20, npm 10 | `php -v && composer -V && node -v` |
| 9. Open VS Code in `shopwave/` | `code .` |
| 10. Open Claude Code in terminal | `claude` — verify it sees the context files |

**Backup plan:** if Anthropic API is down during the live demo, flip `AI_DRIVER=fake` in `.env` after Prompt 5 — the fake driver streams pre-canned text token by token so the UX still shows.

---

## PROMPT 0 — Establish context (run first, every fresh session)

```
Read PROJECT_CONTEXT.md and CLAUDE.md fully. Then read every SKILL.md under .claude/skills/.

After reading, give me a tight 6-bullet confirmation:
1. The three Clean Architecture layers and what lives in each (Domain, Application, Infrastructure, Http)
2. The 4-level multi-tenancy resolution order (subdomain → custom domain → header → query)
3. The Page → Section → blocks data shape
4. How AI streaming works end-to-end (POST /generate kicks off a row, GET /stream/{id} SSE proxies Anthropic)
5. The 5 "never violate" rules I will hold you to
6. The tech stack (PHP/Laravel version, Vue version, no TypeScript)

Then STOP. Do not write code. Do not run commands. Wait for PROMPT 1.
```

**Verify before continuing:** Claude lists those 6 points correctly. If it hallucinates anything (e.g. "Inertia.js" or "TypeScript"), correct it immediately — that drift will compound.

---

## PROMPT 1 — Bootstrap Laravel 11 + Vue 3 monorepo (~15 min)

```
Bootstrap the ShopWave monorepo per PROJECT_CONTEXT.md → Project Structure.

ROOT LEVEL:
1. Root package.json with concurrently scripts:
   - "dev:back"  → "cd backend && php artisan serve --host=0.0.0.0 --port=8000"
   - "dev:front" → "cd frontend && npm run dev"
   - "dev"       → "concurrently \"npm:dev:back\" \"npm:dev:front\""
   - "queue"     → "cd backend && php artisan queue:work"
   Install root devDeps: concurrently.
2. Root .gitignore: vendor/, node_modules/, .env, .env.*, !.env.example, /backend/storage/*.key, /backend/public/storage, /frontend/dist/

BACKEND (backend/):
3. Create Laravel 11 project: `composer create-project laravel/laravel backend "^11.0"`
4. Install required composer packages:
   - laravel/sanctum (REST auth)
   - laravel/cashier (Stripe subscriptions)
   - stripe/stripe-php
   - intervention/image (media)
   - spatie/laravel-permission (RBAC — we'll use this for fine-grained permissions later)
5. Publish Sanctum + Cashier configs, run their migrations.
6. Configure backend/.env:
   - APP_NAME=ShopWave
   - APP_URL=http://api.shopwave.local
   - DB_CONNECTION=mysql, DB_DATABASE=shopwave
   - REDIS_HOST=127.0.0.1
   - SESSION_DRIVER=redis, CACHE_STORE=redis, QUEUE_CONNECTION=redis
   - SANCTUM_STATEFUL_DOMAINS=admin.shopwave.local,acme.shopwave.local,demo.shopwave.local
   - ANTHROPIC_API_KEY=  ANTHROPIC_MODEL=claude-sonnet-4-20250514
   - STRIPE_KEY=  STRIPE_SECRET=  STRIPE_WEBHOOK_SECRET=
   - AI_DRIVER=anthropic   (or 'fake' for offline demo)
7. Create the Clean Architecture folder skeleton inside backend/app/:
   Domain/{Store,Catalog,Storefront,Order,Pricing,Ai,Shared}
   Application/{Auth,Store,Catalog,Storefront,Order,Ai}
   Infrastructure/{Anthropic,Stripe,Persistence,Media}
   Http/{Controllers/{Admin,Storefront,Webhook,Auth},Requests,Resources,Middleware}
   Inside each, add a .gitkeep.
8. Enable Eloquent strict mode in app/Providers/AppServiceProvider.php boot():
   - Model::shouldBeStrict()
   - Model::preventLazyLoading(!app()->isProduction())

FRONTEND (frontend/):
9. Create Vue 3 project: `npm create vite@latest frontend -- --template vue`
10. Install runtime deps:
    - vue-router@4
    - pinia@2 pinia-plugin-persistedstate
    - axios
    - vuedraggable@next sortablejs
    - lucide-vue-next
    - chart.js vue-chartjs
    - @vueuse/core
11. Install dev deps:
    - tailwindcss@3 postcss autoprefixer
    - @vitejs/plugin-vue (already there)
12. Initialize Tailwind. Configure content: ['./index.html', './src/**/*.{vue,js}'].
13. In src/style.css: @tailwind base; @tailwind components; @tailwind utilities;
14. Replace src/App.vue with a minimal router-view shell. Set up src/router/index.js with createRouter + createWebHistory.
15. Set up src/main.js: createApp, pinia (with persistedstate plugin), router, mount #app.
16. Create frontend/.env: VITE_API_URL=http://api.shopwave.local:8000

VERIFY:
- `npm run dev` (root) — both servers boot
- `curl http://localhost:8000` — Laravel default page
- `curl http://localhost:5173` — Vue dev page

OUTPUT: show me `tree -L 3 -I 'node_modules|vendor'` so I can sanity-check the layout.

NO application code beyond what was specified. Pure scaffold.
```

**Verify:** Both servers boot cleanly. Tree matches PROJECT_CONTEXT.md → Project Structure.

> **Webinar tip:** while composer/npm installs run, narrate the architecture diagram on screen. Mention *why* Clean Architecture matters at this scale.

---

## PROMPT 2 — Domain + DB + Multi-tenancy + Auth (~35 min)

```
Reference: PROJECT_CONTEXT.md → Data Models + Multi-Tenancy, .claude/skills/multi-tenancy/SKILL.md, .claude/skills/eloquent-patterns/SKILL.md.

Build the foundation in this exact order.

A. MIGRATIONS — one file per table, timestamped chronologically:
   - 0001_create_stores_table          (id uuid pk, slug unique, name, custom_domain nullable unique, plan_code, status, owner_id, settings json, timestamps, softDeletes)
   - 0002_create_users_table           (rewrite default: id uuid pk, name, email unique, email_verified_at, password, super_admin bool default false, timestamps)
   - 0003_create_store_user_table      (store_id uuid, user_id uuid, role enum[owner,admin,staff,viewer], permissions json nullable, primary[store_id,user_id])
   - 0004_create_plans_table           (id uuid pk, code unique, name, stripe_price_id, monthly_price_cents, product_limit, ai_credits, features json)
   - 0005_create_collections_table     (id uuid pk, store_id, title, handle, description, image_url nullable, sort_order int, status enum[active,draft], seo_title nullable, seo_description nullable, timestamps, softDeletes, unique[store_id, handle])
   - 0006_create_products_table        (id uuid pk, store_id, title, handle, description longText, vendor nullable, status enum, price_cents int, compare_at_price_cents nullable, cost_cents nullable, sku nullable, barcode nullable, inventory_quantity int default 0, weight_grams nullable, requires_shipping bool default true, taxable bool default true, seo_title, seo_description, ai_generated_at nullable timestamp, published_at nullable, timestamps, softDeletes, unique[store_id, handle])
   - 0007_create_product_images_table  (id uuid pk, store_id, product_id, url, alt_text nullable, position int)
   - 0008_create_product_options_table (id uuid pk, store_id, product_id, name string[Size|Color|...], position int, values json)
   - 0009_create_product_variants_table(id uuid pk, store_id, product_id, sku nullable, price_cents int, compare_at_price_cents nullable, inventory_quantity int, option1 nullable, option2 nullable, option3 nullable, position int)
   - 0010_create_collection_product_table (collection_id, product_id, store_id, position int, primary[collection_id, product_id])
   - 0011_create_pages_table           (id uuid pk, store_id, slug, title, seo_title nullable, seo_description nullable, status enum[draft,published], published_at nullable, is_home bool default false, timestamps, softDeletes, unique[store_id, slug])
   - 0012_create_sections_table        (id uuid pk, store_id, page_id, type string[50], position int, settings json, blocks json nullable, timestamps, index[page_id, position])
   - 0013_create_themes_table          (id uuid pk, store_id unique, name, tokens json, timestamps)
   - 0014_create_customers_table       (id uuid pk, store_id, email, first_name nullable, last_name nullable, phone nullable, accepts_marketing bool default false, total_spent_cents int default 0, orders_count int default 0, timestamps, unique[store_id, email])
   - 0015_create_customer_addresses_table (id uuid pk, store_id, customer_id, line1, line2 nullable, city, region nullable, country, postal_code, is_default bool, timestamps)
   - 0016_create_carts_table           (id uuid pk, store_id, customer_id nullable, token unique, items json, totals json, currency string[3], expires_at, timestamps)
   - 0017_create_orders_table          (id uuid pk, store_id, customer_id nullable, number string unique, email, status enum[pending,paid,fulfilled,cancelled,refunded], subtotal_cents, shipping_cents, tax_cents, discount_cents, total_cents, currency, payment_status, payment_intent_id nullable, shipping_address json, billing_address json, line_items json, metadata json nullable, placed_at, timestamps)
   - 0018_create_coupons_table         (id uuid pk, store_id, code, type enum[percent,fixed], value_cents int, usage_limit int nullable, used_count int default 0, starts_at, ends_at nullable, status enum[active,disabled], timestamps, unique[store_id, code])
   - 0019_create_ai_generations_table  (id uuid pk, store_id, user_id, kind string, status enum[running,completed,cancelled,failed], target_type nullable, target_id nullable, prompt_input json, output longText nullable, input_tokens int default 0, output_tokens int default 0, error nullable, timestamps)
   - 0020_create_media_table           (id uuid pk, store_id, filename, mime, size_bytes, url, width nullable, height nullable, alt_text nullable, timestamps)

   Run them: `php artisan migrate`. Verify no errors.

B. ELOQUENT MODELS — under app/Models/. For each:
   - use HasUuids, SoftDeletes where the migration has softDeletes
   - $fillable = explicit list (no $guarded='id' shortcuts)
   - $casts: declare every JSON, enum, money, bool, datetime
   - Inverse relations on both sides
   - Apply the BelongsToStore trait to EVERY model except Store itself, User, and Plan.

C. DOMAIN ENUMS — pure PHP 8.1 enums under app/Domain/:
   - Domain/Store/StoreStatus.php       (active, suspended, deleted)
   - Domain/Catalog/ProductStatus.php   (draft, active, archived)
   - Domain/Order/OrderStatus.php       (pending, paid, fulfilled, cancelled, refunded)
   - Domain/Order/PaymentStatus.php     (pending, authorized, paid, refunded, failed)
   - Domain/Storefront/PageStatus.php   (draft, published)
   - Domain/Ai/GenerationStatus.php     (running, completed, cancelled, failed)
   - Domain/Pricing/Currency.php        (LKR, USD, GBP, EUR, AUD) — value method, symbol(), decimalPlaces()
   - Domain/Shared/Role.php             (owner, admin, staff, viewer)

D. VALUE OBJECTS — app/Domain/Pricing/Money.php (immutable, cents int + currency, plus/minus/multiply/format())

E. MULTI-TENANCY INFRASTRUCTURE — per .claude/skills/multi-tenancy/SKILL.md:
   - app/Models/Concerns/BelongsToStore.php (trait)
   - app/Models/Scopes/BelongsToStoreScope.php (global scope)
   - app/Http/Middleware/ResolveStore.php (4-level resolution)
   - app/Support/StoreContext.php with static current/set/run helpers
   - Register ResolveStore on the 'api' group in bootstrap/app.php

F. AUTH — app/Http/Controllers/Auth/{Register,Login,Logout,Me}Controller.php
   - POST /api/auth/register   — name, email, password, store_name, store_slug → creates User + Store + store_user(owner) in a DB transaction
   - POST /api/auth/login      — email, password → Sanctum token (with store IDs the user belongs to)
   - POST /api/auth/logout     — revoke current token
   - GET  /api/auth/me         — current user + stores list
   FormRequests for each (RegisterRequest validates slug uniqueness and format ^[a-z0-9-]{3,40}$).
   Resource: UserResource, StoreResource.

G. ROUTES — routes/api.php:
   - Group: prefix 'api', no middleware: auth endpoints
   - Group: prefix 'api', middleware ['auth:sanctum', 'resolve.store']: admin endpoints (placeholder — we'll add controllers next prompt)

H. SEEDER — database/seeders/DemoSeeder.php
   - Creates Plan "free" (0 LKR, 50 products, 100 AI credits) and "pro" (5000 LKR/mo, unlimited, 5000 AI credits)
   - Creates User "owner@acme.test" / "password" with Store "acme"
   - Creates User "owner@demo.test" / "password" with Store "demo"
   - Each store gets a Theme with default tokens (see page-builder SKILL.md §7)
   - Each store gets a Page slug='home' is_home=true with a Hero section
   Run it: `php artisan db:seed`

VERIFY at the end:
- `php artisan migrate:status` — all 20 migrations ran
- `php artisan tinker` → `App\Models\Store::count()` → 2
- `curl -X POST http://localhost:8000/api/auth/login -d 'email=owner@acme.test&password=password' -H 'Accept: application/json'` → returns a token
- Repeat the call with that token + `X-Store-Slug: acme` against `GET /api/auth/me` → returns user with stores=[acme]

NO controllers for catalog/pages/orders yet. That's the next prompt.
```

**Verify:** All migrations green. Login returns a token. `/api/auth/me` works with `X-Store-Slug: acme`.

> **Webinar tip:** this is the densest prompt. Pause here for ~5 min to walk the audience through the multi-tenancy middleware code — that's the architectural punchline of the whole CMS.

---

## PROMPT 3 — Products + Collections + Media CRUD (~25 min)

```
Reference: PROJECT_CONTEXT.md → API Endpoints → Admin Catalog, .claude/skills/clean-architecture/SKILL.md, .claude/skills/eloquent-patterns/SKILL.md.

Build the catalog admin API.

A. PRODUCTS (CRUD + variants + images):
   Controller: app/Http/Controllers/Admin/ProductController.php
   - index   GET    /api/admin/products            — paginated, search by title/sku, filter by status/collection, eager load images
   - store   POST   /api/admin/products            — create with images[] + options[] + variants[] in one transaction
   - show    GET    /api/admin/products/{product}  — with images, options, variants, collections
   - update  PUT    /api/admin/products/{product}  — partial update; replace images/options/variants if present in payload
   - destroy DELETE /api/admin/products/{product}  — soft delete
   - duplicate POST /api/admin/products/{product}/duplicate
   - bulk-update POST /api/admin/products/bulk     — body: ids[], action enum[publish,unpublish,delete,archive]

   FormRequest: ProductStoreRequest, ProductUpdateRequest (title required min 3, price_cents int min 0, status enum, handle slug pattern, images.* url|max 1000, options.*.name string, variants.*.price_cents int).
   Resource: ProductResource (with conditional ImageResource collection and VariantResource).

   Application layer:
   - app/Application/Catalog/CreateProductHandler.php — orchestrates Product + images + options + variants creation, generates handle from title if absent, fires ProductCreated event.
   - app/Application/Catalog/UpdateProductHandler.php

B. COLLECTIONS:
   Controller: CollectionController.php
   - index, store, show, update, destroy (standard REST)
   - POST   /api/admin/collections/{collection}/products      — body: product_ids[] — attach
   - DELETE /api/admin/collections/{collection}/products      — body: product_ids[] — detach
   - POST   /api/admin/collections/{collection}/reorder       — body: product_ids[] — set pivot position

C. MEDIA:
   Controller: MediaController.php
   - POST   /api/admin/media — multipart upload(s). Use Intervention/image for dims. Store in storage/app/public/stores/{store_id}/media/. Return public URL.
   - GET    /api/admin/media — list with pagination + search by filename
   - DELETE /api/admin/media/{media}

   Run `php artisan storage:link`.

D. POLICIES:
   - app/Policies/ProductPolicy.php, CollectionPolicy.php
   - Every method checks $user->can act on $product->store_id (via role in store_user pivot).
   - Register in AuthServiceProvider.
   - The owner/admin role = full CRUD. staff = create/update, no delete. viewer = read only.

E. ROUTES — wire all the above into routes/api.php under the 'auth:sanctum + resolve.store' group.

F. SMOKE TEST — write tests/Feature/Admin/ProductCrudTest.php with:
   - test_user_can_list_products
   - test_user_cannot_see_other_store_products  ← THE CRITICAL TEST
   - test_user_can_create_product_with_variants
   - test_handle_is_auto_generated_from_title
   - test_product_validation_errors_are_returned
   Run `php artisan test --filter=ProductCrudTest` — all green.

NO Vue frontend yet. Pure API.
```

**Verify:** `php artisan test --filter=ProductCrudTest` — all green. Manual curl: create a product as `acme`, try to fetch it with `demo`'s token → 404.

---

## PROMPT 4 — Page Builder backend + Theme system (~25 min)

```
Reference: .claude/skills/page-builder/SKILL.md FULLY before writing anything. Re-read it. The architecture there is non-negotiable.

A. SECTION TYPE REGISTRY:
   - app/Domain/Storefront/SectionTypes.php — copy the registry from the skill (all 10 types: hero, rich_text, featured_collection, product_grid, image_with_text, testimonials, newsletter, faq, spacer, custom_html).

B. PAGES:
   Controller: PageController.php
   - GET    /api/admin/pages
   - POST   /api/admin/pages                    — body: title, slug? (auto from title)
   - GET    /api/admin/pages/{page}             — eager load sections ordered by position
   - PUT    /api/admin/pages/{page}             — metadata only (title, slug, seo_*, is_home)
   - DELETE /api/admin/pages/{page}             — cannot delete is_home; 422 if attempted
   - POST   /api/admin/pages/{page}/publish     — status=published, published_at=now
   - POST   /api/admin/pages/{page}/duplicate   — clone + sections
   - GET    /api/admin/pages/{page}/preview-url — generate temporarySignedRoute for preview iframe

   When setting is_home=true on a page, automatically set is_home=false on all other pages in the store (in same transaction).

C. SECTIONS:
   Controller: SectionController.php
   - POST   /api/admin/pages/{page}/sections           — body: { type, position? } — applies SectionTypes::defaults($type)
   - PUT    /api/admin/sections/{section}              — body: { settings, blocks } — validated per type
   - DELETE /api/admin/sections/{section}
   - POST   /api/admin/pages/{page}/sections/reorder   — body: { ids[] } — single round-trip bulk update in a transaction

   FormRequest: SectionUpdateRequest — per the skill, branches validation on $section->type and SectionTypes::allowsBlocks().

D. THEME:
   Controller: ThemeController.php
   - GET  /api/admin/theme   — returns the single theme row for current store (auto-create if missing using defaults)
   - PUT  /api/admin/theme   — body: { name?, tokens } — validate tokens shape (color.*, font.*, layout.*)

E. STOREFRONT PUBLIC API (no auth, store resolved by subdomain):
   Controller: app/Http/Controllers/Storefront/PageController.php
   - GET /api/storefront/pages/{slug}     — returns published page + sections, with referenced products/collections HYDRATED (so the frontend doesn't need a second round-trip per section).
     Resolve products inside featured_collection sections, product_grid sections, etc. The Application layer handler: app/Application/Storefront/HydratePageHandler.php walks sections, batches DB queries by collection_id/product_ids, returns enriched payload.
   - GET /api/storefront/home             — special-case: returns the store's is_home page

   Controller: app/Http/Controllers/Storefront/ThemeController.php
   - GET /api/storefront/theme   — returns tokens (used by the storefront layout to apply CSS variables)

F. PREVIEW ROUTE (signed):
   - GET /preview/pages/{page} — returns a Blade view that loads the Vue storefront app pointing at draft data. Verify auth via signed URL middleware.

G. TESTS:
   tests/Feature/Admin/PageBuilderTest.php
   - test_create_page_with_default_home_section
   - test_add_hero_section_applies_defaults_from_registry
   - test_update_section_validates_against_type_registry
   - test_reorder_sections_is_atomic
   - test_cannot_send_invalid_section_type
   - test_storefront_returns_hydrated_page
   - test_storefront_does_not_return_draft_pages

VERIFY: all tests green; curl `GET /api/storefront/home` with `Host: acme.shopwave.local` → returns hero JSON with hydrated theme tokens.
```

**Verify:** Drag-drop API works via curl (reorder endpoint). Storefront `/api/storefront/home` returns hydrated data for `acme` but not `demo` (because of the Host header).

---

## PROMPT 5 — Anthropic AI streaming integration (~20 min)

```
Reference: .claude/skills/anthropic-ai/SKILL.md COMPLETELY. The streaming protocol there is the contract.

A. INFRASTRUCTURE CLIENT:
   - app/Infrastructure/Anthropic/AnthropicClient.php
     - Constructor takes API key + model from config('services.anthropic')
     - public function streamMessages(array $messages, ?string $system = null, int $maxTokens = 2048): \Generator
     - Uses curl_multi or Guzzle stream with CURLOPT_WRITEFUNCTION to read SSE events progressively
     - Yields associative arrays per event: ['type' => 'text', 'text' => '...'], ['type' => 'usage', 'input_tokens' => X, 'output_tokens' => Y], ['type' => 'done'], ['type' => 'error', 'message' => '...']
   - Add config/services.anthropic = ['api_key' => env('ANTHROPIC_API_KEY'), 'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-20250514')]

B. FAKE DRIVER (offline fallback for the live demo):
   - app/Infrastructure/Anthropic/FakeAiClient.php — same shape, yields the same event types, but uses a hardcoded text block split by word with usleep(40_000) between words. Toggled by AI_DRIVER=fake.
   - Bind the interface app/Domain/Ai/AiClient.php in a service provider: when AI_DRIVER=fake bind FakeAiClient, else bind AnthropicClient.

C. PROMPT CLASSES — versioned in PHP:
   - app/Domain/Ai/Prompts/ProductCopyPrompt.php
     - static system(): string  — "You are a world-class e-commerce copywriter. Write concise, conversion-focused product descriptions..."
     - static user(array $input): string — interpolates the merchant's input (title, vendor, tags, target_audience, tone)
   - app/Domain/Ai/Prompts/SeoMetaPrompt.php — generates seo_title (<=60 chars) + seo_description (<=160 chars). Returns JSON.
   - app/Domain/Ai/Prompts/CollectionCopyPrompt.php
   - app/Domain/Ai/Prompts/PageHeroPrompt.php — for the Hero section AI button

   Registry: app/Domain/Ai/Prompts/PromptRegistry.php — maps 'kind' string to a Prompt class. {product_copy, seo_meta, collection_copy, page_hero}.

D. CONTROLLERS:
   - app/Http/Controllers/Admin/Ai/GenerateController.php
     POST /api/admin/ai/generate
       - body: { kind, target_type?, target_id?, input: {...} }
       - validates kind via PromptRegistry::exists
       - creates ai_generations row status=running
       - returns { generation_id }
   - app/Http/Controllers/Admin/Ai/StreamController.php
     GET /api/admin/ai/stream/{generation}
       - sets headers Content-Type: text/event-stream, Cache-Control: no-cache, X-Accel-Buffering: no, Connection: keep-alive
       - calls ob_implicit_flush(true), ignore_user_abort(false)
       - resolves Prompt class from generation.kind
       - opens streamMessages() generator and forwards each chunk as `event: chunk\ndata: {json}\n\n`
       - on done: updates generation row with output, tokens, status=completed
       - on connection_aborted: status=cancelled
       - on exception: status=failed, error=message

E. ENDPOINTS to LIST + CANCEL generations:
   - GET    /api/admin/ai/generations           — paginated history
   - POST   /api/admin/ai/generations/{generation}/cancel — sets status=cancelled if running (the SSE controller polls this state to break early)

F. AI CREDITS GUARD:
   - Middleware app/Http/Middleware/CheckAiCredits.php — counts ai_generations.output_tokens in current billing period vs store's plan.ai_credits. If exhausted, 402 Payment Required.
   - Apply to /api/admin/ai/generate only.

G. TESTS:
   tests/Feature/Admin/AiGenerateTest.php
   - test_generate_endpoint_creates_running_generation
   - test_stream_endpoint_streams_chunks_with_fake_driver  ← uses AI_DRIVER=fake
   - test_generation_marked_completed_after_stream
   - test_credits_exhausted_returns_402
   - test_unknown_kind_returns_422

VERIFY: with AI_DRIVER=anthropic and your real key in .env:
- curl -N -H "Authorization: Bearer <token>" -H "X-Store-Slug: acme" \
       http://localhost:8000/api/admin/ai/stream/<id>
- You see chunked SSE output stream in your terminal. Switch to AI_DRIVER=fake and re-run — same shape, fake content.
```

**Verify:** SSE stream observable via curl -N. Fake driver works (this is your live-demo safety net). Token usage gets recorded in `ai_generations`.

---

## PROMPT 6 — Stripe Checkout + Orders + Webhooks (~20 min)

```
Reference: PROJECT_CONTEXT.md → Stripe Integration + Order workflow.

A. CHECKOUT FLOW (storefront → Stripe → back):
   - app/Http/Controllers/Storefront/CheckoutController.php
     - POST /api/storefront/checkout/session
       body: { cart_token, customer: { email, name, address }, shipping_method }
       - Validates cart exists + items still in stock + prices still match products (re-fetch).
       - Creates Order in status=pending (line items snapshot from cart).
       - Creates Stripe Checkout Session in store's connected account if applicable (v1: platform account, plan upgrades only — see B), with metadata { order_id, store_id }.
       - Returns { checkout_url }.

B. SUBSCRIPTION BILLING (admin plan upgrade — Cashier):
   - Make User Billable (use HasFactory + Billable trait).
   - POST /api/admin/billing/checkout — body: { plan_code } → returns Cashier checkout URL.
   - POST /api/admin/billing/portal   → returns Cashier billing portal URL.

C. WEBHOOK:
   - app/Http/Controllers/Webhook/StripeWebhookController.php
     POST /api/webhooks/stripe — verify signature with STRIPE_WEBHOOK_SECRET.
     Dispatch by event type to dedicated handlers under app/Application/Stripe/:
       checkout.session.completed → MarkOrderPaidHandler (find order by metadata.order_id, set status=paid, payment_status=paid, payment_intent_id, decrement inventory atomically per line item, fire OrderPaid event)
       invoice.paid                 → activate/extend store's subscription
       customer.subscription.deleted→ downgrade store to free plan
     Idempotency: track processed event IDs in a `webhook_events` table to ignore duplicates.

D. ORDER ADMIN UI ENDPOINTS:
   - GET  /api/admin/orders
   - GET  /api/admin/orders/{order}
   - POST /api/admin/orders/{order}/fulfill   — status=fulfilled, captures tracking?
   - POST /api/admin/orders/{order}/refund    — Stripe refund + status=refunded

E. INVENTORY ATOMIC DECREMENT — when a payment succeeds:
   In MarkOrderPaidHandler, for each line item:
   DB::table('products')
       ->where('id', $line->product_id)
       ->where('store_id', $line->store_id)
       ->where('inventory_quantity', '>=', $line->qty)
       ->decrement('inventory_quantity', $line->qty);
   If affected rows = 0 for any line, log a critical alert (oversold) — order still succeeds, but flag for manual reconciliation.

F. TESTS:
   tests/Feature/Storefront/CheckoutTest.php
   - test_checkout_session_creates_pending_order
   - test_webhook_marks_order_paid_and_decrements_inventory
   - test_duplicate_webhook_event_is_idempotent
   - test_oversold_order_is_logged

VERIFY:
- Use Stripe CLI: `stripe listen --forward-to http://localhost:8000/api/webhooks/stripe`
- Trigger: `stripe trigger checkout.session.completed`
- Check orders table — relevant order moved to paid.
```

**Verify:** Stripe CLI shows webhook hits → 200. An order moves `pending` → `paid`. Inventory decrements.

---

## PROMPT 7 — Vue admin shell + Pinia stores + Layout (~25 min)

```
Reference: .claude/skills/vue3-patterns/SKILL.md. Composition API only, no Options API.

A. PROJECT STRUCTURE under frontend/src/:
   components/
     ui/           BaseButton, BaseInput, BaseTextarea, BaseSelect, BaseModal, BaseDrawer, BaseSpinner, BaseCard, BaseToast, BaseTable, BaseEmptyState, BaseBadge, BaseTabs
     forms/        FormField, FormErrors, FileUpload, ImageUpload, ColorPicker, IconPicker
     layout/       AdminShell, AdminSidebar, AdminTopbar, AdminBreadcrumbs
     catalog/      ProductCard, ProductForm, ProductImagesEditor, ProductVariantsEditor, CollectionCard, CollectionPicker
     builder/      BuilderCanvas, BuilderSidebar, BuilderInspector, SectionWrapper, SectionPicker, inspectors/{HeroInspector, RichTextInspector, ...}
     storefront/   PageRenderer, SectionRenderer, sections/{Hero, RichText, FeaturedCollection, ProductGrid, ImageWithText, Testimonials, Newsletter, Faq, Spacer, CustomHtml}
     ai/           AiAssistButton, AiStreamPanel, AiGenerationHistory
   composables/
     useApi.js, useForm.js, useAiStream.js, useDebounce.js, useClipboard.js, useToast.js, useConfirm.js
   stores/
     auth.js, store.js (current store + switching), cart.js (storefront cart), builder.js, ai.js, toast.js, products.js
   router/index.js
   layouts/
     AdminLayout.vue, StorefrontLayout.vue, AuthLayout.vue, BlankLayout.vue
   views/
     auth/{Login,Register,ForgotPassword}.vue
     admin/{Dashboard, Products/{Index,Show,New}, Collections/{Index,Show,New}, Pages/{Index,Show}, PageBuilder, Theme, Orders/{Index,Show}, Customers/{Index,Show}, Settings/{General,Domains,Billing,Team}, Ai/History}.vue
     storefront/{Home, ProductDetail, CollectionDetail, Cart, Checkout, Page}.vue

B. UI PRIMITIVES — implement BaseButton, BaseInput, BaseModal, BaseTextarea, BaseSelect, BaseSpinner, BaseToast, BaseTable, BaseCard fully per the vue3-patterns skill design contract. Each in its own file. NO third-party UI library.

C. COMPOSABLES:
   - useApi.js — axios instance pre-configured with VITE_API_URL, attaches Authorization + X-Store-Slug headers from useAuthStore/useStoreStore. On 401, redirects to /login. On 403/404/422, throws structured error.
   - useForm.js — reactive form state with field-level errors, submitting flag, submit handler that catches Laravel 422.
   - useAiStream.js — per the anthropic-ai skill: fetch + ReadableStream, parses SSE, exposes { text, isStreaming, start(generationId), cancel() }.
   - useDebounce.js — useDebouncedRef + useDebouncedFn.
   - useToast.js — wraps useToastStore for ergonomic toast.success/error/info.

D. STORES:
   - auth.js: user, token, login(email, password), register(payload), logout(), fetchMe(). Persists token only.
   - store.js: currentStore, availableStores, switchStore(slug), refreshStore(). Persists currentStore.slug.
   - toast.js: toasts[], add({ kind, message, ttl }), dismiss(id).
   - products.js (catalog): list, pagination, filters, fetchList, fetchOne, create, update, delete (calls API via useApi).

E. ROUTER guard:
   - Routes under /admin require auth. If not authed, redirect to /login.
   - Routes under /admin require currentStore. If user has no stores, redirect to /onboarding (placeholder view).
   - Login page redirects to /admin/dashboard on success.

F. LAYOUT — AdminLayout.vue:
   - Sidebar with sections: Catalog (Products, Collections), Storefront (Pages, Theme), Sales (Orders, Customers), Marketing (Coupons, Newsletter), AI (History), Settings.
   - Topbar with store switcher dropdown + user menu + global search placeholder.
   - <router-view /> in main content area.
   - <BaseToast /> mounted at root.

G. DASHBOARD:
   - admin/Dashboard.vue: 4 stat cards (Orders today, Revenue today, Products, Page views), 1 line chart (revenue last 14 days using vue-chartjs).
   - API endpoint: GET /api/admin/reports/dashboard — returns the aggregate data. Build this endpoint quickly: ReportsController@dashboard.

VERIFY:
- npm run dev → admin loads at http://localhost:5173/admin (login required)
- Log in with owner@acme.test / password
- Dashboard renders with seeded data (empty stats are fine)
- Store switcher works (switch between acme and demo, data scopes correctly)
```

**Verify:** Login → admin shell → store switcher works → dashboard renders without errors. Network tab shows all requests carry `Authorization` + `X-Store-Slug` headers.

---

## PROMPT 8 — Product / Collection admin UI + AI inline (~25 min)

```
Build the catalog admin UI on top of the shell from PROMPT 7.

A. PRODUCTS LIST — views/admin/Products/Index.vue
   - BaseTable with: image, title, status badge, price, stock, last updated.
   - Search input (debounced), status filter (All / Active / Draft / Archived).
   - Pagination.
   - Bulk select with bulk-update actions: Publish, Unpublish, Delete, Archive.
   - "New product" button → /admin/products/new.

B. PRODUCT FORM — components/catalog/ProductForm.vue (used by New and Edit):
   Sections:
   - Basics: title (required), description (rich textarea with AI assist button next to label), vendor, status.
   - Pricing: price, compare_at_price, cost, taxable toggle.
   - Inventory: SKU, barcode, quantity, requires_shipping toggle, weight.
   - Images: drag-to-reorder grid (ProductImagesEditor.vue) using vuedraggable. Upload via ImageUpload. Show as thumbnail grid with alt-text input on hover.
   - Variants: ProductVariantsEditor.vue. Define options (Size, Color, ...), values per option, auto-generate cartesian product variants, per-variant price + sku + qty editable in a table.
   - Collections: CollectionPicker.vue — multi-select to attach to collections.
   - SEO: seo_title, seo_description (with "Generate with AI" button calling kind=seo_meta).

C. AI INLINE BUTTON — components/ai/AiAssistButton.vue
   - Props: kind ('product_copy' | 'seo_meta' | ...), input (the merchant's form values to feed the prompt), modelValue (the field it writes to)
   - On click: opens a small panel below the field showing the streaming text live as it's generated. Uses useAiStream composable.
   - When stream completes: writes the result back into v-model.
   - Show input/output token counts and credits remaining.

   In ProductForm:
   - Description field → AiAssistButton kind="product_copy" :input="{ title, vendor, key_features, target_audience, tone }".
   - SEO Title/Description → AiAssistButton kind="seo_meta" :input="{ title, description, type:'product' }".

D. COLLECTIONS LIST + DETAIL:
   - Index page like Products.
   - Detail page: collection metadata form + product list with reorder via vuedraggable + add/remove products via CollectionPicker.
   - "Generate description with AI" button — kind=collection_copy.

E. MEDIA LIBRARY MODAL — components/forms/MediaLibrary.vue
   - Triggered by ImageUpload component when clicking "Browse library".
   - Grid view of existing media for the current store, search by filename, upload new.

F. VERIFY end-to-end:
   1. Log in as owner@acme.test.
   2. Create a new product called "Hand-woven cotton tote".
   3. Click "AI: write description". See the description stream token-by-token into the textarea.
   4. Click "AI: SEO" — see seo_title + seo_description fill in.
   5. Save the product.
   6. Refresh — values persisted.
   7. List page shows the new product.
   8. Switch to owner@demo.test — that product is NOT visible (multi-tenancy works).
```

**Verify:** This is the "wow moment" prompt — the AI inline streaming in the admin UI. If only one prompt works perfectly during the live demo, make it this one.

> **Webinar tip:** time the live AI generation. ~5 seconds of streaming text into a textarea is jaw-dropping for an audience that hasn't seen it before. Narrate what's happening: SSE stream from Anthropic, proxied through our Laravel SSE endpoint, parsed in the Vue composable, appended to a ref bound to v-model.

---

## PROMPT 9 — Drag-and-drop page builder UI (~30 min)

```
Reference: .claude/skills/page-builder/SKILL.md COMPLETELY. Re-read it now.

A. PAGES LIST — views/admin/Pages/Index.vue
   - Table of pages with: title, slug, is_home badge, status, last updated.
   - "New page" → modal with title + slug → POST /api/admin/pages → navigate to builder.

B. PAGE BUILDER VIEW — views/admin/PageBuilder.vue
   Three-column layout:
   - LEFT (260px):  BuilderSidebar — list of sections in this page, draggable to reorder, click to select, "+ Add section" opens SectionPicker.
   - CENTER:        BuilderCanvas — visual preview iframe (the actual storefront preview using temporary signed URL) OR scrollable list of SectionWrappers wrapping SectionRenderer when in "edit on canvas" mode. Default to iframe preview.
   - RIGHT (340px): BuilderInspector — when a section is selected, renders the matching inspector component from frontend/src/components/builder/inspectors/index.js.

C. BUILDER STORE — stores/builder.js per the page-builder skill §8 (load, selection, mutations, autosave debounced 800ms, persistReorder, undo/redo with 50-step history).

D. SECTION PICKER — components/builder/SectionPicker.vue
   - Modal that shows all 10 section types as cards (icon + label + 1-line description).
   - Grouped by category (header, content, commerce, social-proof, marketing, layout, advanced).
   - On click: addSection(type) → store optimistic insert → server persistence.

E. INSPECTORS — one Vue file per section type under components/builder/inspectors/:
   HeroInspector.vue:
     - Image picker (opens MediaLibrary)
     - Heading text input
     - Subheading textarea
     - CTA label + URL
     - Alignment radio (left/center/right)
     - Overlay opacity slider 0..80
     - Height radio (small/medium/large)
     - "Generate hero copy with AI" button (kind=page_hero, input={ store_name, vibe })
   RichTextInspector.vue, FeaturedCollectionInspector.vue (with CollectionPicker), ProductGridInspector.vue, ImageWithTextInspector.vue, TestimonialsInspector.vue (with block editor: add/remove/reorder testimonial blocks), NewsletterInspector.vue, FaqInspector.vue (with block editor for Q/A), SpacerInspector.vue, CustomHtmlInspector.vue (CodeMirror or simple textarea).

   All inspectors bind their fields to builder.selectedSection.settings (deep reactive) so the autosave + postMessage to preview iframe fire automatically.

F. PREVIEW IFRAME PROTOCOL — implement the postMessage protocol per the skill §6:
   - On builder mount: fetch /api/admin/pages/{id}/preview-url → set iframe src.
   - On settings change (watch deep): postMessage `{ type: 'section:upsert', section }` to iframe.
   - On reorder: postMessage `{ type: 'sections:reorder', ids }`.
   - Iframe-side listener lives in frontend/src/preview-runtime.js, loaded by the StorefrontLayout when ?preview=1 query param present.

G. THEME EDITOR — views/admin/Theme.vue
   - Form with color pickers for each color token, font family dropdowns (Inter, Roboto, Playfair, etc.), layout sliders (container_max_width, radius, section_padding_y).
   - On change: optimistic local state + postMessage `{ type: 'theme:update', tokens: { ... } }` to the same preview iframe (rendered side-by-side on the Theme page too).
   - Save button: PUT /api/admin/theme.

H. STOREFRONT-SIDE PREVIEW RUNTIME — frontend/src/preview-runtime.js
   - Listens for postMessage events
   - Mutates the preview Pinia store (usePagePreviewStore) which the StorefrontLayout reads
   - Calls applyTheme() when theme:update received

VERIFY: 
1. Open /admin/pages/<id> on a fresh page.
2. Add a Hero section. Type a heading. The preview on the right updates in ~50ms (no network call after the initial preview load).
3. Drag the Hero below a Rich Text section. Order persists after browser refresh.
4. Open /admin/theme in a new tab — but actually, put both in the same view side by side. Change primary color — Hero CTA button color changes live.
5. Undo (Cmd+Z) — section reverts.
6. Disable network — type 3 more changes — re-enable — autosave catches up.
```

**Verify:** The "premium SaaS feel" punchline. Live preview at <50ms latency, drag-drop reorder, undo. This is the second wow moment.

> **Webinar tip:** if Anthropic is up, demo the page_hero AI button — type a vibe ("modern bohemian"), watch a hero heading + subheading stream into the inspector fields. Mind-blown audience.

---

## PROMPT 10 — Storefront + theming + custom domain demo (~25 min)

```
Build the public storefront that customers actually see.

A. STOREFRONT LAYOUT — layouts/StorefrontLayout.vue
   - On mount: fetch GET /api/storefront/theme → applyTheme(tokens) (sets CSS custom properties on :root)
   - <header> with store name + Cart icon (badge with item count) + nav (auto-generated from "menu" pages later)
   - <main> with <router-view />
   - <footer> with simple links

B. ROUTES (storefront, no auth needed):
   - / → views/storefront/Home.vue (fetches /api/storefront/home, renders PageRenderer with hydrated data)
   - /pages/:slug → views/storefront/Page.vue (fetches /api/storefront/pages/:slug)
   - /products/:handle → views/storefront/ProductDetail.vue
   - /collections/:handle → views/storefront/CollectionDetail.vue
   - /cart → views/storefront/Cart.vue
   - /checkout → views/storefront/Checkout.vue (POSTs to /api/storefront/checkout/session, redirects to Stripe URL)
   - /order/success/:token → ThankYou.vue (polls /api/storefront/orders/{token} until status=paid)

C. PAGE RENDERER — components/storefront/PageRenderer.vue
   - Props: { page } (with sections + context hydration)
   - Loops sections by position, renders <SectionRenderer :section="s" :context="page.context" />

D. SECTION COMPONENTS — implement all 10 per the page-builder skill, using theme CSS variables.

E. PRODUCT DETAIL PAGE — Product images carousel, title, price, variant selector, quantity, "Add to cart" button. On add → POST /api/storefront/cart/items → updates cart store.

F. CART PAGE — line items with quantity steppers, totals, "Checkout" button.

G. CHECKOUT PAGE — single form: email, shipping address. On submit → POST /api/storefront/checkout/session → window.location = checkout_url.

H. STORE RESOLUTION FOR THE FRONTEND — when running at acme.shopwave.local, the frontend determines the store from the hostname. Add to useApi.js: every request to /api/storefront/* includes Host header (browsers do this automatically) — Laravel ResolveStore middleware picks it up.

I. CUSTOM DOMAIN DEMO:
   - In /admin/settings/domains: input for custom domain ("shop.acmeleather.com"), "Verify" button.
   - Backend: POST /api/admin/domains/verify — checks DNS TXT or CNAME record (use Symfony DNS resolver) → marks stores.custom_domain = the domain.
   - For the demo, fake it: just save the domain without DNS check, then add it to /etc/hosts manually for the demo (e.g. `127.0.0.1 shop.acmeleather.local`).

J. SMOKE TEST end-to-end:
   1. Host: acme.shopwave.local — visit / → Home page renders with seeded Hero + any products you added in Prompt 8.
   2. Click a product → product detail → Add to cart → cart shows 1 item.
   3. Checkout → fill form → redirect to Stripe checkout (test mode).
   4. Use Stripe test card 4242 4242 4242 4242 → succeed → redirect back to /order/success/{token}.
   5. Stripe CLI sees webhook fire → order moves to paid in DB → inventory decrements.
   6. Refresh /admin/orders — new order appears with status=paid.

K. THEMING DEMO:
   1. Go to /admin/theme.
   2. Change primary color from default purple to bright orange.
   3. Save.
   4. Go to acme.shopwave.local/ in another tab — refresh — primary color is orange everywhere (Hero CTA, buttons, links).
```

**Verify:** End-to-end commerce flow works in test mode. Theme changes propagate to the public store. Custom domain works (even if fudged with /etc/hosts).

---

## PROMPT 11 — Polish + minimum-viable deploy (~15 min)

```
Final polish for the live demo.

A. ADMIN POLISH:
   - Add empty states for Products/Collections/Pages/Orders pages using BaseEmptyState (illustration + heading + CTA).
   - Add loading skeletons in places where data fetches >300ms (use BaseSpinner where simpler).
   - Add toast notifications on create/update/delete success and on validation errors.
   - Wire up Cmd+S to trigger "Save" on the active form (use @vueuse/core useMagicKeys).
   - Add a global keyboard shortcut "?" to open a help modal with keyboard shortcuts.

B. PERFORMANCE:
   - Add an index on orders(store_id, placed_at desc), ai_generations(store_id, created_at desc), products(store_id, status, created_at desc) via a new migration 0021_add_perf_indexes.
   - Confirm Eloquent N+1 protection is firing: open /admin/products list — should be 1 query for products + 1 for images (because of with('images')) + minimal counts. Add `\DB::listen` temporarily to log.
   - Set OPCACHE_ENABLE=1 in php.ini for the demo.

C. SECURITY:
   - Rate-limit auth endpoints: ThrottleRequests:5,1 on /api/auth/login.
   - Rate-limit AI generate: ThrottleRequests:10,1.
   - Confirm CORS config allows admin.shopwave.local, acme.shopwave.local, demo.shopwave.local.
   - Confirm CSP header set on storefront routes (default-src 'self' + theme image hosts).

D. DEPLOY-READY (skip if time-constrained, narrate instead):
   - Add Dockerfile (multi-stage: php-fpm with composer install + nginx + frontend build copied to /public/build)
   - Add docker-compose.yml: app, db (mysql:8), redis, queue worker, scheduler.
   - Add .github/workflows/ci.yml: PHP tests + JS lint + build on push.

E. README — generate a top-level README.md with:
   - "What is ShopWave"
   - Quick start: `docker compose up`
   - Tech stack
   - License (MIT or proprietary, your call)

FINAL VERIFY:
- Run `php artisan test` — all green.
- Run `npm run build` in frontend — succeeds, dist/ generated.
- Smoke test the whole demo flow once more end-to-end.
- Note any rough edges in a TODO list visible during the webinar Q&A.
```

**Verify:** Tests green, build green, full demo flow rehearsed once. Take a deep breath.

---

## Emergency Prompts — use during live demo if things go wrong

### ⚠️ Anthropic API is down or rate-limited

```
Set AI_DRIVER=fake in backend/.env. Restart artisan serve. Confirm the FakeAiClient is bound by 
running php artisan tinker → app(\App\Domain\Ai\AiClient::class)::class — should print FakeAiClient. 
Now AI streaming demos run offline.
```

### ⚠️ CORS error in the browser console

```
Check backend/config/cors.php — paths must include 'api/*' and 'sanctum/csrf-cookie'. allowed_origins 
must list http://admin.shopwave.local:5173 and http://acme.shopwave.local:5173 (with the dev port). 
supports_credentials=true. Restart artisan serve, hard-refresh the browser (clear cache).
```

### ⚠️ Multi-tenancy: data leaks between stores OR a 404 on a real record

```
Open the failing request in DevTools, check the X-Store-Slug header — is it set? If yes, in tinker:
\App\Support\StoreContext::set(\App\Models\Store::where('slug','acme')->first());
\App\Models\Product::count();   // does it match what you expect?
\App\Models\Product::withoutGlobalScope(\App\Models\Scopes\BelongsToStoreScope::class)->count();  // total across all stores
If the second is bigger than expected and rows are missing store_id — that's the bug. Audit the 
controller's store() helper usage and the model's BelongsToStore trait registration.
```

### ⚠️ AI stream hangs / no chunks arrive

```
In another terminal: curl -N -H "Authorization: Bearer <token>" -H "X-Store-Slug: acme" 
http://localhost:8000/api/admin/ai/stream/<generation-id> 
Watch for "event: chunk" lines. 
If nothing: php artisan tinker → check the latest ai_generations row → status. If 'failed', look at the error column.
If chunks DO arrive in curl but not in browser: check the frontend useAiStream — it must use fetch() with credentials: 'include' + ReadableStream, NOT EventSource (which can't send custom auth headers).
```

### ⚠️ Blank Vue page / white screen

```
Open DevTools Console. Look for the first error. Common culprits:
- Pinia store accessed before pinia is installed → main.js order matters (createApp → use(pinia) → use(router) → mount)
- Composable accessed outside setup() → trace the stack
- Router-view in wrong layout — verify layout switching by route meta in App.vue.
Restart vite dev server.
```

### ⚠️ Context window getting too full / Claude Code is losing focus

```
Open a fresh Claude Code session. Re-run PROMPT 0. Don't re-paste the previous conversation — the 
SKILL.md files and PROJECT_CONTEXT.md are the persistent memory. Continue from the next prompt 
in this cheatsheet.
```

### ⚠️ Migrations fail / DB schema drifted

```
Drop and recreate: 
    php artisan migrate:fresh --seed
This will wipe local data but restore the demo seeds. Only use during dev.
```

### ⚠️ Vite is slow to recompile

```
Stop Vite. Add to vite.config.js: 
    server: { hmr: { overlay: false }, watch: { ignored: ['**/vendor/**', '**/storage/**'] } }
Restart.
```

---

## Final live-demo walkthrough — the 14-step end state

If the audience asks "what does the finished product do?", run these 14 steps in front of them:

1. Visit `acme.shopwave.local` — see the public storefront (Home with Hero).
2. Click a product — product detail page renders.
3. Open the admin: `admin.shopwave.local`, log in.
4. Create a new product. Click "AI: write description" — text streams in.
5. Click "AI: SEO" — title + description filled.
6. Upload 3 images, drag to reorder.
7. Save. Go to the storefront — new product is live.
8. Open Pages → edit Home page.
9. Drag the Featured Collection section above Rich Text. Click theme tab.
10. Change primary color to orange — see live update.
11. Save theme. Refresh storefront — orange everywhere.
12. Add product to cart on storefront → Checkout → use test card 4242 → success.
13. Stripe CLI shows webhook → admin Orders shows the new paid order.
14. Switch store dropdown to `demo` — admin is empty (multi-tenancy works).

That is **the world-class multi-tenant CMS** — built live, in under 4 hours, with Claude Code.

Done. 🟢
