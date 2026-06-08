<script setup>
defineProps({
  columns: { type: Array, required: true },
  rows: { type: Array, default: () => [] },
  loading: Boolean,
})
</script>

<template>
  <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
    <table class="min-w-full divide-y divide-slate-200">
      <thead class="bg-slate-50">
        <tr>
          <th v-for="c in columns" :key="c.key" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ c.label }}</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100 bg-white">
        <tr v-if="loading">
          <td :colspan="columns.length" class="px-4 py-6 text-center text-slate-400"><BaseSpinner /></td>
        </tr>
        <tr v-else-if="!rows.length">
          <td :colspan="columns.length" class="px-4 py-10 text-center text-slate-400">No data.</td>
        </tr>
        <tr v-for="row in rows" :key="row.id" class="hover:bg-slate-50">
          <td v-for="c in columns" :key="c.key" class="px-4 py-3 text-sm text-slate-700">
            <slot :name="`cell-${c.key}`" :row="row">{{ row[c.key] }}</slot>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script>
import BaseSpinner from './BaseSpinner.vue'
export default { components: { BaseSpinner } }
</script>
