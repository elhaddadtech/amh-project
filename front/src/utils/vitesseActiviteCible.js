/**
 * Tests de vitesse VAI — interface simple avec sélection de vitesse cible.
 * Vitesse sélectionnable : 125 / 140 / 180 km/h.
 * Chaque vitesse cible a 6 lignes fixes.
 * Écart = point_test - valeur mesurée (km/h).
 * Conforme si écart ∈ [-4, 4], sinon non conforme.
 */

export const SPEED_OPTIONS = ['125', '140', '180']

/** @type {Record<string, Array<{point_test: string, test_type: string}>>} */
export const SPEED_TEST_PROFILES = {
  '125': [
    { point_test: '125', test_type: 'Vitesse max' },
    { point_test: '0', test_type: 'Conduite' },
    { point_test: '40', test_type: 'Conduite' },
    { point_test: '70', test_type: 'Conduite' },
    { point_test: '100', test_type: 'Conduite' },
    { point_test: '0', test_type: 'Arrêt' },
  ],
  '140': [
    { point_test: '140', test_type: 'Vitesse max' },
    { point_test: '0', test_type: 'Conduite' },
    { point_test: '40', test_type: 'Conduite' },
    { point_test: '80', test_type: 'Conduite' },
    { point_test: '120', test_type: 'Conduite' },
    { point_test: '0', test_type: 'Arrêt' },
  ],
  '180': [
    { point_test: '180', test_type: 'Vitesse max' },
    { point_test: '0', test_type: 'Conduite' },
    { point_test: '40', test_type: 'Conduite' },
    { point_test: '100', test_type: 'Conduite' },
    { point_test: '160', test_type: 'Conduite' },
    { point_test: '0', test_type: 'Arrêt' },
  ],
}

export const TESTS_PER_SPEED = 6
export const VITESSE_MATRIX_ROW_COUNT = TESTS_PER_SPEED
export const VITESSE_MATRIX_ROW_COUNT_VERIFIER = TESTS_PER_SPEED + 1
const VERIFIER_ZERO_ROW_TEST_TYPE_LEGACY = 'Vitesse 0 (complément V max demande)'
export const VERIFIER_DEMANDE_ZERO_ROW_TEST_TYPE = ''
export const CONFORME_ECART_MIN = -4
export const CONFORME_ECART_MAX = 4

/** Écart km/h — conformité tests activité, demandes VP seules (vérificateur). */
export const CONFORME_ECART_VP_MIN = -6
export const CONFORME_ECART_VP_MAX = 6

function rowId(c, slot) {
  return `vat-${c}-s${slot}`
}

/** Profil 6 lignes pour une V max hors 125/140/180 (points dérivés du gabarit 125). */
function buildGenericProfileFromVmax(vmax) {
  const v = Math.round(Number(vmax))
  if (!Number.isFinite(v) || v <= 0) {
    return SPEED_TEST_PROFILES[SPEED_OPTIONS[0]]
  }
  const scale = v / 125
  return [
    { point_test: String(v), test_type: 'Vitesse max' },
    { point_test: '0', test_type: 'Conduite' },
    { point_test: String(Math.max(0, Math.round(40 * scale))), test_type: 'Conduite' },
    { point_test: String(Math.max(0, Math.round(70 * scale))), test_type: 'Conduite' },
    { point_test: String(Math.max(0, Math.round(100 * scale))), test_type: 'Conduite' },
    { point_test: '0', test_type: 'Arrêt' },
  ]
}

function getProfileRowsForCible(cibleStr) {
  if (cibleStr != null && SPEED_TEST_PROFILES[String(cibleStr)]) {
    return SPEED_TEST_PROFILES[String(cibleStr)]
  }
  const n = Number(cibleStr)
  if (Number.isFinite(n) && n > 0) {
    return buildGenericProfileFromVmax(n)
  }
  return SPEED_TEST_PROFILES[SPEED_OPTIONS[0]]
}

/**
 * Moyenne arithmétique (plages si cible multi-nombre)
 * @param {string|null|undefined} c
 * @returns {number|null}
 */
export function targetRefKmhFromCible(c) {
  if (c == null || c === '') return null
  const s = String(c).replace(/\s/g, '')
  if (!s) return null
  const parts = s
    .split(/[,\/]+/)
    .map((p) => p.trim())
    .filter(Boolean)
  const nums = parts
    .map((p) => {
      const n = parseFloat(p)
      return Number.isFinite(n) ? n : null
    })
    .filter((n) => n != null)
  if (!nums.length) return null
  return nums.reduce((a, b) => a + b, 0) / nums.length
}

/**
 * @param {string|null|undefined} c
 * @param {string|null|undefined} [pointTest]
 * @param {number|null|undefined} [matrixSlot] index ligne
 * @param {number} [stepTotal]
 * @returns {string}
 */
