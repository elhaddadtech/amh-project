/** Libellés / formatage pour le tableau liste des demandes (workflow VAI / VP / Installation / Installation+VAI). */

import { formatDocumentNumeroAnneeCourte } from './documentNumeroDisplay'
import { parseDecimalInput } from './decimalInput'

/**
 * N° Demande affiché pour une demande (n° interne, ex. « 1114/26 »).
 * Une trace historique éventuellement renseignée dans les métadonnées du wizard
 * (démonstration « avant correctifs » : numéro saisi avant la première demande)
 * prend le pas sur le numéro courant — l'identifiant en base reste unique.
 */
export function demandeNumeroOdsAffiche(demande) {
  const trace = demande?.wizard_metadata?.demo_numero_ods
  const numero = String(trace ?? demande?.numero_demande ?? '').trim()
  if (!numero || numero === '—') return '—'
  return formatDocumentNumeroAnneeCourte(numero)
}

/**
 * N° ODS (ordre de service) affiché dans la liste des demandes.
 * C'est le numéro officiel `numero_ordre_service` (et non le n° interne de la demande) ;
 * repli sur `demandeNumeroOdsAffiche()` uniquement si l'ordre de service n'est pas renseigné.
 */
export function demandeNumeroOrdreServiceAffiche(demande) {
  const ods = String(demande?.numero_ordre_service ?? '').trim()
  if (!ods || ods === '—') return demandeNumeroOdsAffiche(demande)
  return formatDocumentNumeroAnneeCourte(ods)
}

export function formatDateFr(value) {
  if (value == null || value === '') return '—'
  const s = String(value)
  const d = s.includes('T') ? s.slice(0, 10) : s.slice(0, 10)
  const [y, m, day] = d.split('-')
  if (!y || !m || !day) return '—'
  return `${day}/${m}/${y}`
}

export function displayUpperText(value, fallback = '—') {
  const text = (value ?? '').toString().trim()
  if (!text) return fallback
  return text.toUpperCase()
}

const ROLE_LABEL = {
  installateur: 'Installateur',
  verificateur: 'Vérificateur',
  admin: 'Administrateur',
  dv: 'ADV',
  rts: 'RTC',
  sous_rts: 'S-RTC',
  rc: 'RC',
  dr: 'DR',
  rq: 'RQ',
  signature_client: 'Signature client',
}

export function roleLabelFr(role) {
  if (!role) return '—'
  const k = String(role).toLowerCase()
  return ROLE_LABEL[k] ?? role
}

function interventionTypesOnRow(row) {
  const interventions = Array.isArray(row?.interventions) ? row.interventions : []
  return new Set(
    interventions
      .map((iv) => String(iv?.type_intervention || '').toLowerCase().trim())
      .filter((t) => t === 'installation' || t === 'vai' || t === 'vp'),
  )
}

function wizardSignalsInstallationPlusVai(row) {
  const meta = row?.wizard_metadata
  if (!meta || typeof meta !== 'object') return false
  if (String(meta.prestation_choice || '').toLowerCase() === 'installation_vai') return true
  const cc = meta.conditions_contractuelles
  return !!(cc && typeof cc === 'object' && String(cc.procedure_appliquee || '') === 'Inst+VAI')
}

function mergePrestationCodes(base, extra) {
  return [...new Set([...base, ...extra].map((x) => String(x).toLowerCase().trim()).filter(Boolean))]
}

/** Codes prestation normalisés (minuscules), alignés sur l’API / wizard. */
export function getRowPrestationCodes(row) {
  if (!row) return []
  const meta = row?.wizard_metadata

  // Source de vérité : prestation_codes enregistrés dans wizard_metadata (mis à jour
  // à chaque changement de type côté admin). Ne surtout pas re-fusionner les types
  // d'interventions : les anciennes interventions restent conservées pour traçabilité
  // après un changement de type et fausseraient le libellé (ex. "Installation + VAI").
  if (meta && Array.isArray(meta.prestation_codes) && meta.prestation_codes.length > 0) {
    return mergePrestationCodes([], meta.prestation_codes)
  }

  const c = row.prestation_codes
  let codes = []
  if (Array.isArray(c) && c.length) {
    codes = mergePrestationCodes([], c)
  } else {
    const code = typeCode(row)
    codes = code ? [code] : []
  }

  const ivTypes = interventionTypesOnRow(row)
  if (ivTypes.has('installation')) codes = mergePrestationCodes(codes, ['installation'])
  if (ivTypes.has('vai')) codes = mergePrestationCodes(codes, ['vai'])
  if (ivTypes.has('vp')) codes = mergePrestationCodes(codes, ['vp'])

  if (wizardSignalsInstallationPlusVai(row)) {
    codes = mergePrestationCodes(codes, ['installation', 'vai'])
  }

  if (codes.includes('installation') && !codes.includes('vai') && wizardSignalsInstallationPlusVai(row)) {
    codes = mergePrestationCodes(codes, ['vai'])
  }

  if (codes.includes('vai') && !codes.includes('installation') && ivTypes.has('installation')) {
    codes = mergePrestationCodes(codes, ['installation'])
  }

  return codes
}

