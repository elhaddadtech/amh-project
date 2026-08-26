import { defineStore } from 'pinia'
import http from '../api/http'

export const useInterventionStore = defineStore('intervention', {
  state: () => ({
    current: null,
    form: {},
    loading: false,
  }),
  actions: {
    async fetchOne(id) {
      this.loading = true
      try {
        const { data } = await http.get(`/interventions/${id}`)
        this.current = data.data ?? data
        return this.current
      } finally {
        this.loading = false
      }
    },
    async save(id, payload) {
      const { data } = await http.put(`/interventions/${id}`, payload)
      const body = data.data ?? data
      this.current = body
      return body
    },
    async terminer(id) {
      const { data } = await http.post(`/interventions/${id}/terminer`)
      return data
    },
  async rejeterDemande(id, payload) {
    const { data } = await http.post(`/interventions/${id}/rejeter-demande`, payload)
    const body = data.data ?? data
    this.current = body
    return body
  },
  async renvoyerTest1000m(id) {
    const { data } = await http.post(`/interventions/${id}/renvoyer-test-1000m`)
    return data
  },
    async uploadPhoto(interventionId, formData) {
      const { data } = await http.post(`/interventions/${interventionId}/photos`, formData, {
        skipLoadingBar: true,
        transformRequest: [(payload, headers) => {
          if (payload instanceof FormData) {
            delete headers['Content-Type']
          }
          return payload
        }],
      })
      return data
    },
    async deletePhoto(photoId) {
      await http.delete(`/photos-vehicule/${photoId}`)
    },
  },
})
