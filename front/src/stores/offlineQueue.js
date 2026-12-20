import { defineStore } from 'pinia'
import http, { getApiErrorMessage } from '../api/http'

const STORAGE_KEY = 'amh_offline_queue'
const REJECTED_KEY = 'amh_offline_queue_rejected'
const MAX_REJECTED = 20

function readList(key) {
  try {
    const raw = localStorage.getItem(key)
    const parsed = raw ? JSON.parse(raw) : []
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

function isTemporaryError(error) {
  if (!error?.response) return true
  const status = error.response.status
  if (status === 401 || status === 408 || status === 425 || status === 429) return true
  return typeof status === 'number' && status >= 500
}

/**
 * File d'attente hors-ligne : les brouillons d'intervention sauvegardés sans
 * réseau sont stockés localement puis rejoués automatiquement au retour.
 */
export const useOfflineQueueStore = defineStore('offlineQueue', {
  state: () => ({
    items: [],
    rejected: [],
    syncing: false,
    online: true,
    initialized: false,
    lastSyncResult: null,
  }),
  getters: {
    pendingCount: (s) => s.items.length,
    rejectedCount: (s) => s.rejected.length,
  },
  actions: {
    init() {
      if (this.initialized) return
      this.initialized = true
      this.items = readList(STORAGE_KEY)
      this.rejected = readList(REJECTED_KEY)
      this.online = typeof navigator === 'undefined' ? true : navigator.onLine !== false
      if (typeof window !== 'undefined') {
        window.addEventListener('online', () => {
          this.online = true
          this.sync()
        })
        window.addEventListener('offline', () => {
          this.online = false
        })
      }
      if (this.online && this.items.length) this.sync()
    },
    persist() {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(this.items))
      } catch {
        // stockage indisponible
      }
    },
    persistRejected() {
      try {
        localStorage.setItem(REJECTED_KEY, JSON.stringify(this.rejected))
      } catch {
        // stockage indisponible
      }
    },
    enqueueInterventionSave(interventionId, payload) {
      if (!this.initialized) this.init()
      const item = {
        id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
        kind: 'intervention_save',
        interventionId: Number(interventionId),
        payload,
        createdAt: new Date().toISOString(),
      }
      const idx = this.items.findIndex(
        (i) => i.kind === 'intervention_save' && Number(i.interventionId) === Number(interventionId),
      )
      if (idx >= 0) this.items.splice(idx, 1, item)
      else this.items.push(item)
      this.persist()
      return item
    },
    rejectItem(item, error) {
      const message =
        error?.response?.data?.message ||
        getApiErrorMessage(error, 'Modification refusée par le serveur.')
      this.rejected = [
        ...this.rejected.slice(-(MAX_REJECTED - 1)),
        { ...item, rejectedAt: new Date().toISOString(), error: String(message).slice(0, 300) },
      ]
      this.persistRejected()
    },
    clearRejected() {
      this.rejected = []
      this.persistRejected()
    },
    async sync() {
      if (this.syncing || !this.items.length) {
        return { synced: 0, failed: 0, kept: this.items.length, error: '' }
      }
      if (typeof navigator !== 'undefined' && navigator.onLine === false) {
        this.online = false
        return { synced: 0, failed: 0, kept: this.items.length, error: '' }
      }
      this.syncing = true
      let synced = 0
      let failed = 0
      let tempError = ''
      for (const item of [...this.items]) {
        try {
          if (item.kind === 'intervention_save') {
            await http.put(`/interventions/${item.interventionId}`, item.payload, {
              skipErrorNotify: true,
              skipLoadingBar: true,
            })
          }
          this.items = this.items.filter((i) => i.id !== item.id)
          this.persist()
          synced += 1
        } catch (error) {
          if (isTemporaryError(error)) {
            // Réseau coupé, timeout, session expirée ou erreur serveur (5xx) :
            // on garde le brouillon et on réessaiera plus tard.
            if (!error?.response) this.online = false
            tempError =
              error?.response?.data?.message ||
              getApiErrorMessage(error, 'Synchronisation reportée.')
            break
          }
          // Rejet serveur définitif (400/403/404/422...) : on sort le brouillon
          // de la file pour ne pas la bloquer, mais on le conserve avec le motif.
          this.items = this.items.filter((i) => i.id !== item.id)
          this.rejectItem(item, error)
          this.persist()
          failed += 1
        }
      }
      this.syncing = false
      const result = { synced, failed, kept: this.items.length, error: tempError, at: Date.now() }
      this.lastSyncResult = result
      return result
    },
  },
})
