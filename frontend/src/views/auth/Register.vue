<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseInput from '../../components/ui/BaseInput.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import FormField from '../../components/forms/FormField.vue'
import { useAuthStore } from '../../stores/auth'
import { useStoreStore } from '../../stores/store'
import { useToast } from '../../composables/useToast'

const router = useRouter()
const auth = useAuthStore()
const store = useStoreStore()
const toast = useToast()

const state = ref({ name: '', email: '', password: '', store_name: '', store_slug: '' })
const errors = ref({})
const loading = ref(false)

async function submit() {
  loading.value = true
  errors.value = {}
  try {
    const data = await auth.register(state.value)
    store.setAvailable([data.store])
    store.switchStore(data.store.slug)
    toast.success('Store created')
    router.push('/admin/dashboard')
  } catch (e) {
    if (e?.response?.status === 422) errors.value = e.response.data.errors || {}
    toast.error('Could not create account')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <BaseCard>
    <template #header>
      <h1 class="text-xl font-semibold text-slate-900">Create your store</h1>
    </template>
    <form class="space-y-4" @submit.prevent="submit">
      <FormField label="Your name" :error="errors.name?.[0]" required>
        <BaseInput v-model="state.name" />
      </FormField>
      <FormField label="Email" :error="errors.email?.[0]" required>
        <BaseInput v-model="state.email" type="email" />
      </FormField>
      <FormField label="Password" :error="errors.password?.[0]" required>
        <BaseInput v-model="state.password" type="password" />
      </FormField>
      <FormField label="Store name" :error="errors.store_name?.[0]" required>
        <BaseInput v-model="state.store_name" />
      </FormField>
      <FormField label="Store slug" hint="3-40 chars, lowercase/digits/hyphens" :error="errors.store_slug?.[0]" required>
        <BaseInput v-model="state.store_slug" />
      </FormField>
      <BaseButton type="submit" :loading="loading" class="w-full">Create store</BaseButton>
    </form>
    <p class="mt-4 text-center text-sm text-slate-500">
      Already a merchant? <router-link to="/login" class="text-brand-600 hover:underline">Sign in</router-link>
    </p>
  </BaseCard>
</template>
