<template>
  <q-dialog v-model="dialog" persistent transition-show="scale" transition-hide="scale">
    <q-card style="min-width: 420px; max-width: 560px; width: 92vw">
      <q-card-section class="row items-center q-pb-none">
        <div class="text-h6">Imprimantes par document</div>
        <q-space />
        <q-btn flat round dense icon="close" @click="dialog = false" />
      </q-card-section>

      <q-card-section class="text-caption text-grey-7 q-pt-xs">
        Choisissez l’imprimante utilisée pour chaque document. Le choix est mémorisé sur ce poste et s’applique à toutes les demandes.
      </q-card-section>

      <q-card-section>
        <div v-if="loadingPrinters" class="row items-center q-gutter-sm q-py-sm">
          <q-spinner-dots color="primary" size="20px" />
          <span>Chargement des imprimantes…</span>
        </div>

        <div v-else-if="printerOptions.length === 0" class="text-grey-7 q-py-sm">
          Aucune imprimante détectée. Vérifiez que l’imprimante est installée et connectée.
        </div>

        <div v-else class="column q-gutter-md">
          <div v-for="doc in PRINTER_DOC_TYPES" :key="doc.key" class="row items-center q-gutter-sm">
            <div class="text-body2" style="min-width: 220px">{{ doc.label }}</div>
            <q-select
              v-model="prefs[doc.key]"
              :options="printerOptions"
              emit-value
              map-options
              clearable
              dense
              outlined
              style="min-width: 200px; flex: 1"
              @update:model-value="onPrinterChange(doc.key, $event)"
            />
          </div>
        </div>
      </q-card-section>

      <q-card-actions align="right">
        <q-btn flat label="Réinitialiser" color="negative" @click="resetAll" />
        <q-btn color="primary" label="Fermer" @click="dialog = false" />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import { listAvailablePrinters } from '../../utils/ordreServicePdfActions'
import {
  PRINTER_DOC_TYPES,
  getAllPrinterPrefs,
  setPrinterForDoc,
  setAllPrinterPrefs,
} from '../../utils/printerPreferences'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue'])

const dialog = ref(props.modelValue)
watch(() => props.modelValue, (v) => { dialog.value = v })
watch(dialog, (v) => { emit('update:modelValue', v) })

const loadingPrinters = ref(false)
const printerOptions = ref([])
const prefs = ref({})

async function loadPrinters() {
  loadingPrinters.value = true
  try {
    const names = await listAvailablePrinters()
    printerOptions.value = (Array.isArray(names) ? names : []).map((n) => ({ label: n, value: n }))
  } catch {
    printerOptions.value = []
  } finally {
    loadingPrinters.value = false
  }
}

function initPrefs() {
  const saved = getAllPrinterPrefs()
  const next = {}
  for (const doc of PRINTER_DOC_TYPES) {
    next[doc.key] = saved[doc.key] || null
  }
  prefs.value = next
}

function onPrinterChange(docType, value) {
  setPrinterForDoc(docType, value || null)
}

function resetAll() {
  setAllPrinterPrefs({})
  initPrefs()
}

onMounted(async () => {
  initPrefs()
  await loadPrinters()
})
</script>