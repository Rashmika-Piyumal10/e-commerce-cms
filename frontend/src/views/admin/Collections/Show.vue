<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../../../composables/useApi'
import BaseCard from '../../../components/ui/BaseCard.vue'
import BaseInput from '../../../components/ui/BaseInput.vue'
import BaseTextarea from '../../../components/ui/BaseTextarea.vue'
import BaseButton from '../../../components/ui/BaseButton.vue'
import FormField from '../../../components/forms/FormField.vue'
import { useToast } from '../../../composables/useToast'

const route = useRoute()
const toast = useToast()
const collection = ref(null)

onMounted(async () => {
  const { data } = await api.get(`/api/admin/collections/${route.params.id}`)
  collection.value = data.data
})

async function save() {
  const { data } = await api.put(`/api/admin/collections/${route.params.id}`, collection.value)
  collection.value = data.data
  toast.success('Saved')
}
</script>

<template>
  <div v-if="collection" class="max-w-3xl">
    <h1 class="mb-6 text-2xl font-semibold text-slate-900">{{ collection.title }}</h1>
    <BaseCard>
      <form class="space-y-4" @submit.prevent="save">
        <FormField label="Title"><BaseInput v-model="collection.title" /></FormField>
        <FormField label="Description"><BaseTextarea v-model="collection.description" /></FormField>
        <div class="flex justify-end"><BaseButton type="submit">Save</BaseButton></div>
      </form>
    </BaseCard>
  </div>
</template>
