<template>
  <div id="rapport-verification-print-root" class="rv-root">
    <div v-if="loading" class="flex flex-center q-pa-lg rv-fill-width">
      <q-spinner color="primary" size="40px" />
    </div>

    <div v-else-if="p" class="rv-sheet">
      <table class="rv-border rv-header-grid" aria-hidden="true">
        <tbody>
          <tr>
            <td class="rv-header-logo">
              <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" class="rv-header-logo-img" />
            </td>
            <td class="rv-header-title-col">
              <div class="rv-header-title-stack">
                <div class="rv-header-smq-row">SYSTÈME DE MANAGEMENT DE LA QUALITÉ</div>
                <div class="rv-header-main-title-row">RAPPORT DE VÉRIFICATION</div>
              </div>
            </td>
            <td class="rv-header-meta-col">
              <div class="rv-header-meta-stack">
                <div class="rv-header-meta-ref">{{ rvDocReference }}</div>
                <div class="rv-header-meta-version">Version : {{ rvDocVersion }}</div>
                <div class="rv-header-meta-page">{{ rvDocPage }}</div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <table class="rv-border rv-meta-block" aria-label="Identification du rapport">
        <tbody>
          <tr>
            <th class="rv-th-id">Fiche d'intervention N°</th>
            <td class="rv-td-id">{{ p.entete?.numero_intervention || '—' }}</td>
            <th class="rv-th-id">Date d'émission</th>
            <td class="rv-td-id">{{ formatDateFr(p.date_emission) }}</td>
          </tr>
          <tr>
            <th class="rv-th-id">Rapport de vérification N°</th>
            <td class="rv-td-id">{{ p.entete?.rapport_verification_numero || '—' }}</td>
            <th class="rv-th-id">Certificat N°</th>
            <td class="rv-td-id">{{ p.entete?.certificat_numero || '—' }}</td>
          </tr>
          <tr>
            <th class="rv-th-id">Date d'inspection</th>
            <td class="rv-td-id">{{ formatDateFr(p.entete?.date_inspection) }}</td>
            <th class="rv-th-id">{{ pisteBancColumnLabel }}</th>
            <td class="rv-td-id">{{ p.entete?.lieu_controle || '—' }}</td>
          </tr>
        </tbody>
      </table>

      <div class="rv-section-title">IDENTIFICATION VÉHICULE</div>
      <table class="rv-border rv-grid-4 rv-vehicle-grid" aria-label="Identification véhicule">
        <tbody>
          <tr>
            <th class="rv-th-cell">MARQUE</th>
            <td class="rv-td-cell">{{ p.vehicule?.marque || '—' }}</td>
            <th class="rv-th-cell">DATE DE MEC</th>
            <td class="rv-td-cell">{{ formatDateFr(p.vehicule?.date_mec) }}</td>
          </tr>
          <tr>
            <th class="rv-th-cell">TYPE</th>
            <td class="rv-td-cell">{{ p.vehicule?.type || '—' }}</td>
            <th class="rv-th-cell">N° CHASSIS</th>
            <td class="rv-td-cell">{{ p.vehicule?.numero_chassis || '—' }}</td>
          </tr>
          <tr>
            <th class="rv-th-cell">IMMATRICULATION</th>
            <td class="rv-td-cell">{{ p.vehicule?.immatriculation || '—' }}</td>
            <th class="rv-th-cell">KILOMÉTRAGE</th>
            <td class="rv-td-cell">{{ rvBlocKmIdentite }}</td>
          </tr>
        </tbody>
      </table>

      <template v-if="hasChronotachygraphe">
        <div class="rv-section-title">IDENTIFICATION CHRONOTACHYGRAPHE</div>
        <table class="rv-border rv-grid-4" aria-label="Chronotachygraphe">
        <tbody>
          <tr>
            <th class="rv-th-cell">Marque</th>
            <td class="rv-td-cell">{{ p.chronotachygraphe.marque }}</td>
            <th class="rv-th-cell">N° Série</th>
            <td class="rv-td-cell">{{ p.chronotachygraphe.numero_serie }}</td>
          </tr>
          <tr>
            <th class="rv-th-cell">Type</th>
            <td class="rv-td-cell">{{ p.chronotachygraphe.type }}</td>
            <th class="rv-th-cell">Année Fab.</th>
            <td class="rv-td-cell">{{ p.chronotachygraphe.annee_fabrication }}</td>
          </tr>
          <tr>
            <th class="rv-th-cell">N° Homologation</th>
            <td class="rv-td-cell">{{ p.chronotachygraphe.numero_homologation }}</td>
            <th class="rv-th-cell">V max</th>
            <td class="rv-td-cell">{{ chronoVmax }}</td>
          </tr>
          <tr>
            <th class="rv-th-cell">Voltage</th>
            <td class="rv-td-cell rv-mono">{{ chronoVoltageLabel }}</td>
            <th class="rv-th-cell"></th>
            <td class="rv-td-cell"></td>
          </tr>
        </tbody>
      </table>
      </template>

      <div class="rv-section-title">IDENTIFICATION DES PNEUS</div>
      <table class="rv-border rv-grid-4" aria-label="Pneus">
        <tbody>
          <tr>
            <th class="rv-th-cell">Marque</th>
            <td class="rv-td-cell">{{ p.pneus?.marque || '—' }}</td>
            <th class="rv-th-cell">Dimension</th>
            <td class="rv-td-cell">{{ p.pneus?.dimension || '—' }}</td>
          </tr>
        </tbody>
      </table>

      <div class="rv-section-title">CONTROLES &amp; DÉCISIONS</div>
      <table class="rv-border rv-controls" aria-label="Contrôles et décisions">
        <thead>
          <tr>
            <th rowspan="2" class="rv-th-ctrl">CONTROLE</th>
            <th rowspan="2" class="rv-th-val">VALEUR</th>
            <th colspan="2" class="rv-th-emt-head">EMT</th>
            <th colspan="2" class="rv-th-conf-head">CONFORMITÉ</th>
          </tr>
          <tr>
            <th :class="emtSubThClass('vai')">VAI</th>
            <th :class="emtSubThClass('vp')">VP</th>
            <th class="rv-th-sub">OUI</th>
            <th class="rv-th-sub">NON</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(slot, idx) in rtcSlots" :key="`rtc-slot-${idx}-${slot.row_label}`">
            <th class="rv-th-ctrl-row">{{ slot.row_label }}</th>
            <td class="rv-td-val rv-td-val--rtc-fused" colspan="3">{{ slot.question_text || '—' }}</td>
            <td class="rv-td-center rv-mono">{{ rtcMarks(slot).oui }}</td>
            <td class="rv-td-center rv-mono">{{ rtcMarks(slot).non }}</td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">Horloge</th>
            <td class="rv-td-val">{{ horlogeValeur }}</td>
            <td :class="emtTdClass('vai')">{{ c.horloge?.emt_vai }}</td>
            <td :class="emtTdClass('vp')">{{ c.horloge?.emt_vp }}</td>
            <td class="rv-td-center rv-mono">{{ mHorloge.oui }}</td>
            <td class="rv-td-center rv-mono">{{ mHorloge.non }}</td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">KM départ:</th>
            <td class="rv-td-val">{{ fmtKmPlain(c.km_depart) }}</td>
            <td class="rv-td-center"></td>
            <td class="rv-td-center"></td>
            <td class="rv-td-center"></td>
            <td class="rv-td-center"></td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">KM arrivée:</th>
            <td class="rv-td-val">{{ fmtKmPlain(c.km_arrivee) }}</td>
            <td class="rv-td-center"></td>
            <td class="rv-td-center"></td>
            <td class="rv-td-center"></td>
            <td class="rv-td-center"></td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">Distance parcourue</th>
            <td class="rv-td-val">{{ distanceParcourueValeur }}</td>
            <td class="rv-td-center" />
            <td class="rv-td-center" />
            <td class="rv-td-center rv-mono">{{ mDist.oui }}</td>
            <td class="rv-td-center rv-mono">{{ mDist.non }}</td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">Distance (1000m)</th>
            <td class="rv-td-val">{{ distance1000Valeur }}</td>
            <td :class="emtTdClass('vai')">{{ c.distance_1000m?.emt_vai }}</td>
            <td :class="emtTdClass('vp')">{{ c.distance_1000m?.emt_vp }}</td>
            <td class="rv-td-center rv-mono">{{ m1000d.oui }}</td>
            <td class="rv-td-center rv-mono">{{ m1000d.non }}</td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">Tests de vitesse</th>
            <td class="rv-td-val">{{ testsVitesseValeur }}</td>
            <td :class="emtTdClass('vai')">{{ c.tests_vitesse?.emt_vai }}</td>
            <td :class="emtTdClass('vp')">{{ c.tests_vitesse?.emt_vp }}</td>
            <td class="rv-td-center rv-mono">{{ m1000v.oui }}</td>
            <td class="rv-td-center rv-mono">{{ m1000v.non }}</td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">Test d'activité</th>
            <td colspan="5" class="rv-td-span">Contrôle de l'activité sur le disque d'essai</td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">Circonférence L (roues)</th>
            <td colspan="5" class="rv-td-span">{{ ligneL }}</td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">Coefficient W</th>
            <td colspan="5" class="rv-td-span">{{ ligneW }}</td>
          </tr>
          <tr>
            <th class="rv-th-ctrl-row">Constante K</th>
            <td colspan="5" class="rv-td-span">{{ ligneK }}</td>
          </tr>
        </tbody>
      </table>

      <div class="rv-section-title">VALIDATION</div>
      <div class="rv-section-title rv-section-sub">VISA RTC</div>
      <table class="rv-border rv-validation" aria-label="Validation RTC">
        <tbody>
          <tr>
            <td class="rv-val-inner">
              <div class="rv-sig-slot">
                <SignatureImg
                  v-if="p.validation?.visa_rtc_signature"
                  :src="p.validation.visa_rtc_signature"
                  crop-transparent
                  class="rv-sig-img amh-report-signature-img"
                />
                <span v-else class="rv-sig-placeholder">Signature</span>
              </div>
              <div class="rv-val-date">
                <strong>Date :</strong>
                {{ formatDateFr(p.validation?.visa_rtc_date) }}
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <footer class="rv-doc-footer" :class="{ 'rv-doc-footer--semac': semacEnabled }">
        <div class="rv-doc-footer-lines">
          <p>{{ footerLine('ligne1', 'AMH CONTRÔLE, Z.I GENAYA LOT 435 RDC GZENAYA - Tanger - Maroc') }}</p>
          <p>{{ footerLine('ligne2', 'Tél: 08647402 / Email: amhcontroltanger@gmail.com') }}</p>
          <p>{{ footerLine('ligne3', 'ICE: 002616887000015 - RC: 108613 - Patente: 52901877') }}</p>
          <p class="rv-doc-footer-last">{{ footerLine('ligne4', 'IF: 45993444 - CNSS: 2806237') }}</p>
        </div>
        <div v-if="semacEnabled" class="rv-doc-footer-semac">
          <img
            v-if="semacLogoLoaded"
            :src="semacLogoUrl"
            alt="SEMAC"
            class="rv-semac-logo"
            @error="semacLogoLoaded = false"
          />
          <span class="rv-semac-text" :style="{ color: semacTextColor }">
            <span v-for="line in semacTextLines" :key="line">{{ line }}</span>
          </span>
        </div>
      </footer>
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
import {
  rapportChronotachygrapheHasData,
  rapportEmtActiveKind,
  rapportMetrologieLigneK,
  rapportMetrologieLigneL,
  rapportMetrologieLigneW,
  rapportPisteBancColumnLabelFromPayload,
} from '../../utils/rapportPisteBancLabel'
import { formatDecimalField, formatSignedDecimalField } from '../../utils/decimalInput'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../../utils/centreAssets'
import { normalizeRapportVerificationSemacColor, rapportVerificationSemacLines } from '../../utils/rapportSemacText'
import SignatureImg from '../ui/SignatureImg.vue'

