# ShopWave

A multi-tenant e-commerce CMS — one codebase, many storefronts.

## Stack

- **Backend**: Laravel 11, PHP 8.2, SQLite (swap to MySQL for prod), Sanctum, Cashier
- **Frontend**: Vue 3 (Composition API + `<script setup>`), Vite 5, Pinia, Vue Router 4, Tailwind 3
- **AI**: Anthropic Claude (`claude-sonnet-4-20250514`) with SSE streaming
- **Payments**: Stripe Checkout

## Quick start

Prereqs: PHP 8.2+, Composer, Node 20+, npm 10+.

```bash
# Backend
cd backend
composer install
cp .env.example .env
# edit .env: ANTHROPIC_API_KEY, STRIPE_* if you want real services
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed

# Frontend
cd ../frontend
npm install

# Run both in dev (from repo root)
cd ..
npm install
npm run dev
```

Then visit:

- `http://localhost:5173` — admin SPA (login `owner@acme.test` / `password`)
- `http://localhost:8000/api/storefront/home` with header `X-Store-Slug: acme` — public storefront API

## Demo flow

1. Log in as the seeded owner
2. Create a product → click the ✨ AI button on the description — text streams in
3. Open Pages → click Home → use the drag-drop builder to add sections
4. View storefront at `/store/acme/`
5. Add to cart → checkout (mock-pay flow when no Stripe key)
6. See the order appear in the admin Orders list

## Multi-tenancy

Every tenant-scoped model uses the `BelongsToStore` trait + a global `BelongsToStoreScope`. `ResolveStore` middleware resolves the current store by (1) custom domain, (2) subdomain, (3) `X-Store-Slug` header, (4) user's first store. The middleware is hoisted above `SubstituteBindings` so route model binding respects tenant scoping.

## AI streaming

POST `/api/admin/ai/generate { kind, input }` → returns `generation_id`. GET `/api/admin/ai/stream/{id}` opens an SSE stream. `AI_DRIVER=fake` in `.env` provides an offline fallback that streams pre-canned text word-by-word.

## Caveats

- Built live during a 4-hour webinar — some prompts (PROMPT 7+) trade exhaustive scope for a coherent shippable surface area.
- SQLite is used for dev; switch `DB_CONNECTION` to `mysql` and update DB_* env for prod.
- The page builder's iframe + postMessage live-preview is replaced with an in-canvas live render (autosave on the same payload).

## License

MIT.
