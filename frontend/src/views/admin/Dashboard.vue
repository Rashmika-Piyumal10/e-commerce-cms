<script setup>
import { onMounted, ref, computed } from 'vue'
import { Line } from 'vue-chartjs'
import { Chart, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, Filler } from 'chart.js'
import { api } from '../../composables/useApi'
import BaseCard from '../../components/ui/BaseCard.vue'

Chart.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, Filler)

const stats = ref(null)

onMounted(async () => {
  const { data } = await api.get('/api/admin/reports/dashboard')
  stats.value = data
})

const fmt = (cents) => `Rs ${(cents / 100).toFixed(2)}`

const chartData = computed(() => {
  if (!stats.value) return null
  return {
    labels: stats.value.revenue_series.map((p) => p.date.slice(5)),
    datasets: [{
      label: 'Revenue',
      data: stats.value.revenue_series.map((p) => p.cents / 100),
      borderColor: '#4f46e5',
      backgroundColor: 'rgba(79, 70, 229, 0.08)',
      fill: true,
      tension: 0.3,
    }],
  }
})

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  scales: { y: { beginAtZero: true } },
}
</script>

<template>
  <div>
    <h1 class="mb-6 text-2xl font-semibold text-slate-900">Dashboard</h1>
    <div v-if="stats" class="grid grid-cols-1 gap-4 md:grid-cols-4">
      <BaseCard>
        <div class="text-sm text-slate-500">Orders today</div>
        <div class="mt-1 text-2xl font-semibold text-slate-900">{{ stats.orders_today }}</div>
      </BaseCard>
      <BaseCard>
        <div class="text-sm text-slate-500">Revenue today</div>
        <div class="mt-1 text-2xl font-semibold text-slate-900">{{ fmt(stats.revenue_today_cents) }}</div>
      </BaseCard>
      <BaseCard>
        <div class="text-sm text-slate-500">Products</div>
        <div class="mt-1 text-2xl font-semibold text-slate-900">{{ stats.products_count }}</div>
      </BaseCard>
      <BaseCard>
        <div class="text-sm text-slate-500">Page views</div>
        <div class="mt-1 text-2xl font-semibold text-slate-900">{{ stats.page_views }}</div>
      </BaseCard>
    </div>
    <BaseCard class="mt-6">
      <template #header><h2 class="text-base font-semibold">Revenue (last 14 days)</h2></template>
      <div class="h-72">
        <Line v-if="chartData" :data="chartData" :options="chartOptions" />
      </div>
    </BaseCard>
  </div>
</template>
