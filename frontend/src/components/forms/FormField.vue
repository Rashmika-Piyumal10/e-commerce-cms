<script setup>
defineProps({ label: String, hint: String, error: String, required: Boolean })
</script>

<template>
  <label class="block">
    <span v-if="label" class="mb-1 block text-sm font-medium text-slate-700">
      {{ label }}<span v-if="required" class="text-rose-500"> *</span>
    </span>
    <slot />
    <p v-if="hint && !error" class="mt-1 text-xs text-slate-500">{{ hint }}</p>
    <p v-if="error" class="mt-1 text-xs text-rose-600">{{ error }}</p>
  </label>
</template>
