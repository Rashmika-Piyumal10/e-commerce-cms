---
name: page-builder
description: Use whenever working on the ShopWave drag-and-drop page builder, storefront sections, theme tokens, live preview, or any feature where a merchant arranges/edits sections of a page. Read this BEFORE touching anything under `Domain/Storefront/`, `app/Http/Controllers/Admin/PageBuilder*`, `frontend/src/components/builder/`, `frontend/src/components/storefront/sections/`, `stores/builder.js`, or any `sections` / `themes` migration. Skip only for pure CRUD on Products/Collections/Orders.
---

# Page Builder — Architecture & Rules

The page builder is the single most differentiated feature of ShopWave. Get this layer right and the rest of the product looks magical. Get it wrong and the whole CMS feels like a clunky form-CRUD admin.

This skill defines:
1. Data shape — Page → Section → blocks
2. Section type registry — adding a new section type
3. Backend API surface — CRUD + reorder + publish
4. Vue renderer architecture — `<SectionRenderer>` + `<SectionInspector>`
5. Drag-and-drop UX via vuedraggable
6. Live preview iframe protocol (postMessage)
7. Theme tokens as CSS custom properties
8. Builder store (Pinia) — dirty flag, autosave, undo

---

## 1. Data shape — the single source of truth

A storefront page is **NOT** WYSIWYG HTML. It is structured JSON that the frontend renders. This is what makes the builder fast, themeable, and AI-editable.

```
Page
 ├── id, store_id, slug, title, seo_title, seo_description, status, published_at
 └── sections[]              ← ordered (position int)
       ├── id, page_id, type, position
       ├── settings (JSON)   ← top-level controls (heading, bg color, alignment, etc.)
       └── blocks (JSON)     ← repeatable child items (e.g. testimonials, FAQ items, slides)
```

### Why JSON, not relational rows for blocks?

Blocks are *intra-section* repeatables — testimonial cards inside a Testimonials section, FAQ items inside an FAQ section. They are:
- Always loaded with the parent section
- Never queried independently
- Reordered as a unit

A JSON column (`blocks LONGTEXT cast=array`) is faster, simpler, and cheaper to version than a fourth table. Sections themselves are first-class rows because we order them, paginate them, and may copy/move them between pages later.

### Page schema (recap from PROJECT_CONTEXT.md)

```php
// migration
$table->uuid('id')->primary();
$table->uuid('store_id')->index();
$table->string('slug');           // unique within store
$table->string('title');
$table->string('seo_title')->nullable();
$table->text('seo_description')->nullable();
$table->enum('status', ['draft','published'])->default('draft');
$table->timestamp('published_at')->nullable();
$table->boolean('is_home')->default(false);  // exactly one per store
$table->timestamps();
$table->softDeletes();
$table->unique(['store_id','slug']);
```

### Section schema

```php
$table->uuid('id')->primary();
$table->uuid('store_id')->index();
$table->uuid('page_id');
$table->string('type', 50);       // 'hero', 'product_grid', etc.
$table->unsignedInteger('position');
$table->json('settings');
$table->json('blocks')->nullable();
$table->timestamps();
$table->foreign('page_id')->references('id')->on('pages')->cascadeOnDelete();
$table->index(['page_id','position']);
```

---

## 2. Section type registry — the registry pattern

A section type is defined in **three coordinated places**:

| Place | File | Job |
|---|---|---|
| Backend registry | `app/Domain/Storefront/SectionTypes.php` | Schema validation, default settings, AI-prompt hints |
| Storefront renderer | `frontend/src/components/storefront/sections/<Type>.vue` | Render the live storefront output |
| Admin inspector | `frontend/src/components/builder/inspectors/<Type>Inspector.vue` | Render the editing form in the right-hand panel |

Adding a new section type without updating all three is a bug. The registry below makes (1) the canonical source.

### `app/Domain/Storefront/SectionTypes.php`

