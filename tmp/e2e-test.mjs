import fs from 'node:fs'

const BASE = 'http://127.0.0.1:8000/api'
const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
const STAMP = Date.now().toString().slice(-8)

const results = []
const report = { tests: 0, passed: 0, failed: 0, failures: [], scenarios: {}, roleMatrix: {} }
const tokens = {}

function record(name, ok, detail = '') {
  results.push({ name, ok, detail })
  report.tests++
  if (ok) report.passed++
  else {
    report.failed++
    report.failures.push({ name, detail })
    console.log(`FAIL  ${name} :: ${detail}`)
  }
  if (ok) console.log(`PASS  ${name}`)
}

async function api(method, path, { token, body, form = false, headers = {} } = {}) {
  const h = { Accept: 'application/json', ...headers }
  if (token) h.Authorization = `Bearer ${token}`
  let payload
  if (body !== undefined) {
    if (form) {
      payload = body
    } else {
      h['Content-Type'] = 'application/json'
      payload = JSON.stringify(body)
    }
  }
  const res = await fetch(BASE + path, { method, headers: h, body: payload })
  const text = await res.text()
  let json = null
  try { json = JSON.parse(text) } catch { /* not json */ }
  return { status: res.status, json, text, headers: res.headers }
}

async function login(email, password = 'password') {
  const r = await api('POST', '/login', { body: { email, password } })
  if (r.status !== 200) throw new Error(`login ${email} -> ${r.status} ${r.text.slice(0, 200)}`)
  tokens[email] = r.json.token
  return r.json
}

function expectStatus(name, res, allowed) {
  const arr = Array.isArray(allowed) ? allowed : [allowed]
  const ok = arr.includes(res.status)
  let detail = ''
  if (!ok) detail = `status=${res.status} body=${res.text.slice(0, 240)}`
  record(name, ok, detail)
  return ok
}

function unwrap(r) { return r.json?.data ?? r.json }

async function getDemande(token, id) {
  const r = await api('GET', `/demandes/${id}`, { token })
  if (r.status !== 200) throw new Error(`GET demande ${id} -> ${r.status} ${r.text.slice(0, 200)}`)
  return unwrap(r)
}

function pickIv(demande, type) {
  const list = (demande.interventions || []).filter((i) => i.type_intervention === type)
  list.sort((a, b) => (b.phase || 0) - (a.phase || 0) || (b.id || 0) - (a.id || 0))
  return list[0]
}

const ACTIVITY_TESTS = [
  { test_type: 'Vitesse max', vitesse_cible: 125, point_test: '125', vitesse: 125, valeur_mesuree: 125, conforme: true },
  { test_type: 'Conduite', vitesse_cible: 125, point_test: '0', vitesse: 0, valeur_mesuree: 0, conforme: true },
  { test_type: 'Conduite', vitesse_cible: 125, point_test: '40', vitesse: 40, valeur_mesuree: 40, conforme: true },
  { test_type: 'Conduite', vitesse_cible: 125, point_test: '70', vitesse: 70, valeur_mesuree: 70, conforme: true },
  { test_type: 'Conduite', vitesse_cible: 125, point_test: '100', vitesse: 100, valeur_mesuree: 100, conforme: true },
  { test_type: 'Arrêt', vitesse_cible: 125, point_test: '0', vitesse: 0, valeur_mesuree: 0, conforme: true },
]

function installateurPayload() {
  return {
    conditions_prealable: { marque_pneu: 'Michelin', reference_pneu: '315/70R22,5' },
    controle_disque: {
      kilometrage_avant: 510000, kilometrage_apres: 510012, distance_parcourue: 510000,
      horloge_valeur: 0.5, horloge_conforme: true, distance_valeur: 12, distance_conforme: true,
      tests_activite: [{ test_type: 'Vitesse max', point_test: '125', vitesse: 125, valeur_mesuree: 125, conforme: true }],
    },
    essais_metrologique: {
      l_moyen_mm: 3162, w1: 9612, w2: 9610, w3: 9611, w_moyen: 9611,
      w_ins: 9611, w_cor: 9611, k_ins: 9609, k_cor: 9609,
    },
    plombages_controle: {
      plombage_tachygraphe: true, plombage_capteur: true, plombage_connexions: true,
      plaque_installation_presente: true, plaque_installation_plombee: true,
    },
    metadata_vai: {
      conflit_interet: false, horloge_ecart: 0.5,
      controle_disque_horloge_ecart: 0.5, controle_disque_distance_ecart: 0,
      installation_l_mm: 3162,
    },
  }
}

