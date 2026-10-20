import http from '../api/http'

/**
 * Cache court des données du tableau de bord.
 * Deux usages :
 *  1. éviter les requêtes identiques rapprochées ;
 *  2. préchauffer les statistiques dès la connexion pour que le tableau de bord
 *     s'affiche déjà rempli (les chunks de page sont eux aussi préchargés).
 */
const TTL_MS = 60 * 1000
const cache = new Map()
const pending = new Map()

function cacheKey(url, params) {
  const keys = params ? Object.keys(params).sort() : []
  const suffix = keys.length ? keys.map((k) => `${k}=${params[k]}`).join('&') : ''
  return `${url}${suffix ? `|${suffix}` : ''}`
}

export function getCachedDashboardData(url, params) {
  const key = cacheKey(url, params)
  const hit = cache.get(key)
  if (!hit) return null
  if (Date.now() - hit.at > TTL_MS) {
    cache.delete(key)
    return null
  }
  return hit.data
}

/**
 * Requête tableau de bord : sert le cache s'il est frais, déduplique les
 * requêtes simultanées identiques, puis mémorise la réponse.
 * @param {string} url
 * @param {object} [params]
 * @returns {Promise<any>}
 */
export async function fetchDashboardData(url, params) {
  const cached = getCachedDashboardData(url, params)
  if (cached !== null && cached !== undefined) return cached

  const key = cacheKey(url, params)
  const running = pending.get(key)
  if (running) return running

  const request = http
    .get(url, { params, skipLoadingBar: true })
    .then(({ data }) => {
      cache.set(key, { data, at: Date.now() })
      return data
    })
    .finally(() => {
      pending.delete(key)
    })

  pending.set(key, request)
  return request
}

/**
 * Préchauffe les statistiques du tableau de bord selon le rôle de l'utilisateur.
 * À appeler juste après la connexion : le tableau de bord trouve alors ses
 * données en cache et s'affiche instantanément.
 * @param {string} role
 * @returns {Promise<void>}
 */
export function warmDashboardData(role) {
  const r = String(role || '').toLowerCase()
  const jobs = []

  if (r === 'admin' || r === 'dv') {
    jobs.push(fetchDashboardData('/statistiques/dv'))
  }
  if (r === 'admin') {
    jobs.push(fetchDashboardData('/statistiques/admin'))
  }
  if (r === 'installateur' || r === 'verificateur') {
    jobs.push(fetchDashboardData('/statistiques/technicien'))
    jobs.push(fetchDashboardData('/demandes', { scope: 'technicien_traitees', per_page: 1 }))
  }
  if (r === 'rts' || r === 'sous_rts') {
    jobs.push(fetchDashboardData('/statistiques/rts'))
  }

  return Promise.allSettled(jobs).then(() => undefined)
}