/** Rapport de vérification (EN-VER-01) : VAI ou VP inclus dans la demande (exclut installation seule). */
export function demandeSupportsRapportVerification(row) {
  const codes = getRowPrestationCodes(row)
  return codes.includes('vai') || codes.includes('vp')
}

/** Rapport utilisable : VAI/VP et demande au statut « validée » (clôture RTC). */
export function demandeRapportVerificationAccessible(row) {
  return demandeSupportsRapportVerification(row) && row?.statut === 'validee'
}

/** Fiche d'installation (EN-VER-14) : prestation installation présente. */
export function demandeSupportsFicheInstallation(row) {
  return getRowPrestationCodes(row).includes('installation')
}

/** Fiche utilisable : installation incluse et demande validée par le RTC (statut « validée »). */
export function demandeFicheInstallationAccessible(row) {
  return demandeSupportsFicheInstallation(row) && row?.statut === 'validee'
}

/** Fiche d'intervention VP (EN-VER-12) : prestation VP seule. */
export function demandeSupportsFicheInterventionVp(row) {
  return demandeVpPrestationSeule(row)
}

/** Demande rejetée pour non-conformité terrain (traitement éventuellement incomplet). */
export function isDemandeNonConforme(row) {
  const categorie = String(row?.rejet_categorie || '').trim().toLowerCase()
  const statutLabel = String(row?.statut_label || '').trim().toLowerCase()
  const motifPreview = String(row?.motif_rejet_preview || '').trim().toLowerCase()
  // Refus terrain (non_conforme) et Non conforme/NOK (nok) bloquent tous les deux les documents de validation.
  return (
    categorie === 'non_conforme'
    || categorie === 'nok'
    || statutLabel.includes('non conforme')
    || motifPreview.includes('non conforme')
  )
}

/**
 * Test 1000 m conforme (conformité vitesse ET conformité distance) : débloque la
 * plaquette d'installation dès que le vérificateur a validé l'onglet 5 puis « Suivant ».
 * - La charge utile de l'API expose `interventions[].test_1000m` (clé snake_case).
 * - Prestation installation seule : aucun test 1000 m n'est exigé.
 * - Écart distance ( %) conforme à ±2 % (parcours VAI).
 */
export function test1000mEstConforme(row) {
  if (!row) return false
  const codes = getRowPrestationCodes(row)
  if (!codes.includes('vai')) return true
  const interventions = Array.isArray(row?.interventions) ? row.interventions : []
  // Le test est porté par une seule phase VAI (ex. phase 3) : on prend la première
  // intervention VAI qui possède un test 1000 m, la plus récente d'abord.
  const test1000 = interventions
    .filter((iv) => String(iv?.type_intervention || '').toLowerCase() === 'vai')
    .sort((a, b) => (b?.phase || 0) - (a?.phase || 0) || (b?.id || 0) - (a?.id || 0))
    .map((iv) => iv?.test_1000m ?? iv?.test1000m)
    .find(Boolean)
  if (!test1000) return false
  if (test1000?.conforme !== true) return false
  const ecartDistance = parseDecimalInput(test1000?.ecart_distance_pct)
  if (ecartDistance === null) return false
  return ecartDistance >= -2 && ecartDistance <= 2
}

/** Fiche VP utilisable : VP seule et (validée RTC ou non-conformité terrain). */
export function demandeFicheInterventionVpAccessible(row) {
  if (!demandeSupportsFicheInterventionVp(row)) return false
  if (row?.statut === 'validee') return true
  return isDemandeNonConforme(row)
}

/** Fiche d'intervention VAI (EN-VER-03) : installation + VAI. */
export function demandeSupportsFicheInterventionVai(row) {
  return isInstallationPlusVai(row)
}

