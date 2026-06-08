<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../../../composables/useApi'

const route = useRoute()
const order = ref(null)

onMounted(async () => {
  const { data } = await api.get(`/api/admin/orders/${route.params.id}`)
  order.value = data.data
})
</script>

<template>
  <div v-if="order">
    <h1 class="mb-4 text-2xl font-semibold text-slate-900">Order #{{ order.number }}</h1>
    <pre class="overflow-auto rounded-lg bg-slate-900 p-4 text-xs text-slate-100">{{ JSON.stringify(order, null, 2) }}</pre>
  </div>
</template>
