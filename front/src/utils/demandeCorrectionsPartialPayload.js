import { mergeWizardMetadataSteps123 } from './demandeCorrectionsForm'
import { parseDecimalInput } from './decimalInput'

/** Évite les faux diffs 2010 vs "2010" sur les champs chrono. */
function normalizeChronoFields(form) {
  const out = JSON.parse(JSON.stringify(form))
  const c = out.chrono
  if (!c) return out
  if (c.annee_fabrication != null && String(c.annee_fabrication).trim() !== '') {
    const n = Number(c.annee_fabrication)
    c.annee_fabrication = Number.isFinite(n) ? n : undefined
  }
  if (c.v_max != null && String(c.v_max).trim() !== '') {
    const n = Number(c.v_max)
    c.v_max = Number.isFinite(n) ? n : undefined
  }
  return out
}

function normStr(x) {
  if (x == null) return ''
  return String(x).trim()
}

function normId(x) {
  if (x == null || x === '') return null
  const n = Number(x)
  return Number.isFinite(n) ? n : null
}

/** Objet JSON-stable pour comparaison (trim chaînes, ignore undefined). */
function stabilize(o) {
  if (o == null) return null
  if (typeof o !== 'object') {
    return typeof o === 'string' ? o.trim() : o
  }
  if (Array.isArray(o)) return o.map(stabilize)
  const keys = Object.keys(o).sort()
  const out = {}
  for (const k of keys) {
    const v = o[k]
    if (v === undefined) continue
    out[k] = stabilize(v)
  }
  return out
}

function deepEqualStabilized(a, b) {
  return JSON.stringify(stabilize(a)) === JSON.stringify(stabilize(b))
}

/**
 * Construit le corps PUT minimal : uniquement les attributs réellement modifiés.
 * @param {Record<string, unknown>} initial — copie au chargement (demandeToCorrectionsForm)
 * @param {Record<string, unknown>} current — formulaire actuel
 * @param {Record<string, unknown>|null|undefined} wizardBase — demande.wizard_metadata
 * @returns {{ payload: Record<string, unknown>, flags: { client: boolean, vehicule: boolean, chrono: boolean, ids: boolean } }}
 */
export function buildPartialDemandeCorrectionPayload(initial, current, wizardBase) {
  const payload = {}
  const flags = { client: false, vehicule: false, chrono: false, ids: false, distanceParcourue: false }

  const initN = normalizeChronoFields(initial)
  const currN = normalizeChronoFields(current)

  if (normId(initN.client_id) !== normId(currN.client_id)) {
    payload.client_id = currN.client_id ?? null
    flags.ids = true
  }
  if (normId(initN.vehicule_id) !== normId(currN.vehicule_id)) {
    payload.vehicule_id = currN.vehicule_id ?? null
    flags.ids = true
  }
  if (normId(initN.chronotachygraphe_id) !== normId(currN.chronotachygraphe_id)) {
    payload.chronotachygraphe_id = currN.chronotachygraphe_id ?? null
    flags.ids = true
  }

  for (const k of ['chauffeur_nom', 'chauffeur_cin', 'chauffeur_tel']) {
    if (normStr(initN[k]) !== normStr(currN[k])) {
      const t = normStr(currN[k])
      payload[k] = t === '' ? null : t
    }
  }

  const base = wizardBase && typeof wizardBase === 'object' ? wizardBase : {}
  const sliceInit = mergeWizardMetadataSteps123(initN, base)
  const sliceCurr = mergeWizardMetadataSteps123(currN, base)

  const wiz = {}
  if (!deepEqualStabilized(sliceInit.client, sliceCurr.client)) {
    wiz.client = sliceCurr.client
    flags.client = true
  }
  if (!deepEqualStabilized(sliceInit.vehicule, sliceCurr.vehicule)) {
    wiz.vehicule = sliceCurr.vehicule
    flags.vehicule = true
  }
  if (!deepEqualStabilized(sliceInit.chronotachygraphe, sliceCurr.chronotachygraphe)) {
    wiz.chronotachygraphe = sliceCurr.chronotachygraphe
    flags.chrono = true
  }
  if (!deepEqualStabilized(sliceInit.distance_parcourue, sliceCurr.distance_parcourue)) {
    wiz.distance_parcourue = sliceCurr.distance_parcourue
    flags.distanceParcourue = true
  }
  if (Object.keys(wiz).length) {
    payload.wizard_metadata = wiz
  }

  return { payload, flags }
}

/**
 * Valide uniquement les blocs concernés par le payload (pas toute la fiche).
 * @param {Record<string, unknown>} flags — retour de buildPartialDemandeCorrectionPayload().flags
 */
export function validatePartialCorrection(payload, currentForm, chronoInstallationRequired, flags) {
  const wz = payload.wizard_metadata || {}
  const f = flags || {}

  if (f.ids && Object.prototype.hasOwnProperty.call(payload, 'client_id')) {
    /* changement de lien client : le nom du formulaire doit rester cohérent */
    if (!normStr(currentForm.client?.nom)) {
      return { ok: false, tab: '1', message: 'Le nom du client est obligatoire après changement de client.' }
    }
  }

  if (wz.client || f.client) {
    if (!normStr(currentForm.client?.nom)) {
      return { ok: false, tab: '1', message: 'Le nom du client est obligatoire pour cette modification.' }
    }
  }

  if (wz.vehicule || f.vehicule || (f.ids && Object.prototype.hasOwnProperty.call(payload, 'vehicule_id'))) {
    const v = currentForm.vehicule || {}
    if (
      !normStr(v.immatriculation) ||
      !normStr(v.numero_chassis) ||
      !normStr(v.marque) ||
      !normStr(v.date_mec)
    ) {
      return { ok: false, tab: '2', message: 'Complétez tous les champs obligatoires du véhicule pour cette modification.' }
    }
  }

  const chronoTouched =
    f.chrono ||
    wz.chronotachygraphe ||
    (f.ids && Object.prototype.hasOwnProperty.call(payload, 'chronotachygraphe_id'))

  if (chronoInstallationRequired && chronoTouched) {
    const cr = currentForm.chrono || {}
    if (
      !normStr(cr.marque) ||
      !normStr(cr.type_modele) ||
      !normStr(cr.numero_serie) ||
      cr.annee_fabrication == null ||
      cr.v_max == null ||
      !normStr(cr.numero_homologation)
    ) {
      return {
        ok: false,
        tab: '3',
        message: 'Chronotachygraphe incomplet : tous les champs sont obligatoires pour une installation.',
      }
    }
  }

  if (f.distanceParcourue || wz.distance_parcourue !== undefined) {
    const km = parseDecimalInput(currentForm.distance_parcourue)
    if (km === null || km < 0) {
      return {
        ok: false,
        tab: '2',
        message: 'Le kilométrage parcouru (km) est obligatoire (onglet Véhicule, valeur numérique ≥ 0).',
      }
    }
  }

  return { ok: true }
}
