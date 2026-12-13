<template>
  <div class="demande-wizard-step full-height">
    <div class="row q-col-gutter-sm full-height">
      <!-- Colonne Gauche : Caractéristiques du chronotachygraphe -->
      <div class="col-12 col-sm-6">
        <q-card flat bordered class="q-pa-md full-height column justify-between">
          <div>
            <div class="row items-center q-gutter-x-sm q-mb-md">
              <q-icon name="speed" size="20px" color="primary" />
              <div class="text-subtitle1 text-weight-bold">Caractéristiques du chronotachygraphe</div>
            </div>

            <div class="step-inputs-container">
              <!-- Ligne 1 : Marque & Type -->
              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <Field name="chrono.marque" v-slot="{ value, handleChange, errorMessage }">
                    <q-select
                      class="full-width wizard-medium-input"
                      outlined
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      label="Marque *"
                      :options="filteredMarques"
                      :model-value="value"
                      @update:model-value="handleChange"
                      @filter="filterMarques"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                    >
                      <template #prepend>
                        <q-icon name="speed" color="grey-6" />
                      </template>
                    </q-select>
                  </Field>
                </div>
                <div class="col-12 col-sm-6">
                  <Field name="chrono.type_modele" v-slot="{ value, handleChange, errorMessage }">
                    <q-select
                      class="full-width wizard-medium-input"
                      outlined
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      label="Type *"
                      :options="filteredTypes"
                      :model-value="value"
                      @update:model-value="handleChange"
                      @filter="filterTypes"
                      new-value-mode="add-unique"
                      @new-value="(val, done) => onNewTypeValue(val, done, handleChange)"
                      :disable="!values.chrono?.marque"
                      :hint="!values.chrono?.marque ? 'Choisissez d’abord une marque' : undefined"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                    >
                      <template #prepend>
                        <q-icon name="category" color="grey-6" />
                      </template>
                    </q-select>
                  </Field>
                </div>
              </div>

              <!-- Ligne 2 : N° de série & N° d'homologation -->
              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <Field name="chrono.numero_serie" v-slot="{ value, handleChange, errorMessage }">
                    <q-input
                      class="full-width wizard-medium-input"
                      outlined
                      label="N° de série *"
                      :model-value="value"
                      @update:model-value="handleChange"
                      @blur="handleChange(sentenceCase(value))"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                    >
                      <template #prepend>
                        <q-icon name="tag" color="grey-6" />
                      </template>
                    </q-input>
                  </Field>
                </div>
                <div class="col-12 col-sm-6">
                  <Field name="chrono.numero_homologation" v-slot="{ value, handleChange, errorMessage }">
                    <q-select
                      class="full-width wizard-medium-input"
                      outlined
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      label="N° homologation *"
                      :options="filteredHomolog"
                      :model-value="value"
                      @update:model-value="handleChange"
                      @filter="filterHomolog"
                      new-value-mode="add-unique"
                      @new-value="(val, done) => onNewHomologValue(val, done, handleChange)"
                      :disable="!values.chrono?.marque"
                      :hint="!values.chrono?.marque ? 'Choisissez d’abord une marque' : undefined"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                    >
                      <template #prepend>
                        <q-icon name="verified" color="grey-6" />
                      </template>
                    </q-select>
                  </Field>
                </div>
              </div>

              <!-- Ligne 3 : Année de fabrication & V max -->
              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <Field name="chrono.annee_fabrication" v-slot="{ value, handleChange, errorMessage }">
                    <q-input
                      class="full-width wizard-medium-input"
                      outlined
                      type="number"
                      label="Année de fabrication *"
                      :model-value="value"
                      @update:model-value="(v) => handleChange(v === '' || v === null ? undefined : Number(v))"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                    >
                      <template #prepend>
                        <q-icon name="calendar_today" color="grey-6" />
                      </template>
                    </q-input>
                  </Field>
                </div>
                <div class="col-12 col-sm-6">
                  <Field name="chrono.v_max" v-slot="{ value, handleChange, errorMessage }">
                    <q-select
                      class="full-width wizard-medium-input"
                      outlined
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      label="V max (km/h) *"
                      emit-value
                      map-options
                      option-value="value"
                      option-label="label"
                      :options="filteredVmax"
                      :model-value="value"
                      @update:model-value="(v) => handleChange(v === '' || v === null ? undefined : Number(v))"
                      @filter="filterVmax"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                    >
                      <template #prepend>
                        <q-icon name="trending_up" color="grey-6" />
                      </template>
                    </q-select>
                  </Field>
                </div>
              </div>
            </div>
          </div>

          <div class="text-caption text-grey-6 q-mt-xs">
            Appareil de mesure réglementaire conforme aux exigences techniques.
          </div>
        </q-card>
      </div>

      <!-- Colonne Droite : Carnet métrologique -->
      <div class="col-12 col-sm-6">
        <q-card flat bordered class="q-pa-md full-height column justify-between">
          <div>
            <div class="row items-center q-gutter-x-sm q-mb-md">
              <q-icon name="menu_book" size="20px" color="primary" />
              <div class="text-subtitle1 text-weight-bold">Carnet métrologique</div>
            </div>

            <template v-if="showCarnetMetrologiqueBlock">
              <Field
                v-if="needsCarnetReplaceSlot || carnetPhotosNewChronoUploader"
                name="wizard_files.carnet_metrologique"
                v-slot="{ value, handleChange, errorMessage }"
              >
                <div class="full-width column q-gutter-xs">
                  <template v-if="needsCarnetReplaceSlot">
                    <q-banner rounded dense class="bg-blue-1 text-primary text-caption q-mb-sm">
                      Chrono existant : le carnet en base est réutilisé. Optionnel d'ajouter 2 nouvelles photos.
                    </q-banner>
                    <PhotoPairUploader
                      label-prefix="Remplacement carnet"
                      caption="Optionnel — 0 ou 2 photos."
                      :optional="true"
                      :model-value="Array.isArray(value) ? value : [null, null]"
                      @update:model-value="handleChange"
                    />
                  </template>
                  <template v-else>
                    <div class="text-caption text-grey-8 text-weight-medium q-mb-xs">Photos du carnet métrologique</div>
                    <PhotoPairUploader
                      label-prefix="Carnet métrologique"
                      :optional="true"
                      caption="Optionnel — 0 ou 2 photos (max. 20 Mo chacune)."
                      :model-value="Array.isArray(value) ? value : [null, null]"
                      @update:model-value="handleChange"
                    />
                  </template>
                  <div v-if="errorMessage" class="text-negative text-caption">{{ errorMessage }}</div>
                </div>
              </Field>

              <div
                v-if="hasLinkedChrono && clientId && (loadingCarnetDocs || carnetExistingDocs.length || carnetLibraryLoaded)"
                class="column q-gutter-xs wizard-step-doc-ref q-mt-sm"
              >
                <div class="text-caption text-grey-8 text-weight-medium">Dossier client existant</div>
                <q-linear-progress
                  v-if="loadingCarnetDocs || hydratingCarnetPreviews"
                  indeterminate
                  color="primary"
                  size="3px"
                />
                <template v-else-if="carnetExistingDocs.length">
                  <div class="row q-col-gutter-sm">
                    <div v-for="doc in carnetExistingDocs" :key="doc.id" class="col-6">
                      <q-card flat bordered class="overflow-hidden">
                        <q-img
                          v-if="carnetPreviewById[doc.id]"
                          :src="carnetPreviewById[doc.id]"
                          :ratio="16 / 9"
                          fit="cover"
                          spinner-color="primary"
                          class="bg-grey-3"
                          style="cursor: zoom-in"
                          @click="openCarnetViewer(doc)"
                        >
                          <div class="absolute-top-right q-pa-xs">
                            <q-btn
                              round
                              dense
                              flat
                              size="sm"
                              icon="print"
                              color="white"
                              style="background: rgba(0, 0, 0, 0.45)"
                              aria-label="Imprimer l'image"
                              @click.stop="printCarnetDoc(doc)"
                            >
                              <q-tooltip>Imprimer l'image</q-tooltip>
                            </q-btn>
                            <q-btn
                              round
                              dense
                              flat
                              size="sm"
                              icon="download"
                              color="white"
                              style="background: rgba(0, 0, 0, 0.45)"
                              aria-label="Télécharger l'image"
                              @click.stop="downloadCarnetDoc(doc)"
                            >
                              <q-tooltip>Télécharger l'image</q-tooltip>
                            </q-btn>
                          </div>
                        </q-img>
                        <div v-else class="carte-thumb-placeholder bg-grey-3 flex flex-center" style="height: 50px">
                          <q-spinner color="primary" size="20px" />
                        </div>
                      </q-card>
                    </div>
                  </div>
                </template>
              </div>
            </template>
            <template v-else>
              <q-banner rounded dense class="bg-grey-1 text-grey-8 text-caption q-mt-md">
                <template #avatar>
                  <q-icon name="info" color="grey-6" size="20px" />
                </template>
                Le carnet métrologique sera demandé lors des prestations de type installation.
              </q-banner>
            </template>
          </div>

          <div class="text-caption text-grey-6 q-mt-xs">
            Suivi des étalonnages et des contrôles réglementaires.
          </div>
        </q-card>
      </div>
    </div>
    <PhotoFullscreenViewer v-model="viewerOpen" :src="viewerUrl" :title="viewerTitle" />
  </div>
