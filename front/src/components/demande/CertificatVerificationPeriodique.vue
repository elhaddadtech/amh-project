<template>
  <div id="certificat-vp-print-root" class="cvp-root">
    <div v-if="loading" class="flex flex-center q-pa-lg">
      <q-spinner color="primary" size="40px" />
    </div>

    <div v-else-if="c" class="cvp-sheet">
      <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.certificateVpLogo)" alt="AMH contrôle" class="cvp-logo" />
      <div class="cvp-ref-vertical">{{ docRef }}</div>

      <header class="cvp-head">
        <p class="cvp-doc-subtitle">{{ c.document?.titre || 'Vérification périodique des chronotachygraphe' }}</p>
        <div class="cvp-head-meta">
          <div>{{ agrementLine }}</div>
          <div>{{ marqueLine }}</div>
        </div>
        <h1>CERTIFICAT DE VERIFICATION PERIODIQUE</h1>
        <p class="cvp-cert-num">N° <span class="cvp-cert-dots">{{ numeroCertificatAffiche }}</span></p>
      </header>

      <div class="cvp-main">
      <section class="cvp-block">
        <div class="cvp-section-bar">Informations sur le Propriétaire du Véhicule</div>
        <CvpField label="Nom ou raison sociale du propriétaire du véhicule" :value="c.client?.nom" />
      </section>

      <section class="cvp-block">
        <div class="cvp-section-bar">Informations sur le véhicule</div>
        <CvpField label="Numéro d'immatriculation du véhicule" :value="c.vehicule?.immatriculation" />
        <CvpField label="Numéro de chassis du véhicule" :value="c.vehicule?.numero_chassis" />
        <CvpField label="Coefficient caractéristique du véhicule w (tr/km ou imp/km)" :value="c.vehicule?.coefficient_w" integer />
        <CvpField
          label='Circonférence effective des pneumatiques des roues motrices du véhicule, "l"(mm)'
          :value="c.vehicule?.circonference_l_mm"
          integer
        />
        <CvpField label="Dimensions des roues motrices" :value="c.vehicule?.pneus_dimensions" />
      </section>

      <section class="cvp-block">
        <div class="cvp-section-bar">Informations sur l'instrument</div>
        <CvpField label="Numéro de la décision d'approbation de modèle" :value="chrono.numero_homologation" />
        <CvpField label="Modèle / Type" :value="chrono.type_modele" />
        <CvpField label="Marque de l'instrument" :value="chrono.marque" />
        <CvpField label="N° de série de l'instrument" :value="chrono.numero_serie" />
        <CvpField label="La constant &quot;k&quot; de l'instrument (tr/km, imp/km)" :value="chrono.constante_k" integer />
        <CvpField label="La vitesse maximale de l'instrument (km/h)" :value="chrono.v_max_kmh" />
      </section>

      <table class="cvp-ctrl-table" aria-label="Contrôles de vérification">
        <tbody>
          <tr>
            <th>La plaquette d'installation ou contrôle</th>
            <td>{{ displayVal(c.controles?.plaque_ou_controle) }}</td>
            <th>L'état du chronotachygraphe</th>
            <td>{{ displayVal(c.controles?.etat_chronotachygraphe) }}</td>
          </tr>
          <tr>
            <th>L'intégrité des scellements</th>
            <td>{{ displayVal(c.controles?.integrite_scellements) }}</td>
            <th>La circonférence des pneus</th>
            <td>{{ displayVal(c.controles?.circonference_pneus) }}</td>
          </tr>
        </tbody>
      </table>

      <div class="cvp-legal">
        <p>{{ texteArrete }}</p>
        <p>{{ c.validite }}</p>
      </div>

      <div class="cvp-place">
        <span>A<span class="cvp-place-dot">.</span> <span class="cvp-place-dots">{{ c.lieu_emission || '' }}</span></span>
        <span>le : <span class="cvp-place-dots">{{ c.date_emission || '' }}</span></span>
      </div>

      <div class="cvp-signatures">
        <div>
          <p>Signature de l'agent vérificateur :</p>
          <img v-if="sigVerif" :src="sigVerif" alt="" class="cvp-sig-img amh-report-signature-img" />
        </div>
        <div>
          <p>Signature du service concerné :</p>
          <img v-if="sigService" :src="sigService" alt="" class="cvp-sig-img amh-report-signature-img" />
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
import { formatCertificatMetrologieEntier } from '../../utils/certificatMetrologieDisplay'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../../utils/centreAssets'

const props = defineProps({
  demandeId: { type: [Number, String], required: true },
})

const emit = defineEmits(['ready'])
const demandeStore = useDemandeStore()

