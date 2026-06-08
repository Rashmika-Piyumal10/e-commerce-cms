<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../composables/useApi'
import { useCartStore } from '../../stores/cart'

const route = useRoute()
const router = useRouter()
const cart = useCartStore()

const product = ref(null)
const selectedImage = ref(null)

const fmt = (c) => `Rs ${(c / 100).toFixed(2)}`

onMounted(async () => {
  const { data } = await api.get(`/api/storefront/products/${route.params.handle}`)
  product.value = data.data
  selectedImage.value = data.data.images?.[0]?.url
})

async function addToCart() {
  await cart.addItem(product.value.id, 1)
  router.push(`/store/${route.params.slug || ''}/cart`)
}
</script>

<template>
  <div v-if="product" class="grid gap-10 lg:grid-cols-2">
    <div>
      <img v-if="selectedImage" :src="selectedImage" class="w-full rounded-xl object-cover" />
      <div v-else class="aspect-square w-full rounded-xl bg-slate-100" />
      <div v-if="product.images?.length > 1" class="mt-4 flex gap-2">
        <button v-for="img in product.images" :key="img.url" class="h-16 w-16 overflow-hidden rounded border" :class="img.url === selectedImage && 'border-brand-500'" @click="selectedImage = img.url">
          <img :src="img.url" class="h-full w-full object-cover" />
        </button>
      </div>
    </div>
    <div>
      <h1 class="text-3xl font-semibold">{{ product.title }}</h1>
      <div class="mt-3 text-2xl text-slate-700">{{ fmt(product.price_cents) }}</div>
      <div class="prose mt-6 max-w-none" v-html="product.description" />
      <button class="mt-8 inline-block rounded-lg bg-slate-900 px-6 py-3 font-medium text-white hover:bg-slate-700" @click="addToCart">
        Add to cart
      </button>
    </div>
  </div>
</template>