export function cibleToLabel(c, pointTest, matrixSlot, stepTotal = TESTS_PER_SPEED) {
  if (c == null || c === '') return '—'
  const s = String(c).replace(/\s/g, '')
  if (s === '0') return '0 km/h (repos / arrêt)'
  if (s.includes(',') && !s.includes('/')) {
    return `${s.split(',').map((x) => x.trim()).join(' / ')} km/h (plage)`
  }
  const base = `${s} km/h (cible)`
  const total = Number.isFinite(Number(stepTotal)) && Number(stepTotal) > 0 ? Number(stepTotal) : TESTS_PER_SPEED
  const step = matrixSlot != null && matrixSlot >= 0 ? `, étape ${Number(matrixSlot) + 1}/${total}` : ''
  if (pointTest != null && String(pointTest) !== '') {
    return `${base}${step} @ point test ${String(pointTest)} km/h`
  }
  return base + step
}

let _idSeq = 1

/**
 * @param {object} over
 * @param {string} [over.cible] 125 | 140 | 180
 * @param {string} [over.point_test]
 * @param {string} [over.test_type]
 * @param {number} [over.matrix_slot] 0..5 index du profil cible
 */
export function newActivityVitesseRow(over = {}) {
  let v = over.valeur_mesuree
  if (v === undefined || v === null || v === '') v = null
  else {
    const n = Number(v)
    v = Number.isFinite(n) ? n : null
  }
  let e = over.ecart
  if (e === undefined || e === null || e === '') e = null
  else {
    const n = Number(e)
    e = Number.isFinite(n) ? n : null
  }
  const rawCible = over.cible != null && over.cible !== '' ? String(over.cible) : SPEED_OPTIONS[0]
  const nC = Number(rawCible)
  const cible = Number.isFinite(nC) && nC > 0 ? String(Math.round(nC)) : String(SPEED_OPTIONS[0])
  const profile = getProfileRowsForCible(cible)
  const slot =
    over.matrix_slot != null && over.matrix_slot !== '' && !Number.isNaN(Number(over.matrix_slot))
      ? Number(over.matrix_slot)
      : 0
  const safeSlot = Math.min(TESTS_PER_SPEED - 1, Math.max(0, slot))
  const profileRow = profile[safeSlot] || profile[0]
  const point_test =
    over.point_test != null && over.point_test !== ''
      ? String(over.point_test)
      : String(profileRow?.point_test ?? '0')
  const test_type =
    over.test_type != null && over.test_type !== ''
      ? String(over.test_type)
      : String(profileRow?.test_type ?? 'Conduite')
  return {
    _id: over._id || rowId(cible, safeSlot) || `vat-f-${_idSeq++}`,
    cible,
    matrix_slot: safeSlot,
    point_test,
    test_type,
    valeur_mesuree: v,
    ecart: e,
    conforme: over.conforme === true || over.conforme === false ? over.conforme : null,
  }
}

/**
 * Lignes du profil pour une vitesse cible
 * @param {string|number} [selectedCible='125']
 * @param {{ appendDemandeZeroRow?: boolean }} [opts]
 */
export function createDefaultVitesseMatrix(selectedCible = '125', opts = {}) {
  const append = opts.appendDemandeZeroRow === true
  const n = Number(selectedCible)
  const cible = Number.isFinite(n) && n > 0 ? String(Math.round(n)) : '125'
  const profile = getProfileRowsForCible(cible)
  const out = []
  for (let s = 0; s < TESTS_PER_SPEED; s++) {
    const p = profile[s]
    out.push(
      newActivityVitesseRow({
        cible,
        matrix_slot: s,
        point_test: p?.point_test,
        test_type: p?.test_type,
        _id: rowId(cible, s),
      }),
    )
  }
  if (append && Number(cible) > 0) {
    out.push({
      _id: rowId(cible, TESTS_PER_SPEED),
      cible,
      matrix_slot: TESTS_PER_SPEED,
      point_test: '0',
      test_type: VERIFIER_DEMANDE_ZERO_ROW_TEST_TYPE,
      valeur_mesuree: null,
      ecart: null,
      conforme: null,
    })
  }
  return out
}

/**
 * @param {object} row
 * @param {string} row.cible
 * @param {string} row.point_test
 */
export function recomputeEcartKmh(row, ecartMin = CONFORME_ECART_MIN, ecartMax = CONFORME_ECART_MAX) {
  const t = Number(row?.point_test)
  const m = row.valeur_mesuree
  if (t == null || m === null || m === undefined || m === '' || Number.isNaN(Number(m))) {
    row.ecart = null
    row.conforme = null
    return
  }
  const ec = t - Number(m)
  row.ecart = Math.round(ec * 100) / 100
  row.conforme = row.ecart >= ecartMin && row.ecart <= ecartMax
}

