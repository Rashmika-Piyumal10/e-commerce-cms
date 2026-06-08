<script setup>
import BaseTextarea from '../../ui/BaseTextarea.vue'
import BaseSelect from '../../ui/BaseSelect.vue'
import FormField from '../../forms/FormField.vue'

defineProps({ section: { type: Object, required: true } })

const widths = ['narrow', 'medium', 'wide', 'full'].map((v) => ({ value: v, label: v }))
const aligns = ['left', 'center', 'right'].map((v) => ({ value: v, label: v }))
</script>

<template>
  <div class="space-y-4">
    <FormField label="Content (HTML)">
      <BaseTextarea v-model="section.settings.content" :rows="10" />
    </FormField>
    <div class="grid grid-cols-2 gap-3">
      <FormField label="Max width"><BaseSelect v-model="section.settings.max_width" :options="widths" /></FormField>
      <FormField label="Alignment"><BaseSelect v-model="section.settings.alignment" :options="aligns" /></FormField>
    </div>
  </div>
</template>
