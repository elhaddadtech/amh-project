<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    maximized
    transition-show="slide-up"
    transition-hide="slide-down"
    @update:model-value="onClose"
  >
    <q-card class="rv-dialog-card column no-wrap full-height">
      <q-toolbar class="bg-primary text-white no-print">
        <q-toolbar-title>Rapport de vérification</q-toolbar-title>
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
          style="min-width: 240px"
          :loading="printersLoading"
        />
        <ReportPdfActionsBar
          class="q-mr-sm"
          :download-loading="pdfDownloadLoading"
          :print-loading="pdfPrintLoading"
          :download-disabled="!demandeId || pdfPrintLoading"
          :print-disabled="!demandeId || pdfDownloadLoading"
          download-tooltip="Télécharger le rapport de vérification en PDF"
          print-tooltip="Imprimer le rapport via PDF"
          @download="onDownloadPdf"
          @print="onPrint"
        />
        <q-btn flat round dense icon="close" v-close-popup>
          <q-tooltip>Fermer</q-tooltip>
        </q-btn>
      </q-toolbar>

      <q-card-section class="col scroll rv-dialog-scroll">
        <div v-if="demandeId == null || demandeId === ''" class="text-grey-7 q-pa-lg">Aucune demande sélectionnée.</div>
        <RapportVerification v-else :key="reportViewKey" :demande-id="demandeId" :refresh-key="refreshKey" />
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch } from 'vue'
import RapportVerification from './RapportVerification.vue'
import ReportPdfActionsBar from './ReportPdfActionsBar.vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import {
  createPdfFileSaver,
  fetchRapportVerificationPdfBlob,
  listAvailablePrinters,
  prefetchRapportVerificationPdfBlob,
  ensurePrinterSelected,
  printPdfBlobInHiddenFrame,
} from '../../utils/ordreServicePdfActions'
import { getPrinterForDoc, setPrinterForDoc } from '../../utils/printerPreferences'
import { invalidateDemandeReportDataCacheByDemandeId } from '../../utils/demandeReportDataCache'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  demandeId: { type: [Number, String], default: null },
  refreshKey: { type: [Number, String], default: 0 },
})

const emit = defineEmits(['update:modelValue'])
const notify = useNotificationStore()
const $q = useQuasar()
const pdfDownloadLoading = ref(false)
const pdfPrintLoading = ref(false)
const printersLoading = ref(false)
const printerOptions = ref([])
const DOC_TYPE = 'rapport-verification'
const selectedPrinter = ref(getPrinterForDoc(DOC_TYPE))
watch(selectedPrinter, (v) => setPrinterForDoc(DOC_TYPE, v || null))
const reportViewKey = ref(0)

function onClose(v) {
  emit('update:modelValue', v)
}

async function onDownloadPdf() {
  if (pdfDownloadLoading.value || pdfPrintLoading.value || props.demandeId == null || props.demandeId === '') return
  pdfDownloadLoading.value = true
  try {
    const num = String(props.demandeId)
    const saver = await createPdfFileSaver(`rapport-verification-${num}.pdf`)
    if (saver.cancelled) {
      notify.info('Enregistrement annulé.')
      return
    }
    const blob = await fetchRapportVerificationPdfBlob(http, props.demandeId)
    await saver.save(blob)
    notify.success('PDF enregistré')
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible de générer le PDF')
  } finally {
    pdfDownloadLoading.value = false
  }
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
    const blob = await fetchRapportVerificationPdfBlob(http, props.demandeId)
    await printPdfBlobInHiddenFrame(blob, { printerName: printerCheck.printerName })
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible d’imprimer le rapport')
  } finally {
    pdfPrintLoading.value = false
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
  () => [props.modelValue, props.demandeId, props.refreshKey],
  ([open, id]) => {
    if (open && id !== null && id !== undefined && id !== '') {
      invalidateDemandeReportDataCacheByDemandeId(id)
      reportViewKey.value += 1
      loadPrinters()
      prefetchRapportVerificationPdfBlob(http, id)
    }
  },
  { immediate: true },
)
</script>

<style scoped>
.rv-dialog-card {
  background: #eceff1;
}

.rv-dialog-scroll {
  padding: 12px 16px 24px;
  display: flex;
  flex-direction: column;
  align-items: center;
}

@media print {
  .no-print {
    display: none !important;
  }

  .rv-dialog-card {
    background: #fff !important;
    box-shadow: none !important;
    max-height: none !important;
    height: auto !important;
    min-height: 0 !important;
    overflow: visible !important;
  }

  .rv-dialog-scroll {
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