```php
<?php

namespace App\Domain\Storefront;

/**
 * Section type registry — the single source of truth for what
 * sections exist, their default settings, and validation rules.
 *
 * To add a section type:
 * 1. Add an entry to ::all()
 * 2. Create frontend/src/components/storefront/sections/<Type>.vue
 * 3. Create frontend/src/components/builder/inspectors/<Type>Inspector.vue
 * 4. Register both in the renderer / inspector maps
 */
final class SectionTypes
{
    public static function all(): array
    {
        return [
            'hero' => [
                'label'    => 'Hero',
                'icon'     => 'image',
                'category' => 'header',
                'defaults' => [
                    'settings' => [
                        'heading'        => 'Welcome to our store',
                        'subheading'     => 'Discover our latest collection',
                        'cta_label'      => 'Shop now',
                        'cta_url'        => '/collections/all',
                        'image_url'      => null,
                        'alignment'      => 'center',   // left|center|right
                        'overlay_opacity'=> 30,         // 0..80
                        'height'         => 'medium',   // small|medium|large
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],

            'rich_text' => [
                'label'    => 'Rich text',
                'icon'     => 'type',
                'category' => 'content',
                'defaults' => [
                    'settings' => [
                        'content'   => '<p>Write something inspiring here.</p>',
                        'max_width' => 'medium',  // narrow|medium|wide|full
                        'alignment' => 'left',
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],

            'featured_collection' => [
                'label'    => 'Featured collection',
                'icon'     => 'grid',
                'category' => 'commerce',
                'defaults' => [
                    'settings' => [
                        'heading'       => 'Featured',
                        'collection_id' => null,
                        'columns'       => 4,         // 2..6
                        'limit'         => 8,         // 4..24
                        'show_price'    => true,
                        'show_vendor'   => false,
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],

            'product_grid' => [
                'label'    => 'Product grid',
                'icon'     => 'package',
                'category' => 'commerce',
                'defaults' => [
                    'settings' => [
                        'heading'    => 'All products',
                        'columns'    => 4,
                        'limit'      => 12,
                        'sort'       => 'created_desc', // created_desc|price_asc|price_desc|title_asc
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],

            'image_with_text' => [
                'label'    => 'Image with text',
                'icon'     => 'layout',
                'category' => 'content',
                'defaults' => [
                    'settings' => [
                        'image_url'    => null,
                        'image_side'   => 'left',     // left|right
                        'heading'      => 'A story worth telling',
                        'body'         => 'Tell your brand story here.',
                        'cta_label'    => null,
                        'cta_url'      => null,
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],

            'testimonials' => [
                'label'    => 'Testimonials',
                'icon'     => 'message-square',
                'category' => 'social-proof',
                'defaults' => [
                    'settings' => [
                        'heading' => 'What our customers say',
                        'layout'  => 'carousel',  // carousel|grid
                    ],
                    'blocks' => [
                        ['id' => null, 'quote' => 'Best store ever!', 'author' => 'Happy Customer', 'avatar_url' => null],
                    ],
                ],
                'allows_blocks' => true,
                'block_defaults' => [
                    'quote' => 'New testimonial quote',
                    'author' => 'Customer name',
                    'avatar_url' => null,
                ],
                'max_blocks' => 12,
            ],

            'newsletter' => [
                'label'    => 'Newsletter signup',
                'icon'     => 'mail',
                'category' => 'marketing',
                'defaults' => [
                    'settings' => [
                        'heading'     => 'Join our newsletter',
                        'subheading'  => 'Get 10% off your first order',
                        'cta_label'   => 'Subscribe',
                        'placeholder' => 'your@email.com',
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],

            'faq' => [
                'label'    => 'FAQ',
                'icon'     => 'help-circle',
                'category' => 'content',
                'defaults' => [
                    'settings' => [
                        'heading' => 'Frequently asked questions',
                    ],
                    'blocks' => [
                        ['id' => null, 'question' => 'How long does shipping take?', 'answer' => '3–5 business days.'],
                    ],
                ],
                'allows_blocks' => true,
                'block_defaults' => [
                    'question' => 'Your question?',
                    'answer'   => 'Your answer.',
                ],
                'max_blocks' => 30,
            ],

            'spacer' => [
                'label'    => 'Spacer',
                'icon'     => 'minus',
                'category' => 'layout',
                'defaults' => [
                    'settings' => ['height' => 60],  // px, 10..200
                    'blocks'   => [],
                ],
                'allows_blocks' => false,
            ],

            'custom_html' => [
                'label'    => 'Custom HTML',
                'icon'     => 'code',
                'category' => 'advanced',
                'defaults' => [
                    'settings' => ['html' => '<!-- Your HTML here -->'],
                    'blocks'   => [],
                ],
                'allows_blocks' => false,
            ],
        ];
    }

    public static function exists(string $type): bool
    {
        return array_key_exists($type, self::all());
    }

    public static function defaults(string $type): array
    {
        return self::all()[$type]['defaults'] ?? throw new \InvalidArgumentException("Unknown section type: $type");
    }

    public static function allowsBlocks(string $type): bool
    {
        return self::all()[$type]['allows_blocks'] ?? false;
    }

    public static function maxBlocks(string $type): int
    {
        return self::all()[$type]['max_blocks'] ?? 0;
    }

    public static function blockDefaults(string $type): array
    {
        return self::all()[$type]['block_defaults'] ?? [];
    }
}
```

