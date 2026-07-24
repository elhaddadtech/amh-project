import { watch, ref, onMounted, onActivated, onDeactivated, onUnmounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useDataRefreshStore } from '../stores/dataRefresh'
import { runHttpInBackground } from '../api/http'

/**
 * Ré-exécute `callback` à chaque tick global (auto ou bouton Actualiser).
 * Avec `<keep-alive>`, seules les vues **actuellement affichées** rechargent :
 * les instances mises en cache ne déclenchent pas d’appels API en arrière-plan.
 */
export function useDataRefreshListener(callback) {
  const store = useDataRefreshStore()
  const { tick } = storeToRefs(store)
  const listenerActive = ref(true)

  onMounted(() => {
    listenerActive.value = true
  })
  onActivated(() => {
    listenerActive.value = true
  })
  onDeactivated(() => {
    listenerActive.value = false
  })
  onUnmounted(() => {
    listenerActive.value = false
  })

  watch(tick, () => {
    if (!listenerActive.value) return
    runHttpInBackground(() => Promise.resolve(callback({ background: true }))).catch(() => {})
  })
}
