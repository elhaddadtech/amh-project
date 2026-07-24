import { normalizeChassisVinForStorage } from './vehiculeVinChassis'

/** Trim + tout en minuscules (stockage BDD / API). */
export function trimLower(s) {
  if (s == null) return s
  if (typeof s !== 'string') return s
  const t = s.trim()
  return t === '' ? '' : t.toLowerCase()
}

/** Première lettre en majuscule, le reste en minuscules (une seule « phrase »). */
export function sentenceCase(s) {
  const t = trimLower(s)
  if (!t) return ''
  return t.charAt(0).toUpperCase() + t.slice(1)
}

/** Mots séparés par espaces : capitalize chaque mot (noms, marques, etc.). */
export function titleCaseWords(s) {
  const t = trimLower(s)
  if (!t) return ''
  return t
    .split(/\s+/)
    .filter(Boolean)
    .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
    .join(' ')
}

/**
 * Normalise les chaînes du wizard pour l’envoi API (minuscules + trim).
 * @param {Record<string, unknown>} v - clone du values du formulaire
 */
export function normalizeWizardValuesForDb(v) {
  const out = { ...v, client: { ...v.client }, vehicule: { ...v.vehicule }, chrono: { ...v.chrono } }

  const c = out.client
  if (c) {
    c.nom = trimLower(c.nom)
    c.cin = trimLower(c.cin)
    c.adresse = trimLower(c.adresse)
    c.contact_personne = trimLower(c.contact_personne)
    c.telephone = trimLower(c.telephone)
    c.email = trimLower(c.email)
  }

  const veh = out.vehicule
  if (veh) {
    veh.marque = trimLower(veh.marque)
    veh.proprietaire = trimLower(veh.proprietaire)
    veh.immatriculation = trimLower(veh.immatriculation)
    veh.numero_chassis = normalizeChassisVinForStorage(veh.numero_chassis ?? '')
    veh.type_vehicule = veh.type_vehicule ? trimLower(veh.type_vehicule) : veh.type_vehicule
  }

  const ch = out.chrono
  if (ch) {
    const t = (s) => (typeof s === 'string' ? s.trim() : s == null ? '' : String(s).trim())
    /* Références chronotachygraphe : conserver la casse (marques, types, homologation). */
    ch.marque = t(ch.marque)
    ch.type_modele = t(ch.type_modele)
    ch.numero_serie = t(ch.numero_serie)
    ch.numero_homologation = t(ch.numero_homologation)
  }

  out.exigences_client = trimLower(v.exigences_client ?? '')
  out.refus_commentaire = v.refus_commentaire != null ? trimLower(v.refus_commentaire) : ''
  out.commentaire_validation =
    typeof v.commentaire_validation === 'string' ? v.commentaire_validation.trim() : ''

  const ef = v.etude_faisabilite ?? {}
  const n = ef.file_attente === true ? ef.file_attente_nombre : null
  const nNum = n != null && n !== '' && !Number.isNaN(Number(n)) ? Math.max(0, Math.floor(Number(n))) : null
  const trimOnly = (s) => (typeof s === 'string' ? s.trim() : s == null ? '' : String(s).trim())
  out.etude_faisabilite = {
    ...ef,
    file_attente_nombre: ef.file_attente === true && nNum != null && nNum >= 1 ? nNum : null,
    /* Libellés figés (listes déroulantes) : ne pas passer en minuscules. */
    mode_paiement: trimOnly(ef.mode_paiement ?? ''),
    modalites_paiement: trimOnly(ef.modalites_paiement ?? ''),
  }

  return out
}
