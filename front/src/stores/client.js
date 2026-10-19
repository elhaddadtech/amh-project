import { defineStore } from 'pinia'
import http from '../api/http'

export const useClientStore = defineStore('client', {
  state: () => ({
    items: [],
    meta: null,
    loading: false,
    wizardPool: [],
    wizardPoolLoaded: false,
    wizardPoolLoading: false,
  }),
  actions: {
    async fetchList(params = {}) {
      this.loading = true
      try {
        const { data } = await http.get('/clients', { params })
        this.items = data.data ?? data
        this.meta = data.meta ?? null
        return data
      } finally {
        this.loading = false
      }
    },
    async create(payload) {
      const { data } = await http.post('/clients', payload)
      return data
    },
    async update(id, payload) {
      const { data } = await http.put(`/clients/${id}`, payload)
      return data
    },
    async remove(id) {
      await http.delete(`/clients/${id}`)
    },
    async ensureWizardPoolLoaded(force = false) {
      if (!force && this.wizardPoolLoaded) return this.wizardPool
      if (this._wizardPoolPromise) return this._wizardPoolPromise

      this.wizardPoolLoading = true
      this._wizardPoolPromise = (async () => {
        try {
          const perPage = 1000
          const maxPages = 10
          let page = 1
          let lastPage = 1
          const all = []

          do {
            const { data } = await http.get('/clients', {
              params: {
                page,
                per_page: perPage,
                with_vehicules: 1,
              },
              skipLoadingBar: true,
            })
            const rows = Array.isArray(data?.data) ? data.data : []
            all.push(...rows)

            const lp = Number(data?.meta?.last_page || 1)
            lastPage = Number.isFinite(lp) && lp > 0 ? lp : 1
            page += 1
          } while (page <= lastPage && page <= maxPages)

          this.wizardPool = all
          this.wizardPoolLoaded = true
          return this.wizardPool
        } finally {
          this.wizardPoolLoading = false
          this._wizardPoolPromise = null
        }
      })()

      return this._wizardPoolPromise
    },
  },
})