</template>

<script setup>
import { ref, watch, onMounted, onBeforeUnmount, computed } from 'vue'
import { storeToRefs } from 'pinia'
import { Field, useFormContext } from 'vee-validate'
import { sentenceCase } from '../../utils/demandeTextNormalize'
import {
  getPrestationCodes,
  wizardCarnetMetrologiqueUploadVisible,
} from '../../schemas/demandeWizardSchemas'
import http from '../../api/http'
import PhotoPairUploader from '../ui/PhotoPairUploader.vue'
import PhotoFullscreenViewer from '../ui/PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'
import { useAuthStore } from '../../stores/auth'
import {
  getChronoMarquesList,
  getChronoVmaxList,
  chronoTypesForMarqueCached,
  chronoHomologationForMarqueCached,
} from '../../utils/chronoReferencesCache'
import { useChronoReferencesStore } from '../../stores/chronoReferences'

const { values, setFieldValue } = useFormContext()
const authStore = useAuthStore()

const installationPrestation = computed(() => getPrestationCodes(values).includes('installation'))

/** Bloc upload carnet — masqué pour ADV / admin (photos à l’étape vérificateur). */
const showCarnetMetrologiqueBlock = computed(() =>
  wizardCarnetMetrologiqueUploadVisible(values, authStore.user?.role),
)

