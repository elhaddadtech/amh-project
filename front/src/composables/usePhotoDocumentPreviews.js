import { ref, onBeforeUnmount } from 'vue'
import http from '../api/http'

/**
 * Aperçus images PhotoDocument via axios (Bearer) — les URLs API brutes ne fonctionnent pas dans <img>.
 */
export function usePhotoDocumentPreviews() {
  const previewById = ref({})
  const previewErrors = ref({})
  const hydrating = ref(false)
  let loadGen = 0

  function revokeAll() {
    for (const u of Object.values(previewById.value)) {
      if (u && String(u).startsWith('blob:')) {
        URL.revokeObjectURL(u)
      }
    }
    previewById.value = {}
    previewErrors.value = {}
  }

  async function hydrate(docs) {
    const gen = ++loadGen
    revokeAll()
    const list = (Array.isArray(docs) ? docs : []).filter((d) => d?.id != null)
    if (!list.length) {
      hydrating.value = false
      return
    }
    hydrating.value = true
    try {
      await Promise.all(
        list.map(async (doc) => {
          const id = doc.id
          try {
            const { data } = await http.get(`/photos-documents/${id}/fichier`, {
              responseType: 'blob',
              skipLoadingBar: true,
              headers: { Accept: '*/*' },
            })
            if (gen !== loadGen) return
            const mime = String(data?.type || '').toLowerCase()
            if (!mime.startsWith('image/')) {
              previewErrors.value = {
                ...previewErrors.value,
                [id]: 'Fichier non image.',
              }
              return
            }
            previewById.value = {
              ...previewById.value,
              [id]: URL.createObjectURL(data),
            }
          } catch (e) {
            if (gen !== loadGen) return
            const st = e?.response?.status
            let msg = 'Aperçu indisponible.'
            if (st === 404) msg = 'Fichier introuvable.'
            else if (st === 403) msg = 'Accès refusé.'
            previewErrors.value = { ...previewErrors.value, [id]: msg }
          }
        }),
      )
    } finally {
      if (gen === loadGen) {
        hydrating.value = false
      }
    }
  }

  function previewUrl(id) {
    return previewById.value[id] || ''
  }

  function previewError(id) {
    return previewErrors.value[id] || ''
  }

  function dispose() {
    loadGen += 1
    revokeAll()
    hydrating.value = false
  }

  onBeforeUnmount(dispose)

  return {
    hydrate,
    previewUrl,
    previewError,
    hydrating,
    dispose,
    revokeAll,
  }
}
