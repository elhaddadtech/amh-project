<template>
  <q-dialog
    :model-value="open"
    persistent
    maximized
    transition-show="slide-up"
    transition-hide="slide-down"
    @update:model-value="onClose"
  >
    <q-card class="doc-pages-card column no-wrap full-height">
      <q-toolbar class="bg-primary text-white no-print doc-pages__toolbar">
        <div class="doc-pages__nav">
          <q-btn
            flat
            round
            dense
            icon="chevron_left"
            aria-label="Document précédent"
            :disable="currentIndex <= 0"
            @click="goRelative(-1)"
          >
            <q-tooltip>Document précédent</q-tooltip>
          </q-btn>
          <q-btn
            flat
            round
            dense
            icon="chevron_right"
            aria-label="Document suivant"
            :disable="currentIndex < 0 || currentIndex >= documentKeys.length - 1"
            @click="goRelative(1)"
          >
            <q-tooltip>Document suivant</q-tooltip>
          </q-btn>
        </div>
        <q-toolbar-title class="doc-pages__title text-ellipsis">
          {{ currentDoc?.label || 'Document' }}
          <span v-if="documentKeys.length" class="doc-pages__count">
            ({{ currentIndex + 1 }}/{{ documentKeys.length }})
          </span>
        </q-toolbar-title>
        <q-select
          v-model="selectedPrinter"
          :options="printerOptions"
          dense
          outlined
          clearable
          emit-value
          map-options
          option-label="label"
          option-value="value"
          label="Imprimante"
          class="doc-pages__printer q-ml-sm q-mr-sm"
          :loading="printersLoading"
        />
        <ReportPdfActionsBar
          class="doc-pages__actions q-mr-sm"
          :download-loading="pdfDownloadLoading"
          :print-loading="currentDoc?.isHtml ? htmlPrintLoading : pdfPrintLoading"
          :download-disabled="!currentDoc || currentDoc.isHtml || !demandeId || pdfPrintLoading"
          :print-disabled="!currentDoc || !demandeId || (currentDoc.isHtml ? !html : false) || (!currentDoc.isHtml && pdfDownloadLoading)"
          download-label="Télécharger PDF"
          :download-tooltip="currentDoc?.isHtml ? 'Téléchargement non disponible pour cette plaquette' : `Télécharger ${currentDoc?.label || 'le document'} en PDF`"
          :print-tooltip="currentDoc?.isHtml ? 'Gabarit (aperçu navigateur)' : `Imprimer ${currentDoc?.label || 'le document'} via PDF`"
          @download="onDownloadPdf"
          @print="onPrintCurrent"
        />
        <q-btn flat round dense icon="close" v-close-popup>
          <q-tooltip>Fermer</q-tooltip>
        </q-btn>
      </q-toolbar>

      <q-card-section
        class="col scroll doc-pages-scroll"
        :class="{ 'doc-pages-scroll--html': currentDoc?.isHtml }"
      >
        <div v-if="!demandeId" class="text-grey-7 q-pa-lg">Aucune demande sélectionnée.</div>
        <div v-else-if="currentDoc?.isHtml && htmlLoading && !html" class="col flex flex-center q-pa-xl">
          <q-spinner color="primary" size="48px" />
        </div>
        <div v-else-if="currentDoc?.isHtml && htmlError" class="col flex flex-center q-pa-lg text-negative">
          {{ htmlError }}
        </div>
        <iframe
          v-else-if="currentDoc?.isHtml"
          ref="iframeRef"
          class="doc-pages-iframe col"
          :srcdoc="html"
          :title="currentDoc.label"
        />
        <component
          :is="currentDoc.component"
          v-else-if="currentDoc?.component"
          :key="`${demandeId}-${currentKey}-${refreshKey}`"
          :demande-id="demandeId"
          :refresh-key="refreshKey"
          v-bind="currentDoc.props || {}"
        />
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import { useDemandeStore } from '../../stores/demande'
import ReportPdfActionsBar from './ReportPdfActionsBar.vue'
import OrdreService from './OrdreService.vue'
import RapportVerification from './RapportVerification.vue'
import RapportDemandeRejetee from './RapportDemandeRejetee.vue'
import FicheInstallation from './FicheInstallation.vue'
import FicheInterventionVai from './FicheInterventionVai.vue'
import FicheInterventionVp from './FicheInterventionVp.vue'
import CertificatInstallationProvisoire from './CertificatInstallationProvisoire.vue'
import CertificatInstallation from './CertificatInstallation.vue'
import CertificatVerificationPeriodique from './CertificatVerificationPeriodique.vue'
import {
  createPdfFileSaver,
  fetchOrdreServicePdfBlob,
  fetchRapportVerificationPdfBlob,
  fetchRapportDemandeRejeteePdfBlob,
  fetchFicheInstallationPdfBlob,
  fetchFicheInterventionVaiPdfBlob,
  fetchFicheInterventionVpPdfBlob,
  fetchCertificatInstallationProvisoirePdfBlob,
  fetchCertificatInstallationPdfBlob,
  fetchCertificatVerificationPeriodiquePdfBlob,
  fetchPlaquetteControleVpHtml,
  getCachedPlaquetteControleVpHtml,
  fetchPlaquetteInstallationHtml,
  getCachedPlaquetteInstallationHtml,
  listAvailablePrinters,
  ensurePrinterSelected,
  printPdfBlobInHiddenFrame,
} from '../../utils/ordreServicePdfActions'
import { getPrinterForDoc, setPrinterForDoc } from '../../utils/printerPreferences'