const clientId = computed(() => {
  const id = values.client_id
  if (id === null || id === undefined || id === '') return null
  const n = Number(id)
  return Number.isFinite(n) ? n : null
})

const hasLinkedChrono = computed(
  () => values.chrono_id != null && values.chrono_id !== '',
)

const needsCarnetReplaceSlot = computed(
  () =>
    installationPrestation.value &&
    showCarnetMetrologiqueBlock.value &&
    hasLinkedChrono.value,
)

/** Nouveau chrono dans le parcours : afficher l’assistant photos (sans attendre la prestation pour l’UI). */
const carnetPhotosNewChronoUploader = computed(
  () => showCarnetMetrologiqueBlock.value && !hasLinkedChrono.value,
)

const carnetExistingDocs = ref([])
const loadingCarnetDocs = ref(false)
const carnetLibraryLoaded = ref(false)

const viewerOpen = ref(false)
const viewerUrl = ref('')
const viewerTitle = ref('')

function openCarnetViewer(doc) {
  const url = carnetPreviewById.value[doc.id]
  if (!url) return
  viewerUrl.value = url
  viewerTitle.value = doc.description || `Carnet métrologique #${doc.id}`
  viewerOpen.value = true
}

async function downloadCarnetDoc(doc) {
  const url = carnetPreviewById.value[doc.id]
  if (!url) return
  try {
    await downloadPhotoFile(doc, { url, filename: doc.description || `carnet-metrologique-${doc.id}` })
  } catch (e) {
    console.error('Download carnet failed', e)
  }
}

