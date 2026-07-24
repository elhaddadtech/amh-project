/** Helpers — référentiel marques pneu (select installateur / vérificateur). */

export function normalizeMarquesPneuList(payload) {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  return []
}

/** Conserve une valeur déjà saisie (legacy) absente du référentiel actif. */
export function ensureMarquePneuInOptions(list, currentValue) {
  const rows = Array.isArray(list) ? list : []
  const v = String(currentValue ?? '').trim()
  if (!v) return rows
  if (rows.some((m) => String(m?.libelle ?? '').trim() === v)) return rows
  return [...rows, { id: null, libelle: v, actif: false, legacy: true }]
}

export function marquePneuToSelectOptions(list) {
  return (Array.isArray(list) ? list : []).map((m) => ({
    label: String(m?.libelle ?? ''),
    value: String(m?.libelle ?? ''),
  }))
}
