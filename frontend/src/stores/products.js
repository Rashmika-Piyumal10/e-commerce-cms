import { defineStore } from 'pinia'
import { api } from '../composables/useApi'

export const useProductsStore = defineStore('products', {
  state: () => ({
    list: [],
    meta: null,
    loading: false,
    filters: { q: '', status: '' },
  }),
  actions: {
    async fetchList(page = 1) {
      this.loading = true
      try {
        const { data } = await api.get('/api/admin/products', {
          params: { page, q: this.filters.q || undefined, status: this.filters.status || undefined },
        })
        this.list = data.data
        this.meta = data.meta
      } finally {
        this.loading = false
      }
    },
    async fetchOne(id) {
      const { data } = await api.get(`/api/admin/products/${id}`)
      return data.data
    },
    async create(payload) {
      const { data } = await api.post('/api/admin/products', payload)
      return data.data
    },
    async update(id, payload) {
      const { data } = await api.put(`/api/admin/products/${id}`, payload)
      return data.data
    },
    async remove(id) {
      await api.delete(`/api/admin/products/${id}`)
    },
  },
})
