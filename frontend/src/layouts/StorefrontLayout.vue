<script setup>
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../composables/useApi'
import { useStoreStore } from '../stores/store'

const route = useRoute()
const store = useStoreStore()

onMounted(async () => {
  if (route.params.slug) store.switchStore(route.params.slug)
  try {
    const { data } = await api.get('/api/storefront/theme')
    applyTheme(data.data?.tokens)
  } catch {
    // ignore
  }
})

function applyTheme(tokens) {
  if (!tokens) return
  const root = document.documentElement
  if (tokens.color?.primary) root.style.setProperty('--color-primary', tokens.color.primary)
  if (tokens.color?.text) root.style.setProperty('--color-text', tokens.color.text)
  if (tokens.color?.bg) root.style.setProperty('--color-bg', tokens.color.bg)
}
</script>

<template>
  <div class="min-h-screen" :style="{ color: 'var(--color-text)', background: 'var(--color-bg)' }">
    <header class="border-b border-slate-200 px-6 py-4">
      <div class="mx-auto flex max-w-6xl items-center justify-between">
        <router-link :to="`/store/${$route.params.slug || ''}`" class="text-lg font-semibold">{{ store.current?.name || 'Store' }}</router-link>
        <router-link :to="`/store/${$route.params.slug || ''}/cart`" class="text-sm hover:underline">Cart</router-link>
      </div>
    </header>
    <main class="mx-auto max-w-6xl px-6 py-10">
      <router-view />
    </main>
    <footer class="border-t border-slate-200 px-6 py-6 text-center text-sm text-slate-400">Powered by ShopWave</footer>
  </div>
</template>
