<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    maximized
    transition-show="slide-up"
    transition-hide="slide-down"
    @update:model-value="onClose"
  >
    <q-card class="ordre-dialog-card column no-wrap full-height">
      <q-toolbar class="bg-primary text-white no-print">
        <q-toolbar-title>Ordre de service</q-toolbar-title>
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
          download-tooltip="Télécharger l’ordre de service en PDF"
          print-tooltip="Imprimer l’ordre de service (PDF)"
          @download="onDownloadPdf"
          @print="onPrintPdf"
        />
        <q-btn flat round dense icon="close" v-close-popup>
          <q-tooltip>Fermer</q-tooltip>
        </q-btn>
      </q-toolbar>

      <q-card-section class="col scroll ordre-dialog-scroll">
        <div v-if="demandeId == null || demandeId === ''" class="text-grey-7 q-pa-lg">Aucune demande sélectionnée.</div>
        <OrdreService v-else :demande-id="demandeId" hide-toolbar />
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch } from 'vue'
import OrdreService from './OrdreService.vue'
import ReportPdfActionsBar from './ReportPdfActionsBar.vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import {
  createPdfFileSaver,
  fetchOrdreServicePdfBlob,
  listAvailablePrinters,
  prefetchOrdreServicePdfBlob,
  ensurePrinterSelected,
  printPdfBlobInHiddenFrame,
} from '../../utils/ordreServicePdfActions'
import { getPrinterForDoc, setPrinterForDoc } from '../../utils/printerPreferences'
import { fetchDemandeReportDataCached } from '../../utils/demandeReportDataCache'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  demandeId: { type: [Number, String], default: null },
})

const emit = defineEmits(['update:modelValue'])
const notify = useNotificationStore()
const $q = useQuasar()
const pdfDownloadLoading = ref(false)
const pdfPrintLoading = ref(false)
const printersLoading = ref(false)
const DOC_TYPE = 'ordre-service'
const printerOptions = ref([])
const selectedPrinter = ref(getPrinterForDoc(DOC_TYPE))
watch(selectedPrinter, (v) => setPrinterForDoc(DOC_TYPE, v || null))

function onClose(v) {
  emit('update:modelValue', v)
}

function pdfFileName() {
  const raw = String(props.demandeId ?? 'document')
  return `ordre-service-${raw.replace(/[^a-zA-Z0-9_.-]+/g, '-')}.pdf`
}

async function onDownloadPdf() {
  if (pdfDownloadLoading.value || pdfPrintLoading.value || props.demandeId == null || props.demandeId === '') return
  pdfDownloadLoading.value = true
  try {
    const saver = await createPdfFileSaver(pdfFileName())
    if (saver.cancelled) {
      notify.info('Enregistrement annulé.')
      return
    }
    const blob = await fetchOrdreServicePdfBlob(http, props.demandeId, { fresh: true })
    await saver.save(blob)
    notify.success('PDF enregistré')
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible de générer le PDF')
  } finally {
    pdfDownloadLoading.value = false
  }
}

async function onPrintPdf() {
  if (pdfDownloadLoading.value || pdfPrintLoading.value || props.demandeId == null || props.demandeId === '') return
  pdfPrintLoading.value = true
  try {
    // PDF déjà mis en cache (préchauffé à l’ouverture de la modale) → impression immédiate.
    // Le cache serveur est invalidé automatiquement si la demande a changé (updated_at).
    const printerCheck = await ensurePrinterSelected($q, selectedPrinter.value || null)
    if (printerCheck.cancelled) return
    if (printerCheck.printerName && printerCheck.printerName !== selectedPrinter.value) {
      selectedPrinter.value = printerCheck.printerName
    }
    const blob = await fetchOrdreServicePdfBlob(http, props.demandeId)
    await printPdfBlobInHiddenFrame(blob, { printerName: printerCheck.printerName })
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible d’imprimer le PDF')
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
  () => [props.modelValue, props.demandeId],
  ([open, id]) => {
    if (open) {
      loadPrinters()
      if (id !== null && id !== undefined && id !== '') {
        // Précharge en parallèle les données (JSON) et le PDF : ouverture et impression plus rapides.
        fetchDemandeReportDataCached(http, `/demandes/${id}/ordre-service`).catch(() => {})
        prefetchOrdreServicePdfBlob(http, id)
      }
    }
  },
  { immediate: true },
)
</script>

<style scoped>
.ordre-dialog-card {
  background: #eceff1;
}

.ordre-dialog-scroll {
  padding: 8px 12px 16px;
  display: flex;
  flex-direction: column;
  align-items: center;
}

@media print {
  .no-print {
    display: none !important;
  }

  .ordre-dialog-card {
    background: #fff !important;
    box-shadow: none !important;
    max-height: none !important;
    height: auto !important;
    min-height: 0 !important;
    overflow: visible !important;
  }

  .ordre-dialog-scroll {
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

<!-- Impression depuis la modale : retirer l’overlay Quasar du rendu papier (aperçu HTML si l’utilisateur utilise Ctrl+P) -->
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

  /* Fond neutre imprimé (dialogue souvent q-dark / q-card--dark). */
  .ordre-dialog-card.q-card--dark,
  .ordre-dialog-card.q-dark {
    background: #fff !important;
    color: #000 !important;
  }

  .ordre-dialog-scroll {
    background: #fff !important;
  }
}
</style>
