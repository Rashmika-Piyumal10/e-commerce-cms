<script setup>
defineProps({ section: { type: Object, required: true } })
</script>

<template>
  <section v-html="section.settings?.html" />
</template>
