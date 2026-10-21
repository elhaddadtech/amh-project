/**
 * Cache mémoire court des détails d'une demande.
 *
 * Objectif : le modal d'aperçu s'ouvre instantanément sur la 2ᵉ ouverture
 * (et sur la 1ʳᵉ avec l'en-tête alimenté par la liste déjà chargée),
 * sans attendre un nouvel aller-retour API.
 */
const TTL_MS = 3 * 60 * 1000
const cache = new Map()

/**
 * @param {number|string|null|undefined} id
 * @returns {any|null}
 */
export function getCachedDemandeDetail(id) {
  if (id == null || id === '') return null
  const hit = cache.get(String(id))
  if (!hit) return null
  if (Date.now() - hit.at > TTL_MS) {
    cache.delete(String(id))
    return null
  }
  return hit.data
}

/**
 * @param {number|string|null|undefined} id
 * @param {any} data
 */
export function setCachedDemandeDetail(id, data) {
  if (id == null || id === '' || !data) return
  cache.set(String(id), { data, at: Date.now() })
}

/**
 * @param {number|string|null|undefined} id
 */
export function invalidateDemandeDetailCache(id) {
  if (id == null || id === '') return
  cache.delete(String(id))
  pending.delete(String(id))
}

const pending = new Map()

/**
 * Préchauffe le détail d'une demande (au survol d'une ligne) : le clic qui suit
 * ouvre alors le modal instantanément, sans aller-retour API.
 * @param {import('axios').AxiosInstance} http
 * @param {number|string|null|undefined} id
 * @returns {Promise<any|null>}
 */
export async function prefetchDemandeDetail(http, id) {
  if (id == null || id === '') return null
  const key = String(id)
  if (getCachedDemandeDetail(id)) return null
  if (pending.has(key)) return pending.get(key)

  const request = http
    .get(`/demandes/${id}`, { skipLoadingBar: true })
    .then(({ data }) => {
      const detail = data?.data ?? data
      setCachedDemandeDetail(id, detail)
      return detail
    })
    .catch(() => null)
    .finally(() => {
      pending.delete(key)
    })

  pending.set(key, request)
  return request
}