/** Fiche VAI utilisable : installation + VAI et (validée RTC ou non-conformité terrain). */
export function demandeFicheInterventionVaiAccessible(row) {
  if (!demandeSupportsFicheInterventionVai(row)) return false
  if (row?.statut === 'validee') return true
  return isDemandeNonConforme(row)
}

/** Prestation « installation » seule (wizard : un seul code, `installation`). */
export function demandeInstallationPrestationSeule(row) {
  const p = getRowPrestationCodes(row)
  return p.length === 1 && p[0] === 'installation'
}

/** Prestation « VP » seule (wizard : un seul code, `vp`). */
export function demandeVpPrestationSeule(row) {
  const p = getRowPrestationCodes(row)
  return p.length === 1 && p[0] === 'vp'
}

/**
 * Plaquette d'installation (70×60 mm) : installation seule, VAI seule, ou installation + VAI.
 * Exclut la VP seule (plaquette de contrôle). Pour installation + VAI, l'API exige la phase VAI terminée.
 */
export function demandeSupportsPlaquetteInstallation(row) {
  if (demandeVpPrestationSeule(row)) return false
  const codes = getRowPrestationCodes(row)
  const hasInst = codes.includes('installation')
  const hasVai = codes.includes('vai')
  return hasInst || hasVai
}

/** Certificat provisoire d’installation : installation seule + validée par le RTC. */
export function demandeCertificatInstallationProvisoireAccessible(row) {
  return demandeInstallationPrestationSeule(row) && row?.statut === 'validee'
}

const CERTIFICAT_PROVISOIRE_KEY_ROLES = ['admin', 'dv']

/** Intervention d’installation ciblée pour le certificat provisoire (phase puis id décroissants). */
export function getCertificatProvisoireInstallationInterventionId(row) {
  const interventions = Array.isArray(row?.interventions) ? row.interventions : []
  const installationInterventions = interventions
    .filter((iv) => String(iv?.type_intervention || '').toLowerCase() === 'installation')
    .sort((a, b) => {
      if ((b?.phase || 0) !== (a?.phase || 0)) return (b?.phase || 0) - (a?.phase || 0)
      return (b?.id || 0) - (a?.id || 0)
    })
  return installationInterventions[0]?.id ?? null
}

/**
 * Au moins une photo véhicule sur l’intervention d’installation, téléversée par admin ou ADV
 * (les photos installateur / vérificateur ne débloquent pas le certificat provisoire).
 */
export function demandeHasCertificatProvisoireKeyPhoto(row) {
  const installationInterventionId = getCertificatProvisoireInstallationInterventionId(row)
  if (installationInterventionId == null) return false
  const interventions = Array.isArray(row?.interventions) ? row.interventions : []
  const iv = interventions.find((i) => Number(i?.id) === Number(installationInterventionId))
  const photos = Array.isArray(iv?.photos_vehicule) ? iv.photos_vehicule : []
  return photos.some((p) => {
    if (!p?.url) return false
    const role = String(p?.prise_par_role || '').toLowerCase()
    return CERTIFICAT_PROVISOIRE_KEY_ROLES.includes(role)
  })
}

/** Certificat d’installation (EN-VER-04) : parcours avec VAI (seule ou avec installation). */
export function demandeSupportsCertificatInstallation(row) {
  return getRowPrestationCodes(row).includes('vai')
}

/** Certificat définitif utilisable : VAI incluse + demande validée par le RTC. */
export function demandeCertificatInstallationAccessible(row) {
  return demandeSupportsCertificatInstallation(row) && row?.statut === 'validee'
}

/** Certificat de vérification périodique : VP seule + validée par le RTC. */
export function demandeCertificatVerificationPeriodiqueAccessible(row) {
  return demandeVpPrestationSeule(row) && row?.statut === 'validee'
}

/** Rapport d’archivage demande rejetée (EN-VER-REJ) : refus client, non-conformité terrain ou rejet RTC. */
export function demandeSupportsRapportDemandeRejetee(row) {
  return row?.statut === 'rejetee'
}

/** Même règle que le backend : statut rejetée uniquement. */
export function demandeRapportDemandeRejeteeAccessible(row) {
  return demandeSupportsRapportDemandeRejetee(row)
}

export function isInstallationPlusVai(row) {
  const p = getRowPrestationCodes(row)
  return p.includes('installation') && p.includes('vai')
}

