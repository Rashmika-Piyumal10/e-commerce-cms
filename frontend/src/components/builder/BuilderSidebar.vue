<script setup>
import draggable from 'vuedraggable'
import { GripVertical } from 'lucide-vue-next'
import { useBuilderStore } from '../../stores/builder'
import BaseButton from '../ui/BaseButton.vue'

const builder = useBuilderStore()
const emit = defineEmits(['add'])

function onUpdate(list) {
  builder.reorder(list.map((s) => s.id))
}
</script>

<template>
  <aside class="flex w-64 flex-col border-r border-slate-200 bg-white">
    <header class="border-b border-slate-200 px-4 py-3">
      <h3 class="text-sm font-semibold text-slate-900">Sections</h3>
    </header>
    <div class="flex-1 overflow-y-auto p-2">
      <draggable
        :model-value="builder.sections"
        item-key="id"
        handle=".drag-handle"
        @update:model-value="onUpdate"
      >
        <template #item="{ element }">
          <button
            type="button"
            class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-sm hover:bg-slate-100"
            :class="builder.selectedId === element.id && 'bg-brand-50 text-brand-700'"
            @click="builder.select(element.id)"
          >
            <span class="drag-handle cursor-grab text-slate-400"><GripVertical class="h-4 w-4" /></span>
            <span class="capitalize">{{ element.type.replace(/_/g, ' ') }}</span>
          </button>
        </template>
      </draggable>
    </div>
    <footer class="border-t border-slate-200 p-3">
      <BaseButton size="sm" class="w-full" @click="emit('add')">+ Add section</BaseButton>
    </footer>
  </aside>
</template>