const props = defineProps({
  demandeId: { type: [String, Number], required: true },
  refreshKey: { type: [Number, String], default: 0 },
})

const notify = useNotificationStore()
const demandeStore = useDemandeStore()
const loading = ref(false)
const p = ref(null)

function footerLine(key, fallback) {
  const value = String(p.value?.pied_page?.[key] || '').trim()
  return value || fallback
}

/** true = conforme (OUI), false = non conforme (NON) — tolère 0/1 depuis l’API ou le cache. */
function normalizeRapportConforme(value) {
  if (value === true || value === false) return value
  if (value === 1 || value === '1') return true
  if (value === 0 || value === '0') return false
  return null
}

function marks(conforme) {
  const v = normalizeRapportConforme(conforme)
  if (v === true) return { oui: '\u2612', non: '\u2610' }
  if (v === false) return { oui: '\u2610', non: '\u2612' }
  return { oui: '\u2610', non: '\u2610' }
}

const c = computed(() => p.value?.controles ?? {})

const rtcSlots = computed(() => {
  const s = c.value?.rtc_slots
  if (Array.isArray(s) && s.length >= 4) {
    return s.slice(0, 4).map((row) => ({
      row_label: String(row?.row_label ?? '—'),
      question_text:
        row?.question_text !== null &&
        row?.question_text !== undefined &&
        String(row.question_text).trim() !== ''
          ? String(row.question_text)
          : '—',
      conforme: normalizeRapportConforme(row?.conforme),
    }))
  }
  const labels = ['Prérequis', 'Examen administratif', 'Plombages', 'Plaque installation']
  const keys = ['prerequis', 'examen_administratif', 'plombages', 'plaque_installation']
  const legacy = keys.map((k) => {
    const v = c.value?.[k]
    return v !== null && v !== undefined && String(v).trim() !== '' ? String(v) : '—'
  })
  const hasLegacy = legacy.some((t) => t !== '—')
  return labels.map((row_label, i) => ({
    row_label,
    question_text: hasLegacy ? legacy[i] : '—',
    conforme: null,
  }))
})