**Rule:** Never hardcode a section-type string check in business code. Always go through `SectionTypes::exists($type)` or compare against `SectionTypes::all()`. This is how we avoid the "what types do we even support?" graveyard six months in.

---

## 3. Backend API surface

| Endpoint | Purpose |
|---|---|
| `GET    /api/admin/pages` | List all pages for current store |
| `POST   /api/admin/pages` | Create empty page |
| `GET    /api/admin/pages/{id}` | Fetch page WITH sections (eager loaded, ordered by position) |
| `PUT    /api/admin/pages/{id}` | Update page metadata (title, slug, seo, status) |
| `DELETE /api/admin/pages/{id}` | Soft-delete page (cannot delete `is_home`) |
| `POST   /api/admin/pages/{id}/publish` | Set status=published, published_at=now |
| `POST   /api/admin/pages/{id}/duplicate` | Clone page + sections |
| `POST   /api/admin/pages/{id}/sections` | Add new section (body: type, position) |
| `PUT    /api/admin/sections/{id}` | Update settings + blocks (the hot endpoint — called on every autosave) |
| `DELETE /api/admin/sections/{id}` | Remove section |
| `POST   /api/admin/pages/{id}/sections/reorder` | Body: `{ ids: [uuid, uuid, ...] }` — reorder all in one shot |
| `GET    /api/storefront/pages/{slug}` | Public render — sections + resolved theme tokens + product data hydrated |

### Section reorder — one round-trip, not N

`PUT /sections/{id}` for repositioning is wrong: N sections = N round-trips, races, half-saved states. Use a single bulk endpoint:

```php
// app/Http/Controllers/Admin/SectionController.php
public function reorder(Request $request, Page $page)
{
    $request->validate([
        'ids'   => ['required', 'array', 'min:1'],
        'ids.*' => ['uuid', Rule::exists('sections', 'id')->where('page_id', $page->id)],
    ]);

    DB::transaction(function () use ($request, $page) {
        foreach ($request->ids as $position => $id) {
            Section::where('id', $id)
                ->where('page_id', $page->id)
                ->update(['position' => $position]);
        }
    });

    return response()->noContent();
}
```

### Section update — hot path, optimize it

This endpoint fires every ~800ms during edit (debounced autosave). Keep it tight:

```php
public function update(SectionUpdateRequest $request, Section $section)
{
    // FormRequest already validated:
    // - settings is array, keys match SectionTypes registry for $section->type
    // - blocks is array, count <= maxBlocks
    $section->update($request->validated());

    return new SectionResource($section);  // small payload, no nested expansion
}
```

