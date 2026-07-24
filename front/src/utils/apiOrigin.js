/**
 * Origine du serveur Laravel (sans /api), alignée sur src/api/http.js.
 */
export function laravelBaseOrigin() {
  const base = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api'
  return base.replace(/\/$/, '').replace(/\/?api\/?$/i, '').replace(/\/$/, '')
}

/**
 * URL affichable pour un PhotoDocument : route API fichier (pas de /storage ni storage:link).
 */
export function resolvePhotoDocumentFileUrl(doc) {
  if (!doc || doc.id == null) return ''
  const origin = laravelBaseOrigin()
  return `${origin}/api/photos-documents/${doc.id}/fichier`
}
