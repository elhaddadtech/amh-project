import { defineStore } from 'pinia'
import http from '../api/http'
import {
  CHRONO_MARQUES,
  CHRONO_V_MAX,
  CHRONO_TYPES_BY_MARQUE,
  CHRONO_HOMOLOGATION_BY_MARQUE,
} from '../data/chronoReference'

/**
 * Références chronotachygraphe :
 * - listes « wizard » (GET /chrono-references) : uniquement entrées actives côté API ;
 * - données admin (GET /admin/chrono-references/manage) : cache pour la page Paramètres.
 */
export const useChronoReferencesStore = defineStore('chronoReferences', {
  state: () => ({
    wizardMarques: [...CHRONO_MARQUES],
    wizardVMax: [...CHRONO_V_MAX],
    wizardTypesByMarque: { ...CHRONO_TYPES_BY_MARQUE },
    wizardHomologationsByMarque: { ...CHRONO_HOMOLOGATION_BY_MARQUE },
    wizardFetched: false,
    /** true dès qu’un GET /chrono-references a réussi (évite le fallback statique après échec réseau). */
    wizardHadSuccessfulFetch: false,
    wizardFetchPromise: null,

    adminMarques: [],
    adminVmaxOptions: [],
    adminFetched: false,
    adminFetchPromise: null,
  }),

  actions: {
    resetWizardToStaticFallback() {
      this.wizardMarques = [...CHRONO_MARQUES]
      this.wizardVMax = [...CHRONO_V_MAX]
      this.wizardTypesByMarque = { ...CHRONO_TYPES_BY_MARQUE }
      this.wizardHomologationsByMarque = { ...CHRONO_HOMOLOGATION_BY_MARQUE }
    },

    /** Applique la réponse API wizard (tableaux vides = tout masqué côté admin). */
    applyWizardPayload(data) {
      if (!data || typeof data !== 'object') return
      if (Array.isArray(data.marques)) {
        this.wizardMarques = data.marques.map((x) => String(x).trim()).filter(Boolean)
      }
      if (Array.isArray(data.v_max)) {
        this.wizardVMax = data.v_max.map((x) => Number(x)).filter((n) => !Number.isNaN(n))
      }
      if (data.types_by_marque != null && typeof data.types_by_marque === 'object') {
        this.wizardTypesByMarque = { ...data.types_by_marque }
      }
      if (data.homologations_by_marque != null && typeof data.homologations_by_marque === 'object') {
        this.wizardHomologationsByMarque = { ...data.homologations_by_marque }
      }
    },

    invalidateWizardReferences() {
      this.wizardFetched = false
      // Ne pas réinjecter CHRONO_* : sinon les V max / marques désactivées réapparaissent le temps du refetch
      // (ou indéfiniment si l’appel échoue). On garde le dernier jeu API jusqu’au prochain succès.
    },

    invalidateAdminManage() {
      this.adminFetched = false
    },

    /**
     * Listes pour le modal / wizard (actifs uniquement, filtrés côté serveur).
     * @param {boolean} force
     */
    async fetchWizardReferences(force = false) {
      if (this.wizardFetched && !force) return
      if (this.wizardFetchPromise) return this.wizardFetchPromise

      this.wizardFetchPromise = http
        .get('/chrono-references')
        .then(({ data }) => {
          this.applyWizardPayload(data)
          this.wizardHadSuccessfulFetch = true
          this.wizardFetched = true
        })
        .catch(() => {
          if (!this.wizardHadSuccessfulFetch) {
            this.resetWizardToStaticFallback()
          }
          this.wizardFetched = true
        })
        .finally(() => {
          this.wizardFetchPromise = null
        })

      return this.wizardFetchPromise
    },

    /**
     * Données complètes pour l’onglet admin (y compris inactifs).
     * @param {boolean} force
     */
    async fetchAdminManage(force = false) {
      if (this.adminFetched && !force) return
      if (this.adminFetchPromise) return this.adminFetchPromise

      this.adminFetchPromise = http
        .get('/admin/chrono-references/manage')
        .then(({ data }) => {
          this.adminMarques = Array.isArray(data.marques) ? data.marques : []
          this.adminVmaxOptions = Array.isArray(data.v_max_options) ? data.v_max_options : []
          this.adminFetched = true
        })
        .catch((e) => {
          this.adminFetched = false
          throw e
        })
        .finally(() => {
          this.adminFetchPromise = null
        })

      return this.adminFetchPromise
    },

    /** Après CRUD admin : rafraîchir l’écran paramètres + les listes du wizard. */
    async afterAdminSave() {
      this.invalidateWizardReferences()
      this.invalidateAdminManage()
      await Promise.all([this.fetchAdminManage(true), this.fetchWizardReferences(true)])
    },

    /**
     * Après toggle « actif » uniquement : l’UI admin est déjà à jour (optimiste).
     * Recharge les listes wizard sans re-fetch tout `/manage` (plus rapide, pas de blocage UI).
     */
    refreshWizardListsInBackground() {
      this.invalidateWizardReferences()
      this.fetchWizardReferences(true).catch(() => {})
    },
  },
})
