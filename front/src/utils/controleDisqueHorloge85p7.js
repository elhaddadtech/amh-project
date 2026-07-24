import { parseDecimalInput } from './decimalInput'

/** Seuil d’écart (s) — conforme si |écart| ≤ cette valeur (intervalle [-85,7 ; 85,7]). */
export const HORLOGE_DERIVE_ECART_MAX_SEC = 85.7

export function horlogeEcartConformiteHint() {
  const m = String(HORLOGE_DERIVE_ECART_MAX_SEC).replace('.', ',')
  return `Conforme si l'écart est entre -${m} et ${m} s (virgule ou point)`
}

export function roundHorlogeSec(n) {
  if (!Number.isFinite(n)) return null
  return Math.round(n * 100) / 100
}

/** Écart = |mesure 1 − mesure 2|. */
export function computeHorlogeEcartFromTwoMeasures(m1, m2) {
  const na = Number(m1)
  const nb = Number(m2)
  if (!Number.isFinite(na) || !Number.isFinite(nb)) return null
  return roundHorlogeSec(Math.abs(na - nb))
}

/** Écart saisi directement (un seul champ) — virgule ou point, valeurs négatives autorisées. */
export function parseHorlogeEcartInput(v) {
  const n = parseDecimalInput(v)
  if (n === null) return null
  return roundHorlogeSec(n)
}

export function horlogeConformeFromEcart(ecart) {
  if (ecart === null || ecart === undefined) return null
  const n = Number(ecart)
  if (!Number.isFinite(n)) return null
  return Math.abs(n) <= HORLOGE_DERIVE_ECART_MAX_SEC
}

/**
 * Reprend l’écart en champ unique : deux mesures legacy → écart ; sinon metadata si vide.
 * @param {Record<string, unknown>} disque
 * @param {unknown} metaHorlogeEcart
 */
export function normalizeHorlogeEcartFromLegacyDisque(disque, metaHorlogeEcart) {
  if (!disque || typeof disque !== 'object') return
  const v2 = disque.horloge_valeur_2
  const hasSecond = v2 !== null && v2 !== undefined && v2 !== ''
  if (hasSecond) {
    const ecart = computeHorlogeEcartFromTwoMeasures(disque.horloge_valeur, v2)
    if (ecart != null) disque.horloge_valeur = ecart
    disque.horloge_valeur_2 = null
    return
  }
  const v1 = disque.horloge_valeur
  const emptyV1 = v1 === null || v1 === undefined || v1 === ''
  if (emptyV1 && metaHorlogeEcart !== null && metaHorlogeEcart !== undefined && metaHorlogeEcart !== '') {
    const parsed = parseHorlogeEcartInput(metaHorlogeEcart)
    if (parsed != null) disque.horloge_valeur = parsed
  }
}

/**
 * Profils concernés : installation seul, VAI seul, installation + VAI, VP seul.
 * Autres combinaisons (ex. installation + VP, VAI + VP, triple) : saisie / conformité inchangées.
 *
 * @param {unknown[]} prestationCodes
 */
export function useHorlogeDeriveRule85p7(prestationCodes) {
  const s = new Set(
    (Array.isArray(prestationCodes) ? prestationCodes : [])
      .map((c) => String(c).toLowerCase().trim())
      .filter((c) => c === 'installation' || c === 'vai' || c === 'vp'),
  )
  const inst = s.has('installation')
  const vai = s.has('vai')
  const vp = s.has('vp')
  const n = s.size
  if (n === 1 && inst) return true
  if (n === 1 && vai) return true
  if (n === 1 && vp) return true
  if (n === 2 && inst && vai && !vp) return true
  return false
}
