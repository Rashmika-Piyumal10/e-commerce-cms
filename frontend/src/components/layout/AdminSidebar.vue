<script setup>
import { RouterLink } from 'vue-router'
import { Home, Package, Tag, FileText, Palette, ShoppingCart, Users, Sparkles, Settings } from 'lucide-vue-next'

const sections = [
  { label: 'Operate', items: [
    { to: '/admin/dashboard', icon: Home, label: 'Dashboard' },
    { to: '/admin/orders', icon: ShoppingCart, label: 'Orders' },
    { to: '/admin/customers', icon: Users, label: 'Customers' },
  ]},
  { label: 'Catalog', items: [
    { to: '/admin/products', icon: Package, label: 'Products' },
    { to: '/admin/collections', icon: Tag, label: 'Collections' },
  ]},
  { label: 'Online store', items: [
    { to: '/admin/pages', icon: FileText, label: 'Pages' },
    { to: '/admin/theme', icon: Palette, label: 'Theme' },
  ]},
  { label: 'AI', items: [
    { to: '/admin/ai/history', icon: Sparkles, label: 'Assistant' },
  ]},
  { label: 'Settings', items: [
    { to: '/admin/settings/general', icon: Settings, label: 'General' },
  ]},
]
</script>

<template>
  <aside class="flex w-60 flex-col border-r border-slate-200 bg-white">
    <div class="flex h-16 items-center px-5">
      <span class="text-lg font-semibold text-slate-900">ShopWave</span>
    </div>
    <nav class="flex-1 overflow-y-auto px-3 pb-6">
      <div v-for="s in sections" :key="s.label" class="mb-4">
        <div class="px-2 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ s.label }}</div>
        <RouterLink
          v-for="it in s.items"
          :key="it.to"
          :to="it.to"
          class="flex items-center gap-2 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-100"
          active-class="bg-brand-50 text-brand-700"
        >
          <component :is="it.icon" class="h-4 w-4" />
          {{ it.label }}
        </RouterLink>
      </div>
    </nav>
  </aside>
</template>