export function isInstallationSeule(row) {
  const p = getRowPrestationCodes(row)
  const code = typeCode(row)
  if (p.length === 0) return code === 'installation'
  return p.includes('installation') && !p.includes('vai')
}

export function typeCode(row) {
  return (row.demande_type?.code ?? '').toLowerCase()
}

function assignedRole(row) {
  return (row.assigned_user?.role ?? '').toLowerCase()
}

function hasCurrentAssignee(row) {
  return !!(row?.assigned_user?.id ?? row?.assigned_to)
}

function interventionTechName(row, types) {
  const interventions = Array.isArray(row.interventions) ? row.interventions : []
  const iv = interventions.find((i) => types.includes(String(i?.type_intervention || '').toLowerCase()))
  return iv?.technicien?.nom || ''
}

/**
 * Nom du technicien qui a réellement terminé l'étape (historique, remonté par l'API
 * `intervenant_installation_nom` / `intervenant_verification_nom`). Fiable aussi pour
 * les anciennes demandes dont `interventions.technicien_id` n'a pas été mis à jour.
 */
function intervenantClotureName(row, role) {
  const nom = role === 'installateur'
    ? row?.intervenant_installation_nom
    : row?.intervenant_verification_nom
  return String(nom || '').trim()
}

/**
 * Nom du technicien d'une étape donné, affiché uniquement quand le traitement a démarré
 * (étape « En cours » ou « Terminé ») et qu'on le connaît. Rien si l'étape est N/A
 * (pas de prestation concernée) ou « En attente » (aucun technicien n'a encore ouvert la demande).
 */
export function assignePourRole(row, role) {
  if (!row) return ''
  const statutEtape = role === 'installateur' ? installationColonne(row) : verificationColonne(row)
  // N/A : aucun technicien pour cette prestation ; En attente : aucun technicien encore affecté.
  if (statutEtape === 'N/A' || statutEtape === 'En attente') return ''
  const u = row.assigned_user
  if (u && String(u.role || '').toLowerCase() === role) return String(u.nom || '')
  const realName = intervenantClotureName(row, role)
  if (realName) return realName
  const types = role === 'installateur' ? ['installation'] : ['vai', 'vp']
  return interventionTechName(row, types)
}

/** Nom du RTC / S-RTC qui traite la demande (ou qui l'a validée), sinon vide si N/A. */
export function rtcTraitementNom(row) {
  if (!row) return ''
  if (decisionRtsColonne(row) === 'N/A') return ''
  const u = row.assigned_user
  if (u && ['rts', 'sous_rts'].includes(String(u.role || '').toLowerCase())) return String(u.nom || '')
  const validations = Array.isArray(row?.validations) ? row.validations : []
  const sorted = [...validations].sort(
    (a, b) => new Date(b?.date_validation || b?.created_at || 0) - new Date(a?.date_validation || a?.created_at || 0),
  )
  const rtc = sorted.find((v) => ['rts', 'sous_rts'].includes(String(v?.utilisateur?.role || '').toLowerCase()))
  return rtc?.utilisateur?.nom || ''
}

/** La demande n'a aucun technicien affecté (installateur ou vérificateur selon le type). */
export function isNonAffectee(row) {
  if (!row) return false
  const s = row.statut
  if (['rejetee', 'annulee', 'validee'].includes(s)) return false
  if (s === 'en_cours' || s === 'terminee_technicien' || s === 'en_attente_validation_rts') return false
  return !row.assigned_user && !row.assigned_to
}

function reaffectRoleConstraint(row) {
  const role = String(row?.wizard_metadata?.reaffect_role_cible || '')
    .toLowerCase()
    .trim()
  return ['installateur', 'verificateur', 'rts', 'sous_rts'].includes(role) ? role : null
}

/** Après travail technicien ou au-delà (soumission RTC, clôture). */
function phaseTechniqueTerminee(statut) {
  return ['terminee_technicien', 'en_attente_validation_rts', 'validee', 'rejetee'].includes(statut)
}

function phaseTechniqueEnCours(statut) {
  return statut === 'en_cours' || statut === 'en_attente_affectation'
}

const STATUT_COURT = {
  brouillon: 'Brouillon',
  en_attente_affectation: 'En attente',
  en_cours: 'En cours',
  terminee_technicien: 'Terminée',
  en_attente_validation_rts: 'En attente validation RTC',
  validee: 'Validée',
  rejetee: 'Rejetée',
  annulee: 'Annulée',
}

