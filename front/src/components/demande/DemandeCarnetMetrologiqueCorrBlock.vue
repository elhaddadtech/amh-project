<template>
  <q-card flat bordered class="corr-ref-card q-mt-md">
    <q-card-section class="q-pb-sm q-pt-md q-px-md">
      <div class="text-subtitle2 row items-center q-gutter-xs text-primary">
        <q-icon name="photo_library" size="20px" />
        {{ title }}
      </div>
      <div v-if="caption" class="text-caption text-grey-7 q-mt-xs">{{ caption }}</div>
      <div class="text-caption text-grey-8 q-mt-sm">
        {{ allPhotos.length }}/2 photo(s) enregistrée(s)
      </div>
    </q-card-section>
    <q-card-section class="q-pt-none q-px-md q-pb-md">
      <div v-if="!allPhotos.length" class="text-caption text-grey-7 q-mb-sm">
        Le vérificateur n’a pas encore uploadé de photos.
      </div>

      <div v-if="allPhotos.length" class="row q-col-gutter-md q-mb-md">
        <div v-for="photo in allPhotos" :key="photo.key" class="col-12 col-sm-6">
          <q-card flat bordered class="corr-doc-card">
            <div class="corr-doc-img-wrap">
              <q-img
                v-if="blobPreviewUrl(photo.key)"
                :src="blobPreviewUrl(photo.key)"
                fit="contain"
                class="corr-doc-img"
                spinner-color="primary"
                loading="lazy"
                style="cursor: zoom-in"
                @click="openViewerPhoto(photo)"
              >
                <template #error>
                  <div class="absolute-full flex flex-center text-caption text-grey-7 q-pa-sm text-center">
                    Aperçu indisponible
                  </div>
                </template>
              </q-img>
              <div
                v-else-if="previewErrorMsg(photo.key)"
                class="corr-doc-img flex flex-center text-caption text-grey-7 q-pa-sm text-center"
              >
                {{ previewErrorMsg(photo.key) }}
              </div>
              <div v-else class="corr-doc-img flex flex-center">
                <q-spinner color="primary" size="28px" />
              </div>
            </div>
            <q-card-section class="q-py-sm q-px-sm">
              <div class="text-caption ellipsis" :title="photo.description || ''">
                {{ photo.description || 'Carnet métrologique' }}
              </div>
              <div class="text-caption text-grey-6">
                {{ photo.source === 'verifier' ? 'Vérificateur' : 'Fiche demande' }} · ID {{ photo.id }}
              </div>
              <div class="row q-gutter-xs q-mt-xs no-wrap items-center">
                <q-file
                  dense
                  outlined
                  class="col"
                  accept="image/*"
                  label="Remplacer"
                  :disable="!canModify || uploading"
                  @update:model-value="(f) => f && replacePhoto(photo, f)"
                />
                <q-btn
                  flat
                  dense
                  round
                  color="primary"
                  icon="print"
                  :disable="!blobPreviewUrl(photo.key)"
                  @click="printPhoto(photo)"
                >
                  <q-tooltip>Imprimer l'image</q-tooltip>
                </q-btn>
                <q-btn
                  flat
                  dense
                  round
                  color="primary"
                  icon="download"
                  :disable="!blobPreviewUrl(photo.key)"
                  @click="downloadPhoto(photo)"
                >
                  <q-tooltip>Télécharger l'image</q-tooltip>
                </q-btn>
                <q-btn
                  flat
                  dense
                  round
                  color="negative"
                  icon="delete"
                  :disable="!canModify || uploading"
                  @click="confirmDelete(photo)"
                >
                  <q-tooltip>Supprimer cette photo</q-tooltip>
                </q-btn>
              </div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <q-file
        v-if="allPhotos.length < 2"
        outlined
        dense
        accept="image/*"
        label="Ajouter une photo (admin)"
        clearable
        :disable="!canModify || uploading"
        @update:model-value="(f) => f && addPhoto(f)"
      />
      <q-linear-progress v-if="uploading" indeterminate color="primary" size="3px" class="q-mt-sm" />
    </q-card-section>

    <PhotoFullscreenViewer
      v-model="viewerOpen"
      :src="viewerUrl"
      :title="viewerTitle"
    />
  </q-card>