function rtcMarks(slot) {
  return marks(slot?.conforme)
}

const rvDocReference = computed(() => {
  const d = p.value?.document
  return String(d?.reference ?? 'EN-VER-01').trim() || 'EN-VER-01'
})
const rvDocVersion = computed(() => {
  const d = p.value?.document
  return String(d?.version ?? '02').trim() || '02'
})
const rvDocPage = computed(() => {
  const d = p.value?.document
  return String(d?.page ?? 'Page 1 sur 1').trim() || 'Page 1 sur 1'
})

const semacEnabled = computed(() => Boolean(p.value?.semac?.enabled))
const semacTextLines = computed(() => rapportVerificationSemacLines(p.value?.semac?.text))
const semacTextColor = computed(() => normalizeRapportVerificationSemacColor(p.value?.semac?.text_color))
const semacLogoUrl = computed(() => centreAssetUrl(CENTRE_ASSET_KEYS.semacLogo))
const semacLogoLoaded = ref(true)

const pisteBancColumnLabel = computed(() => rapportPisteBancColumnLabelFromPayload(p.value))
const hasChronotachygraphe = computed(() => rapportChronotachygrapheHasData(p.value?.chronotachygraphe))
const emtActiveKind = computed(() => rapportEmtActiveKind(p.value))
const isVpRapport = computed(() => emtActiveKind.value === 'vp')

