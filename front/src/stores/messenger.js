import { defineStore } from 'pinia'
import http from '../api/http'

function normalizeMessageList(raw) {
  if (Array.isArray(raw)) return raw
  if (raw && Array.isArray(raw.data)) return raw.data
  return []
}

export const useMessengerStore = defineStore('messenger', {
  state: () => ({
    listLoading: false,
    conversations: [],
    listSearch: '',
    detailLoading: false,
    activeId: null,
    conversation: null,
    messages: [],
    messagesMeta: null,
    oldestLoadedPage: null,
    sending: false,
  }),

  actions: {
    /**
     * @param {string} q
     * @param {{ silent?: boolean }} options  silent=true : pas de listLoading (poll / refresh en arrière-plan)
     */
    async fetchList(q = '', { silent = false } = {}) {
      if (!silent) {
        this.listLoading = true
      }
      this.listSearch = q || ''
      try {
        const params = {}
        if (q && String(q).trim()) params.q = String(q).trim()
        const { data } = await http.get('/conversations', { params, skipLoadingBar: true })
        this.conversations = Array.isArray(data.data) ? data.data : []
        return data
      } finally {
        if (!silent) {
          this.listLoading = false
        }
      }
    },

    async openConversation(conversationId, { perPage = 60, page, silent = false } = {}) {
      if (!silent) {
        this.detailLoading = true
      }
      this.activeId = conversationId
      try {
        const params = { per_page: perPage }
        if (page != null) params.page = page
        const { data } = await http.get(`/conversations/${conversationId}`, { params, skipLoadingBar: true })
        this.applyConversationPayload(data)
        return data
      } finally {
        if (!silent) {
          this.detailLoading = false
        }
      }
    },

    applyConversationPayload(data) {
      this.conversation = data.conversation ?? null
      const list = normalizeMessageList(data.messages)
      this.messages = list
      this.messagesMeta = data.meta ?? null
      const cur = data.meta?.current_page
      this.oldestLoadedPage = typeof cur === 'number' ? cur : 1
    },

    /**
     * Rafraîchit le fil actif (dernière page) sans réinitialiser le chargement complet — pour le polling.
     */
    async refreshActiveThread({ perPage = 80 } = {}) {
      const id = this.activeId
      if (!id) return null
      const { data } = await http.get(`/conversations/${id}`, {
        params: { per_page: perPage, page: 'last' },
        skipLoadingBar: true,
      })
      const incoming = normalizeMessageList(data.messages)
      if (data.conversation) {
        this.conversation = data.conversation
      }
      const local = this.messages
      if (incoming.length === 0) {
        this.messagesMeta = data.meta ?? this.messagesMeta
        return data
      }
      if (local.length === 0) {
        this.messages = incoming
        this.messagesMeta = data.meta ?? null
        const cur = data.meta?.current_page
        this.oldestLoadedPage = typeof cur === 'number' ? cur : 1
        return data
      }
      const lastLocalId = local[local.length - 1]?.id
      const idx = incoming.findIndex((m) => m.id === lastLocalId)
      if (idx === -1) {
        const byId = new Map(local.map((m) => [m.id, m]))
        for (const m of incoming) {
          byId.set(m.id, m)
        }
        this.messages = [...byId.values()].sort((a, b) => Number(a.id) - Number(b.id))
      } else if (idx < incoming.length - 1) {
        this.messages = [...local, ...incoming.slice(idx + 1)]
      }
      this.messagesMeta = data.meta ?? this.messagesMeta
      return data
    },

    async prependOlderMessages() {
      const id = this.activeId
      const meta = this.messagesMeta
      if (!id || !meta || this.oldestLoadedPage == null || this.oldestLoadedPage <= 1) {
        return null
      }
      const prev = this.oldestLoadedPage - 1
      const { data } = await http.get(`/conversations/${id}`, {
        params: { page: prev, per_page: meta.per_page || 60 },
        skipLoadingBar: true,
      })
      const older = normalizeMessageList(data.messages)
      if (older.length) {
        this.messages = [...older, ...this.messages]
      }
      this.messagesMeta = data.meta ?? meta
      this.oldestLoadedPage = prev
      return data
    },

    async sendMessage(conversationId, message) {
      this.sending = true
      try {
        const { data } = await http.post(
          `/conversations/${conversationId}/messages`,
          { message },
          { skipLoadingBar: true },
        )
        const row = data.data
        if (row) this.messages.push(row)
        await this.fetchList(this.listSearch, { silent: true })
        return row
      } finally {
        this.sending = false
      }
    },

    async ensureDefaultConversation(demandeId) {
      const { data } = await http.post(
        `/demandes/${demandeId}/messenger/default-conversation`,
        {},
        { skipLoadingBar: true },
      )
      await this.fetchList(this.listSearch || '', { silent: true })
      return data.data
    },

    async fetchBroadcasts() {
      const { data } = await http.get('/broadcast-messages', { skipLoadingBar: true })
      return Array.isArray(data.data) ? data.data : []
    },

    async sendBroadcast({ sujet, message }) {
      const { data } = await http.post('/broadcast-messages', { sujet, message }, { skipLoadingBar: true })
      return data.data
    },

    async markBroadcastRead(broadcastId) {
      await http.post(`/broadcast-messages/${broadcastId}/read`, {}, { skipLoadingBar: true })
    },

    async deleteBroadcast(broadcastId) {
      await http.post(`/broadcast-messages/${broadcastId}/delete`, {}, { skipLoadingBar: true })
    },

    async deleteManyBroadcasts(broadcastIds) {
      const ids = Array.isArray(broadcastIds)
        ? [...new Set(broadcastIds.map((x) => Number(x)).filter((x) => x > 0))]
        : []
      if (!ids.length) return { deleted_count: 0 }
      const { data } = await http.post(
        '/broadcast-messages/bulk-delete',
        { broadcast_ids: ids },
        { skipLoadingBar: true },
      )
      return data
    },

    async createConversation(payload) {
      const { data } = await http.post('/conversations', payload, { skipLoadingBar: true })
      await this.fetchList(this.listSearch || '', { silent: true })
      return {
        summary: data.data,
        existing: Boolean(data.meta?.existing),
      }
    },

    async addParticipants(conversationId, userIds) {
      const { data } = await http.post(
        `/conversations/${conversationId}/participants`,
        { user_ids: userIds },
        { skipLoadingBar: true },
      )
      if (data.conversation) this.conversation = data.conversation
      await this.fetchList(this.listSearch, { silent: true })
      return data
    },

    async deleteConversation(conversationId) {
      await http.post(`/conversations/${conversationId}/delete`, {}, { skipLoadingBar: true })
      if (Number(this.activeId) === Number(conversationId)) {
        this.clearDetail()
      }
      this.conversations = this.conversations.filter((c) => Number(c.id) !== Number(conversationId))
    },

    async deleteAllConversations() {
      const { data } = await http.delete('/conversations', { skipLoadingBar: true })
      this.clearDetail()
      this.conversations = []
      return data
    },

    async pruneConversations({ olderThanDays, emptyOnly }) {
      const { data } = await http.post(
        '/conversations/prune',
        {
          older_than_days: olderThanDays,
          empty_only: !!emptyOnly,
        },
        { skipLoadingBar: true },
      )
      await this.fetchList(this.listSearch || '', { silent: true })
      return data
    },

    async deleteManyConversations(conversationIds) {
      const ids = Array.isArray(conversationIds)
        ? [...new Set(conversationIds.map((x) => Number(x)).filter((x) => x > 0))]
        : []
      if (!ids.length) return { deleted_count: 0 }
      let deletedCount = 0
      for (const id of ids) {
        try {
          await http.post(`/conversations/${id}/delete`, {}, { skipLoadingBar: true })
          deletedCount += 1
        } catch {
          // On continue pour supprimer le maximum possible.
        }
      }
      if (this.activeId && ids.includes(Number(this.activeId))) {
        this.clearDetail()
      }
      this.conversations = this.conversations.filter((c) => !ids.includes(Number(c.id)))
      return {
        message: 'Conversations supprimées.',
        deleted_count: deletedCount,
      }
    },

    patchConversationInList(summary) {
      if (!summary?.id) return
      const i = this.conversations.findIndex((c) => c.id === summary.id)
      if (i === -1) {
        this.conversations = [summary, ...this.conversations]
        return
      }
      this.conversations[i] = { ...this.conversations[i], ...summary }
    },

    clearDetail() {
      this.activeId = null
      this.conversation = null
      this.messages = []
      this.messagesMeta = null
      this.oldestLoadedPage = null
    },
  },
})
