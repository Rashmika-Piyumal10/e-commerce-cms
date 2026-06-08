# ShopWave Webinar — Presenter Runbook

> Minute-by-minute notes for the live 4-hour build. Read this in full **the day before** the webinar. Then keep it open on your secondary screen during the session.

---

## Big picture

| What | Detail |
|---|---|
| **Event** | AcademyDSJ Webinar Series #3 — "Build a Shopify-class CMS with Claude Code in 4 hours" |
| **Length** | 4 hours net build + 30 min Q&A + 15 min intro/outro = ~4h 45m total session |
| **Audience** | Beginner-to-advanced devs who want to ship real products, not toys |
| **Promise to the audience** | By the end, they'll have seen a production-grade multi-tenant SaaS built in front of them — and they'll understand the methodology to do it themselves |
| **Outcome they take home** | Full source repo + this `PROMPTS_CHEATSHEET.md` + the skills folder, so they can rebuild or extend at home |

---

## The teaching arc

This is not just a code-along. The webinar teaches **three things stacked**:

1. **A product architecture** — Clean Architecture + multi-tenant SaaS + AI-first features. The audience walks away knowing what "production" actually looks like.
2. **A methodology** — Context engineering. How you write a `PROJECT_CONTEXT.md`, a `CLAUDE.md`, and modular `SKILL.md` files so Claude Code can build a 30-table app in 4 hours without losing the plot.
3. **A tooling skill** — Effective use of Claude Code. When to give a long prompt vs many short ones. How to recover from context overflow. How to verify the model's output.

Every prompt narration should hit one or more of these three.

---

## Pre-webinar checklist (T-24 hours)

- [ ] Anthropic API key tested with `curl https://api.anthropic.com/v1/messages -H 'x-api-key: $ANTHROPIC_API_KEY' ...` — got a 200 with claude-sonnet-4-20250514.
- [ ] Stripe test mode account ready. Test card 4242 4242 4242 4242 works on a test checkout session you made manually.
- [ ] MySQL 8 and Redis 7 running locally — `mysql.server status`, `redis-cli ping` → PONG.
- [ ] `/etc/hosts` entries present: `127.0.0.1  api.shopwave.local admin.shopwave.local acme.shopwave.local demo.shopwave.local shop.acmeleather.local`
- [ ] PHP 8.3, Composer 2.7+, Node 20, npm 10, `claude` (Claude Code CLI) all on `$PATH`.
- [ ] Empty `shopwave/` folder created. Drop in:
  - `PROJECT_CONTEXT.md`
  - `CLAUDE.md`
  - `.claude/skills/` (all 6 SKILL.md files)
  - Do **NOT** drop `PROMPTS_CHEATSHEET.md` into the folder — keep that on the second monitor, NOT visible to Claude Code (otherwise it might read ahead).
- [ ] Stripe CLI installed and logged in: `stripe login`.
- [ ] OBS or your streaming tool set up:
  - Main scene: VS Code + terminal split
  - Secondary scene: browser (for storefront + admin demo)
  - PIP webcam top-right
- [ ] Disable Do Not Disturb on macOS. Mute Slack. Close email.
- [ ] Recorded a 2-min "if everything fails" backup video showing the finished demo working — keep ready as a fallback.

## Pre-webinar checklist (T-1 hour)

- [ ] Restart laptop. Plug in charger.
- [ ] Open VS Code in `shopwave/`. Have one terminal split open with `claude` ready.
- [ ] Open all reference docs on the secondary monitor: `PROMPTS_CHEATSHEET.md`, `PROJECT_CONTEXT.md`, this runbook.
- [ ] Browser tabs open: `acme.shopwave.local`, `admin.shopwave.local`, `stripe.com/test/dashboard`.
- [ ] Test mic + camera on the streaming platform.
- [ ] Drink water. Bathroom break.

---

## Session timeline

