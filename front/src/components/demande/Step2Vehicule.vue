<template>
  <div class="demande-wizard-step full-height">
    <div class="row q-col-gutter-sm full-height">
      <!-- Colonne Gauche : Caractéristiques du véhicule -->
      <div class="col-12 col-sm-6">
        <q-card flat bordered class="q-pa-md full-height column justify-between">
          <div>
            <div class="row items-center q-gutter-x-sm q-mb-md">
              <q-icon name="directions_car" size="20px" color="primary" />
              <div class="text-subtitle1 text-weight-bold">Caractéristiques du véhicule</div>
            </div>

            <div class="step-inputs-container">
              <!-- Ligne 1 : Immatriculation & Marque -->
              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <Field name="vehicule.immatriculation" v-slot="{ value, handleChange, errorMessage }">
                    <q-input
                      class="full-width wizard-medium-input"
                      outlined
                      label="Immatriculation *"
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
                  <Field name="vehicule.marque" v-slot="{ value, handleChange, errorMessage }">
                    <q-input
                      class="full-width wizard-medium-input"
                      outlined
                      label="Marque *"
                      :model-value="value"
                      @update:model-value="handleChange"
                      @blur="handleChange(sentenceCase(value))"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                    >
                      <template #prepend>
                        <q-icon name="directions_car" color="grey-6" />
                      </template>
                    </q-input>
                  </Field>
                </div>
              </div>

              <!-- Ligne 2 : Propriétaire du véhicule (select intelligent : propriétaires existants + saisie libre) -->
              <Field name="vehicule.proprietaire" v-slot="{ value, handleChange, errorMessage }">
                <q-select
                  class="full-width wizard-medium-input"
                  outlined
                  use-input
                  hide-selected
                  fill-input
                  input-debounce="0"
                  label="Propriétaire du véhicule *"
                  :options="filteredProprietaireOptions"
                  :model-value="value"
                  @update:model-value="handleChange"
                  @filter="filterProprietaire"
                  @input-value="(val) => handleChange(val)"
                  @blur="() => onProprietaireBlur(value, handleChange)"
                  new-value-mode="add-unique"
                  @new-value="(val, done) => onNewProprietaireValue(val, done, handleChange)"
                  :error="!!errorMessage"
                  :error-message="errorMessage"
                  hide-bottom-space
                >
                  <template #prepend>
                    <q-icon name="assignment_ind" color="grey-6" />
                  </template>
                </q-select>
              </Field>

              <!-- Ligne 3 : N° du châssis & Date de MEC -->
              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <Field name="vehicule.numero_chassis" v-slot="{ value, handleChange, errorMessage }">
                    <q-input
                      class="full-width wizard-medium-input"
                      outlined
                      maxlength="50"
                      label="N° du châssis *"
                      :model-value="value"
                      @update:model-value="handleChange"
                      @blur="handleChange(sentenceCase(value))"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                    >
                      <template #prepend>
                        <q-icon name="fingerprint" color="grey-6" />
                      </template>
                    </q-input>
                  </Field>
                </div>

                <div class="col-12 col-sm-6">
                  <Field name="vehicule.date_mec" v-slot="{ value, handleChange, errorMessage }">
                    <q-input
                      class="full-width wizard-medium-input"
                      outlined
                      maxlength="10"
                      :label="dateMecLabel"
                      :model-value="manualDateFieldDisplay(value)"
                      placeholder="JJ/MM/AAAA"
                      inputmode="numeric"
                      autocomplete="off"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                      @update:model-value="(v) => handleChange(formatManualDateFrInput(v))"
                      @blur="handleChange(parseManualDateFrToIso(value))"
                    >
                      <template #prepend>
                        <q-icon name="calendar_today" color="grey-6" />
                      </template>
                    </q-input>
                  </Field>
                </div>
              </div>
            </div>
          </div>

          <div class="text-caption text-grey-6 q-mt-xs">
            Caractéristiques enregistrées dans le dossier technique.
          </div>
        </q-card>
      </div>

      <!-- Colonne Droite : Carte grise -->
      <div class="col-12 col-sm-6">
        <q-card flat bordered class="q-pa-md full-height column justify-between">
          <div>
            <div class="row items-center q-gutter-x-sm q-mb-md">
              <q-icon name="description" size="20px" color="primary" />
              <div class="text-subtitle1 text-weight-bold">Carte grise du véhicule</div>
            </div>

            <div
              v-if="hasLinkedVehicule && (loadingCarteDocs || carteExistingDocs.length || carteLibraryLoaded)"
              class="column q-gutter-xs q-mb-sm"
            >
              <div class="text-caption text-grey-8 text-weight-medium">Dossier client existant</div>
              <q-linear-progress
                v-if="loadingCarteDocs || hydratingCartePreviews"
                indeterminate
                color="primary"
                size="3px"
              />
              <template v-else-if="carteExistingDocs.length">
                <div class="row q-col-gutter-xs">
                  <div v-for="doc in carteExistingDocs" :key="doc.id" class="col-6">
                    <q-card flat bordered class="overflow-hidden">
                      <q-img
                        v-if="cartePreviewById[doc.id]"
                        :src="cartePreviewById[doc.id]"
                        :ratio="16 / 9"
                        fit="cover"
                        spinner-color="primary"
                        class="bg-grey-3"
                        style="cursor: zoom-in"
                        @click="openCarteViewer(doc)"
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
                            @click.stop="printCarteDoc(doc)"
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
                            @click.stop="downloadCarteDoc(doc)"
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

            <Field v-if="needsCarteGriseUpload" name="wizard_files.carte_grise_vehicule" v-slot="{ value, handleChange, errorMessage }">
              <div class="full-width">
                <PhotoPairUploader
                  label-prefix="Carte grise"
                  caption="2 photos obligatoires (recto / verso)."
                  :model-value="Array.isArray(value) ? value : [null, null]"
                  @update:model-value="handleChange"
                />
                <div v-if="errorMessage" class="text-negative text-caption q-mt-xs">{{ errorMessage }}</div>
              </div>
            </Field>
            <template v-else-if="needsCarteReplaceSlot">
              <q-banner rounded dense class="bg-blue-1 text-primary text-caption q-mb-xs">
                Véhicule enregistré : la carte grise en dossier est réutilisée automatiquement.
              </q-banner>
              <Field name="wizard_files.carte_grise_vehicule" v-slot="{ value, handleChange, errorMessage }">
                <div class="full-width">
                  <PhotoPairUploader
                    label-prefix="Remplacement carte grise"
                    caption="Optionnel — 0 ou 2 photos pour mettre à jour."
                    :model-value="Array.isArray(value) ? value : [null, null]"
                    @update:model-value="handleChange"
                  />
                  <div v-if="errorMessage" class="text-negative text-caption q-mt-xs">{{ errorMessage }}</div>
                </div>
              </Field>
            </template>
          </div>

          <div class="text-caption text-grey-6 q-mt-xs">
            Documents sécurisés et rattachés au dossier véhicule.
          </div>
        </q-card>
      </div>
    </div>
    <PhotoFullscreenViewer v-model="viewerOpen" :src="viewerUrl" :title="viewerTitle" />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Field, useFormContext } from 'vee-validate'
