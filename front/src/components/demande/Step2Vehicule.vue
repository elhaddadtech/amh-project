<template>
  <div class="demande-wizard-step column q-gutter-md">
    <div class="row q-col-gutter-md">
      <div class="col-12 col-sm-6">
        <Field name="vehicule.marque" v-slot="{ value, handleChange, errorMessage }">
          <q-input
            class="full-width"
            outlined
            dense
            label="Marque *"
            :model-value="value"
            @update:model-value="handleChange"
            @blur="handleChange(sentenceCase(value))"
            :error="!!errorMessage"
            :error-message="errorMessage"
          />
        </Field>
      </div>
      <div class="col-12 col-sm-6">
        <Field name="vehicule.proprietaire" v-slot="{ value, handleChange, errorMessage }">
          <q-input
            class="full-width"
            outlined
            dense
            label="Propriétaire du véhicule *"
            :model-value="value"
            @update:model-value="handleChange"
            @blur="handleChange(sentenceCase(value))"
            :error="!!errorMessage"
            :error-message="errorMessage"
          />
        </Field>
      </div>
    </div>
    <div class="row q-col-gutter-md">
      <div class="col-12 col-sm-6">
        <Field name="vehicule.immatriculation" v-slot="{ value, handleChange, errorMessage }">
          <q-input
            class="full-width"
            outlined
            dense
            label="Immatriculation *"
            :model-value="value"
            @update:model-value="handleChange"
            @blur="handleChange(sentenceCase(value))"
            :error="!!errorMessage"
            :error-message="errorMessage"
          />
        </Field>
      </div>
      <div class="col-12 col-sm-6">
        <Field name="vehicule.numero_chassis" v-slot="{ value, handleChange, errorMessage }">
          <q-input
            class="full-width"
            outlined
            dense
            maxlength="50"
            label="N° du châssis *"
            :model-value="value"
            @update:model-value="handleChange"
            @blur="handleChange(String(value ?? '').trim())"
            :error="!!errorMessage"
            :error-message="errorMessage"
          />
        </Field>
      </div>
    </div>
    <Field name="vehicule.date_mec" v-slot="{ value, handleChange, errorMessage }">
      <q-input
        class="full-width"
        outlined
        dense
        maxlength="10"
        :label="dateMecLabel"
        :model-value="manualDateFieldDisplay(value)"
        placeholder="31/12/2020"
        hint="Saisie manuelle — JJ/MM/AAAA (ex. 12032023)"
        inputmode="numeric"
        autocomplete="off"
        :error="!!errorMessage"
        :error-message="errorMessage"
        @update:model-value="(v) => handleChange(formatManualDateFrInput(v))"
        @blur="handleChange(parseManualDateFrToIso(value))"
      />
    </Field>
    <div
      v-if="hasLinkedVehicule && (loadingCarteDocs || carteExistingDocs.length || carteLibraryLoaded)"
      class="column q-gutter-sm"
    >
      <div class="text-subtitle2 text-grey-9">Carte grise — dossier client</div>
      <q-linear-progress
        v-if="loadingCarteDocs || hydratingCartePreviews"
        indeterminate
        color="primary"
        size="4px"
      />
      <template v-else-if="carteExistingDocs.length">
        <div class="row q-col-gutter-sm">
          <div v-for="doc in carteExistingDocs" :key="doc.id" class="col-6 col-sm-4">
            <q-card flat bordered class="overflow-hidden">
              <q-img
                v-if="cartePreviewById[doc.id]"
                :src="cartePreviewById[doc.id]"
                :ratio="4 / 3"
                fit="cover"
                spinner-color="primary"
                class="bg-grey-3"
                style="cursor: zoom-in"
                @click="openCarteViewer(doc)"
              />
              <div v-else class="carte-thumb-placeholder bg-grey-3 flex flex-center">
                <q-spinner color="primary" size="28px" />
              </div>
            </q-card>
          </div>
        </div>
        <div class="text-caption text-grey-7">
          Photos existantes. Vous pouvez les remplacer ci-dessous si le véhicule est déjà enregistré.
        </div>
      </template>
      <div v-else class="text-caption text-grey-7">
        Aucune photo de carte grise pour ce client. Ajoutez-en avec le téléversement ci-dessous.
      </div>
    </div>

    <Field v-if="needsCarteGriseUpload" name="wizard_files.carte_grise_vehicule" v-slot="{ value, handleChange, errorMessage }">
      <div class="full-width">
        <PhotoPairUploader
          label-prefix="Carte grise"
          caption="Exactement 2 photos obligatoires — deux vues ou recto/verso (max. 20 Mo chacune)."
          :model-value="Array.isArray(value) ? value : [null, null]"
          @update:model-value="handleChange"
        />
        <div v-if="errorMessage" class="text-negative text-caption q-mt-xs">{{ errorMessage }}</div>
      </div>
    </Field>
    <template v-else-if="needsCarteReplaceSlot">
      <q-banner rounded class="bg-info text-white q-mb-sm">
        Véhicule existant : la carte en dossier est réutilisée. Importez 2 nouvelles photos seulement pour la mettre à jour.
      </q-banner>
      <Field name="wizard_files.carte_grise_vehicule" v-slot="{ value, handleChange, errorMessage }">
        <div class="full-width">
          <PhotoPairUploader
            label-prefix="Remplacement carte grise"
            caption="Optionnel — 0 ou 2 photos (max. 20 Mo chacune)."
            :model-value="Array.isArray(value) ? value : [null, null]"
            @update:model-value="handleChange"
          />
          <div v-if="errorMessage" class="text-negative text-caption q-mt-xs">{{ errorMessage }}</div>
        </div>
      </Field>
    </template>
    <PhotoFullscreenViewer v-model="viewerOpen" :src="viewerUrl" :title="viewerTitle" />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Field, useFormContext } from 'vee-validate'
import { useAuthStore } from '../../stores/auth'
import { sentenceCase } from '../../utils/demandeTextNormalize'
import http from '../../api/http'
import { formatManualDateFrInput, manualDateFieldDisplay, parseManualDateFrToIso } from '../../utils/manualDateFr'
import PhotoPairUploader from '../ui/PhotoPairUploader.vue'
import PhotoFullscreenViewer from '../ui/PhotoFullscreenViewer.vue'

const authStore = useAuthStore()
const { values } = useFormContext()
const dateMecOptional = computed(() => authStore.hasRole(['admin', 'dv']))
const dateMecLabel = computed(() => (dateMecOptional.value ? 'Date de MEC' : 'Date de MEC *'))
const hasLinkedVehicule = computed(() => {
  const vid = values.vehicule_id
  return vid != null && vid !== ''
})

const needsCarteGriseUpload = computed(() => !hasLinkedVehicule.value)
const needsCarteReplaceSlot = computed(() => hasLinkedVehicule.value)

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
</style>
