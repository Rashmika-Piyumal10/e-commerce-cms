<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'
import { useStoreStore } from '../../stores/store'

const auth = useAuthStore()
const store = useStoreStore()
const router = useRouter()

function logout() {
  auth.logout()
  router.push('/login')
}

function pick(slug) {
  store.switchStore(slug)
  window.location.reload()
}
</script>

<template>
  <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-6">
    <div class="flex items-center gap-3">
      <select
        :value="store.currentSlug"
        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm"
        @change="pick($event.target.value)"
      >
        <option v-for="s in store.available" :key="s.slug" :value="s.slug">{{ s.name }}</option>
      </select>
    </div>
    <div class="flex items-center gap-4">
      <span class="text-sm text-slate-600">{{ auth.user?.email }}</span>
      <button class="text-sm text-slate-600 hover:text-slate-900" @click="logout">Sign out</button>
    </div>
  </header>
</template>
