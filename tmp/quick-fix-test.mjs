const BASE = 'http://127.0.0.1:8000/api'
const PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
const PNG_SIG = 'data:image/png;base64,' + PNG_B64
const results = []
function rec(name, ok, detail = '') {
  results.push({ name, ok, detail })
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${ok ? '' : ' :: ' + detail}`)
}
async function api(method, path, { token, body } = {}) {
  const h = { Accept: 'application/json' }
  if (token) h.Authorization = `Bearer ${token}`
  let payload
  if (body !== undefined) { h['Content-Type'] = 'application/json'; payload = JSON.stringify(body) }
  const res = await fetch(BASE + path, { method, headers: h, body: payload })
  const text = await res.text()
  let json = null
  try { json = JSON.parse(text) } catch {}
  return { status: res.status, json, text }
}
async function login(email, password = 'password') {
  const r = await api('POST', '/login', { body: { email, password } })
  return { r, token: r.json?.token }
}

async function main() {
  // 1. Super admin login + backup-settings
  const sa = await login('a.elhaddad@uca.ac.ma', 'CenterAMH@2030')
  rec('Login super admin (vrai email + mdp fourni)', sa.r.status === 200 && !!sa.token, `status=${sa.r.status} ${sa.r.text.slice(0, 200)}`)
  if (sa.token) {
    const bs = await api('GET', '/super-admin/backup-settings', { token: sa.token })
    rec('GET backup-settings (plus de MAC invalide)', bs.status === 200, `status=${bs.status} ${bs.text.slice(0, 200)}`)
    const runs = await api('GET', '/super-admin/backup-runs', { token: sa.token })
    rec('GET backup-runs', runs.status === 200, `status=${runs.status}`)
  }

  // 2. Login dv + role_label ADV
  const dv = await login('dv@amh.ma')
  rec('Login ADV (dv@amh.ma)', dv.r.status === 200 && !!dv.token, `status=${dv.r.status}`)
  rec('role_label = ADV pour le compte dv', dv.r.json?.user?.role_label === 'ADV' || dv.r.json?.role_label === 'ADV', JSON.stringify(dv.r.json?.user ?? dv.r.json).slice(0, 200))

  // 3. Recherche demandes (q)
  const search = await api('GET', '/demandes?q=E2E', { token: dv.token })
  rec('GET /demandes?q=E2E (recherche sans 500)', search.status === 200, `status=${search.status} ${search.text.slice(0, 200)}`)
  const search2 = await api('GET', '/demandes?q=1119/2026', { token: dv.token })
  rec('GET /demandes?q=1119/2026', search2.status === 200, `status=${search2.status} ${search2.text.slice(0, 200)}`)

  // 4. Renvoi signature + re-signature (demande 1124 validee)
  const dId = 1124
  const reset = await api('POST', `/demandes/${dId}/signature-client/reset-signature-only`, { token: dv.token })
  rec('Renvoi signature demande 1124', reset.status === 200, `status=${reset.status} ${reset.text.slice(0, 200)}`)
  const det1 = await api('GET', `/demandes/${dId}`, { token: dv.token })
  const d1 = det1.json?.data ?? det1.json
  rec('Statut brouillon + statut_avant_renvoi_signature enregistré', d1?.statut === 'brouillon' && d1?.wizard_metadata?.statut_avant_renvoi_signature === 'validee', `statut=${d1?.statut} avant=${d1?.wizard_metadata?.statut_avant_renvoi_signature}`)

  const sig = await login('signature@amh.ma')
  const sigDo = await api('POST', `/public-signature/demandes/${dId}`, { token: sig.token, body: { validation_accord: true, signature_data: PNG_SIG } })
  rec('Re-signature client (signature@amh.ma)', sigDo.status === 200, `status=${sigDo.status} ${sigDo.text.slice(0, 200)}`)
  const det2 = await api('GET', `/demandes/${dId}`, { token: dv.token })
  const d2 = det2.json?.data ?? det2.json
  rec('Statut validee restauré après re-signature', d2?.statut === 'validee', `statut=${d2?.statut}`)

  // 5. Notification new_demande pour ADV (rôle dv) à la création
  const stamp = Date.now().toString().slice(-6)
  const meta = {
    client: { nom: `CLIENT FIX ${stamp}`, cin: `CFX${stamp}`, adresse: 'RAS', telephone: '0600000000' },
    vehicule: { marque: 'DAF', date_mec: '2022-02-11', proprietaire: `CLIENT FIX ${stamp}`, type_vehicule: 'RAS', numero_chassis: `CHF${stamp}`, immatriculation: `FIX${stamp}` },
    chronotachygraphe: { marque: 'KIENZLE', type: '1324', numero_serie: `SFX${stamp}`, annee_fabrication: 2018, v_max: 125, numero_homologation: 'MA1014/2.86.20' },
    prestation: 'VP', prestation_codes: ['vp'], exigences_client: 'RAS',
    etude_faisabilite: { file_attente: false, mode_paiement: 'Espèce', modalites_paiement: 'Comptant', ressources_disponibles: true },
    conditions_contractuelles: { procedure_appliquee: 'VP', transmission_rapport: false },
    conflit_interet: false, validation_accord: true, refus_commentaire: '', commentaire_validation: '',
    client_signature_data: PNG_SIG, client_signature_status: 'signee', date_demande: new Date().toISOString().slice(0, 10),
  }
  const cr = await api('POST', '/demandes/creation-transactionnelle', {
    token: dv.token,
    body: {
      type_demande_id: 3, date_demande: new Date().toISOString().slice(0, 10), wizard_metadata: meta,
      client: meta.client, vehicule: meta.vehicule,
      chronotachygraphe: { marque: 'KIENZLE', type_modele: '1324', numero_serie: meta.chronotachygraphe.numero_serie, annee_fabrication: 2018, v_max: 125, numero_homologation: 'MA1014/2.86.20' },
    },
  })
  rec('Création demande test notification ADV', [200, 201].includes(cr.status), `status=${cr.status} ${cr.text.slice(0, 200)}`)
  const newId = cr.json?.data?.id ?? cr.json?.id
  const notif = await api('GET', '/notifications/pending', { token: dv.token })
  const list = notif.json?.data ?? notif.json?.notifications ?? notif.json ?? []
  const hasAdvNotif = Array.isArray(list) && list.some((n) => Number(n.demande_id) === Number(newId) && n.type === 'new_demande')
  rec('Notification new_demande reçue par le compte ADV (rôle dv)', hasAdvNotif, `id=${newId} count=${Array.isArray(list) ? list.length : 'n/a'} ${notif.text.slice(0, 200)}`)

  const failed = results.filter((r) => !r.ok)
  console.log(`\nTOTAL ${results.length} | PASS ${results.length - failed.length} | FAIL ${failed.length}`)
  process.exit(failed.length ? 1 : 0)
}

main().catch((e) => { console.error('ERROR', e); process.exit(2) })
