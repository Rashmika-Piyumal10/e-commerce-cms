# Context Engineering for Claude Code

> The methodology behind building a 30-table multi-tenant SaaS in 4 hours without losing the plot.
> **Read this if you want to do the same on your own projects.**

---

## The core insight

Most developers using Claude Code lose their flow in the second hour. The model starts forgetting decisions, contradicting earlier code, regenerating the same files with different names. Context window fills up. Quality drops.

The reason isn't the model. It's **the absence of a persistent, structured context** for the project.

Context engineering is the discipline of writing documents that compress your project's truth into a form Claude Code can read at every session start — so that no matter how much new conversation accumulates, the foundation is stable.

ShopWave's 4-hour live build works because of three documents that exist before any code:

1. `PROJECT_CONTEXT.md` — **what** we're building
2. `CLAUDE.md` — **how** Claude should behave
3. `.claude/skills/*/SKILL.md` — **deep dives** loaded on demand

This document explains the design of each.

---

## 1. `PROJECT_CONTEXT.md` — the single source of truth

A great `PROJECT_CONTEXT.md` is **half spec, half map**. It must answer, in order:

1. **What is this product?** One paragraph. If you can't compress your idea to one paragraph, you can't ship it.
2. **What is the tech stack?** A table. Version-pinned where it matters. With *why* columns.
3. **What is the project structure?** A folder tree. Where every kind of file lives.
4. **What is the architecture?** Diagrams (mermaid is excellent). Layers. Boundaries.
5. **What is the data model?** Every table, every column, every relation. Type-precise.
6. **What are the API endpoints?** A catalog with verb + path + purpose. Not full request/response bodies — those go in the route file. Just the surface.
7. **What are the cross-cutting concerns?** Auth. Multi-tenancy. Internationalization. Each gets a section.
8. **What are the conventions you must NEVER violate?** A numbered list of 10-15 rules. These are your tripwires.
9. **What is the build plan?** Webinar mode: an ordered list of milestones with estimated time per milestone.

What it should **NOT** contain:
- Implementation details that change as you discover constraints
- Long code listings (those belong in `SKILL.md` files)
- Speculative features ("we might add X later") — if it's not in v1, it's not in the doc yet
- Mood/marketing copy — keep it tight, technical, and decisive

**Length target:** 700-1200 lines for a project of this complexity. ShopWave's is ~800 lines.

### The "decisive voice" rule

The doc speaks in declarative present tense:

> ✅ "Every tenant-scoped model uses the `BelongsToStore` trait."
> ❌ "We should probably use a trait for tenant scoping where possible."

Hedging language ("probably", "where possible", "ideally") gives Claude permission to invent exceptions. Eliminate it.

---

## 2. `CLAUDE.md` — the working rules

`CLAUDE.md` is the project-level instruction file that Claude Code reads on every turn. It is **short** (200-400 lines), **opinionated**, and focused on *behavior*, not knowledge.

What goes in `CLAUDE.md`:

- **Read order.** "First read PROJECT_CONTEXT.md, then any relevant SKILL.md, then the user prompt."
- **Hard rules.** "Tenant scoping is sacred. Never query without a store context."
- **Workflow per prompt.** A consistent 5-step pattern Claude follows: skim → identify context → plan in 3-6 bullets → build → verify.
- **When stuck, what to do.** "If a test fails three times, stop. Summarize what you tried. Wait for human input."
- **Output style.** "Every code block starts with a file-path comment. Group imports. No `console.log` in committed code."
- **The "never violate" list.** Cross-referenced from `PROJECT_CONTEXT.md` so it can't drift.

