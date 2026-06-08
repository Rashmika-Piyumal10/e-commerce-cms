<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { Sparkles } from 'lucide-vue-next'
import BaseCard from '../../../components/ui/BaseCard.vue'
import BaseButton from '../../../components/ui/BaseButton.vue'
import BaseInput from '../../../components/ui/BaseInput.vue'
import BaseTextarea from '../../../components/ui/BaseTextarea.vue'
import BaseSelect from '../../../components/ui/BaseSelect.vue'
import FormField from '../../../components/forms/FormField.vue'
import AiAssistButton from '../../../components/ai/AiAssistButton.vue'
import ProductImagesEditor from '../../../components/catalog/ProductImagesEditor.vue'
import { useProductsStore } from '../../../stores/products'
import { useStoreStore } from '../../../stores/store'
import { useToast } from '../../../composables/useToast'
import { api } from '../../../composables/useApi'
import { useAiStream } from '../../../composables/useAiStream'

const router = useRouter()
const products = useProductsStore()
const storeStore = useStoreStore()
const toast = useToast()

const state = ref({
  title: '',
  description: '',
  vendor: '',
  status: 'draft',
  price_cents: 0,
  compare_at_price_cents: null,
  cost_cents: null,
  sku: '',
  barcode: '',
  inventory_quantity: 0,
  weight_grams: null,
  seo_title: '',
  seo_description: '',
  images: [],
})

const loading = ref(false)
const errors = ref({})

const statusOptions = [
  { value: 'draft', label: 'Draft' },
  { value: 'active', label: 'Active' },
  { value: 'archived', label: 'Archived' },
]

const hint = ref('')
const draft = useAiStream()

async function aiDraft() {
  if (!hint.value.trim()) {
    toast.error('Type a short brief first (e.g. "Hand-woven cotton tote bag")')
    return
  }
  try {
    const { data } = await api.post('/api/admin/ai/generate', {
      kind: 'product_draft',
      input: { hint: hint.value, currency: storeStore.current?.currency || 'LKR' },
    })
    await draft.start(data.generation_id)
    applyDraft(draft.text.value)
  } catch (e) {
    toast.error(e.response?.data?.message || 'AI request failed')
  }
}

function applyDraft(text) {
  if (!text) return
  try {
    const j = JSON.parse(text)
    Object.assign(state.value, {
      title: j.title ?? state.value.title,
      description: j.description ?? state.value.description,
      vendor: j.vendor ?? state.value.vendor,
      price_cents: Number.isFinite(j.price_cents) ? j.price_cents : state.value.price_cents,
      compare_at_price_cents: j.compare_at_price_cents ?? state.value.compare_at_price_cents,
      inventory_quantity: Number.isFinite(j.inventory_quantity) ? j.inventory_quantity : state.value.inventory_quantity,
      sku: j.sku ?? state.value.sku,
      weight_grams: j.weight_grams ?? state.value.weight_grams,
      seo_title: j.seo_title ?? state.value.seo_title,
      seo_description: j.seo_description ?? state.value.seo_description,
    })
    toast.success('AI draft applied — review and save')
  } catch {
    toast.error('Couldn\'t parse the AI response as JSON')
  }
}

const aiInput = computed(() => ({
  title: state.value.title,
  vendor: state.value.vendor,
  tone: 'warm, conversion-focused',
}))

const seoInput = computed(() => ({
  title: state.value.title,
  description: state.value.description,
  type: 'product',
}))

function applySeoJson(text) {
  try {
    const j = JSON.parse(text)
    if (j.title) state.value.seo_title = j.title
    if (j.description) state.value.seo_description = j.description
  } catch {
    state.value.seo_title = text
  }
}