import { useAuthStore } from '../../stores/auth'
import { useClientStore } from '../../stores/client'
import { sentenceCase } from '../../utils/demandeTextNormalize'
import http from '../../api/http'
import { formatManualDateFrInput, manualDateFieldDisplay, parseManualDateFrToIso } from '../../utils/manualDateFr'
import PhotoPairUploader from '../ui/PhotoPairUploader.vue'
import PhotoFullscreenViewer from '../ui/PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const authStore = useAuthStore()
const clientStore = useClientStore()
const { values } = useFormContext()
const dateMecOptional = computed(() => authStore.hasRole(['admin', 'dv']))
const dateMecLabel = computed(() => (dateMecOptional.value ? 'Date de MEC' : 'Date de MEC *'))
const hasLinkedVehicule = computed(() => {
  const vid = values.vehicule_id
  return vid != null && vid !== ''
})

const needsCarteGriseUpload = computed(() => !hasLinkedVehicule.value)
const needsCarteReplaceSlot = computed(() => hasLinkedVehicule.value)

/** Options du select Propriétaire : uniquement les propriétaires des véhicules du pool. */
const proprietaireOptions = ref([])
const filteredProprietaireOptions = ref([])

function normalizePropText(input) {
  return String(input ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
}

function refreshProprietaireOptions() {
  const pool = Array.isArray(clientStore.wizardPool) ? clientStore.wizardPool : []
  const names = new Set()
  for (const c of pool) {
    const vehs = Array.isArray(c?.vehicules) ? c.vehicules : []
    for (const v of vehs) {
      const proprio = String(v?.proprietaire ?? '').trim()
      if (proprio) names.add(proprio)
    }
  }
  proprietaireOptions.value = Array.from(names).sort((a, b) => a.localeCompare(b, 'fr'))
  filteredProprietaireOptions.value = [...proprietaireOptions.value]
}

function filterProprietaire(val, update) {
  const needle = normalizePropText(val).trim()
  if (needle === '') {
    update(() => {
      filteredProprietaireOptions.value = [...proprietaireOptions.value]
    })
    return
  }
  update(() => {
    filteredProprietaireOptions.value = proprietaireOptions.value.filter(
      (v) => normalizePropText(v).indexOf(needle) > -1
    )
  })
}

function onProprietaireBlur(val, handleChange) {
  const v = sentenceCase(String(val ?? '').trim())
  handleChange(v)
  filteredProprietaireOptions.value = [...proprietaireOptions.value]
}

function onNewProprietaireValue(val, done, handleChange) {
  const v = sentenceCase(String(val ?? '').trim())
  if (!v) return
  done(v, 'add-unique')
  handleChange(v)
  if (!proprietaireOptions.value.includes(v)) {
    proprietaireOptions.value.push(v)
    proprietaireOptions.value.sort((a, b) => a.localeCompare(b, 'fr'))
  }
  filteredProprietaireOptions.value = [...proprietaireOptions.value]
}

watch(() => clientStore.wizardPool, refreshProprietaireOptions)

onMounted(() => {
  refreshProprietaireOptions()
  clientStore.ensureWizardPoolLoaded().catch(() => {})
})

const clientId = computed(() => {
  const id = values.client_id
  if (id === null || id === undefined || id === '') return null
  const n = Number(id)
  return Number.isFinite(n) ? n : null
})

const carteExistingDocs = ref([])
const loadingCarteDocs = ref(false)
const carteLibraryLoaded = ref(false)

const viewerOpen = ref(false)
const viewerUrl = ref('')
const viewerTitle = ref('')

function openCarteViewer(doc) {
  const url = cartePreviewById.value[doc.id]
  if (!url) return
  viewerUrl.value = url
  viewerTitle.value = doc.description || `Carte grise #${doc.id}`
  viewerOpen.value = true
}

async function downloadCarteDoc(doc) {
  const url = cartePreviewById.value[doc.id]
  if (!url) return
  try {
    await downloadPhotoFile(doc, { url, filename: doc.description || `carte-grise-${doc.id}` })
  } catch (e) {
    console.error('Download carte grise failed', e)
  }
}

async function printCarteDoc(doc) {
  const url = cartePreviewById.value[doc.id]
  if (!url) return
  try {
    await printPhotoFile(doc, { url, title: doc.description || `carte-grise-${doc.id}` })
  } catch (e) {
    console.error('Print carte grise failed', e)
  }
}

/** URLs blob : le endpoint fichier exige Bearer ; `<img>` ne l’envoie pas sans ce chargement axios. */
const cartePreviewById = ref({})
const hydratingCartePreviews = ref(false)
let cartePreviewGen = 0

function revokeCarteBlobUrls() {
  for (const u of Object.values(cartePreviewById.value)) {
    if (u && String(u).startsWith('blob:')) URL.revokeObjectURL(u)
  }
}

async function hydrateCartePreviews(docs) {
  const gen = ++cartePreviewGen
  revokeCarteBlobUrls()
  cartePreviewById.value = {}
  const list = (Array.isArray(docs) ? docs : []).filter((d) => d?.id != null)
  if (!list.length) {
    hydratingCartePreviews.value = false
    return
  }
  hydratingCartePreviews.value = true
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
          if (gen !== cartePreviewGen) return
          const mime = String(data?.type || '').toLowerCase()
          if (!mime.startsWith('image/')) return
          next[doc.id] = URL.createObjectURL(data)
        } catch {
          /* silencieux : liste API OK mais aperçu refusé / fichier manquant */
        }
      }),
    )
  } finally {
    if (gen === cartePreviewGen) {
      cartePreviewById.value = next
      hydratingCartePreviews.value = false
    }
  }
}

async function loadClientCartePhotos() {
  carteExistingDocs.value = []
  carteLibraryLoaded.value = false
  revokeCarteBlobUrls()
  cartePreviewById.value = {}
  if (!clientId.value || !hasLinkedVehicule.value) return
  loadingCarteDocs.value = true
  try {
    const { data } = await http.get(`/clients/${clientId.value}/photos-documents`, { skipLoadingBar: true })
    const list = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
    const filtered = list.filter((d) => d && String(d.type_document) === 'carte_grise_vehicule')
    carteExistingDocs.value = filtered
    carteLibraryLoaded.value = true
    await hydrateCartePreviews(filtered)
  } catch {
    carteExistingDocs.value = []
    carteLibraryLoaded.value = true
    await hydrateCartePreviews([])
  } finally {
    loadingCarteDocs.value = false
  }
}

watch([clientId, hasLinkedVehicule], loadClientCartePhotos, { immediate: true })

onBeforeUnmount(() => {
  cartePreviewGen += 1
  revokeCarteBlobUrls()
  cartePreviewById.value = {}
})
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
</style>
