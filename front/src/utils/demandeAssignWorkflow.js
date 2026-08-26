import { isInstallationPlusVai, typeCode } from './demandeListDisplay'

function hasAssignee(d) {
  return !!(d?.assigned_user?.id ?? d?.assigned_to)
}

function constrainedRoleAfterUnassign(d) {
  const role = String(d?.wizard_metadata?.reaffect_role_cible || '')
    .toLowerCase()
    .trim()
  return ['installateur', 'verificateur', 'rts', 'sous_rts'].includes(role) ? role : null
}

/**
 * Peut-on proposer une affectation / réaffectation technicien (ADV / admin) ?
 * Bloqué tant que le technicien actuel est en cours de traitement (statut en_cours).
 */
export function canAssignTechnicien(d) {
  if (!d) return false
  const s = d.statut
  if (['en_attente_validation_rts', 'validee', 'rejetee', 'annulee'].includes(s)) return false
  if (s === 'en_cours') return false
  return true
}

/** Installateur / vérificateur : renoncer à la demande après affectation (retour ADV). */
export function canDeclinerAffectationTechnicien(d, user) {
  if (!d || !user) return false
  const role = String(user.role ?? '').toLowerCase()
  if (!['installateur', 'verificateur'].includes(role)) return false
  if (d.statut !== 'en_cours') return false
  const aid = d.assigned_user?.id ?? d.assigned_to
  return Number(aid) === Number(user.id)
}

/** ADV / admin : annuler une affectation en cours (retour en attente d'affectation). */
export function canAnnulerAffectationManager(d, user) {
  if (!d || !user) return false
  const role = String(user.role ?? '').toLowerCase()
  if (!['admin', 'dv'].includes(role)) return false
  if (!['en_cours', 'terminee_technicien', 'en_attente_validation_rts'].includes(d.statut)) return false
  return !!(d.assigned_user?.id ?? d.assigned_to)
}

/** Rôle API attendu pour /utilisateurs ?role= */
export function nextTechnicianRoleNeeded(d) {
  const forcedRole = constrainedRoleAfterUnassign(d)
  const s = d?.statut
  const assignRole = String(d?.assigned_user?.role ?? '').toLowerCase()

  /* La contrainte ne s'applique que tant que le rôle forcé n'a PAS encore
   * terminé son étape : sinon (ex. vérificateur ayant terminé après un renvoi
   * TEST 1000 m) elle bloquerait injustement la soumission RTC. */
  if (forcedRole && s === 'terminee_technicien' && assignRole === forcedRole) {
    return null
  }
  if (forcedRole) return forcedRole
  if (!canAssignTechnicien(d)) return null
  const code = typeCode(d)
  const instVai = isInstallationPlusVai(d)

  if (instVai) {
    // Installation+VAI en 3 étapes:
    // - fin installateur => affecter un vérificateur
    // - fin vérificateur => passage RTC (plus d'affectation technicien)
    if (s === 'terminee_technicien') {
      if (assignRole === 'installateur') return 'verificateur'
      return null
    }
    if (!hasAssignee(d) || s === 'brouillon' || s === 'en_attente_affectation') return 'installateur'
    return null
  }

  if (code === 'installation') {
    if (!hasAssignee(d) || s === 'brouillon' || s === 'en_attente_affectation') return 'installateur'
    return null
  }

  if (code === 'vai' || code === 'vp') {
    if (!hasAssignee(d) || s === 'brouillon' || s === 'en_attente_affectation') return 'verificateur'
    return null
  }

  return null
}

export function assignSectionHint(d) {
  if (!d) return ''
  const forcedRole = constrainedRoleAfterUnassign(d)
  if (forcedRole && ['en_attente_affectation', 'en_attente_validation_rts'].includes(d.statut)) {
    return `Réaffectation après annulation : seul le rôle ${nextRoleLabelFr(forcedRole)} est autorisé.`
  }
  if (d.a_signalement_reaffectation && d.statut === 'en_attente_affectation') {
    const role = nextTechnicianRoleNeeded(d)
    const roleLbl = nextRoleLabelFr(role || 'technicien')
    const m = d.signalement_reaffectation_motif
      ? ` Motif indiqué par le technicien : ${d.signalement_reaffectation_motif}`
      : ''
    return `Signalement : le technicien a libéré cette demande. Réaffectez un ${roleLbl}.${m}`
  }
  if (d.statut === 'en_cours') {
    const nom = d.assigned_user?.nom || 'le technicien'
    return `${nom} est en cours de traitement. L’affectation suivante sera possible après clôture de l’intervention.`
  }
  if (['en_attente_validation_rts', 'validee', 'rejetee'].includes(d.statut)) {
    return 'La demande est au stade validation RTC ou clôturée : plus d’affectation technicien.'
  }
  const role = nextTechnicianRoleNeeded(d)
  if (role === 'verificateur') return 'Prochaine étape : affecter un vérificateur (phase VAI).'
  if (role === 'installateur') return 'Affectez un installateur pour démarrer le traitement.'
  if (d.statut === 'terminee_technicien') {
    return 'Intervention terminée. Prochaine étape : soumettre la demande au RTC (fiche détail).'
  }
  return ''
}

export function nextRoleLabelFr(role) {
  if (role === 'verificateur') return 'vérificateur'
  if (role === 'installateur') return 'installateur'
  if (role === 'rts') return 'RTC'
  if (role === 'sous_rts') return 'S-RTC'
  return 'technicien'
}