const CvpField = defineComponent({
  name: 'CvpField',
  props: {
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
    integer: { type: Boolean, default: false },
  },
  setup(fieldProps) {
    const text = computed(() => {
      const v = fieldProps.value
      if (v === null || v === undefined || String(v).trim() === '' || v === '—') return ''
      if (fieldProps.integer) return formatCertificatMetrologieEntier(v)
      return String(v)
    })

    return () =>
      h('div', { class: 'cvp-field-row' }, [
        h('span', { class: 'cvp-field-label' }, `-${fieldProps.label}`),
        h('span', { class: 'cvp-field-dots' }, text.value),
      ])
  },
})

const c = ref(null)
const loading = ref(false)
const loadError = ref('')

const sigVerif = computed(() => c.value?.signatures?.verificateur || null)
const sigService = computed(() => c.value?.signatures?.service || null)

function normalizeDocVersion(v) {
  const compact = String(v || 'V 01').replace(/\s+/g, '').toUpperCase()
  const m = compact.match(/^V(\d+)$/)
  if (/^\d+$/.test(compact)) return `V ${compact.padStart(2, '0')}`
  return m ? `V ${m[1].padStart(2, '0')}` : compact.replace(/^V/, 'V ') || 'V 01'
}

const docRef = computed(() => {
  const ref = String(c.value?.document?.reference || 'EN-VER-10').trim() || 'EN-VER-10'
  return `${ref} ${normalizeDocVersion(c.value?.document?.version)}`
})

const numeroCertificatAffiche = computed(() =>
  formatCertificatNumeroAffichage(c.value?.entete?.numero_certificat) || '',
)

const marqueIdentification = computed(() => {
  const raw = String(c.value?.document?.marque_identification || '').trim()
  return raw.replace(/^Marque d.identification\s*:?\s*/iu, '').trim() || 'A.M.H.C'
})

const agrementLine = computed(
  () => `Agrément d'installation N° ${agrementNumero.value} du ${agrementDate.value}`,
)

