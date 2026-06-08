---
name: vue3-patterns
description: How to build reusable Vue 3 components, composables, and Pinia stores for ShopWave — Composition API patterns, base UI primitives, form handling, and state management. Use this skill whenever writing or modifying anything in the frontend/ directory — Vue components, composables, Pinia stores, routes, page components, forms. Use this skill whenever the user mentions "Vue", "component", "composable", "Pinia", "store", "ref", "reactive", "computed", "watch", "props", "emit", "v-model", or asks how to structure UI code. The goal — and the user has been explicit about this — is reusable components with strong, modern state management.
---

# Vue 3 Patterns for ShopWave

This skill is the playbook for ShopWave's frontend. Composition API, `<script setup>`, reusable components, Pinia for state, no TypeScript, no UI library.

## Universal SFC shape

```vue
<script setup>
import { ref, computed, onMounted } from 'vue'
import { useToast } from '@/composables/useToast'
import BaseButton from '@/components/ui/BaseButton.vue'

const props = defineProps({
  productId: { type: String, required: true },
  initialValue: { type: Number, default: 0 },
})

const emit = defineEmits(['saved', 'cancelled'])

const qty = ref(props.initialValue)
const isSaving = ref(false)
const toast = useToast()

const isValid = computed(() => qty.value >= 0)

async function save() {
  if (!isValid.value) return
  isSaving.value = true
  try {
    // ...
    emit('saved', qty.value)
    toast.success('Saved')
  } catch (e) {
    toast.error(e.message)
  } finally {
    isSaving.value = false
  }
}
</script>

<template>
  <form @submit.prevent="save" class="space-y-4">
    <input v-model.number="qty" type="number" min="0" class="input" />
    <BaseButton type="submit" :loading="isSaving" :disabled="!isValid">
      Save
    </BaseButton>
  </form>
</template>
```

Rules:
- `<script setup>` always. Never the Options API.
- Props with explicit types + defaults.
- Emits declared via `defineEmits`.
- Async actions go in functions, not inline on templates.
- Use `v-model.number` for numeric inputs to avoid string-vs-number drift.
- Use Tailwind classes; extract repeated patterns to `@layer components` in `styles/tailwind.css` (e.g. `.input { @apply w-full rounded-lg border-slate-300 ...; }`).

## The component hierarchy

```
components/
├── ui/         ← Reusable primitives. Generic. No domain knowledge.
│   ├── BaseButton.vue, BaseInput.vue, BaseTextarea.vue,
│   ├── BaseSelect.vue, BaseModal.vue, BaseTable.vue,
│   ├── BaseBadge.vue, BaseCard.vue, BaseToast.vue,
│   ├── BaseDropdown.vue, BaseSwitch.vue, BaseSpinner.vue,
│   ├── BaseEmptyState.vue, BasePagination.vue
│
├── forms/      ← Form-specific composites, still domain-agnostic.
│   ├── FormField.vue        (label + slot + error message)
│   ├── ImageUploader.vue    (drag-drop, preview, base64 or upload)
│   ├── MoneyInput.vue       (cents-aware, currency-aware)
│   ├── SlugInput.vue        (kebab-case, auto-from-title)
│   ├── RichTextEditor.vue   (tiptap or basic textarea + markdown render)
│
├── layout/     ← Shells, sidebars, headers.
│
├── catalog/    ← Product/collection domain components.
├── builder/    ← Page builder pieces.
├── ai/         ← AI assist UI.
└── storefront/ ← Section renderers for the public store.
```

**Rule:** if you write a `<div class="...">` more than twice, extract a component. If it has domain meaning, put it in the domain folder. Otherwise it's a `Base*` primitive.

## Base primitives — design contract

Every `Base*` primitive:
- Accepts `class` and `style` automatically (Vue 3 fall-through attrs).
- Has named slots when content varies (`default`, `prefix`, `suffix`, `actions`).
- Uses CSS variables (defined in `design-tokens.css`) for colors, so the storefront theme tokens flow into them.
- No external dependencies beyond Tailwind + Lucide icons.

### Example: `BaseButton.vue`