const props = defineProps({
  open: { type: Boolean, default: false },
  demandeId: { type: [Number, String], default: null },
  documentKeys: { type: Array, default: () => [] },
  initialKey: { type: String, default: null },
  refreshKey: { type: [Number, String], default: 0 },
})

const emit = defineEmits(['update:open'])
const notify = useNotificationStore()
const demandeStore = useDemandeStore()
const $q = useQuasar()

const iframeRef = ref(null)
const currentKey = ref(null)
const printerOptions = ref([])
const printersLoading = ref(false)
const selectedPrinter = ref(null)
const pdfDownloadLoading = ref(false)
const pdfPrintLoading = ref(false)
const html = ref('')
const htmlLoading = ref(false)
const htmlError = ref('')
const htmlPrintLoading = ref(false)
let initialLoadDone = false

const DOCS = {
  'ordre-service': {
    label: 'Ordre de service',
    component: OrdreService,
    props: { hideToolbar: true },
    docType: 'ordre-service',
    fetchPdf: fetchOrdreServicePdfBlob,
  },
  'rapport-demande-rejetee': {
    label: 'Rapport de demande rejetée',
    component: RapportDemandeRejetee,
    docType: 'rapport-demande-rejetee',
    fetchPdf: fetchRapportDemandeRejeteePdfBlob,
  },
  'rapport-verification': {
    label: 'Rapport de vérification',
    component: RapportVerification,
    docType: 'rapport-verification',
    fetchPdf: fetchRapportVerificationPdfBlob,
  },
  'fiche-installation': {
    label: "Fiche d'installation",
    component: FicheInstallation,
    docType: 'fiche-installation',
    fetchPdf: fetchFicheInstallationPdfBlob,
  },
  'fiche-intervention-vai': {
    label: "Fiche d'intervention VAI",
    component: FicheInterventionVai,
    docType: 'fiche-intervention-vai',
    fetchPdf: fetchFicheInterventionVaiPdfBlob,
  },
  'fiche-intervention-vp': {
    label: "Fiche d'intervention VP",
    component: FicheInterventionVp,
    docType: 'fiche-intervention-vp',
    fetchPdf: fetchFicheInterventionVpPdfBlob,
  },
  'plaquette-installation': {
    label: "Plaquette d'installation",
    docType: 'plaquette-installation',
    isHtml: true,
    fetchHtml: fetchPlaquetteInstallationHtml,
    getCachedHtml: getCachedPlaquetteInstallationHtml,
  },
  'certificat-installation-provisoire': {
    label: "Certificat provisoire d'installation",
    component: CertificatInstallationProvisoire,
    docType: 'certificat-installation-provisoire',
    fetchPdf: fetchCertificatInstallationProvisoirePdfBlob,
  },
  'certificat-installation': {
    label: "Certificat d'installation",
    component: CertificatInstallation,
    docType: 'certificat-installation',
    fetchPdf: fetchCertificatInstallationPdfBlob,
  },
  'certificat-verification-periodique': {
    label: 'Certificat de vérification périodique',
    component: CertificatVerificationPeriodique,
    docType: 'certificat-verification-periodique',
    fetchPdf: fetchCertificatVerificationPeriodiquePdfBlob,
  },
  'plaquette-controle-vp': {
    label: 'Plaquette de contrôle',
    docType: 'plaquette-controle-vp',
    isHtml: true,
    fetchHtml: fetchPlaquetteControleVpHtml,
    getCachedHtml: getCachedPlaquetteControleVpHtml,
  },
}

