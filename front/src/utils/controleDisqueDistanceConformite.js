/** Référence x (km) — vérificateur (contrôle disque). */
export const VMAX_DISTANCE_REF_X = {
  125: 16.75,
  140: 19,
  180: 24,
}

/** Référence x (km) — installateur seul (traitement installateur). */
export const VMAX_DISTANCE_REF_X_INSTALLATEUR = {
  125: 9.25,
  140: 10,
  180: 12,
}

/** Tolérance écart % distance — installateur seul : toujours ±2 %. */
export const INSTALLATEUR_DISTANCE_ECART_TOLERANCE = { min: -2, max: 2 }

export function referenceXForVmax(vmaxKmh) {
  const n = Math.round(Number(vmaxKmh))
  if (Object.prototype.hasOwnProperty.call(VMAX_DISTANCE_REF_X, n)) {
    return VMAX_DISTANCE_REF_X[n]
  }
  return null
}

export function referenceXForVmaxInstallateur(vmaxKmh) {
  const n = Math.round(Number(vmaxKmh))
  if (Object.prototype.hasOwnProperty.call(VMAX_DISTANCE_REF_X_INSTALLATEUR, n)) {
    return VMAX_DISTANCE_REF_X_INSTALLATEUR[n]
  }
  return null
}

function normalizePrestationCodes(codes) {
  return [
    ...new Set(
      (Array.isArray(codes) ? codes : [])
        .map((c) => String(c).toLowerCase().trim())
        .filter((c) => c === 'installation' || c === 'vai' || c === 'vp'),
    ),
  ]
}

/**
 * Tolérance sur l’écart % : Installation+VAI → ±2 % ; VP → ±4 %.
 * @returns {{ min: number, max: number }}
 */
export function distanceEcartPercentTolerance(prestationCodes) {
  const list = normalizePrestationCodes(prestationCodes)
  const s = new Set(list)
  const inst = s.has('installation')
  const vai = s.has('vai')
  const vp = s.has('vp')
  if (vp && !inst && !vai) return { min: -4, max: 4 }
  if (inst && vai && !vp) return { min: -2, max: 2 }
  if (vp) return { min: -4, max: 4 }
  return { min: -2, max: 2 }
}

/** Écart % = ((distance calculée − x) / x) × 100 — vérificateur */
export function computeDistanceEcartPercent(distanceCalculated, vmaxKmh) {
  const d = Number(distanceCalculated)
  const x = referenceXForVmax(vmaxKmh)
  if (x === null || !Number.isFinite(d)) return null
  return Math.round(((d - x) / x) * 10000) / 100
}

/** Écart % = ((distance − x) / x) × 100 — installateur seul (x selon V max). */
export function computeDistanceEcartPercentInstallateur(distanceCalculated, vmaxKmh) {
  const d = Number(distanceCalculated)
  const x = referenceXForVmaxInstallateur(vmaxKmh)
  if (x === null || !Number.isFinite(d)) return null
  return Math.round(((d - x) / x) * 10000) / 100
}

export function distanceConformeFromEcartPercentInstallateur(ecartPercent) {
  if (ecartPercent === null || ecartPercent === undefined) return null
  const n = Number(ecartPercent)
  if (!Number.isFinite(n)) return null
  const { min, max } = INSTALLATEUR_DISTANCE_ECART_TOLERANCE
  return n >= min && n <= max
}

export function distanceConformeFromEcartPercent(ecartPercent, prestationCodes) {
  if (ecartPercent === null || ecartPercent === undefined) return null
  const n = Number(ecartPercent)
  if (!Number.isFinite(n)) return null
  const { min, max } = distanceEcartPercentTolerance(prestationCodes)
  return n >= min && n <= max
}

export function distanceConformiteHint(prestationCodes, vmaxKmh) {
  const x = referenceXForVmax(vmaxKmh)
  const { min, max } = distanceEcartPercentTolerance(prestationCodes)
  const fmt = (n) => String(n).replace('.', ',')
  if (x === null) {
    return 'V max requise : 125, 140 ou 180 km/h (conformité auto indisponible)'
  }
  return `Écart % = ((distance − ${fmt(x)}) / ${fmt(x)}) × 100 — conforme entre ${fmt(min)} % et ${fmt(max)} %`
}

/** Texte d’aide distance — installateur seul (±2 %). */
export function distanceConformiteHintInstallateur(vmaxKmh) {
  const x = referenceXForVmaxInstallateur(vmaxKmh)
  const { min, max } = INSTALLATEUR_DISTANCE_ECART_TOLERANCE
  const fmt = (n) => String(n).replace('.', ',')
  if (x === null) {
    return 'V max requise : 125, 140 ou 180 km/h (conformité auto indisponible)'
  }
  return `Écart % = ((distance − ${fmt(x)}) / ${fmt(x)}) × 100 — conforme entre ${fmt(min)} % et ${fmt(max)} %`
}
