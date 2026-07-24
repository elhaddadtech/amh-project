import { defineStore } from 'pinia'
import http from '../api/http'

export const useMailboxStore = defineStore('mailbox', {
  state: () => ({
    unreadCount: 0,
    broadcastUnreadCount: 0,
    messages: [],
    messagables: [],
    meta: null,
    loading: false,
    sending: false,
  }),
  actions: {
    async fetchUnreadCount() {
      const { data } = await http.get('/messages/unread-count', { skipLoadingBar: true })
      this.unreadCount = typeof data.count === 'number' ? data.count : 0
      this.broadcastUnreadCount =
        typeof data.broadcast_unread === 'number' ? data.broadcast_unread : 0
      return this.unreadCount
    },

    async fetchMessages({ demandeId, page = 1, sort = 'desc' } = {}) {
      this.loading = true
      try {
        const params = { page, per_page: 30, sort }
        if (demandeId != null && demandeId !== '') {
          params.demande_id = demandeId
        }
        const { data } = await http.get('/messages', { params, skipLoadingBar: true })
        this.messages = Array.isArray(data.data) ? data.data : []
        this.meta = data.meta ?? null
        return data
      } finally {
        this.loading = false
      }
    },

    async fetchMessagables(demandeId) {
      const { data } = await http.get(`/demandes/${demandeId}/messagables`, { skipLoadingBar: true })
      const list = Array.isArray(data.data) ? data.data : []
      this.messagables = list
      return list
    },

    async sendMessage(payload) {
      this.sending = true
      try {
        const { data } = await http.post('/messages', payload, { skipLoadingBar: true })
        await this.fetchUnreadCount()
        return data
      } finally {
        this.sending = false
      }
    },

    async markRead(messageId) {
      const { data } = await http.patch(`/messages/${messageId}/lu`, {}, { skipLoadingBar: true })
      await this.fetchUnreadCount()
      const updated = data.data ?? data
      const i = this.messages.findIndex((m) => m.id === messageId)
      if (i !== -1) {
        this.messages[i] = { ...this.messages[i], ...updated }
      }
      return updated
    },
  },
})
