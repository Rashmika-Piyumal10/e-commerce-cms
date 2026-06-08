import { defineStore } from 'pinia'
import { api } from '../composables/useApi'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: null,
    user: null,
  }),
  getters: {
    isAuthenticated: (s) => !!s.token,
  },
  actions: {
    async login(email, password, store_slug = null) {
      const { data } = await api.post('/api/auth/login', { email, password, store_slug })
      this.token = data.token
      this.user = data.user
      return data
    },
    async register(payload) {
      const { data } = await api.post('/api/auth/register', payload)
      this.token = data.token
      this.user = data.user
      return data
    },
    async fetchMe() {
      const { data } = await api.get('/api/auth/me')
      this.user = data.user
      return data
    },
    logout() {
      this.token = null
      this.user = null
    },
  },
  persist: {
    paths: ['token'],
  },
})