async function printCarnetDoc(doc) {
  const url = carnetPreviewById.value[doc.id]
  if (!url) return
  try {
    await printPhotoFile(doc, { url, title: doc.description || `carnet-metrologique-${doc.id}` })
  } catch (e) {
    console.error('Print carnet failed', e)
  }
}

/** Voir Step2Vehicule : Bearer requis pour le fichier ; pas d’Authorization sur `<img>`. */
const carnetPreviewById = ref({})
const hydratingCarnetPreviews = ref(false)
let carnetPreviewGen = 0

function revokeCarnetBlobUrls() {
  for (const u of Object.values(carnetPreviewById.value)) {
    if (u && String(u).startsWith('blob:')) URL.revokeObjectURL(u)
  }
}

async function hydrateCarnetPreviews(docs) {
  const gen = ++carnetPreviewGen
  revokeCarnetBlobUrls()
  carnetPreviewById.value = {}
  const list = (Array.isArray(docs) ? docs : []).filter((d) => d?.id != null)
  if (!list.length) {
    hydratingCarnetPreviews.value = false
    return
  }
  hydratingCarnetPreviews.value = true
  const next = {}
  try {
    await Promise.all(
      list.map(async (doc) => {
        try {
          const { data } = await http.get(`/photos-documents/${doc.id}/fichier`, {
            responseType: 'blob',
            skipLoadingBar: true,
            headers: { Accept: '*/*' },
          })
          if (gen !== carnetPreviewGen) return
          const mime = String(data?.type || '').toLowerCase()
          if (!mime.startsWith('image/')) return
          next[doc.id] = URL.createObjectURL(data)
        } catch {
          /* silencieux */
        }
      }),
    )
  } finally {
    if (gen === carnetPreviewGen) {
      carnetPreviewById.value = next
      hydratingCarnetPreviews.value = false
    }
  }
}

async function loadClientCarnetPhotos() {
  carnetExistingDocs.value = []
  carnetLibraryLoaded.value = false
  revokeCarnetBlobUrls()
  carnetPreviewById.value = {}
  if (!clientId.value || !showCarnetMetrologiqueBlock.value || !hasLinkedChrono.value) return
  loadingCarnetDocs.value = true
  try {
    const { data } = await http.get(`/clients/${clientId.value}/photos-documents`, { skipLoadingBar: true })
    const list = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
    const filtered = list.filter((d) => d && String(d.type_document) === 'carnet_metrologique')
    carnetExistingDocs.value = filtered
    carnetLibraryLoaded.value = true
    await hydrateCarnetPreviews(filtered)
  } catch {
    carnetExistingDocs.value = []
    carnetLibraryLoaded.value = true
    await hydrateCarnetPreviews([])
  } finally {
    loadingCarnetDocs.value = false
  }
}

watch([clientId, showCarnetMetrologiqueBlock, hasLinkedChrono], loadClientCarnetPhotos, { immediate: true })

onBeforeUnmount(() => {
  carnetPreviewGen += 1
  revokeCarnetBlobUrls()
  carnetPreviewById.value = {}
})

const chronoRefsStore = useChronoReferencesStore()
const { wizardMarques, wizardVMax, wizardTypesByMarque, wizardHomologationsByMarque } =
  storeToRefs(chronoRefsStore)

const typeOptions = ref([])
const homologOptions = ref([])

const filteredMarques = ref([...getChronoMarquesList()])
const filteredTypes = ref([])
const filteredHomolog = ref([])

function vmaxOptionRows() {
  return getChronoVmaxList().map((n) => ({ label: `${n} km/h`, value: n }))
}

const vmaxBase = ref(vmaxOptionRows())
const filteredVmax = ref([...vmaxBase.value])

function refreshChronoListsFromCache() {
  filteredMarques.value = [...getChronoMarquesList()]
  vmaxBase.value = vmaxOptionRows()
  filteredVmax.value = [...vmaxBase.value]
  const marque = values.chrono?.marque
  typeOptions.value = [...chronoTypesForMarqueCached(marque)]
  homologOptions.value = [...chronoHomologationForMarqueCached(marque)]
  filteredTypes.value = [...typeOptions.value]
  filteredHomolog.value = [...homologOptions.value]
}

