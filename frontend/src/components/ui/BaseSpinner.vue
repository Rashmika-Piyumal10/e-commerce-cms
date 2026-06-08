<script setup>
defineProps({ size: { type: String, default: 'md' } })
</script>

<template>
  <span
    :class="[
      'inline-block animate-spin rounded-full border-2 border-slate-300 border-t-brand-600',
      size === 'sm' ? 'h-4 w-4' : size === 'lg' ? 'h-8 w-8' : 'h-5 w-5',
    ]"
  />
</template>
