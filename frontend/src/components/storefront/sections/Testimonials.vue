<script setup>
defineProps({ section: { type: Object, required: true } })
</script>

<template>
  <section>
    <h2 v-if="section.settings?.heading" class="mb-6 text-center text-2xl font-semibold">{{ section.settings.heading }}</h2>
    <div class="grid gap-6 md:grid-cols-3">
      <blockquote v-for="(b, i) in section.blocks || []" :key="i" class="rounded-xl border border-slate-200 p-5">
        <p class="text-slate-700">"{{ b.quote }}"</p>
        <footer class="mt-3 text-sm font-medium text-slate-500">— {{ b.author }}</footer>
      </blockquote>
    </div>
  </section>
</template>
