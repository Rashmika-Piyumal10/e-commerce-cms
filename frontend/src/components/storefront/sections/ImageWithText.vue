<script setup>
defineProps({ section: { type: Object, required: true } })
</script>

<template>
  <section
    class="grid items-center gap-8 md:grid-cols-2"
    :class="section.settings?.image_side === 'right' && 'md:[&>*:first-child]:order-2'"
  >
    <img v-if="section.settings?.image_url" :src="section.settings.image_url" class="w-full rounded-xl object-cover" />
    <div v-else class="aspect-video w-full rounded-xl bg-slate-100" />
    <div>
      <h2 class="mb-3 text-2xl font-semibold">{{ section.settings?.heading }}</h2>
      <p class="text-slate-600">{{ section.settings?.body }}</p>
      <a v-if="section.settings?.cta_label" :href="section.settings.cta_url || '#'" class="mt-4 inline-block rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">{{ section.settings.cta_label }}</a>
    </div>
  </section>
</template>
