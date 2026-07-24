import { defineStore } from 'pinia'

/** Incrémenté périodiquement (layout) et au clic « Actualiser » — voir useDataRefreshListener (pages visibles seulement). */
export const useDataRefreshStore = defineStore('dataRefresh', {
  state: () => ({
    tick: 0,
  }),
  actions: {
    bump() {
      this.tick += 1
    },
  },
})
