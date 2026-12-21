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
              <!-- Ligne 1 : Propriétaire du véhicule (select intelligent : propriétaires existants + saisie libre) -->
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
                  @update:model-value="(val) => onProprietaireSelected(val, handleChange)"
                  @filter="filterProprietaire"
                  @input-value="(val) => onProprietaireInput(val, handleChange)"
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

              <!-- Ligne 2 : Immatriculation & Marque -->
              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <Field name="vehicule.immatriculation" v-slot="{ value, handleChange, errorMessage }">
                    <q-select
                      class="full-width wizard-medium-input"
                      outlined
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      label="Immatriculation *"
                      :options="filteredImmatriculationOptions"
                      :model-value="value"
                      @update:model-value="(val) => onImmatriculationSelected(val, handleChange)"
                      @filter="filterImmatriculation"
                      @input-value="(val) => onImmatriculationInput(val, handleChange)"
                      @blur="() => onImmatriculationBlur(value, handleChange)"
                      new-value-mode="add-unique"
                      @new-value="(val, done) => onNewImmatriculationValue(val, done, handleChange)"
                      :error="!!errorMessage"
                      :error-message="errorMessage"
                      hide-bottom-space
                    >
                      <template #prepend>
                        <q-icon name="tag" color="grey-6" />
                      </template>
                      <template v-if="!immatriculationOptions.length" #hint>
                        Aucune immatriculation existante pour ce propriétaire — saisie libre.
                      </template>
                    </q-select>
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
              v-if="!hasNewCarteUpload && hasCarteDossierExistant && (loadingCarteDocs || carteExistingDocs.length || carteLibraryLoaded)"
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
                      <div v-if="doc.date_scan" class="text-caption text-grey-7 q-pa-xs">
                        {{ formatScanDate(doc.date_scan) }}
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
              <q-banner v-if="!hasNewCarteUpload" rounded dense class="bg-blue-1 text-primary text-caption q-mb-xs">
                Véhicule enregistré : la carte grise en dossier est réutilisée automatiquement.
              </q-banner>
              <q-banner v-else rounded dense class="bg-orange-1 text-deep-orange-9 text-caption q-mb-xs">
                Les 2 nouvelles photos seront enregistrées comme carte grise la plus récente (les anciennes restent en historique).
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
const { values, setFieldValue } = useFormContext()
const dateMecOptional = computed(() => authStore.hasRole(['admin', 'dv']))
const dateMecLabel = computed(() => (dateMecOptional.value ? 'Date de MEC' : 'Date de MEC *'))
const hasLinkedVehicule = computed(() => {
  const vid = values.vehicule_id
  return vid != null && vid !== ''
})

const needsCarteGriseUpload = computed(() => !hasLinkedVehicule.value)
const needsCarteReplaceSlot = computed(() => hasLinkedVehicule.value)

/** Nouvelles photos carte grise saisies dans le wizard (au moins une). */
const hasNewCarteUpload = computed(() => {
  const arr = values?.wizard_files?.carte_grise_vehicule
  return Array.isArray(arr) && arr.some((f) => f != null && f !== '')
})

/** Véhicule existant retrouvé via le propriétaire (même hors client sélectionné). */
const matchedVehicule = ref(null)
const hasCarteDossierExistant = computed(() => hasLinkedVehicule.value || matchedVehicule.value?.id != null)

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
  const names = new Set()
  for (const p of Array.isArray(clientStore.proprietaires) ? clientStore.proprietaires : []) {
    const name = String(p ?? '').trim()
    if (name) names.add(name)
  }
  const pool = Array.isArray(clientStore.wizardPool) ? clientStore.wizardPool : []
  for (const c of pool) {
    const nom = String(c?.nom ?? '').trim()
    if (nom) names.add(nom)
    const vehs = Array.isArray(c?.vehicules) ? c.vehicules : []
    for (const v of vehs) {
      const proprio = String(v?.proprietaire ?? '').trim()
      if (proprio) names.add(proprio)
    }
  }
  const current = String(values.vehicule?.proprietaire ?? '').trim()
  if (current) names.add(current)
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

function resetVehiculeCaracteristiques() {
  matchedVehicule.value = null
  setFieldValue('vehicule_id', null)
  setFieldValue('vehicule.immatriculation', '')
  setFieldValue('vehicule.marque', '')
  setFieldValue('vehicule.numero_chassis', '')
  setFieldValue('vehicule.date_mec', '')
}

/** Détache le véhicule lié sans effacer les champs saisis (immatriculation modifiée à la main). */
function detachVehicule() {
  matchedVehicule.value = null
  setFieldValue('vehicule_id', null)
}

function onProprietaireBlur(val, handleChange) {
  const v = sentenceCase(String(val ?? '').trim())
  handleChange(v)
  filteredProprietaireOptions.value = [...proprietaireOptions.value]
  if (!v) {
    resetVehiculeCaracteristiques()
    refreshProprietaireVehicules('')
  }
}

function normalizeDateMecInput(raw) {
  const m = /^(\d{4}-\d{2}-\d{2})/.exec(String(raw ?? '').trim())
  return m ? m[1] : ''
}

