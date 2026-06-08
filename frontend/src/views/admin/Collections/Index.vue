<script setup>
import { onMounted, ref } from 'vue'
import { useCollectionsStore } from '../../../stores/collections'
import BaseTable from '../../../components/ui/BaseTable.vue'
import BaseButton from '../../../components/ui/BaseButton.vue'
import BaseModal from '../../../components/ui/BaseModal.vue'
import BaseInput from '../../../components/ui/BaseInput.vue'
import FormField from '../../../components/forms/FormField.vue'
import BaseEmptyState from '../../../components/ui/BaseEmptyState.vue'

const collections = useCollectionsStore()
const showCreate = ref(false)
const newTitle = ref('')
const cols = [
  { key: 'title', label: 'Title' },
  { key: 'handle', label: 'Handle' },
  { key: 'products_count', label: 'Products' },
]
onMounted(() => collections.fetchList())

async function create() {
  if (!newTitle.value) return
  await collections.create({ title: newTitle.value })
  newTitle.value = ''
  showCreate.value = false
  await collections.fetchList()
}
</script>

<template>
  <div>
    <div class="mb-6 flex items-center justify-between">
      <h1 class="text-2xl font-semibold text-slate-900">Collections</h1>
      <BaseButton @click="showCreate = true">+ New collection</BaseButton>
    </div>
    <BaseEmptyState
      v-if="!collections.loading && !collections.list.length"
      title="No collections yet"
      cta-label="Create collection"
      @cta="showCreate = true"
    />
    <BaseTable v-else :columns="cols" :rows="collections.list" :loading="collections.loading">
      <template #cell-title="{ row }">
        <router-link :to="`/admin/collections/${row.id}`" class="font-medium text-slate-900 hover:text-brand-600">{{ row.title }}</router-link>
      </template>
    </BaseTable>
    <BaseModal :open="showCreate" title="New collection" @close="showCreate = false">
      <form class="space-y-4" @submit.prevent="create">
        <FormField label="Title" required><BaseInput v-model="newTitle" /></FormField>
        <div class="flex justify-end gap-2">
          <BaseButton variant="ghost" type="button" @click="showCreate = false">Cancel</BaseButton>
          <BaseButton type="submit">Create</BaseButton>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
