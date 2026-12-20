import { createBlobFileSaver, saveBlobAsFile } from './saveBlobAsFile'

/**
 * @param {Blob} blob
 */
async function blobStartsWithPdfMagic(blob) {
  if (!(blob instanceof Blob) || blob.size < 5) return false
  const buf = await blob.slice(0, 5).arrayBuffer()
  const u = new Uint8Array(buf)
  return u[0] === 0x25 && u[1] === 0x50 && u[2] === 0x44 && u[3] === 0x46
}

/**
 * @param {import('axios').AxiosInstance} http
 * @param {string} url
 * @param {string} defaultMessage
 * @returns {Promise<Blob>}
 */
async function fetchDemandePdfBlob(http, url, defaultMessage, axiosExtra = {}) {
  const { timeout = 180000, ...rest } = axiosExtra
  const res = await http.get(url, {
    ...rest,
    responseType: 'blob',
    skipLoadingBar: true,
    validateStatus: () => true,
    timeout,
    headers: {
      Accept: 'application/pdf,application/octet-stream;q=0.9,*/*;q=0.8',
      ...rest.headers,
    },
  })

  const data = res.data
  const ctype = String(res.headers?.['content-type'] || res.headers?.['Content-Type'] || '').toLowerCase()

  if (res.status < 200 || res.status >= 300) {
    let msg = defaultMessage
    if (data instanceof Blob) {
      try {
        const text = await data.text()
        if (text) {
          try {
            const j = JSON.parse(text)
            msg = j.message || j.error || msg
          } catch {
            if (text.length < 500) {
              msg = text
            }
          }
        }
      } catch {
        /* ignore */
      }
    }
    throw new Error(msg || defaultMessage)
  }

  if (!(data instanceof Blob)) {
    throw new Error(defaultMessage)
  }

  if (data.size === 0) {
    throw new Error(`${defaultMessage} : le serveur a renvoyé un fichier vide.`)
  }

  const explicitPdf = ctype.includes('application/pdf') || ctype.includes('application/x-pdf')
  const pdfByMagic = await blobStartsWithPdfMagic(data)

  if (explicitPdf || pdfByMagic) {
    return data
  }

  let msg = defaultMessage
  try {
    const text = await data.text()
    if (text) {
      try {
        const j = JSON.parse(text)
        msg = j.message || j.error || msg
      } catch {
        if (text.length < 500) {
          msg = text
        }
      }
    }
  } catch {
    /* ignore */
  }
  throw new Error(msg || defaultMessage)
}

const PDF_CACHE_TTL_MS = 10 * 60 * 1000
const pdfBlobCache = new Map()
const pdfPendingRequests = new Map()

function getCachedPdfBlob(url) {
  const hit = pdfBlobCache.get(url)
  if (!hit) return null
  if (Date.now() - hit.at > PDF_CACHE_TTL_MS) {
    pdfBlobCache.delete(url)
    return null
  }
  return hit.blob
}

/** Invalide le cache navigateur des PDF d'une demande (téléchargement / impression à jour). */
export function invalidateDemandePdfBlobCacheByDemandeId(demandeId) {
  if (demandeId == null || demandeId === '') return
  const marker = `/demandes/${demandeId}/`
  for (const key of [...pdfBlobCache.keys()]) {
    if (key.includes(marker)) pdfBlobCache.delete(key)
  }
  for (const key of [...pdfPendingRequests.keys()]) {
    if (key.includes(marker)) pdfPendingRequests.delete(key)
  }
}

async function fetchDemandePdfBlobCached(http, url, defaultMessage, fetchOptions = {}) {
  const cached = getCachedPdfBlob(url)
  if (cached) return cached

  const pending = pdfPendingRequests.get(url)
  if (pending) return pending

  const request = fetchDemandePdfBlob(http, url, defaultMessage, fetchOptions)
    .then((blob) => {
      pdfBlobCache.set(url, { blob, at: Date.now() })
      // Anticipe le chargement du PDF dans le cadre d’impression (impression instantanée).
      prewarmPdfPrintFrame(blob)
      return blob
    })
    .finally(() => {
      pdfPendingRequests.delete(url)
    })

  pdfPendingRequests.set(url, request)
  return request
}

/**
 * Ordre de service — PDF régénéré par défaut (mise à jour gabarit / une page).
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ fresh?: boolean }} [options]
 * @returns {Promise<Blob>}
 */
/**
 * Ordre de service — PDF mis en cache mémoire (réponse instantanée).
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ fresh?: boolean }} [options]
 * @returns {Promise<Blob>}
 */
