const BASE = 'http://127.0.0.1:8000/api'
let ok = 0, fail = 0
const check = (name, cond) => { if (cond) { ok++; console.log('PASS', name) } else { fail++; console.log('FAIL', name) } }
const api = async (path, opts = {}, token) => {
  const res = await fetch(BASE + path, {
    ...opts,
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}), ...(opts.headers || {}) },
  })
  let body = null
  try { body = await res.json() } catch {}
  return { status: res.status, body }
}

const sa = await api('/login', { method: 'POST', body: JSON.stringify({ email: 'a.elhaddad@uca.ac.ma', password: 'CenterAMH@2030' }) })
check('login super admin', sa.status === 200 && sa.body?.token)
const saToken = sa.body?.token

let r = await api('/super-admin/license', {}, saToken)
check('GET licence 200 + champs', r.status === 200 && 'expires_at' in r.body.data && 'is_expired' in r.body.data && 'days_remaining' in r.body.data && 'license_days' in r.body.data)
const mac = r.body.data.mac_address

r = await api('/super-admin/license', { method: 'PUT', body: JSON.stringify({ mac_address: mac, notes: null, is_activated: true, license_days: 7 }) }, saToken)
check('PUT licence 7 jours', r.status === 200 && r.body.data.license_days === 7 && r.body.data.expires_at && r.body.data.is_expired === false && r.body.data.days_remaining === 7)
const exp1 = r.body.data.expires_at

await new Promise((res) => setTimeout(res, 1200))
r = await api('/super-admin/license', { method: 'PUT', body: JSON.stringify({ mac_address: mac, notes: null, is_activated: true, license_days: 7 }) }, saToken)
check('PUT sans changement conserve expiration', r.status === 200 && r.body.data.expires_at === exp1)

r = await api('/super-admin/license', { method: 'PUT', body: JSON.stringify({ mac_address: mac, notes: null, is_activated: true, license_days: 7, renew: true }) }, saToken)
check('PUT renew decale expiration', r.status === 200 && new Date(r.body.data.expires_at).getTime() > new Date(exp1).getTime())

// Admin : statut licence dans dashboard alerts (expire dans 7 jours => critical)
const adm = await api('/login', { method: 'POST', body: JSON.stringify({ email: 'admin@amh.ma', password: 'password' }) })
check('login admin', adm.status === 200 && adm.body?.token)
r = await api('/dashboard/alerts', {}, adm.body?.token)
check('dashboard alerts licence warning/critical', r.status === 200 && r.body?.licence && r.body.licence.warning === true && r.body.licence.critical === true && String(r.body.licence.message).includes('La licence sera terminée le'))
// La connexion à J-7 a créé une notification licence pour admin
r = await api('/notifications/pending', {}, adm.body?.token)
const licNotif = (r.body?.notifications || []).filter((n) => String(n.type || '').startsWith('license_'))
check('notification licence recue a la connexion', licNotif.length >= 1 && licNotif[0].type === 'license_expiry')

// Verrouillage : forcer une licence expiree en base n'est pas fait via API ; verifier restauration illimitee
r = await api('/super-admin/license', { method: 'PUT', body: JSON.stringify({ mac_address: mac, notes: null, is_activated: true, license_days: null }) }, saToken)
check('restauration licence illimitee', r.status === 200 && r.body.data.license_days === null && r.body.data.expires_at === null && r.body.data.is_expired === false)

// Nettoyer les notifications de test
r = await api('/notifications/read-all', { method: 'POST' }, adm.body?.token)
console.log('cleanup status', r.status)
console.log(`RESULT ${ok} PASS / ${fail} FAIL`)
process.exit(fail === 0 ? 0 : 1)
