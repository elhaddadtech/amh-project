import http from '../api/http'
import { createBlobFileSaver, isSaveCancelledError } from './saveBlobAsFile'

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

async function savePhotoBlob(blob, filename, mimeType) {
  const saver = await createBlobFileSaver(filename, {
    description: 'Image',
    mimeType: mimeType || blob?.type || undefined,
  })
  if (saver.cancelled) return
  try {
    await saver.save(blob)
  } catch (error) {
    if (isSaveCancelledError(error)) return
    throw error
  }
}

export async function downloadPhotoFile(photo = null, options = {}) {
  const sourceUrl = String(options.url || photo?.url || '').trim()

  if (sourceUrl.startsWith('blob:') || sourceUrl.startsWith('data:')) {
    let blob = null
    try {
      const res = await fetch(sourceUrl)
      blob = await res.blob()
    } catch {
      blob = null
    }
    const filename = buildPhotoFilename(photo, { ...options, url: sourceUrl, mime: blob?.type || '' })
    if (blob) {
      await savePhotoBlob(blob, filename, blob.type)
      return
    }
    const link = document.createElement('a')
    link.href = sourceUrl
    link.download = filename
    link.rel = 'noopener'
    document.body.appendChild(link)
    link.click()
    link.remove()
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
  await savePhotoBlob(blob, filename, blob.type || '')
}