`SectionUpdateRequest` does the heavy lifting — see "Validation" below.

---

## 4. Vue renderer architecture

Two parallel trees, one schema:

```
┌─ Storefront (public)                ┌─ Admin builder (preview)
│                                     │
│  PageRenderer.vue                   │  BuilderCanvas.vue
│   └─ <SectionRenderer/> × N         │   └─ <SectionWrapper/>   ← selectable, draggable
│        ├─ Hero.vue                  │        └─ <SectionRenderer/>  ← same as storefront
│        ├─ RichText.vue              │              └─ Hero.vue / ...
│        └─ ...                       │
```

The same `<SectionRenderer>` and `<Hero>` / `<RichText>` / ... components are reused. The admin just wraps them in a selectable shell. **One renderer, two contexts.**

### Renderer map — `frontend/src/components/storefront/sections/index.js`

```js
import Hero               from './Hero.vue'
import RichText           from './RichText.vue'
import FeaturedCollection from './FeaturedCollection.vue'
import ProductGrid        from './ProductGrid.vue'
import ImageWithText      from './ImageWithText.vue'
import Testimonials       from './Testimonials.vue'
import Newsletter         from './Newsletter.vue'
import Faq                from './Faq.vue'
import Spacer             from './Spacer.vue'
import CustomHtml         from './CustomHtml.vue'

export const sectionRenderers = {
  hero:                 Hero,
  rich_text:            RichText,
  featured_collection:  FeaturedCollection,
  product_grid:         ProductGrid,
  image_with_text:      ImageWithText,
  testimonials:         Testimonials,
  newsletter:           Newsletter,
  faq:                  Faq,
  spacer:               Spacer,
  custom_html:          CustomHtml,
}
```

### `SectionRenderer.vue` — the dispatcher

```vue
<script setup>
import { computed } from 'vue'
import { sectionRenderers } from './sections'

const props = defineProps({
  section: { type: Object, required: true },
  // optional hydrated data: resolved collection products, etc.
  context: { type: Object, default: () => ({}) },
})

const component = computed(() => sectionRenderers[props.section.type] || null)
</script>

<template>
  <component
    :is="component"
    v-if="component"
    :settings="section.settings"
    :blocks="section.blocks"
    :context="context"
  />
  <div v-else class="border border-red-400 bg-red-50 p-4 text-sm text-red-700">
    Unknown section type: {{ section.type }}
  </div>
</template>
```

### A section component — `Hero.vue`

```vue
<script setup>
defineProps({
  settings: { type: Object, required: true },
  blocks:   { type: Array,  default: () => [] },
  context:  { type: Object, default: () => ({}) },
})

const heightClasses = {
  small:  'min-h-[300px]',
  medium: 'min-h-[480px]',
  large:  'min-h-[700px]',
}
</script>

<template>
  <section
    class="relative flex w-full items-center bg-cover bg-center text-white"
    :class="heightClasses[settings.height ?? 'medium']"
    :style="settings.image_url ? { backgroundImage: `url(${settings.image_url})` } : {}"
  >
    <div
      v-if="settings.image_url"
      class="absolute inset-0 bg-black"
      :style="{ opacity: (settings.overlay_opacity ?? 30) / 100 }"
    />
    <div
      class="relative mx-auto w-full max-w-5xl px-6 py-16"
      :class="{
        'text-left':   settings.alignment === 'left',
        'text-center': settings.alignment === 'center',
        'text-right':  settings.alignment === 'right',
      }"
    >
      <h1 class="text-4xl font-bold md:text-6xl" :style="{ fontFamily: 'var(--font-heading)' }">
        {{ settings.heading }}
      </h1>
      <p v-if="settings.subheading" class="mt-4 text-lg opacity-90">
        {{ settings.subheading }}
      </p>
      <a
        v-if="settings.cta_label && settings.cta_url"
        :href="settings.cta_url"
        class="mt-8 inline-block rounded px-6 py-3 font-semibold"
        :style="{ background: 'var(--color-primary)', color: 'var(--color-on-primary)' }"
      >
        {{ settings.cta_label }}
      </a>
    </div>
  </section>
</template>
```

