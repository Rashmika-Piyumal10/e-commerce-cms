<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../../../composables/useApi'
import BaseCard from '../../../components/ui/BaseCard.vue'
import BaseBadge from '../../../components/ui/BaseBadge.vue'
import BaseSpinner from '../../../components/ui/BaseSpinner.vue'

const route = useRoute()
const customer = ref(null)
const loading = ref(true)

onMounted(async () => {
  try {
    const { data } = await api.get(`/api/admin/customers/${route.params.id}`)
    customer.value = data.data
  } finally {
    loading.value = false
  }
})

function pretty(date) {
  if (!date) return '—'
  return new Date(date).toLocaleString()
}

const statusKind = (s) => ({
  paid: 'green', fulfilled: 'green', pending: 'yellow',
  cancelled: 'slate', refunded: 'red',
}[s] || 'slate')
</script>

<template>
  <div>
    <router-link to="/admin/customers" class="mb-4 inline-block text-sm text-slate-500 hover:text-brand-600">
      ← Customers
    </router-link>

    <div v-if="loading" class="py-20 text-center"><BaseSpinner size="lg" /></div>

    <div v-else-if="customer" class="grid gap-6 lg:grid-cols-3">
      <div class="lg:col-span-2 space-y-6">
        <BaseCard>
          <template #header><h2 class="text-base font-semibold">Profile</h2></template>
          <div class="space-y-2 text-sm">
            <div><span class="text-slate-500">Name:</span> {{ customer.full_name || '(no name)' }}</div>
            <div><span class="text-slate-500">Email:</span> <a :href="`mailto:${customer.email}`" class="text-brand-600 hover:underline">{{ customer.email }}</a></div>
            <div><span class="text-slate-500">Phone:</span> {{ customer.phone || '—' }}</div>
            <div><span class="text-slate-500">Marketing:</span>
              <BaseBadge :kind="customer.accepts_marketing ? 'green' : 'slate'" class="ml-2">
                {{ customer.accepts_marketing ? 'Subscribed' : 'Not subscribed' }}
              </BaseBadge>
            </div>
            <div><span class="text-slate-500">Joined:</span> {{ pretty(customer.created_at) }}</div>
          </div>
        </BaseCard>

        <BaseCard>
          <template #header>
            <div class="flex items-center justify-between">
              <h2 class="text-base font-semibold">Recent orders</h2>
              <span class="text-sm text-slate-500">{{ customer.orders_count }} total · {{ customer.total_spent_formatted }} lifetime</span>
            </div>
          </template>
          <div v-if="!customer.recent_orders?.length" class="py-6 text-center text-sm text-slate-400">
            No orders yet.
          </div>
          <ul v-else class="divide-y divide-slate-100">
            <li v-for="o in customer.recent_orders" :key="o.id" class="flex items-center justify-between py-3 text-sm">
              <div>
                <router-link :to="`/admin/orders/${o.id}`" class="font-medium text-slate-900 hover:text-brand-600">#{{ o.number }}</router-link>
                <span class="ml-2 text-slate-500">{{ pretty(o.created_at) }}</span>
              </div>
              <div class="flex items-center gap-3">
                <BaseBadge :kind="statusKind(o.status)">{{ o.status }}</BaseBadge>
                <span class="font-medium">{{ o.total_formatted }}</span>
              </div>
            </li>
          </ul>
        </BaseCard>
      </div>

      <div class="space-y-6">
        <BaseCard>
          <template #header><h2 class="text-base font-semibold">Spend</h2></template>
          <div class="space-y-1 text-sm">
            <div class="text-2xl font-semibold text-slate-900">{{ customer.total_spent_formatted }}</div>
            <div class="text-slate-500">{{ customer.orders_count }} orders</div>
          </div>
        </BaseCard>

        <BaseCard>
          <template #header><h2 class="text-base font-semibold">Addresses</h2></template>
          <div v-if="!customer.addresses?.length" class="py-4 text-center text-sm text-slate-400">
            No saved addresses.
          </div>
          <ul v-else class="space-y-3 text-sm">
            <li v-for="a in customer.addresses" :key="a.id" class="rounded-lg border border-slate-100 p-3">
              <div class="flex items-center justify-between">
                <span class="font-medium">{{ a.city }}, {{ a.country }}</span>
                <BaseBadge v-if="a.is_default" kind="blue">Default</BaseBadge>
              </div>
              <div class="mt-1 text-slate-600">
                {{ a.line1 }}<span v-if="a.line2">, {{ a.line2 }}</span>
                <span v-if="a.region">, {{ a.region }}</span>
                <span v-if="a.postal_code"> {{ a.postal_code }}</span>
              </div>
            </li>
          </ul>
        </BaseCard>
      </div>
    </div>

    <div v-else class="py-20 text-center text-slate-400">Customer not found.</div>
  </div>
</template>