const currentDoc = computed(() => (currentKey.value ? DOCS[currentKey.value] || null : null))
const currentIndex = computed(() => props.documentKeys.indexOf(currentKey.value))

function onClose(v) {
  emit('update:open', v)
}

function goRelative(delta) {
  const next = props.documentKeys[currentIndex.value + delta]
  if (next) currentKey.value = next
}

async function loadPrinters() {
  if (printersLoading.value) return
  printersLoading.value = true
  try {
    const names = await listAvailablePrinters()
    printerOptions.value = names.map((n) => ({ label: n, value: n }))
  } catch {
    printerOptions.value = []
  } finally {
    printersLoading.value = false
  }
}

async function loadCurrentHtml() {
  const doc = currentDoc.value
  html.value = ''
  htmlError.value = ''
  if (!doc?.isHtml || props.demandeId == null || props.demandeId === '') return
  // HTML déjà présent dans le store Pinia (chargé avec le détail) → affichage immédiat.
  const storedHtml = demandeStore.getDemandeDocument(props.demandeId, currentKey.value)
  if (typeof storedHtml === 'string' && storedHtml !== '') {
    html.value = storedHtml
    htmlLoading.value = false
    return
  }
  const seed = doc.getCachedHtml ? doc.getCachedHtml(props.demandeId) : null
  if (seed != null) {
    html.value = seed
    htmlLoading.value = false
    return
  }
  htmlLoading.value = true
  try {
    html.value = await doc.fetchHtml(http, props.demandeId, { embed: true, fresh: false })
  } catch (e) {
    const msg =
      e?.response?.data?.message ||
      (typeof e?.response?.data === 'string' ? e.response.data : null) ||
      e?.message ||
      'Impossible de charger la plaquette'
    htmlError.value = msg
    notify.error(msg)
  } finally {
    htmlLoading.value = false
  }
}

async function onDownloadPdf() {
  const doc = currentDoc.value
  if (!doc?.fetchPdf || pdfDownloadLoading.value || pdfPrintLoading.value) return
  if (props.demandeId == null || props.demandeId === '') return
  pdfDownloadLoading.value = true
  try {
    const num = String(props.demandeId).replace(/[^a-zA-Z0-9_.-]+/g, '-')
    const saver = await createPdfFileSaver(`${currentKey.value}-${num}.pdf`)
    if (saver.cancelled) {
      notify.info('Enregistrement annulé.')
      return
    }
    const blob = await doc.fetchPdf(http, props.demandeId)
    await saver.save(blob)
    notify.success('PDF enregistré')
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible de générer le PDF')
  } finally {
    pdfDownloadLoading.value = false
  }
}

async function onPrintPdf() {
  const doc = currentDoc.value
  if (!doc?.fetchPdf || pdfPrintLoading.value || pdfDownloadLoading.value) return
  if (props.demandeId == null || props.demandeId === '') return
  pdfPrintLoading.value = true
  try {
    const printerCheck = await ensurePrinterSelected($q, doc.docType ? selectedPrinter.value || null : null)
    if (printerCheck.cancelled) return
    if (doc.docType && printerCheck.printerName && printerCheck.printerName !== selectedPrinter.value) {
      selectedPrinter.value = printerCheck.printerName
    }
    const blob = await doc.fetchPdf(http, props.demandeId)
    await printPdfBlobInHiddenFrame(blob, {
      printerName: printerCheck.printerName,
    })
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible d’imprimer le PDF')
  } finally {
    pdfPrintLoading.value = false
  }
}

