<script setup>
defineProps({ section: { type: Object, required: true } })
</script>

<template>
  <section
    class="rounded-xl px-6 py-16 text-center"
    :style="{
      backgroundColor: 'var(--color-primary)',
      color: 'white',
      backgroundImage: section.settings?.image_url ? `linear-gradient(rgba(0,0,0,${(section.settings?.overlay_opacity || 0) / 100}), rgba(0,0,0,${(section.settings?.overlay_opacity || 0) / 100})), url(${section.settings.image_url})` : '',
      backgroundSize: 'cover',
      backgroundPosition: 'center',
    }"
  >
    <h1 class="text-3xl font-bold sm:text-5xl">{{ section.settings?.heading }}</h1>
    <p v-if="section.settings?.subheading" class="mt-4 text-lg opacity-90">{{ section.settings.subheading }}</p>
    <a
      v-if="section.settings?.cta_label"
      :href="section.settings?.cta_url || section.settings?.cta_link || '#'"
      class="mt-8 inline-block rounded-lg bg-white px-6 py-3 font-medium text-slate-900 hover:bg-slate-100"
    >{{ section.settings.cta_label }}</a>
  </section>
</template>