async function save() {
  loading.value = true
  errors.value = {}
  try {
    const payload = {
      ...state.value,
      images: state.value.images.map((i) => ({ url: i.url, alt_text: i.alt_text })),
    }
    const p = await products.create(payload)
    toast.success('Product created')
    router.push(`/admin/products/${p.id}`)
  } catch (e) {
    if (e.response?.status === 422) errors.value = e.response.data.errors || {}
    toast.error(e.response?.data?.message || 'Failed to save')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="max-w-3xl">
    <h1 class="mb-6 text-2xl font-semibold text-slate-900">New product</h1>

    <BaseCard class="mb-4">
      <template #header>
        <div class="flex items-center gap-2">
          <Sparkles class="h-4 w-4 text-brand-600" />
          <h2 class="text-base font-semibold">Draft with AI</h2>
        </div>
      </template>
      <div class="space-y-3">
        <p class="text-sm text-slate-500">
          Describe the product in a sentence and AI will fill out the form below. You can still edit anything afterwards.
        </p>
        <div class="flex gap-2">
          <BaseInput v-model="hint" placeholder='e.g. "Hand-woven cotton tote bag, 14L"' :disabled="draft.isStreaming.value" />
          <BaseButton variant="primary" :loading="draft.isStreaming.value" @click="aiDraft">
            {{ draft.isStreaming.value ? 'Drafting…' : 'Generate' }}
          </BaseButton>
        </div>
        <div v-if="draft.isStreaming.value || draft.text.value" class="rounded border border-slate-200 bg-slate-50 p-2 text-xs text-slate-500">
          <span class="text-slate-400">Raw AI output (debug):</span>
          <pre class="mt-1 max-h-40 overflow-y-auto whitespace-pre-wrap text-slate-600">{{ draft.text.value }}</pre>
        </div>
      </div>
    </BaseCard>

    <form class="space-y-4" @submit.prevent="save">
      <BaseCard>
        <template #header><h2 class="text-base font-semibold">Basics</h2></template>
        <div class="space-y-4">
          <FormField label="Title" required :error="errors.title?.[0]">
            <BaseInput v-model="state.title" />
          </FormField>
          <FormField label="Description" :error="errors.description?.[0]">
            <div class="space-y-2">
              <AiAssistButton kind="product_copy" :input="aiInput" v-model="state.description" />
              <BaseTextarea v-model="state.description" :rows="8" />
            </div>
          </FormField>
          <div class="grid grid-cols-2 gap-4">
            <FormField label="Vendor"><BaseInput v-model="state.vendor" /></FormField>
            <FormField label="Status">
              <BaseSelect v-model="state.status" :options="statusOptions" />
            </FormField>
          </div>
        </div>
      </BaseCard>

      <BaseCard>
        <template #header><h2 class="text-base font-semibold">Pricing & inventory</h2></template>
        <div class="grid grid-cols-3 gap-4">
          <FormField label="Price (cents)" required :error="errors.price_cents?.[0]">
            <BaseInput v-model.number="state.price_cents" type="number" />
          </FormField>
          <FormField label="Compare at">
            <BaseInput v-model.number="state.compare_at_price_cents" type="number" />
          </FormField>
          <FormField label="Cost">
            <BaseInput v-model.number="state.cost_cents" type="number" />
          </FormField>
          <FormField label="SKU"><BaseInput v-model="state.sku" /></FormField>
          <FormField label="Barcode"><BaseInput v-model="state.barcode" /></FormField>
          <FormField label="Inventory">
            <BaseInput v-model.number="state.inventory_quantity" type="number" />
          </FormField>
        </div>
      </BaseCard>

      <BaseCard>
        <template #header><h2 class="text-base font-semibold">Images</h2></template>
        <ProductImagesEditor v-model="state.images" />
      </BaseCard>

      <BaseCard>
        <template #header><h2 class="text-base font-semibold">SEO</h2></template>
        <div class="space-y-4">
          <AiAssistButton kind="seo_meta" :input="seoInput" :model-value="''" @update:model-value="applySeoJson" label="Generate SEO with AI" />
          <FormField label="SEO Title"><BaseInput v-model="state.seo_title" /></FormField>
          <FormField label="SEO Description"><BaseTextarea v-model="state.seo_description" :rows="3" /></FormField>
        </div>
      </BaseCard>

      <div class="flex justify-end gap-2">
        <BaseButton variant="ghost" type="button" @click="router.back()">Cancel</BaseButton>
        <BaseButton type="submit" :loading="loading">Save product</BaseButton>
      </div>
    </form>
  </div>
</template>
