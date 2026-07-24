import { parseDecimalInput } from './decimalInput'

/** 8 mesures par côté (G ou D) : 4 avant + 4 arrière. */
export const USURE_PNEUS_SIDE_COUNT = 8

export const USURE_PNEUS_AVANT_OFFSET = 0
export const USURE_PNEUS_AVANT_COUNT = 4
export const USURE_PNEUS_ARRIERE_OFFSET = 4
export const USURE_PNEUS_ARRIERE_COUNT = 4

export const usurePneusAvantIndexes = [0, 1, 2, 3]
export const usurePneusArriereIndexes = [4, 5, 6, 7]

export function emptyUsurePneus() {
  return {
    g: Array.from({ length: USURE_PNEUS_SIDE_COUNT }, () => null),
    d: Array.from({ length: USURE_PNEUS_SIDE_COUNT }, () => null),
  }
}

function toNumOrNull(v) {
  if (v === null || v === undefined || v === '') return null
  if (typeof v === 'string') return parseDecimalInput(v)
  const n = Number(v)
  return Number.isFinite(n) ? n : null
}

function coerceUsureSideArray(raw) {
  if (Array.isArray(raw)) {
    return Array.from({ length: USURE_PNEUS_SIDE_COUNT }, (_, i) => toNumOrNull(raw[i]))
  }
  if (raw && typeof raw === 'object') {
    return Array.from({ length: USURE_PNEUS_SIDE_COUNT }, (_, i) =>
      toNumOrNull(raw[i] ?? raw[String(i)]),
    )
  }
  return Array.from({ length: USURE_PNEUS_SIDE_COUNT }, () => null)
}

/** Normalise API / brouillon ; repli sur les 4 champs historiques si besoin. */
export function normalizeUsurePneus(raw, legacy = {}) {
  const out = emptyUsurePneus()
  if (raw && typeof raw === 'object') {
    const g = coerceUsureSideArray(raw.g)
    const d = coerceUsureSideArray(raw.d)
    for (let i = 0; i < USURE_PNEUS_SIDE_COUNT; i++) {
      out.g[i] = g[i]
      out.d[i] = d[i]
    }
    if (out.g.some((v) => v != null) || out.d.some((v) => v != null)) {
      return out
    }
  }
  out.g[0] = toNumOrNull(legacy.usure_ag)
  out.d[0] = toNumOrNull(legacy.usure_ad)
  out.g[USURE_PNEUS_ARRIERE_OFFSET] = toNumOrNull(legacy.usure_arg)
  out.d[USURE_PNEUS_ARRIERE_OFFSET] = toNumOrNull(legacy.usure_ard)
  return out
}

export function serializeUsurePneus(usurePneus) {
  const src = usurePneus && typeof usurePneus === 'object' ? usurePneus : emptyUsurePneus()
  return {
    g: Array.from({ length: USURE_PNEUS_SIDE_COUNT }, (_, i) => toNumOrNull(src.g?.[i])),
    d: Array.from({ length: USURE_PNEUS_SIDE_COUNT }, (_, i) => toNumOrNull(src.d?.[i])),
  }
}

export function usurePneusIsComplete(usurePneus, hasValue) {
  const s = serializeUsurePneus(usurePneus)
  return s.g.every((v) => hasValue(v)) && s.d.every((v) => hasValue(v))
}

/** Ligne i (0–3) du tableau fiche intervention : G/D avant + G/D arrière. */
export function pneuUsureFicheRow(usure, rowIdx) {
  const legacy = usure && typeof usure === 'object' ? usure : {}
  const normalized = normalizeUsurePneus(legacy, {
    usure_ag: legacy.ag,
    usure_ad: legacy.ad,
    usure_arg: legacy.arg,
    usure_ard: legacy.ard,
  })
  const i = Number(rowIdx)
  if (!Number.isFinite(i) || i < 0 || i > 3) {
    return { ag: null, ad: null, arg: null, ard: null }
  }
  return {
    ag: normalized.g[i],
    ad: normalized.d[i],
    arg: normalized.g[i + USURE_PNEUS_ARRIERE_OFFSET],
    ard: normalized.d[i + USURE_PNEUS_ARRIERE_OFFSET],
  }
}
