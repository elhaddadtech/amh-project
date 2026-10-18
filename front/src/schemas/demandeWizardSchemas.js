import * as yup from 'yup'
import { getChronoMarquesList, getChronoVmaxList } from '../utils/chronoReferencesCache'

const req = (msg) => yup.string().trim().required(msg)
const requiredTrim = (msg) => yup.string().trim().required(msg)

export const MODE_PAIEMENT_OPTIONS = ['Espèce', 'Chèque', 'Virement']

export const MODALITES_PAIEMENT_OPTIONS = ['Comptant', '60 jours', '120 jours']

export const defaultWizardValues = () => ({
  client_id: null,
  client: {
    nom: '',
    cin: '',
    adresse: '',
    contact_personne: '',
    telephone: '',
    email: '',
  },
  vehicule_id: null,
  vehicule: {
    marque: '',
    proprietaire: '',
    immatriculation: '',
    numero_chassis: '',
    date_mec: '',
    type_vehicule: 'RAS',
  },
  prestation_code: null,
  /** Choix unique ADV/admin : installation_vai | vai | vp — neutre au départ. */
  prestation_choice: null,
  prestation_codes: [],
  type_demande_id: null,
  exigences_client: '',
  affectation_role: null,
  affectation_user_id: null,
  chrono_id: null,
  chrono: {
    marque: '',
    type_modele: '',
    numero_serie: '',
    annee_fabrication: undefined,
    v_max: undefined,
    numero_homologation: '',
  },
  etude_faisabilite: {
    ressources_disponibles: true,
    file_attente: false,
    file_attente_nombre: undefined,
    mode_paiement: '',
    modalites_paiement: '',
  },
  conditions_contractuelles: {
    procedure_appliquee: '',
    transmission_rapport: false,
  },
  conflit_interet: false,
  validation_accord: null,
  refus_commentaire: '',
  /** Commentaire libre optionnel (étape 7), enregistré dans wizard_metadata. */
  commentaire_validation: '',
  client_signature_data: '',
  client_signature_preview_url: '',
  client_signature_status: 'a_signer',
  signature_demande_id: null,
  ordre_service: '',
  date_demande: new Date().toISOString().slice(0, 10),
  /** Fichiers locaux : paires [photo1, photo2] (non sérialisables dans le brouillon). */
  wizard_files: {
    carte_grise_vehicule: [null, null],
    carnet_metrologique: [null, null],
  },
})

/** Étape 1 : téléphone obligatoire ; nom client optionnel. */
export const step1Schema = yup.object({
  client_id: yup.mixed().nullable(),
  client: yup.object({
    nom: yup.string().trim(),
    cin: yup.string().trim(),
    adresse: yup.string().trim(),
    contact_personne: yup.string().trim(),
    telephone: requiredTrim('Le téléphone est obligatoire.').matches(
      /^(\+212|0)[5-7]\d{8}$/,
      'Numéro invalide (format marocain : +212XXXXXXXXX ou 0XXXXXXXXX).',
    ),
    email: yup
      .string()
      .trim()
      .transform((v) => (v === '' || v === null || v === undefined ? undefined : v))
      .optional()
      .email('L’adresse e-mail est invalide.'),
  }),
})

const WIZARD_FILE_MAX_BYTES = 20480 * 1024

/** Exactement 2 fichiers image valides (max 20 Mo chacun). */
export function twoWizardPhotosField(labelDetail) {
  return yup.mixed().test('two-photos', `Joignez exactement 2 photos : ${labelDetail}.`, (val) => {
    const a = Array.isArray(val) ? val : []
    const p0 = a[0]
    const p1 = a[1]
    const ok = (f) => f instanceof File && f.size > 0 && f.size <= WIZARD_FILE_MAX_BYTES
    return ok(p0) && ok(p1)
  })
}