```vue
<script setup>
import { computed } from 'vue'
import BaseSpinner from './BaseSpinner.vue'

const props = defineProps({
  variant: { type: String, default: 'primary' }, // primary | secondary | ghost | danger
  size: { type: String, default: 'md' },          // sm | md | lg
  loading: Boolean,
  disabled: Boolean,
  type: { type: String, default: 'button' },
})

const classes = computed(() => {
  const base = 'inline-flex items-center justify-center gap-2 font-medium rounded-lg transition focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed'
  const sizes = { sm: 'h-8 px-3 text-sm', md: 'h-10 px-4 text-sm', lg: 'h-12 px-6 text-base' }
  const variants = {
    primary:   'bg-indigo-600 hover:bg-indigo-700 text-white focus:ring-indigo-500',
    secondary: 'bg-white hover:bg-slate-50 text-slate-900 border border-slate-200 focus:ring-slate-300',
    ghost:     'bg-transparent hover:bg-slate-100 text-slate-700',
    danger:    'bg-rose-600 hover:bg-rose-700 text-white focus:ring-rose-500',
  }
  return [base, sizes[props.size], variants[props.variant]]
})
</script>

<template>
  <button :type="type" :class="classes" :disabled="disabled || loading">
    <BaseSpinner v-if="loading" class="h-4 w-4" />
    <slot v-else name="prefix" />
    <slot />
    <slot name="suffix" />
  </button>
</template>
```

Use everywhere:
```vue
<BaseButton variant="primary" :loading="isSaving" @click="save">Save</BaseButton>
<BaseButton variant="ghost" @click="cancel">Cancel</BaseButton>
<BaseButton variant="danger" @click="confirmDelete">Delete</BaseButton>
```

## Composables

A composable is a function starting with `use*` that uses Vue's reactivity. Extract a composable when:
- The same `ref/computed/watch` logic appears in 2+ components.
- A component is doing IO (fetch, websocket) that's reusable.
- You want to keep a component's `<script setup>` short.

### `useApi()` — the fetch wrapper

```js
// composables/useApi.js
import { useAuthStore } from '@/stores/auth'
import { useStoreStore } from '@/stores/store'

const BASE = import.meta.env.VITE_API_BASE

export function useApi() {
  const auth = useAuthStore()
  const storeCtx = useStoreStore()

  async function request(path, { method = 'GET', body, headers = {}, signal } = {}) {
    const h = {
      Accept: 'application/json',
      ...headers,
    }
    if (auth.token) h.Authorization = `Bearer ${auth.token}`
    if (storeCtx.slug) h['X-Store-Slug'] = storeCtx.slug
    if (body && !(body instanceof FormData)) {
      h['Content-Type'] = 'application/json'
      body = JSON.stringify(body)
    }

    const res = await fetch(`${BASE}${path}`, { method, headers: h, body, signal })
    if (!res.ok) {
      const data = await res.json().catch(() => ({}))
      const err = new Error(data.message || res.statusText)
      err.status = res.status
      err.errors = data.errors
      throw err
    }
    if (res.status === 204) return null
    return res.json()
  }

  return {
    get:    (p, opts) => request(p, { ...opts, method: 'GET' }),
    post:   (p, body, opts) => request(p, { ...opts, method: 'POST', body }),
    patch:  (p, body, opts) => request(p, { ...opts, method: 'PATCH', body }),
    del:    (p, opts) => request(p, { ...opts, method: 'DELETE' }),
    raw:    request,
  }
}
```

### `useForm()` — form state without a library

```js
// composables/useForm.js
import { reactive, ref } from 'vue'

export function useForm(initial) {
  const state = reactive({ ...initial })
  const errors = ref({})
  const isSubmitting = ref(false)

  function reset() {
    Object.assign(state, initial)
    errors.value = {}
  }

  async function submit(fn) {
    isSubmitting.value = true
    errors.value = {}
    try {
      return await fn(state)
    } catch (e) {
      if (e.status === 422 && e.errors) errors.value = e.errors
      else throw e
    } finally {
      isSubmitting.value = false
    }
  }

  return { state, errors, isSubmitting, reset, submit }
}
```

