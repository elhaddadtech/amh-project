import { defineStore } from 'pinia'
import http from '../api/http'

const STORAGE_KEY = 'amh_offline_queue'

function readQueue() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    const parsed = raw ? JSON.parse(raw) : []
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

/**
 * File d'attente hors-ligne : les brouillons d'intervention sauvegardés sans
 * réseau sont stockés localement puis rejoués automatiquement au retour.
 */
export const useOfflineQueueStore = defineStore('offlineQueue', {
  state: () => ({
    items: [],
    syncing: false,
    online: true,
    initialized: false,
  }),
  getters: {
    pendingCount: (s) => s.items.length,
  },
  actions: {
    init() {
      if (this.initialized) return
      this.initialized = true
      this.items = readQueue()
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
    enqueueInterventionSave(interventionId, payload) {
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
    async sync() {
      if (this.syncing || !this.items.length) return { synced: 0, failed: 0 }
      if (typeof navigator !== 'undefined' && navigator.onLine === false) {
        this.online = false
        return { synced: 0, failed: 0 }
      }
      this.syncing = true
      let synced = 0
      let failed = 0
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
          if (!error?.response) {
            // Toujours hors ligne : on garde l'élément pour la prochaine tentative.
            this.online = false
            break
          }
          // Rejet serveur définitif (4xx/5xx) : on retire pour ne pas bloquer la file.
          this.items = this.items.filter((i) => i.id !== item.id)
          this.persist()
          failed += 1
        }
      }
      this.syncing = false
      return { synced, failed }
    },
  },
})
