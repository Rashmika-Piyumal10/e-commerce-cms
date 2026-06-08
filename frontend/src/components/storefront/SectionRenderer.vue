<script setup>
import { computed } from 'vue'
import Hero from './sections/Hero.vue'
import RichText from './sections/RichText.vue'
import FeaturedCollection from './sections/FeaturedCollection.vue'
import ProductGrid from './sections/ProductGrid.vue'
import ImageWithText from './sections/ImageWithText.vue'
import Testimonials from './sections/Testimonials.vue'
import Newsletter from './sections/Newsletter.vue'
import Faq from './sections/Faq.vue'
import Spacer from './sections/Spacer.vue'
import CustomHtml from './sections/CustomHtml.vue'

const props = defineProps({ section: { type: Object, required: true } })

const sectionMap = {
  hero: Hero,
  rich_text: RichText,
  featured_collection: FeaturedCollection,
  product_grid: ProductGrid,
  image_with_text: ImageWithText,
  testimonials: Testimonials,
  newsletter: Newsletter,
  faq: Faq,
  spacer: Spacer,
  custom_html: CustomHtml,
}

const component = computed(() => sectionMap[props.section.type])
</script>

<template>
  <component v-if="component" :is="component" :section="section" />
  <div v-else class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-400">
    [Section "{{ section.type }}" not yet implemented]
  </div>
</template>
