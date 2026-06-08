<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../../composables/useApi'
import PageRenderer from '../../components/storefront/PageRenderer.vue'

const page = ref(null)

onMounted(async () => {
  const { data } = await api.get('/api/storefront/home')
  page.value = data.data
})
</script>

<template>
  <PageRenderer v-if="page" :page="page" />
</template>
