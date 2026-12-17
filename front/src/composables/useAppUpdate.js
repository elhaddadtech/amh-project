import { ref } from 'vue'
import { Capacitor, registerPlugin } from '@capacitor/core'
import { App as CapacitorApp } from '@capacitor/app'
import { Browser } from '@capacitor/browser'
import pkg from '../../package.json'
import http from '../api/http'

const UPDATE_URL = 'https://raw.githubusercontent.com/elhaddadtech/amh-controle-releases/main/latest.json'
// Remote APK auto-update enabled (downloads latest.json android URL and opens installer).
const ANDROID_REMOTE_UPDATE_ENABLED = true

function isTauri() {
  return typeof window !== 'undefined' && window.__TAURI_INTERNALS__
}

function isAndroid() {
  return Capacitor.getPlatform() === 'android'
}

function isCapacitor() {
  return Capacitor.isNativePlatform()
}

function compareVersions(a, b) {
  const pa = a.split('.').map(Number)
  const pb = b.split('.').map(Number)
  for (let i = 0; i < Math.max(pa.length, pb.length); i++) {
    const na = pa[i] || 0
    const nb = pb[i] || 0
    if (na > nb) return 1
    if (na < nb) return -1
  }
  return 0
}

function formatError(e, fallback = 'Erreur pendant l’installation') {
  if (typeof e === 'string' && e.trim()) return e
  const msg = e?.message || e?.toString?.()
  if (msg && msg !== '[object Object]') return msg
  try {
    const json = JSON.stringify(e)
    if (json && json !== '{}' && json !== '"null"') return json
  } catch {
  }
  return fallback
}

const AmhUpdater = Capacitor.isNativePlatform()
  ? registerPlugin('AmhUpdater', { android: true })
  : null

// État partagé (singleton) pour que le bouton du menu et l'auto-vérification restent synchronisés.
const updateAvailable = ref(false)
const checking = ref(false)
const downloading = ref(false)
const downloadProgress = ref(0)
const downloadStatus = ref('') // 'downloading' | 'installing' | 'error' | ''
const downloadError = ref('')
const latestVersion = ref('')
const releaseNotes = ref('')
const downloadUrl = ref('')

