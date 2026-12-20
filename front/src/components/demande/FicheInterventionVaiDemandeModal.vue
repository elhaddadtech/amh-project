<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    maximized
    transition-show="slide-up"
    transition-hide="slide-down"
    @update:model-value="onClose"
  >
    <q-card class="fiai-dialog-card column no-wrap full-height">
      <q-toolbar class="bg-primary text-white no-print">
        <q-toolbar-title>Fiche d'intervention VAI</q-toolbar-title>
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
          download-tooltip="Télécharger la fiche d’intervention VAI en PDF"
          print-tooltip="Imprimer la fiche via PDF"
          @download="onDownloadPdf"
          @print="onPrint"
        />
        <q-btn flat round dense icon="close" v-close-popup>
          <q-tooltip>Fermer</q-tooltip>
        </q-btn>
      </q-toolbar>

      <q-card-section class="col scroll fiai-dialog-scroll">
        <div v-if="demandeId == null || demandeId === ''" class="text-grey-7 q-pa-lg">Aucune demande sélectionnée.</div>
        <FicheInterventionVai v-else :demande-id="demandeId" :refresh-key="refreshKey" />
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch } from 'vue'
import FicheInterventionVai from './FicheInterventionVai.vue'
import ReportPdfActionsBar from './ReportPdfActionsBar.vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import {
  createPdfFileSaver,
  fetchFicheInterventionVaiPdfBlob,
  listAvailablePrinters,
  prefetchFicheInterventionVaiPdfBlob,
  ensurePrinterSelected,
  printPdfBlobInHiddenFrame,
} from '../../utils/ordreServicePdfActions'
import { getPrinterForDoc, setPrinterForDoc } from '../../utils/printerPreferences'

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
const DOC_TYPE = 'fiche-intervention-vai'
const selectedPrinter = ref(getPrinterForDoc(DOC_TYPE))
watch(selectedPrinter, (v) => setPrinterForDoc(DOC_TYPE, v || null))

function onClose(v) {
  emit('update:modelValue', v)
}

async function onDownloadPdf() {
  if (pdfDownloadLoading.value || pdfPrintLoading.value || props.demandeId == null || props.demandeId === '') return
  pdfDownloadLoading.value = true
  try {
    const num = String(props.demandeId)
    const saver = await createPdfFileSaver(`fiche-intervention-vai-${num}.pdf`)
    if (saver.cancelled) {
      notify.info('Enregistrement annulé.')
      return
    }
    const blob = await fetchFicheInterventionVaiPdfBlob(http, props.demandeId)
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
    const blob = await fetchFicheInterventionVaiPdfBlob(http, props.demandeId)
    await printPdfBlobInHiddenFrame(blob, { printerName: printerCheck.printerName })
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible d’imprimer le PDF')
  } finally {
    pdfPrintLoading.value = false
  }
}

watch(
  () => [props.modelValue, props.demandeId],
  async ([open, id]) => {
    if (!open) return
    printersLoading.value = true
    try {
      printerOptions.value = await listAvailablePrinters()
    } catch {
      printerOptions.value = []
    } finally {
      printersLoading.value = false
    }
    if (id !== null && id !== undefined && id !== '') {
      prefetchFicheInterventionVaiPdfBlob(http, id)
    }
  },
  { immediate: true },
)
</script>

<style scoped>
.fiai-dialog-card {
  max-height: 100vh;
}

.fiai-dialog-scroll {
  background: #6b6b6b;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 16px 12px 24px;
}

.fiai-dialog-scroll :deep(#fiche-intervention-vai-print-root) {
  width: 100%;
  max-width: 210mm;
}

.fiai-dialog-scroll :deep(.fiai-sheet) {
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.25);
}
</style>
