<script setup>
import { useToastStore } from '../../stores/toast'
const store = useToastStore()
</script>

<template>
  <div class="pointer-events-none fixed right-4 top-4 z-50 flex flex-col gap-2">
    <div
      v-for="t in store.toasts"
      :key="t.id"
      :class="[
        'pointer-events-auto min-w-[240px] rounded-lg px-4 py-3 text-sm shadow-md',
        t.kind === 'success' && 'bg-emerald-600 text-white',
        t.kind === 'error' && 'bg-rose-600 text-white',
        t.kind === 'info' && 'bg-slate-800 text-white',
      ]"
    >
      {{ t.message }}
    </div>
  </div>
</template>
