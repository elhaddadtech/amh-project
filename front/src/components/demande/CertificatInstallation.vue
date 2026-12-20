<template>
  <div class="ci-root">
    <div v-if="loading" class="flex flex-center q-pa-lg">
      <q-spinner color="primary" size="40px" />
    </div>

    <div v-else-if="c" class="ci-sheet">
      <div class="ci-doc-ref-vertical">{{ docRef }}</div>

      <div class="ci-top">
        <div class="ci-watermark">{{ certificatTitle }}</div>

        <div class="ci-header">
          <div class="ci-header-logo">
            <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.certificateInstallationLogo)" alt="AMH contrôle" class="ci-logo" />
          </div>
          <div class="ci-header-meta">
            <div>{{ agrementLine }}</div>
            <div>{{ marqueInstallateurLine }}</div>
          </div>
        </div>

        <h1 class="ci-main-title">{{ certificatTitle }}</h1>
        <p class="ci-cert-num">N° <span>{{ numeroCertificatAffiche }}</span></p>
      </div>

      <div class="ci-content">
        <section class="ci-section">
          <div class="ci-section-bar">Informations sur le Propriétaire du Véhicule</div>
          <CertRow label="Nom ou raison sociale du propriétaire du véhicule" :value="c.client?.nom" />
        </section>

        <section class="ci-section">
          <div class="ci-section-bar">Informations sur le véhicule</div>
          <CertRow label="Numéro d'immatriculation du véhicule" :value="c.vehicule?.immatriculation" />
          <CertRow label="Numéro de chassis du véhicule" :value="c.vehicule?.numero_chassis" />
          <CertRow label="Coefficient caractéristique du véhicule w (tr/km ou imp/km)" :value="c.vehicule?.coefficient_w" />
          <CertRow label='Circonférence effective des pneumatiques des roues motrices du véhicule, "l"(mm)' :value="c.vehicule?.circonference_l_mm" compact />
          <CertRow label="Dimensions des roues motrices" :value="c.vehicule?.pneus_dimensions" />
        </section>

        <section class="ci-section">
          <div class="ci-section-bar">Informations sur l'instrument</div>
          <CertRow label="Numéro de la décision d'approbation de modèle" :value="chrono.numero_homologation" />
          <CertRow label="Modèle / Type" :value="chrono.type_modele" />
          <CertRow label="Marque de l'instrument" :value="chrono.marque" />
          <CertRow label="N° de série de l'instrument" :value="chrono.numero_serie" />
          <CertRow :label="labelConstanteK" :value="chrono.constante_k" />
          <CertRow label="La vitesse maximale de l'instrument (km/h)" :value="vMaxDisplay" />
        </section>
      </div>

      <div class="ci-footer">
        <div class="ci-legal">
          <p class="ci-legal-arrete">
            <span>Les essais de cette installation ont été effectués conformément aux dispositions de l'arrêté du Ministre</span>
            <span>de l'Industrie, du Commerce , de l'Economie Verte et Numérique n°2399-20 du 6 safar 1442</span>
            <span>(24 septembre 2020) relatif aux chronotachygraphes.</span>
          </p>
          <p>{{ c.validite }}</p>
        </div>

        <div class="ci-place">
          A. {{ lieuEmission }} le : <span class="ci-place-date">{{ c.date_emission || '' }}</span>
        </div>

        <div class="ci-signatures">
          <div>
            <p>Signature de l'installateur agréé :</p>
            <img v-if="sigInstall" :src="sigInstall" alt="" class="ci-sig-img amh-report-signature-img" />
          </div>
          <div>
            <p>Signature du service concerné :</p>
            <img v-if="sigService" :src="sigService" alt="" class="ci-sig-img amh-report-signature-img" />
          </div>
        </div>
      </div>
    </div>

    <div v-else class="text-negative q-pa-md">{{ loadError || 'Impossible de charger le certificat.' }}</div>
  </div>
</template>

<script setup>
import { computed, defineComponent, h, ref, watch } from 'vue'
import http from '../../api/http'
import { fetchDemandeReportDataCached, getCachedDemandeReportData } from '../../utils/demandeReportDataCache'
import { useDemandeStore } from '../../stores/demande'
import { formatCertificatNumeroAffichage } from '../../utils/certificatNumeroDisplay'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../../utils/centreAssets'

const props = defineProps({
  demandeId: { type: [Number, String], required: true },
})

const demandeStore = useDemandeStore()
const labelConstanteK = 'La constant "k" de l\'instrument (tr/km , imp/km )'

function formatCertValue(value) {
  if (value === null || value === undefined) return ''
  const text = String(value).trim()
  if (!text) return ''
  return text.replace(/^(-?\d+)[.,]00$/, '$1')
}