export function statutCourt(statut) {
  if (!statut) return '—'
  return STATUT_COURT[statut] ?? statut
}

/**
 * Étape :
 * - VAI / VP : 1/2 vérificateur, puis 2/2 RTC / S-RTC
 * - Installation seule : 1/2 installateur, puis 2/2 RTC / S-RTC
 * - Installation + VAI : 1/3 vérificateur, 2/3 vérificateur, puis 3/3 RTC / S-RTC
 * - sinon comportement historique.
 */
/** Demande clôturée en refus client (signature / assistant). Aligné sur `rejet_categorie` de l’API. */
export function isDemandeRefusClient(row) {
  if (!row) return false
  const categorie = String(row.rejet_categorie || '').trim().toLowerCase()
  return categorie === 'refus_client'
}

export function etapeAffichage(row) {
  const u = row.assigned_user
  const statut = row.statut

  if (statut === 'en_attente_affectation' && row.a_signalement_reaffectation) {
    return 'À réaffecter (ADV)'
  }

  if (statut === 'rejetee') {
    if (row.rejet_categorie === 'refus_client') return 'Refus client'
    if (row.rejet_categorie === 'nok') return 'Non conforme'
    if (row.rejet_categorie === 'non_conforme') return 'Refus'
    return 'Rejetée'
  }

  if (typeCode(row) === 'vai' || typeCode(row) === 'vp') {
    if (['en_attente_validation_rts', 'validee', 'rejetee'].includes(statut)) {
      return 'RTC / S-RTC (2/2)'
    }
    return 'Vérificateur (1/2)'
  }

  if (isInstallationSeule(row)) {
    if (['en_attente_validation_rts', 'validee', 'rejetee'].includes(statut)) {
      return 'RTC / S-RTC (2/2)'
    }
    return 'Installateur (1/2)'
  }

  if (isInstallationPlusVai(row)) {
    if (['en_attente_validation_rts', 'validee', 'rejetee'].includes(statut)) {
      return 'RTC / S-RTC (3/3)'
    }
    if (statut === 'terminee_technicien') {
      return 'Vérificateur (2/3)'
    }
    return 'Vérificateur (1/3)'
  }

  const phase = row.current_phase != null && row.current_phase !== '' ? Number(row.current_phase) : 1
  const p = Number.isFinite(phase) && phase >= 1 ? Math.min(phase, 3) : 1
  const label = u ? roleLabelFr(u.role) : '—'
  return `${label} (${p}/3)`
}

/** Colonne Installation : uniquement si la prestation inclut une installation. */
export function installationColonne(row) {
  if (row.statut === 'rejetee') return 'N/A'

  const code = typeCode(row)
  const p = getRowPrestationCodes(row)
  const hasInstallation = p.includes('installation') || code === 'installation'
  if (!hasInstallation || code === 'vai' || code === 'vp') return 'N/A'

  const s = row.statut
  const role = assignedRole(row)
  const forcedRole = reaffectRoleConstraint(row)

  /* Étape installation terminée : l'installateur a fini, le traitement passe au vérificateur / RTC. */
  if (role === 'verificateur' || phaseTechniqueTerminee(s) || forcedRole === 'verificateur') return 'Terminé'

  /* L'installateur a réclamé la demande et la traite. */
  if (role === 'installateur' && phaseTechniqueEnCours(s)) return 'En cours'

  /* Pas encore démarré : l'installateur est le prochain attendu. */
  if (s === 'brouillon' || s === 'en_attente_affectation') return 'En attente'

  return statutCourt(s)
}

/** Colonne Vérification : VAI/VP, ou phase VAI du combo Installation+VAI. */
export function verificationColonne(row) {
  if (row.statut === 'rejetee') return 'N/A'

  const code = typeCode(row)
  const s = row.statut
  const role = assignedRole(row)
  const forcedRole = reaffectRoleConstraint(row)

  if (code === 'vai' || code === 'vp') {
    if (s === 'brouillon' || s === 'en_attente_affectation') return 'En attente'
    if (phaseTechniqueEnCours(s)) return 'En cours'
    if (phaseTechniqueTerminee(s)) return 'Terminé'
    return statutCourt(s)
  }

  if (isInstallationSeule(row) || (code === 'installation' && !isInstallationPlusVai(row))) {
    return 'N/A'
  }

  if (isInstallationPlusVai(row)) {
    if (role === 'installateur') return 'N/A'
    /* Après le vérificateur : affectation courante peut être le RTC — afficher Terminé comme pour l’installation */
    if (['en_attente_validation_rts', 'validee', 'rejetee'].includes(s)) return 'Terminé'
    if (role === 'verificateur') {
      if (s === 'en_cours' || s === 'en_attente_affectation') return 'En cours'
      if (phaseTechniqueTerminee(s)) return 'Terminé'
    }
    /* L'installateur a terminé : c'est au tour du vérificateur. */
    if (s === 'en_attente_affectation' && forcedRole === 'verificateur') return 'En attente'
    return 'N/A'
  }

  return 'N/A'
}