**Notice the use of `var(--color-primary)` and `var(--font-heading)`** — these are theme tokens. Section components NEVER hardcode brand colors. See §7.

---

## 5. Drag-and-drop UX — vuedraggable

Install: `npm i vuedraggable@next sortablejs`.

### `BuilderCanvas.vue` — the editable list

```vue
<script setup>
import draggable from 'vuedraggable'
import { useBuilderStore } from '@/stores/builder'
import SectionWrapper from './SectionWrapper.vue'

const builder = useBuilderStore()

function onReorder() {
  // sections array already mutated by vuedraggable — fire the API call
  builder.persistReorder()
}
</script>

<template>
  <div class="space-y-2 p-6">
    <draggable
      v-model="builder.page.sections"
      item-key="id"
      handle=".drag-handle"
      ghost-class="opacity-30"
      :animation="150"
      @end="onReorder"
    >
      <template #item="{ element }">
        <SectionWrapper
          :section="element"
          :selected="builder.selectedSectionId === element.id"
          @select="builder.selectSection(element.id)"
          @remove="builder.removeSection(element.id)"
        />
      </template>
    </draggable>

    <button
      class="w-full rounded border-2 border-dashed border-gray-300 py-4 text-sm text-gray-500 hover:border-gray-400 hover:text-gray-700"
      @click="builder.openAddSectionPicker()"
    >
      + Add section
    </button>
  </div>
</template>
```

### `SectionWrapper.vue` — selectable + drag handle

```vue
<script setup>
import { GripVertical, Trash2 } from 'lucide-vue-next'
import SectionRenderer from '@/components/storefront/SectionRenderer.vue'

defineProps({
  section:  { type: Object, required: true },
  selected: { type: Boolean, default: false },
})
defineEmits(['select', 'remove'])
</script>

<template>
  <div
    class="group relative rounded border bg-white transition"
    :class="selected ? 'border-blue-500 ring-2 ring-blue-200' : 'border-gray-200 hover:border-gray-400'"
    @click="$emit('select')"
  >
    <!-- Hover toolbar -->
    <div class="absolute -top-3 left-3 flex gap-1 opacity-0 group-hover:opacity-100">
      <span class="drag-handle cursor-grab rounded bg-gray-800 p-1 text-white">
        <GripVertical :size="14" />
      </span>
      <button class="rounded bg-red-600 p-1 text-white" @click.stop="$emit('remove')">
        <Trash2 :size="14" />
      </button>
    </div>

    <!-- Block click events from interactive children -->
    <div class="pointer-events-none">
      <SectionRenderer :section="section" />
    </div>
  </div>
</template>
```

The `pointer-events-none` wrapper is intentional — inside the builder, the storefront's links and buttons should not fire. The wrapper captures the click for selection.

---

## 6. Live preview iframe protocol

The right-hand "preview" tab and the optional standalone preview window both load the storefront at `/_preview/<page-id>?token=<preview-token>` inside an iframe. The builder sends updates via `postMessage`; the iframe listens and re-renders without a full reload.

### Message protocol

```js
// Builder → iframe
{ type: 'section:upsert', section: { id, type, position, settings, blocks } }
{ type: 'section:remove', id: 'uuid' }
{ type: 'sections:reorder', ids: ['uuid', 'uuid', ...] }
{ type: 'theme:update', tokens: { '--color-primary': '#5b21b6', ... } }
{ type: 'page:update', page: { title, slug, ... } }  // metadata only

// Iframe → builder
{ type: 'preview:ready' }
{ type: 'preview:size', width, height }
{ type: 'preview:section-click', id: 'uuid' }   // click-through selection
```

### Preview tokens (the auth piece)

Preview pages are drafts — unauthenticated public access would leak unpublished content. Generate a short-lived signed token:

