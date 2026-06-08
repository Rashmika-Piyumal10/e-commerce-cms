<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../../composables/useApi'
import PageRenderer from '../../components/storefront/PageRenderer.vue'

const route = useRoute()
const page = ref(null)
onMounted(async () => {
  const { data } = await api.get(`/api/storefront/pages/${route.params.slug}`)
  page.value = data.data
})
</script>

<template>
  <PageRenderer v-if="page" :page="page" />
</template>
