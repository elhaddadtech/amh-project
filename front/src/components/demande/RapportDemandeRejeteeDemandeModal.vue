<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    maximized
    transition-show="slide-up"
    transition-hide="slide-down"
    @update:model-value="onClose"
  >
    <q-card class="rdr-dialog-card column no-wrap full-height">
      <q-toolbar class="bg-primary text-white no-print">
        <q-toolbar-title>Rapport de demande rejetée (EN-VER-REJ)</q-toolbar-title>
        <q-space />
        <q-select
          v-if="printerOptions.length"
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
          class="q-mr-sm"
          style="min-width: 220px"
          :loading="printersLoading"
        />
        <ReportPdfActionsBar
          class="q-mr-sm"
          :download-loading="pdfDownloadLoading"
          :print-loading="pdfPrintLoading"
          :download-disabled="!demandeId || pdfPrintLoading"
          :print-disabled="!demandeId || pdfDownloadLoading"
          download-tooltip="Télécharger le rapport en PDF"
          print-tooltip="Imprimer via PDF (ou aperçu navigateur si le PDF échoue)"
          @download="onDownloadPdf"
          @print="onPrint"
        />
        <q-btn flat round dense icon="close" v-close-popup>
          <q-tooltip>Fermer</q-tooltip>
        </q-btn>
      </q-toolbar>

      <q-card-section class="col scroll rdr-dialog-scroll">
        <div v-if="demandeId == null || demandeId === ''" class="text-grey-7 q-pa-lg">Aucune demande sélectionnée.</div>
        <RapportDemandeRejetee
          v-else
          :demande-id="demandeId"
          :refresh-key="refreshKey"
          @ready="onReportReady"
        />
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch, nextTick } from 'vue'
import RapportDemandeRejetee from './RapportDemandeRejetee.vue'
import ReportPdfActionsBar from './ReportPdfActionsBar.vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import {
  createPdfFileSaver,
  fetchRapportDemandeRejeteePdfBlob,
  listAvailablePrinters,
  prefetchRapportDemandeRejeteePdfBlob,
  ensurePrinterSelected,
  printPdfBlobInHiddenFrame,
} from '../../utils/ordreServicePdfActions'
import { getPrinterForDoc, setPrinterForDoc } from '../../utils/printerPreferences'

const PRINT_HTML_CLASS = 'print-rapport-demande-rejetee-only'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  demandeId: { type: [Number, String], default: null },
  refreshKey: { type: [Number, String], default: 0 },
})

const emit = defineEmits(['update:modelValue'])
const notify = useNotificationStore()
const $q = useQuasar()
const reportReady = ref(false)
const pdfPrintLoading = ref(false)
const pdfDownloadLoading = ref(false)
const printersLoading = ref(false)
const printerOptions = ref([])
const DOC_TYPE = 'rapport-demande-rejetee'
const selectedPrinter = ref(getPrinterForDoc(DOC_TYPE))
watch(selectedPrinter, (v) => setPrinterForDoc(DOC_TYPE, v || null))

function onReportReady(ok) {
  reportReady.value = !!ok
}

function onClose(v) {
  emit('update:modelValue', v)
}

function clearPrintIsolation() {
  document.documentElement.classList.remove(PRINT_HTML_CLASS)
  const el = document.getElementById('rapport-demande-rejetee-print-root')
  if (el) {
    el.removeAttribute('data-print-active')
  }
}

/**
 * Impression navigateur : une seule zone visible (feuille), styles globaux dans style.css.
 */
async function printBrowserIsolated() {
  await nextTick()
  const el = document.getElementById('rapport-demande-rejetee-print-root')
  if (el) {
    el.setAttribute('data-print-active', 'true')
  }
  document.documentElement.classList.add(PRINT_HTML_CLASS)

  const cleanup = () => {
    clearPrintIsolation()
    window.removeEventListener('afterprint', cleanup)
  }
  window.addEventListener('afterprint', cleanup)

  requestAnimationFrame(() => {
    try {
      window.print()
    } catch {
      cleanup()
      window.removeEventListener('afterprint', cleanup)
      notify.error('Impossible d’ouvrir la boîte d’impression.')
      return
    }
    setTimeout(() => {
      if (document.documentElement.classList.contains(PRINT_HTML_CLASS)) {
        cleanup()
      }
    }, 2500)
  })
}

async function onPrint() {
  if (pdfPrintLoading.value || pdfDownloadLoading.value || props.demandeId == null || props.demandeId === '') return
  pdfPrintLoading.value = true
  try {
    const printerCheck = await ensurePrinterSelected($q, selectedPrinter.value || null)
    if (printerCheck.cancelled) return
    if (printerCheck.printerName && printerCheck.printerName !== selectedPrinter.value) {
      selectedPrinter.value = printerCheck.printerName
    }
    const blob = await fetchRapportDemandeRejeteePdfBlob(http, props.demandeId)
    await printPdfBlobInHiddenFrame(blob, { printerName: printerCheck.printerName })
  } catch (e) {
    if (!reportReady.value) {
      notify.error(
        e?.message || e?.response?.data?.message || 'Impossible d’imprimer. Ouvrez le rapport puis réessayez.',
      )
      return
    }
    notify.warning('Impression PDF indisponible : utilisation de l’aperçu navigateur (document seul, A4).')
    await printBrowserIsolated()
  } finally {
    pdfPrintLoading.value = false
  }
}

async function onDownloadPdf() {
  if (pdfDownloadLoading.value || pdfPrintLoading.value || props.demandeId == null || props.demandeId === '') return
  pdfDownloadLoading.value = true
  try {
    const num = String(props.demandeId)
    const saver = await createPdfFileSaver(`rapport-demande-rejetee-${num}.pdf`)
    if (saver.cancelled) {
      notify.info('Enregistrement annulé.')
      return
    }
    const blob = await fetchRapportDemandeRejeteePdfBlob(http, props.demandeId)
    await saver.save(blob)
    notify.success('PDF enregistré.')
  } catch (e) {
    notify.error(e?.message || 'Impossible de générer le PDF.')
  } finally {
    pdfDownloadLoading.value = false
  }
}

async function loadPrinters() {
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

watch(
  () => props.modelValue,
  (open) => {
    if (!open) {
      reportReady.value = false
      clearPrintIsolation()
    }
  },
)

watch(
  () => [props.modelValue, props.demandeId, props.refreshKey],
  ([open, id]) => {
    if (open && id !== null && id !== undefined && id !== '') {
      loadPrinters()
      prefetchRapportDemandeRejeteePdfBlob(http, id)
    }
  },
  { immediate: true },
)
</script>

<style scoped>
.rdr-dialog-card {
  background: #eceff1;
}

.rdr-dialog-scroll {
  padding: 12px 16px 24px;
}

@media print {
  .no-print {
    display: none !important;
  }

  .rdr-dialog-card {
    background: #fff !important;
    box-shadow: none !important;
    max-height: none !important;
    height: auto !important;
    min-height: 0 !important;
    overflow: visible !important;
  }

  .rdr-dialog-scroll {
    padding: 0 !important;
    overflow: visible !important;
    max-height: none !important;
    height: auto !important;
  }

  .q-card__section {
    overflow: visible !important;
    max-height: none !important;
  }
}
</style>

<style>
@media print {
  @page {
    size: A4 portrait;
    margin: 8mm;
  }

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