export function fetchOrdreServicePdfBlob(http, demandeId, options = {}) {
  const { fresh = false } = options
  const base = `/demandes/${demandeId}/ordre-service/pdf`
  const msg = 'Impossible de générer le PDF'
  if (fresh) {
    invalidateDemandePdfBlobCacheByDemandeId(demandeId)
    return fetchDemandePdfBlob(http, `${base}?_=${Date.now()}`, msg)
  }
  return fetchDemandePdfBlobCached(http, base, msg)
}

/**
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ fresh?: boolean }} [options]
 * @returns {Promise<Blob>}
 */
export function fetchFicheInstallationPdfBlob(http, demandeId, options = {}) {
  const { fresh = false } = options
  const base = `/demandes/${demandeId}/fiche-installation/pdf`
  const msg = 'Impossible de générer le PDF de la fiche d’installation'
  if (fresh) {
    invalidateDemandePdfBlobCacheByDemandeId(demandeId)
    return fetchDemandePdfBlob(http, `${base}?_=${Date.now()}`, msg)
  }
  return fetchDemandePdfBlobCached(http, base, msg)
}

/**
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ fresh?: boolean }} [options]
 * @returns {Promise<Blob>}
 */
export function fetchFicheInterventionVpPdfBlob(http, demandeId, options = {}) {
  const { fresh = false } = options
  const base = `/demandes/${demandeId}/fiche-intervention-vp/pdf`
  const msg = 'Impossible de générer le PDF de la fiche d’intervention VP'
  if (fresh) {
    invalidateDemandePdfBlobCacheByDemandeId(demandeId)
    return fetchDemandePdfBlob(http, `${base}?_=${Date.now()}`, msg)
  }
  return fetchDemandePdfBlobCached(http, base, msg)
}

/**
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ fresh?: boolean }} [options]
 * @returns {Promise<Blob>}
 */
export function fetchFicheInterventionVaiPdfBlob(http, demandeId, options = {}) {
  const { fresh = false } = options
  const base = `/demandes/${demandeId}/fiche-intervention-vai/pdf`
  const msg = 'Impossible de générer le PDF de la fiche d’intervention VAI'
  if (fresh) {
    invalidateDemandePdfBlobCacheByDemandeId(demandeId)
    return fetchDemandePdfBlob(http, `${base}?_=${Date.now()}`, msg)
  }
  return fetchDemandePdfBlobCached(http, base, msg)
}

/**
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @returns {Promise<Blob>}
 */
export function fetchRapportVerificationPdfBlob(http, demandeId, { fresh = false } = {}) {
  const base = `/demandes/${demandeId}/rapport-verification/pdf`
  if (fresh) {
    invalidateDemandePdfBlobCacheByDemandeId(demandeId)
    return fetchDemandePdfBlob(
      http,
      `${base}?_=${Date.now()}`,
      'Impossible de générer le PDF du rapport de vérification',
    )
  }
  return fetchDemandePdfBlobCached(
    http,
    base,
    'Impossible de générer le PDF du rapport de vérification',
  )
}

/**
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @returns {Promise<Blob>}
 */
export function fetchCertificatInstallationProvisoirePdfBlob(http, demandeId, options = {}) {
  const { fresh = false } = options
  const base = `/demandes/${demandeId}/certificat-installation-provisoire/pdf`
  const msg = 'Impossible de générer le PDF du certificat provisoire d’installation'
  if (fresh) {
    invalidateDemandePdfBlobCacheByDemandeId(demandeId)
    return fetchDemandePdfBlob(http, `${base}?_=${Date.now()}`, msg)
  }
  return fetchDemandePdfBlobCached(http, base, msg)
}

/**
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ fresh?: boolean }} [options]
 * @returns {Promise<Blob>}
 */
export function fetchCertificatInstallationPdfBlob(http, demandeId, options = {}) {
  const { fresh = false } = options
  const base = `/demandes/${demandeId}/certificat-installation/pdf`
  const msg = 'Impossible de générer le PDF du certificat d’installation'
  if (fresh) {
    invalidateDemandePdfBlobCacheByDemandeId(demandeId)
    return fetchDemandePdfBlob(http, `${base}?_=${Date.now()}`, msg)
  }
  return fetchDemandePdfBlobCached(http, base, msg)
}

/**
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ fresh?: boolean }} [options]
 * @returns {Promise<Blob>}
 */
export function fetchCertificatVerificationPeriodiquePdfBlob(http, demandeId, options = {}) {
  const { fresh = false } = options
  const base = `/demandes/${demandeId}/certificat-verification-periodique/pdf`
  const msg = 'Impossible de générer le PDF du certificat de vérification périodique'
  if (fresh) {
    invalidateDemandePdfBlobCacheByDemandeId(demandeId)
    return fetchDemandePdfBlob(http, `${base}?_=${Date.now()}`, msg)
  }
  return fetchDemandePdfBlobCached(http, base, msg)
}

