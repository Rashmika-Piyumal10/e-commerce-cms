<script setup>
defineProps({ section: { type: Object, required: true } })
</script>

<template>
  <div :style="{ height: (section.settings?.height || 60) + 'px' }" />
</template>