/**
 * Véhicule existant (vehicule_id) OU saisie complète — aligné sur l’API (required_without:vehicule_id).
 * @param {{ dateMecOptional?: boolean }} opts — Si true (rôles admin / ADV), la date de MEC n’est pas obligatoire.
 */
export function buildStep2Schema(opts = {}) {
  const dateMecOptional = !!opts.dateMecOptional
  return yup
    .object({
      vehicule_id: yup.mixed().nullable(),
      vehicule: yup.object({
        marque: yup.string().trim(),
        proprietaire: yup.string().trim(),
        immatriculation: yup.string().trim(),
        numero_chassis: yup.string().trim(),
        date_mec: yup.string().trim(),
      }),
      wizard_files: yup.object({
        carte_grise_vehicule: yup.mixed().nullable(),
      }),
    })
    .test('vehicule-saisie-ou-complet', function (v) {
      const veh = v?.vehicule || {}
      if (!String(veh.marque ?? '').trim()) {
        return this.createError({ path: 'vehicule.marque', message: 'La marque est obligatoire.' })
      }
      if (!String(veh.proprietaire ?? '').trim()) {
        return this.createError({ path: 'vehicule.proprietaire', message: 'Le propriétaire du véhicule est obligatoire.' })
      }
      if (!String(veh.immatriculation ?? '').trim()) {
        return this.createError({ path: 'vehicule.immatriculation', message: 'L’immatriculation est obligatoire.' })
      }
      if (!String(veh.numero_chassis ?? '').trim()) {
        return this.createError({ path: 'vehicule.numero_chassis', message: 'Le numéro de châssis est obligatoire.' })
      }
      if (!dateMecOptional && !String(veh.date_mec ?? '').trim()) {
        return this.createError({ path: 'vehicule.date_mec', message: 'La date de MEC est obligatoire.' })
      }
      return true
    })
    .test('carte-grise-si-nouveau-vehicule', function (v) {
      const hasVehiculeId = v?.vehicule_id != null && v?.vehicule_id !== ''
      if (hasVehiculeId) return true
      const a = Array.isArray(v?.wizard_files?.carte_grise_vehicule) ? v.wizard_files.carte_grise_vehicule : []
      const p0 = a[0]
      const p1 = a[1]
      const ok = (f) => f instanceof File && f.size > 0 && f.size <= WIZARD_FILE_MAX_BYTES
      if (ok(p0) && ok(p1)) return true
      return this.createError({
        path: 'wizard_files.carte_grise_vehicule',
        message: 'Joignez exactement 2 photos : carte grise du véhicule.',
      })
    })
    .test('carte-grise-remplacement-paire', function (v) {
      const hasVehiculeId = v?.vehicule_id != null && v?.vehicule_id !== ''
      if (!hasVehiculeId) return true
      const a = Array.isArray(v?.wizard_files?.carte_grise_vehicule) ? v.wizard_files.carte_grise_vehicule : []
      const files = a.filter((f) => f instanceof File)
      if (files.length === 1) {
        return this.createError({
          path: 'wizard_files.carte_grise_vehicule',
          message: 'Joignez deux photos ou aucune pour remplacer la carte grise.',
        })
      }
      return true
    })
}

const numReq = (msg) =>
  yup
    .number()
    .nullable()
    .transform((v, o) => {
      if (o && typeof o === 'object' && o.id !== undefined) o = o.id
      return o === '' || o === null || o === undefined || Number.isNaN(Number(o)) ? null : Number(o)
    })
    .required(msg)

export const PRESTATION_CHOICE_VALUES = ['installation_vai', 'vai', 'vp']

/** Libellés affichés à l’étape prestation (sans « seule »). */
export const PRESTATION_CHOICE_OPTIONS = [
  { label: 'Installation + VAI', value: 'installation_vai' },
  { label: 'VAI', value: 'vai' },
  { label: 'VP', value: 'vp' },
]

