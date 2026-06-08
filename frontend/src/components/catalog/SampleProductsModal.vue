<script setup>
import { ref, watch } from 'vue'
import { Sparkles } from 'lucide-vue-next'
import BaseModal from '../ui/BaseModal.vue'
import BaseButton from '../ui/BaseButton.vue'
import BaseInput from '../ui/BaseInput.vue'
import BaseSelect from '../ui/BaseSelect.vue'
import FormField from '../forms/FormField.vue'
import { api } from '../../composables/useApi'
import { useAiStream } from '../../composables/useAiStream'
import { useStoreStore } from '../../stores/store'
import { useToast } from '../../composables/useToast'

const props = defineProps({ open: Boolean })
const emit = defineEmits(['close', 'created'])

const storeStore = useStoreStore()
const toast = useToast()
const stream = useAiStream()

const niche = ref('Sri Lankan specialty coffee')
const count = ref(5)
const status = ref('draft')
const phase = ref('idle') // idle | generating | creating | done | error
const createdCount = ref(0)
const failed = ref(0)

const countOptions = [3, 4, 5, 6, 7, 8].map((n) => ({ value: n, label: String(n) }))
const statusOptions = [
  { value: 'draft', label: 'Draft (review before publishing)' },
  { value: 'active', label: 'Active (live immediately)' },
]

async function go() {
  phase.value = 'generating'
  createdCount.value = 0
  failed.value = 0

  try {
    const { data } = await api.post('/api/admin/ai/generate', {
      kind: 'sample_products',
      input: { niche: niche.value, count: count.value, currency: storeStore.current?.currency || 'LKR' },
    })
    await stream.start(data.generation_id)
  } catch (e) {
    phase.value = 'error'
    toast.error(e.response?.data?.message || 'AI generation failed')
    return
  }

  let items = []
  try {
    items = JSON.parse(stream.text.value)
    if (!Array.isArray(items)) throw new Error('expected array')
  } catch {
    phase.value = 'error'
    toast.error('Couldn\'t parse AI response as a product array')
    return
  }

  phase.value = 'creating'
  for (const it of items) {
    try {
      await api.post('/api/admin/products', {
        title: it.title,
        description: it.description,
        vendor: it.vendor,
        status: status.value,
        price_cents: Number.isFinite(it.price_cents) ? it.price_cents : 0,
        compare_at_price_cents: it.compare_at_price_cents ?? null,
        inventory_quantity: Number.isFinite(it.inventory_quantity) ? it.inventory_quantity : 10,
        sku: it.sku || null,
        seo_title: it.seo_title || null,
        seo_description: it.seo_description || null,
      })
      createdCount.value++
    } catch (e) {
      failed.value++
    }
  }

  phase.value = 'done'
  toast.success(`Created ${createdCount.value} product${createdCount.value === 1 ? '' : 's'}`)
  emit('created')
}

function reset() {
  phase.value = 'idle'
  createdCount.value = 0
  failed.value = 0
  stream.text.value = ''
}

watch(() => props.open, (v) => { if (v) reset() })
</script>

<template>
  <BaseModal :open="open" title="Generate sample products with AI" @close="$emit('close')">
    <div v-if="phase === 'idle'" class="space-y-4">
      <p class="text-sm text-slate-500">
        Describe your store's niche and how many products to seed. AI will generate complete drafts — title,
        description, vendor, price, SKU, SEO.
      </p>
      <FormField label="Store niche">
        <BaseInput v-model="niche" placeholder="e.g. handmade leather goods" />
      </FormField>
      <div class="grid grid-cols-2 gap-3">
        <FormField label="How many?">
          <BaseSelect v-model.number="count" :options="countOptions" />
        </FormField>
        <FormField label="Initial status">
          <BaseSelect v-model="status" :options="statusOptions" />
        </FormField>
      </div>
    </div>

    <div v-else-if="phase === 'generating'" class="space-y-3">
      <div class="flex items-center gap-2 text-sm text-brand-700">
        <Sparkles class="h-4 w-4 animate-pulse" />
        AI is generating {{ count }} products…
      </div>
      <pre class="max-h-60 overflow-y-auto rounded border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 whitespace-pre-wrap">{{ stream.text.value }}</pre>
    </div>

    <div v-else-if="phase === 'creating'" class="space-y-2 text-sm">
      <div class="flex items-center gap-2 text-brand-700">
        <Sparkles class="h-4 w-4 animate-pulse" />
        Saving products… ({{ createdCount }} done, {{ failed }} failed)
      </div>
    </div>

    <div v-else-if="phase === 'done'" class="space-y-2 text-sm">
      <p class="font-medium text-emerald-700">Done — created {{ createdCount }} products.</p>
      <p v-if="failed" class="text-rose-600">{{ failed }} failed to save (likely validation errors).</p>
    </div>

    <div v-else-if="phase === 'error'" class="text-sm text-rose-600">
      Something went wrong. Try a clearer niche or a smaller count.
    </div>

    <template #footer>
      <div class="flex justify-end gap-2">
        <BaseButton variant="ghost" @click="$emit('close')">
          {{ phase === 'done' ? 'Close' : 'Cancel' }}
        </BaseButton>
        <BaseButton
          v-if="phase === 'idle' || phase === 'error'"
          :loading="stream.isStreaming.value"
          @click="go"
        >Generate</BaseButton>
        <BaseButton v-else-if="phase === 'done'" @click="reset">Generate more</BaseButton>
      </div>
    </template>
  </BaseModal>
</template>
