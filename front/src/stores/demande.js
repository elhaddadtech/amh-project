import { defineStore } from 'pinia'
import http from '../api/http'

export const useDemandeStore = defineStore('demande', {
  state: () => ({
    list: [],
    meta: null,
    rejeteesCount: 0,
    nonConformesCount: 0,
    nokCount: 0,
    signaleesReaffectationCount: 0,
    attenteActionDvCount: 0,
    current: null,
    filters: {
      tab: 'toutes',
      q: '',
      search_type: '',
      statut: null,
      date_from: null,
      date_to: null,
      scope: null,
    },
    loading: false,
  }),
  actions: {
    setFilters(partial) {
      this.filters = { ...this.filters, ...partial }
    },
    async fetchList(extra = {}) {
      this.loading = true
      try {
        const params = {
          tab: this.filters.tab,
          q: this.filters.q || undefined,
          search_type: this.filters.search_type || undefined,
          statut: this.filters.statut || undefined,
          date_from: this.filters.date_from || undefined,
          date_to: this.filters.date_to || undefined,
          scope: this.filters.scope || undefined,
          ...extra,
        }
        const { data } = await http.get('/demandes', { params })
        this.list = data.data ?? []
        this.meta = data.meta ?? null
        this.rejeteesCount = typeof data.rejetees_count === 'number' ? data.rejetees_count : 0
        this.nonConformesCount = typeof data.non_conformes_count === 'number' ? data.non_conformes_count : 0
        this.nokCount = typeof data.nok_count === 'number' ? data.nok_count : 0
        this.signaleesReaffectationCount =
          typeof data.signalees_reaffectation_count === 'number' ? data.signalees_reaffectation_count : 0
        this.attenteActionDvCount =
          typeof data.attente_action_dv_count === 'number' ? data.attente_action_dv_count : 0
        return data
      } finally {
        this.loading = false
      }
    },
    async fetchOne(id) {
      const { data } = await http.get(`/demandes/${id}`)
      this.current = data.data ?? data
      return this.current
    },
    async create(payload) {
      const { data } = await http.post('/demandes', payload)
      return data.data ?? data
    },
    async update(id, payload) {
      const { data } = await http.put(`/demandes/${id}`, payload)
      return data.data ?? data
    },
    async assigner(id, assigned_to) {
      const { data } = await http.post(`/demandes/${id}/assigner`, { assigned_to })
      return data.data ?? data
    },
    /** Routage auto : préemption atomique d'une demande par le technicien / RTC connecté. */
    async prendre(id) {
      const { data } = await http.post(`/demandes/${id}/prendre`)
      return data.data ?? data
    },
    async soumettreRts(id) {
      const { data } = await http.post(`/demandes/${id}/soumettre-rts`)
      return data.data ?? data
    },
    async valider(id) {
      const { data } = await http.post(`/demandes/${id}/valider`)
      return data.data ?? data
    },
    async rejeter(id, payload) {
      const { data } = await http.post(`/demandes/${id}/rejeter`, payload)
      return data.data ?? data
    },
    async reaffecter(id, payload) {
      const { data } = await http.post(`/demandes/${id}/reaffecter`, payload)
      return data.data ?? data
    },
    /** Suppression logique (soft delete), réservée au rôle admin côté API. */
    async remove(id) {
      const { data } = await http.delete(`/demandes/${id}`)
      return data
    },
  },
})
