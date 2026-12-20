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
    /** Données d'affichage des documents par demande (clé document → JSON ou HTML). */
    documentPayloadsByDemande: {},
    /** Listes de demandes en cache par onglet / filtres (affichage immédiat au clic sur un onglet). */
    listSnapshots: {},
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
    offlineMode: false,
  }),
  actions: {
    setFilters(partial) {
      this.filters = { ...this.filters, ...partial }
    },
    listSnapshotParams(filterParams = {}, extra = {}) {
      return {
        tab: filterParams.tab,
        q: filterParams.q || undefined,
        search_type: filterParams.search_type || undefined,
        statut: filterParams.statut || undefined,
        date_from: filterParams.date_from || undefined,
        date_to: filterParams.date_to || undefined,
        scope: filterParams.scope || undefined,
        traite_par: filterParams.traite_par || undefined,
        ...extra,
      }
    },
    setListSnapshot(key, snapshot) {
      if (!key) return
      this.listSnapshots = {
        ...this.listSnapshots,
        [key]: {
          rows: Array.isArray(snapshot?.rows) ? snapshot.rows.slice() : [],
          pagination: { ...(snapshot?.pagination || {}) },
        },
      }
    },
    getListSnapshot(key) {
      if (!key) return null
      return this.listSnapshots[key] || null
    },
    clearListSnapshots() {
      this.listSnapshots = {}
    },
    /**
     * Charge une liste en arrière-plan et la range dans le cache Pinia, sans toucher à la liste affichée.
     * N'écrase jamais un snapshot déjà présent (donc pas de conflit avec refresh / auto-refresh).
     */
    async prefetchListSnapshot(key, filterParams = {}, extra = {}) {
      if (!key || this.listSnapshots[key]) return null
      const { data } = await http.get('/demandes', {
        params: this.listSnapshotParams(filterParams, extra),
        skipLoadingBar: true,
      })
      // Un refresh ou un auto-refresh a pu remplir le cache pendant l'appel : on garde sa version.
      if (this.listSnapshots[key]) return data
      const rows = data.data ?? []
      const pagination = {
        page: extra.page ?? 1,
        rowsPerPage: extra.per_page ?? 15,
        rowsNumber: data.meta?.total ?? rows.length,
      }
      this.setListSnapshot(key, { rows, pagination })
      return data
    },
    async fetchList(extra = {}) {
      this.loading = true
      try {
        const params = this.listSnapshotParams(this.filters, extra)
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
        this.offlineMode = false
        try {
          localStorage.setItem('amh_demandes_cache', JSON.stringify({ list: this.list, meta: this.meta, rejeteesCount: this.rejeteesCount, nonConformesCount: this.nonConformesCount, nokCount: this.nokCount, signaleesReaffectationCount: this.signaleesReaffectationCount, attenteActionDvCount: this.attenteActionDvCount, savedAt: Date.now() }))
        } catch (e) {}
        return data
      } catch (e) {
        // Mode hors-ligne : retomber sur le cache local si disponible.
        try {
          const raw = localStorage.getItem('amh_demandes_cache')
          if (raw) {
            const cached = JSON.parse(raw)
            if (Array.isArray(cached?.list)) {
              this.list = cached.list
              this.meta = cached.meta ?? null
              this.rejeteesCount = cached.rejeteesCount ?? 0
              this.nonConformesCount = cached.nonConformesCount ?? 0
              this.nokCount = cached.nokCount ?? 0
              this.signaleesReaffectationCount = cached.signaleesReaffectationCount ?? 0
              this.attenteActionDvCount = cached.attenteActionDvCount ?? 0
              this.offlineMode = true
              return { data: cached.list, meta: cached.meta }
            }
          }
        } catch (err) {}
        this.offlineMode = true
        throw e
      } finally {
        this.loading = false
      }
    },
    setDemandeDocuments(id, documents) {
      if (id == null || id === '') return
      this.documentPayloadsByDemande = {
        ...this.documentPayloadsByDemande,
        [String(id)]: documents && typeof documents === 'object' ? { ...documents } : {},
      }
    },
    clearDemandeDocuments(id) {
      if (id == null || id === '') return
      const next = { ...this.documentPayloadsByDemande }
      delete next[String(id)]
      this.documentPayloadsByDemande = next
    },
    getDemandeDocument(id, key) {
      if (id == null || id === '' || !key) return null
      const docs = this.documentPayloadsByDemande[String(id)]
      if (!docs || !(key in docs)) return null
      return docs[key] ?? null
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
    async marquerNonConforme(id, payload) {
      const { data } = await http.post(`/demandes/${id}/marquer-non-conforme`, payload || {})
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