```php
// PagePreviewController@show
public function show(Page $page)
{
    abort_unless(auth()->user()->can('update', $page), 403);

    $token = URL::temporarySignedRoute('preview.page', now()->addHours(2), [
        'page' => $page->id,
        'store' => store()->id,
    ]);

    return ['url' => $token];
}
```

The iframe then loads `route('preview.page', ...)` which renders the page server-side with current draft data. Once loaded, postMessage updates take over — no more server hits during edit.

### Builder side — sending updates (debounced)

```js
// In stores/builder.js
function sendToPreview(message) {
  const iframe = document.getElementById('preview-iframe')
  if (iframe?.contentWindow) {
    iframe.contentWindow.postMessage(message, '*')
  }
}

// Whenever a setting changes:
watch(
  () => state.selectedSection?.settings,
  () => sendToPreview({ type: 'section:upsert', section: state.selectedSection }),
  { deep: true, flush: 'post' }
)
```

### Iframe side — receiving updates

```js
// frontend/src/preview-runtime.js (loaded only inside iframe)
import { usePageStore } from './stores/preview-page'

window.addEventListener('message', (event) => {
  const page = usePageStore()
  const m = event.data
  if (!m?.type) return

  switch (m.type) {
    case 'section:upsert':
      page.upsertSection(m.section)
      break
    case 'section:remove':
      page.removeSection(m.id)
      break
    case 'sections:reorder':
      page.reorderSections(m.ids)
      break
    case 'theme:update':
      Object.entries(m.tokens).forEach(([k, v]) => {
        document.documentElement.style.setProperty(k, v)
      })
      break
  }
})

window.parent.postMessage({ type: 'preview:ready' }, '*')
```

Result: the merchant changes a heading on the left, the preview on the right updates in **under 50ms** with zero network round-trip. This is what makes the builder feel premium.

---

## 7. Theme tokens — CSS custom properties

A theme is **not** a CSS file. It is a small JSON document of design tokens that we inject as CSS custom properties on `:root` of the storefront and preview.

### Theme schema (DB)

```php
// themes table
$table->uuid('id')->primary();
$table->uuid('store_id')->unique();      // one theme per store for v1
$table->string('name')->default('Default');
$table->json('tokens');                  // see below
$table->timestamps();
```

### Token shape

```json
{
  "color": {
    "primary":      "#5b21b6",
    "on_primary":   "#ffffff",
    "background":   "#ffffff",
    "foreground":   "#111827",
    "muted":        "#6b7280",
    "border":       "#e5e7eb",
    "accent":       "#f59e0b"
  },
  "font": {
    "heading":  "'Inter', system-ui, sans-serif",
    "body":     "'Inter', system-ui, sans-serif",
    "size_base":"16px"
  },
  "layout": {
    "container_max_width": "1200px",
    "radius":               "8px",
    "section_padding_y":    "4rem"
  }
}
```

### Resolving tokens at render time

A helper on the storefront layout — runs once on page load and on every `theme:update` postMessage:

```js
// frontend/src/storefront/applyTheme.js
export function applyTheme(tokens) {
  const root = document.documentElement
  // Flatten nested object to CSS variables
  Object.entries(tokens.color   ?? {}).forEach(([k, v]) => root.style.setProperty(`--color-${k.replace(/_/g, '-')}`, v))
  Object.entries(tokens.font    ?? {}).forEach(([k, v]) => root.style.setProperty(`--font-${k.replace(/_/g, '-')}`, v))
  Object.entries(tokens.layout  ?? {}).forEach(([k, v]) => root.style.setProperty(`--layout-${k.replace(/_/g, '-')}`, v))
}
```

So a theme color becomes `var(--color-primary)`. A section component referencing `var(--color-primary)` automatically re-skins when the merchant changes the theme — no recompile, no rebuild.

### Theme inspector — admin UI

The Themes page is a flat form bound to `tokens`. Color pickers, font dropdowns (Google Fonts whitelist), number inputs for layout. On `change`, post `theme:update` to the preview iframe immediately. On `save`, `PUT /api/admin/theme` writes to DB.

