<script setup>
import { onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useCartStore } from '../../stores/cart'

const cart = useCartStore()
const route = useRoute()
const router = useRouter()
const fmt = (c) => `Rs ${(c / 100).toFixed(2)}`

onMounted(async () => {
  if (cart.token) await cart.refresh()
})

async function bump(productId, delta) {
  const item = cart.items.find((i) => i.product_id === productId)
  if (!item) return
  await cart.updateQuantity(productId, Math.max(0, (item.quantity || 0) + delta))
}
</script>

<template>
  <div>
    <h1 class="mb-6 text-2xl font-semibold">Your cart</h1>
    <div v-if="!cart.items.length" class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500">
      Your cart is empty.
    </div>
    <div v-else class="space-y-4">
      <div v-for="i in cart.items" :key="i.product_id" class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3">
        <div>
          <div class="font-medium">{{ i.title }}</div>
          <div class="text-sm text-slate-500">{{ fmt(i.price_cents) }} each</div>
        </div>
        <div class="flex items-center gap-2">
          <button class="rounded border border-slate-300 px-2" @click="bump(i.product_id, -1)">−</button>
          <span>{{ i.quantity }}</span>
          <button class="rounded border border-slate-300 px-2" @click="bump(i.product_id, 1)">+</button>
        </div>
      </div>
      <div class="flex items-center justify-between border-t border-slate-200 pt-4 text-lg">
        <span>Total</span>
        <strong>{{ fmt(cart.totals.total_cents) }}</strong>
      </div>
      <button class="mt-2 w-full rounded-lg bg-slate-900 px-4 py-3 font-medium text-white" @click="router.push(`/store/${route.params.slug || ''}/checkout`)">
        Checkout
      </button>
    </div>
  </div>
</template>