onMounted(() => {
  chronoRefsStore
    .fetchWizardReferences()
    .then(refreshChronoListsFromCache)
    .catch(refreshChronoListsFromCache)
})

watch(
  [wizardMarques, wizardVMax, wizardTypesByMarque, wizardHomologationsByMarque],
  () => refreshChronoListsFromCache(),
  { deep: true },
)

let prevMarque = undefined

watch(
  () => values.chrono?.marque,
  (marque) => {
    typeOptions.value = [...chronoTypesForMarqueCached(marque)]
    homologOptions.value = [...chronoHomologationForMarqueCached(marque)]
    filteredTypes.value = [...typeOptions.value]
    filteredHomolog.value = [...homologOptions.value]
    /*
     * Ne réinitialiser type / homologation que si l’utilisateur change vraiment de marque.
     * Sinon, le passage '' → marque issue du client existant était traité comme un changement
     * et effaçait type_modele déjà présent en base → « Le type est obligatoire ».
     */
    const next = String(marque ?? '').trim()
    const prev =
      prevMarque !== undefined ? String(prevMarque ?? '').trim() : undefined
    if (prev !== undefined && prev !== '' && prev !== next) {
      setFieldValue('chrono.type_modele', '')
      setFieldValue('chrono.numero_homologation', '')
    }
    prevMarque = marque
  },
  { immediate: true },
)

function filterMarques(val, update) {
  update(() => {
    const list = getChronoMarquesList()
    const needle = (val || '').toLowerCase()
    filteredMarques.value = needle
      ? list.filter((m) => m.toLowerCase().includes(needle))
      : [...list]
  })
}

function filterTypes(val, update) {
  update(() => {
    const needle = (val || '').toLowerCase()
    filteredTypes.value = needle
      ? typeOptions.value.filter((x) => x.toLowerCase().includes(needle))
      : [...typeOptions.value]
  })
}

function filterHomolog(val, update) {
  update(() => {
    const needle = (val || '').toLowerCase()
    filteredHomolog.value = needle
      ? homologOptions.value.filter((x) => x.toLowerCase().includes(needle))
      : [...homologOptions.value]
  })
}

function filterVmax(val, update) {
  update(() => {
    const needle = String(val || '').replace(/\s/g, '').toLowerCase()
    const base = vmaxBase.value
    filteredVmax.value = needle
      ? base.filter(
          (o) =>
            String(o.value).includes(needle) ||
            o.label.toLowerCase().includes(needle),
        )
      : [...base]
  })
}

function onNewComboValue(val, done, handleChange, sourceRef, filteredRef) {
  const v = String(val ?? '').trim().toUpperCase()
  if (!v) return
  done(v, 'add-unique')
  handleChange(v)
  if (!sourceRef.value.includes(v)) {
    sourceRef.value = [...sourceRef.value, v]
  }
  filteredRef.value = [...sourceRef.value]
}

function onNewTypeValue(val, done, handleChange) {
  onNewComboValue(val, done, handleChange, typeOptions, filteredTypes)
}

function onNewHomologValue(val, done, handleChange) {
  onNewComboValue(val, done, handleChange, homologOptions, filteredHomolog)
}
</script>

<style scoped>
.carte-thumb-placeholder {
  aspect-ratio: 4 / 3;
}

.step-inputs-container {
  display: flex;
  flex-direction: column;
  gap: clamp(10px, 1.8vh, 16px);
}

.wizard-medium-input :deep(.q-field__control) {
  min-height: 48px;
  height: 48px;
  border-radius: 8px;
}

.wizard-medium-input :deep(.q-field__marginal) {
  height: 48px;
}

.wizard-medium-input :deep(.q-field__native),
.wizard-medium-input :deep(.q-field__input) {
  font-size: 0.9375rem;
}

.wizard-step-doc-ref {
  padding-top: 0.125rem;
}

.wizard-doc-gallery {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 118px), 1fr));
  gap: 0.5rem;
}

@media (min-width: 600px) {
  .wizard-doc-gallery {
    grid-template-columns: repeat(auto-fill, minmax(152px, 1fr));
  }
}

.wizard-doc-gallery__card {
  min-width: 0;
}
</style>
