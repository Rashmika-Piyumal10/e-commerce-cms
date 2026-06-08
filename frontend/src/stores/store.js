import { defineStore } from 'pinia'

export const useStoreStore = defineStore('store', {
  state: () => ({
    currentSlug: null,
    available: [],
  }),
  getters: {
    current: (s) => s.available.find((x) => x.slug === s.currentSlug) || null,
  },
  actions: {
    setAvailable(list) {
      this.available = list || []
      if (!this.currentSlug && this.available.length) this.currentSlug = this.available[0].slug
    },
    switchStore(slug) {
      this.currentSlug = slug
    },
  },
  persist: {
    paths: ['currentSlug'],
  },
})
