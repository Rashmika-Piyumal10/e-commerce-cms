<script setup>
import { computed, watch } from 'vue'
import HeroInspector from './inspectors/HeroInspector.vue'
import RichTextInspector from './inspectors/RichTextInspector.vue'
import SimpleInspector from './inspectors/SimpleInspector.vue'
import BaseButton from '../ui/BaseButton.vue'
import { useBuilderStore } from '../../stores/builder'
import { useDebouncedFn } from '../../composables/useDebounce'

const props = defineProps({ section: { type: Object, required: true } })
const builder = useBuilderStore()

const componentMap = {
  hero: HeroInspector,
  rich_text: RichTextInspector,
}
const component = computed(() => componentMap[props.section.type] || SimpleInspector)

const debouncedSave = useDebouncedFn(() => builder.saveSection(props.section), 800)

watch(() => props.section.settings, debouncedSave, { deep: true })
watch(() => props.section.blocks, debouncedSave, { deep: true })

async function remove() {
  if (!confirm('Delete this section?')) return
  await builder.deleteSection(props.section.id)
}
</script>

<template>
  <aside class="flex w-80 flex-col border-l border-slate-200 bg-white">
    <header class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
      <h3 class="text-sm font-semibold capitalize text-slate-900">{{ section.type.replace(/_/g, ' ') }}</h3>
      <span v-if="builder.saving" class="text-xs text-slate-400">Saving…</span>
    </header>
    <div class="flex-1 overflow-y-auto p-4">
      <component :is="component" :section="section" />
    </div>
    <footer class="border-t border-slate-200 p-3">
      <BaseButton variant="danger" size="sm" class="w-full" @click="remove">Delete section</BaseButton>
    </footer>
  </aside>
</template>
