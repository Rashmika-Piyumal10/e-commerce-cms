<script setup>
import { useStoreStore } from '../../stores/store'
import BaseCard from '../../components/ui/BaseCard.vue'
const store = useStoreStore()
</script>

<template>
  <div class="max-w-2xl">
    <h1 class="mb-6 text-2xl font-semibold text-slate-900">Settings</h1>
    <BaseCard>
      <div class="space-y-2 text-sm">
        <div><span class="text-slate-500">Store name:</span> <strong>{{ store.current?.name }}</strong></div>
        <div><span class="text-slate-500">Slug:</span> <code>{{ store.current?.slug }}</code></div>
        <div><span class="text-slate-500">Plan:</span> {{ store.current?.plan_code }}</div>
      </div>
    </BaseCard>
  </div>
</template>