function verifierPayload(questions, { vp = false } = {}) {
  const usure = [3, 3, 3, 3, 3, 3, 3, 3]
  return {
    temperature_controle: 22,
    conditions_prealable: {
      vehicule_a_vide: true, vehicule_en_bon_etat: true,
      pression_ag: 8, pression_ad: 8, pression_arg: 8, pression_ard: 8,
      ptac_kg: 19000, usure_ag: 3, usure_ad: 3, usure_arg: 3, usure_ard: 3,
      usure_pneus: { g: usure, d: usure },
      marque_pneu: 'Michelin', reference_pneu: '315/70R22,5',
    },
    controle_disque: {
      kilometrage_avant: 510000, kilometrage_apres: 510020, distance_parcourue: 510000,
      horloge_valeur: 0.5, horloge_conforme: true, distance_valeur: 20, distance_conforme: true,
      tests_activite: ACTIVITY_TESTS,
    },
    essais_metrologique: vp
      ? { l_moyen_mm: 4600, w_moyen: 5050, w_ins: 5050, w_cor: 5050, k_ins: 5050, k_cor: 5050, compatible_etalonnage: true }
      : {
          l_ins_mm: 3162, l_cor_mm: 3162, l_moyen_mm: 3162,
          w1: 9612, w2: 9610, w3: 9611, w_moyen: 9611, w_ins: 9611, w_cor: 9611,
          k_ins: 9609, k_cor: 9609, compatible_etalonnage: true,
        },
    test_1000m: {
      vitesse_banc_kmh: 50, vitesse_chrono_kmh: 50, ecart_vitesse_kmh: 0,
      distance_banc_m: 40, distance_chrono_m: 40, ecart_distance_pct: 0, conforme: true,
    },
    reponses_questions: questions.map((q) => ({ question_id: q.id, reponse_ok_nok: true })),
    metadata_vai: {
      conflit_interet: false, depose_echange_standard: true, voltage: '12V',
      equipements_codes: ['AMH:001', 'AMH:002'], inspection_sous_accreditation: true,
      horloge_ecart: 0, distance_ecart: 0, metrologie_l: vp ? 4600 : 3162,
      controle_disque_horloge_ecart: 0, controle_disque_distance_ecart: 0,
      installation_l_mm: 3162,
    },
  }
}

function wizardMeta({ clientNom, immat, chassis, chronoSerie, prestation, codes, signature = null, accord = true }) {
  return {
    client: { nom: clientNom, cin: `CIN${STAMP}`, adresse: 'RAS', telephone: '0600000000' },
    vehicule: {
      marque: 'DAF', date_mec: '2022-02-11', proprietaire: clientNom,
      type_vehicule: 'RAS', numero_chassis: chassis, immatriculation: immat,
    },
    chronotachygraphe: {
      marque: 'KIENZLE', type: '1324', numero_serie: chronoSerie,
      annee_fabrication: 2018, v_max: 125, numero_homologation: 'MA1014/2.86.20',
    },
    prestation, prestation_codes: codes,
    exigences_client: 'RAS',
    etude_faisabilite: { file_attente: false, mode_paiement: 'Espèce', modalites_paiement: 'Comptant', ressources_disponibles: true },
    conditions_contractuelles: { procedure_appliquee: prestation, transmission_rapport: false },
    conflit_interet: false,
    validation_accord: accord,
    refus_commentaire: accord ? '' : 'Test refus',
    commentaire_validation: '',
    client_signature_data: signature,
    client_signature_status: signature ? 'signee' : 'a_signer',
    date_demande: new Date().toISOString().slice(0, 10),
  }
}

async function createDemande(token, { typeId, clientNom, immat, chassis, chronoSerie, prestation, codes, forSignatureOnly, withSignature }) {
  const meta = wizardMeta({
    clientNom, immat, chassis, chronoSerie, prestation, codes,
    signature: withSignature ? PNG : null,
  })
  const body = {
    type_demande_id: typeId,
    date_demande: new Date().toISOString().slice(0, 10),
    for_signature_only: !!forSignatureOnly,
    wizard_metadata: meta,
    client: meta.client,
    vehicule: meta.vehicule,
    chronotachygraphe: {
      marque: meta.chronotachygraphe.marque,
      type_modele: meta.chronotachygraphe.type,
      numero_serie: meta.chronotachygraphe.numero_serie,
      annee_fabrication: meta.chronotachygraphe.annee_fabrication,
      v_max: meta.chronotachygraphe.v_max,
      numero_homologation: meta.chronotachygraphe.numero_homologation,
    },
  }
  const r = await api('POST', '/demandes/creation-transactionnelle', { token, body })
  return { r, demande: r.status < 300 ? unwrap(r) : null }
}

