/** Sections photos obligatoires — traitement vérificateur (VAI / VP). */
export const VAI_VERIFIER_PHOTO_SECTIONS = [
  {
    type: 'carnet_metrologique',
    title: 'Carnet métrologique',
    min: 2,
    caption: '2 photos obligatoires du carnet métrologique.',
  },
  {
    type: 'vehicule',
    title: 'Photo du véhicule',
    min: 1,
    caption: '1 photo obligatoire du véhicule.',
  },
  {
    type: 'plombage_manogenerateur',
    title: 'Plombage du Manogénérateur',
    min: 0,
    caption: 'Photo(s) optionnelle(s) du plombage du manogénérateur.',
  },
  {
    type: 'plaquette_chrono',
    title: 'Plaquette signalétique de Chrono',
    min: 1,
    caption: '1 photo minimum de la plaquette signalétique du chronotachygraphe.',
  },
  {
    type: 'plaquette_installation_controle',
    title: 'Plaquette (installation/contrôle)',
    min: 1,
    caption: '1 photo minimum de la plaquette d’installation ou de contrôle.',
  },
]

/** Audit RTC étape 6 — certaines rubriques sont revues plus tôt dans le parcours RTC. */
export const VAI_VERIFIER_PHOTO_SECTIONS_DEFERRED_FROM_STEP6 = new Set([
  'carnet_metrologique', // étape 3 — Information chrono
  'plaquette_chrono', // étape 5 — question 3 plombages / tachygraphe
  'plaquette_installation_controle', // étape 5 — question 4 plaquette installation
])

export const VAI_VERIFIER_PHOTO_SECTIONS_AUDIT_STEP6 = VAI_VERIFIER_PHOTO_SECTIONS.filter(
  (sec) => !VAI_VERIFIER_PHOTO_SECTIONS_DEFERRED_FROM_STEP6.has(sec.type),
)

export function interventionPhotosByType(allPhotos, type) {
  const t = String(type || '').toLowerCase()
  return (Array.isArray(allPhotos) ? allPhotos : []).filter(
    (p) => String(p?.type_photo || '').toLowerCase() === t,
  )
}

/**
 * @param {Array<{ type_photo?: string }>} interventionPhotos
 * @param {number} [demandeCarnetCount=0] — photos carnet déjà sur la demande (ADV)
 */
export function vaiVerifierPhotosComplete(interventionPhotos, demandeCarnetCount = 0) {
  return vaiVerifierPhotoSectionsMissing(interventionPhotos, demandeCarnetCount).length === 0
}

/**
 * @returns {{ type: string, title: string, missing: number }[]}
 */
export function vaiVerifierPhotoSectionsMissing(interventionPhotos, demandeCarnetCount = 0) {
  const photos = Array.isArray(interventionPhotos) ? interventionPhotos : []
  const missing = []
  for (const sec of VAI_VERIFIER_PHOTO_SECTIONS) {
    let count = interventionPhotosByType(photos, sec.type).length
    if (sec.type === 'carnet_metrologique') {
      count += Math.max(0, demandeCarnetCount)
    }
    if (count < sec.min) {
      missing.push({ type: sec.type, title: sec.title, missing: sec.min - count })
    }
  }
  return missing
}

/** VP / VAI — rejet terrain : photos véhicule + photos motif. */
export const NON_CONFORM_VEHICULE_PHOTO_SECTION = {
  type: 'vehicule',
  title: 'Photos du véhicule',
  min: 2,
  caption: 'Minimum 2 photos du véhicule (obligatoire en cas de non-conformité).',
}

export const NON_CONFORM_MOTIF_PHOTO_SECTION = {
  type: 'motif_non_conformite',
  title: 'Photos du motif',
  min: 1,
  caption: 'Minimum 1 photo illustrant la non-conformité.',
}

/** @deprecated alias */
export const VP_NON_CONFORM_MOTIF_PHOTO_SECTION = NON_CONFORM_MOTIF_PHOTO_SECTION

export function nonConformRejetPhotosComplete(interventionPhotos) {
  const photos = Array.isArray(interventionPhotos) ? interventionPhotos : []
  const vehiculeCount = interventionPhotosByType(photos, NON_CONFORM_VEHICULE_PHOTO_SECTION.type).length
  const motifCount = interventionPhotosByType(photos, NON_CONFORM_MOTIF_PHOTO_SECTION.type).length

  return vehiculeCount >= NON_CONFORM_VEHICULE_PHOTO_SECTION.min
    && motifCount >= NON_CONFORM_MOTIF_PHOTO_SECTION.min
}

/** @deprecated alias */
export const vpNonConformRejetPhotosComplete = nonConformRejetPhotosComplete

/**
 * @returns {{ type: string, title: string, missing: number }[]}
 */
export function nonConformRejetPhotosMissing(interventionPhotos) {
  const photos = Array.isArray(interventionPhotos) ? interventionPhotos : []
  const missing = []
  const vehiculeCount = interventionPhotosByType(photos, NON_CONFORM_VEHICULE_PHOTO_SECTION.type).length
  if (vehiculeCount < NON_CONFORM_VEHICULE_PHOTO_SECTION.min) {
    missing.push({
      type: NON_CONFORM_VEHICULE_PHOTO_SECTION.type,
      title: NON_CONFORM_VEHICULE_PHOTO_SECTION.title,
      missing: NON_CONFORM_VEHICULE_PHOTO_SECTION.min - vehiculeCount,
    })
  }
  const motifCount = interventionPhotosByType(photos, NON_CONFORM_MOTIF_PHOTO_SECTION.type).length
  if (motifCount < NON_CONFORM_MOTIF_PHOTO_SECTION.min) {
    missing.push({
      type: NON_CONFORM_MOTIF_PHOTO_SECTION.type,
      title: NON_CONFORM_MOTIF_PHOTO_SECTION.title,
      missing: NON_CONFORM_MOTIF_PHOTO_SECTION.min - motifCount,
    })
  }

  return missing
}

/** @deprecated alias */
export const vpNonConformRejetPhotosMissing = nonConformRejetPhotosMissing
