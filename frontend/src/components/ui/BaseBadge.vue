<script setup>
defineProps({ kind: { type: String, default: 'slate' } })
</script>

<template>
  <span
    :class="[
      'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
      kind === 'green' && 'bg-emerald-100 text-emerald-700',
      kind === 'red' && 'bg-rose-100 text-rose-700',
      kind === 'yellow' && 'bg-amber-100 text-amber-700',
      kind === 'blue' && 'bg-sky-100 text-sky-700',
      kind === 'slate' && 'bg-slate-100 text-slate-700',
    ]"
  ><slot /></span>
</template>
