<template>
  <div id="fiche-installation-print-root" class="fi-root">
    <div v-if="loading" class="flex flex-center q-pa-lg">
      <q-spinner color="primary" size="40px" />
    </div>

    <div v-else-if="p" class="fi-sheet">
      <table class="fi-border fi-header-grid" aria-hidden="true">
        <tbody>
          <tr>
            <td class="fi-header-logo">
              <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" class="fi-header-logo-img" />
            </td>
            <td class="fi-header-center">
              <div class="fi-header-smq">SYSTÈME DE MANAGEMENT DE LA QUALITÉ</div>
              <div class="fi-header-agrement">{{ p.document?.agrement }}</div>
              <div class="fi-header-title">FICHE D'INSTALLATION</div>
            </td>
            <td class="fi-header-meta">
              <table class="fi-meta-inner">
                <tbody>
                  <tr>
                    <th>Référence</th>
                    <td>{{ p.document?.reference || 'EN-VER-14' }}</td>
                  </tr>
                  <tr>
                    <th>Version</th>
                    <td>{{ p.document?.version || '02' }}</td>
                  </tr>
                  <tr>
                    <th>Page</th>
                    <td>{{ p.document?.page || 'Page 1 sur 1' }}</td>
                  </tr>
                </tbody>
              </table>
            </td>
          </tr>
        </tbody>
      </table>

      <table class="fi-border fi-meta-block" aria-label="Entête administratif">
        <tbody>
          <tr>
            <th class="fi-th-top">Ordre de service N°</th>
            <td class="fi-td-top">{{ p.entete?.numero_ordre_service || '—' }}</td>
            <th class="fi-th-top">Intervenant</th>
            <td class="fi-td-top">{{ p.entete?.intervenant || '—' }}</td>
          </tr>
          <tr>
            <td colspan="4" class="fi-td-conflict">
              <span class="fi-nowrap">Présence de conflit d'intérêt :</span>
              <span class="fi-mono fi-ml">
                {{ mConflit.oui }} OUI / {{ mConflit.non }} NON
              </span>
            </td>
          </tr>
        </tbody>
      </table>

      <div class="fi-section-title">IDENTIFICATION VÉHICULE</div>
      <table class="fi-border fi-grid-4" aria-label="Véhicule">
        <tbody>
          <tr>
            <th class="fi-th-cell">MARQUE</th>
            <td class="fi-td-cell">{{ p.vehicule?.marque }}</td>
            <th class="fi-th-cell">DATE DE MEC</th>
            <td class="fi-td-cell">{{ formatDateFr(p.vehicule?.date_mec) }}</td>
          </tr>
          <tr>
            <th class="fi-th-cell">TYPE</th>
            <td class="fi-td-cell">{{ p.vehicule?.type }}</td>
            <th class="fi-th-cell">N° CHASSIS</th>
            <td class="fi-td-cell">{{ p.vehicule?.numero_chassis }}</td>
          </tr>
          <tr>
            <th class="fi-th-cell">IMMATRICULATION</th>
            <td class="fi-td-cell">{{ p.vehicule?.immatriculation }}</td>
            <th class="fi-th-cell">KILOMÉTRAGE</th>
            <td class="fi-td-cell">{{ fmtKmPlain(p.vehicule?.kilometrage) }}</td>
          </tr>
        </tbody>
      </table>

      <div class="fi-section-title">IDENTIFICATION CHRONOTACHYGRAPHE</div>
      <table v-if="p.chronotachygraphe" class="fi-border fi-grid-4" aria-label="Chronotachygraphe">
        <tbody>
          <tr>
            <th class="fi-th-cell">MARQUE</th>
            <td class="fi-td-cell">{{ p.chronotachygraphe.marque }}</td>
            <th class="fi-th-cell">N° SÉRIE</th>
            <td class="fi-td-cell">{{ p.chronotachygraphe.numero_serie }}</td>
          </tr>
          <tr>
            <th class="fi-th-cell">TYPE</th>
            <td class="fi-td-cell">{{ p.chronotachygraphe.type }}</td>
            <th class="fi-th-cell">ANNÉE FAB.</th>
            <td class="fi-td-cell">{{ p.chronotachygraphe.annee_fabrication }}</td>
          </tr>
          <tr>
            <th class="fi-th-cell">N° HOMOLOGATION</th>
            <td class="fi-td-cell">{{ p.chronotachygraphe.numero_homologation }}</td>
            <th class="fi-th-cell">V max</th>
            <td class="fi-td-cell">{{ chronoVmax }}</td>
          </tr>
          <!--
          <tr>
            <th class="fi-th-cell">VOLTAGE</th>
            <td class="fi-td-cell fi-mono">{{ chronoVoltageLabel }}</td>
            <th class="fi-th-cell"></th>
            <td class="fi-td-cell"></td>
          </tr> -->
        </tbody>
      </table>
      <div v-else class="fi-muted">—</div>

      <div class="fi-section-title">IDENTIFICATION DES PNEUS</div>
      <table class="fi-border fi-grid-4" aria-label="Pneus">
        <tbody>
          <tr>
            <th class="fi-th-cell">MARQUE</th>
            <td class="fi-td-cell">{{ p.pneus?.marque }}</td>
            <th class="fi-th-cell">DIMENSION</th>
            <td class="fi-td-cell">{{ p.pneus?.dimension }}</td>
          </tr>
        </tbody>
      </table>

      <div class="fi-section-title">CONTROLE DE DISQUE</div>
      <table class="fi-border fi-km-row" aria-label="Kilométrage cycle">
        <tbody>
          <tr>
            <td class="fi-km-inner">
              <strong>Kilométrage avant le cycle :</strong>
              {{ fmtKmPlain(cd?.kilometrage_avant) }}
              <span class="fi-km-sep" />
              <strong>Kilométrage après le cycle :</strong>
              {{ fmtKmPlain(cd?.kilometrage_apres) }}
            </td>
          </tr>
        </tbody>
      </table>

      <table class="fi-border fi-disk-controls" aria-label="Contrôle disque">
        <thead>
          <tr>
            <th rowspan="2" class="fi-th-ctrl">CONTROLE</th>
            <th rowspan="2" class="fi-th-val">VALEUR</th>
            <th rowspan="2" class="fi-th-ecart">ÉCART</th>
            <th colspan="2" class="fi-th-conf-head">CONFORMITÉ</th>
          </tr>
          <tr>
            <th class="fi-th-sub">OUI</th>
            <th class="fi-th-sub">NON</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <th class="fi-th-row">Dérive d'horloge (s)</th>
            <td class="fi-td-mid">-</td>
            <td class="fi-td-mid">{{ fmtHorlogeEcart(h?.ecart) }}</td>
            <td class="fi-td-mid fi-mono">{{ mHorloge.oui }}</td>
            <td class="fi-td-mid fi-mono">{{ mHorloge.non }}</td>
          </tr>
          <tr>
            <th class="fi-th-row">Distance (km)</th>
            <td class="fi-td-mid">{{ fmtDistanceValeur(dist?.valeur) }}</td>
            <td class="fi-td-mid">-</td>
            <td class="fi-td-mid fi-mono">{{ mDist.oui }}</td>
            <td class="fi-td-mid fi-mono">{{ mDist.non }}</td>
          </tr>
        </tbody>
      </table>

      <table class="fi-border fi-activity" aria-label="Tests vitesse activité">
        <thead>
          <tr>
            <th rowspan="2" class="fi-act-v">Vitesse (Km/h)</th>
            <th rowspan="2" class="fi-act-d">Durée (min)</th>
            <th rowspan="2" class="fi-act-a">Activité</th>
            <th rowspan="2" class="fi-act-m">VALEUR (s/jr)</th>
            <th rowspan="2" class="fi-act-e">Écart</th>
            <th colspan="2" class="fi-act-c">CONFORMITÉ</th>
          </tr>
          <tr>
            <th class="fi-th-sub">OUI</th>
            <th class="fi-th-sub">NON</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, idx) in activityDisplayRows" :key="idx">
            <td class="fi-td-mid">{{ row.vitesse }}</td>
            <td class="fi-td-mid">{{ row.duree }}</td>
            <td class="fi-td-mid">{{ row.activite }}</td>
            <td class="fi-td-mid">{{ row.valeur }}</td>
            <td class="fi-td-mid">{{ row.ecart }}</td>
            <td class="fi-td-mid fi-mono">{{ row.m.oui }}</td>
            <td class="fi-td-mid fi-mono">{{ row.m.non }}</td>
          </tr>
        </tbody>
      </table>

      <div class="fi-section-title">ESSAIS MÉTROLOGIQUES</div>
      <table class="fi-border fi-essais" aria-label="Essais métrologiques">
        <tbody>
          <tr>
            <td colspan="3" class="fi-essais-rule">
              <div class="fi-essais-rule-line">
                <span>Si L ≥ 2400 : La mesure se fait sur Banc à rouleaux</span>
                <span v-if="ess.l_mm != null" class="fi-essais-l">| <strong>L =</strong> {{ fmtMm(ess.l_mm) }} mm</span>
              </div>
              <div class="fi-essais-rule-line">Si L &lt; 2400 : mesure sur piste (Ld + Lg)/2</div>
            </td>
          </tr>
          <tr>
            <td class="fi-td-cell fi-ess-triple" colspan="3">
              <span class="fi-ess-inline"><strong>Ld :</strong> {{ fmtMm(ess.ld) }} mm</span>
              <span class="fi-ess-inline"><strong>Lg :</strong> {{ fmtMm(ess.lg) }} mm</span>
              <span class="fi-ess-inline"><strong>Lm :</strong> {{ fmtMm(ess.lm) }} mm</span>
            </td>
          </tr>
          <tr>
            <td class="fi-td-cell fi-ess-triple" colspan="3">
              <span class="fi-ess-inline"><strong>W1 :</strong> {{ fmtImp(ess.w1) }} imp/km</span>
              <span class="fi-ess-inline"><strong>W2 :</strong> {{ fmtImp(ess.w2) }} imp/km</span>
              <span class="fi-ess-inline"><strong>W3 :</strong> {{ fmtImp(ess.w3) }} imp/km</span>
            </td>
          </tr>
          <tr>
            <td colspan="3" class="fi-essais-wk">
              <strong>W :</strong> {{ fmtImp(ess.w) }} imp/km
              <span class="fi-wk-sep">|</span>
              <strong>k :</strong> {{ fmtImp(ess.k) }} imp/km
            </td>
          </tr>
          <tr>
            <td colspan="3" class="fi-scel-row">
              Apposition des scellements :
              <span class="fi-mono fi-ml">{{ mScel.oui }} OUI / {{ mScel.non }} NON</span>
            </td>
          </tr>
          <tr>
            <td colspan="3" class="fi-obs-cell">
              <strong>Observations :</strong>
              <span class="fi-obs-line">{{ ess.observations || '\u00a0' }}</span>
            </td>
          </tr>
        </tbody>
      </table>

      <div class="fi-section-title">VALIDATION</div>
      <div class="fi-section-title fi-section-sub">VISA INSTALLATEUR</div>
      <table class="fi-border fi-validation" aria-label="Signature installateur">
        <tbody>
          <tr>
            <td class="fi-val-cell">
              <div class="fi-sig-slot">
                <SignatureImg
                  v-if="p.validation?.visa_installateur_signature"
                  :src="p.validation.visa_installateur_signature"
                  class="fi-sig-img amh-report-signature-img"
                />
                <span v-else class="fi-sig-placeholder">Signature</span>
              </div>
              <div class="fi-val-date">
                <strong>DATE :</strong>
                {{ formatDateFr(p.validation?.visa_installateur_date) }}
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import http from '../../api/http'
import { fetchDemandeReportDataCached, getCachedDemandeReportData, invalidateDemandeReportDataCache } from '../../utils/demandeReportDataCache'
import { useNotificationStore } from '../../stores/notification'
import { useDemandeStore } from '../../stores/demande'
import { formatDateFr } from '../../utils/demandeListDisplay'
import { formatDecimalField } from '../../utils/decimalInput'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../../utils/centreAssets'
import SignatureImg from '../ui/SignatureImg.vue'