---

## 8. Builder store (Pinia) — dirty flag, autosave, undo

```js
// stores/builder.js
import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'
import { api } from '@/composables/useApi'
import { useToast } from '@/stores/toast'

export const useBuilderStore = defineStore('builder', () => {
  const page = ref(null)                 // { id, ..., sections: [] }
  const selectedSectionId = ref(null)
  const isDirty = ref(false)
  const isSaving = ref(false)
  const history = ref([])                // snapshots for undo
  const historyIndex = ref(-1)
  const toast = useToast()

  // ───── load ─────
  async function loadPage(id) {
    const { data } = await api.get(`/admin/pages/${id}`)
    page.value = data
    snapshot()  // initial
    isDirty.value = false
  }

  // ───── selection ─────
  const selectedSection = computed(() =>
    page.value?.sections.find((s) => s.id === selectedSectionId.value) ?? null
  )

  function selectSection(id) {
    selectedSectionId.value = id
  }

  // ───── mutate ─────
  function updateSection(id, patch) {
    const s = page.value.sections.find((x) => x.id === id)
    if (!s) return
    Object.assign(s, patch)
    markDirty()
  }

  function addSection(type, position = null) {
    // Optimistic insert with a temporary id
    const tempId = `temp-${Date.now()}`
    const at = position ?? page.value.sections.length
    page.value.sections.splice(at, 0, {
      id: tempId,
      type,
      position: at,
      settings: {},   // server applies defaults from SectionTypes registry
      blocks: [],
    })
    markDirty()
    persistAddSection(tempId, type, at)
  }

  function removeSection(id) {
    page.value.sections = page.value.sections.filter((s) => s.id !== id)
    if (selectedSectionId.value === id) selectedSectionId.value = null
    markDirty()
    api.delete(`/admin/sections/${id}`)
  }

  // ───── persistence ─────
  function markDirty() {
    isDirty.value = true
    snapshot()
    queueAutosave()
  }

  let autosaveTimer = null
  function queueAutosave() {
    clearTimeout(autosaveTimer)
    autosaveTimer = setTimeout(saveAll, 800)
  }

  async function saveAll() {
    if (!isDirty.value || isSaving.value) return
    isSaving.value = true
    try {
      // Save each modified section in parallel (could batch later)
      await Promise.all(
        page.value.sections
          .filter((s) => !s.id.startsWith('temp-'))
          .map((s) =>
            api.put(`/admin/sections/${s.id}`, {
              settings: s.settings,
              blocks:   s.blocks,
            })
          )
      )
      isDirty.value = false
    } catch (e) {
      toast.error('Autosave failed — your changes are still in memory')
    } finally {
      isSaving.value = false
    }
  }

  async function persistAddSection(tempId, type, position) {
    const { data } = await api.post(`/admin/pages/${page.value.id}/sections`, { type, position })
    const idx = page.value.sections.findIndex((s) => s.id === tempId)
    if (idx >= 0) page.value.sections[idx] = data
  }

  async function persistReorder() {
    const ids = page.value.sections.map((s) => s.id).filter((id) => !id.startsWith('temp-'))
    await api.post(`/admin/pages/${page.value.id}/sections/reorder`, { ids })
  }

  // ───── undo / redo ─────
  function snapshot() {
    // Drop redo branch
    history.value.splice(historyIndex.value + 1)
    history.value.push(JSON.stringify(page.value))
    if (history.value.length > 50) history.value.shift()
    historyIndex.value = history.value.length - 1
  }

  function undo() {
    if (historyIndex.value <= 0) return
    historyIndex.value -= 1
    page.value = JSON.parse(history.value[historyIndex.value])
    isDirty.value = true
    queueAutosave()
  }

  function redo() {
    if (historyIndex.value >= history.value.length - 1) return
    historyIndex.value += 1
    page.value = JSON.parse(history.value[historyIndex.value])
    isDirty.value = true
    queueAutosave()
  }

  return {
    page, selectedSectionId, selectedSection, isDirty, isSaving,
    loadPage, selectSection, updateSection, addSection, removeSection,
    persistReorder, saveAll, undo, redo,
  }
})
```

