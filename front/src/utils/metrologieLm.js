/**
 * Lm (mm) = (Ld + Lg) / 2, arrondi à l'entier le plus proche (sans décimales).
 * @param {unknown} ld
 * @param {unknown} lg
 * @returns {number|null}
 */
export function computeLmFromLdLgMm(ld, lg) {
  const a = Number(ld)
  const b = Number(lg)
  if (!Number.isFinite(a) || !Number.isFinite(b)) return null
  return Math.round((a + b) / 2)
}

/**
 * @param {unknown} ld
 * @param {unknown} lg
 * @returns {string}
 */
export function formatLmFromLdLgDisplay(ld, lg) {
  const lm = computeLmFromLdLgMm(ld, lg)
  return lm === null ? '' : String(lm)
}