const CertRow = defineComponent({
  name: 'CertRow',
  props: {
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
    compact: { type: Boolean, default: false },
  },
  setup(rowProps) {
    const text = computed(() => formatCertValue(rowProps.value))
    return () =>
      h('div', { class: ['ci-row', rowProps.compact ? 'ci-row--compact' : ''] }, [
        h('span', { class: 'ci-row-label' }, `-${rowProps.label}`),
        h('span', { class: 'ci-row-value' }, text.value),
      ])
  },
})

const c = ref(null)
const loading = ref(false)
const loadError = ref('')

const sigInstall = computed(() => c.value?.signatures?.installateur || null)
const sigService = computed(() => c.value?.signatures?.service || null)

const numeroCertificatAffiche = computed(() =>
  formatCertificatNumeroAffichage(c.value?.entete?.numero_certificat) || '',
)

function normalizeDocVersion(v) {
  const compact = String(v || 'V 01').replace(/\s+/g, '').toUpperCase()
  const m = compact.match(/^V(\d+)$/)
  if (/^\d+$/.test(compact)) return `V ${compact.padStart(2, '0')}`
  return m ? `V ${m[1].padStart(2, '0')}` : compact.replace(/^V/, 'V ') || 'V 01'
}

const docRef = computed(() => {
  const ref = String(c.value?.document?.reference || 'EN-VER-04').trim() || 'EN-VER-04'
  return `${ref} ${normalizeDocVersion(c.value?.document?.version)}`
})

const certificatTitle = computed(() => {
  const title = String(c.value?.document?.titre || '').trim()
  return title || "CERTIFICAT D'INSTALLATION DU CHRONOTACHYGRAPHE"
})

const marqueInstallateur = computed(() => {
  const raw = String(c.value?.document?.marque_installateur || '').trim()
  const stripped = raw.replace(/^Marque d.identification de l.installateur[.:]?\s*/iu, '').trim()
  return stripped || 'A.M.H.C'
})

const marqueInstallateurLine = computed(
  () => `Marque d'identification de l'installateur. ${marqueInstallateur.value}`,
)

const agrementNumero = computed(() => {
  const raw = String(c.value?.document?.agrement || '')
  const match = raw.match(/(?:^|\s)N[^A-Z0-9]*([A-Z0-9.]+)/i)
  return match?.[1] || 'M.01.36.34.22'
})

const agrementDate = computed(() => {
  const raw = String(c.value?.document?.agrement || '')
  const match = raw.match(/\bdu\s+(.+)$/i)
  return match?.[1]?.trim() || '24/11/2025'
})

const agrementLine = computed(
  () => `Agrément d'installation N° ${agrementNumero.value} du ${agrementDate.value}`,
)

const lieuEmission = computed(() => {
  const raw = String(c.value?.lieu_emission || 'Tanger').trim()
  return raw || 'Tanger'
})

const chrono = computed(() => {
  const x = c.value?.chronotachygraphe
  const pick = (k) => {
    if (!x || typeof x !== 'object') return ''
    const v = x[k]
    if (v == null || String(v).trim() === '' || String(v).trim() === '—') return ''
    return String(v)
  }
  return {
    numero_homologation: pick('numero_homologation'),
    type_modele: pick('type_modele'),
    marque: pick('marque'),
    numero_serie: pick('numero_serie'),
    constante_k: pick('constante_k'),
    v_max_kmh: pick('v_max_kmh'),
  }
})

const vMaxDisplay = computed(() => {
  const v = chrono.value.v_max_kmh
  if (!v) return ''
  const value = formatCertValue(v)
  return /km\/h/i.test(value) ? value : `${value} km/h`
})

async function load() {
  const id = props.demandeId
  if (id == null || id === '') {
    c.value = null
    return
  }
  const stored = demandeStore.getDemandeDocument(id, 'certificat-installation')
  if (stored != null) {
    c.value = stored?.data ?? stored
    loading.value = false
    loadError.value = ''
    return
  }
  const url = `/demandes/${id}/certificat-installation`
  const seed = getCachedDemandeReportData(url)
  if (seed != null) {
    c.value = seed?.data ?? seed
    loading.value = false
    loadError.value = ''
  } else {
    loading.value = true
    loadError.value = ''
    c.value = null
  }
  try {
    const data = await fetchDemandeReportDataCached(http, url)
    c.value = data?.data ?? data
  } catch (e) {
    if (seed == null && c.value == null) {
      loadError.value = e?.response?.data?.message || e?.message || 'Erreur de chargement'
    }
  } finally {
    loading.value = false
  }
}

watch(
  () => props.demandeId,
  () => load(),
  { immediate: true },
)
</script>

<style scoped>
.ci-root {
  width: 100%;
  max-width: 215.9mm;
  margin: 0 auto;
  color: #000;
}

