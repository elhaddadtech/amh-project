import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { VueQueryPlugin, QueryClient } from '@tanstack/vue-query'
import { Quasar, Notify, LoadingBar, Dialog } from 'quasar'
import Toast from 'vue-toastification'
import '@quasar/extras/material-icons/material-icons.css'
import 'quasar/src/css/index.sass'
import 'vue-toastification/dist/index.css'
import './style.css'
import App from './App.vue'
import router from './router'

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30 * 1000,
      gcTime: 5 * 60 * 1000,
      retry: 1,
      refetchOnWindowFocus: true,
    },
  },
})

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(VueQueryPlugin, { queryClient })
LoadingBar.setDefaults({
  color: 'primary',
  size: '4px',
  position: 'top',
})

app.use(Quasar, {
  plugins: { Notify, LoadingBar, Dialog },
  config: {
    dark: true
  }
})
app.use(Toast, {
  position: 'top-right',
  timeout: 4000,
  hideProgressBar: false,
  closeOnClick: true,
})

app.use(router)
app.mount('#app')
