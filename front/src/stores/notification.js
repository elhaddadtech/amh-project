import { defineStore } from 'pinia'
import { Notify } from 'quasar'

const toastDefaults = {
  position: 'top-right',
  timeout: 4000,
}

export const useNotificationStore = defineStore('notification', {
  actions: {
    success(message) {
      Notify.create({ type: 'positive', message, ...toastDefaults })
    },
    error(message) {
      Notify.create({ type: 'negative', message, ...toastDefaults })
    },
    warning(message) {
      Notify.create({ type: 'warning', message, ...toastDefaults })
    },
    info(message) {
      Notify.create({ type: 'info', message, ...toastDefaults })
    },
  },
})