| Time | What | Anchor prompt |
|---|---|---|
| 0:00 – 0:15 | Welcome + intro + what we're building (storefront demo first) | — |
| 0:15 – 0:25 | Walk through `PROJECT_CONTEXT.md`, `CLAUDE.md`, skill files | PROMPT 0 |
| 0:25 – 0:40 | Bootstrap the monorepo | PROMPT 1 |
| 0:40 – 1:15 | Domain + DB + Multi-tenancy + Auth | PROMPT 2 |
| 1:15 – 1:40 | Products + Collections + Media | PROMPT 3 |
| 1:40 – 2:05 | Page Builder backend + Themes | PROMPT 4 |
| 2:05 – 2:10 | ⏱ **Quick break** (5 min, mic muted) | — |
| 2:10 – 2:30 | Anthropic streaming integration | PROMPT 5 |
| 2:30 – 2:50 | Stripe + Orders + Webhooks | PROMPT 6 |
| 2:50 – 3:15 | Vue admin shell + Pinia + Layout | PROMPT 7 |
| 3:15 – 3:40 | Product/Collection UI + AI inline (the first WOW moment) | PROMPT 8 |
| 3:40 – 4:10 | Drag-and-drop page builder UI (the second WOW moment) | PROMPT 9 |
| 4:10 – 4:35 | Storefront + theming + custom domain + checkout E2E | PROMPT 10 |
| 4:35 – 4:50 | Polish + minimum deploy + final E2E walkthrough | PROMPT 11 |
| 4:50 – 5:20 | Q&A + how the audience can extend this | — |

Total: ~5h 20m calendar time, **4 hours of pure build**, 30 min Q&A, 50 min intro+outro+break+slack. **If you're behind by 30 minutes at the 3:00 mark, skip PROMPT 11 entirely — finish strong with the E2E demo from PROMPT 10.**

---

## Narration prompts — what to say at each step

### Intro (0:00 – 0:15)

> "Today we're not building a toy. We're building a multi-tenant e-commerce CMS — the kind of thing Shopify is. And we're doing it in 4 hours, with Claude Code, using a methodology I'll teach you as we go.
> Let me show you the finished product first, then we'll build it from a literal empty folder."

Run the **14-step demo from the bottom of `PROMPTS_CHEATSHEET.md`** in front of them. Live. From your rehearsal copy of the codebase, not the empty one. Then close that copy and switch to the empty `shopwave/` folder.

> "Now — let me show you what's already in this folder. Three documents. That's it. No code. That's where we start."

Open `PROJECT_CONTEXT.md`, scroll through, narrate the structure. Then `CLAUDE.md`, then `.claude/skills/`. **This is the methodology lesson** — the rest is execution.

### PROMPT 0 (0:25 onwards)

> "Every fresh Claude Code session starts with this. I tell Claude 'read everything, then give me a 6-bullet summary'. If those 6 bullets are wrong, I correct them now — because corrections at the start are free, corrections at hour 3 are catastrophic."

Run the prompt. Read out Claude's reply. **Visibly verify** the 6 bullets. If anything is off, correct it before moving on.

### PROMPT 1 — Bootstrap

> "This prompt is long. It does exactly one job: create folders, install packages, write zero application code. We're paying for structure now, so the next prompts can move fast."

While composer + npm install run (~2-3 min), narrate:

- The clean architecture folders (`Domain/`, `Application/`, `Infrastructure/`, `Http/`) and why we separate them
- Why `frontend/` is a peer to `backend/`, not a Laravel sub-resource (we want a real SPA, not Blade-mixed)
- Why we picked Vue 3 Composition API (consistency with skill files, modern reactivity, audience familiarity in Sri Lanka)
- Why **no TypeScript** — the audience needs to read the code on stream; TS slows down typing and adds noise. Refer them to the README for the rationale.

### PROMPT 2 — Foundation

This is the architectural heart of the webinar. **Slow down here.** While Claude generates migrations and models, narrate:

- "Notice how every model gets a `BelongsToStore` trait. Why? Because in 6 months when someone adds a new feature, they cannot forget tenant scoping — the framework enforces it."
- "We're using UUIDs for primary keys. Three reasons: client-generated IDs for offline sync (we'll see why in a real product), no enumeration attacks, easy data migration between environments."
- "Why MySQL not Postgres? Either works. We pick MySQL because it's what 90% of Sri Lankan hosting provides cheaply."
- When the prompt finishes, run `php artisan tinker` live. Show that `Product::count()` returns 0 (no products). Set the store context manually. Show that you can't see another store's product even if you query by its UUID directly. **Audience gasp moment.**

### PROMPT 3 — Catalog

Faster pace. Most of this is CRUD; the architectural lesson is **thin controllers, fat use-case handlers**.

> "The controller is 4 lines. The handler is 40 lines. Why? Because the controller is HTTP — easy to test, easy to swap. The handler is business logic — easy to call from a CLI command, from a queue job, from another use case."