/** Mappe le choix unique vers les codes métier existants. */
export function prestationCodesFromChoice(choice) {
  switch (choice) {
    case 'installation_vai':
      return ['installation', 'vai']
    case 'vai':
      return ['vai']
    case 'vp':
      return ['vp']
    default:
      return []
  }
}

/** Déduit le choix unique à partir des codes (brouillon / données existantes). */
export function prestationChoiceFromCodes(codes) {
  const c = [...new Set((codes || []).filter((x) => ['installation', 'vai', 'vp'].includes(x)))]
  if (c.length === 0) return null
  if (c.includes('vp')) return 'vp'
  if (c.includes('installation')) return 'installation_vai'
  if (c.includes('vai')) return 'vai'
  return null
}

export function getPrestationChoice(v) {
  const explicit = v?.prestation_choice
  if (explicit && PRESTATION_CHOICE_VALUES.includes(explicit)) return explicit
  return prestationChoiceFromCodes(v?.prestation_codes)
}

export function getPrestationCodes(v) {
  const choice = getPrestationChoice(v)
  if (choice && PRESTATION_CHOICE_VALUES.includes(choice)) {
    return prestationCodesFromChoice(choice)
  }
  const pc = v?.prestation_codes
  if (Array.isArray(pc) && pc.length) {
    const filtered = [...new Set(pc.filter((x) => ['installation', 'vai', 'vp'].includes(x)))]
    if (filtered.includes('installation') && !filtered.includes('vai')) {
      return ['installation', 'vai']
    }
    return filtered
  }
  return []
}

const numOptional = (msg) =>
  yup
    .number()
    .nullable()
    .transform((v, o) => (o === '' || o === null || o === undefined || Number.isNaN(Number(v)) ? null : Number(v)))

export function step3Schema({ autoRouting = false } = {}) {
  return yup
    .object({
      type_demande_id: yup
        .number()
        .nullable()
        .transform((v, o) => {
          if (o && typeof o === 'object' && o.id !== undefined) o = o.id
          return o === '' || o === null || o === undefined || Number.isNaN(Number(o)) ? null : Number(o)
        })
        .test('type-demande-present', 'Choisissez un type de prestation', function (val) {
          if (val != null && !Number.isNaN(Number(val))) return true
          const choice = getPrestationChoice(this.parent)
          return !!choice
        }),
      affectation_user_id: autoRouting
        ? numOptional("L'affectation à un technicien est obligatoire")
        : yup
            .number()
            .nullable()
            .transform((v, o) => {
              if (o && typeof o === 'object' && o.id !== undefined) o = o.id
              return o === '' || o === null || o === undefined || Number.isNaN(Number(o)) ? null : Number(o)
            })
            .required("L'affectation à un technicien est obligatoire"),
      prestation_choice: yup
        .string()
        .nullable()
        .oneOf([...PRESTATION_CHOICE_VALUES, null], 'Choisissez une prestation')
        .required('Choisissez une prestation'),
      prestation_codes: yup.array().of(yup.string().oneOf(['installation', 'vai', 'vp'])).optional(),
    })
    .test(
      'prestation-codes-valide',
      'Choisissez une prestation : Installation + VAI, VAI ou VP.',
      (v) => {
        const choice = getPrestationChoice(v)
        if (!choice || !PRESTATION_CHOICE_VALUES.includes(choice)) return false
        const codes = getPrestationCodes(v)
        const ok =
          (codes.length === 2 && codes.includes('installation') && codes.includes('vai')) ||
          (codes.length === 1 && codes[0] === 'vai') ||
          (codes.length === 1 && codes[0] === 'vp')
        return ok
      },
    )
}

