import { parseDecimalInput } from './decimalInput'
import { isInstallationPlusVai } from './demandeListDisplay'
import { nextTechnicianRoleNeeded } from './demandeAssignWorkflow'

/** wizard_metadata : fiche véhicule/chrono validée par le vérificateur (parcours Installation + VAI). */
export const WIZARD_META_VERIFICATEUR_FICHE_TERRAIN_OK = 'verificateur_fiche_terrain_ok'

/**
 * Installateur / vérificateur : kilométrage parcouru obligatoire.
 * Parcours Installation + VAI en phase vérificateur : véhicule + chrono à valider dans « Corriger les informations ».
 * @param {Record<string, unknown>|null|undefined} detail
 * @param {{ verificateurInstallationVai?: boolean }} [options]
 * @returns {{ id: string, label: string }[]}
 */
export function getFieldTechTraitementIssues(detail, options = {}) {
  if (!detail) return []
  const issues = []
  const meta = detail.wizard_metadata && typeof detail.wizard_metadata === 'object' ? detail.wizard_metadata : {}
  const km = parseDecimalInput(meta.distance_parcourue)
  if (km === null || km < 0) {
    issues.push({
      id: 'distance_parcourue',
      label:
        'Kilométrage parcouru (km) non renseigné — obligatoire dans « Corriger les informations » (onglet Véhicule).',
    })
  }

  if (options.verificateurInstallationVai && isInstallationPlusVai(detail)) {
    const reverificationRequired = detail.reverification_fiche_terrain !== false
    if (reverificationRequired && meta[WIZARD_META_VERIFICATEUR_FICHE_TERRAIN_OK] !== true) {
      issues.push({
        id: 'verificateur_fiche_terrain',
        label:
          'Informations véhicule et chronotachygraphe à vérifier et enregistrer dans « Corriger les informations » (onglets Véhicule et Chronotachygraphe).',
      })
    }
  }

  return issues
}

/**
 * Contrôles légers avant traitement terrain (compléter ce que l’ADV aurait pu laisser vide).
 * @param {Record<string, unknown>|null|undefined} detail — réponse API demande (show)
 * @param {{ requireKilometrageParcouru?: boolean, fieldTech?: boolean }} [options]
 *   - fieldTech : installateur / vérificateur → {@link getFieldTechTraitementIssues} uniquement
 * @returns {{ id: string, label: string }[]}
 */
export function getDemandeDataIssues(detail, options = {}) {
  if (!detail) return []

  if (options.fieldTech) {
    return getFieldTechTraitementIssues(detail)
  }

  const meta = detail.wizard_metadata && typeof detail.wizard_metadata === 'object' ? detail.wizard_metadata : {}
  const metaVeh = meta.vehicule && typeof meta.vehicule === 'object' ? meta.vehicule : {}
  const metaChrono = meta.chronotachygraphe && typeof meta.chronotachygraphe === 'object' ? meta.chronotachygraphe : {}

  const issues = []

  const nom = String(detail.client?.nom ?? meta.client?.nom ?? '').trim()
  if (!nom) {
    issues.push({ id: 'client_nom', label: 'Nom du client manquant ou incomplet' })
  }

  const immat = String(detail.vehicule?.immatriculation ?? metaVeh.immatriculation ?? '').trim()
  if (!immat) {
    issues.push({ id: 'vehicule_immat', label: 'Immatriculation du véhicule manquante' })
  }

  const chassis = String(detail.vehicule?.numero_chassis ?? metaVeh.numero_chassis ?? '').trim()
  if (!chassis) {
    issues.push({ id: 'vehicule_chassis', label: 'N° de châssis manquant' })
  }

  const typeCode = String(detail.demande_type?.code ?? '').toLowerCase()
  const prestations = Array.isArray(detail.prestation_codes)
    ? detail.prestation_codes.map((c) => String(c).toLowerCase().trim()).filter(Boolean)
    : []
  const needsChrono = prestations.includes('installation') || typeCode === 'installation'

  const ch = detail.chronotachygraphe
  const serie = String(ch?.numero_serie ?? metaChrono.numero_serie ?? '').trim()
  const hasChrono = Boolean(detail.chronotachygraphe_id && serie)

  if (needsChrono && !hasChrono) {
    issues.push({
      id: 'chrono',
      label: 'Chronotachygraphe incomplet ou manquant (obligatoire pour une installation)',
    })
  }

  if (options.requireKilometrageParcouru) {
    const km = parseDecimalInput(meta.distance_parcourue)
    if (km === null || km < 0) {
      issues.push({
        id: 'distance_parcourue',
        label:
          'Kilométrage parcouru (km) non renseigné — obligatoire dans « Corriger les informations » (onglet Véhicule).',
      })
    }
  }

  return issues
}

/**
 * Phases où le technicien est censé finaliser les données ADV avant d’enchaîner le travail.
 */
export function isBeforeTreatmentPhase(detail) {
  if (!detail?.statut) return false
  return ['brouillon', 'en_attente_affectation', 'en_cours'].includes(detail.statut)
}

/**
 * File partagée (routage auto) : la demande est réclamable par le rôle tech donné
 * — non affectée et le prochain rôle attendu correspond au rôle de l'utilisateur.
 * Miroir frontend de Demande::isClaimableByRole.
 * @param {Record<string, unknown>|null|undefined} detail
 * @param {string|null|undefined} role
 */
export function isDemandeClaimableByRole(detail, role) {
  if (!detail || !role) return false
  if (['validee', 'rejetee', 'annulee'].includes(detail.statut)) return false
  const assignedId = detail.assigned_user?.id ?? detail.assigned_to
  if (assignedId != null && assignedId !== '') return false
  return nextTechnicianRoleNeeded(detail) === String(role).toLowerCase()
}

/**
 * Droit de mise à jour des champs « fiche » (aligné sur la policy API).
 * @param {Record<string, unknown>|null|undefined} detail
 * @param {{ user: { id?: number, role?: string } | null, hasRole: (r: string|string[]) => boolean }} authStore
 */
export function canUserEditDemandeFields(detail, authStore) {
  if (!detail || !authStore.user) return false
  if (authStore.hasRole('admin')) return true
  if (authStore.hasRole('dv') && detail.statut === 'brouillon') return true
  if (authStore.hasRole(['installateur', 'verificateur'])) {
    return Number(detail.assigned_user?.id) === Number(authStore.user.id)
      || isDemandeClaimableByRole(detail, String(authStore.user.role || '').toLowerCase())
  }
  return false
}