Use:
```vue
<script setup>
import { useForm } from '@/composables/useForm'
import { useApi } from '@/composables/useApi'

const api = useApi()
const { state, errors, isSubmitting, submit } = useForm({
  title: '', slug: '', price_cents: 0, status: 'draft'
})

async function save() {
  await submit(async (data) => {
    const product = await api.post('/admin/products', data)
    emit('saved', product)
  })
}
</script>

<template>
  <FormField label="Title" :error="errors.title">
    <BaseInput v-model="state.title" />
  </FormField>
  <BaseButton @click="save" :loading="isSubmitting">Save</BaseButton>
</template>
```

### `useDebounce()`

```js
import { ref, watch } from 'vue'

export function useDebounce(source, delay = 300) {
  const debounced = ref(source.value)
  let t
  watch(source, (v) => {
    clearTimeout(t)
    t = setTimeout(() => debounced.value = v, delay)
  })
  return debounced
}
```

Use for search:
```js
const q = ref('')
const debouncedQ = useDebounce(q, 400)
watch(debouncedQ, fetchProducts)
```

## Pinia stores — one per concern

Stores in ShopWave:

| Store | Purpose |
|---|---|
| `useAuthStore` | current user, token, login/logout, refresh |
| `useStoreStore` | resolved tenant store (name, slug, plan, theme tokens, permissions) |
| `useCartStore` | storefront cart state (session token, items, totals) |
| `useBuilderStore` | active page being edited, sections list, selected section, dirty flag |
| `useAiStore` | active generations, history, streaming state |
| `useToastStore` | global toast queue |

**Don't put page-specific state in a store.** A "Products list page" doesn't need a store; its state stays in the component.

### Pattern: setup-style store

```js
// stores/auth.js
import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { useApi } from '@/composables/useApi'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('sw_token') || null)
  const user = ref(null)
  const store = ref(null)        // current store this token is scoped to
  const role = ref(null)
  const permissions = ref([])
  const isReady = ref(false)

  const isAuthed = computed(() => !!token.value && !!user.value)

  async function login({ email, password, store_slug = null }) {
    const api = useApi()
    const res = await api.post('/auth/login', { email, password, store_slug })
    setSession(res)
  }

  async function signup(payload) {
    const api = useApi()
    const res = await api.post('/auth/signup', payload)
    setSession(res)
  }

  async function bootFromToken() {
    if (!token.value) { isReady.value = true; return }
    try {
      const api = useApi()
      const res = await api.get('/auth/me')
      setSession({ token: token.value, ...res })
    } catch {
      clearSession()
    } finally {
      isReady.value = true
    }
  }

  function setSession({ token: t, user: u, store: s, role: r, permissions: p }) {
    token.value = t
    user.value = u
    store.value = s
    role.value = r
    permissions.value = p
    localStorage.setItem('sw_token', t)
  }

  function clearSession() {
    token.value = null
    user.value = null
    store.value = null
    role.value = null
    permissions.value = []
    localStorage.removeItem('sw_token')
  }

  function can(action) {
    if (permissions.value.includes('*')) return true
    if (permissions.value.includes(action)) return true
    const [resource] = action.split(':')
    return permissions.value.includes(`${resource}:*`)
  }

  async function logout() {
    try { await useApi().post('/auth/logout') } catch {}
    clearSession()
  }

  return { token, user, store, role, permissions, isReady, isAuthed,
           login, signup, bootFromToken, logout, can }
})
```

**Setup-style** (function-based) stores match Composition API mental model. They're easier to grow.

### Persistence

Token to `localStorage` is simple. For more, use `pinia-plugin-persistedstate`:

```js
// main.js
import { createPinia } from 'pinia'
import persist from 'pinia-plugin-persistedstate'
const pinia = createPinia()
pinia.use(persist)
```

Then:
```js
export const useCartStore = defineStore('cart', () => { /* ... */ },
  { persist: { paths: ['sessionToken'] } })
```

## v-model patterns

### On a custom component