async function rtcAuditSteps(token, demandeId, verifIvId) {
  // RTC questions (categorie RTC)
  const qr = await api('GET', '/questions?categorie=RTC&actif=1', { token })
  expectStatus('RTC: charger questions RTC', qr, 200)
  const rtcQ = Array.isArray(qr.json) ? qr.json : (qr.json?.data || [])
  const putR = await api('PUT', `/interventions/${verifIvId}`, {
    token,
    body: { reponses_questions: rtcQ.map((q) => ({ question_id: q.id, reponse_ok_nok: true })) },
  })
  expectStatus('RTC: enregistrer réponses questions RTC', putR, 200)

  const steps = ['creation', 'vehicule', 'chronotachygraphe', 'traitement_verificateur', 'questions_rtc', 'photos_vehicule']
  let last = null
  for (const s of steps) {
    last = await api('POST', `/demandes/${demandeId}/validations`, {
      token,
      body: { type_validation: `rts_step_${s}_ok`, commentaire: `Test E2E étape ${s}` },
    })
    expectStatus(`RTC: valider étape ${s}`, last, [200, 201])
  }
  return last
}

async function testDocuments(token, demandeId, label, endpoints) {
  for (const ep of endpoints) {
    const r = await api('GET', ep.replace('{id}', String(demandeId)), { token })
    expectStatus(`${label}: document ${ep.split('/').pop()}`, r, 200)
  }
}