function emtSubThClass(kind) {
  const base = 'rv-th-sub'
  return emtActiveKind.value === kind ? `${base} rv-emt-col--active` : `${base} rv-emt-col--muted`
}

function emtTdClass(kind) {
  const base = 'rv-td-center'
  return emtActiveKind.value === kind ? `${base} rv-emt-col--active` : `${base} rv-emt-col--muted`
}

/**
 * Aligné sur `backend/resources/views/pdf/rapport-verification.blade.php` :
 * `$fmt($veh['kilometrage'] ?? null, ' km')`, avec la même valeur que le payload backend
 * (`kilometrage` fusionné, ou repli km après / avant disque si absent).
 */
const rvBlocKmIdentite = computed(() => fmtKm(resolveRapportVehBlocKmRaw(p.value)))

function resolveRapportVehBlocKmRaw(pp) {
  if (!pp) return null
  const vk = pp.vehicule?.kilometrage
  if (!(vk === null || vk === undefined || vk === '')) return vk
  return pp.controles?.km_arrivee ?? pp.controles?.km_depart ?? null
}

const mHorloge = computed(() => marks(c.value.horloge?.conforme))
const mDist = computed(() => marks(c.value.distance_parcourue?.conforme))
const m1000d = computed(() => marks(c.value.distance_1000m?.conforme))
const m1000v = computed(() => marks(c.value.tests_vitesse?.conforme))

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

