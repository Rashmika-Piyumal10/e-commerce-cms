<script setup>
import { onMounted, ref, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../../composables/useApi'
import BaseCard from '../../../components/ui/BaseCard.vue'
import BaseButton from '../../../components/ui/BaseButton.vue'
import BaseInput from '../../../components/ui/BaseInput.vue'
import BaseTextarea from '../../../components/ui/BaseTextarea.vue'
import BaseSelect from '../../../components/ui/BaseSelect.vue'
import FormField from '../../../components/forms/FormField.vue'
import AiAssistButton from '../../../components/ai/AiAssistButton.vue'
import ProductImagesEditor from '../../../components/catalog/ProductImagesEditor.vue'
import { useToast } from '../../../composables/useToast'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const product = ref(null)
const loading = ref(false)

const aiInput = computed(() => ({
  title: product.value?.title,
  vendor: product.value?.vendor,
  tone: 'warm',
}))

const seoInput = computed(() => ({
  title: product.value?.title,
  description: product.value?.description,
  type: 'product',
}))

const statusOptions = [
  { value: 'draft', label: 'Draft' },
  { value: 'active', label: 'Active' },
  { value: 'archived', label: 'Archived' },
]

onMounted(async () => {
  const { data } = await api.get(`/api/admin/products/${route.params.id}`)
  product.value = data.data
})

async function save() {
  loading.value = true
  try {
    const payload = {
      ...product.value,
      images: product.value.images.map((i) => ({ url: i.url, alt_text: i.alt_text })),
      collection_ids: product.value.collections?.map((c) => c.id) || [],
    }
    const { data } = await api.put(`/api/admin/products/${route.params.id}`, payload)
    product.value = data.data
    toast.success('Saved')
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed')
  } finally {
    loading.value = false
  }
}

async function destroy() {
  if (!confirm('Delete this product?')) return
  await api.delete(`/api/admin/products/${route.params.id}`)
  router.push('/admin/products')
}

function applySeoJson(text) {
  try {
    const j = JSON.parse(text)
    if (j.title) product.value.seo_title = j.title
    if (j.description) product.value.seo_description = j.description
  } catch {
    product.value.seo_title = text
  }
}
</script>

<template>
  <div v-if="product" class="max-w-3xl">
    <div class="mb-6 flex items-center justify-between">
      <h1 class="text-2xl font-semibold text-slate-900">{{ product.title }}</h1>
      <BaseButton variant="danger" @click="destroy">Delete</BaseButton>
    </div>

    <form class="space-y-4" @submit.prevent="save">
      <BaseCard>
        <template #header><h2 class="text-base font-semibold">Basics</h2></template>
        <div class="space-y-4">
          <FormField label="Title" required>
            <BaseInput v-model="product.title" />
          </FormField>
          <FormField label="Description">
            <div class="space-y-2">
              <AiAssistButton kind="product_copy" :input="aiInput" v-model="product.description" />
              <BaseTextarea v-model="product.description" :rows="8" />
            </div>
          </FormField>
          <div class="grid grid-cols-2 gap-4">
            <FormField label="Vendor"><BaseInput v-model="product.vendor" /></FormField>
            <FormField label="Status">
              <BaseSelect v-model="product.status" :options="statusOptions" />
            </FormField>
          </div>
        </div>
      </BaseCard>

      <BaseCard>
        <template #header><h2 class="text-base font-semibold">Pricing & inventory</h2></template>
        <div class="grid grid-cols-3 gap-4">
          <FormField label="Price (cents)"><BaseInput v-model.number="product.price_cents" type="number" /></FormField>
          <FormField label="Compare at"><BaseInput v-model.number="product.compare_at_price_cents" type="number" /></FormField>
          <FormField label="Cost"><BaseInput v-model.number="product.cost_cents" type="number" /></FormField>
          <FormField label="SKU"><BaseInput v-model="product.sku" /></FormField>
          <FormField label="Barcode"><BaseInput v-model="product.barcode" /></FormField>
          <FormField label="Inventory"><BaseInput v-model.number="product.inventory_quantity" type="number" /></FormField>
        </div>
      </BaseCard>

      <BaseCard>
        <template #header><h2 class="text-base font-semibold">Images</h2></template>
        <ProductImagesEditor v-model="product.images" />
      </BaseCard>

      <BaseCard>
        <template #header><h2 class="text-base font-semibold">SEO</h2></template>
        <div class="space-y-4">
          <AiAssistButton kind="seo_meta" :input="seoInput" :model-value="''" @update:model-value="applySeoJson" label="Generate SEO with AI" />
          <FormField label="SEO Title"><BaseInput v-model="product.seo_title" /></FormField>
          <FormField label="SEO Description"><BaseTextarea v-model="product.seo_description" :rows="3" /></FormField>
        </div>
      </BaseCard>

      <div class="flex justify-end">
        <BaseButton type="submit" :loading="loading">Save product</BaseButton>
      </div>
    </form>
  </div>
</template>