const props = defineProps({
  demandeId: { type: [String, Number], required: true },
  refreshKey: { type: [Number, String], default: 0 },
})

const notify = useNotificationStore()
const demandeStore = useDemandeStore()
const loading = ref(false)
const p = ref(null)

function marksOuiNon(conforme) {
  if (conforme === true) return { oui: '\u2612', non: '\u2610' }
  if (conforme === false) return { oui: '\u2610', non: '\u2612' }
  return { oui: '\u2610', non: '\u2610' }
}

const cd = computed(() => p.value?.controle_disque ?? {})

const h = computed(() => cd.value.horloge ?? {})
const dist = computed(() => cd.value.distance ?? {})
const ess = computed(() => p.value?.essais ?? {})

const mHorloge = computed(() => marksOuiNon(h.value.conforme))
const mDist = computed(() => marksOuiNon(dist.value.conforme))

const mConflit = computed(() => {
  const v = p.value?.entete?.conflit_interet
  if (v === true) return { oui: '\u2612', non: '\u2610' }
  if (v === false) return { oui: '\u2610', non: '\u2612' }
  return { oui: '\u2610', non: '\u2610' }
})

const mScel = computed(() => marksOuiNon(ess.value.scellements_apposes))

const chronoVmax = computed(() => {
  const v = p.value?.chronotachygraphe?.v_max
  if (v === null || v === undefined || v === '') return '—'
  return `${v} km/h`
})

