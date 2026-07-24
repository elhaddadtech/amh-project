export const KILOMETRAGE_ORDER_ERROR =
  'Le kilométrage après doit être supérieur au kilométrage avant.'

export function kilometrageNumeric(v) {
  if (v === null || v === undefined || v === '') return null
  const n = Number(v)
  return Number.isFinite(n) ? n : null
}

export function effectiveKilometrageFromDraft(draftVal, storedVal) {
  if (draftVal !== undefined) return kilometrageNumeric(draftVal)
  return kilometrageNumeric(storedVal)
}

export function isKilometrageOrderInvalid(avant, apres) {
  if (avant === null || apres === null) return false
  return apres <= avant
}

/** distance_valeur = kilométrage après − kilométrage avant */
export function computeDistanceValeurFromKilometrage(avant, apres) {
  if (avant === null || apres === null || apres <= avant) return null
  return Math.round((apres - avant) * 100) / 100
}