Show one handler file on screen. Run the test. **Highlight `test_user_cannot_see_other_store_products` passing** — that one test is the multi-tenancy guarantee.

### PROMPT 4 — Page builder backend

> "This is where we earn the 'Shopify-class' claim. We're not storing rendered HTML — we're storing structured JSON. That makes the builder fast, themeable, AI-editable, version-controllable, and future-proof."

Show the section type registry. Show that adding a new section type means touching three files — not 30. Run the bulk reorder endpoint with curl.

### PROMPT 5 — AI streaming (the lead-up to the first wow)

> "Now the part that makes ShopWave different from a 2018 CMS. AI."

Walk through the architecture diagram before running the prompt:

> "Two endpoints, not one. POST creates a row that tracks tokens and credits. GET streams the actual content from Anthropic, proxied through us. Why? Because the SPA needs to track the generation independent of the HTTP connection — if the user closes the tab and reopens it, we still know what was generated. EventSource can't authenticate, so the frontend uses fetch with ReadableStream."

Run the prompt. **When it finishes, demo the stream via curl -N first** before the UI exists. The audience seeing raw SSE chunks scrolling in the terminal is more educational than seeing them stream into a textarea — they understand what's happening.

> "Save your API key in your hosting env, not in your code. Add a fake driver. Always have a fallback for live demos. This is the AI driver pattern."

### PROMPT 6 — Stripe + Orders

> "We're not pretending. Real Stripe. Real webhooks. Real inventory decrement. Real refund. Real subscription billing for the platform plan."

Run `stripe trigger checkout.session.completed` live. Show the order moving from pending → paid in tinker. Show inventory going down. **Show the same trigger event running twice — and the second one being ignored** because of the idempotency table. That detail is the difference between a hobby project and production.

### PROMPT 7 — Vue admin shell

Quick pace. The architectural lessons:

- One Pinia store per concern, not one giant store
- Composables for cross-cutting reactive logic
- Base primitives that you own (no UI library)
- `<script setup>` everywhere
- Composition API over Options API — show one composable side-by-side with the equivalent Options API and let the audience see the win

### PROMPT 8 — Catalog UI + AI inline (FIRST WOW)

This is the moment you've been building toward. After the prompt finishes:

1. Log in to acme admin
2. Create a new product called "Hand-loomed cotton tote"
3. Click "AI: write description"
4. **Pause for 2 seconds before clicking, look at the camera, say:** "Watch the textarea."
5. Click. The text streams in over ~5 seconds.

Audience reaction will be loud. Lean into it.

> "What you just saw is Anthropic's Claude Sonnet 4, called from a Laravel SSE endpoint, parsed by a Vue composable, appended to a ref bound to v-model. End to end, 400 lines of code we wrote together in the last 20 minutes."

### PROMPT 9 — Drag-drop builder (SECOND WOW)

Equivalent moment to PROMPT 8 but visual instead of AI. After the prompt finishes:

1. Open Home page in the builder
2. Drag a Hero section up
3. Tweak the heading — preview updates in 50ms
4. Switch to Theme tab side-by-side
5. Change primary color from purple to bright orange
6. **Watch the entire storefront re-skin in the preview iframe in <100ms**

> "No recompile. No round-trip. CSS custom properties + postMessage. This is what 2026 SaaS feels like."

### PROMPT 10 — Storefront E2E

Run the full purchase flow on camera. Stripe test card 4242. **Have a second browser tab open on `stripe.com/test/dashboard`** so the audience sees the charge appearing in Stripe's UI in real time.

> "We just took a real payment. Test mode, but real Stripe. The webhook fired, our handler decremented inventory, the order is in the admin. That's a full commerce loop in 3 minutes."

### PROMPT 11 — Polish

Time-permitting. If running behind, **skip this entirely** and use the time for Q&A.

### Q&A (4:50 – 5:20)

Have these answers ready:

**Q: How much would Anthropic API cost for a real store?**
A: With Claude Sonnet 4 at ~$3/MTok input + $15/MTok output, a 200-token product description costs ~$0.003. A merchant generating 1,000 product descriptions = $3. SEO meta is similar. Plans should bundle 5,000 generations into the $50/mo Pro tier.

**Q: Can I deploy this to a VPS?**
A: Yes. Dockerfile + docker-compose are in the repo. Hetzner or DigitalOcean $20/mo VPS handles 5-10 stores easily.