/** Colonne Décision RTC : en attente / validé uniquement (pas de rejet : ce n’est pas le RTC qui rejette). */
export function decisionRtsColonne(row) {
  const s = row.statut
  const forcedRole = reaffectRoleConstraint(row)
  if (!hasCurrentAssignee(row) && (forcedRole === 'rts' || forcedRole === 'sous_rts')) return 'N/A'
  if (s === 'rejetee') return 'N/A'
  /* Sans affectation RTC (ex. libérée par RTC / S-RTC) : aucune décision en attente. */
  if (s === 'en_attente_validation_rts') return hasCurrentAssignee(row) ? 'En attente validation' : 'N/A'
  if (s === 'validee') return 'Validé'
  return 'N/A'
}

export function accepteParColonne(row) {
  const validations = Array.isArray(row?.validations) ? row.validations : []
  if (validations.length) {
    // Priorité: validation par RTC / S-RTC, sinon dernière validation avec utilisateur.
    const sorted = [...validations].sort((a, b) => {
      const at = new Date(a?.date_validation || a?.created_at || 0).getTime()
      const bt = new Date(b?.date_validation || b?.created_at || 0).getTime()
      return bt - at
    })
    const rtsLike = sorted.find((v) => {
      const role = String(v?.utilisateur?.role || '').toLowerCase()
      return role === 'rts' || role === 'sous_rts'
    })
    const picked = rtsLike || sorted.find((v) => !!v?.utilisateur?.nom)
    if (picked?.utilisateur?.nom) {
      return picked.utilisateur.nom
    }
  }

  if (row?.statut === 'validee' && row?.assigned_user?.nom) {
    return row.assigned_user.nom
  }

  if (row.date_acceptation_client) {
    return `Client · ${formatDateFr(row.date_acceptation_client)}`
  }
  return 'N/A'
}

export function clientReferenceSousLigne(row) {
  const c = row.client
  if (!c) return ''
  const cin = (c.cin ?? '').toString().trim()
  const ice = (c.ice ?? '').toString().trim()
  if (cin) return cin
  if (ice) return ice
  if (c.id != null) return String(c.id)
  return ''
}

/** Colonne liste demandes : propriétaire du véhicule. */
export function proprietaireColonneListe(row) {
  return displayUpperText(row?.vehicule?.proprietaire)
}

export function typeBadgeCode(row) {
  const code = typeCode(row)
  if (!code) return '—'
  if (isInstallationPlusVai(row)) return 'INST + VAI'
  return code.toUpperCase()
}

/**
 * Libellé complet de prestation (aperçu demande, documents).
 * Ex. « Installation + VAI », « VP » — pas seulement le code demande_type primaire.
 */
export function formatDemandePrestationLabel(row) {
  const codes = getRowPrestationCodes(row)
  const sorted = [...codes].sort()
  if (sorted.length > 0) {
    if (sorted.length === 1 && sorted[0] === 'installation') return 'Installation'
    if (sorted.length === 1 && sorted[0] === 'vai') return 'VAI'
    if (sorted.length === 1 && sorted[0] === 'vp') return 'VP'
    if (codes.includes('installation') && codes.includes('vai')) return 'Installation + VAI'
    return codes
      .map((c) => {
        if (c === 'installation') return 'Installation'
        if (c === 'vai') return 'VAI'
        if (c === 'vp') return 'VP'
        return String(c).toUpperCase()
      })
      .join(' + ')
  }
  const code = typeCode(row)
  if (code === 'installation') return 'Installation'
  if (code === 'vai') return 'VAI'
  if (code === 'vp') return 'VP'
  const lib = row?.demande_type?.libelle
  if (lib && String(lib).trim()) return String(lib).trim()
  if (code) return code.toUpperCase()
  return '—'
}