/** Véhicules déjà en mémoire : pool véhicules du wizard + résultats de recherche clients. */
function findExistingVehiculesForProprietaire(name) {
  const needle = normalizePropText(sentenceCase(String(name ?? '').trim())).replace(/\s+/g, ' ')
  if (!needle) return []
  const matches = []
  const seen = new Set()
  const addVehicule = (v, fallbackClientId) => {
    if (v?.id == null || seen.has(Number(v.id))) return
    const proprio = normalizePropText(String(v?.proprietaire ?? '').trim()).replace(/\s+/g, ' ')
    if (proprio !== needle) return
    seen.add(Number(v.id))
    matches.push({ ...v, client_id: v?.client_id ?? fallbackClientId })
  }
  const vehiculesPool = Array.isArray(clientStore.vehiculesPool) ? clientStore.vehiculesPool : []
  for (const v of vehiculesPool) addVehicule(v, null)
  const pool = Array.isArray(clientStore.wizardPool) ? clientStore.wizardPool : []
  for (const c of pool) {
    const vehs = Array.isArray(c?.vehicules) ? c.vehicules : []
    for (const v of vehs) addVehicule(v, c?.id)
  }
  return sortVehiculesForProprietaire(matches)
}

function sortVehiculesForProprietaire(list) {
  const selectedClientId = clientId.value
  return [...list].sort((a, b) => {
    const aSel = selectedClientId != null && Number(a.client_id) === Number(selectedClientId) ? 0 : 1
    const bSel = selectedClientId != null && Number(b.client_id) === Number(selectedClientId) ? 0 : 1
    if (aSel !== bSel) return aSel - bSel
    return String(a.immatriculation ?? '').localeCompare(String(b.immatriculation ?? ''), 'fr')
  })
}

let vehiculeSearchSeq = 0

/** Véhicules existants du propriétaire affiché (source des options d'immatriculation). */
const proprietaireVehicules = ref([])
const immatriculationOptions = computed(() =>
  Array.from(
    new Set(
      proprietaireVehicules.value
        .map((v) => String(v?.immatriculation ?? '').trim())
        .filter(Boolean)
    )
  )
)
const filteredImmatriculationOptions = ref([])

function refreshProprietaireVehicules(name) {
  const needle = normalizePropText(sentenceCase(String(name ?? '').trim())).replace(/\s+/g, ' ')
  proprietaireVehicules.value = findExistingVehiculesForProprietaire(name)
  filteredImmatriculationOptions.value = [...immatriculationOptions.value]
  if (!needle) return
  const seq = ++vehiculeSearchSeq
  clientStore.fetchVehiculesByProprietaire(name).then((rows) => {
    if (seq !== vehiculeSearchSeq) return
    const merged = [...proprietaireVehicules.value]
    const seen = new Set(merged.map((v) => Number(v.id)))
    for (const v of rows || []) {
      if (v?.id == null || seen.has(Number(v.id))) continue
      const proprio = normalizePropText(String(v?.proprietaire ?? '').trim()).replace(/\s+/g, ' ')
      if (proprio !== needle) continue
      seen.add(Number(v.id))
      merged.push({ ...v, client_id: v?.client_id ?? v?.client?.id })
    }
    proprietaireVehicules.value = sortVehiculesForProprietaire(merged)
    filteredImmatriculationOptions.value = [...immatriculationOptions.value]
  })
}

function filterImmatriculation(val, update) {
  const needle = normalizePropText(val).trim()
  if (needle === '') {
    update(() => {
      filteredImmatriculationOptions.value = [...immatriculationOptions.value]
    })
    return
  }
  update(() => {
    filteredImmatriculationOptions.value = immatriculationOptions.value.filter(
      (v) => normalizePropText(v).indexOf(needle) > -1
    )
  })
}

function findVehiculeByImmatriculation(immat) {
  const needle = normalizePropText(String(immat ?? '').trim()).replace(/\s+/g, ' ')
  if (!needle) return null
  const match = proprietaireVehicules.value.find(
    (v) => normalizePropText(String(v?.immatriculation ?? '').trim()).replace(/\s+/g, ' ') === needle
  )
  return match ?? null
}

