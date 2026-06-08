<script setup>
defineProps({ title: String, description: String, ctaLabel: String })
defineEmits(['cta'])
</script>

<template>
  <div class="rounded-xl border border-dashed border-slate-300 bg-white p-12 text-center">
    <h3 class="text-lg font-semibold text-slate-900">{{ title }}</h3>
    <p v-if="description" class="mt-2 text-sm text-slate-500">{{ description }}</p>
    <button v-if="ctaLabel" class="mt-4 inline-flex rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700" @click="$emit('cta')">
      {{ ctaLabel }}
    </button>
  </div>
</template>
