<script setup>
defineProps({ section: { type: Object, required: true } })
</script>

<template>
  <section>
    <h2 v-if="section.settings?.heading" class="mb-6 text-2xl font-semibold">{{ section.settings.heading }}</h2>
    <details v-for="(b, i) in section.blocks || []" :key="i" class="group border-b border-slate-200 py-3">
      <summary class="cursor-pointer font-medium">{{ b.question }}</summary>
      <p class="mt-2 text-slate-600">{{ b.answer }}</p>
    </details>
  </section>
</template>
