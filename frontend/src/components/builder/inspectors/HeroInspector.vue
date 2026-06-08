<script setup>
import BaseInput from '../../ui/BaseInput.vue'
import BaseTextarea from '../../ui/BaseTextarea.vue'
import BaseSelect from '../../ui/BaseSelect.vue'
import FormField from '../../forms/FormField.vue'
import AiAssistButton from '../../ai/AiAssistButton.vue'
import { computed } from 'vue'
import { useStoreStore } from '../../../stores/store'

const store = useStoreStore()
const props = defineProps({ section: { type: Object, required: true } })

const heroInput = computed(() => ({
  store_name: store.current?.name,
  vibe: props.section.settings?.subheading || 'modern, friendly',
}))

const alignments = [{ value: 'left', label: 'Left' }, { value: 'center', label: 'Center' }, { value: 'right', label: 'Right' }]
const heights = [{ value: 'small', label: 'Small' }, { value: 'medium', label: 'Medium' }, { value: 'large', label: 'Large' }]

function applyAi(text) {
  try {
    const j = JSON.parse(text)
    if (j.heading) props.section.settings.heading = j.heading
    if (j.subheading) props.section.settings.subheading = j.subheading
  } catch {
    props.section.settings.heading = text
  }
}
</script>

<template>
  <div class="space-y-4">
    <AiAssistButton kind="page_hero" :input="heroInput" :model-value="''" @update:model-value="applyAi" label="Generate hero with AI" />
    <FormField label="Heading"><BaseInput v-model="section.settings.heading" /></FormField>
    <FormField label="Subheading"><BaseTextarea v-model="section.settings.subheading" :rows="3" /></FormField>
    <FormField label="Image URL"><BaseInput v-model="section.settings.image_url" placeholder="https://…" /></FormField>
    <FormField label="CTA label"><BaseInput v-model="section.settings.cta_label" /></FormField>
    <FormField label="CTA URL"><BaseInput v-model="section.settings.cta_url" /></FormField>
    <div class="grid grid-cols-2 gap-3">
      <FormField label="Alignment"><BaseSelect v-model="section.settings.alignment" :options="alignments" /></FormField>
      <FormField label="Height"><BaseSelect v-model="section.settings.height" :options="heights" /></FormField>
    </div>
    <FormField label="Overlay opacity (0–80)">
      <input v-model.number="section.settings.overlay_opacity" type="range" min="0" max="80" class="w-full" />
      <span class="text-xs text-slate-500">{{ section.settings.overlay_opacity || 0 }}%</span>
    </FormField>
  </div>
</template>