const chronoVoltageLabel = computed(() => {
  const v = p.value?.chronotachygraphe?.voltage
  const c12 = String(v) === '12V' ? '\u2612' : '\u2610'
  const c24 = String(v) === '24V' ? '\u2612' : '\u2610'
  return `${c12} 12V / ${c24} 24V`
})

const activityDisplayRows = computed(() => {
  const raw = Array.isArray(cd.value.tests_activite) ? cd.value.tests_activite : []
  if (!raw.length) {
    return [
      { vitesse: '—', duree: '3', activite: '—', valeur: '—', ecart: '—', m: marksOuiNon(null) },
    ]
  }
  return raw.map((row) => ({
    vitesse: row.vitesse ?? '—',
    duree: row.duree_min != null && row.duree_min !== '' ? String(row.duree_min) : '3',
    activite: row.activite && String(row.activite).trim() ? row.activite : 'Conduite',
    valeur: row.valeur_mesuree != null && row.valeur_mesuree !== '' ? String(row.valeur_mesuree) : '—',
    ecart: row.ecart != null && row.ecart !== '' ? String(row.ecart) : '—',
    m: marksOuiNon(row.conforme),
  }))
})

function fmtKmPlain(v) {
  if (v === null || v === undefined || v === '') return '—'
  const s = formatDecimalField(v)
  return s !== '' ? `${s} km` : '—'
}