/**
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ fresh?: boolean }} [options]
 * @returns {Promise<Blob>}
 */
export function fetchRapportDemandeRejeteePdfBlob(http, demandeId, options = {}) {
  const { fresh = false } = options
  const base = `/demandes/${demandeId}/rapport-demande-rejetee/pdf`
  const msg = 'Impossible de générer le PDF du rapport de demande rejetée'
  if (fresh) {
    invalidateDemandePdfBlobCacheByDemandeId(demandeId)
    return fetchDemandePdfBlob(http, `${base}?_=${Date.now()}`, msg, { timeout: 180000 })
  }
  return fetchDemandePdfBlobCached(http, base, msg, { timeout: 180000 })
}

export function prefetchOrdreServicePdfBlob(http, demandeId) {
  if (demandeId === null || demandeId === undefined || demandeId === '') return Promise.resolve(null)
  return fetchOrdreServicePdfBlob(http, demandeId, { fresh: false }).catch(() => null)
}

export function prefetchCertificatInstallationPdfBlob(http, demandeId) {
  if (demandeId === null || demandeId === undefined || demandeId === '') return Promise.resolve(null)
  return fetchCertificatInstallationPdfBlob(http, demandeId, { fresh: false }).catch(() => null)
}

export function prefetchCertificatVerificationPeriodiquePdfBlob(http, demandeId) {
  if (demandeId === null || demandeId === undefined || demandeId === '') return Promise.resolve(null)
  return fetchCertificatVerificationPeriodiquePdfBlob(http, demandeId, { fresh: false }).catch(() => null)
}

export function prefetchCertificatInstallationProvisoirePdfBlob(http, demandeId) {
  if (demandeId === null || demandeId === undefined || demandeId === '') return Promise.resolve(null)
  return fetchCertificatInstallationProvisoirePdfBlob(http, demandeId, { fresh: false }).catch(() => null)
}

export function prefetchFicheInstallationPdfBlob(http, demandeId) {
  if (demandeId === null || demandeId === undefined || demandeId === '') return Promise.resolve(null)
  return fetchFicheInstallationPdfBlob(http, demandeId, { fresh: false }).catch(() => null)
}

export function prefetchFicheInterventionVpPdfBlob(http, demandeId) {
  if (demandeId === null || demandeId === undefined || demandeId === '') return Promise.resolve(null)
  return fetchFicheInterventionVpPdfBlob(http, demandeId, { fresh: false }).catch(() => null)
}

export function prefetchFicheInterventionVaiPdfBlob(http, demandeId) {
  if (demandeId === null || demandeId === undefined || demandeId === '') return Promise.resolve(null)
  return fetchFicheInterventionVaiPdfBlob(http, demandeId, { fresh: false }).catch(() => null)
}

export function prefetchRapportVerificationPdfBlob(http, demandeId) {
  if (demandeId === null || demandeId === undefined || demandeId === '') return Promise.resolve(null)
  return fetchRapportVerificationPdfBlob(http, demandeId).catch(() => null)
}

export function prefetchRapportDemandeRejeteePdfBlob(http, demandeId) {
  if (demandeId === null || demandeId === undefined || demandeId === '') return Promise.resolve(null)
  return fetchRapportDemandeRejeteePdfBlob(http, demandeId, { fresh: false }).catch(() => null)
}

/** @param {Blob} blob */
export function savePdfBlobAsFile(blob, filename) {
  return saveBlobAsFile(blob, filename, {
    description: 'Fichier PDF',
    mimeType: 'application/pdf',
    extensions: ['.pdf'],
  })
}

export function createPdfFileSaver(filename) {
  return createBlobFileSaver(filename, {
    description: 'Fichier PDF',
    mimeType: 'application/pdf',
    extensions: ['.pdf'],
  })
}

function isTauriRuntime() {
  return typeof window !== 'undefined' && !!window.__TAURI_INTERNALS__
}

/**
 * Liste des imprimantes — mise en cache (un seul appel PowerShell par session).
 * @returns {Promise<string[]>}
 */
let printersCache = null
let printersCacheAt = 0
let printersPending = null
const PRINTERS_TTL_MS = 5 * 60 * 1000