function onPrintCurrent() {
  if (currentDoc.value?.isHtml) onPrintHtml()
  else onPrintPdf()
}

async function onPrintHtml() {
  const w = iframeRef.value?.contentWindow
  if (!w) return
  htmlPrintLoading.value = true
  try {
    const docType = currentDoc.value?.docType || null
    const printerCheck = await ensurePrinterSelected($q, docType ? selectedPrinter.value || null : null)
    if (printerCheck.cancelled) return
    if (docType && printerCheck.printerName && printerCheck.printerName !== selectedPrinter.value) {
      selectedPrinter.value = printerCheck.printerName
    }
    w.focus()
    w.print()
  } catch (e) {
    notify.error(e?.message || 'Impossible d’ouvrir l’impression')
  } finally {
    setTimeout(() => {
      htmlPrintLoading.value = false
    }, 400)
  }
}

watch(
  () => [props.open, props.initialKey, props.documentKeys],
  ([open]) => {
    if (!open) {
      currentKey.value = null
      html.value = ''
      htmlError.value = ''
      return
    }
    if (!initialLoadDone) {
      initialLoadDone = true
      loadPrinters()
    }
    const keys = props.documentKeys || []
    if (props.initialKey && keys.includes(props.initialKey)) {
      currentKey.value = props.initialKey
    } else if (!keys.includes(currentKey.value)) {
      currentKey.value = keys[0] || null
    }
  },
  { immediate: true },
)

watch(currentKey, (key) => {
  const doc = key ? DOCS[key] : null
  selectedPrinter.value = doc?.docType ? getPrinterForDoc(doc.docType) : null
  pdfDownloadLoading.value = false
  pdfPrintLoading.value = false
  if (doc?.isHtml) loadCurrentHtml()
  else {
    html.value = ''
    htmlError.value = ''
    htmlLoading.value = false
  }
})

watch(selectedPrinter, (v) => {
  const docType = currentDoc.value?.docType
  if (docType) setPrinterForDoc(docType, v || null)
})
</script>

<style scoped>
.doc-pages-card {
  background: #eceff1;
}

.doc-pages__toolbar {
  flex-shrink: 0;
  flex-wrap: wrap;
  gap: 4px;
}

.doc-pages__nav {
  display: flex;
  align-items: center;
  flex: 0 0 auto;
  width: 72px;
}

.doc-pages__title {
  font-size: 1.05rem;
  font-weight: 600;
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.doc-pages__printer {
  flex: 0 0 auto;
  width: 240px;
}

.doc-pages__actions {
  flex: 0 0 auto;
}

.doc-pages__count {
  opacity: 0.8;
  font-size: 0.85rem;
  font-weight: 400;
  white-space: nowrap;
}

.doc-pages-scroll {
  padding: 12px 16px 24px;
  display: flex;
  flex-direction: column;
  align-items: center;
  color: #1a1a1a;
}

.doc-pages-scroll--html {
  padding: 0;
  align-items: stretch;
  overflow: hidden;
}

.doc-pages-iframe {
  width: 100%;
  min-height: 0;
  flex: 1 1 auto;
  border: 0;
  background: #eceff1;
}

@media print {
  .no-print {
    display: none !important;
  }

  .doc-pages-card {
    background: #fff !important;
    box-shadow: none !important;
    max-height: none !important;
    height: auto !important;
    min-height: 0 !important;
    overflow: visible !important;
  }

  .doc-pages-scroll {
    padding: 0 !important;
    overflow: visible !important;
    max-height: none !important;
    height: auto !important;
    display: block !important;
    align-items: stretch !important;
  }

  .q-card__section {
    overflow: visible !important;
    max-height: none !important;
  }
}
</style>

<style>
@media print {
  .q-dialog__backdrop {
    display: none !important;
  }

  .q-dialog {
    position: static !important;
    padding: 0 !important;
  }

  .q-dialog__inner {
    max-width: none !important;
    max-height: none !important;
    height: auto !important;
    overflow: visible !important;
  }

  .q-dialog__inner > div {
    max-height: none !important;
    overflow: visible !important;
  }
}
</style>
