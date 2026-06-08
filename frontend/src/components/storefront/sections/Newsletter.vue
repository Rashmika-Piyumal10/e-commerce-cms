<script setup>
defineProps({ section: { type: Object, required: true } })
</script>

<template>
  <section class="rounded-xl bg-slate-50 p-10 text-center">
    <h2 class="text-2xl font-semibold">{{ section.settings?.heading }}</h2>
    <p class="mt-2 text-slate-600">{{ section.settings?.subheading }}</p>
    <form class="mx-auto mt-5 flex max-w-md gap-2" @submit.prevent>
      <input type="email" :placeholder="section.settings?.placeholder" class="flex-1 rounded-lg border border-slate-300 px-3 py-2" />
      <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">{{ section.settings?.cta_label }}</button>
    </form>
  </section>
</template>
