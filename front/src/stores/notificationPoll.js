import { defineStore } from 'pinia'
import http from '../api/http'

export const useNotificationPollStore = defineStore('notificationPoll', {
  state: () => ({
    notifications: [],
    unreadCount: 0,
    soundsEnabled: true,
    loading: false,
    lastPollAt: null,
    knownIds: new Set(),
  }),
  actions: {
    async poll() {
      if (this.loading) return []
      this.loading = true
      try {
        const { data } = await http.get('/notifications/pending', { skipLoadingBar: true })
        const list = Array.isArray(data.notifications) ? data.notifications : []
        this.unreadCount = typeof data.unread_count === 'number' ? data.unread_count : 0
        this.soundsEnabled = data.sounds_enabled !== false

        const newItems = []
        for (const n of list) {
          if (!this.knownIds.has(n.id)) {
            newItems.push(n)
          }
        }
        this.notifications = list
        this.knownIds = new Set(list.map((n) => n.id))
        this.lastPollAt = new Date()
        return newItems
      } catch {
        return []
      } finally {
        this.loading = false
      }
    },

    async fetchUnreadCount() {
      try {
        const { data } = await http.get('/notifications/unread-count', { skipLoadingBar: true })
        this.unreadCount = typeof data.unread_count === 'number' ? data.unread_count : 0
      } catch {
        // silent
      }
    },

    async markRead(id) {
      try {
        await http.post(`/notifications/${id}/read`, {}, { skipLoadingBar: true })
        this.notifications = this.notifications.filter((n) => n.id !== id)
        this.unreadCount = Math.max(0, this.unreadCount - 1)
        this.knownIds.delete(id)
      } catch {
        // silent
      }
    },

    async markAllRead() {
      try {
        await http.post('/notifications/read-all', {}, { skipLoadingBar: true })
        this.notifications = []
        this.unreadCount = 0
        this.knownIds.clear()
      } catch {
        // silent
      }
    },
  },
})
