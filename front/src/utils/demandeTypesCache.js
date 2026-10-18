import http from '../api/http'

let cached = null
let inflight = null

export const DEFAULT_DEMANDE_TYPES = [
  { id: 1, code: 'installation', libelle: 'INST+VAI', actif: true },
  { id: 3, code: 'vp', libelle: 'VP', actif: true },
]

/**
 * Types de demande (admin / public) — mis en cache pour ouverture instantanée du modal.
 */
export async function getDemandeTypesCached() {
  if (cached && cached.length) return cached
  if (inflight) return inflight

  inflight = (async () => {
    try {
      const { data } = await http.get('/admin/demande-types')
      const list = Array.isArray(data) ? data : data?.data ?? []
      if (list.length) {
        cached = list.map((x) => ({ ...x }))
        return cached
      }
    } catch {
      /* fallback to public route */
    }

    try {
      const { data } = await http.get('/public/demande-types')
      const list = Array.isArray(data) ? data : data?.data ?? []
      if (list.length) {
        cached = list.map((x) => ({ ...x }))
        return cached
      }
    } catch {
      /* fallback to static defaults */
    }

    cached = DEFAULT_DEMANDE_TYPES.map((x) => ({ ...x }))
    return cached
  })()

  try {
    return await inflight
  } finally {
    inflight = null
  }
}

export function prefetchDemandeTypes() {
  if (!cached && !inflight) {
    getDemandeTypesCached().catch(() => {})
  }
}

export function invalidateDemandeTypesCache() {
  cached = null
}

export function isDemandeTypesCached() {
  return cached !== null && cached.length > 0
}