async function scenarioInstallationVai() {
  const sc = { steps: [] }
  const admin = tokens['admin@amh.ma']
  const dv = tokens['dv@amh.ma']
  const inst = tokens['Ahmed@amh.ma']
  const verif = tokens['aziz@amh.ma']
  const rtc = tokens['rtc1@amh.ma']

  // Create (DV)
  const clientNom = `CLIENT E2E IV ${STAMP}`
  const immat = `E2EIV${STAMP}`
  const { r, demande } = await createDemande(dv, {
    typeId: 2, clientNom, immat, chassis: `CHIV${STAMP}`, chronoSerie: `SERIV${STAMP}`,
    prestation: 'Installation + VAI', codes: ['installation', 'vai'], withSignature: true,
  })
  expectStatus('Inst+VAI: création transactionnelle (DV)', r, [200, 201])
  if (!demande) return sc
  const id = demande.id
  sc.demandeId = id
  record('Inst+VAI: statut initial brouillon', demande.statut === 'brouillon', `statut=${demande.statut}`)
  record('Inst+VAI: signature client enregistrée à la création', demande.wizard_metadata?.client_signature_status === 'signee', `status=${demande.wizard_metadata?.client_signature_status}`)

  // Finalisation étape 7 + affectation installateur
  const fin = await api('PATCH', `/demandes/${id}`, { token: dv, body: { finaliser_creation: true, assigned_to: 3 } })
  expectStatus('Inst+VAI: finalisation étape 7 + affectation installateur', fin, 200)
  const dFin = unwrap(fin)
  record('Inst+VAI: statut en_cours après affectation installateur', dFin?.statut === 'en_cours', `statut=${dFin?.statut}`)

  // Notification installateur
  const nInst = await api('GET', '/notifications/pending', { token: inst })
  expectStatus('Inst+VAI: notifications installateur', nInst, 200)
  const hasInstNotif = JSON.stringify(nInst.json || {}).includes(String(id))
  record('Inst+VAI: installateur reçoit une notification', hasInstNotif, 'notification absente')

  // Installateur
  let d = await getDemande(inst, id)
  const ivInst = pickIv(d, 'installation')
  record('Inst+VAI: intervention installation présente', !!ivInst, 'aucune intervention installation')
  record('Inst+VAI: intervention installation affectée à installateur', ivInst?.technicien_id === 3, `technicien=${ivInst?.technicien_id}`)
  record('Inst+VAI: intervention VAI présente', !!pickIv(d, 'vai'), 'aucune intervention vai')

  const getIv = await api('GET', `/interventions/${ivInst.id}`, { token: inst })
  expectStatus('Inst+VAI: installateur ouvre son intervention', getIv, 200)
  const putInst = await api('PUT', `/interventions/${ivInst.id}`, { token: inst, body: installateurPayload() })
  expectStatus('Inst+VAI: installateur enregistre ses données', putInst, 200)
  const termInst = await api('POST', `/interventions/${ivInst.id}/terminer`, { token: inst })
  expectStatus('Inst+VAI: installateur termine', termInst, 200)
  record('Inst+VAI: statut terminee_technicien après installateur', termInst.json?.statut === 'terminee_technicien', `statut=${termInst.json?.statut}`)

  // DV assigne verificateur
  const assignV = await api('POST', `/demandes/${id}/assigner`, { token: dv, body: { assigned_to: 8 } })
  expectStatus('Inst+VAI: DV affecte le vérificateur', assignV, 200)
  record('Inst+VAI: reprise en_cours après affectation vérificateur', unwrap(assignV)?.statut === 'en_cours', `statut=${unwrap(assignV)?.statut}`)
  const nVerif = await api('GET', '/notifications/pending', { token: verif })
  record('Inst+VAI: vérificateur reçoit une notification', JSON.stringify(nVerif.json || {}).includes(String(id)), 'notification absente')

  // Verificateur
  d = await getDemande(verif, id)
  const ivVai = pickIv(d, 'vai')
  record('Inst+VAI: intervention VAI affectée au vérificateur', ivVai?.technicien_id === 8, `technicien=${ivVai?.technicien_id}`)
  const qVaiRes = await api('GET', '/questions?categorie=VAI&actif=1', { token: verif })
  expectStatus('Inst+VAI: vérificateur charge les questions VAI', qVaiRes, 200)
  const qVai = Array.isArray(qVaiRes.json) ? qVaiRes.json : (qVaiRes.json?.data || [])
  const putVai = await api('PUT', `/interventions/${ivVai.id}`, { token: verif, body: verifierPayload(qVai, { vp: false }) })
  expectStatus('Inst+VAI: vérificateur enregistre ses données', putVai, 200)
  const termVai = await api('POST', `/interventions/${ivVai.id}/terminer`, { token: verif })
  expectStatus('Inst+VAI: vérificateur termine', termVai, 200)
  record('Inst+VAI: statut terminee_technicien après vérificateur', termVai.json?.statut === 'terminee_technicien', `statut=${termVai.json?.statut}`)

  // DV soumet RTC
  const sub = await api('POST', `/demandes/${id}/soumettre-rts`, { token: dv })
  expectStatus('Inst+VAI: DV soumet au RTC', sub, 200)
  record('Inst+VAI: statut en_attente_validation_rts', unwrap(sub)?.statut === 'en_attente_validation_rts', `statut=${unwrap(sub)?.statut}`)
  const nRtc = await api('GET', '/notifications/pending', { token: rtc })
  record('Inst+VAI: RTC reçoit une notification', JSON.stringify(nRtc.json || {}).includes(String(id)), 'notification absente')

  // RTC audit
  const last = await rtcAuditSteps(rtc, id, ivVai.id)
  const statutMeta = last?.json?.meta?.demande_statut
  const dAfter = await getDemande(admin, id)
  record('Inst+VAI: demande validée par audit RTC', dAfter.statut === 'validee', `statut=${dAfter.statut} meta=${statutMeta}`)

  // Documents
  await testDocuments(admin, id, 'Inst+VAI', [
    '/demandes/{id}/ordre-service',
    '/demandes/{id}/ordre-service/pdf',
    '/demandes/{id}/rapport-verification',
    '/demandes/{id}/rapport-verification/pdf',
    '/demandes/{id}/fiche-installation',
    '/demandes/{id}/fiche-installation/pdf',
    '/demandes/{id}/fiche-intervention-vai',
    '/demandes/{id}/fiche-intervention-vai/pdf',
    '/demandes/{id}/certificat-installation',
    '/demandes/{id}/certificat-installation/pdf',
    '/demandes/{id}/plaquette-controle-vp/html',
    '/demandes/{id}/plaquette-installation/html',
  ])

  // Liste / recherche / détail
  const list = await api('GET', `/demandes?q=${encodeURIComponent(immat)}`, { token: admin })
  expectStatus('Inst+VAI: recherche dans la liste des demandes', list, 200)
  const search = await api('GET', `/search?q=${encodeURIComponent(immat)}`, { token: admin })
  expectStatus('Inst+VAI: recherche globale (Ctrl+K)', search, 200)
  sc.ok = dAfter.statut === 'validee'
  return sc
}