export function useAppUpdate() {

  async function getCurrentVersion() {
    if (isCapacitor()) {
      try {
        const info = await CapacitorApp.getInfo()
        return info.version
      } catch {
        return pkg.version
      }
    }
    return pkg.version
  }

  async function check() {
    checking.value = true
    try {
      const current = await getCurrentVersion()
      let found = false

      // 1. Dépôt public (GitHub latest.json)
      try {
        const res = await fetch(UPDATE_URL)
        if (res.ok) {
          const data = await res.json()
          let url = ''
          if (isTauri()) {
            url = data.platforms?.['windows-x86_64']?.url || ''
          } else if (isAndroid() && ANDROID_REMOTE_UPDATE_ENABLED) {
            url = data.platforms?.android?.url || ''
          }
          if (url) {
            const cmp = compareVersions(data.version, current)
            if (cmp > 0) {
              latestVersion.value = data.version
              releaseNotes.value = data.notes || ''
              downloadUrl.value = url
              updateAvailable.value = true
              found = true
            }
          }
        }
      } catch {
      }

      // 2. Dossier partagé du backend (solution de repli)
      if (!found) {
        try {
          const { data } = await http.get('/shared-files')
          const platformKey = isTauri() ? 'windows' : (isAndroid() ? 'android' : null)
          const latestFile = platformKey ? data?.latest?.[platformKey] : null
          if (latestFile?.url && latestFile?.version) {
            const cmp = compareVersions(latestFile.version, current)
            if (cmp > 0) {
              latestVersion.value = latestFile.version
              releaseNotes.value = `Fichier partagé : ${latestFile.name}`
              downloadUrl.value = latestFile.url
              updateAvailable.value = true
              found = true
            }
          }
        } catch {
        }
      }

      if (!found) {
        updateAvailable.value = false
        latestVersion.value = ''
        releaseNotes.value = ''
        downloadUrl.value = ''
      }
    } finally {
      checking.value = false
    }
  }

  function resetDownloadState() {
    downloading.value = false
    downloadProgress.value = 0
    downloadStatus.value = ''
    downloadError.value = ''
  }

  function download() {
    if (!downloadUrl.value) return
    resetDownloadState()
    downloading.value = true

    if (isAndroid()) {
      downloadAndroid()
    } else if (isTauri()) {
      if (String(downloadUrl.value).includes('/storage/shared/')) {
        window.open(downloadUrl.value, '_blank')
        downloading.value = false
      } else {
        downloadTauri()
      }
    } else {
      window.open(downloadUrl.value, '_blank')
      downloading.value = false
    }
  }

  function downloadTauri() {
    Promise.all([
      import('@tauri-apps/plugin-updater'),
      import('@tauri-apps/plugin-process'),
    ])
      .then(([{ check: tauriCheck }, { relaunch }]) => tauriCheck())
      .then(async (update) => {
        if (!update) {
          downloadStatus.value = 'error'
          downloadError.value = 'Aucune mise à jour trouvée'
          downloading.value = false
          return
        }
        try {
          downloadStatus.value = 'downloading'
          downloadProgress.value = 0
          let totalBytes = 0
          let downloadedBytes = 0
          await update.downloadAndInstall((event) => {
            if (event.event === 'Started') {
              downloadStatus.value = 'downloading'
              downloadProgress.value = 0
              totalBytes = Number(event.data.contentLength || 0)
              downloadedBytes = 0
            } else if (event.event === 'Progress') {
              downloadedBytes += Number(event.data.chunkLength || 0)
              if (totalBytes > 0) {
                downloadProgress.value = Math.min(100, Math.round((downloadedBytes / totalBytes) * 100))
              }
            } else if (event.event === 'Finished') {
              downloadProgress.value = 100
              downloadStatus.value = 'installing'
            }
          })
          downloadStatus.value = 'installing'
          downloadProgress.value = 100
          await relaunch()
        } catch (e) {
          console.error('[AMH] Tauri update error:', e)
          downloadStatus.value = 'error'
          downloadError.value = formatError(e)
          downloading.value = false
        }
      })
      .catch((e) => {
        console.error('[AMH] Tauri update failed:', e)
        downloadStatus.value = 'error'
        downloadError.value = formatError(e)
        downloading.value = false
      })
  }

  function downloadAndroid() {
    if (!AmhUpdater) {
      Browser.open({ url: downloadUrl.value })
      downloading.value = false
      return
    }
    try {
      AmhUpdater.addListener('amhUpdateProgress', (data) => {
        const status = data?.status || ''
        if (status === 'downloading') {
          downloadStatus.value = 'downloading'
          downloadProgress.value = Number(data.progress || 0)
        } else if (status === 'installing') {
          downloadStatus.value = 'installing'
          downloadProgress.value = 100
        } else if (status === 'error') {
          downloadStatus.value = 'error'
          downloadError.value = formatError(data?.error, 'Erreur de téléchargement')
          downloading.value = false
        }
      })
      AmhUpdater.downloadAndInstall({ url: downloadUrl.value })
        .then(() => {
          downloadStatus.value = 'installing'
          downloadProgress.value = 100
        })
        .catch((e) => {
          downloadStatus.value = 'error'
          downloadError.value = formatError(e, 'Erreur de téléchargement')
          downloading.value = false
        })
    } catch (e) {
      downloadStatus.value = 'error'
      downloadError.value = formatError(e, 'Erreur de téléchargement')
      downloading.value = false
    }
  }

  async function checkAndNotify() {
    await check()
    return updateAvailable.value
  }

  return {
    updateAvailable,
    checking,
    downloading,
    downloadProgress,
    downloadStatus,
    downloadError,
    latestVersion,
    releaseNotes,
    downloadUrl,
    check,
    download,
    checkAndNotify,
  }
}
