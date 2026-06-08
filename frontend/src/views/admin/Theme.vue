<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../../composables/useApi'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import { useToast } from '../../composables/useToast'

const theme = ref(null)
const toast = useToast()

onMounted(async () => {
  const { data } = await api.get('/api/admin/theme')
  theme.value = data.data
})

async function save() {
  const { data } = await api.put('/api/admin/theme', { tokens: theme.value.tokens })
  theme.value = data.data
  toast.success('Theme saved')
}
</script>

<template>
  <div v-if="theme" class="max-w-2xl">
    <h1 class="mb-6 text-2xl font-semibold text-slate-900">Theme</h1>
    <BaseCard>
      <form class="space-y-4" @submit.prevent="save">
        <div>
          <label class="mb-2 block text-sm font-medium text-slate-700">Primary color</label>
          <input v-model="theme.tokens.color.primary" type="color" class="h-10 w-20 rounded border border-slate-300" />
        </div>
        <div>
          <label class="mb-2 block text-sm font-medium text-slate-700">Text color</label>
          <input v-model="theme.tokens.color.text" type="color" class="h-10 w-20 rounded border border-slate-300" />
        </div>
        <div class="flex justify-end"><BaseButton type="submit">Save theme</BaseButton></div>
      </form>
    </BaseCard>
  </div>
</template>
