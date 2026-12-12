import http from '../api/http'

const MIME_TO_EXT = {
  'image/jpeg': '.jpg',
  'image/jpg': '.jpg',
  'image/png': '.png',
  'image/webp': '.webp',
  'image/gif': '.gif',
  'image/bmp': '.bmp',
  'image/svg+xml': '.svg',
  'application/pdf': '.pdf',
}

export function extractExtensionFromName(name) {
  const s = String(name || '').trim()
  if (!s) return ''
  const match = s.match(/\.([a-zA-Z0-9]{2,5})(?:\?|$)/)
  return match ? `.${match[1].toLowerCase()}` : ''
}

export function extensionFromMime(mime) {
  const clean = String(mime || '').split(';')[0].trim().toLowerCase()
  return MIME_TO_EXT[clean] || ''
}

export function buildPhotoFilename(photo, { filename = '', url = '', mime = '', fallbackPrefix = 'image' } = {}) {
  const rawBase = (
    filename ||
    photo?.description ||
    photo?.nom ||
    photo?.name ||
    photo?.type_document ||
    photo?.type_photo ||
    `${fallbackPrefix}-${photo?.id ?? 'fichier'}`
  )
    .toString()
    .trim()
    .replace(/[\\/:*?"<>|]+/g, '-') || `${fallbackPrefix}-${photo?.id ?? 'fichier'}`

  const ext =
    extractExtensionFromName(photo?.chemin_fichier || photo?.cheminFichier || url || '') ||
    extensionFromMime(mime)

  if (!ext) return rawBase
  if (rawBase.toLowerCase().endsWith(ext.toLowerCase())) return rawBase
  return `${rawBase}${ext}`
}

export function resolvePhotoApiEndpoint(photo, rawUrl = '') {
  const url = String(rawUrl || photo?.url || '').trim()
  if (url) {
    const apiMatch = url.match(/^https?:\/\/[^/]+\/api(\/.*)$/i)
    if (apiMatch?.[1]) return apiMatch[1]
    if (url.startsWith('/api/')) return url.slice(4)
    if (url.startsWith('/')) return url
    if (/^https?:\/\//i.test(url)) return url
  }

  const rawId = photo?.id != null ? String(photo.id) : ''
  if (!rawId) return ''

  if (photo?.intervention_id != null || (photo?.type_photo && !photo?.type_document)) {
    const cleanId = rawId.replace(/^intervention-/, '')
    return `/photos-vehicule/${cleanId}/fichier`
  }

  const cleanDocId = rawId.replace(/^demande-/, '')
  return `/photos-documents/${cleanDocId}/fichier`
}

function triggerBlobUrlDownload(href, filename) {
  const a = document.createElement('a')
  a.href = href
  a.download = filename
  a.rel = 'noopener'
  document.body.appendChild(a)
  a.click()
  a.remove()
}

export async function downloadPhotoFile(photo = null, options = {}) {
  const sourceUrl = String(options.url || photo?.url || '').trim()
  const knownExt = extractExtensionFromName(photo?.chemin_fichier || photo?.cheminFichier || sourceUrl)

  if (sourceUrl.startsWith('blob:') || sourceUrl.startsWith('data:')) {
    let mime = ''
    if (!knownExt && typeof fetch === 'function') {
      try {
        const res = await fetch(sourceUrl)
        const blob = await res.blob()
        mime = blob?.type || ''
      } catch {
        mime = ''
      }
    }
    const filename = buildPhotoFilename(photo, { ...options, url: sourceUrl, mime })
    triggerBlobUrlDownload(sourceUrl, filename)
    return
  }

  const endpoint = resolvePhotoApiEndpoint(photo, sourceUrl)
  if (!endpoint) {
    throw new Error('URL de téléchargement introuvable.')
  }

  const { data } = await http.get(endpoint, {
    responseType: 'blob',
    skipLoadingBar: true,
    headers: { Accept: '*/*' },
  })

  const blob = data instanceof Blob ? data : new Blob([data])
  const filename = buildPhotoFilename(photo, {
    ...options,
    url: sourceUrl,
    mime: blob.type || '',
  })
  const objectUrl = URL.createObjectURL(blob)
  try {
    triggerBlobUrlDownload(objectUrl, filename)
  } finally {
    setTimeout(() => URL.revokeObjectURL(objectUrl), 5000)
  }
}
