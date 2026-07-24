/** Workflow (ids stables pour validations `rts_step_*`). */
export const RTS_REVIEW_STEPS = [
  { id: 'creation', label: 'Étape 1 — Information client' },
  { id: 'vehicule', label: 'Étape 2 — Information véhicule' },
  { id: 'chronotachygraphe', label: 'Étape 3 — Information chrono' },
  { id: 'traitement_verificateur', label: 'Étape 4 — Saisies par rôle' },
  { id: 'questions_rtc', label: 'Étape 5 — Questions conformité RTC' },
  { id: 'photos_vehicule', label: 'Étape 6 — Photos obligatoires' },
]

function isRtsFamilyRole(role) {
  return ['rts', 'sous_rts', 'admin'].includes(String(role || '').toLowerCase())
}

function getValidationPrefix(stepId) {
  return `rts_step_${stepId}`
}

function toMs(value) {
  if (!value) return 0
  const ts = new Date(value).getTime()
  return Number.isFinite(ts) ? ts : 0
}

export function getRtsStepValidationMap(validations) {
  const list = Array.isArray(validations) ? validations : []
  const byStep = {}

  for (const step of RTS_REVIEW_STEPS) {
    const prefix = getValidationPrefix(step.id)
    const matches = list
      .filter((v) => {
        const t = String(v?.type_validation || '')
        return (
          isRtsFamilyRole(v?.utilisateur?.role) &&
          (t === prefix || t === `${prefix}_ok` || t === `${prefix}_nok`)
        )
      })
      .sort((a, b) => toMs(b?.date_validation) - toMs(a?.date_validation))
    const latest = matches[0] || null
    let decision = null
    if (latest) {
      const t = String(latest.type_validation || '')
      if (t.endsWith('_nok')) decision = 'nok'
      else decision = 'ok'
    }
    byStep[step.id] = { validation: latest, decision }
  }

  return byStep
}

export function areAllRtsStepsValidated(validations) {
  const byStep = getRtsStepValidationMap(validations)
  return RTS_REVIEW_STEPS.every((step) => !!byStep[step.id]?.validation)
}

/** Toutes les étapes ont une dernière décision « OK » (aligné sur la clôture automatique côté API). */
export function areAllRtsStepsOk(validations) {
  const byStep = getRtsStepValidationMap(validations)
  return RTS_REVIEW_STEPS.every((step) => byStep[step.id]?.decision === 'ok')
}

export function getMissingRtsSteps(validations) {
  const byStep = getRtsStepValidationMap(validations)
  return RTS_REVIEW_STEPS.filter((step) => !byStep[step.id]?.validation)
}

export function getRtsStepValidationType(stepId, decision = 'ok') {
  const suffix = decision === 'nok' ? 'nok' : 'ok'
  return `${getValidationPrefix(stepId)}_${suffix}`
}