What does **NOT** go in `CLAUDE.md`:
- Project content (that's in PROJECT_CONTEXT.md)
- Implementation tutorials (that's in SKILL.md files)
- Pep talks or vague injunctions like "write clean code"

---

## 3. `.claude/skills/<topic>/SKILL.md` — modular deep dives

Skills are **opt-in chapters** Claude loads when the current task touches that topic. ShopWave has six:

| Skill | When Claude reads it |
|---|---|
| `clean-architecture` | Adding a new use case, refactoring a controller, deciding where a class lives |
| `multi-tenancy` | Any DB query, migration, or queue job; adding a new tenant-scoped table |
| `eloquent-patterns` | Writing a model, a relation, a query; debugging an N+1 |
| `vue3-patterns` | Building a component, a composable, a store; UI work |
| `anthropic-ai` | Adding an AI feature; streaming, prompts, token accounting |
| `page-builder` | Anything touching pages, sections, themes, the live preview |

### Why one giant doc doesn't work

A single 6,000-line context doc consumes the context window for every turn — and most of it is irrelevant to the current prompt. You pay for tokens you don't use.

A skill is loaded **only when its frontmatter `description` matches the task at hand**. The result: Claude's working context is always tight and topically focused. You can afford deeper detail per topic because each topic only appears when needed.

### Skill anatomy

```markdown
---
name: clean-architecture
description: Use when the task involves [exact triggers]. Read BEFORE [specific files/folders]. Skip only for [specific exceptions].
---

# Skill title — opinionated framing

The 2-sentence promise of the skill.

## 1. Mental model
## 2. The rules (numbered)
## 3. Code examples (file-path-headed)
## 4. Anti-patterns (with red ❌ markers)
## 5. Checklist before declaring done
```

**Length target:** 300-600 lines per skill. ShopWave's longest is the page-builder skill at ~530 lines — and earns it.

---

## How the three documents collaborate

```
   ┌────────────────────────────────────────┐
   │       Every Claude Code session        │
   └────────────────────────────────────────┘
                       │
              read in this order
                       │
                       ▼
   ┌────────────────────────────────────────┐
   │   CLAUDE.md                            │   ← How to behave
   │   (200-400 lines, working rules)       │
   └────────────────────────────────────────┘
                       │
                       ▼
   ┌────────────────────────────────────────┐
   │   PROJECT_CONTEXT.md                   │   ← What we're building
   │   (700-1200 lines, the spec)           │
   └────────────────────────────────────────┘
                       │
                       ▼
   ┌────────────────────────────────────────┐
   │   Relevant .claude/skills/*/SKILL.md   │   ← Deep dive on the task
   │   (300-600 lines each, on-demand)      │
   └────────────────────────────────────────┘
                       │
                       ▼
   ┌────────────────────────────────────────┐
   │             User prompt                │   ← The actual ask
   └────────────────────────────────────────┘
```

**Total context budget on the first prompt:** ~3,000-4,000 lines = ~15,000-20,000 tokens. Plenty of headroom for a 200K context window.

---

## Writing the docs — practical workflow

You don't write 800 lines of `PROJECT_CONTEXT.md` from a blank page. You build it iteratively:

### Day 1 — Skeleton (1 hour)

1. Write the one-paragraph product summary.
2. Pick the tech stack. List versions.
3. Sketch the data model on paper. Names of tables only.
4. List the cross-cutting concerns (auth, multi-tenancy, real-time, etc.).
5. Write **decisive** prose for each. **Past-tense or present-tense — never future.**

### Day 2 — Detail (2-3 hours)

1. Expand the data model: columns, types, indexes, constraints.
2. Sketch the API endpoint catalog.
3. Add 1-2 mermaid diagrams.
4. Write the "never violate" list — this comes from real opinions, not generic rules.

### Day 3 — Skills (2-4 hours)

1. Identify the 4-8 topics that are dense enough to warrant their own skill.
2. For each: write 2-5 code examples, anti-patterns, and a checklist.
3. **Test by feeding the SKILL.md into a fresh Claude Code session and asking it to summarize back.** If the summary is wrong, the skill is unclear.

### Day 4 — Rehearse

1. Open a fresh Claude Code session with the docs.
2. Run a small prompt ("scaffold the auth module") and see what comes out.
3. Note where the model invented things — those gaps are missing context. Add them.
4. Iterate until two consecutive trial prompts produce clean, on-spec output.

You're now ready to build.

---

## The 5 rules of effective context

1. **Decisive over speculative.** "We use X" beats "consider X or Y".
2. **Specific over general.** "Use UUIDs" + a reason beats "use modern ID strategies".
3. **Tabular over prose.** Tables and bullet lists scan faster than paragraphs. Claude parses them more reliably.
4. **Cross-reference, don't repeat.** If a rule lives in `PROJECT_CONTEXT.md`, the skill file says "per PROJECT_CONTEXT.md §X, this implementation..." rather than restating it.
5. **Earn the words.** Every sentence either answers a question Claude would otherwise ask, or specifies a decision Claude would otherwise invent. Cut everything else.

---

## Anti-patterns to avoid

- ❌ **The 50-page PRD.** Marketing-style docs with personas, journeys, and "vision statements" are useless to Claude. Pick the technical decisions out and discard the rest.
- ❌ **The 30-line `CLAUDE.md` with vague injunctions.** "Write clean, maintainable code" tells the model nothing. Be specific: "Controllers are ≤30 lines. Use cases live in `Application/`."
- ❌ **One mega-skill called `everything.md`.** Skills must be topical. If a skill covers more than one domain, split it.
- ❌ **Code in the wrong place.** Long code listings in `PROJECT_CONTEXT.md` waste tokens on every read. Move them to the appropriate skill.
- ❌ **Stale docs.** When you change a convention mid-build, update the doc before continuing. A wrong doc is worse than no doc — it confidently misleads.

---

## How to know your context is good

You'll know your context engineering is working when:

- A fresh Claude Code session — given only your docs — can correctly answer "what is this project doing about [cross-cutting concern]?"
- Two days into building, you can paste an entire new prompt without re-explaining the architecture.
- Claude proactively refers to specific sections of your docs ("per the multi-tenancy SKILL.md, I'll use the BelongsToStore trait...") rather than re-deriving the answer.
- Bug fixes consistently land in the right place — controllers stay thin, business logic stays in `Application/`, etc.
- A new collaborator (human) reading the docs can be productive in under a day.

If any of those is failing — that's where your docs need work.

---

## The reverse engineering test

Once you think your docs are done, **delete all the code**. Open a fresh Claude Code session. Paste the docs. Ask: "implement the products module per the spec."

If the output is recognizably the same architecture you envisioned — your context is sufficient.

If it's wrong in shape — your context is the problem, not the model.

This test takes 30 minutes and saves you 30 hours of midway course corrections.

---

## What this looks like at scale

For a project larger than ShopWave — say, a 5-person team building a fintech product over 6 months — you'd extend this pattern with:

- **`MILESTONES.md`** — a living plan with checkboxes
- **`DECISIONS.md`** — an ADR log (Architecture Decision Record). One file, append-only, dated entries.
- **`GLOSSARY.md`** — domain-specific terminology. Especially important if the product has a non-tech vocabulary (banking, insurance, healthcare).
- **`.claude/skills/`** with 15-20 skill files instead of 6.

The principle scales. The discipline is what changes — at small scale you can hold inconsistencies in your head; at large scale you can't, and the docs save you.

---

## Final thought

Context engineering is not paperwork. It is **the design phase of the project rendered in a form an AI collaborator can use**. The 4 hours we spend writing these docs before the webinar are why the 4 hours in the webinar produce a real product. Without them, we'd produce a demo that breaks the moment we ship it.

The lesson the webinar teaches isn't "Claude Code is fast." It's "**Claude Code is as good as the context you give it.**"

Build the context. Then build the product.
