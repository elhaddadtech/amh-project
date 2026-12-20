<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    maximized
    transition-show="slide-up"
    transition-hide="slide-down"
    @update:model-value="onClose"
  >
    <q-card class="cvp-dialog-card column no-wrap full-height">
      <q-toolbar class="bg-primary text-white no-print">
        <q-toolbar-title>Certificat de vérification périodique</q-toolbar-title>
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
          download-tooltip="Télécharger le certificat en PDF (1 page A4)"
          print-tooltip="Imprimer le certificat en PDF (1 page A4)"
          @download="onDownloadPdf"
          @print="onPrint"
        />
        <q-btn flat round dense icon="close" v-close-popup>
          <q-tooltip>Fermer</q-tooltip>
        </q-btn>
      </q-toolbar>

      <q-card-section class="col scroll cvp-dialog-scroll">
        <div v-if="demandeId == null || demandeId === ''" class="text-grey-7 q-pa-lg">Aucune demande sélectionnée.</div>
        <CertificatVerificationPeriodique v-else :demande-id="demandeId" @ready="onReportReady" />
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch } from 'vue'
import CertificatVerificationPeriodique from './CertificatVerificationPeriodique.vue'
import ReportPdfActionsBar from './ReportPdfActionsBar.vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import {
  createPdfFileSaver,
  fetchCertificatVerificationPeriodiquePdfBlob,
  listAvailablePrinters,
  prefetchCertificatVerificationPeriodiquePdfBlob,
  ensurePrinterSelected,
  printPdfBlobInHiddenFrame,
} from '../../utils/ordreServicePdfActions'
import { getPrinterForDoc, setPrinterForDoc } from '../../utils/printerPreferences'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  demandeId: { type: [Number, String], default: null },
})

const emit = defineEmits(['update:modelValue'])
const notify = useNotificationStore()
const $q = useQuasar()
const reportReady = ref(false)
const pdfDownloadLoading = ref(false)
const pdfPrintLoading = ref(false)
const printersLoading = ref(false)
const printerOptions = ref([])
const DOC_TYPE = 'certificat-verification-periodique'
const selectedPrinter = ref(getPrinterForDoc(DOC_TYPE))
watch(selectedPrinter, (v) => setPrinterForDoc(DOC_TYPE, v || null))

function onReportReady(ok) {
  reportReady.value = !!ok
}

function onClose(v) {
  emit('update:modelValue', v)
}

async function onDownloadPdf() {
  if (pdfDownloadLoading.value || pdfPrintLoading.value || props.demandeId == null || props.demandeId === '') return
  pdfDownloadLoading.value = true
  try {
    const num = String(props.demandeId)
    const saver = await createPdfFileSaver(`certificat-verification-periodique-${num}.pdf`)
    if (saver.cancelled) {
      notify.info('Enregistrement annulé.')
      return
    }
    const blob = await fetchCertificatVerificationPeriodiquePdfBlob(http, props.demandeId)
    await saver.save(blob)
    notify.success('PDF enregistré (1 page A4)')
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
    const blob = await fetchCertificatVerificationPeriodiquePdfBlob(http, props.demandeId)
    await printPdfBlobInHiddenFrame(blob, { printerName: printerCheck.printerName })
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible d’imprimer le certificat')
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
  () => props.modelValue,
  (open) => {
    if (!open) reportReady.value = false
  },
)

watch(
  () => [props.modelValue, props.demandeId],
  ([open, id]) => {
    if (open && id !== null && id !== undefined && id !== '') {
      loadPrinters()
      prefetchCertificatVerificationPeriodiquePdfBlob(http, id)
    }
  },
  { immediate: true },
)
</script>

<style scoped>
.cvp-dialog-card {
  background: #eceff1;
}

.cvp-dialog-scroll {
  padding: 16px 12px 24px;
  display: flex;
  flex-direction: column;
  align-items: center;
  background: #eceff1;
}

.cvp-dialog-scroll :deep(#certificat-vp-print-root) {
  width: 100%;
}

.cvp-dialog-scroll :deep(.cvp-sheet) {
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.18);
}
</style>
