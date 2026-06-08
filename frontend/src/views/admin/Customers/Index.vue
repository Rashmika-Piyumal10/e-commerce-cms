<script setup>
import { onMounted, ref, watch } from 'vue'
import { api } from '../../../composables/useApi'
import { useDebouncedFn } from '../../../composables/useDebounce'
import BaseTable from '../../../components/ui/BaseTable.vue'
import BaseInput from '../../../components/ui/BaseInput.vue'
import BaseBadge from '../../../components/ui/BaseBadge.vue'
import BaseEmptyState from '../../../components/ui/BaseEmptyState.vue'

const list = ref([])
const meta = ref(null)
const loading = ref(false)
const search = ref('')

const cols = [
  { key: 'name', label: 'Name' },
  { key: 'email', label: 'Email' },
  { key: 'phone', label: 'Phone' },
  { key: 'orders', label: 'Orders' },
  { key: 'spent', label: 'Spent' },
  { key: 'marketing', label: 'Marketing' },
  { key: 'created', label: 'Joined' },
]

async function load(page = 1) {
  loading.value = true
  try {
    const { data } = await api.get('/api/admin/customers', {
      params: { page, q: search.value || undefined },
    })
    list.value = data.data
    meta.value = data.meta
  } finally {
    loading.value = false
  }
}

const debouncedSearch = useDebouncedFn(() => load(1), 300)

watch(search, debouncedSearch)
onMounted(() => load())

function pretty(date) {
  if (!date) return '—'
  return new Date(date).toLocaleDateString()
}
</script>

<template>
  <div>
    <div class="mb-6 flex items-center justify-between">
      <h1 class="text-2xl font-semibold text-slate-900">Customers</h1>
      <span v-if="meta" class="text-sm text-slate-500">{{ meta.total }} total</span>
    </div>

    <div class="mb-4">
      <BaseInput v-model="search" placeholder="Search by name, email, or phone…" class="max-w-sm" />
    </div>

    <BaseEmptyState
      v-if="!loading && !list.length && !search"
      title="No customers yet"
      description="Customers appear here automatically once they place an order."
    />
    <BaseEmptyState
      v-else-if="!loading && !list.length"
      title="No matches"
      :description="`No customers match “${search}”.`"
    />
    <BaseTable v-else :columns="cols" :rows="list" :loading="loading">
      <template #cell-name="{ row }">
        <router-link :to="`/admin/customers/${row.id}`" class="font-medium text-slate-900 hover:text-brand-600">
          {{ row.full_name || '(no name)' }}
        </router-link>
      </template>
      <template #cell-email="{ row }">
        <a :href="`mailto:${row.email}`" class="text-slate-600 hover:text-brand-600">{{ row.email }}</a>
      </template>
      <template #cell-phone="{ row }">{{ row.phone || '—' }}</template>
      <template #cell-orders="{ row }">{{ row.orders_count }}</template>
      <template #cell-spent="{ row }">{{ row.total_spent_formatted }}</template>
      <template #cell-marketing="{ row }">
        <BaseBadge :kind="row.accepts_marketing ? 'green' : 'slate'">
          {{ row.accepts_marketing ? 'Subscribed' : 'No' }}
        </BaseBadge>
      </template>
      <template #cell-created="{ row }">{{ pretty(row.created_at) }}</template>
    </BaseTable>

    <div v-if="meta && meta.last_page > 1" class="mt-4 flex items-center justify-center gap-2">
      <button
        v-for="p in meta.last_page"
        :key="p"
        class="rounded px-3 py-1 text-sm"
        :class="meta.current_page === p ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
        @click="load(p)"
      >{{ p }}</button>
    </div>
  </div>
</template>
