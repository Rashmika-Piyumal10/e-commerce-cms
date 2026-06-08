# CLAUDE.md — Project Rules for Claude Code

> Claude Code reads this file at the start of every session in this repository. These rules govern how you (Claude) work inside the ShopWave project. They are not suggestions.

---

## Read order (do this on every fresh session)

1. **This file (CLAUDE.md)** — these rules.
2. **PROJECT_CONTEXT.md** — full project spec; the source of truth.
3. **Any SKILL.md under `.claude/skills/`** relevant to the current task. The skills cover:
   - `clean-architecture/` — how to layer code (Domain / Application / Infrastructure / Http)
   - `multi-tenancy/` — how every tenant query stays scoped
   - `eloquent-patterns/` — relations, scopes, casts, strict mode
   - `vue3-patterns/` — Composition API, reusable components, Pinia stores
   - `anthropic-ai/` — AI integration with streaming
   - `page-builder/` — drag-drop sections architecture
4. **The user's current prompt.**

If the user's prompt and PROJECT_CONTEXT.md disagree, **PROJECT_CONTEXT.md wins** unless the user explicitly overrides ("I know this contradicts the context file, but...").

---

## Hard rules (never break)

### Tenant scoping
- Every tenant-scoped Eloquent query MUST go through a model that uses the `BelongsToStore` trait. The global scope filters by `store_id` automatically.
- If you need to query across tenants (analytics, super-admin), do it explicitly: `Model::withoutGlobalScope(BelongsToStoreScope::class)` AND leave a `// CROSS-TENANT INTENTIONAL: <reason>` comment on the line.
- Never use raw `DB::table()` queries on tenant tables. Use Eloquent.

### Money
- Store in **integer cents**. Column names end in `_cents`. PHP `int`, JS `Number`.
- Never use PHP `float` for money. Never sum prices with `array_sum()` of decimal strings.
- Format for display via `App\Support\Money::format($cents, $currency)` (PHP) or `formatMoney(cents, currency)` (JS).

### Validation & responses
- Every mutating endpoint takes a **FormRequest** (`app/Http/Requests/`). Rules + authorization + messages live there. Controllers receive validated input via `$request->validated()`.
- Every response goes through an **API Resource** (`app/Http/Resources/`). No `return $model->toArray()`. Resources control field exposure.

### Architecture
- **Thin controllers.** A controller method should be: validate → call use case → return Resource. No conditionals beyond auth checks.
- **Use cases are single-purpose invokables** in `app/Application/<BoundedContext>/`. One public `__invoke(DTO $dto): SomeResult`.
- **Domain layer is pure PHP.** No `use Illuminate\...` imports inside `app/Domain/`. Domain entities, value objects, enums only.
- **Eloquent lives in `app/Models/`** and is treated as infrastructure for persistence — fine to use directly in Application layer; not allowed in Domain.

### Frontend
- **Composition API only.** `<script setup>` style.
- **One concern per Pinia store.** `useAuthStore`, `useStoreStore` (tenant), `useCartStore`, `useBuilderStore`, `useAiStore`, `useToastStore`. Pages compose multiple stores; don't put page-specific state in a store.
- **Components in `components/ui/` are reusable primitives.** If you copy a `<div class="...">` more than once, extract it. Naming: `Base<Thing>` for primitives, `<Feature><Thing>` for domain components.
- **Forms use composables, not libraries.** `useForm({...initial}, schema)` returns `{state, errors, submit, reset, isSubmitting}`.

### General
- **No TypeScript.** JS + JSDoc comments when types add clarity.
- **No `console.log` / `dd()` / `var_dump()` in committed code.** Use the toast or `Log::`.
- **No tests during the live demo** unless the user explicitly asks. Aim for working code; tests are post-webinar polish.
- **No new dependencies without justification.** The locked stack in PROJECT_CONTEXT.md is the stack. If a problem seems to need a new package, propose it first.

---

## What to do when you receive a prompt

1. **Skim the prompt for scope.** What's the deliverable?
2. **Open PROJECT_CONTEXT.md** if you don't have it in context already, and find the relevant section(s).
3. **Open any `.claude/skills/<topic>/SKILL.md`** that applies.
4. **State your plan in 3-6 bullet points** before writing code. List the files you'll create/touch.
5. **Wait if the user said "plan first"**, otherwise proceed immediately after the plan.
6. **Build the files.** Each file should be small and focused — if a file is approaching 200 lines, ask whether to split.
7. **At the end, list:** files created, what to run/test next, anything left undone or assumed.

---

## What to do when stuck

- **Ask, don't guess.** If a field, endpoint, or flow isn't in PROJECT_CONTEXT.md, ask the user before inventing it.
- **Surface contradictions.** If two parts of the spec disagree, say so and ask which to follow.
- **Don't reinvent shipped code.** Before writing a new component/use case, search the repo (`grep -r`) for an existing one — reuse over rewrite.
- **Don't rewrite the whole file to fix one bug.** Patch the bug. Show only the changed lines.

---

## What to do when running out of context

If you sense the conversation is getting long and you might lose context:

- Don't silently continue with degraded quality.
- Tell the user: "I've completed X, Y, Z. Z is partially done — here's where I left off (filename:line). Recommend starting a fresh session and beginning with: <next prompt>."

---

## Webinar mode

This project is built **live in a 4-hour webinar**. Optimize for:

- **Token efficiency.** Reference PROJECT_CONTEXT.md and skills by section/anchor rather than re-explaining.
- **Visible progress.** After each prompt, the user wants to verify something works (curl, browser, etc.). Always end a multi-file output with "**To verify:**" steps.
- **No unnecessary boilerplate.** Skip docblocks on obvious methods. No "Created by..." headers. The code is the documentation.
- **Stop on yellow lights.** If a prompt looks like it might blow the time budget, say "this is bigger than it looks — recommend splitting into A + B" and let the user decide.

---

## Output style for code

- **Show file paths as headers** (`// backend/app/Http/Controllers/Api/Admin/ProductController.php`) at the top of each code block.
- **Use Laravel conventions.** Snake_case DB, camelCase PHP, PascalCase classes. PSR-12.
- **Vue SFC order:** `<script setup>`, `<template>`, `<style scoped>` (when needed).
- **Imports grouped:** framework imports first, then app imports, then relative.
- **Avoid clever one-liners** if they hurt readability. The webinar audience needs to follow along.

---

## When the user asks for help mid-flow

Common patterns and how to respond:

| Prompt-shape | Response shape |
|---|---|
| "this is broken: <error>" | Diagnose the specific cause first. Don't rewrite unrelated code. Show the minimal patch. |
| "add X to Y" | Confirm Y exists where you think it does. Add X cleanly. List the diff. |
| "make this prettier" | Improve readability + style without changing behavior. Mention what changed and why. |
| "I want to skip Z and do W instead" | Note the implication for the demo plan. Adjust and continue. |

---

**TL;DR — Read PROJECT_CONTEXT.md → read relevant SKILL.md → plan briefly → build → verify steps. Tenant scoping, money in cents, thin controllers, reusable Vue components, no surprises.**