function fmtHorlogeEcart(v) {
  if (v === null || v === undefined || v === '') return '—'
  return `${v} s/jr`
}

function fmtDistanceValeur(v) {
  if (v === null || v === undefined || v === '') return '—'
  const s = formatDecimalField(v)
  return s !== '' ? `${s} km` : '—'
}

function fmtNum(v) {
  if (v === null || v === undefined || v === '') return '—'
  return String(v)
}

function fmtMm(v) {
  if (v === null || v === undefined || v === '') return '—'
  return String(v)
}

function fmtImp(v) {
  if (v === null || v === undefined || v === '') return '—'
  return String(v)
}

async function load() {
  const id = props.demandeId
  if (id === undefined || id === null || id === '') return
  const stored = demandeStore.getDemandeDocument(id, 'fiche-installation')
  if (stored != null) {
    p.value = stored
    loading.value = false
    return
  }
  const url = `/demandes/${id}/fiche-installation`
  const seed = getCachedDemandeReportData(url)
  if (seed != null) {
    p.value = seed
    loading.value = false
  } else if (p.value == null) {
    loading.value = true
  }
  try {
    invalidateDemandeReportDataCache(url)
    const data = await fetchDemandeReportDataCached(http, `${url}?_=${Date.now()}`)
    p.value = data
  } catch (e) {
    if (seed == null && p.value == null) notify.error(e?.response?.data?.message || 'Impossible de charger la fiche d’installation.')
  } finally {
    loading.value = false
  }
}

