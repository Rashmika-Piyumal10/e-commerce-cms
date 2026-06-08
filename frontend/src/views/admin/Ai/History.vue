<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../../../composables/useApi'
import BaseTable from '../../../components/ui/BaseTable.vue'
import BaseBadge from '../../../components/ui/BaseBadge.vue'

const items = ref([])
const cols = [
  { key: 'kind', label: 'Kind' },
  { key: 'status', label: 'Status' },
  { key: 'output_tokens', label: 'Output tokens' },
  { key: 'created_at', label: 'Created' },
]

onMounted(async () => {
  const { data } = await api.get('/api/admin/ai/generations')
  items.value = data.data
})
</script>

<template>
  <div>
    <h1 class="mb-6 text-2xl font-semibold text-slate-900">AI generations</h1>
    <BaseTable :columns="cols" :rows="items">
      <template #cell-status="{ row }">
        <BaseBadge :kind="row.status === 'completed' ? 'green' : row.status === 'failed' ? 'red' : 'yellow'">{{ row.status }}</BaseBadge>
      </template>
    </BaseTable>
  </div>
</template>