.ci-sheet {
  box-sizing: border-box;
  position: relative;
  display: block;
  width: 215.9mm;
  height: 279.4mm;
  max-height: 279.4mm;
  margin: 0 auto;
  padding: 2mm 14.5mm 10mm;
  background: #fff;
  color: #000;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 10pt;
  line-height: 1.28;
  page-break-after: avoid;
  page-break-inside: avoid;
}

.ci-sheet *,
.ci-sheet *::before,
.ci-sheet *::after {
  box-sizing: border-box;
}

.ci-top,
.ci-content,
.ci-footer {
  width: 100%;
  max-width: 100%;
}

.ci-doc-ref-vertical {
  position: absolute;
  top: 5mm;
  right: 7mm;
  transform: rotate(-90deg);
  transform-origin: right top;
  font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
  font-size: 10pt;
  font-weight: 400;
  line-height: 1;
  white-space: nowrap;
  z-index: 2;
}

.ci-watermark {
  text-align: center;
  font-size: 11pt;
  font-style: italic;
  font-weight: 400;
  line-height: 1.2;
  margin: 0 0 10mm;
}

.ci-header {
  display: flex;
  align-items: flex-start;
  justify-content: flex-start;
  gap: 0;
  width: 100%;
  margin-bottom: 4mm;
}

.ci-header-logo {
  flex: 0 0 45%;
  max-width: 45%;
}

.ci-logo {
  display: block;
  width: 68mm;
  max-width: 68mm;
  height: auto;
}

.ci-header-meta {
  flex: 1 1 auto;
  min-width: 0;
  margin-left: auto;
  padding-left: 6mm;
  padding-top: 7mm;
  text-align: left;
  font-size: 10pt;
  line-height: 1.35;
  white-space: nowrap;
}

.ci-main-title {
  margin: 0 0 3.5mm;
  text-align: center;
  font-size: 11.5pt;
  font-weight: 700;
  font-style: italic;
  line-height: 1.15;
}

.ci-cert-num {
  margin: 0 0 5.5mm;
  text-align: center;
  font-size: 11pt;
  font-weight: 700;
  line-height: 1.2;
}

.ci-section {
  width: 100%;
  margin-bottom: 2.2mm;
}

.ci-section-bar {
  box-sizing: border-box;
  width: 100%;
  height: 5mm;
  margin: 0 0 2.3mm;
  padding: 0;
  background: #d3d3d3;
  display: flex;
  align-items: center;
  justify-content: center;
  text-align: center;
  font-size: 10pt;
  line-height: 1;
}

.ci-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 4mm;
  width: 100%;
  min-height: 6.7mm;
  line-height: 1.2;
}

.ci-row-label {
  flex: 1 1 auto;
  min-width: 0;
  padding-right: 3mm;
  white-space: nowrap;
  overflow-wrap: normal;
}

.ci-row-value {
  flex: 0 0 50mm;
  min-width: 50mm;
  max-width: 50mm;
  text-align: left;
  font-weight: 400;
  text-transform: uppercase;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: clip;
}

.ci-row--compact {
  gap: 2mm;
}

.ci-row--compact .ci-row-label {
  font-size: 9.2pt;
  padding-right: 1mm;
}

.ci-row--compact .ci-row-value {
  flex-basis: 38mm;
  min-width: 38mm;
  max-width: 38mm;
}

.ci-legal {
  width: 100%;
  margin: 4.2mm 0 2.8mm;
  font-size: 10pt;
  line-height: 1.25;
}

.ci-legal p {
  margin: 0 0 2.5mm;
}

.ci-legal-arrete span {
  display: block;
  max-width: 100%;
}

.ci-place {
  margin: 0 0 1mm;
  text-align: center;
  padding-left: 0;
  font-size: 10pt;
  font-weight: 700;
}

.ci-signatures {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 22mm;
  width: 100%;
  font-size: 10pt;
}

.ci-signatures p {
  margin: 0 0 2mm;
}

.ci-sig-img {
  display: block;
  width: auto;
  height: 24mm;
  max-width: 84mm;
  margin: 1mm auto 0;
  object-fit: contain;
}

@media print {
  .ci-root {
    max-width: none !important;
    width: 100% !important;
    margin: 0 !important;
  }

  .ci-sheet {
    width: 215.9mm !important;
    height: 279.4mm !important;
    max-height: 279.4mm !important;
    padding: 2mm 14.5mm 10mm !important;
    box-shadow: none !important;
    overflow: visible !important;
    break-inside: avoid !important;
    page-break-inside: avoid !important;
  }
}
</style>

<style>
@media print {
  @page {
    size: letter portrait;
    margin: 0;
  }

  html,
  body {
    width: 215.9mm !important;
    margin: 0 !important;
    padding: 0 !important;
  }
}
</style>