/** Recalculé à chaque validation pour refléter les listes API (yup.lazy). */
export const step4Schema = yup.lazy(() => {
  const marques = getChronoMarquesList()
  const vmaxList = getChronoVmaxList()
  return yup
    .object({
      chrono_id: yup.mixed().nullable(),
      chrono: yup.object({
        marque: yup.string().trim().required('La marque est obligatoire'),
        type_modele: req('Le type est obligatoire'),
        numero_serie: req('Le numéro de série est obligatoire'),
        annee_fabrication: yup
          .number()
          .typeError('La date de fabrication (année) est obligatoire')
          .integer()
          .min(1970)
          .max(2100)
          .required('La date de fabrication (année) est obligatoire'),
        v_max: yup
          .number()
          .typeError('V max est obligatoire')
          .integer()
          .required('V max est obligatoire'),
        numero_homologation: req("Le numéro d'homologation est obligatoire"),
      }),
    })
    .test('chrono-marque-liste-si-nouveau', 'Choisissez une marque dans la liste', function (v) {
      const hasExisting = v?.chrono_id != null && v?.chrono_id !== ''
      if (hasExisting) return true
      const m = String(v?.chrono?.marque ?? '').trim()
      if (!marques.includes(m)) {
        return this.createError({ path: 'chrono.marque', message: 'Choisissez une marque dans la liste' })
      }
      return true
    })
    .test('chrono-vmax-liste-si-nouveau', 'Choisissez une V max dans la liste', function (v) {
      const hasExisting = v?.chrono_id != null && v?.chrono_id !== ''
      if (hasExisting) return true
      const raw = v?.chrono?.v_max
      if (raw === undefined || raw === null || raw === '') return true
      const n = Number(raw)
      if (!Number.isFinite(n)) return true
      if (!vmaxList.includes(n)) {
        return this.createError({ path: 'chrono.v_max', message: 'Choisissez une V max dans la liste' })
      }
      return true
    })
})

/** Même règle que l’API : chrono complet si Installation fait partie des prestations. */
export function isInstallationPrestation(v) {
  return getPrestationCodes(v).includes('installation')
}

/** Aligné sur Step4Chronotachygraphe : bloc carnet hors parcours VAI seul ou VP seul. */
export function wizardShowsCarnetMetrologiqueBlock(v) {
  const choice = getPrestationChoice(v)
  return choice !== 'vai' && choice !== 'vp'
}

/** ADV / admin : pas de téléversement carnet à l’étape chrono (photos côté vérificateur). */
export function wizardCarnetMetrologiqueUploadVisible(v, userRole = null) {
  if (!wizardShowsCarnetMetrologiqueBlock(v)) return false
  const r = String(userRole ?? '').trim().toLowerCase()
  if (r === 'admin' || r === 'dv') return false
  return true
}

const carnetRemplacementPaireOuVideSchema = yup.object({
  wizard_files: yup.object({
    carnet_metrologique: yup.mixed().test(
      'carnet-remplacement-paire',
      'Joignez deux photos ou aucune pour remplacer le carnet métrologique.',
      (val) => {
        const arr = Array.isArray(val) ? val : []
        const files = arr.filter((f) => f instanceof File)
        return files.length === 0 || files.length === 2
      },
    ),
  }),
})

/**
 * Carnet métrologique : même règle que l’UI (étape chrono avant la prestation définitive).
 * En création de demande : 0 ou 2 photos (jamais 1 seule).
 */
export async function validateWizardCarnetPhotosWhenBlockVisible(v, userRole = null) {
  if (!wizardCarnetMetrologiqueUploadVisible(v, userRole)) return
  await carnetRemplacementPaireOuVideSchema.validate(v, { abortEarly: false })
}

/**
 * Étape « Information chronotachygraphe » : champs chrono obligatoires + carnet quand le bloc est visible.
 */
export async function validateWizardChronoStep(v, userRole = null) {
  await step4Schema.validate(v, { abortEarly: false })
  await validateWizardCarnetPhotosWhenBlockVisible(v, userRole)
}

/** @alias validateWizardChronoStep — nom historique conservé pour les imports existants. */
export async function validateChronoIfInstallation(v, userRole = null) {
  return validateWizardChronoStep(v, userRole)
}