async function scenarioVpWithTablet() {
  const sc = {}
  const dv = tokens['dv@amh.ma']
  const admin = tokens['admin@amh.ma']
  const sig = tokens['signature@amh.ma']
  const verif = tokens['aziz@amh.ma']
  const rtc = tokens['rtc1@amh.ma']

  const clientNom = `CLIENT E2E VP ${STAMP}`
  const immat = `E2EVP${STAMP}`
  const { r, demande } = await createDemande(dv, {
    typeId: 3, clientNom, immat, chassis: `CHVP${STAMP}`, chronoSerie: `SERVP${STAMP}`,
    prestation: 'VP', codes: ['vp'], forSignatureOnly: true,
  })
  expectStatus('VP: création pour signature tablette (DV)', r, [200, 201])
  if (!demande) return sc
  const id = demande.id
  sc.demandeId = id
  record('VP: statut brouillon en attente signature', demande.statut === 'brouillon', `statut=${demande.statut}`)

  // Signature client (compte tablette)
  const me = await api('GET', '/public-signature/me', { token: sig })
  expectStatus('VP: compte signature charge la file', me, 200)
  record('VP: demande visible dans la file signature', me.json?.pending_demande_id === id, `pending=${me.json?.pending_demande_id} attendu=${id}`)
  const sigShow = await api('GET', `/public-signature/demandes/${id}`, { token: sig })
  expectStatus('VP: compte signature ouvre la demande', sigShow, 200)
  const sigPost = await api('POST', `/public-signature/demandes/${id}`, {
    token: sig,
    body: { validation_accord: true, commentaire_validation: 'Signature test E2E', signature_data: PNG },
  })
  expectStatus('VP: client signe (acceptation) sur tablette', sigPost, 200)
  record('VP: signature status signee', sigPost.json?.signature_status === 'signee', `status=${sigPost.json?.signature_status}`)

  // DV finalise et affecte le verificateur
  const fin = await api('PATCH', `/demandes/${id}`, { token: dv, body: { finaliser_creation: true, assigned_to: 8 } })
  expectStatus('VP: DV finalise et affecte le vérificateur', fin, 200)

  // Verificateur
  let d = await getDemande(verif, id)
  const ivVp = pickIv(d, 'vp')
  record('VP: intervention VP présente et affectée', !!ivVp && ivVp.technicien_id === 8, `tech=${ivVp?.technicien_id}`)
  const qVpRes = await api('GET', '/questions?categorie=VP&actif=1', { token: verif })
  expectStatus('VP: vérificateur charge les questions VP', qVpRes, 200)
  const qVp = Array.isArray(qVpRes.json) ? qVpRes.json : (qVpRes.json?.data || [])
  const putVp = await api('PUT', `/interventions/${ivVp.id}`, { token: verif, body: verifierPayload(qVp, { vp: true }) })
  expectStatus('VP: vérificateur enregistre ses données', putVp, 200)
  const termVp = await api('POST', `/interventions/${ivVp.id}/terminer`, { token: verif })
  expectStatus('VP: vérificateur termine', termVp, 200)
  record('VP: statut terminee_technicien après vérificateur', termVp.json?.statut === 'terminee_technicien', `statut=${termVp.json?.statut}`)

  // DV soumet RTC
  const sub = await api('POST', `/demandes/${id}/soumettre-rts`, { token: dv })
  expectStatus('VP: DV soumet au RTC', sub, 200)
  const nRtc = await api('GET', '/notifications/pending', { token: rtc })
  record('VP: RTC reçoit une notification', JSON.stringify(nRtc.json || {}).includes(String(id)), 'notification absente')

  // RTC audit
  await rtcAuditSteps(rtc, id, ivVp.id)
  const dAfter = await getDemande(admin, id)
  record('VP: demande validée par audit RTC', dAfter.statut === 'validee', `statut=${dAfter.statut}`)

  await testDocuments(admin, id, 'VP', [
    '/demandes/{id}/ordre-service',
    '/demandes/{id}/rapport-verification',
    '/demandes/{id}/rapport-verification/pdf',
    '/demandes/{id}/fiche-intervention-vp',
    '/demandes/{id}/fiche-intervention-vp/pdf',
    '/demandes/{id}/certificat-verification-periodique',
    '/demandes/{id}/certificat-verification-periodique/pdf',
    '/demandes/{id}/plaquette-controle-vp/html',
  ])
  sc.ok = dAfter.statut === 'validee'
  return sc
}