```vue
<!-- BaseInput.vue -->
<script setup>
defineProps({ modelValue: [String, Number, null] })
defineEmits(['update:modelValue'])
</script>

<template>
  <input
    :value="modelValue"
    @input="$emit('update:modelValue', $event.target.value)"
    class="..."
  />
</template>
```

Use: `<BaseInput v-model="state.title" />`.

### Multiple v-models

```vue
<!-- ColorPicker.vue with v-model:color and v-model:opacity -->
<script setup>
defineProps({ color: String, opacity: Number })
defineEmits(['update:color','update:opacity'])
</script>
```

Use: `<ColorPicker v-model:color="primary" v-model:opacity="alpha" />`.

## Routing

```js
// router/index.js
import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useStoreStore } from '@/stores/store'

const routes = [
  { path: '/', component: () => import('@/pages/storefront/Home.vue'), meta: { layout: 'storefront' } },
  { path: '/products/:slug', component: () => import('@/pages/storefront/Product.vue'), meta: { layout: 'storefront' } },
  { path: '/cart', component: () => import('@/pages/storefront/Cart.vue'), meta: { layout: 'storefront' } },

  { path: '/login', component: () => import('@/pages/public/Login.vue'), meta: { layout: 'public' } },
  { path: '/signup', component: () => import('@/pages/public/Signup.vue'), meta: { layout: 'public' } },

  { path: '/admin', component: () => import('@/pages/admin/Dashboard.vue'), meta: { layout: 'admin', auth: true } },
  { path: '/admin/products', component: () => import('@/pages/admin/Products.vue'), meta: { layout: 'admin', auth: true } },
  { path: '/admin/products/:id', component: () => import('@/pages/admin/ProductEditor.vue'), meta: { layout: 'admin', auth: true } },
  { path: '/admin/pages/:id', component: () => import('@/pages/admin/PageEditor.vue'), meta: { layout: 'admin', auth: true } },
  // ...
]

const router = createRouter({ history: createWebHistory(), routes })

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.isReady) await auth.bootFromToken()
  if (to.meta.auth && !auth.isAuthed) return { path: '/login' }
})
```

## Layout switching

Don't fork into multiple SPAs. Use a layout meta + a `<component :is="layout">` switch:

```vue
<!-- App.vue -->
<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PublicLayout from '@/components/layout/PublicLayout.vue'
import StorefrontLayout from '@/components/layout/StorefrontLayout.vue'

const route = useRoute()
const layouts = { admin: AdminLayout, public: PublicLayout, storefront: StorefrontLayout }
const Layout = computed(() => layouts[route.meta.layout] || StorefrontLayout)
</script>

<template>
  <component :is="Layout">
    <router-view />
  </component>
</template>
```

## Common pitfalls

❌ Mutating props:
```js
const props = defineProps({ value: Number })
props.value = 10 // ❌ throws
```
✅ Emit update or use a local copy:
```js
const local = ref(props.value)
watch(() => props.value, v => local.value = v)
```

❌ Destructuring `defineProps` and losing reactivity:
```js
const { title } = defineProps({ title: String })  // title is not reactive
```
✅
```js
const props = defineProps({ title: String })
// use props.title in templates, or:
import { toRefs } from 'vue'
const { title } = toRefs(props)
```

❌ Using `reactive()` when `ref()` is clearer for a single value. Use `reactive()` for objects you want to mutate as a whole, `ref()` for everything else.

❌ Putting API calls directly in components throughout the app. ✅ Wrap them in composables or API modules (`api/products.js`).

❌ Importing Pinia stores at module top-level outside of a setup function. ✅ Call `useXxxStore()` inside `<script setup>` or another composable.

## Final checklist for a new component

- [ ] `<script setup>` syntax.
- [ ] Props typed with defaults.
- [ ] Emits declared.
- [ ] No business logic — calls composables/stores.
- [ ] Uses `Base*` primitives where possible instead of reinventing.
- [ ] Tailwind for styling; design tokens via CSS variables.
- [ ] Accessible: labels for inputs, `<button>` for clickables, focus states visible.
- [ ] Empty/loading/error states handled, not just the happy path.