watch(
  () => [props.demandeId, props.refreshKey],
  () => load(),
  { immediate: true },
)
</script>

<style scoped lang="scss">
.fi-root {
  font-family: Arial, Helvetica, sans-serif;
  font-size: 11px;
  line-height: 1.35;
  color: #000;
}

.fi-sheet {
  width: 100%;
  max-width: 210mm;
  min-height: 297mm;
  margin: 0 auto;
  padding: 8mm 10mm 10mm;
  box-sizing: border-box;
  background: #fff;
  border: 1px solid #ccc;
}

.fi-border {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.fi-border th,
.fi-border td {
  border: 1px solid #000;
  vertical-align: middle;
}

.fi-header-grid td {
  padding: 6px 8px;
}

.fi-header-logo {
  width: 20%;
  vertical-align: middle !important;
  padding: 2mm 3mm !important;
  text-align: center;
}

.fi-header-logo-img {
  display: block;
  margin: 0 auto;
  width: 34mm;
  max-width: 94%;
  height: auto;
  max-height: 22mm;
  object-fit: contain;
}

.fi-header-center {
  width: 52%;
  text-align: center;
  vertical-align: middle !important;
}

.fi-header-smq {
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.02em;
  margin-bottom: 3px;
}

.fi-header-agrement {
  font-size: 9px;
  font-weight: 600;
  margin-bottom: 5px;
}

.fi-header-title {
  font-size: 13px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.fi-header-meta {
  width: 28%;
}

.fi-meta-inner {
  width: 100%;
  border-collapse: collapse;
  font-size: 9px;
}

.fi-meta-inner th,
.fi-meta-inner td {
  border: 1px solid #000;
  padding: 3px 5px;
}

.fi-meta-inner th {
  width: 40%;
  background: #e7ecf5;
  font-weight: 700;
  text-align: left;
}

.fi-meta-block {
  margin-top: 8px;
  margin-bottom: 10px;
}

.fi-th-top {
  width: 18%;
  background: #e7ecf5;
  font-weight: 700;
  font-size: 10px;
  padding: 4px 6px;
  text-align: left;
}

.fi-td-top {
  width: 32%;
  padding: 4px 6px;
  font-size: 10px;
}

.fi-td-conflict {
  padding: 6px 8px;
  font-size: 10px;
  background: #fafafa;
}

.fi-nowrap {
  white-space: nowrap;
}

.fi-ml {
  margin-left: 8px;
}

.fi-mono {
  font-size: 12px;
  line-height: 1.2;
}

.fi-section-title {
  margin: 14px 0 0;
  padding: 6px 8px;
  background: #4472c4;
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  text-align: center;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  border: 1px solid #000;
}

.fi-section-title + .fi-border,
.fi-section-title + .fi-muted {
  margin-top: 0;
  border-top: none;
}

.fi-section-sub {
  margin-top: 0;
  border-top: none;
  background: #5a7fd4;
  font-size: 9px;
}

.fi-grid-4 {
  margin-bottom: 0;
  border-top: 1px solid #000;
}

.fi-grid-4 .fi-th-cell {
  width: 16%;
  background: #e7ecf5;
  font-weight: 700;
  font-size: 10px;
  padding: 4px 6px;
  text-align: left;
}

.fi-grid-4 .fi-td-cell {
  padding: 4px 6px;
  font-size: 10px;
}

.fi-muted {
  font-size: 10px;
  color: #666;
  margin-bottom: 8px;
  border: 1px solid #000;
  border-top: none;
  padding: 6px;
}

.fi-km-row {
  margin-bottom: 0;
  border-top: none;
}

.fi-km-inner {
  padding: 8px 10px;
  font-size: 10px;
}

.fi-km-sep {
  display: inline-block;
  width: 28px;
}

.fi-disk-controls {
  margin-bottom: 0;
  border-top: none;
}

.fi-disk-controls thead th {
  background: #d9e2f3;
  font-weight: 700;
  font-size: 9px;
  text-align: center;
  padding: 3px 4px;
}

.fi-th-ctrl {
  width: 36%;
}

.fi-th-val {
  width: 22%;
}

.fi-th-ecart {
  width: 18%;
}

.fi-th-conf-head {
  width: 24%;
}

.fi-th-sub {
  font-size: 8px;
  padding: 2px 4px;
}

.fi-th-row {
  background: #f3f6fb;
  font-weight: 700;
  font-size: 9px;
  text-align: left;
  padding: 4px 6px;
}

.fi-td-mid {
  font-size: 10px;
  padding: 4px 6px;
  text-align: center;
}

.fi-activity {
  margin-bottom: 0;
  border-top: none;
}

.fi-activity thead th {
  background: #d9e2f3;
  font-weight: 700;
  font-size: 9px;
  text-align: center;
  padding: 4px 4px;
}

.fi-act-v {
  width: 18%;
}

.fi-act-d {
  width: 12%;
}

.fi-act-a {
  width: 24%;
}

.fi-act-m {
  width: 16%;
}

.fi-act-e {
  width: 12%;
}

.fi-act-c {
  width: 18%;
}

.fi-essais {
  margin-top: 0;
  border-top: none;
}

.fi-essais-rule {
  padding: 8px 10px;
  font-size: 10px;
  line-height: 1.45;
  background: #fafafa;
}

.fi-essais-rule-line + .fi-essais-rule-line {
  margin-top: 2px;
}

.fi-essais-l {
  margin-left: 6px;
}

.fi-ess-triple {
  padding: 8px 10px;
  font-size: 10px;
}

.fi-ess-inline {
  display: inline-block;
  margin-right: 18px;
  white-space: nowrap;
}

.fi-ess-inline:last-child {
  margin-right: 0;
}

.fi-essais-wk {
  padding: 8px 10px;
  font-size: 10px;
  font-weight: 600;
}

.fi-wk-sep {
  margin: 0 10px;
  font-weight: 400;
}

.fi-scel-row {
  padding: 8px 10px;
  font-size: 10px;
}

.fi-obs-cell {
  padding: 8px 10px;
  vertical-align: top;
  font-size: 10px;
}

.fi-obs-line {
  display: block;
  margin-top: 4px;
  min-height: 2.5em;
  border-bottom: 1px dotted #333;
}

.fi-validation {
  margin-top: 0;
  border-top: none;
}

.fi-val-cell {
  padding: 12px 14px;
  vertical-align: top;
}

.fi-sig-slot {
  min-height: 56px;
  display: flex;
  align-items: center;
  justify-content: flex-start;
  margin-bottom: 10px;
}

.fi-sig-img {
  max-height: 52px;
  max-width: 240px;
  object-fit: contain;
}

.fi-sig-placeholder {
  color: #999;
  font-style: italic;
  font-size: 11px;
}

.fi-val-date {
  font-size: 10px;
}

@media print {
  .fi-root,
  .fi-root * {
    font-family: Calibri, "Calibri (Corps)", "Segoe UI", Arial, Helvetica, sans-serif !important;
    font-size: 13px !important;
  }

  .fi-root {
    font-size: 13px !important;
  }

  .fi-root :where(.fi-title, .fi-section-title, h1, h2) {
    font-size: 13.5px !important;
    font-weight: 800 !important;
  }
}
</style>
