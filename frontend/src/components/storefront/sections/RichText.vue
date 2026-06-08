<script setup>
defineProps({ section: { type: Object, required: true } })
</script>

<template>
  <section
    class="prose mx-auto"
    :class="section.settings?.alignment === 'center' ? 'text-center' : section.settings?.alignment === 'right' ? 'text-right' : ''"
    v-html="section.settings?.content"
  />
</template>
