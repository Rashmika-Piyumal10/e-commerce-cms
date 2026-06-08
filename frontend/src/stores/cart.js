import { defineStore } from 'pinia'
import { api } from '../composables/useApi'

export const useCartStore = defineStore('cart', {
  state: () => ({
    token: null,
    items: [],
    totals: { subtotal_cents: 0, total_cents: 0 },
    currency: 'LKR',
  }),
  getters: {
    count: (s) => s.items.reduce((a, i) => a + (i.quantity || 0), 0),
  },
  actions: {
    async ensure() {
      if (this.token) return
      const { data } = await api.post('/api/storefront/cart')
      this.applyServer(data.data)
    },
    async refresh() {
      if (!this.token) return
      const { data } = await api.get(`/api/storefront/cart/${this.token}`)
      this.applyServer(data.data)
    },
    async addItem(productId, quantity = 1) {
      await this.ensure()
      const { data } = await api.post(`/api/storefront/cart/${this.token}/items`, { product_id: productId, quantity })
      this.applyServer(data.data)
    },
    async updateQuantity(productId, quantity) {
      const { data } = await api.patch(`/api/storefront/cart/${this.token}/items`, { product_id: productId, quantity })
      this.applyServer(data.data)
    },
    applyServer(payload) {
      if (!payload) return
      this.token = payload.token
      this.items = payload.items || []
      this.totals = payload.totals || { subtotal_cents: 0, total_cents: 0 }
      this.currency = payload.currency || this.currency
    },
  },
  persist: { paths: ['token'] },
})
