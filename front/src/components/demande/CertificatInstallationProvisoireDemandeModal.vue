<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    maximized
    transition-show="slide-up"
    transition-hide="slide-down"
    @update:model-value="onClose"
  >
    <q-card class="cip-dialog-card column no-wrap full-height">
      <q-toolbar class="bg-primary text-white no-print">
        <q-toolbar-title>Certificat provisoire d'installation</q-toolbar-title>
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
          download-tooltip="Télécharger le certificat provisoire en PDF"
          print-tooltip="Imprimer via PDF"
          @download="onDownloadPdf"
          @print="onPrint"
        />
        <q-btn flat round dense icon="close" v-close-popup>
          <q-tooltip>Fermer</q-tooltip>
        </q-btn>
      </q-toolbar>

      <q-card-section class="col scroll cip-dialog-scroll">
        <div v-if="demandeId == null || demandeId === ''" class="text-grey-7 q-pa-lg">Aucune demande sélectionnée.</div>
        <CertificatInstallationProvisoire v-else :demande-id="demandeId" />
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch } from 'vue'
import CertificatInstallationProvisoire from './CertificatInstallationProvisoire.vue'
import ReportPdfActionsBar from './ReportPdfActionsBar.vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import { demandeHasCertificatProvisoireKeyPhoto } from '../../utils/demandeListDisplay'
import {
  createPdfFileSaver,
  fetchCertificatInstallationProvisoirePdfBlob,
  listAvailablePrinters,
  prefetchCertificatInstallationProvisoirePdfBlob,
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
const pdfDownloadLoading = ref(false)
const pdfPrintLoading = ref(false)
const printersLoading = ref(false)
const printerOptions = ref([])
const DOC_TYPE = 'certificat-installation-provisoire'
const selectedPrinter = ref(getPrinterForDoc(DOC_TYPE))
watch(selectedPrinter, (v) => setPrinterForDoc(DOC_TYPE, v || null))

function onClose(v) {
  emit('update:modelValue', v)
}

async function enforceImageRequirementBeforeOpen() {
  if (!props.modelValue || props.demandeId == null || props.demandeId === '') return
  try {
    const { data } = await http.get(`/demandes/${props.demandeId}`, { skipLoadingBar: true })
    const demande = data?.data ?? data
    if (demandeHasCertificatProvisoireKeyPhoto(demande)) return
    notify.error(
      "Une photo du véhicule doit être téléversée sur l'intervention d'installation par un administrateur ou un ADV avant d'ouvrir le certificat provisoire (les photos installateur / vérificateur ne suffisent pas).",
    )
    emit('update:modelValue', false)
  } catch {
    notify.error("Vérification photo impossible. Réessayez après qu'un administrateur ou un ADV ait téléversé l'image.")
    emit('update:modelValue', false)
  }
}

async function onDownloadPdf() {
  if (pdfDownloadLoading.value || pdfPrintLoading.value || props.demandeId == null || props.demandeId === '') return
  pdfDownloadLoading.value = true
  try {
    const num = String(props.demandeId)
    const saver = await createPdfFileSaver(`certificat-installation-provisoire-${num}.pdf`)
    if (saver.cancelled) {
      notify.info('Enregistrement annulé.')
      return
    }
    const blob = await fetchCertificatInstallationProvisoirePdfBlob(http, props.demandeId)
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
    const blob = await fetchCertificatInstallationProvisoirePdfBlob(http, props.demandeId)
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
  () => [props.modelValue, props.demandeId],
  ([open, id]) => {
    if (open) {
      loadPrinters()
      if (id !== null && id !== undefined && id !== '') {
        prefetchCertificatInstallationProvisoirePdfBlob(http, id)
      }
    }
    enforceImageRequirementBeforeOpen()
  },
  { immediate: true },
)
</script>

<style scoped>
.cip-dialog-card {
  background: #eceff1;
}

.cip-dialog-scroll {
  padding: 12px 16px 24px;
}

@media print {
  .no-print {
    display: none !important;
  }

  .cip-dialog-card {
    background: #fff !important;
    box-shadow: none !important;
    max-height: none !important;
    height: auto !important;
  }

  .cip-dialog-scroll {
    padding: 0 !important;
    overflow: visible !important;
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
}
</style>
