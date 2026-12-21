import { defineStore } from 'pinia'
import http from '../api/http'

let vehiculesPoolPromise = null

function normalizePoolText(input) {
  return String(input ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/\s+/g, ' ')
    .trim()
}

export const useClientStore = defineStore('client', {
  state: () => ({
    items: [],
    meta: null,
    loading: false,
    /** Derniers clients trouvés par la recherche serveur du wizard (wizard=1). */
    wizardPool: [],
    wizardSearchResults: [],
    wizardPoolLoaded: true,
    wizardPoolLoading: false,
    /** Liste légère des noms de propriétaires (véhicules + clients). */
    proprietaires: [],
    proprietairesLoaded: false,
    /** Pool léger des véhicules pour l'étape 2 du wizard (immatriculations instantanées). */
    vehiculesPool: [],
    vehiculesPoolLoaded: false,
    _searchSeq: 0,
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
    /**
     * Recherche serveur légère (wizard=1) : au moins 2 caractères, 30 résultats max.
     * Remplace le chargement de tout le pool clients (jusqu'à 1000 lignes).
     */
    async searchWizardClients(term, { limit = 30 } = {}) {
      const q = String(term ?? '').trim()
      if (q.length < 2) {
        this.wizardSearchResults = []
        return []
      }
      const seq = ++this._searchSeq
      this.wizardPoolLoading = true
      try {
        const { data } = await http.get('/clients', {
          params: { wizard: 1, search: q, limit },
          skipLoadingBar: true,
          skipErrorNotify: true,
        })
        const rows = Array.isArray(data?.data) ? data.data : []
        if (seq === this._searchSeq) {
          this.wizardSearchResults = rows
          this.wizardPool = rows
        }
        return rows
      } finally {
        if (seq === this._searchSeq) {
          this.wizardPoolLoading = false
        }
      }
    },
    async loadProprietaires(force = false) {
      if (!force && this.proprietairesLoaded) return this.proprietaires
      try {
        const { data } = await http.get('/vehicules/proprietaires', {
          skipLoadingBar: true,
          skipErrorNotify: true,
        })
        const rows = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
        this.proprietaires = rows
        this.proprietairesLoaded = true
        return rows
      } catch {
        return this.proprietaires
      }
    },
    async loadVehiculesPool(force = false) {
      if (!force && this.vehiculesPoolLoaded) return this.vehiculesPool
      if (!force && vehiculesPoolPromise) return vehiculesPoolPromise
      vehiculesPoolPromise = http
        .get('/vehicules/wizard-pool', { skipLoadingBar: true, skipErrorNotify: true })
        .then(({ data }) => {
          this.vehiculesPool = Array.isArray(data?.data) ? data.data : []
          this.vehiculesPoolLoaded = true
          return this.vehiculesPool
        })
        .catch(() => this.vehiculesPool)
        .finally(() => {
          vehiculesPoolPromise = null
        })
      return vehiculesPoolPromise
    },
    async fetchVehiculesByProprietaire(name) {
      const q = String(name ?? '').trim()
      if (!q) return []
      if (!this.vehiculesPoolLoaded) {
        await this.loadVehiculesPool()
      }
      if (this.vehiculesPoolLoaded) {
        const needle = normalizePoolText(q)
        return this.vehiculesPool.filter((v) => {
          const proprio = normalizePoolText(v?.proprietaire)
          return proprio !== '' && proprio.includes(needle)
        })
      }
      try {
        const { data } = await http.get('/vehicules', {
          params: { proprietaire: q, per_page: 100 },
          skipLoadingBar: true,
          skipErrorNotify: true,
        })
        return Array.isArray(data?.data) ? data.data : []
      } catch {
        return []
      }
    },
    /** Conservé pour compatibilité : le pool complet n'est plus chargé. */
    async ensureWizardPoolLoaded(force = false) {
      if (force) {
        this.proprietairesLoaded = false
      }
      return this.wizardPool
    },
  },
})
