/**
 * Affichage num/année : 1199/2026 → 1199/26, RV- 0895 /2026 → RV- 0895 /26.
 * Aligné sur App\Models\Demande::formatNumeroAnneeCourtePourAffichage.
 * @param {string|null|undefined} raw
 * @returns {string}
 */
export function formatDocumentNumeroAnneeCourte(raw) {
  if (raw == null) return '—'
  let val = String(raw).trim().replace(/\u00A0/g, ' ')
  if (val === '' || val === '—') return '—'
  const hasAsterisk = /\*\s*$/u.test(val)
  if (hasAsterisk) {
    val = val.replace(/\s*\*\s*$/u, '').trim()
  }

  const formatted = val.replace(/(\/)\s*(\d{4})(?=\s*$)/, (_, slash, year) => `${slash}${year.slice(-2)}`)
  if (formatted === '—') return formatted
  return hasAsterisk ? `${formatted} *` : formatted
}