---

## 9. Validation — `SectionUpdateRequest`

```php
namespace App\Http\Requests\Admin;

use App\Domain\Storefront\SectionTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SectionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('section'));
    }

    public function rules(): array
    {
        $type = $this->route('section')->type;
        $allowsBlocks = SectionTypes::allowsBlocks($type);
        $maxBlocks    = SectionTypes::maxBlocks($type);

        return [
            'settings'         => ['required', 'array'],
            'blocks'           => $allowsBlocks ? ['array', "max:$maxBlocks"] : ['array', 'max:0'],
            'blocks.*'         => ['array'],
        ];
    }
}
```

For per-type setting validation (e.g. `settings.columns` must be 2..6 for `product_grid`), branch inside `rules()` on `$type`. Keep it pragmatic — JSON shape stays flexible; we validate at the type-specific level only what would actually break the renderer.

---

## 10. Adding a new section type — the checklist

1. **Registry** — Append to `SectionTypes::all()` with `label`, `icon`, `category`, `defaults`, and `allows_blocks`.
2. **Renderer** — Create `frontend/src/components/storefront/sections/<NewType>.vue`. Use theme tokens, never hardcoded colors. Accept `settings`, `blocks`, `context` props.
3. **Registry import** — Add to `sectionRenderers` map.
4. **Inspector** — Create `frontend/src/components/builder/inspectors/<NewType>Inspector.vue` with form inputs bound to `builder.selectedSection.settings`.
5. **Inspector map** — Add to `sectionInspectors` map in `frontend/src/components/builder/inspectors/index.js`.
6. **Validation** — If type-specific rules exist, branch in `SectionUpdateRequest@rules`.
7. **Smoke test** — Open builder → Add Section → pick new type → tweak settings → verify preview updates → reload → still there.

If any of these 7 are missing, the type is broken.

---

## 11. Anti-patterns

- ❌ **Storing rendered HTML in the DB.** We store structured JSON. Re-rendering on every request is cheap; storing HTML kills theming and AI editability.
- ❌ **Per-section CSS files.** All styling lives inline in the Vue component using theme tokens. Adding a new section never requires touching a stylesheet.
- ❌ **Hitting `PUT /sections/{id}` on every keystroke.** Always debounce ≥600ms.
- ❌ **Trusting client-sent `store_id` or `page_id` on section endpoints.** Tenant scope is enforced server-side via the global scope (see `multi-tenancy/SKILL.md`).
- ❌ **Reordering by N individual PUTs.** Use the bulk reorder endpoint.
- ❌ **EventSource for postMessage.** They are different transports — postMessage is window-to-window, EventSource is window-to-server SSE (we use SSE for AI streaming only, never for builder preview).
- ❌ **Letting `temp-*` ids leak to the reorder endpoint.** Always filter before persisting.

---

## 12. Final checklist before declaring "page builder done"

- [ ] Merchant can create a page, add a Hero, type a heading, see it in preview within ~50ms.
- [ ] Drag a section by its handle — order persists after page reload.
- [ ] Change theme primary color — every section using `var(--color-primary)` updates live in preview.
- [ ] Add a Testimonials section, add 3 blocks, reorder blocks, remove one.
- [ ] Publish the page. Visit `https://<store-slug>.shopwave.lk/<page-slug>` — same output as preview.
- [ ] Undo (Cmd+Z) restores the previous section state.
- [ ] Disable network for 5s while editing — UI keeps working, autosave retries on reconnect.
- [ ] Validation: try to send 50 testimonial blocks via API — gets rejected (max 12).
- [ ] Try to render an unknown section type via DB tamper — UI shows red "Unknown section type" not a blank page.

If all of these pass, the builder is shippable.
