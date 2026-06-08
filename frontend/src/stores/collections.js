import { defineStore } from 'pinia'
import { api } from '../composables/useApi'

export const useCollectionsStore = defineStore('collections', {
  state: () => ({ list: [], meta: null, loading: false }),
  actions: {
    async fetchList(page = 1) {
      this.loading = true
      try {
        const { data } = await api.get('/api/admin/collections', { params: { page } })
        this.list = data.data
        this.meta = data.meta
      } finally {
        this.loading = false
      }
    },
    async create(payload) {
      const { data } = await api.post('/api/admin/collections', payload)
      return data.data
    },
  },
})