const marqueLine = computed(
  () => `Marque d’identification :              ${marqueIdentification.value}`,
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

const chrono = computed(() => {
  const x = c.value?.chronotachygraphe
  const pick = (k) => {
    if (!x || typeof x !== 'object') return ''
    const v = x[k]
    return v != null && String(v).trim() !== '' && v !== '—' ? String(v) : ''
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

const texteArrete = computed(
  () =>
    c.value?.texte_arrete ||
    "Les essais de cette vérification ont été effectués conformément aux dispositions de l'arrêté du Ministre de l'Industrie, du Commerce, de l'Economie Verte et Numérique n°2399-20 du 6 safar 1442(24 septembre 2020) relatif aux chronotachygraphes.",
)

function displayVal(v) {
  if (v === null || v === undefined || v === '' || v === '—') return ''
  return String(v)
}

async function load() {
  const id = props.demandeId
  if (id == null || id === '') {
    c.value = null
    return
  }
  const stored = demandeStore.getDemandeDocument(id, 'certificat-verification-periodique')
  if (stored != null) {
    c.value = stored?.data ?? stored
    loading.value = false
    loadError.value = ''
    emit('ready', !!c.value)
    return
  }
  const url = `/demandes/${id}/certificat-verification-periodique`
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
    emit('ready', !!c.value)
  } catch (e) {
    if (seed == null && c.value == null) {
      loadError.value = e?.response?.data?.message || e?.message || 'Erreur de chargement'
    }
    emit('ready', !!c.value)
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
/*
 * Feuille A4 fixe 210×297 mm — en-tête + corps positionnés, une seule page (aperçu / impression).
 */
.cvp-root {
  width: 100%;
  max-width: 210mm;
  margin: 0 auto;
  color: #000;
}

.cvp-sheet {
  position: relative;
  box-sizing: border-box;
  width: 210mm;
  height: 297mm;
  max-height: 297mm;
  overflow: hidden;
  margin: 0 auto;
  padding: 0;
  background: #fff;
  color: #000;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 9pt;
  line-height: 1.2;
}

.cvp-logo {
  position: absolute;
  top: 10mm;
  left: 15.5mm;
  width: 58mm;
  max-height: 23mm;
  height: auto;
  object-fit: contain;
  object-position: left top;
}

.cvp-ref-vertical {
  position: absolute;
  top: 9mm;
  right: 10mm;
  transform: rotate(-90deg);
  transform-origin: right top;
  font-family: "Arial MT", Arial, Helvetica, sans-serif;
  font-size: 10pt;
  font-weight: 700;
  white-space: nowrap;
}

.cvp-head {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 72mm;
  margin: 0;
  padding: 0;
}

.cvp-doc-subtitle {
  position: absolute;
  top: 33mm;
  left: 15.5mm;
  width: 58mm;
  margin: 0;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 6pt;
  font-weight: 400;
  line-height: 1.2;
  text-align: center;
  white-space: nowrap;
}

.cvp-head-meta {
  position: absolute;
  top: 42mm;
  left: 108mm;
  right: 12mm;
  text-align: left;
  font-family: "Arial MT", Arial, Helvetica, sans-serif;
  font-size: 9pt;
  font-weight: 700;
  line-height: 1.3;
}

.cvp-head-meta div {
  margin: 0;
  white-space: nowrap;
}

.cvp-head h1 {
  position: absolute;
  top: 58.5mm;
  left: 0;
  width: 100%;
  margin: 0;
  font-size: 10.6pt;
  font-weight: 700;
  font-style: italic;
  line-height: 1.1;
  text-align: center;
  white-space: nowrap;
}

.cvp-cert-num {
  position: absolute;
  top: 64.2mm;
  left: 0;
  width: 100%;
  margin: 0;
  font-size: 10.6pt;
  font-weight: 700;
  line-height: 1.1;
  text-align: center;
}

.cvp-cert-dots,
.cvp-place-dots {
  display: inline-block;
  min-height: 9px;
  padding: 0 2px;
  vertical-align: baseline;
  font-weight: 700;
  text-transform: uppercase;
}

.cvp-place-dots {
  font-weight: 700;
}

.cvp-cert-dots {
  min-width: 22mm;
  text-align: center;
}

/* Corps du certificat : zone utile A4 sous l'en-tête */
.cvp-main {
  position: absolute;
  top: 72mm;
  left: 14.5mm;
  width: 181mm;
  height: 215mm;
  overflow: hidden;
}

.cvp-block {
  margin: 0 0 1.2mm;
}

.cvp-section-bar {
  height: 4mm;
  margin: 0 0 2.1mm;
  background: #d3d3d3;
  text-align: center;
  font-size: 8.2pt;
  line-height: 4mm;
  font-weight: 400;
}

.cvp-field-row {
  display: grid;
  grid-template-columns: 136mm 37mm;
  column-gap: 8mm;
  align-items: baseline;
  min-height: 8.2mm;
  white-space: nowrap;
}

.cvp-field-label {
  min-width: 0;
}

.cvp-field-dots {
  width: 37mm;
  min-width: 10mm;
  min-height: 10px;
  padding: 0 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  text-align: left;
  text-transform: uppercase;
}

.cvp-ctrl-table {
  width: 100%;
  border-collapse: collapse;
  margin: 4.4mm 0 4mm;
  font-size: 7.7pt;
  line-height: 1.15;
}

.cvp-ctrl-table th,
.cvp-ctrl-table td {
  border: 1px solid #000;
  padding: 1px 3px;
  vertical-align: middle;
}

.cvp-ctrl-table th {
  width: 28%;
  font-weight: 700;
  text-align: left;
  white-space: nowrap;
}

.cvp-ctrl-table td {
  width: 22%;
  text-align: center;
  text-transform: uppercase;
}

.cvp-legal {
  margin: 0 0 10mm;
  font-size: 7.8pt;
  line-height: 1.12;
  text-align: justify;
}

.cvp-legal p {
  margin: 0 0 8mm;
}

.cvp-legal p:last-child {
  margin-bottom: 0;
}

.cvp-place {
  display: block;
  text-align: center;
  margin-bottom: 8.5mm;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 8.5pt;
  font-weight: 700;
}

.cvp-place-dot {
  margin-right: 1px;
}

.cvp-place-gap {
  display: none;
  width: 0;
}

.cvp-place-dots {
  min-width: 0;
}

.cvp-signatures {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 34mm;
  font-size: 8.3pt;
}

.cvp-signatures p {
  margin: 0 0 2mm;
}

.cvp-sig-img {
  display: block;
  width: auto;
  max-width: 58mm;
  max-height: 18mm;
  margin: 0 auto;
  object-fit: contain;
}

@media print {
  .cvp-root {
    max-width: none !important;
    width: 100% !important;
    margin: 0 !important;
  }

  .cvp-sheet {
    width: 210mm !important;
    height: 297mm !important;
    max-height: 297mm !important;
    padding: 0 !important;
    overflow: hidden !important;
    box-shadow: none !important;
  }

  .cvp-section-bar {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
}
</style>

<style>
@font-face {
  font-family: "Arial MT";
  src: url("/fonts/arialmt-bold.ttf") format("truetype");
  font-weight: 700;
  font-style: normal;
}

@media print {
  @page {
    size: A4 portrait;
    margin: 0;
  }

  html.print-certificat-vp-only,
  html.print-certificat-vp-only body {
    width: 210mm !important;
    height: 297mm !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
  }
}
</style>
