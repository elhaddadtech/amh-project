import http from '../api/http'

let cached = null
let inflight = null

/**
 * Types de demande (admin) — mis en cache pour ouverture instantanée du modal.
 */
export async function getDemandeTypesCached() {
  if (cached) return cached
  if (inflight) return inflight

  inflight = (async () => {
    const { data } = await http.get('/admin/demande-types')
    const list = Array.isArray(data) ? data : data?.data ?? []
    cached = list.map((x) => ({ ...x }))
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
  return cached !== null
}