const horlogeValeur = computed(() => {
  const s = c.value.horloge?.ecart_sec
  if (s === null || s === undefined || s === '') return '—'
  const n = Number(s)
  const formatted = Number.isFinite(n)
    ? n.toLocaleString('fr-FR', { maximumFractionDigits: 2 })
    : String(s)
  return `${formatted} s`
})

const distanceParcourueValeur = computed(() => {
  const km = c.value.distance_parcourue?.km
  if (km === null || km === undefined || km === '') return '—'
  const n = Number(km)
  if (!Number.isFinite(n)) return `${km} km`
  const hasFrac = Math.abs(n - Math.trunc(n)) > 1e-9
  const s = hasFrac
    ? n.toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 })
    : String(Math.trunc(n))
  return `${s} km`
})

function fmtRapportSigned(v, unit) {
  if (v === null || v === undefined || v === '') return '—'
  const s = formatSignedDecimalField(v)
  return s === '' ? '—' : `${s} ${unit}`
}

const distance1000Valeur = computed(() => fmtRapportSigned(c.value.distance_1000m?.ecart_pct, '%'))

const testsVitesseValeur = computed(() => fmtRapportSigned(c.value.tests_vitesse?.ecart_kmh, 'km/h'))

function fmtKm(v) {
  if (v === null || v === undefined || v === '') return '—'
  const s = formatDecimalField(v)
  return s !== '' ? `${s} km` : '—'
}

function fmtKmPlain(v) {
  if (v === null || v === undefined || v === '') return '—'
  const s = formatDecimalField(v)
  return s !== '' ? `${s} km` : '—'
}

const ligneL = computed(() => rapportMetrologieLigneL(c.value, isVpRapport.value))
const ligneW = computed(() => rapportMetrologieLigneW(c.value, isVpRapport.value))
const ligneK = computed(() => rapportMetrologieLigneK(c.value, isVpRapport.value))

