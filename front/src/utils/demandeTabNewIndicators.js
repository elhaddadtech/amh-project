/** Suivi des nouveautés par onglet (refus, non conforme, suite ADV), par utilisateur, via localStorage. */

function keyRefus(uid) {
  return `amh_demandes_lastseen_rejetees_${uid}`
}

function keyNc(uid) {
  return `amh_demandes_lastseen_non_conformes_${uid}`
}

function keyAttenteDv(uid) {
  return `amh_demandes_lastseen_attente_action_dv_${uid}`
}

/**
 * @param {{
 *   userId: string|number|null,
 *   activeTab: string,
 *   isTechOnly: boolean,
 *   voirAttenteActionDv: boolean,
 *   rejeteesCount: number,
 *   nonConformesCount: number,
 *   attenteActionDvCount: number,
 * }} p
 * @returns {{ notifRefus: boolean, notifNc: boolean, notifAttenteDv: boolean }}
 */
export function syncDemandesTabNewIndicators(p) {
  const uid = p.userId
  if (uid == null || uid === '') {
    return { notifRefus: false, notifNc: false, notifAttenteDv: false }
  }

  const uidStr = String(uid)
  const rc = Math.max(0, Number(p.rejeteesCount) || 0)
  const nc = Math.max(0, Number(p.nonConformesCount) || 0)
  const ad = Math.max(0, Number(p.attenteActionDvCount) || 0)

  if (!p.isTechOnly && localStorage.getItem(keyRefus(uidStr)) === null) {
    localStorage.setItem(keyRefus(uidStr), String(rc))
  }
  if (localStorage.getItem(keyNc(uidStr)) === null) {
    localStorage.setItem(keyNc(uidStr), String(nc))
  }
  if (p.voirAttenteActionDv && localStorage.getItem(keyAttenteDv(uidStr)) === null) {
    localStorage.setItem(keyAttenteDv(uidStr), String(ad))
  }

  if (!p.isTechOnly) {
    const prevR = Number(localStorage.getItem(keyRefus(uidStr)))
    if (Number.isFinite(prevR) && rc < prevR) {
      localStorage.setItem(keyRefus(uidStr), String(rc))
    }
  }
  const prevN = Number(localStorage.getItem(keyNc(uidStr)))
  if (Number.isFinite(prevN) && nc < prevN) {
    localStorage.setItem(keyNc(uidStr), String(nc))
  }
  if (p.voirAttenteActionDv) {
    const prevA = Number(localStorage.getItem(keyAttenteDv(uidStr)))
    if (Number.isFinite(prevA) && ad < prevA) {
      localStorage.setItem(keyAttenteDv(uidStr), String(ad))
    }
  }

  if (p.activeTab === 'rejetees' && !p.isTechOnly) {
    localStorage.setItem(keyRefus(uidStr), String(rc))
  }
  if (p.activeTab === 'non_conformes') {
    localStorage.setItem(keyNc(uidStr), String(nc))
  }
  if (p.activeTab === 'attente_action_dv' && p.voirAttenteActionDv) {
    localStorage.setItem(keyAttenteDv(uidStr), String(ad))
  }

  const lastR = Number(localStorage.getItem(keyRefus(uidStr)))
  const lastN = Number(localStorage.getItem(keyNc(uidStr)))
  const lastA = Number(localStorage.getItem(keyAttenteDv(uidStr)))

  const notifRefus = !p.isTechOnly && Number.isFinite(lastR) && rc > lastR
  const notifNc = Number.isFinite(lastN) && nc > lastN
  const notifAttenteDv = p.voirAttenteActionDv && Number.isFinite(lastA) && ad > lastA

  return { notifRefus, notifNc, notifAttenteDv }
}
