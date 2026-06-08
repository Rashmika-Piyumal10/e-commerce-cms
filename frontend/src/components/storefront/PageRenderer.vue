<script setup>
import SectionRenderer from './SectionRenderer.vue'
defineProps({ page: { type: Object, required: true } })
</script>

<template>
  <div class="space-y-12">
    <SectionRenderer v-for="s in page.sections" :key="s.id" :section="s" />
  </div>
</template>
