/** Formulaire de correction aligné sur les étapes 1–3 du wizard (client, véhicule, chronotachygraphe). */
import { parseDecimalInput } from './decimalInput'

function toRas(s) {
  const t = (s ?? '').toString().trim()
  return t === '' ? 'RAS' : t
}

function isObj(x) {
  return x != null && typeof x === 'object' && !Array.isArray(x)
}

function toDecimalOrNull(value) {
  const n = parseDecimalInput(value)
  return n !== null && n >= 0 ? Math.round(n * 100) / 100 : null
}

/**
 * @param {Record<string, unknown>|null|undefined} detail
 */
export function demandeToWizardPrestationShape(detail) {
  if (!detail) return {}
  return {
    prestation_codes: Array.isArray(detail.prestation_codes) ? [...detail.prestation_codes] : [],
    prestation_code: detail.demande_type?.code,
  }
}

/**
 * @param {Record<string, unknown>|null|undefined} detail — charge API (ex. GET /demandes/{id})
 */
export function demandeToCorrectionsForm(detail) {
  const meta = isObj(detail?.wizard_metadata) ? detail.wizard_metadata : {}
  const wc = isObj(meta.client) ? meta.client : {}
  const wv = isObj(meta.vehicule) ? meta.vehicule : {}
  const mc = isObj(meta.chronotachygraphe) ? meta.chronotachygraphe : {}

  const c = detail?.client
  const v = detail?.vehicule
  const ch = detail?.chronotachygraphe

  const personMeta = wc.personne_contact ?? wc.contact_personne ?? ''
  const dKm = meta.distance_parcourue
  const distance_parcourue = toDecimalOrNull(dKm)

  return {
    client_id: c?.id ?? null,
    client: {
      nom: (c?.nom ?? wc.nom ?? '').toString(),
      cin: (c?.cin ?? wc.cin ?? '').toString(),
      adresse: (c?.adresse ?? wc.adresse ?? '').toString(),
      contact_personne: (c?.contact_personne ?? personMeta ?? '').toString(),
      telephone: (c?.telephone ?? wc.telephone ?? '').toString(),
      email: (c?.email ?? wc.email ?? '').toString(),
    },
    vehicule_id: v?.id ?? null,
    vehicule: {
      marque: (v?.marque ?? wv.marque ?? '').toString(),
      proprietaire: (v?.proprietaire ?? wv.proprietaire ?? '').toString(),
      immatriculation: (v?.immatriculation ?? wv.immatriculation ?? '').toString(),
      numero_chassis: (v?.numero_chassis ?? wv.numero_chassis ?? '').toString(),
      date_mec: v?.date_mec ? String(v.date_mec).slice(0, 10) : (wv.date_mec ?? '').toString().slice(0, 10),
      type_vehicule: (v?.type_vehicule ?? wv.type_vehicule ?? 'RAS').toString(),
    },
    chronotachygraphe_id: ch?.id ?? null,
    chrono: {
      marque: (ch?.marque ?? mc.marque ?? '').toString(),
      type_modele: (ch?.type_modele ?? mc.type ?? mc.type_modele ?? '').toString(),
      numero_serie: (ch?.numero_serie ?? mc.numero_serie ?? '').toString(),
      annee_fabrication:
        ch?.annee_fabrication != null && ch.annee_fabrication !== ''
          ? Number(ch.annee_fabrication)
          : mc.annee_fabrication != null && mc.annee_fabrication !== ''
            ? Number(mc.annee_fabrication)
            : undefined,
      v_max:
        ch?.v_max != null && ch.v_max !== ''
          ? Number(ch.v_max)
          : mc.v_max != null && mc.v_max !== ''
            ? Number(mc.v_max)
            : undefined,
      numero_homologation: (ch?.numero_homologation ?? mc.numero_homologation ?? '').toString(),
    },
    chauffeur_nom: (detail?.chauffeur_nom ?? '').toString(),
    chauffeur_cin: (detail?.chauffeur_cin ?? '').toString(),
    chauffeur_tel: (detail?.chauffeur_tel ?? '').toString(),
    /** Kilométrage parcouru (km) — saisi ici, repris sur la fiche installateur (plus de saisie terrain sur ce point). */
    distance_parcourue,
  }
}

/**
 * Fusionne client / véhicule / chronotachygraphe dans wizard_metadata (mêmes clés que création ADV).
 * @param {ReturnType<typeof demandeToCorrectionsForm>} form
 * @param {Record<string, unknown>|null|undefined} existingMeta
 */
export function mergeWizardMetadataSteps123(form, existingMeta) {
  const ex = isObj(existingMeta) ? JSON.parse(JSON.stringify(existingMeta)) : {}
  const c = form.client || {}
  const v = form.vehicule || {}
  const cr = form.chrono || {}

  ex.client = {
    nom: (c.nom || '').trim(),
    cin: toRas(c.cin),
    adresse: toRas(c.adresse),
    personne_contact: toRas(c.contact_personne),
    telephone: toRas(c.telephone),
    email: toRas(c.email),
  }

  const typeVeh = (v.type_vehicule || '').toString().trim()
  ex.vehicule = {
    marque: toRas(v.marque),
    proprietaire: toRas(v.proprietaire),
    immatriculation: (v.immatriculation || '').trim(),
    numero_chassis: (v.numero_chassis || '').trim(),
    date_mec: v.date_mec || null,
    type_vehicule: typeVeh === '' || typeVeh.toUpperCase() === 'RAS' ? 'RAS' : typeVeh.toLowerCase(),
  }

  ex.chronotachygraphe = {
    marque: (cr.marque || '').trim(),
    type: (cr.type_modele || '').trim(),
    numero_serie: (cr.numero_serie || '').trim(),
    annee_fabrication: cr.annee_fabrication ?? null,
    v_max: cr.v_max ?? null,
    numero_homologation: (cr.numero_homologation || '').trim(),
  }

  const dp = form.distance_parcourue
  ex.distance_parcourue = toDecimalOrNull(dp)

  return ex
}
