<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../../../composables/useApi'
import BaseTable from '../../../components/ui/BaseTable.vue'
import BaseButton from '../../../components/ui/BaseButton.vue'
import BaseBadge from '../../../components/ui/BaseBadge.vue'
import BaseModal from '../../../components/ui/BaseModal.vue'
import BaseInput from '../../../components/ui/BaseInput.vue'
import FormField from '../../../components/forms/FormField.vue'

const pages = ref([])
const showNew = ref(false)
const newTitle = ref('')

const cols = [
  { key: 'title', label: 'Title' },
  { key: 'slug', label: 'Slug' },
  { key: 'home', label: 'Home' },
  { key: 'status', label: 'Status' },
]

async function load() {
  const { data } = await api.get('/api/admin/pages')
  pages.value = data.data
}

async function create() {
  await api.post('/api/admin/pages', { title: newTitle.value })
  newTitle.value = ''
  showNew.value = false
  await load()
}

onMounted(load)
</script>

<template>
  <div>
    <div class="mb-6 flex items-center justify-between">
      <h1 class="text-2xl font-semibold text-slate-900">Pages</h1>
      <BaseButton @click="showNew = true">+ New page</BaseButton>
    </div>
    <BaseTable :columns="cols" :rows="pages">
      <template #cell-title="{ row }">
        <router-link :to="`/admin/pages/${row.id}`" class="font-medium hover:text-brand-600">{{ row.title }}</router-link>
      </template>
      <template #cell-home="{ row }">
        <BaseBadge v-if="row.is_home" kind="blue">Home</BaseBadge>
      </template>
      <template #cell-status="{ row }">
        <BaseBadge :kind="row.status === 'published' ? 'green' : 'yellow'">{{ row.status }}</BaseBadge>
      </template>
    </BaseTable>
    <BaseModal :open="showNew" title="New page" @close="showNew = false">
      <form class="space-y-4" @submit.prevent="create">
        <FormField label="Title" required><BaseInput v-model="newTitle" /></FormField>
        <div class="flex justify-end gap-2">
          <BaseButton variant="ghost" type="button" @click="showNew = false">Cancel</BaseButton>
          <BaseButton type="submit">Create</BaseButton>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