async function scenarioRejection() {
  const sc = {}
  const dv = tokens['dv@amh.ma']
  const admin = tokens['admin@amh.ma']
  const verif = tokens['aziz@amh.ma']
  const rtc = tokens['rtc1@amh.ma']
  const { r, demande } = await createDemande(dv, {
    typeId: 3, clientNom: `CLIENT E2E REJ ${STAMP}`, immat: `E2ERJ${STAMP}`,
    chassis: `CHRJ${STAMP}`, chronoSerie: `SERRJ${STAMP}`, prestation: 'VP', codes: ['vp'], withSignature: true,
  })
  expectStatus('Rejet: création demande VP (DV)', r, [200, 201])
  if (!demande) return sc
  const id = demande.id
  sc.demandeId = id
  const fin = await api('PATCH', `/demandes/${id}`, { token: dv, body: { finaliser_creation: true, assigned_to: 8 } })
  expectStatus('Rejet: finalisation + affectation vérificateur', fin, 200)
  const d = await getDemande(verif, id)
  const ivVp = pickIv(d, 'vp')
  const qr = await api('GET', '/questions?categorie=VP&actif=1', { token: verif })
  const qVp = Array.isArray(qr.json) ? qr.json : (qr.json?.data || [])
  const put = await api('PUT', `/interventions/${ivVp.id}`, { token: verif, body: verifierPayload(qVp, { vp: true }) })
  expectStatus('Rejet: vérificateur enregistre', put, 200)
  const term = await api('POST', `/interventions/${ivVp.id}/terminer`, { token: verif })
  expectStatus('Rejet: vérificateur termine', term, 200)
  const sub = await api('POST', `/demandes/${id}/soumettre-rts`, { token: dv })
  expectStatus('Rejet: soumission RTC', sub, 200)
  const rej = await api('POST', `/demandes/${id}/rejeter`, {
    token: rtc, body: { description: 'Rejet test E2E', peut_etre_ressoumis: false },
  })
  expectStatus('Rejet: RTC rejette la demande', rej, 200)
  const dAfter = await getDemande(admin, id)
  record('Rejet: statut rejetee + catégorie non_conforme', dAfter.statut === 'rejetee' && dAfter.rejet_categorie === 'non_conforme', `statut=${dAfter.statut} cat=${dAfter.rejet_categorie}`)
  sc.ok = dAfter.statut === 'rejetee'
  return sc
}

