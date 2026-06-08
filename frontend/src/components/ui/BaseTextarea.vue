<script setup>
defineProps({
  modelValue: String,
  rows: { type: Number, default: 4 },
  placeholder: String,
  error: String,
})
defineEmits(['update:modelValue'])
</script>

<template>
  <div class="w-full">
    <textarea
      :rows="rows"
      :value="modelValue"
      :placeholder="placeholder"
      :class="[
        'block w-full rounded-lg border bg-white px-3 py-2 text-sm shadow-sm transition focus:outline-none focus:ring-2 focus:ring-brand-500',
        error ? 'border-rose-400' : 'border-slate-300',
      ]"
      @input="$emit('update:modelValue', $event.target.value)"
    />
    <p v-if="error" class="mt-1 text-xs text-rose-600">{{ error }}</p>
  </div>
</template>
