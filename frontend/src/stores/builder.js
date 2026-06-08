import { defineStore } from 'pinia'
import { api } from '../composables/useApi'

export const useBuilderStore = defineStore('builder', {
  state: () => ({
    page: null,
    sections: [],
    selectedId: null,
    saving: false,
  }),
  getters: {
    selectedSection: (s) => s.sections.find((x) => x.id === s.selectedId) || null,
  },
  actions: {
    async load(pageId) {
      const { data } = await api.get(`/api/admin/pages/${pageId}`)
      this.page = data.data
      this.sections = data.data.sections || []
      this.selectedId = this.sections[0]?.id || null
    },
    select(id) {
      this.selectedId = id
    },
    async addSection(type) {
      const { data } = await api.post(`/api/admin/pages/${this.page.id}/sections`, { type })
      this.sections.push(data.data)
      this.selectedId = data.data.id
    },
    async saveSection(section) {
      this.saving = true
      try {
        await api.put(`/api/admin/sections/${section.id}`, {
          settings: section.settings,
          blocks: section.blocks,
        })
      } finally {
        this.saving = false
      }
    },
    async deleteSection(id) {
      await api.delete(`/api/admin/sections/${id}`)
      this.sections = this.sections.filter((s) => s.id !== id)
      if (this.selectedId === id) this.selectedId = this.sections[0]?.id || null
    },
    async reorder(ids) {
      this.sections = ids.map((id) => this.sections.find((s) => s.id === id))
      await api.post(`/api/admin/pages/${this.page.id}/sections/reorder`, { ids })
    },
  },
})
