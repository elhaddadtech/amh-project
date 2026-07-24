import { conditionsUsurePneusPtacNonConforme } from './usurePneusPtacConformite'

/**
 * Détection alignée sur le backend (Intervention::hasBlockingNonConformity) pour le flux
 * « terminer avec rejet » : NOK / Non conforme sur contrôle obligatoire.
 */

function questionObligatoire(q) {
  if (q == null) return true
  const o = q.obligatoire
  if (o === false || o === 0 || o === '0') return false
  return true
}

const CONFORME_ECART_MIN = -4
const CONFORME_ECART_MAX = 4

function activityRowIsOutOfRange(row, ecartMin = CONFORME_ECART_MIN, ecartMax = CONFORME_ECART_MAX) {
  if (!row) return false
  const e = row.ecart
  if (e === null || e === undefined || e === '' || Number.isNaN(Number(e))) return false
  const n = Number(e)
  return n < ecartMin || n > ecartMax
}

/** @param {import('vue').Ref|Array} activityTests */
function activityHasNonConforme(activityTests, ecartMin = CONFORME_ECART_MIN, ecartMax = CONFORME_ECART_MAX) {
  const list = activityTests && typeof activityTests === 'object' && 'value' in activityTests ? activityTests.value : activityTests
  if (!Array.isArray(list)) return false
  return list.some((x) => x && (x.conforme === false || activityRowIsOutOfRange(x, ecartMin, ecartMax)))
}

/**
 * @param {object} p
 * @param {Array} p.questions
 * @param {Record<string, object>} p.repMap
 * @param {object} p.conditions
 * @param {object} p.essais
 * @param {object} p.disque
 * @param {object} p.test1000
 * @param {import('vue').Ref|Array} p.activityTests
 */
/**
 * Non-conformités liées aux champs de saisie (mesures, usure, disque, essais…).
 * Vérifiées au clic « Suivant », pas pendant la saisie.
 */
export function vaiHasSaisieBlockingNonConformite({
  conditions,
  disque,
  test1000,
  activityTests,
  activityConformeEcartMin,
  activityConformeEcartMax,
  /** @deprecated PTAC usure : inclus par défaut ; skipUsurePtac pour tests ou cas exceptionnels */
  skipUsurePtac = false,
}) {
  const amin = activityConformeEcartMin ?? CONFORME_ECART_MIN
  const amax = activityConformeEcartMax ?? CONFORME_ECART_MAX
  if (conditions?.vehicule_a_vide === false || conditions?.vehicule_en_bon_etat === false) return true
  if (!skipUsurePtac && conditionsUsurePneusPtacNonConforme(conditions)) return true
  if (disque?.horloge_conforme === false || disque?.distance_conforme === false) return true
  if (activityHasNonConforme(activityTests, amin, amax)) return true
  if (test1000?.conforme === false) return true
  return false
}

/**
 * Non-conformités sur questions OK/NOK et choix Oui/Non (compatibilité étalonnage).
 * Déclenchement immédiat dès la réponse.
 */
export function vaiHasQuestionsBlockingNonConformite({ step1Questions, step2Questions, repMap, essais }) {
  if (questionsStepHasNok(step1Questions, repMap)) return true
  if (questionsStepHasNok(step2Questions, repMap)) return true
  if (essais?.compatible_etalonnage === false) return true
  return false
}

/**
 * Non-conformités « mesures » (saisie + choix étalonnage) — sans les questions OK/NOK du questionnaire.
 */
export function vaiHasMesuresBlockingNonConformite(params) {
  return vaiHasSaisieBlockingNonConformite(params) || params.essais?.compatible_etalonnage === false
}

function questionsStepHasNok(questions, repMap) {
  if (!Array.isArray(questions)) return false
  for (const q of questions) {
    if (!questionObligatoire(q)) continue
    const rep = repMap?.[q.id] ?? repMap?.[String(q.id)]
    if (rep && rep.reponse_ok_nok === false) return true
  }
  return false
}

export function vaiHasBlockingNonConformite({
  questions,
  step1Questions,
  step2Questions,
  repMap,
  conditions,
  essais,
  disque,
  test1000,
  activityTests,
  activityConformeEcartMin,
  activityConformeEcartMax,
}) {
  if (step1Questions || step2Questions) {
    return (
      vaiHasQuestionsBlockingNonConformite({ step1Questions, step2Questions, repMap, essais })
      || vaiHasSaisieBlockingNonConformite({
        conditions,
        disque,
        test1000,
        activityTests,
        activityConformeEcartMin,
        activityConformeEcartMax,
      })
    )
  }
  const qList = Array.isArray(questions) ? questions : []
  for (const q of qList) {
    if (!questionObligatoire(q)) continue
    const rep = repMap?.[q.id]
    if (rep && rep.reponse_ok_nok === false) return true
  }
  return vaiHasMesuresBlockingNonConformite({
    conditions,
    essais,
    disque,
    test1000,
    activityTests,
    activityConformeEcartMin,
    activityConformeEcartMax,
  })
}

/**
 * Première étape logique (1–5) contenant une non-conformité bloquante ; null si aucune.
 * L'étape 6 (photos rejet) n'est jamais retournée.
 */
export function vaiFindFirstNonConformLogicalStep({
  step1Questions,
  step2Questions,
  repMap,
  conditions,
  essais,
  disque,
  test1000,
  activityTests,
  activityConformeEcartMin,
  activityConformeEcartMax,
}) {
  const amin = activityConformeEcartMin ?? CONFORME_ECART_MIN
  const amax = activityConformeEcartMax ?? CONFORME_ECART_MAX

  if (questionsStepHasNok(step1Questions, repMap)) return 1
  if (conditions?.vehicule_a_vide === false || conditions?.vehicule_en_bon_etat === false) return 1
  if (conditionsUsurePneusPtacNonConforme(conditions)) return 1

  if (questionsStepHasNok(step2Questions, repMap)) return 2

  if (essais?.compatible_etalonnage === false) return 3

  if (disque?.horloge_conforme === false || disque?.distance_conforme === false) return 4

  if (activityHasNonConforme(activityTests, amin, amax)) return 5
  if (test1000?.conforme === false) return 5

  return null
}

/**
 * @param {object} p
 * @param {object} p.disque
 * @param {import('vue').Ref|Array} p.activityTests
 * @param {object} p.plombages
 * @param {boolean} [p.ignoreActivityNonConform] — si vrai, ne compte pas les NOK des tests d’activité (ex. saisie en cours, pas encore blur)
 */
export function installationHasBlockingNonConformite({ disque, activityTests, plombages, ignoreActivityNonConform = false }) {
  if (disque?.horloge_conforme === false || disque?.distance_conforme === false) return true
  if (!ignoreActivityNonConform && activityHasNonConforme(activityTests)) return true
  const p = plombages || {}
  for (const k of ['plombage_tachygraphe', 'plombage_capteur', 'plombage_connexions', 'plaque_installation_presente', 'plaque_installation_plombee']) {
    if (p[k] === false) return true
  }
  return false
}
