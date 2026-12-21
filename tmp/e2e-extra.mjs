import fs from 'node:fs'

const BASE = 'http://127.0.0.1:8000/api'
const PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
const PNG_SIG = 'data:image/png;base64,' + PNG_B64
const report = { tests: 0, passed: 0, failed: 0, failures: [], extra: {} }
const tokens = {}

function record(name, ok, detail = '') {
  report.tests++
  if (ok) report.passed++
  else { report.failed++; report.failures.push({ name, detail }); console.log(`FAIL  ${name} :: ${detail}`) }
  if (ok) console.log(`PASS  ${name}`)
}

async function api(method, path, { token, body, form = false } = {}) {
  const h = { Accept: 'application/json' }
  if (token) h.Authorization = `Bearer ${token}`
  let payload
  if (body !== undefined) {
    if (form) payload = body
    else { h['Content-Type'] = 'application/json'; payload = JSON.stringify(body) }
  }
  const res = await fetch(BASE + path, { method, headers: h, body: payload })
  const text = await res.text()
  let json = null
  try { json = JSON.parse(text) } catch {}
  return { status: res.status, json, text }
}

async function login(email) {
  const r = await api('POST', '/login', { body: { email, password: 'password' } })
  if (r.status !== 200) throw new Error(`login ${email} -> ${r.status} ${r.text.slice(0, 150)}`)
  tokens[email] = r.json.token
  return r.json
}

function expect(name, res, allowed) {
  const arr = Array.isArray(allowed) ? allowed : [allowed]
  const ok = arr.includes(res.status)
  record(name, ok, ok ? '' : `status=${res.status} body=${res.text.slice(0, 240)}`)
  return ok
}

function unwrap(r) { return r.json?.data ?? r.json }

