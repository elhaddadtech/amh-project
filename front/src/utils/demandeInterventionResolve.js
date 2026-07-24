/** ID utilisateur affecté à la demande (API : assigned_user ou assigned_to). */
export function demandeAssignedUserId(detail) {
  if (!detail) return null
  const id = detail.assigned_user?.id ?? detail.assigned_to
  const n = Number(id)
  return Number.isFinite(n) ? n : null
}

/** ID technicien sur une intervention (API : technicien_id ou technicien.id). */
export function interventionTechnicienId(intervention) {
  if (!intervention) return null
  const id = intervention.technicien_id ?? intervention.technicien?.id
  const n = Number(id)
  return Number.isFinite(n) ? n : null
}

/** Intervention assignée au technicien connecté ou à l’affectataire de la demande. */
export function isInterventionForCurrentUser(intervention, detail, userId) {
  const uid = Number(userId)
  if (!Number.isFinite(uid)) return false
  if (interventionTechnicienId(intervention) === uid) return true
  return demandeAssignedUserId(detail) === uid
}

/**
 * Choisit la meilleure intervention d’un type donné (phase la plus haute).
 * @param {Array<Record<string, unknown>>} interventions
 * @param {(i: Record<string, unknown>) => boolean} typeFilter
 * @param {Record<string, unknown>|null|undefined} detail
 * @param {number|null|undefined} userId
 */
export function pickInterventionForFieldTech(interventions, typeFilter, detail, userId) {
  const list = Array.isArray(interventions) ? interventions.filter(typeFilter) : []
  if (!list.length) return null

  const sortDesc = (a, b) => {
    if ((b.phase || 0) !== (a.phase || 0)) return (b.phase || 0) - (a.phase || 0)
    return (b.id || 0) - (a.id || 0)
  }

  const forUser = [...list].sort(sortDesc).find((i) => isInterventionForCurrentUser(i, detail, userId))
  if (forUser?.id != null) return forUser.id

  const fallback = [...list].sort(sortDesc)[0]
  return fallback?.id ?? null
}

/**
 * Meilleure intervention d’un type (phase la plus haute) — sans filtre utilisateur (admin / staff).
 * @param {Array<Record<string, unknown>>} interventions
 * @param {(i: Record<string, unknown>) => boolean} typeFilter
 * @returns {Record<string, unknown>|null}
 */
export function pickInterventionRecordByType(interventions, typeFilter) {
  const list = Array.isArray(interventions) ? interventions.filter(typeFilter) : []
  if (!list.length) return null

  const sorted = [...list].sort((a, b) => {
    if ((b.phase || 0) !== (a.phase || 0)) return (b.phase || 0) - (a.phase || 0)
    return (b.id || 0) - (a.id || 0)
  })

  return sorted[0] ?? null
}

/**
 * Meilleure intervention d’un type (phase la plus haute) — sans filtre utilisateur (admin / staff).
 * @param {Array<Record<string, unknown>>} interventions
 * @param {(i: Record<string, unknown>) => boolean} typeFilter
 * @returns {number|null}
 */
export function pickInterventionByType(interventions, typeFilter) {
  const row = pickInterventionRecordByType(interventions, typeFilter)
  const id = row?.id
  return id != null ? id : null
}
