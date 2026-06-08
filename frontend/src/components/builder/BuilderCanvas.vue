<script setup>
import { useBuilderStore } from '../../stores/builder'
import SectionRenderer from '../storefront/SectionRenderer.vue'

const builder = useBuilderStore()
</script>

<template>
  <main class="flex-1 overflow-y-auto bg-slate-100 p-6">
    <div class="mx-auto max-w-3xl space-y-6">
      <div
        v-for="s in builder.sections"
        :key="s.id"
        class="overflow-hidden rounded-xl border-2 transition"
        :class="builder.selectedId === s.id ? 'border-brand-500' : 'border-transparent'"
        @click="builder.select(s.id)"
      >
        <div class="bg-white">
          <SectionRenderer :section="s" />
        </div>
      </div>
      <div v-if="!builder.sections.length" class="rounded-xl border border-dashed border-slate-300 p-12 text-center text-slate-400">
        Add your first section.
      </div>
    </div>
  </main>
</template>
