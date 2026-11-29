import { Capacitor, registerPlugin } from '@capacitor/core'

const AmhNotification = registerPlugin('AmhNotification')

let configuredKey = null

/** Uniquement sur l'APK Android : le polling classique reste le fallback web/Windows. */
export function nativeNotificationsAvailable() {
  if (typeof window === 'undefined') return false
  try {
    return Capacitor.getPlatform() === 'android' && !!window.Capacitor?.isNativePlatform?.()
  } catch {
    return false
  }
}

function readStored(key, fallback = '') {
  try {
    return localStorage.getItem(key) || fallback
  } catch {
    return fallback
  }
}

/**
 * Transmet au natif le token Sanctum courant et l'identité de l'appareil.
 * Le natif programme alors son propre polling, indépendant du WebView.
 */
export async function configureNativeNotifications(force = false) {
  if (!nativeNotificationsAvailable()) return false

  const token = readStored('amh_token')
  if (!token) {
    await stopNativeNotifications()
    return false
  }

  const apiUrl = (import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api').replace(/\/+$/, '')
  const deviceUuid = readStored('device_uuid')
  const deviceName = readStored('device_name', 'Appareil Android')
  const devicePlatform = readStored('device_platform', 'android')
  const soundEnabled = true

  const key = [token, apiUrl, deviceUuid, soundEnabled].join('|')
  if (!force && key === configuredKey) return true

  try {
    await AmhNotification.configure({
      apiUrl,
      token,
      deviceUuid,
      deviceName,
      devicePlatform,
      soundEnabled,
    })
    configuredKey = key
    return true
  } catch {
    return false
  }
}

export async function stopNativeNotifications() {
  configuredKey = null
  if (!nativeNotificationsAvailable()) return
  try {
    await AmhNotification.stop()
  } catch {
    // plugin indisponible : rien à nettoyer
  }
}

/** Ouvre la demande concernée quand l'utilisateur tape sur la notification. */
export async function watchNativeNotificationTaps(router) {
  if (!nativeNotificationsAvailable()) return

  const handleTap = (data) => {
    const demandeId = data?.demande_id
    router.push({
      path: '/demandes',
      query: demandeId ? { demande_id: String(demandeId) } : {},
    })
    // L'événement peut aussi avoir été mis en attente par le natif au démarrage
    // à froid : on purge cette copie pour éviter un second retour plus tard.
    void AmhNotification.consumeTap().catch(() => {})
  }

  try {
    await AmhNotification.addListener('amhNotificationTap', handleTap)

    // Si l'APK a été tué par le tap, l'événement natif précède le listener JS :
    // on récupère ici le demande_id mis en attente dans les préférences Android.
    const pending = await AmhNotification.consumeTap()
    if (pending?.demande_id) handleTap(pending)
  } catch {
    // écoute déjà en place ou plugin indisponible
  }
}