function applyPersistedData(baseRow, hit, ecartMin = CONFORME_ECART_MIN, ecartMax = CONFORME_ECART_MAX) {
  if (!hit || typeof hit !== 'object') {
    recomputeEcartKmh(baseRow, ecartMin, ecartMax)
    return baseRow
  }
  const v = hit.valeur_mesuree
  if (v != null && v !== '') {
    const n = Number(v)
    if (Number.isFinite(n)) baseRow.valeur_mesuree = n
  }
  if (hit.conforme === true || hit.conforme === false) baseRow.conforme = hit.conforme
  if (hit.test_type != null && hit.test_type !== '') baseRow.test_type = String(hit.test_type)
  if (baseRow.matrix_slot === TESTS_PER_SPEED) {
    baseRow.test_type = VERIFIER_DEMANDE_ZERO_ROW_TEST_TYPE
  }
  recomputeEcartKmh(baseRow, ecartMin, ecartMax)
  return baseRow
}

/**
 * @param {Array} list
 * @param {number|null|undefined} [preferredCibleKmh] V max demande — prioritaire sur la cible déduite des lignes
 * @param {number} [ecartMin]
 * @param {number} [ecartMax]
 * @param {{ appendDemandeZeroRow?: boolean }} [opts]
 * @returns {Array<object>}
 */
export function normalizeTestsActiviteVitesse(
  list,
  preferredCibleKmh = null,
  ecartMin = CONFORME_ECART_MIN,
  ecartMax = CONFORME_ECART_MAX,
  opts = {},
) {
  const matrixOpts = { appendDemandeZeroRow: opts.appendDemandeZeroRow === true }
  let selectedCible = null
  if (preferredCibleKmh != null && preferredCibleKmh !== '' && Number.isFinite(Number(preferredCibleKmh))) {
    const pk = Number(preferredCibleKmh)
    selectedCible = pk > 0 ? String(Math.round(pk)) : null
  }

  if (!Array.isArray(list) || list.length === 0) {
    return createDefaultVitesseMatrix(selectedCible || '125', matrixOpts)
  }

  if (!selectedCible) {
    for (const t of list) {
      const c = t?.cible != null && t.cible !== '' ? String(t.cible).trim() : null
      if (c != null && Number.isFinite(Number(c)) && Number(c) > 0) {
        selectedCible = String(Math.round(Number(c)))
        break
      }
    }
  }
  if (!selectedCible) selectedCible = '125'

  const defaults = createDefaultVitesseMatrix(selectedCible, matrixOpts)
  const bySlot = new Map()
  for (const t of list) {
    if (!t || typeof t !== 'object') continue
    const s = t.matrix_slot
    if (s != null && s !== '' && !Number.isNaN(Number(s))) {
      bySlot.set(`s${Number(s)}`, t)
      continue
    }
    const pt = t.point_test != null && t.point_test !== '' ? String(t.point_test) : null
    const ttRaw = t.test_type != null && t.test_type !== '' ? String(t.test_type) : null
    if (pt) {
      const idx = defaults.findIndex((d) => {
        if (d.matrix_slot === TESTS_PER_SPEED && pt === '0') {
          return !ttRaw || ttRaw === VERIFIER_ZERO_ROW_TEST_TYPE_LEGACY
        }
        return !!(ttRaw && d.point_test === pt && d.test_type === ttRaw)
      })
      if (idx >= 0) bySlot.set(`s${defaults[idx].matrix_slot}`, t)
    }
  }

  if (bySlot.size) {
    return defaults.map((d) => {
      const hit = bySlot.get(`s${d.matrix_slot}`)
      return applyPersistedData({ ...d }, hit || null, ecartMin, ecartMax)
    })
  }

  for (let i = 0; i < list.length && i < defaults.length; i++) {
    applyPersistedData(defaults[i], list[i], ecartMin, ecartMax)
  }
  for (const d of defaults) {
    recomputeEcartKmh(d, ecartMin, ecartMax)
  }
  return defaults
}

/**
 * Ligne prête pour l’API (tests_activite)
 * @param {object} r
 * @param {string} r.cible
 * @param {string} r.point_test
 * @param {string} r.test_type
 * @param {number} r.matrix_slot
 */
export function toPayloadTestActiviteRow(r) {
  const pt = r.point_test != null && r.point_test !== '' ? r.point_test : '0'
  const slot = r.matrix_slot != null ? Number(r.matrix_slot) : 0
  const stepTotal = slot === TESTS_PER_SPEED ? VITESSE_MATRIX_ROW_COUNT_VERIFIER : TESTS_PER_SPEED
  const label = cibleToLabel(r.cible, pt, slot, stepTotal)
  const pointKmh = targetRefKmhFromCible(pt)
  const cibleKmh = targetRefKmhFromCible(r.cible)
  return {
    cible: r.cible,
    vitesse_cible: cibleKmh != null ? Math.round(cibleKmh * 100) / 100 : null,
    matrix_slot: slot,
    point_test: pt,
    test_type: r.test_type ?? null,
    vitesse: pointKmh != null ? Math.round(pointKmh * 100) / 100 : null,
    vitesse_label: label,
    duree: r.duree ?? null,
    activite: `${r.test_type || 'Test'} — cible ${r.cible} km/h, point ${pt} km/h`,
    valeur_mesuree: r.valeur_mesuree,
    ecart: r.ecart,
    conforme: r.conforme,
  }
}
