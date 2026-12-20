import axios from 'axios'
import { LoadingBar, Notify } from 'quasar'
import pkg from '../../package.json'

const TOKEN_KEY = 'amh_token'

let loadingBarCount = 0
let backgroundRequestCount = 0
let handlingUnauthorized = false
let lastNetworkErrorAt = 0
let lastNetworkErrorMessage = ''
let inFlightCount = 0
const idleWaiters = new Set()

function loadingBarStart() {
  loadingBarCount += 1
  if (loadingBarCount === 1) {
    LoadingBar.start()
  }
}

function loadingBarStop() {
  loadingBarCount = Math.max(0, loadingBarCount - 1)
  if (loadingBarCount === 0) {
    LoadingBar.stop()
  }
}

/** Signale la fin d'une requête : débloque les attentes d'inactivité réseau. */
function requestFinished() {
  inFlightCount = Math.max(0, inFlightCount - 1)
  if (inFlightCount > 0) return
  for (const waiter of [...idleWaiters]) {
    if (waiter.done) continue
    waiter.done = true
    clearTimeout(waiter.timer)
    idleWaiters.delete(waiter)
    waiter.resolve(true)
  }
}

/**
 * Attend qu'aucune requête HTTP ne soit en cours (données initiales chargées).
 * Résout `true` si le réseau est calme, `false` si le délai est dépassé.
 * @param {number} timeoutMs
 * @returns {Promise<boolean>}
 */
export function whenHttpIdle(timeoutMs = 10000) {
  if (inFlightCount === 0) return Promise.resolve(true)
  return new Promise((resolve) => {
    const waiter = { done: false, resolve }
    waiter.timer = setTimeout(() => {
      if (waiter.done) return
      waiter.done = true
      idleWaiters.delete(waiter)
      resolve(false)
    }, timeoutMs)
    idleWaiters.add(waiter)
  })
}

export async function runHttpInBackground(callback) {
  backgroundRequestCount += 1
  try {
    return await callback()
  } finally {
    backgroundRequestCount = Math.max(0, backgroundRequestCount - 1)
  }
}

const http = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

http.interceptors.request.use((config) => {
  inFlightCount += 1
  if (backgroundRequestCount > 0) {
    config.skipLoadingBar = true
  }
  if (loadingBarCount === 0 && !config.skipLoadingBar) {
    loadingBarStart()
  }
  const token = sessionStorage.getItem(TOKEN_KEY)
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  // Identité de l'appareil (contrôle d'accès backend `authorized_devices`) :
  // X-Device-UUID / X-Device-Name / X-Device-Platform sur TOUTES les requêtes.
  let deviceUuid = null
  try {
    deviceUuid = localStorage.getItem('device_uuid')
    if (!deviceUuid && typeof crypto !== 'undefined' && crypto.randomUUID) {
      deviceUuid = crypto.randomUUID()
      localStorage.setItem('device_uuid', deviceUuid)
    }
  } catch {
    deviceUuid = null
  }
  if (deviceUuid) {
    config.headers['X-Device-UUID'] = deviceUuid
    try {
      const deviceName = localStorage.getItem('device_name')
      const devicePlatform = localStorage.getItem('device_platform')
      if (deviceName) config.headers['X-Device-Name'] = deviceName
      if (devicePlatform) config.headers['X-Device-Platform'] = devicePlatform
      config.headers['X-Device-App-Version'] = pkg.version
    } catch {
      // localStorage restreint : UUID seul suffit
    }
  }
  // Évite Content-Type: application/json sans corps (ex. DELETE) : certains serveurs / PHP mal interprètent.
  const m = String(config.method || 'get').toLowerCase()
  if (typeof FormData !== 'undefined' && config.data instanceof FormData) {
    delete config.headers['Content-Type']
  }
  if ((m === 'get' || m === 'delete' || m === 'head') && config.data === undefined) {
    delete config.headers['Content-Type']
  }
  return config
})

http.interceptors.response.use(
  (response) => {
    if (!response.config.skipLoadingBar) {
      loadingBarStop()
    }
    requestFinished()
    return response
  },
  (error) => {
    if (error.config && !error.config.skipLoadingBar) {
      loadingBarStop()
    }
    requestFinished()
    if (error.response?.status === 401) {
      sessionStorage.removeItem(TOKEN_KEY)
      if (!handlingUnauthorized) {
        handlingUnauthorized = true
        Notify.create({
          type: 'warning',
          message: 'Votre session a expiré, reconnectez-vous.',
          timeout: 2500,
        })
      }
      if (typeof window !== 'undefined' && !window.location.pathname.includes('/connexion')) {
        window.location.href = '/connexion'
      } else {
        window.setTimeout(() => {
          handlingUnauthorized = false
        }, 1000)
      }
      return Promise.reject(error)
    }

    const cfg = error.config || {}
    const status = error.response?.status
    const isNetwork = !error.response
    const isTimeout = error.code === 'ECONNABORTED' || error.code === 'ETIMEDOUT'
    const isServer = typeof status === 'number' && status >= 500
    if ((isNetwork || isTimeout || isServer) && !cfg.skipErrorNotify) {
      const message = isTimeout
        ? 'Délai dépassé : le serveur répond trop lentement.'
        : isNetwork
          ? 'Connexion au serveur impossible. Vérifiez le réseau.'
          : 'Erreur serveur. Réessayez plus tard.'
      const now = Date.now()
      if (message !== lastNetworkErrorMessage || now - lastNetworkErrorAt > 4000) {
        lastNetworkErrorMessage = message
        lastNetworkErrorAt = now
        Notify.create({
          type: 'negative',
          icon: isNetwork ? 'wifi_off' : 'error_outline',
          message,
          timeout: 7000,
          position: 'top-right',
          actions: cfg.url
            ? [
                {
                  label: 'Réessayer',
                  color: 'white',
                  handler: () => {
                    const retryConfig = { ...cfg, skipErrorNotify: true }
                    http.request(retryConfig)
                      .then(() => {
                        Notify.create({ type: 'positive', message: 'Connexion rétablie.', timeout: 2000 })
                      })
                      .catch(() => {})
                  },
                },
              ]
            : [],
        })
      }
    }
    return Promise.reject(error)
  },
)

/**
 * Message utilisateur à partir d’une erreur Axios (API Laravel JSON ou HTML d’erreur).
 */
export function getApiErrorMessage(error, fallback = 'Une erreur est survenue.') {
  const res = error?.response
  if (!res) {
    if (error?.code === 'ECONNABORTED' || error?.code === 'ETIMEDOUT') {
      return 'Délai dépassé : le serveur répond trop lentement.'
    }
    if (error?.message) return 'Connexion au serveur impossible. Vérifiez le réseau.'
    return fallback
  }
  const d = res.data
  if (typeof d === 'string' && d.trim()) {
    const stripped = d.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim()
    if (stripped) return stripped.slice(0, 280)
  }
  if (d && typeof d === 'object') {
    if (typeof d.message === 'string' && d.message) return d.message
    if (typeof d.error === 'string' && d.error) return d.error
  }
  const st = res.status
  if (st === 403) return 'Action non autorisée.'
  if (st === 404) return 'Ressource introuvable.'
  if (st === 405) return 'Méthode non autorisée par le serveur.'
  if (st >= 500) return 'Erreur serveur. Réessayez plus tard.'
  return fallback
}

export { TOKEN_KEY }
export default http
