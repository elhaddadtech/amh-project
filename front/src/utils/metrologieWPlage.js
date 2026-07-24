/**
 * W1, W2, W3, W (moyen) et k — règle métier commune installateur & vérificateur VAI.
 * Plage [2400, 35000] inclusive.
 */
export const W_METRO_MIN = 2400
export const W_METRO_MAX = 35000
export const W_METRO_PLAGE_TEXTE = `${W_METRO_MIN} à ${W_METRO_MAX} (inclus)`

/**
 * @param {unknown} v
 * @returns {boolean}
 */
export function wDansPlage2400_35000(v) {
  if (v === null || v === undefined || v === '') return false
  const n = Number(v)
  return Number.isFinite(n) && n >= W_METRO_MIN && n <= W_METRO_MAX
}

/** Alias : k utilise la même plage que W. */
export const kDansPlage2400_35000 = wDansPlage2400_35000

/**
 * Règle Quasar (q-input) : W obligatoire + 2400–35000 (inclus).
 * @param {unknown} v
 * @returns {true|string}
 */
export function ruleWQuasarObligatoire(v) {
  if (v === null || v === undefined || v === '') {
    return `W obligatoire (entre ${W_METRO_MIN} et ${W_METRO_MAX} inclus).`
  }
  const n = Number(v)
  if (!Number.isFinite(n)) return 'Valeur W invalide.'
  if (n < W_METRO_MIN || n > W_METRO_MAX) {
    return `W entre ${W_METRO_MIN} et ${W_METRO_MAX} (inclus).`
  }
  return true
}

/**
 * Règle Quasar (q-input) : k obligatoire + 2400–35000 (inclus).
 * @param {unknown} v
 * @returns {true|string}
 */
export function ruleKQuasarObligatoire(v) {
  if (v === null || v === undefined || v === '') {
    return `k obligatoire (entre ${W_METRO_MIN} et ${W_METRO_MAX} inclus).`
  }
  const n = Number(v)
  if (!Number.isFinite(n)) return 'Valeur k invalide.'
  if (n < W_METRO_MIN || n > W_METRO_MAX) {
    return `k entre ${W_METRO_MIN} et ${W_METRO_MAX} (inclus).`
  }
  return true
}

/**
 * @param {string} label ex. "W1"
 * @returns {string}
 */
export function messageToastWInvalide(label) {
  return `${label} : entre ${W_METRO_MIN} et ${W_METRO_MAX} (inclus).`
}

/**
 * @returns {string}
 */
export function messageToastKInvalide() {
  return `k : entre ${W_METRO_MIN} et ${W_METRO_MAX} (inclus).`
}
