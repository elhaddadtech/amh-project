import { defineStore } from 'pinia'
import http from '../api/http'

export const useTypeChangeNotificationsStore = defineStore('typeChangeNotifications', {
  state: () => ({
    items: [],
    loading: false,
  }),
  getters: {
    count: (s) => (Array.isArray(s.items) ? s.items.length : 0),
  },
  actions: {
    async fetch() {
      this.loading = true
      try {
        const { data } = await http.get('/notifications/type-changes', { skipLoadingBar: true })
        this.items = Array.isArray(data?.data) ? data.data : []
        return this.items
      } finally {
        this.loading = false
      }
    },

    async markTreated(id) {
      await http.post(`/notifications/type-changes/${id}/traitee`, {}, { skipLoadingBar: true })
      this.items = (this.items || []).filter((item) => item.id !== id)
      return this.items
    },
  },
})