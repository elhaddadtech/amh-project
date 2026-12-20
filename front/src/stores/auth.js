import { defineStore } from 'pinia'
import http, { TOKEN_KEY } from '../api/http'

/**
 * Identité de l'appareil client (contrôle d'accès backend `authorized_devices`).
 * - APK Android   : UUID natif @capacitor/device (stable par installation)
 * - Windows .exe  : UUID généré persistant dans le localStorage Tauri
 * - Navigateur    : UUID généré persistant dans le localStorage
 * L'interceptor de `http.js` ajoute les en-têtes X-Device-UUID / -Name / -Platform
 * à chaque requête, y compris /login.
 */
const DEVICE_UUID_KEY = 'device_uuid'
const DEVICE_NAME_KEY = 'device_name'
const DEVICE_PLATFORM_KEY = 'device_platform'

export function detectDevicePlatform() {
  if (typeof window === 'undefined') return 'web'
  // APK Capacitor (Android)
  if (window.Capacitor?.isNativePlatform?.()) return 'android'
  // Desktop Tauri (.exe)
  if (window.__TAURI_INTERNALS__ || window.__TAURI__) return 'windows'
  return 'web'
}

function randomUuid() {
  try {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) return crypto.randomUUID()
  } catch {
    // fallback ci-dessous
  }
  return 'dev-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 11)
}

function defaultDeviceName(platform) {
  if (platform === 'android') return 'Appareil Android'
  if (platform === 'windows') return 'Poste Windows'
  return 'Navigateur web'
}

function readStored(key) {
  try {
    if (typeof localStorage !== 'undefined' && typeof localStorage.getItem === 'function') {
      return localStorage.getItem(key)
    }
  } catch {
    // environnement sans localStorage (tests)
  }
  return null
}

function writeStored(key, value) {
  try {
    if (typeof localStorage !== 'undefined' && typeof localStorage.setItem === 'function') {
      localStorage.setItem(key, value)
    }
  } catch {
    // quota / environnement restreint
  }
}

/** Enrichit nom + modèle de l'appareil (natif quand possible). */
async function enrichDeviceIdentity(platform) {
  let name = readStored(DEVICE_NAME_KEY) || defaultDeviceName(platform)
  if (platform === 'android') {
    try {
      const { Device } = await import('@capacitor/device')
      const info = await Device.getInfo()
      const label = [info?.manufacturer, info?.model].filter(Boolean).join(' ')
      if (label) name = label
    } catch {
      // plugin indisponible : nom par défaut conservé
    }
  } else if (platform === 'windows') {
    name = 'Poste Windows'
  }
  return name
}

// Une seule requête /user en vol : App.vue et le guard du routeur montent
// souvent en même temps et demandaient deux fois la même ressource.
let pendingFetchUser = null

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    deviceUuid: readStored(DEVICE_UUID_KEY),
    deviceName: readStored(DEVICE_NAME_KEY),
    devicePlatform: readStored(DEVICE_PLATFORM_KEY) || detectDevicePlatform(),
  }),

  getters: {
    isAuthenticated: () => !!sessionStorage.getItem(TOKEN_KEY),
    token: () => sessionStorage.getItem(TOKEN_KEY),
    deviceIdentifier: (state) => state.deviceUuid,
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
      // Identité appareil prête AVANT le POST /login (contrôle device.guard côté API)
      await this.ensureDeviceUuid()
      const { data } = await http.post('/login', { email, password })
      if (!data?.token) {
        throw new Error('Réponse invalide du serveur.')
      }
      sessionStorage.setItem(TOKEN_KEY, data.token)
      this.user = data.user ?? null
      // Dès que le token change, le plugin Android reprogramme son polling natif.
      void import('../api/nativeNotifications').then((m) => m.configureNativeNotifications(true))
      return data
    },

    async logout() {
      try {
        await http.post('/logout')
      } catch {
        // token peut déjà être invalide
      } finally {
        sessionStorage.removeItem(TOKEN_KEY)
        this.user = null
        // Arrêt du polling natif : plus de notification après déconnexion.
        void import('../api/nativeNotifications').then((m) => m.stopNativeNotifications())
        // On conserve device_uuid / device_name : identité matérielle, pas une donnée de session
      }
    },

    async fetchUser() {
      if (!sessionStorage.getItem(TOKEN_KEY)) {
        this.user = null
        return null
      }
      if (pendingFetchUser) return pendingFetchUser

      pendingFetchUser = (async () => {
        try {
          const { data } = await http.get('/user')
          this.user = data
          // S'assurer que l'identité appareil est prête pour les requêtes suivantes
          await this.ensureDeviceUuid()
          return data
        } finally {
          pendingFetchUser = null
        }
      })()

      return pendingFetchUser
    },

    /** Résout (une fois) l'UUID + nom + plateforme de l'appareil courant. */
    async ensureDeviceUuid() {
      const platform = detectDevicePlatform()
      if (platform !== this.devicePlatform) {
        this.devicePlatform = platform
        writeStored(DEVICE_PLATFORM_KEY, platform)
      }

      // 1. UUID déjà résolu (état ou localStorage)
      const uuid = this.deviceUuid || readStored(DEVICE_UUID_KEY)
      if (uuid) {
        this.deviceUuid = uuid
        if (!this.deviceName) {
          this.deviceName = await enrichDeviceIdentity(platform)
          writeStored(DEVICE_NAME_KEY, this.deviceName)
        }
        return uuid
      }

      // 2. UUID natif Capacitor (APK Android)
      if (platform === 'android') {
        try {
          const { Device } = await import('@capacitor/device')
          const id = await Device.getId()
          if (id?.identifier) {
            this.deviceUuid = id.identifier
            writeStored(DEVICE_UUID_KEY, id.identifier)
            this.deviceName = await enrichDeviceIdentity(platform)
            writeStored(DEVICE_NAME_KEY, this.deviceName)
            return id.identifier
          }
        } catch {
          // fallback UUID généré ci-dessous
        }
      }

      // 3. Fallback : UUID généré une seule fois puis persistant (web / Tauri)
      const generated = randomUuid()
      this.deviceUuid = generated
      writeStored(DEVICE_UUID_KEY, generated)
      this.deviceName = await enrichDeviceIdentity(platform)
      writeStored(DEVICE_NAME_KEY, this.deviceName)
      return generated
    },
  },
})
