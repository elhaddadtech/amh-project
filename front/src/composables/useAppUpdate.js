import { ref } from 'vue'
import { Capacitor } from '@capacitor/core'
import { App as CapacitorApp } from '@capacitor/app'
import { Browser } from '@capacitor/browser'
import pkg from '../../package.json'

const UPDATE_URL = 'https://raw.githubusercontent.com/elhaddadtech/amh-controle-releases/main/latest.json'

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

export function useAppUpdate() {
  const updateAvailable = ref(false)
  const checking = ref(false)
  const latestVersion = ref('')
  const releaseNotes = ref('')
  const downloadUrl = ref('')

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
      const res = await fetch(UPDATE_URL)
      if (!res.ok) return
      const data = await res.json()

      let url = ''
      if (isTauri()) {
        url = data.platforms?.['windows-x86_64']?.url || ''
      } else if (isAndroid()) {
        url = data.platforms?.android?.url || ''
      }

      if (!url) return

      const cmp = compareVersions(data.version, current)
      if (cmp > 0) {
        latestVersion.value = data.version
        releaseNotes.value = data.notes || ''
        downloadUrl.value = url
        updateAvailable.value = true
      }
    } catch {
    } finally {
      checking.value = false
    }
  }

  function download() {
    if (!downloadUrl.value) return

    if (isAndroid()) {
      Browser.open({ url: downloadUrl.value })
    } else if (isTauri()) {
      import('@tauri-apps/plugin-updater').then(({ check: tauriCheck, install }) => {
        tauriCheck().then((update) => {
          if (update?.available) {
            update.downloadAndInstall().then(() => {
              window.location.reload()
            })
          }
        })
      })
    } else {
      window.open(downloadUrl.value, '_blank')
    }
  }

  async function checkAndNotify() {
    await check()
    return updateAvailable.value
  }

  return {
    updateAvailable,
    checking,
    latestVersion,
    releaseNotes,
    downloadUrl,
    check,
    download,
    checkAndNotify,
  }
}
