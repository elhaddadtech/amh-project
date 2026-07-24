/** Affichage FR d’une date ISO (YYYY-MM-DD) sans conversion fuseau. */
export function isoDateToFrDisplay(iso) {
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso ?? '').slice(0, 10))
  if (!m) return String(iso ?? '')
  return `${m[3]}/${m[2]}/${m[1]}`
}

function tryIsoFromDmyParts(dayRaw, monthRaw, yearRaw) {
  const day = String(dayRaw).padStart(2, '0')
  const month = String(monthRaw).padStart(2, '0')
  const year = String(yearRaw)
  const d = Number(day)
  const mo = Number(month)
  if (!/^\d{4}$/.test(year) || mo < 1 || mo > 12 || d < 1 || d > 31) return null
  return `${year}-${month}-${day}`
}

/**
 * Formate une saisie en cours : chiffres seuls → JJ/MM/AAAA (ex. 12032023 → 12/03/2023).
 * Les « / » sont insérés automatiquement après le jour et le mois.
 */
export function formatManualDateFrInput(text) {
  const digits = String(text ?? '').replace(/\D/g, '').slice(0, 8)
  if (!digits) return ''
  if (digits.length <= 2) return digits
  if (digits.length <= 4) return `${digits.slice(0, 2)}/${digits.slice(2)}`
  return `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`
}

/**
 * Normalise une saisie manuelle vers ISO `YYYY-MM-DD`.
 * Accepte JJ/MM/AAAA, 8 chiffres consécutifs (JJMMAAAA) et l’ISO déjà valide.
 */
export function parseManualDateFrToIso(text) {
  const t = String(text ?? '').trim()
  if (!t) return ''
  if (/^\d{4}-\d{2}-\d{2}$/.test(t)) return t

  const digitsOnly = t.replace(/\D/g, '')
  if (digitsOnly.length === 8) {
    const iso = tryIsoFromDmyParts(
      digitsOnly.slice(0, 2),
      digitsOnly.slice(2, 4),
      digitsOnly.slice(4, 8),
    )
    if (iso) return iso
  }

  const m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(t)
  if (!m) return t
  const iso = tryIsoFromDmyParts(m[1], m[2], m[3])
  return iso ?? t
}

/** Valeur affichée dans un champ texte : ISO → FR, sinon texte saisi tel quel. */
export function manualDateFieldDisplay(value) {
  const s = String(value ?? '').trim()
  if (!s) return ''
  if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return isoDateToFrDisplay(s)
  return formatManualDateFrInput(s)
}
