/**
 * Filtre la saisie en direct (virgule/point, signe optionnel en tête) — utile sur Android
 * où inputmode="decimal" n’affiche pas le « − ».
 */
export function sanitizeDecimalInput(raw, { allowNegative = true } = {}) {
  if (raw === null || raw === undefined) return ''
  let s = String(raw).replace(/\u2212/g, '-').replace(/\s/g, '')

  let sign = ''
  if (allowNegative) {
    if (s.startsWith('+')) {
      sign = '+'
      s = s.slice(1)
    } else if (s.startsWith('-')) {
      sign = '-'
      s = s.slice(1)
    }
  } else {
    s = s.replace(/^[+-]+/, '')
  }

  let body = ''
  let sepUsed = false
  for (const ch of s) {
    if (ch >= '0' && ch <= '9') {
      body += ch
    } else if ((ch === ',' || ch === '.') && !sepUsed) {
      body += ch
      sepUsed = true
    }
  }

  return sign + body
}

/** Parse une saisie décimale (virgule ou point, signe + / − optionnel). */
export function parseDecimalInput(v) {
  if (v === null || v === undefined) return null
  let s = String(v).trim().replace(/\s/g, '')
  s = s.replace(/\u2212/g, '-') // tiret unicode (−) → ASCII
  s = s.replace(',', '.')
  if (s === '' || s === '-' || s === '+' || s === '.' || s === '-.' || s === '+.') return null
  const n = parseFloat(s)
  return Number.isFinite(n) ? n : null
}

/** Affichage champ texte (virgule décimale). */
export function formatDecimalField(v) {
  if (v === null || v === undefined || v === '') return ''
  const n = Number(v)
  if (!Number.isFinite(n)) return ''
  return String(n).replace('.', ',')
}

/** Affichage avec signe explicite si positif (ex. +2 ou -2,5). */
export function formatSignedDecimalField(v) {
  if (v === null || v === undefined || v === '') return ''
  const n = Number(v)
  if (!Number.isFinite(n)) return ''
  const body = String(Math.abs(n)).replace('.', ',')
  if (n > 0) return `+${body}`
  if (n < 0) return `-${body}`
  return body
}

/** Kilométrage compteur (km) : entier pour l'API (colonnes SQL integer). */
export function parseDecimalKm(v) {
  const n = parseDecimalInput(v)
  if (n === null) return null
  return Math.round(n * 100) / 100
}

const CONTROLE_DISQUE_KM_DECIMAL_KEYS = ['kilometrage_avant', 'kilometrage_apres', 'distance_parcourue']

/** Normalise les champs km du bloc controle_disque avant envoi API. */
export function normalizeControleDisqueKmForApi(controleDisque) {
  if (!controleDisque || typeof controleDisque !== 'object') return controleDisque
  const out = { ...controleDisque }
  for (const key of CONTROLE_DISQUE_KM_DECIMAL_KEYS) {
    if (key in out) out[key] = parseDecimalKm(out[key])
  }
  return out
}