</template>

<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import PhotoFullscreenViewer from '../ui/PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const DOC_CARNET = 'carnet_metrologique'

const props = defineProps({
  title: { type: String, required: true },
  caption: { type: String, default: '' },
  verifierPhotos: { type: Array, default: () => [] },
  documents: { type: Array, default: () => [] },
  demandeId: { type: [Number, String], default: null },
  interventionId: { type: [Number, String], default: null },
})

const emit = defineEmits(['changed'])

const $q = useQuasar()
const notify = useNotificationStore()

const uploading = ref(false)
const canModify = computed(() => props.demandeId != null && props.demandeId !== '')

const allPhotos = computed(() => {
  const verifier = (Array.isArray(props.verifierPhotos) ? props.verifierPhotos : [])
    .filter((p) => p?.id != null && String(p?.type_photo ?? '').trim().toLowerCase() === DOC_CARNET)
    .map((p) => ({
      key: `verifier-${p.id}`,
      id: p.id,
      source: 'verifier',
      description: p.description || 'Carnet métrologique — vérificateur',
      chemin_fichier: p.chemin_fichier || p.cheminFichier || '',
      raw: p,
    }))
  const docs = (Array.isArray(props.documents) ? props.documents : [])
    .filter((d) => d?.id != null && String(d?.type_document ?? d?.typeDocument ?? '').trim().toLowerCase() === DOC_CARNET)
    .map((d) => ({
      key: `demande-${d.id}`,
      id: d.id,
      source: 'demande',
      description: d.description || 'Carnet métrologique — fiche demande',
      chemin_fichier: d.chemin_fichier || d.cheminFichier || '',
      raw: d,
    }))
  return [...verifier, ...docs]
})

/** @type {import('vue').Ref<Record<string, string>>} */
const blobUrls = ref({})
/** @type {import('vue').Ref<Record<string, string>>} */
const previewErrors = ref({})
const viewerOpen = ref(false)
const viewerUrl = ref('')
const viewerTitle = ref('')

let loadGen = 0

function revokeAll() {
  for (const u of Object.values(blobUrls.value)) {
    if (u && String(u).startsWith('blob:')) {
      URL.revokeObjectURL(u)
    }
  }
}

function documentsWatchKey() {
  return allPhotos.value
    .map((p) => `${p.key}:${p.chemin_fichier}`)
    .join('|')
}

function fileUrlPath(photo) {
  return photo.source === 'verifier'
    ? `/photos-vehicule/${photo.id}/fichier`
    : `/photos-documents/${photo.id}/fichier`
}

watch(
  () => documentsWatchKey(),
  () => {
    const gen = ++loadGen
    revokeAll()
    blobUrls.value = {}
    previewErrors.value = {}
    const list = allPhotos.value

    Promise.all(
      list.map(async (photo) => {
        try {
          const { data } = await http.get(fileUrlPath(photo), {
            responseType: 'blob',
            skipLoadingBar: true,
            headers: { Accept: '*/*' },
          })
          if (gen !== loadGen) return
          blobUrls.value = { ...blobUrls.value, [photo.key]: URL.createObjectURL(data) }
        } catch (e) {
          if (gen !== loadGen) return
          const st = e?.response?.status
          let msg = 'Impossible de charger l’image. Réessayez ou rechargez la page.'
          if (st === 404) {
            msg = 'Fichier ou route API introuvable (404). Sur le serveur : exécutez « php artisan route:clear », puis réessayez.'
          } else if (st === 403) {
            msg = 'Accès refusé à cette image.'
          }
          previewErrors.value = { ...previewErrors.value, [photo.key]: msg }
        }
      }),
    )
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  loadGen++
  revokeAll()
})

function blobPreviewUrl(key) {
  return blobUrls.value[key] || ''
}

function previewErrorMsg(key) {
  return previewErrors.value[key] || ''
}

