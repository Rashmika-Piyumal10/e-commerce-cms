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

const email = ref('owner@acme.test')
const password = ref('password')
const loading = ref(false)
const errors = ref({})

async function submit() {
  loading.value = true
  errors.value = {}
  try {
    const data = await auth.login(email.value, password.value)
    store.setAvailable(data.stores)
    if (data.current_store) store.switchStore(data.current_store.slug)
    toast.success('Welcome back!')
    router.push('/admin/dashboard')
  } catch (e) {
    if (e?.response?.status === 422) errors.value = e.response.data.errors || {}
    toast.error('Login failed')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <BaseCard>
    <template #header>
      <h1 class="text-xl font-semibold text-slate-900">Sign in to ShopWave</h1>
    </template>
    <form class="space-y-4" @submit.prevent="submit">
      <FormField label="Email" :error="errors.email?.[0]" required>
        <BaseInput v-model="email" type="email" placeholder="you@store.com" />
      </FormField>
      <FormField label="Password" :error="errors.password?.[0]" required>
        <BaseInput v-model="password" type="password" />
      </FormField>
      <BaseButton type="submit" :loading="loading" class="w-full">Sign in</BaseButton>
    </form>
    <p class="mt-4 text-center text-sm text-slate-500">
      No account? <router-link to="/register" class="text-brand-600 hover:underline">Create one</router-link>
    </p>
  </BaseCard>
</template>