async function main() {
  try {
    for (const e of ['admin@amh.ma', 'dv@amh.ma', 'Hassan@amh.ma', 'aziz@amh.ma', 'signature@amh.ma', 'rtc1@amh.ma']) {
      await login(e)
    }
    const admin = tokens['admin@amh.ma']
    const dv = tokens['dv@amh.ma']
    const hassan = tokens['Hassan@amh.ma']
    const aziz = tokens['aziz@amh.ma']
    const sig = tokens['signature@amh.ma']
    const rtc = tokens['rtc1@amh.ma']

    // Récupérer nos demandes de test (créées par le 1er script)
    const dList = await api('GET', '/demandes?limit=5&q=', { token: admin })
    expect('Extra: liste demandes', dList, 200)
    const findId = (kw) => {
      const rows = dList.json?.data || []
      const row = rows.find((x) => JSON.stringify(x).includes(kw))
      return row?.id || null
    }
    // IDs connus du scénario 1 (retrouvés par immatriculation)
    const immatIV = 'E2EIV' // préfixe
    // On charge directement les IDs 1123/1124/1125 créés au run précédent
    const dIV = 1123
    const dVP = 1124
    const dREJ = 1125
    const gIV = await api('GET', `/demandes/${dIV}`, { token: admin })
    expect('Extra: détail demande Inst+VAI 1123', gIV, 200)
    const detail = unwrap(gIV)
    const clientId = detail?.client?.id || detail?.client_id
    const vehiculeId = detail?.vehicule?.id || detail?.vehicule_id
    report.extra.clientId = clientId
    report.extra.vehiculeId = vehiculeId

    // Clients / véhicules
    const cShow = await api('GET', `/clients/${clientId}`, { token: dv })
    expect('Extra: fiche client du test', cShow, 200)
    const cUpd = await api('PUT', `/clients/${clientId}`, { token: dv, body: { telephone: '0611223344' } })
    expect('Extra: modification client (DV)', cUpd, [200])
    const vShow = await api('GET', `/vehicules/${vehiculeId}`, { token: admin })
    expect('Extra: fiche véhicule du test', vShow, 200)
    const vList = await api('GET', '/vehicules?proprietaire=' + encodeURIComponent(detail.client.nom), { token: dv })
    expect('Extra: véhicules par propriétaire', vList, 200)

    // Document photo client (upload + lecture + suppression)
    const fd = new FormData()
    fd.append('type_document', 'carte_grise_vehicule')
    fd.append('description', 'Test E2E')
    fd.append('file', new Blob([Buffer.from(PNG_B64, 'base64')], { type: 'image/png' }), 'test-e2e.png')
    const up = await api('POST', `/clients/${clientId}/photos-documents`, { token: dv, body: fd, form: true })
    expect('Extra: upload carte grise sur dossier client', up, [200, 201])
    const docId = up.json?.data?.id ?? up.json?.id
    if (docId) {
      const listDocs = await api('GET', `/clients/${clientId}/photos-documents`, { token: dv })
      expect('Extra: liste documents client', listDocs, 200)
      const fileDoc = await api('GET', `/photos-documents/${docId}/fichier`, { token: dv })
      expect('Extra: téléchargement fichier document', fileDoc, 200)
      const delDoc = await api('DELETE', `/photos-documents/${docId}`, { token: dv })
      expect('Extra: suppression document photo', delDoc, [200, 204])
    }

    // Verrou d'édition
    const lockGet = await api('GET', `/demandes/${dREJ}/verrou`, { token: admin })
    expect('Extra: état verrou', lockGet, 200)
    const lockAcq = await api('POST', `/demandes/${dREJ}/verrou`, { token: admin })
    expect('Extra: acquisition verrou', lockAcq, [200, 201, 423])
    const lockMe = await api('GET', `/demandes/${dREJ}/verrou`, { token: admin })
    record('Extra: verrou détenu par moi', lockMe.json?.locked_by_me === true, JSON.stringify(lockMe.json))
    const lockRel = await api('DELETE', `/demandes/${dREJ}/verrou`, { token: admin })
    expect('Extra: libération verrou', lockRel, 200)

    // Messagerie demande
    const messagables = await api('GET', `/demandes/${dIV}/messagables`, { token: admin })
    expect('Extra: utilisateurs messageables', messagables, 200)
    const dmIndex = await api('GET', `/demandes/${dIV}/demande-messages`, { token: admin })
    expect('Extra: liste messages demande', dmIndex, 200)
    const dmPost = await api('POST', `/demandes/${dIV}/demande-messages`, {
      token: admin, body: { destinataire_ids: [2], message: 'Message test E2E' },
    })
    expect('Extra: envoi message demande', dmPost, [200, 201])
    const dmRead = await api('POST', `/demandes/${dIV}/demande-messages/lu`, { token: dv })
    expect('Extra: marquer messages demande lus', dmRead, 200)
    const autoP = await api('GET', `/demandes/${dIV}/messenger/auto-participants`, { token: admin })
    expect('Extra: auto-participants messenger', autoP, 200)
    const defConv = await api('POST', `/demandes/${dIV}/messenger/default-conversation`, { token: admin })
    expect('Extra: conversation par défaut demande', defConv, [200, 201])
    const convId = defConv.json?.data?.id ?? defConv.json?.id

    // Conversations
    const convList = await api('GET', '/conversations', { token: admin })
    expect('Extra: liste conversations', convList, 200)
    const convNew = await api('POST', '/conversations', {
      token: admin, body: { demande_id: dIV, is_group: false, participant_ids: [2] },
    })
    expect('Extra: création conversation', convNew, [200, 201])
    const newConvId = convNew.json?.data?.id ?? convNew.json?.id
    if (newConvId) {
      const convMsg = await api('POST', `/conversations/${newConvId}/messages`, { token: admin, body: { message: 'Test E2E conv' } })
      expect('Extra: message dans conversation', convMsg, [200, 201])
      const convRead = await api('POST', `/conversations/${newConvId}/read`, { token: dv })
      expect('Extra: marquer conversation lue', convRead, 200)
      const convShow = await api('GET', `/conversations/${newConvId}`, { token: admin })
      expect('Extra: détail conversation', convShow, 200)
    }

    // Messagerie classique (messages)
    const msgUnread = await api('GET', '/messages/unread-count', { token: dv })
    expect('Extra: compteur messages non lus', msgUnread, 200)
    const msgList = await api('GET', `/messages?demande_id=${dIV}`, { token: dv })
    expect('Extra: liste messages (boîte)', msgList, 200)
    const msgPost = await api('POST', '/messages', {
      token: admin, body: { demande_id: dIV, destinataire_id: 2, type: 'question', sujet: 'Test E2E', contenu: 'Contenu test' },
    })
    expect('Extra: envoi message (boîte)', msgPost, [200, 201])
    const msgId = msgPost.json?.data?.id ?? msgPost.json?.id
    if (msgId) {
      const msgRead = await api('PATCH', `/messages/${msgId}/lu`, { token: dv })
      expect('Extra: marquer message lu', msgRead, 200)
    }

    // Notifications
    const notifPending = await api('GET', '/notifications/pending', { token: dv })
    expect('Extra: notifications en attente DV', notifPending, 200)
    const notifUnread = await api('GET', '/notifications/unread-count', { token: dv })
    expect('Extra: compteur notifications non lues DV', notifUnread, 200)

    // Re-signature client (décision conservée) sur demande rejetée 1125
    const reset = await api('POST', `/demandes/${dREJ}/signature-client/reset-signature-only`, { token: admin })
    expect('Extra: renvoi signature client (reset-signature-only)', reset, 200)
    const afterReset = await api('GET', `/demandes/${dREJ}`, { token: admin })
    record('Extra: statut brouillon après renvoi signature', unwrap(afterReset)?.statut === 'brouillon', `statut=${unwrap(afterReset)?.statut}`)
    const me = await api('GET', '/public-signature/me', { token: sig })
    expect('Extra: compte signature voit la demande à re-signer', me, 200)
    const sigShow = await api('GET', `/public-signature/demandes/${dREJ}`, { token: sig })
    expect('Extra: ouverture demande à re-signer', sigShow, 200)
    const sigDo = await api('POST', `/public-signature/demandes/${dREJ}`, {
      token: sig, body: { validation_accord: true, signature_data: PNG_SIG },
    })
    expect('Extra: re-signature client', sigDo, 200)
    const restored = await api('GET', `/demandes/${dREJ}`, { token: admin })
    record('Extra: statut rejetee restauré après re-signature', unwrap(restored)?.statut === 'rejetee', `statut=${unwrap(restored)?.statut}`)

    // Cycle affectation : création -> affectation -> annulation -> réaffectation -> déclinaison -> réaffectation
    const stamp = Date.now().toString().slice(-6)
    const meta = {
      client: { nom: `CLIENT E2E AFF ${stamp}`, cin: `CINA${stamp}`, adresse: 'RAS', telephone: '0600000000' },
      vehicule: { marque: 'DAF', date_mec: '2022-02-11', proprietaire: `CLIENT E2E AFF ${stamp}`, type_vehicule: 'RAS', numero_chassis: `CHA${stamp}`, immatriculation: `E2EA${stamp}` },
      chronotachygraphe: { marque: 'KIENZLE', type: '1324', numero_serie: `SERA${stamp}`, annee_fabrication: 2018, v_max: 125, numero_homologation: 'MA1014/2.86.20' },
      prestation: 'VP', prestation_codes: ['vp'], exigences_client: 'RAS',
      etude_faisabilite: { file_attente: false, mode_paiement: 'Espèce', modalites_paiement: 'Comptant', ressources_disponibles: true },
      conditions_contractuelles: { procedure_appliquee: 'VP', transmission_rapport: false },
      conflit_interet: false, validation_accord: true, refus_commentaire: '', commentaire_validation: '',
      client_signature_data: PNG_SIG, client_signature_status: 'signee', date_demande: new Date().toISOString().slice(0, 10),
    }
    const cr = await api('POST', '/demandes/creation-transactionnelle', {
      token: dv,
      body: {
        type_demande_id: 3, date_demande: new Date().toISOString().slice(0, 10), wizard_metadata: meta,
        client: meta.client, vehicule: meta.vehicule,
        chronotachygraphe: { marque: 'KIENZLE', type_modele: '1324', numero_serie: meta.chronotachygraphe.numero_serie, annee_fabrication: 2018, v_max: 125, numero_homologation: 'MA1014/2.86.20' },
      },
    })
    expect('Extra: création demande cycle affectation', cr, [200, 201])
    const affId = unwrap(cr)?.id
    report.extra.affId = affId
    if (affId) {
      const fin = await api('PATCH', `/demandes/${affId}`, { token: dv, body: { finaliser_creation: true, assigned_to: 8 } })
      expect('Extra: affectation initiale vérificateur', fin, 200)
      const ann = await api('POST', `/demandes/${affId}/annuler-affectation`, { token: dv, body: { motif: 'Test E2E' } })
      expect('Extra: annulation affectation (DV)', ann, 200)
      record('Extra: statut en_attente_affectation après annulation', unwrap(ann)?.statut === 'en_attente_affectation', `statut=${unwrap(ann)?.statut}`)
      const re = await api('POST', `/demandes/${affId}/assigner`, { token: dv, body: { assigned_to: 4 } })
      expect('Extra: réaffectation à Hassan', re, 200)
      const dec = await api('POST', `/demandes/${affId}/decliner-affectation`, { token: hassan, body: { motif: 'Test déclinaison E2E' } })
      expect('Extra: déclinaison affectation (Hassan)', dec, [200])
      record('Extra: signalement ADV après déclinaison', !!unwrap(dec)?.a_signalement_reaffectation, `signalement=${unwrap(dec)?.a_signalement_reaffectation}`)
      const re2 = await api('POST', `/demandes/${affId}/assigner`, { token: admin, body: { assigned_to: 8 } })
      expect('Extra: réaffectation à aziz après déclinaison', re2, 200)
      record('Extra: statut en_cours après réaffectation', unwrap(re2)?.statut === 'en_cours', `statut=${unwrap(re2)?.statut}`)
    }

    // Historique demandes (super admin only) : vérifié via rôle admin doit être 403
    const hist = await api('GET', '/demandes-historique', { token: admin })
    record('Extra: historique demandes refusé à admin (super admin only)', hist.status === 403, `status=${hist.status}`)
  } catch (e) {
    record('Erreur inattendue script extra', false, String(e.stack || e))
  } finally {
    fs.writeFileSync('tmp/e2e-extra-report.json', JSON.stringify(report, null, 2))
    console.log('\n===== RÉSUMÉ EXTRA =====')
    console.log(`Tests: ${report.tests} | OK: ${report.passed} | ÉCHECS: ${report.failed}`)
    for (const f of report.failures) console.log(` - ${f.name} :: ${f.detail}`)
  }
}

main()
