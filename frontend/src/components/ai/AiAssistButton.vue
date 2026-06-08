<script setup>
import { ref, watch } from 'vue'
import { Sparkles } from 'lucide-vue-next'
import { api } from '../../composables/useApi'
import { useAiStream } from '../../composables/useAiStream'
import { useToast } from '../../composables/useToast'

const props = defineProps({
  kind: { type: String, required: true },
  input: { type: Object, default: () => ({}) },
  modelValue: { type: String, default: '' },
  label: { type: String, default: 'Generate with AI' },
})
const emit = defineEmits(['update:modelValue'])

const stream = useAiStream()
const open = ref(false)
const toast = useToast()

watch(() => stream.text.value, (v) => {
  emit('update:modelValue', v)
})

async function go() {
  try {
    const { data } = await api.post('/api/admin/ai/generate', { kind: props.kind, input: props.input })
    open.value = true
    await stream.start(data.generation_id)
  } catch (e) {
    toast.error(e.response?.data?.message || 'AI request failed')
  }
}

function done() {
  open.value = false
  toast.success('AI generation complete')
}

watch(() => stream.isStreaming.value, (v, prev) => {
  if (prev && !v) done()
})
</script>

<template>
  <div class="flex items-start gap-2">
    <button
      type="button"
      class="inline-flex items-center gap-1.5 rounded-md border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700 hover:bg-brand-100"
      :disabled="stream.isStreaming.value"
      @click="go"
    >
      <Sparkles class="h-3.5 w-3.5" />
      {{ stream.isStreaming.value ? 'Streaming…' : label }}
    </button>
    <span v-if="stream.usage.value" class="text-xs text-slate-400">
      {{ stream.usage.value.input_tokens }}/{{ stream.usage.value.output_tokens }} tokens
    </span>
  </div>
</template>
