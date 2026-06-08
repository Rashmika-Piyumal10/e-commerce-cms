<script setup>
defineProps({ section: { type: Object, required: true } })

const fmt = (c) => `Rs ${(c / 100).toFixed(2)}`
</script>

<template>
  <section>
    <h2 v-if="section.settings?.heading" class="mb-6 text-2xl font-semibold">{{ section.settings.heading }}</h2>
    <div
      :class="[
        'grid gap-6',
        section.settings?.columns === 2 ? 'grid-cols-1 sm:grid-cols-2' :
        section.settings?.columns === 3 ? 'grid-cols-2 sm:grid-cols-3' :
        section.settings?.columns === 5 ? 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5' :
        section.settings?.columns === 6 ? 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6' :
        'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4',
      ]"
    >
      <div v-for="p in section.context?.products || []" :key="p.id" class="space-y-2">
        <img v-if="p.image" :src="p.image" :alt="p.title" class="aspect-square w-full rounded-lg object-cover" />
        <div v-else class="aspect-square w-full rounded-lg bg-slate-100" />
        <div class="text-sm font-medium">{{ p.title }}</div>
        <div v-if="section.settings?.show_price !== false" class="text-sm text-slate-500">{{ fmt(p.price_cents) }}</div>
      </div>
      <div v-if="!section.context?.products?.length" class="col-span-full rounded-lg border border-dashed border-slate-300 p-8 text-center text-slate-400">
        Bind this section to a collection in the builder.
      </div>
    </div>
  </section>
</template>
