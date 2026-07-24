/** Normalise `photos_documents` depuis une demande API ou un tableau brut. */
export function normalizePhotosDocuments(source) {
  if (Array.isArray(source)) return source
  const raw = source?.photos_documents ?? source?.photosDocuments
  if (!raw) return []
  if (Array.isArray(raw)) return raw
  if (Array.isArray(raw?.data)) return raw.data
  return []
}

export const DOC_CARNET_METROLOGIQUE = 'carnet_metrologique'

export function photoDocumentType(doc) {
  return String(doc?.type_document ?? doc?.typeDocument ?? '')
    .trim()
    .toLowerCase()
}

export function filterPhotosByType(documents, typeDocument) {
  const t = String(typeDocument).trim().toLowerCase()
  return (Array.isArray(documents) ? documents : []).filter((d) => photoDocumentType(d) === t)
}