/** Étape 5 — étude de faisabilité uniquement */
export const step5EtudeSchema = yup.object({
  etude_faisabilite: yup.object({
    file_attente: yup.boolean(),
    file_attente_nombre: yup
      .number()
      .nullable()
      .transform((v, o) => (o === '' || o === null || o === undefined || Number.isNaN(Number(v)) ? null : Number(v)))
      .when('file_attente', {
        is: true,
        then: (schema) =>
          schema
            .integer('Nombre entier requis')
            .min(1, 'Au moins 1 client en attente')
            .required('Indiquez le nombre de clients en attente'),
        otherwise: (schema) => schema.nullable().notRequired(),
      }),
    mode_paiement: yup
      .string()
      .trim()
      .oneOf(MODE_PAIEMENT_OPTIONS, 'Choisissez un mode de paiement')
      .required('Le mode de paiement est obligatoire'),
    modalites_paiement: yup
      .string()
      .trim()
      .oneOf(MODALITES_PAIEMENT_OPTIONS, 'Choisissez les modalités de paiement')
      .required('Les modalités de paiement sont obligatoires'),
  }),
})

/** Étape 6 — conditions + conflit d’intérêt */
export const step6ConditionsSchema = yup.object({
  conditions_contractuelles: yup.object({
    procedure_appliquee: yup.string().oneOf(['Inst', 'VAI', 'VP', 'Inst+VAI']).required(),
    transmission_rapport: yup.boolean(),
  }),
  conflit_interet: yup.boolean(),
})

/** Étape 7 — validation / refus */
export const step7ValidationSchema = yup.object({
  validation_accord: yup
    .boolean()
    .nullable()
    .optional(),
  refus_commentaire: yup
    .string()
    .transform((v) => (v == null ? '' : String(v).trim()))
    .when('validation_accord', {
      is: false,
      then: (schema) =>
        schema.required('Le motif de refus est obligatoire.').max(2000, 'Le motif ne peut pas dépasser 2000 caractères'),
      otherwise: (schema) => schema.max(2000, 'Le motif ne peut pas dépasser 2000 caractères').optional(),
    }),
  commentaire_validation: yup
    .string()
    .transform((v) => (v == null ? '' : String(v).trim()))
    .max(4000, 'Le commentaire ne peut pas dépasser 4000 caractères'),
  client_signature_data: yup
    .string()
    .transform((v) => (v == null ? '' : String(v).trim()))
    .test('sig-required', 'La signature client est obligatoire.', (v) => {
      if (!v) return false
      return v.startsWith('data:image/') || /^https?:\/\//i.test(v) || v.startsWith('/storage/')
    }),
})

/** Validation complète des étapes 5–7 (soumission finale). */
export async function validateSteps5to7(v) {
  await step5EtudeSchema.validate(v, { abortEarly: false })
  await step6ConditionsSchema.validate(v, { abortEarly: false })
  await step7ValidationSchema.validate(v, { abortEarly: false })
}

function cloneWizardPhotoPair(slot) {
  if (!Array.isArray(slot)) return [null, null]
  return [
    slot[0] instanceof File ? slot[0] : null,
    slot[1] instanceof File ? slot[1] : null,
  ]
}

export function cloneForYup(values) {
  const wf = values?.wizard_files
  const base = JSON.parse(JSON.stringify(values))
  if (wf && typeof wf === 'object') {
    base.wizard_files = {
      carte_grise_vehicule: cloneWizardPhotoPair(wf.carte_grise_vehicule),
      carnet_metrologique: cloneWizardPhotoPair(wf.carnet_metrologique),
    }
  }
  // Déduction automatique de type_demande_id si manquant mais prestation sélectionnée
  if (!base.type_demande_id && base.prestation_choice) {
    base.type_demande_id = base.prestation_choice === 'installation_vai' ? 1 : 3
  }
  return base
}
