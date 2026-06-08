<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../../../composables/useApi'
import BaseTable from '../../../components/ui/BaseTable.vue'
import BaseBadge from '../../../components/ui/BaseBadge.vue'

const orders = ref([])
const cols = [
  { key: 'number', label: 'Number' },
  { key: 'email', label: 'Customer' },
  { key: 'total', label: 'Total' },
  { key: 'status', label: 'Status' },
]

const fmt = (cents) => `Rs ${(cents / 100).toFixed(2)}`

onMounted(async () => {
  const { data } = await api.get('/api/admin/orders')
  orders.value = data.data
})
</script>

<template>
  <div>
    <h1 class="mb-6 text-2xl font-semibold text-slate-900">Orders</h1>
    <BaseTable :columns="cols" :rows="orders">
      <template #cell-number="{ row }">
        <router-link :to="`/admin/orders/${row.id}`" class="font-medium hover:text-brand-600">#{{ row.number }}</router-link>
      </template>
      <template #cell-total="{ row }">{{ fmt(row.total_cents) }}</template>
      <template #cell-status="{ row }">
        <BaseBadge :kind="row.status === 'paid' ? 'green' : 'yellow'">{{ row.status }}</BaseBadge>
      </template>
    </BaseTable>
  </div>
</template>
