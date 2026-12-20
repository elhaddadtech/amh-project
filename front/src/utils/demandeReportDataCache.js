const REPORT_DATA_CACHE_TTL_MS = 2 * 60 * 1000
const reportDataCache = new Map()
const reportDataPending = new Map()

function getCachedData(url) {
  const hit = reportDataCache.get(url)
  if (!hit) return null
  if (Date.now() - hit.at > REPORT_DATA_CACHE_TTL_MS) {
    reportDataCache.delete(url)
    return null
  }
  return hit.data
}

/**
 * Récupère des données de rapport avec cache court + déduplication des requêtes concurrentes.
 * N'altère pas la structure de réponse ni la logique métier.
 *
 * @param {import('axios').AxiosInstance} http
 * @param {string} url
 * @returns {Promise<any>}
 */
/**
 * Lecture synchrone du cache (si frais). Sert à afficher immédiatement les données déjà disponibles.
 * @param {string} url
 * @returns {any|null}
 */
export function getCachedDemandeReportData(url) {
  return getCachedData(url)
}

export async function fetchDemandeReportDataCached(http, url) {
  const cached = getCachedData(url)
  if (cached != null) return cached

  const pending = reportDataPending.get(url)
  if (pending) return pending

  const req = http
    .get(url, { skipLoadingBar: true })
    .then(({ data }) => {
      reportDataCache.set(url, { data, at: Date.now() })
      return data
    })
    .finally(() => {
      reportDataPending.delete(url)
    })

  reportDataPending.set(url, req)
  return req
}

/**
 * Invalide le cache d'un rapport précis (URL exacte).
 * @param {string} url
 */
export function invalidateDemandeReportDataCache(url) {
  if (!url) return
  reportDataCache.delete(url)
  reportDataPending.delete(url)
}

/**
 * Invalide tous les rapports d'une demande (ordre service, fiche, certificats, etc.).
 * @param {number|string|null|undefined} demandeId
 */
export function invalidateDemandeReportDataCacheByDemandeId(demandeId) {
  if (demandeId == null || demandeId === '') return
  const marker = `/demandes/${demandeId}/`
  for (const key of [...reportDataCache.keys()]) {
    if (key.includes(marker)) reportDataCache.delete(key)
  }
  for (const key of [...reportDataPending.keys()]) {
    if (key.includes(marker)) reportDataPending.delete(key)
  }
}