**Q: What about SEO / SSR? Vue 3 SPA loses search engine indexing.**
A: True for v1. For production, you'd add either Nuxt SSR on the storefront only (admin can stay SPA), or implement server-side rendering of the storefront via a small Node renderer service. Out of scope today.

**Q: What if I want a different LLM provider?**
A: That's exactly why we have the `AiClient` interface in the Domain layer. Bind an OpenAiClient implementation in the service provider and you've swapped LLMs without touching any business logic.

**Q: How do I add a new section type?**
A: 7-step checklist in `.claude/skills/page-builder/SKILL.md` §10. Takes ~20 minutes including tests.

**Q: Can multiple merchants share a product database (for marketplaces)?**
A: That's a different architecture — what you have here is multi-tenant *isolated*. For marketplace mode (shared catalog, multiple sellers), you'd flip the relationship: products belong to sellers, not stores. Different webinar 😄.

**Q: Why not Inertia.js?**
A: Inertia is great if your team is full-stack Laravel-first. Our audience is split — many want to deploy the Vue frontend separately, even on a CDN. SPA mode + Sanctum is the more flexible choice. Inertia would be an equally valid path.

**Q: Why no TypeScript?**
A: For this 4-hour live build, TS adds typing time without adding teaching value. In a real production fork, I'd absolutely add it — start with `lang="ts"` on Pinia stores and composables first, then expand.

---

## Fallbacks — when things go wrong on stage

### If Anthropic returns 429 / 500 / rate limit

```bash
# In a free terminal
echo "AI_DRIVER=fake" >> backend/.env
# Restart artisan serve
```

Then announce calmly: "We're hitting rate limits — let me switch to the local fake driver, same code path, same UX. In production you'd have retry-with-backoff and a fallback queue."

### If MySQL connection breaks

```bash
mysql.server restart
# Or: brew services restart mysql
```

### If Claude Code loses context / starts hallucinating

```bash
# In the Claude Code session
/clear
```

Then re-paste PROMPT 0. Continue from the next intended prompt. **Do not** re-paste the previous conversation — that's what wastes context. The SKILL.md files are the persistent memory.

### If you run into a 500 error in the UI

Open DevTools Network → click failing request → look at the response. 99% of live-demo errors are:
- Forgot `X-Store-Slug` header
- CORS misconfig (see emergency prompt in `PROMPTS_CHEATSHEET.md`)
- Migration didn't run / column missing

### If the audience asks something you don't know

> "Honestly, I haven't run into that. Let me put it in the post-webinar follow-up post on AcademyDSJ and answer it there with a proper test."

Better than guessing. Audiences respect "I don't know, let me find out."

### If you're running behind schedule

Skip in this order:
1. PROMPT 11 (polish)
2. PROMPT 10's custom domain demo (just leave it at subdomains)
3. PROMPT 6's subscription billing (Cashier) — keep just the checkout webhook
4. PROMPT 9's full theme tab — keep just the builder
5. **NEVER skip PROMPT 5 (AI) or PROMPT 8 (AI in UI) — those are the WOW moments that justify the webinar**

---

## After the webinar

- [ ] Stop recording. Save raw recording.
- [ ] Push the finished repo to GitHub (private + invite all attendees).
- [ ] Generate the trimmed YouTube cut: 4h → 3h with intros and dead air removed.
- [ ] Write a follow-up Medium / LinkedIn post with screenshots and the timestamps.
- [ ] DM each attendee a "thank you + how was it?" message — gather feedback for webinar #4.
- [ ] Open the AcademyDSJ student forum thread for ShopWave Q&A.
- [ ] Update PROJECT_CONTEXT.md with anything we changed live (e.g. tweaks to API shape).
- [ ] Schedule webinar #4 announcement for ~2 weeks out.

---

## A note on tone and pacing

- **Speak slower than you think you need to.** Sri Lankan audiences accustomed to English-as-second-language presenters appreciate clear, paced delivery.
- **Code-switch into Sinhala** for the asides and reactions, but keep the technical narration in English so the international audience can follow.
- **Pause 3 seconds after each "wow" moment** to let it land. Don't immediately move on.
- **Read your own code out loud.** It's a teaching device — the audience hears what's happening AND sees it.
- **Don't apologize for slow tools.** When composer install takes 2 minutes, fill that with architecture narration. Dead air is the enemy.
- **Drink water between prompts.** Stay hydrated. 4 hours of talking is a lot.
