/** Seuil L (mm) : en dessous → libellé colonne « Piste/Banc », au-dessus ou égal → « Banc ». */
export const L_PISTE_BANC_SEUIL = 2400

/**
 * Libellé d’en-tête colonne lieu de contrôle (rapport de vérification, etc.).
 * @param {unknown} lMm circonférence L de référence (mm)
 * @returns {'Piste/Banc'|'Banc'}
 */
export function rapportPisteBancColumnLabel(lMm) {
  if (lMm === null || lMm === undefined || lMm === '') return 'Piste/Banc'
  const n = Number(lMm)
  if (Number.isFinite(n) && n >= L_PISTE_BANC_SEUIL) return 'Banc'
  return 'Piste/Banc'
}

/**
 * L de référence pour le rapport (priorité L cor, puis L ins).
 * @param {object|null|undefined} payload
 * @returns {number|null}
 */
export function resolveRapportLcirconferenceMm(payload) {
  const c = payload?.controles?.circonference
  if (!c) return null
  for (const key of ['l_cor', 'l_ins']) {
    const v = c[key]
    if (v !== null && v !== undefined && v !== '') {
      const n = Number(v)
      if (Number.isFinite(n)) return n
    }
  }
  return null
}

/**
 * @param {object|null|undefined} payload
 * @returns {'Piste/Banc'|'Banc'}
 */
/**
 * @param {object|null|undefined} ch
 * @returns {boolean}
 */
export function rapportChronotachygrapheHasData(ch) {
  if (!ch || typeof ch !== 'object') return false
  for (const field of ['marque', 'type', 'numero_serie', 'annee_fabrication', 'numero_homologation']) {
    const v = String(ch[field] ?? '').trim()
    if (v && v !== '—') return true
  }
  if (ch.v_max != null && String(ch.v_max).trim() !== '') return true
  if (ch.voltage) return true
  return false
}

/** Colonne EMT à mettre en évidence : `vai` ou `vp` (rapport de vérification). */
function fmtRapportMetrologieNum(n) {
  if (n === null || n === undefined || n === '') return '—'
  return String(n)
}

/** VP seule : L / W / K (valeurs cor uniquement). VAI / Installation+VAI : ins + cor. */
export function rapportMetrologieLigneL(controles, isVp) {
  const x = controles?.circonference
  if (!x) return '—'
  if (isVp) {
    const v = x.l_cor
    return v != null && v !== '' ? `L=${fmtRapportMetrologieNum(v)} mm` : '—'
  }
  return `L ins=${fmtRapportMetrologieNum(x.l_ins)} mm · L cor=${fmtRapportMetrologieNum(x.l_cor)} mm`
}

export function rapportMetrologieLigneW(controles, isVp) {
  const x = controles?.coefficient_w
  if (!x) return '—'
  if (isVp) {
    const v = x.w_cor
    return v != null && v !== '' ? `W=${fmtRapportMetrologieNum(v)} imp/km` : '—'
  }
  return `W ins=${fmtRapportMetrologieNum(x.w_ins)} · W cor=${fmtRapportMetrologieNum(x.w_cor)} imp/km`
}

export function rapportMetrologieLigneK(controles, isVp) {
  const x = controles?.constante_k
  if (!x) return '—'
  if (isVp) {
    const v = x.k_cor
    return v != null && v !== '' ? `K=${fmtRapportMetrologieNum(v)} imp/km` : '—'
  }
  return `K ins=${fmtRapportMetrologieNum(x.k_ins)} · K cor=${fmtRapportMetrologieNum(x.k_cor)} imp/km`
}

export function rapportEmtActiveKind(payload) {
  const explicit = String(payload?.prestation_emt_active ?? '').toLowerCase()
  if (explicit === 'vai' || explicit === 'vp') return explicit

  const typeCode = String(
    payload?.demande_type_code ?? payload?.prestation_code ?? '',
  ).toLowerCase()
  if (typeCode === 'vp') return 'vp'
  if (typeCode === 'vai') return 'vai'

  const ivType = String(payload?.intervention_type ?? '').toLowerCase()
  if (ivType === 'vp') return 'vp'
  if (ivType === 'vai') return 'vai'

  const codes = Array.isArray(payload?.prestation_codes)
    ? payload.prestation_codes.map((c) => String(c).toLowerCase())
    : []
  if (codes.length === 1 && codes[0] === 'vp') return 'vp'
  if (codes.includes('vp') && !codes.includes('vai')) return 'vp'
  if (codes.includes('vai') && !codes.includes('vp')) return 'vai'

  return 'vai'
}

export function rapportPisteBancColumnLabelFromPayload(payload) {
  const fromEntete = payload?.entete?.lieu_controle_label ?? payload?.entete?.lieu_controle
  if (fromEntete === 'Piste/Banc' || fromEntete === 'Banc') return fromEntete
  return rapportPisteBancColumnLabel(resolveRapportLcirconferenceMm(payload))
}
