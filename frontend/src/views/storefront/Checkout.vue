<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../composables/useApi'
import { useCartStore } from '../../stores/cart'
import { useToast } from '../../composables/useToast'

const cart = useCartStore()
const route = useRoute()
const router = useRouter()
const toast = useToast()

const state = ref({ email: '', name: '', address: { line1: '', city: '', postal_code: '', country: 'LK' } })
const loading = ref(false)

async function submit() {
  loading.value = true
  try {
    const { data } = await api.post('/api/storefront/checkout/session', {
      cart_token: cart.token,
      customer: state.value,
    })
    if (data.checkout_url?.startsWith('http') && data.checkout_url.includes('stripe')) {
      window.location.href = data.checkout_url
    } else {
      // mock-pay flow when no Stripe key configured — POST it and then go to success
      await api.post(`/api/storefront/orders/${data.order_id}/mock-pay`)
      router.push(`/store/${route.params.slug || ''}/order/success/${data.order_id}`)
    }
  } catch (e) {
    toast.error(e.response?.data?.message || 'Checkout failed')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="max-w-lg">
    <h1 class="mb-6 text-2xl font-semibold">Checkout</h1>
    <form class="space-y-4" @submit.prevent="submit">
      <label class="block">
        <span class="mb-1 block text-sm font-medium">Email</span>
        <input v-model="state.email" type="email" required class="block w-full rounded-lg border border-slate-300 px-3 py-2" />
      </label>
      <label class="block">
        <span class="mb-1 block text-sm font-medium">Name</span>
        <input v-model="state.name" required class="block w-full rounded-lg border border-slate-300 px-3 py-2" />
      </label>
      <label class="block">
        <span class="mb-1 block text-sm font-medium">Address line 1</span>
        <input v-model="state.address.line1" class="block w-full rounded-lg border border-slate-300 px-3 py-2" />
      </label>
      <div class="grid grid-cols-2 gap-3">
        <label class="block">
          <span class="mb-1 block text-sm font-medium">City</span>
          <input v-model="state.address.city" class="block w-full rounded-lg border border-slate-300 px-3 py-2" />
        </label>
        <label class="block">
          <span class="mb-1 block text-sm font-medium">Postal code</span>
          <input v-model="state.address.postal_code" class="block w-full rounded-lg border border-slate-300 px-3 py-2" />
        </label>
      </div>
      <button type="submit" :disabled="loading" class="w-full rounded-lg bg-slate-900 py-3 font-medium text-white disabled:opacity-50">
        {{ loading ? 'Processing…' : 'Place order' }}
      </button>
    </form>
  </div>
</template>