export async function listAvailablePrinters() {
  if (!isTauriRuntime()) return []
  if (printersCache && Date.now() - printersCacheAt < PRINTERS_TTL_MS) return printersCache

  if (!printersPending) {
    printersPending = (async () => {
      const { invoke } = await import('@tauri-apps/api/core')
      const list = await invoke('list_printers')
      return Array.isArray(list) ? list : []
    })().finally(() => {
      printersPending = null
    })
  }

  try {
    printersCache = await printersPending
    printersCacheAt = Date.now()
  } catch {
    return []
  }
  return printersCache
}

/**
 * @param {Blob} blob
 * @param {{ printerName?: string|null }} [options]
 */
async function tryPrintViaTauri(blob, options = {}) {
  if (!isTauriRuntime()) return false

  const { invoke } = await import('@tauri-apps/api/core')
  const arrayBuffer = await blob.arrayBuffer()
  const bytes = new Uint8Array(arrayBuffer)
  await invoke('print_pdf_silent', {
    bytes,
    printerName: options.printerName ?? null,
  })
  return true
}

/**
 * Cadre d'impression caché, réutilisé d'une impression à l'autre.
 * Le PDF y est chargé à l'avance (prewarm) : au moment du clic, le navigateur
 * n'a plus qu'à ouvrir la boîte d'impression (aperçu instantané).
 */
const printFrameState = {
  frame: null,
  url: null,
  blob: null,
  ready: null,
  loaded: false,
}

function ensurePrintFrame() {
  if (printFrameState.frame && printFrameState.frame.isConnected) return printFrameState.frame
  const frame = document.createElement('iframe')
  frame.setAttribute('title', 'Impression document')
  frame.style.cssText =
    'position:fixed;top:0;left:0;width:1px;height:1px;border:0;opacity:0.01;pointer-events:none;z-index:-9999'
  document.body.appendChild(frame)
  printFrameState.frame = frame
  return frame
}

function delay(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms))
}

/**
 * Charge le PDF dans le cadre d'impression (analyse anticipée par le navigateur).
 * @param {Blob} blob
 */
export function prewarmPdfPrintFrame(blob) {
  if (typeof document === 'undefined') return
  if (!blob || !(blob instanceof Blob) || blob.size === 0) return
  if (printFrameState.blob === blob && printFrameState.loaded) return

  const frame = ensurePrintFrame()
  const url = URL.createObjectURL(blob)
  const previousUrl = printFrameState.url

  printFrameState.url = url
  printFrameState.blob = blob
  printFrameState.loaded = false
  printFrameState.ready = new Promise((resolve) => {
    frame.onload = () => {
      printFrameState.loaded = true
      resolve(true)
    }
    frame.onerror = () => resolve(false)
  })
  frame.src = url

  if (previousUrl) {
    setTimeout(() => {
      try {
        URL.revokeObjectURL(previousUrl)
      } catch {
        /* ignore */
      }
    }, 60000)
  }
}

/**
 * Ouvre la boîte d’impression du navigateur sur le PDF (aperçu = PDF uniquement, sans layout de l’app).
 * @param {Blob} blob
 * @param {{ printerName?: string|null }} [options]
 */
/**
 * Vérifie qu'une imprimante est choisie avant impression silencieuse (Tauri).
 * Si aucune imprimante n'est définie, ouvre une petite boîte de choix.
 * @param {object} $q Quasar instance (useQuasar())
 * @param {string|null} printerName Imprimante actuelle
 * @param {{ title?: string }} [options]
 * @returns {Promise<{ cancelled: boolean, printerName: string|null }>}
 */
export async function ensurePrinterSelected($q, printerName, options = {}) {
  const current = typeof printerName === 'string' && printerName.trim() ? printerName.trim() : null
  if (!isTauriRuntime()) return { cancelled: false, printerName: current }
  if (current) return { cancelled: false, printerName: current }

  let printers = []
  try {
    printers = await listAvailablePrinters()
  } catch {
    printers = []
  }
  if (!Array.isArray(printers) || printers.length === 0) {
    throw new Error('Aucune imprimante détectée. Vérifiez que l’imprimante est installée et connectée.')
  }

  const { default: PrinterPickerDialog } = await import('../components/ui/PrinterPickerDialog.vue')
  const chosen = await new Promise((resolve) => {
    $q.dialog({
      component: PrinterPickerDialog,
      componentProps: {
        title: options.title || 'Choisir une imprimante',
        printers,
        initial: current,
      },
    })
      .onOk((val) => resolve(typeof val === 'string' && val.trim() ? val.trim() : null))
      .onCancel(() => resolve(null))
      .onDismiss(() => resolve(null))
  })
  if (!chosen) return { cancelled: true, printerName: null }
  return { cancelled: false, printerName: chosen }
}