/** Remplit marque, châssis, date MEC et lie le véhicule existant choisi par son immatriculation. */
function applyExistingVehicule(vehicule) {
  if (!vehicule) return
  matchedVehicule.value = vehicule
  setFieldValue('vehicule.immatriculation', String(vehicule.immatriculation ?? ''))
  setFieldValue('vehicule.marque', String(vehicule.marque ?? ''))
  setFieldValue('vehicule.numero_chassis', String(vehicule.numero_chassis ?? ''))
  setFieldValue('vehicule.date_mec', normalizeDateMecInput(vehicule.date_mec))
  let targetClientId = clientId.value
  if (targetClientId == null && vehicule.client_id != null) {
    /* Client non encore sélectionné : rattacher le dossier client propriétaire du véhicule existant. */
    const pool = Array.isArray(clientStore.wizardPool) ? clientStore.wizardPool : []
    const ownerClient =
      pool.find((c) => Number(c?.id) === Number(vehicule.client_id)) ||
      (vehicule.client && vehicule.client.id ? vehicule.client : null)
    if (ownerClient) {
      setFieldValue('client_id', ownerClient.id)
      setFieldValue('client', {
        nom: ownerClient.nom ?? '',
        cin: ownerClient.cin ?? '',
        adresse: ownerClient.adresse ?? '',
        contact_personne: ownerClient.contact_personne ?? '',
        telephone: ownerClient.telephone ?? '',
        email: ownerClient.email ?? '',
      })
      targetClientId = ownerClient.id
    }
  }
  const sameClient = targetClientId != null && Number(vehicule.client_id) === Number(targetClientId)
  setFieldValue('vehicule_id', sameClient ? vehicule.id : null)
}

function onProprietaireSelected(val, handleChange) {
  handleChange(val)
  resetVehiculeCaracteristiques()
  refreshProprietaireVehicules(val)
}

function onProprietaireInput(val, handleChange) {
  handleChange(val)
  const text = String(val ?? '').trim()
  if (!text) {
    resetVehiculeCaracteristiques()
    refreshProprietaireVehicules('')
    return
  }
  refreshProprietaireVehicules(text)
  if (!proprietaireVehicules.value.length) resetVehiculeCaracteristiques()
}

function onNewProprietaireValue(val, done, handleChange) {
  const v = sentenceCase(String(val ?? '').trim())
  if (!v) return
  done(v, 'add-unique')
  handleChange(v)
  resetVehiculeCaracteristiques()
  refreshProprietaireVehicules(v)
  if (!proprietaireOptions.value.includes(v)) {
    proprietaireOptions.value.push(v)
    proprietaireOptions.value.sort((a, b) => a.localeCompare(b, 'fr'))
  }
  filteredProprietaireOptions.value = [...proprietaireOptions.value]
}

function onImmatriculationSelected(val, handleChange) {
  const v = sentenceCase(String(val ?? '').trim())
  handleChange(v)
  filteredImmatriculationOptions.value = [...immatriculationOptions.value]
  const vehicule = findVehiculeByImmatriculation(v)
  if (vehicule) applyExistingVehicule(vehicule)
  else detachVehicule()
}

function onImmatriculationInput(val, handleChange) {
  handleChange(val)
  const text = String(val ?? '').trim()
  if (!text) {
    if (matchedVehicule.value) resetVehiculeCaracteristiques()
    else detachVehicule()
    return
  }
  const current = matchedVehicule.value
  if (current && normalizePropText(current.immatriculation) !== normalizePropText(sentenceCase(text))) {
    detachVehicule()
  }
}

function onImmatriculationBlur(val, handleChange) {
  const v = sentenceCase(String(val ?? '').trim())
  handleChange(v)
  filteredImmatriculationOptions.value = [...immatriculationOptions.value]
  const vehicule = findVehiculeByImmatriculation(v)
  if (vehicule) {
    if (matchedVehicule.value?.id !== vehicule.id) applyExistingVehicule(vehicule)
  } else {
    detachVehicule()
  }
}

function onNewImmatriculationValue(val, done, handleChange) {
  const v = sentenceCase(String(val ?? '').trim())
  if (!v) return
  done(v, 'add-unique')
  handleChange(v)
  detachVehicule()
}

watch(
  () => [clientStore.wizardPool, clientStore.proprietaires, clientStore.vehiculesPool],
  () => {
    refreshProprietaireOptions()
    refreshProprietaireVehicules(values.vehicule?.proprietaire ?? '')
  }
)

onMounted(() => {
  clientStore.loadProprietaires().then(() => refreshProprietaireOptions()).catch(() => {})
  clientStore.loadVehiculesPool().catch(() => {})
  refreshProprietaireOptions()
  refreshProprietaireVehicules(values.vehicule?.proprietaire ?? '')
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

function formatScanDate(raw) {
  if (!raw) return ''
  const d = new Date(raw)
  if (Number.isNaN(d.getTime())) return String(raw)
  return d.toLocaleString('fr-FR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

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

/** Client propriétaire du dossier carte grise : véhicule lié, sinon véhicule retrouvé via le propriétaire. */
const carteDossierClientId = computed(() => {
  const matched = matchedVehicule.value
  if (matched?.client_id != null) return Number(matched.client_id)
  return clientId.value
})

async function loadClientCartePhotos() {
  carteExistingDocs.value = []
  carteLibraryLoaded.value = false
  revokeCarteBlobUrls()
  cartePreviewById.value = {}
  const targetClientId = carteDossierClientId.value
  if (!targetClientId || !hasCarteDossierExistant.value) return
  loadingCarteDocs.value = true
  try {
    const { data } = await http.get(`/clients/${targetClientId}/photos-documents`, { skipLoadingBar: true })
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

watch([carteDossierClientId, hasCarteDossierExistant], loadClientCartePhotos, { immediate: true })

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