function openViewerPhoto(photo) {
  const url = blobPreviewUrl(photo.key)
  if (!url) return
  viewerUrl.value = url
  viewerTitle.value = photo.description || `Carnet métrologique #${photo.id}`
  viewerOpen.value = true
}

function validateFile(file) {
  const maxBytes = 20 * 1024 * 1024
  if (!(file instanceof File) || file.size <= 0 || file.size > maxBytes) {
    notify.error('Choisir une image valide (20 Mo maximum).')
    return false
  }
  return true
}

function postFormData(url, fd) {
  return http.post(url, fd, {
    skipLoadingBar: true,
    transformRequest: [(data, headers) => {
      if (data instanceof FormData) delete headers['Content-Type']
      return data
    }],
  })
}

async function uploadToIntervention(file) {
  if (props.interventionId == null || props.interventionId === '') {
    return uploadToDemandeDocument(file)
  }
  const fd = new FormData()
  fd.append('type_photo', DOC_CARNET)
  fd.append('description', 'Carnet métrologique — admin')
  fd.append('file', file)
  return postFormData(`/interventions/${props.interventionId}/photos`, fd)
}

async function uploadToDemandeDocument(file) {
  const fd = new FormData()
  fd.append('type_document', DOC_CARNET)
  fd.append('description', 'Carnet métrologique — admin')
  fd.append('file', file)
  return postFormData(`/demandes/${props.demandeId}/documents`, fd)
}

async function addPhoto(file) {
  if (!canModify.value || !validateFile(file)) return
  if (allPhotos.value.length >= 2) {
    notify.warning('Limite de 2 photos atteinte. Supprimez ou remplacez une image existante.')
    return
  }
  uploading.value = true
  try {
    await uploadToIntervention(file)
    notify.success('Photo ajoutée.')
    emit('changed')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Téléversement impossible.')
  } finally {
    uploading.value = false
  }
}

async function replacePhoto(photo, file) {
  if (!canModify.value || !validateFile(file)) return
  uploading.value = true
  try {
    if (photo.source === 'verifier') {
      await http.delete(`/photos-vehicule/${photo.id}`, { skipLoadingBar: true })
      await uploadToIntervention(file)
    } else {
      await http.delete(`/photos-documents/${photo.id}`, { skipLoadingBar: true })
      await uploadToDemandeDocument(file)
    }
    notify.success('Photo remplacée.')
    emit('changed')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Remplacement impossible.')
  } finally {
    uploading.value = false
  }
}

function confirmDelete(photo) {
  if (!canModify.value) return
  $q.dialog({
    title: 'Supprimer la photo ?',
    message: 'Cette action est définitive. Vous pourrez téléverser une nouvelle image ensuite.',
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    uploading.value = true
    try {
      if (photo.source === 'verifier') {
        await http.delete(`/photos-vehicule/${photo.id}`, { skipLoadingBar: true })
      } else {
        await http.delete(`/photos-documents/${photo.id}`, { skipLoadingBar: true })
      }
      notify.success('Photo supprimée.')
      emit('changed')
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Suppression impossible.')
    } finally {
      uploading.value = false
    }
  })
}

async function downloadPhoto(photo) {
  const url = blobPreviewUrl(photo.key)
  if (!url) return
  try {
    await downloadPhotoFile(photo.raw, { url, filename: photo.description || `carnet-metrologique-${photo.id}` })
  } catch (e) {
    console.error('Download carnet photo failed', e)
  }
}

async function printPhoto(photo) {
  const url = blobPreviewUrl(photo.key)
  if (!url) return
  try {
    await printPhotoFile(photo.raw, { url, title: photo.description || `carnet-metrologique-${photo.id}` })
  } catch (e) {
    console.error('Print carnet photo failed', e)
  }
}
</script>

<style scoped>
.corr-doc-card {
  background: var(--bg-main, #fff);
}
.corr-doc-img-wrap {
  border-bottom: 1px solid var(--border, rgba(0, 0, 0, 0.12));
  background: rgba(0, 0, 0, 0.04);
}
.corr-doc-img {
  height: 160px;
  max-width: 100%;
}
</style>