export async function printPdfBlobInHiddenFrame(blob, options = {}) {
  // Impression silencieuse Tauri : une imprimante doit être choisie.
  if (isTauriRuntime() && !(options.printerName && String(options.printerName).trim())) {
    throw new Error('Aucune imprimante sélectionnée. Choisissez une imprimante avant d’imprimer.')
  }
  try {
    const printed = await tryPrintViaTauri(blob, options)
    if (printed) return
  } catch {
    // Fallback navigateur ci-dessous (iframe + window.print()).
  }

  if (!blob || !(blob instanceof Blob) || blob.size === 0) return

  // PDF déjà chargé dans le cadre (prewarm) → impression immédiate.
  const alreadyLoaded = printFrameState.blob === blob && printFrameState.loaded
  if (!alreadyLoaded) {
    prewarmPdfPrintFrame(blob)
    await Promise.race([printFrameState.ready || Promise.resolve(false), delay(2500)])
  }

  const frame = ensurePrintFrame()
  try {
    frame.contentWindow?.focus()
    frame.contentWindow?.print()
  } catch {
    window.open(printFrameState.url || URL.createObjectURL(blob), '_blank', 'noopener')
  }
}

/**
 * HTML imprimable de la plaquette VP (même gabarit serveur).
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ embed?: boolean }} [options] embed=true → masque le bouton intégré (affichage dans modal)
 * @returns {Promise<string>}
 */
const plaquetteControleVpHtmlCache = new Map()

export function getCachedPlaquetteControleVpHtml(demandeId) {
  const params = new URLSearchParams()
  params.set('embed', '1')
  const qs = `?${params.toString()}`
  return plaquetteControleVpHtmlCache.get(`/demandes/${demandeId}/plaquette-controle-vp/html${qs}`) ?? null
}

export async function fetchPlaquetteControleVpHtml(http, demandeId, options = {}) {
  const params = new URLSearchParams()
  if (options.embed !== false) {
    params.set('embed', '1')
  }
  if (options.fresh !== false) {
    params.set('_', String(Date.now()))
  }
  const qs = params.toString() ? `?${params.toString()}` : ''
  const url = `/demandes/${demandeId}/plaquette-controle-vp/html${qs}`
  const { data } = await http.get(url, {
    responseType: 'text',
    skipLoadingBar: true,
    headers: { Accept: 'text/html,application/xhtml+xml;q=0.9,*/*;q=0.8' },
  })
  const result = typeof data === 'string' ? data : String(data ?? '')
  // Cache la version stable (sans horodatage) pour affichage immédiat.
  if (options.fresh === false) {
    const stableParams = new URLSearchParams()
    if (options.embed !== false) stableParams.set('embed', '1')
    const stableQs = stableParams.toString() ? `?${stableParams.toString()}` : ''
    plaquetteControleVpHtmlCache.set(`/demandes/${demandeId}/plaquette-controle-vp/html${stableQs}`, result)
  }
  return result
}

/**
 * HTML plaquette d'installation (installation / VAI).
 * @param {import('axios').AxiosInstance} http
 * @param {string|number} demandeId
 * @param {{ embed?: boolean }} [options]
 */
const plaquetteInstallationHtmlCache = new Map()

export function getCachedPlaquetteInstallationHtml(demandeId) {
  const params = new URLSearchParams()
  params.set('embed', '1')
  const qs = `?${params.toString()}`
  return plaquetteInstallationHtmlCache.get(`/demandes/${demandeId}/plaquette-installation/html${qs}`) ?? null
}

export async function fetchPlaquetteInstallationHtml(http, demandeId, options = {}) {
  const params = new URLSearchParams()
  if (options.embed !== false) {
    params.set('embed', '1')
  }
  if (options.fresh !== false) {
    params.set('_', String(Date.now()))
  }
  const qs = params.toString() ? `?${params.toString()}` : ''
  const url = `/demandes/${demandeId}/plaquette-installation/html${qs}`
  const { data } = await http.get(url, {
    responseType: 'text',
    skipLoadingBar: true,
    headers: { Accept: 'text/html,application/xhtml+xml;q=0.9,*/*;q=0.8' },
  })
  const result = typeof data === 'string' ? data : String(data ?? '')
  if (options.fresh === false) {
    const stableParams = new URLSearchParams()
    if (options.embed !== false) stableParams.set('embed', '1')
    const stableQs = stableParams.toString() ? `?${stableParams.toString()}` : ''
    plaquetteInstallationHtmlCache.set(`/demandes/${demandeId}/plaquette-installation/html${stableQs}`, result)
  }
  return result
}
