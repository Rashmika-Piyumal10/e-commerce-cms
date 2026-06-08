<script setup>
import BaseModal from '../ui/BaseModal.vue'

defineProps({ open: Boolean })
const emit = defineEmits(['close', 'pick'])

const types = [
  { key: 'hero', label: 'Hero', desc: 'Big heading + CTA on top of an image', category: 'header' },
  { key: 'rich_text', label: 'Rich text', desc: 'A paragraph or two of prose', category: 'content' },
  { key: 'featured_collection', label: 'Featured collection', desc: 'A grid of products from a collection', category: 'commerce' },
  { key: 'product_grid', label: 'Product grid', desc: 'A picked list of products', category: 'commerce' },
  { key: 'image_with_text', label: 'Image with text', desc: 'Image + heading + body', category: 'content' },
  { key: 'testimonials', label: 'Testimonials', desc: 'Customer quotes', category: 'social' },
  { key: 'newsletter', label: 'Newsletter signup', desc: 'Email capture', category: 'marketing' },
  { key: 'faq', label: 'FAQ', desc: 'Question/answer accordion', category: 'content' },
  { key: 'spacer', label: 'Spacer', desc: 'Vertical breathing room', category: 'layout' },
  { key: 'custom_html', label: 'Custom HTML', desc: 'Drop in your own HTML', category: 'advanced' },
]
</script>

<template>
  <BaseModal :open="open" title="Add a section" @close="$emit('close')">
    <div class="grid grid-cols-2 gap-2">
      <button
        v-for="t in types"
        :key="t.key"
        type="button"
        class="rounded-lg border border-slate-200 p-3 text-left hover:border-brand-300 hover:bg-brand-50"
        @click="$emit('pick', t.key); $emit('close')"
      >
        <div class="text-sm font-semibold text-slate-900">{{ t.label }}</div>
        <div class="mt-1 text-xs text-slate-500">{{ t.desc }}</div>
      </button>
    </div>
  </BaseModal>
</template>