async function load() {
  const id = props.demandeId
  if (id === undefined || id === null || id === '') return
  semacLogoLoaded.value = true
  const stored = demandeStore.getDemandeDocument(id, 'rapport-verification')
  if (stored != null) {
    p.value = stored
    loading.value = false
    return
  }
  const url = `/demandes/${id}/rapport-verification`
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
    if (seed == null && p.value == null) notify.error(e?.response?.data?.message || 'Impossible de charger le rapport de vérification.')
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
/* Structure EN-VER-01 — A4 portrait, marges 2 cm × 1,5 cm ; corps 10 pt ; titres conformes mémo projet */
.rv-root {
  font-family: Arial, Helvetica, sans-serif;
  font-size: 10pt;
  line-height: 1.35;
  color: #000;
  width: 100%;
}

.rv-fill-width {
  width: 100%;
  align-self: stretch;
}

.rv-sheet {
  width: min(100%, 210mm);
  max-width: 210mm;
  min-height: 297mm;
  margin-left: auto;
  margin-right: auto;
  padding: 2cm 1.5cm;
  box-sizing: border-box;
  background: #fff;
  border: 1px solid #ccc;
  flex-shrink: 0;
}

.rv-border {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.rv-border th,
.rv-border td {
  border: 0.5pt solid #000;
  vertical-align: middle;
}

.rv-header-grid td {
  padding: 6px 8px;
}

.rv-header-grid td.rv-header-title-col,
.rv-header-grid td.rv-header-meta-col {
  padding: 0;
}

.rv-header-logo {
  width: 34%;
  vertical-align: middle !important;
  padding: 2mm 4mm;
  text-align: center;
}

.rv-header-logo-img {
  display: block;
  margin: 0 auto;
  width: 58mm;
  max-width: 94%;
  height: auto;
  max-height: 28mm;
  object-fit: contain;
}

.rv-semac-logo {
  display: block;
  max-width: 34mm;
  max-height: 9mm;
  width: auto;
  height: auto;
  object-fit: contain;
}

.rv-semac-text {
  display: flex;
  flex-direction: column;
  font-size: 8pt;
  font-weight: 400;
  line-height: 1.05;
  margin-top: 3px;
  white-space: normal;
}

.rv-header-title-col {
  width: 46%;
  padding: 0;
  vertical-align: top !important;
}

.rv-header-meta-col {
  width: 20%;
  padding: 0;
  vertical-align: top !important;
}

.rv-header-title-stack {
  width: 100%;
  text-align: center;
}

.rv-header-smq-row {
  font-size: 8pt;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  padding: 8px 6px;
  border-bottom: 0.5pt solid #000;
}

.rv-header-main-title-row {
  font-size: 14pt;
  font-weight: 700;
  text-transform: uppercase;
  padding: 10px 6px 12px;
  line-height: 1.2;
}

.rv-header-meta-stack {
  width: 100%;
}

.rv-header-meta-ref {
  text-align: center;
  font-size: 8pt;
  font-weight: 700;
  padding: 6px 4px;
  border-bottom: 0.5pt solid #000;
}

.rv-header-meta-version {
  text-align: center;
  font-size: 8pt;
  font-weight: 700;
  padding: 6px 4px;
  border-bottom: 0.5pt solid #000;
}

.rv-header-meta-page {
  text-align: center;
  font-size: 8pt;
  font-weight: 700;
  padding: 6px 4px;
}

.rv-meta-block {
  margin-top: 8px;
  margin-bottom: 10px;
}

.rv-th-id {
  width: 18%;
  background: #e0e0e0;
  font-weight: 700;
  font-size: 10pt;
  padding: 4px 6px;
  text-align: left;
}

.rv-td-id {
  width: 32%;
  padding: 4px 6px;
  font-size: 10pt;
}

.rv-section-title {
  margin: 14px 0 0;
  padding: 6px 8px;
  background: #4472c4;
  color: #fff;
  font-size: 12pt;
  font-weight: 700;
  text-align: center;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  border: 0.5pt solid #000;
}

.rv-section-title + .rv-border,
.rv-section-title + .rv-muted {
  margin-top: 0;
  border-top: none;
}

.rv-section-sub {
  margin-top: 0;
  border-top: none;
  background: #5a7fd4;
  font-size: 12pt;
  font-weight: 700;
}

.rv-section-sub + .rv-border {
  margin-top: 0;
  border-top: none;
}

.rv-grid-4 .rv-th-cell {
  width: 16%;
  background: #e0e0e0;
  font-weight: 700;
  font-size: 10pt;
  padding: 4px 6px;
  text-align: left;
}

.rv-grid-4 .rv-td-cell {
  padding: 4px 6px;
  font-size: 10pt;
}

@media screen {
  .rv-vehicle-grid .rv-th-cell {
    width: 20%;
    font-size: 9.5pt;
    padding-left: 5px;
    padding-right: 5px;
    white-space: normal;
    overflow-wrap: anywhere;
  }

  .rv-vehicle-grid .rv-td-cell {
    width: 30%;
  }
}

.rv-muted {
  font-size: 10pt;
  color: #666;
  margin-bottom: 8px;
  border: 0.5pt solid #000;
  border-top: none;
  padding: 6px;
}

.rv-controls {
  margin-bottom: 10px;
}

.rv-controls thead th {
  background: #e0e0e0;
  font-weight: 700;
  font-size: 10pt;
  text-align: center;
  padding: 3px 4px;
}

.rv-th-ctrl,
.rv-th-ctrl-row {
  width: 32%;
  min-width: 32%;
}

.rv-th-val {
  width: 26%;
}

.rv-th-emt-head {
  width: 21%;
}

.rv-th-conf-head {
  width: 21%;
}

.rv-th-sub {
  font-size: 10pt;
  padding: 2px 4px;
}

.rv-emt-col--active {
  background: #9eb4d9 !important;
  font-weight: 700;
  color: #000;
}

.rv-emt-col--muted {
  background: #ececec !important;
  font-weight: 700;
  color: #777;
}

/* Valeurs EMT : corps uniquement — pas de graisse forte ni texte atténué */
.rv-controls tbody td.rv-emt-col--active,
.rv-controls tbody td.rv-emt-col--muted {
  font-weight: 400;
  color: #000;
}

.rv-th-ctrl-row {
  background: #f5f5f5;
  font-weight: 700;
  font-size: 10pt;
  text-align: left;
  padding: 4px 6px;
  vertical-align: middle;
  word-break: break-word;
}

.rv-td-val,
.rv-td-span {
  font-size: 10pt;
  padding: 4px 6px;
  vertical-align: middle;
}

/* Fusion Valeur + EMT pour les lignes RTC (colspan sous VALEUR/VAI/VP). */
.rv-td-val--rtc-fused {
  text-align: left;
  word-break: break-word;
}

.rv-td-span {
  text-align: left;
}

.rv-td-center {
  text-align: center;
  font-size: 10pt;
  padding: 4px 4px;
}

/* Cases à cocher ☐ ☒ au corps (10 pt) — pas forcément monospace système pour les glyphes */
.rv-mono {
  font-size: 10pt;
  line-height: 1.2;
}

.rv-validation .rv-val-inner {
  padding: 10px 12px;
  vertical-align: top;
}

.rv-sig-slot {
  min-height: 78px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 8px;
  width: 100%;
}

.rv-sig-img {
  display: block;
  max-height: 74px;
  max-width: 320px;
  object-fit: contain;
}

.rv-sig-placeholder {
  color: #999;
  font-style: italic;
  font-size: 10pt;
}

.rv-val-date {
  font-size: 10pt;
}

.rv-doc-footer {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 24px;
  margin-top: 14px;
  font-size: 8pt;
  line-height: 1.45;
  color: #000;
}

.rv-doc-footer--semac {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
  column-gap: clamp(14px, 7mm, 28px);
  width: 100%;
}

.rv-doc-footer-lines {
  justify-self: center;
  text-align: center;
}

.rv-doc-footer--semac .rv-doc-footer-lines {
  grid-column: 2;
}

.rv-doc-footer-semac {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  justify-self: start;
  flex-shrink: 0;
  grid-column: 3;
  margin-left: 0;
}

.rv-doc-footer p {
  margin: 0 0 2px;
  white-space: nowrap;
}

.rv-doc-footer-last {
  margin-bottom: 0 !important;
}

@media print {
  .rv-root,
  .rv-root * {
    font-family: Calibri, "Calibri (Corps)", "Segoe UI", Arial, Helvetica, sans-serif !important;
    font-size: 13px !important;
  }

  .rv-root {
    font-size: 13px !important;
  }

  .rv-root :where(.rv-header-main-title-row, .rv-section-title, h1, h2) {
    font-size: 13.5px !important;
    font-weight: 800 !important;
  }
}
</style>
