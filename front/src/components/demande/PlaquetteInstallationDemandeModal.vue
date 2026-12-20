<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    maximized
    transition-show="slide-up"
    transition-hide="slide-down"
    @update:model-value="onClose"
  >
    <q-card class="plaquette-dialog-card column no-wrap full-height">
      <q-toolbar class="bg-primary text-white no-print-toolbar">
        <q-toolbar-title>Plaquette d'installation</q-toolbar-title>
        <q-space />
        <ReportPdfActionsBar
          class="q-mr-sm"
          :show-download="false"
          :print-loading="printLoading"
          :print-disabled="!html || demandeId == null || demandeId === ''"
          print-label="Imprimer"
          print-tooltip="Gabarit 6.1×8.1 cm (aperçu navigateur)"
          @print="onPrint"
        />
        <q-btn flat round dense icon="close" v-close-popup>
          <q-tooltip>Fermer</q-tooltip>
        </q-btn>
      </q-toolbar>

      <q-card-section class="col column no-wrap q-pa-none plaquette-body">
        <div v-if="demandeId == null || demandeId === ''" class="col flex flex-center text-grey-7 q-pa-lg">
          Aucune demande sélectionnée.
        </div>
        <div v-else-if="loading" class="col flex flex-center q-pa-xl">
          <q-spinner color="primary" size="48px" />
        </div>
        <div v-else-if="loadError" class="col flex flex-center q-pa-lg text-negative">
          {{ loadError }}
        </div>
        <iframe
          v-else
          ref="iframeRef"
          class="plaquette-iframe col"
          :srcdoc="html"
          title="Plaquette d'installation"
        />
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch } from 'vue'
import ReportPdfActionsBar from './ReportPdfActionsBar.vue'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import { fetchPlaquetteInstallationHtml, getCachedPlaquetteInstallationHtml } from '../../utils/ordreServicePdfActions'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  demandeId: { type: [Number, String], default: null },
  refreshKey: { type: [Number, String], default: 0 },
})

const emit = defineEmits(['update:modelValue'])
const notify = useNotificationStore()

const iframeRef = ref(null)
const html = ref('')
const loading = ref(false)
const loadError = ref('')
const printLoading = ref(false)

function onClose(v) {
  emit('update:modelValue', v)
}

async function loadHtml() {
  if (!props.modelValue || props.demandeId == null || props.demandeId === '') {
    html.value = ''
    loadError.value = ''
    return
  }
  const seed = getCachedPlaquetteInstallationHtml(props.demandeId)
  if (seed != null && html.value === '') {
    html.value = seed
    loading.value = false
  } else if (html.value === '') {
    loading.value = true
  }
  loadError.value = ''
  try {
    html.value = await fetchPlaquetteInstallationHtml(http, props.demandeId, { embed: true, fresh: false })
  } catch (e) {
    const msg =
      e?.response?.data?.message ||
      (typeof e?.response?.data === 'string' ? e.response.data : null) ||
      e?.message ||
      'Impossible de charger la plaquette'
    loadError.value = msg
    notify.error(msg)
  } finally {
    loading.value = false
  }
}

function onPrint() {
  const w = iframeRef.value?.contentWindow
  if (!w) return
  printLoading.value = true
  try {
    w.focus()
    w.print()
  } catch (e) {
    notify.error(e?.message || 'Impossible d’ouvrir l’impression')
  } finally {
    setTimeout(() => {
      printLoading.value = false
    }, 400)
  }
}

watch(
  () => [props.modelValue, props.demandeId, props.refreshKey],
  () => {
    if (props.modelValue) {
      loadHtml()
    } else {
      html.value = ''
      loadError.value = ''
    }
  },
  { immediate: true },
)
</script>

<style scoped>
.plaquette-dialog-card {
  background: #eceff1;
}

.no-print-toolbar {
  flex-shrink: 0;
}

.plaquette-body {
  min-height: 0;
  background: #eceff1;
}

.plaquette-iframe {
  width: 100%;
  min-height: 0;
  border: 0;
  background: #eceff1;
}

@media print {
  .no-print-toolbar {
    display: none !important;
  }

  .plaquette-dialog-card {
    background: #fff !important;
    box-shadow: none !important;
    max-height: none !important;
    height: auto !important;
  }

  .plaquette-body {
    padding: 0 !important;
    background: #fff !important;
    overflow: visible !important;
  }

  .plaquette-iframe {
    background: #fff;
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
