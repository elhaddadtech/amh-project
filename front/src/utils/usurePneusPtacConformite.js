import { parseDecimalInput } from './decimalInput'
import { serializeUsurePneus, USURE_PNEUS_ARRIERE_OFFSET } from './usurePneus'

/** Seuil PTAC (kg) : < 3500 → 1,6 mm ; ≥ 3500 → 3,0 mm. */
export const PTAC_SEUIL_KG = 3500
export const USURE_MIN_PTAC_LEGER_MM = 1.6
export const USURE_MIN_PTAC_LOURD_MM = 3

/** Quatre usures de référence : avant G/D, arrière G/D (indices grille 8×2). */
export const USURE_PNEUS_CORNERS = [
  { side: 'g', idx: 0, label: 'Avant gauche (AG)' },
  { side: 'd', idx: 0, label: 'Avant droit (AD)' },
  { side: 'g', idx: USURE_PNEUS_ARRIERE_OFFSET, label: 'Arrière gauche (ARG)' },
  { side: 'd', idx: USURE_PNEUS_ARRIERE_OFFSET, label: 'Arrière droit (ARD)' },
]

export function isUsurePneusCornerIndex(side, idx) {
  return USURE_PNEUS_CORNERS.some((c) => c.side === side && c.idx === idx)
}

/** Usure minimale (mm) selon PTAC ; null si PTAC invalide. */
export function usureMinimaleMmFromPtac(ptacKg) {
  const ptac = parseDecimalInput(ptacKg)
  if (ptac === null || ptac < 0) return null
  return ptac < PTAC_SEUIL_KG ? USURE_MIN_PTAC_LEGER_MM : USURE_MIN_PTAC_LOURD_MM
}

export function usureMinimaleMmHintFromPtac(ptacKg) {
  const min = usureMinimaleMmFromPtac(ptacKg)
  if (min === null) return 'Saisissez le PTAC (kg) pour afficher le seuil d’usure requis.'
  const ptac = parseDecimalInput(ptacKg)
  if (ptac < PTAC_SEUIL_KG) {
    return `PTAC < ${PTAC_SEUIL_KG} kg : usure minimale requise ≥ ${USURE_MIN_PTAC_LEGER_MM} mm (AG, AD, ARG, ARD).`
  }
  return `PTAC ≥ ${PTAC_SEUIL_KG} kg : usure minimale requise ≥ ${USURE_MIN_PTAC_LOURD_MM} mm (AG, AD, ARG, ARD).`
}

/**
 * @param {import('./usurePneus').UsurePneusGrid|null|undefined} usurePneus
 * @param {number|string|null|undefined} ptacKg
 */
export function evaluateUsurePneusPtacCorners(usurePneus, ptacKg) {
  const minMm = usureMinimaleMmFromPtac(ptacKg)
  if (minMm === null) {
    return { minMm: null, corners: [], allConforme: null, hasNok: false, allMeasured: false }
  }

  const s = serializeUsurePneus(usurePneus)
  const corners = USURE_PNEUS_CORNERS.map((def) => {
    const mm = s[def.side][def.idx]
    const hasVal = mm !== null && mm !== undefined && mm !== ''
    const conforme = !hasVal ? null : Number(mm) >= minMm
    return { ...def, mm, conforme }
  })

  const measured = corners.filter((c) => c.conforme !== null)
  const hasNok = measured.some((c) => c.conforme === false)
  const allMeasured = measured.length === USURE_PNEUS_CORNERS.length
  const allConforme = allMeasured && measured.every((c) => c.conforme === true)

  return { minMm, corners, allConforme, hasNok, allMeasured }
}

export function conditionsUsurePneusPtacNonConforme(conditions) {
  if (!conditions || typeof conditions !== 'object') return false
  return evaluateUsurePneusPtacCorners(conditions.usure_pneus, conditions.ptac_kg).hasNok
}

/** Question critère « USURE DES PNEUS » (libellé API / seeder). */
export function isUsureDesPneusControleQuestion(question) {
  const t = String(question?.question_text ?? '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
  return /\busure\b/.test(t) && /\bpneu/.test(t)
}
