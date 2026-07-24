import { defineStore } from 'pinia'
import http, { TOKEN_KEY } from '../api/http'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
  }),

  getters: {
    isAuthenticated: () => !!localStorage.getItem(TOKEN_KEY),
    token: () => localStorage.getItem(TOKEN_KEY),
  },

  actions: {
    hasRole(roles) {
      const r = this.user?.role
      if (!r) return false
      const list = Array.isArray(roles) ? roles : [roles]
      return list.includes(r)
    },

    hasAnyRole(roles) {
      return this.hasRole(roles)
    },

    async login(email, password) {
      const { data } = await http.post('/login', { email, password })
      if (!data?.token) {
        throw new Error('Réponse invalide du serveur.')
      }
      localStorage.setItem(TOKEN_KEY, data.token)
      this.user = data.user ?? null
      return data
    },

    async logout() {
      try {
        await http.post('/logout')
      } catch {
        // token peut déjà être invalide
      } finally {
        localStorage.removeItem(TOKEN_KEY)
        this.user = null
      }
    },

    async fetchUser() {
      if (!localStorage.getItem(TOKEN_KEY)) {
        this.user = null
        return null
      }
      const { data } = await http.get('/user')
      this.user = data
      return data
    },
  },
})
