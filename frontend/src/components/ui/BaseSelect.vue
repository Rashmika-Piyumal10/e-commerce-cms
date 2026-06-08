<script setup>
defineProps({
  modelValue: [String, Number, null],
  options: { type: Array, default: () => [] },
  placeholder: String,
})
defineEmits(['update:modelValue'])
</script>

<template>
  <select
    :value="modelValue"
    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-500"
    @change="$emit('update:modelValue', $event.target.value)"
  >
    <option v-if="placeholder" value="">{{ placeholder }}</option>
    <option v-for="opt in options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
  </select>
</template>
