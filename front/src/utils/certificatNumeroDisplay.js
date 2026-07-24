/**
 * Aligné sur App\Models\Demande::formatCertificatNumeroPourAffichage : « 0005 /26 » sans préfixe CERT.
 */
import { formatDocumentNumeroAnneeCourte } from './documentNumeroDisplay'

export { formatDocumentNumeroAnneeCourte } from './documentNumeroDisplay'

export function formatCertificatNumeroAffichage(raw) {
  if (raw == null) return '—'
  let val = String(raw).trim().replace(/\u00A0/g, ' ')
  if (val === '' || val === '—') return '—'
  val = val.replace(/\s+/g, ' ').trim()

  const hasAsterisk = /\*\s*$/u.test(val)
  if (hasAsterisk) {
    val = val.replace(/\s*\*\s*$/u, '').trim()
  }

  let m = val.match(/^CERT[\s_-]*(\d{4})[\s_-]*(\d{4})\s*$/iu)
  if (m) {
    const year = Number.parseInt(m[1], 10)
    const seq = Number.parseInt(m[2], 10)
    const formatted = formatDocumentNumeroAnneeCourte(`${String(seq).padStart(4, '0')} /${year}`)
    return hasAsterisk ? `${formatted} *` : formatted
  }

  if (/^CERT\b/iu.test(val)) {
    const rest = val.replace(/^CERT[\s:._-]*/iu, '').trim()
    m = rest.match(/^(\d+)\s*\/\s*(\d{4})\s*$/)
    if (m) {
      const seq = Number.parseInt(m[1], 10)
      const y = Number.parseInt(m[2], 10)
      const formatted = formatDocumentNumeroAnneeCourte(`${String(seq).padStart(4, '0')} /${y}`)
      return hasAsterisk ? `${formatted} *` : formatted
    }
  }

  m = val.match(/^(\d+)\s*\/\s*(\d{4})\s*$/)
  if (m) {
    const seq = Number.parseInt(m[1], 10)
    const y = Number.parseInt(m[2], 10)
    const formatted = formatDocumentNumeroAnneeCourte(`${String(seq).padStart(4, '0')} /${y}`)
    return hasAsterisk ? `${formatted} *` : formatted
  }

  const formatted = formatDocumentNumeroAnneeCourte(val)
  return hasAsterisk && formatted !== '—' ? `${formatted} *` : formatted
}
