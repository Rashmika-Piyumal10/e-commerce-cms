<script setup>
import BaseInput from '../../ui/BaseInput.vue'
import BaseTextarea from '../../ui/BaseTextarea.vue'
import FormField from '../../forms/FormField.vue'

defineProps({ section: { type: Object, required: true } })

function keys(obj) {
  return Object.keys(obj || {})
}
</script>

<template>
  <div class="space-y-3">
    <FormField v-for="k in keys(section.settings)" :key="k" :label="k.replace(/_/g, ' ')">
      <BaseTextarea v-if="typeof section.settings[k] === 'string' && section.settings[k].length > 60" v-model="section.settings[k]" :rows="3" />
      <BaseInput v-else v-model="section.settings[k]" :type="typeof section.settings[k] === 'number' ? 'number' : 'text'" />
    </FormField>
  </div>
</template>
