<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Sparkles } from 'lucide-vue-next'
import { useProductsStore } from '../../../stores/products'
import BaseTable from '../../../components/ui/BaseTable.vue'
import BaseButton from '../../../components/ui/BaseButton.vue'
import BaseInput from '../../../components/ui/BaseInput.vue'
import BaseBadge from '../../../components/ui/BaseBadge.vue'
import BaseEmptyState from '../../../components/ui/BaseEmptyState.vue'
import SampleProductsModal from '../../../components/catalog/SampleProductsModal.vue'

const products = useProductsStore()
const router = useRouter()
const showSample = ref(false)

onMounted(() => products.fetchList())

const cols = [
  { key: 'title', label: 'Title' },
  { key: 'status', label: 'Status' },
  { key: 'price', label: 'Price' },
  { key: 'inventory', label: 'Stock' },
]

const fmt = (cents) => `Rs ${(cents / 100).toFixed(2)}`

function onSampleCreated() {
  products.fetchList()
}
</script>

<template>
  <div>
    <div class="mb-6 flex items-center justify-between">
      <h1 class="text-2xl font-semibold text-slate-900">Products</h1>
      <div class="flex items-center gap-2">
        <BaseButton variant="outline" @click="showSample = true">
          <Sparkles class="h-4 w-4 text-brand-600" />
          Generate samples with AI
        </BaseButton>
        <BaseButton @click="router.push('/admin/products/new')">+ New product</BaseButton>
      </div>
    </div>
    <div class="mb-4 flex gap-2">
      <BaseInput v-model="products.filters.q" placeholder="Search…" class="max-w-sm" @keyup.enter="products.fetchList()" />
    </div>
    <BaseEmptyState
      v-if="!products.loading && !products.list.length"
      title="No products yet"
      description="Create your first product, or seed your catalog with AI."
      cta-label="Create product"
      @cta="router.push('/admin/products/new')"
    />
    <BaseTable v-else :columns="cols" :rows="products.list" :loading="products.loading">
      <template #cell-title="{ row }">
        <router-link :to="`/admin/products/${row.id}`" class="font-medium text-slate-900 hover:text-brand-600">{{ row.title }}</router-link>
      </template>
      <template #cell-status="{ row }">
        <BaseBadge :kind="row.status === 'active' ? 'green' : row.status === 'archived' ? 'slate' : 'yellow'">{{ row.status }}</BaseBadge>
      </template>
      <template #cell-price="{ row }">{{ fmt(row.price_cents) }}</template>
      <template #cell-inventory="{ row }">{{ row.inventory_quantity }}</template>
    </BaseTable>

    <SampleProductsModal :open="showSample" @close="showSample = false" @created="onSampleCreated" />
  </div>
</template>
