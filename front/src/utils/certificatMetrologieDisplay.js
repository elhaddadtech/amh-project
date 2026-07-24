/**
 * Valeurs métrologie certificat (w, l, k) : entier sans décimales.
 * @param {unknown} v
 * @returns {string}
 */
export function formatCertificatMetrologieEntier(v) {
  if (v === null || v === undefined || v === '' || v === '—') return ''
  const n = Number(String(v).replace(',', '.').trim())
  if (Number.isFinite(n)) return String(Math.round(n))
  return String(v).trim()
}