async function roleMatrix() {
  const accounts = [
    ['admin@amh.ma', 'admin'],
    ['dv@amh.ma', 'dv'],
    ['Ahmed@amh.ma', 'installateur'],
    ['aziz@amh.ma', 'verificateur'],
    ['rtc1@amh.ma', 'rts'],
    ['s-rtc@amh.ma', 'sous_rts'],
    ['signature@amh.ma', 'signature_client'],
  ]
  // re-login all to get fresh tokens (role matrix runs after scenarios, tokens may still be valid; login again is fine)
  for (const [email, role] of accounts) {
    try {
      if (!tokens[email]) await login(email)
    } catch (e) {
      record(`Rôle ${role}: connexion`, false, String(e.message))
    }
    const t = tokens[email]
    if (!t) continue
    report.roleMatrix[role] = {}
    const probe = async (label, method, path, body, allowed) => {
      const r = await api(method, path, { token: t, body })
      expectStatus(`Rôle ${role}: ${label}`, r, allowed)
      report.roleMatrix[role][label] = r.status
      return r
    }
    await probe('GET /user', 'GET', '/user', undefined, 200)
    await probe('GET /demandes', 'GET', '/demandes', undefined, [200, 403])
    await probe('GET /dashboard/alerts', 'GET', '/dashboard/alerts', undefined, [200, 403])
    await probe('GET /notifications/pending', 'GET', '/notifications/pending', undefined, [200, 403])
    await probe('GET /clients (1)', 'GET', '/clients?limit=1', undefined, [200, 403])
    await probe('GET /search', 'GET', '/search?q=TEST', undefined, [200, 403])
    await probe('GET /questions', 'GET', '/questions', undefined, [200, 403])
    await probe('GET /app-settings/terrain', 'GET', '/app-settings/terrain', undefined, [200, 403])
    await probe('GET /statistiques/dv', 'GET', '/statistiques/dv', undefined, [200, 403])
    await probe('GET /statistiques/admin', 'GET', '/statistiques/admin', undefined, [200, 403])
    await probe('GET /statistiques/rts', 'GET', '/statistiques/rts', undefined, [200, 403])
    await probe('GET /statistiques/technicien', 'GET', '/statistiques/technicien', undefined, [200, 403])
    await probe('GET /utilisateurs', 'GET', '/utilisateurs', undefined, [200, 403])
    // Contact: 422 = accès autorisé (validation), 403 = bloqué
    const contactAllowed = !['installateur', 'verificateur', 'signature_client'].includes(role)
    await probe('POST /contact (charge invalide)', 'POST', '/contact', { type: 'x' }, contactAllowed ? 422 : 403)
    if (role === 'super_admin') {
      await probe('GET /super-admin/license', 'GET', '/super-admin/license', undefined, [200, 403])
      await probe('GET /super-admin/centre-configuration', 'GET', '/super-admin/centre-configuration', undefined, [200, 403])
      await probe('GET /super-admin/questions', 'GET', '/super-admin/questions', undefined, [200, 403])
      const bs = await api('GET', '/super-admin/backup-settings', { token: t })
      report.roleMatrix[role]['GET /super-admin/backup-settings'] = bs.status
      record('Rôle super_admin: GET /super-admin/backup-settings', bs.status === 200, `status=${bs.status} body=${bs.text.slice(0, 200)}`)
    }
    if (role === 'signature_client') {
      await probe('GET /public-signature/me', 'GET', '/public-signature/me', undefined, 200)
    }
    if (role === 'installateur' || role === 'verificateur') {
      await probe('GET /demandes-traitees (scope)', 'GET', '/demandes?scope=technicien_traitees', undefined, [200, 403])
    }
    if (role === 'admin' || role === 'dv' || role === 'rts' || role === 'sous_rts') {
      const exp = await api('GET', '/demandes/export/excel', { token: t })
      report.roleMatrix[role]['GET /demandes/export/excel'] = exp.status
      record(`Rôle ${role}: export Excel des demandes`, exp.status === 200, `status=${exp.status}`)
    }
  }
}

async function main() {
  try {
    const h = await api('GET', '/health')
    expectStatus('Santé API /health', h, 200)

    // Logins de base
    const loginUsers = ['admin@amh.ma', 'dv@amh.ma', 'Ahmed@amh.ma', 'aziz@amh.ma', 'rtc1@amh.ma', 's-rtc@amh.ma', 'signature@amh.ma']
    for (const email of loginUsers) {
      try {
        const u = await login(email)
        record(`Connexion ${u.user.role} (${email})`, !!u.token, '')
      } catch (e) {
        record(`Connexion ${email}`, false, String(e.message))
      }
    }

    // Scénarios métier
    report.scenarios.installationVai = await scenarioInstallationVai()
    report.scenarios.vpTablet = await scenarioVpWithTablet()
    report.scenarios.rejetRtc = await scenarioRejection()

    // Matrice des rôles
    await roleMatrix()

    // Logout test (admin)
    const lo = await api('POST', '/logout', { token: tokens['admin@amh.ma'] })
    expectStatus('Déconnexion admin', lo, 200)
    const afterLogo = await api('GET', '/user', { token: tokens['admin@amh.ma'] })
    expectStatus('Token invalidé après déconnexion', afterLogo, 401)
  } catch (e) {
    record('Erreur inattendue du script', false, String(e.stack || e))
  } finally {
    fs.writeFileSync('tmp/e2e-report.json', JSON.stringify(report, null, 2))
    console.log('\n===== RÉSUMÉ =====')
    console.log(`Tests: ${report.tests} | OK: ${report.passed} | ÉCHECS: ${report.failed}`)
    if (report.failures.length) {
      console.log('Échecs:')
      for (const f of report.failures) console.log(` - ${f.name} :: ${f.detail}`)
    }
  }
}

main()
