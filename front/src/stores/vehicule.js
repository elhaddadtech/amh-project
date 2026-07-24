import { defineStore } from 'pinia'
import http from '../api/http'

export const useVehiculeStore = defineStore('vehicule', {
  state: () => ({
    items: [],
    meta: null,
    loading: false,
  }),
  actions: {
    async fetchList(params = {}) {
      this.loading = true
      try {
        const { data } = await http.get('/vehicules', { params })
        this.items = data.data ?? data
        this.meta = data.meta ?? null
        return data
      } finally {
        this.loading = false
      }
    },
    async create(payload) {
      const { data } = await http.post('/vehicules', payload)
      return data
    },
    async update(id, payload) {
      const { data } = await http.put(`/vehicules/${id}`, payload)
      return data
    },
    async remove(id) {
      await http.delete(`/vehicules/${id}`)
    },
  },
})
