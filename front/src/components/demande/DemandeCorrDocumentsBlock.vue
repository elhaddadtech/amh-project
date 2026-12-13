<template>
  <q-card flat bordered class="corr-ref-card q-mt-md">
    <q-card-section class="q-pb-sm q-pt-md q-px-md">
      <div class="text-subtitle2 row items-center q-gutter-xs text-primary">
        <q-icon name="photo_library" size="20px" />
        {{ title }}
      </div>
      <div v-if="caption" class="text-caption text-grey-7 q-mt-xs">{{ caption }}</div>
      <div class="text-caption text-grey-8 q-mt-sm">
        {{ documents.length }}/2 photo(s) enregistrée(s)
      </div>
    </q-card-section>
    <q-card-section class="q-pt-none q-px-md q-pb-md">
      <div v-if="!documents.length && disableAdd" class="text-caption text-grey-6">
        Aucune image — ajout possible lorsque la prestation inclut une installation.
      </div>

      <div v-else-if="!documents.length" class="text-caption text-grey-7 q-mb-sm">
        Aucune image pour l’instant. Ajoutez jusqu’à deux photos ci-dessous.
      </div>

      <div class="row q-col-gutter-md q-mb-md">
        <div
          v-for="(doc, index) in documents"
          :key="doc.id || `doc-${index}`"
          class="col-12 col-sm-6"
        >
          <q-card flat bordered class="corr-doc-card">
            <div class="corr-doc-img-wrap">
              <q-img
                v-if="blobPreviewUrl(doc.id)"
                :src="blobPreviewUrl(doc.id)"
                fit="contain"
                class="corr-doc-img"
                spinner-color="primary"
                loading="lazy"
                style="cursor: zoom-in"
                @click="openViewerDoc(doc)"
              >
                <template #error>
                  <div class="absolute-full flex flex-center text-caption text-grey-7 q-pa-sm text-center">
                    Aperçu indisponible
                  </div>
                </template>
              </q-img>
              <div
                v-else-if="previewErrorMsg(doc.id)"
                class="corr-doc-img flex flex-center text-caption text-grey-7 q-pa-sm text-center"
              >
                {{ previewErrorMsg(doc.id) }}
              </div>
              <div v-else class="corr-doc-img flex flex-center">
                <q-spinner color="primary" size="28px" />
              </div>
            </div>
            <q-card-section class="q-py-sm q-px-sm">
              <div class="text-caption ellipsis" :title="doc.description || ''">
                {{ doc.description || 'Sans légende' }}
              </div>
              <div class="text-caption text-grey-6">ID {{ doc.id }}</div>
              <div class="row q-gutter-xs q-mt-xs no-wrap items-center">
                <q-file
                  dense
                  outlined
                  class="col"
                  accept="image/*"
                  label="Remplacer"
                  :disable="!demandeId || uploading"
                  @update:model-value="(f) => f && emitReplace(doc.id, f)"
                />
                <q-btn
                  flat
                  dense
                  round
                  color="primary"
                  icon="print"
                  :disable="!blobPreviewUrl(doc.id)"
                  @click="printDoc(doc)"
                >
                  <q-tooltip>Imprimer l'image</q-tooltip>
                </q-btn>
                <q-btn
                  flat
                  dense
                  round
                  color="primary"
                  icon="download"
                  :disable="!blobPreviewUrl(doc.id)"
                  @click="downloadDoc(doc)"
                >
                  <q-tooltip>Télécharger l'image</q-tooltip>
                </q-btn>
                <q-btn
                  flat
                  dense
                  round
                  color="negative"
                  icon="delete"
                  :disable="!demandeId || uploading"
                  @click="emit('delete', doc.id)"
                >
                  <q-tooltip>Supprimer cette photo</q-tooltip>
                </q-btn>
              </div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <q-file
        v-if="documents.length < 2 && !disableAdd"
        outlined
        dense
        accept="image/*"
        label="Ajouter une photo"
        clearable
        :disable="!demandeId || uploading"
        @update:model-value="(f) => f && emit('replace-or-add', { typeDocument, replaceId: null, file: f })"
      />
    </q-card-section>
    <PhotoFullscreenViewer
      v-model="viewerOpen"
      :src="viewerUrl"
      :title="viewerTitle"
    />
  </q-card>
</template>

<script setup>
import { ref, watch, onBeforeUnmount } from 'vue'
import http from '../../api/http'
import PhotoFullscreenViewer from '../ui/PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const props = defineProps({
  title: { type: String, required: true },
  caption: { type: String, default: '' },
  typeDocument: { type: String, required: true },
  documents: { type: Array, default: () => [] },
  demandeId: { type: [Number, String], default: null },
  uploading: { type: Boolean, default: false },
  disableAdd: { type: Boolean, default: false },
})

const emit = defineEmits(['replace-or-add', 'delete'])

/** @type {import('vue').Ref<Record<number|string, string>>} */
const blobUrls = ref({})
/** @type {import('vue').Ref<Record<number|string, string>>} */
const previewErrors = ref({})

const viewerOpen = ref(false)
const viewerUrl = ref('')
const viewerTitle = ref('')

function openViewerDoc(doc) {
  const url = blobPreviewUrl(doc.id)
  if (!url) return
  viewerUrl.value = url
  viewerTitle.value = doc.description || `Photo #${doc.id}`
  viewerOpen.value = true
}

let loadGen = 0

function revokeAll() {
  for (const u of Object.values(blobUrls.value)) {
    if (u && String(u).startsWith('blob:')) {
      URL.revokeObjectURL(u)
    }
  }
}

/** Signature des pièces pour recharger si l’API change le fichier (remplacement, etc.) */
function documentsWatchKey() {
  return (props.documents || [])
    .map((d) => `${d?.id ?? ''}:${d?.chemin_fichier ?? d?.cheminFichier ?? ''}`)
    .join('|')
}

watch(
  () => documentsWatchKey(),
  () => {
    const gen = ++loadGen
    revokeAll()
    blobUrls.value = {}
    const list = (props.documents || []).filter((d) => d?.id != null)
    previewErrors.value = {}

    Promise.all(
      list.map(async (doc) => {
        const id = doc.id
        try {
          const { data } = await http.get(`/photos-documents/${id}/fichier`, {
            responseType: 'blob',
            skipLoadingBar: true,
            headers: { Accept: '*/*' },
          })
          if (gen !== loadGen) return
          blobUrls.value = { ...blobUrls.value, [id]: URL.createObjectURL(data) }
        } catch (e) {
          if (gen !== loadGen) return
          const st = e?.response?.status
          let msg = 'Impossible de charger l’image. Réessayez ou rechargez la page.'
          if (st === 404) {
            msg =
              'Fichier ou route API introuvable (404). Sur le serveur : exécutez « php artisan route:clear » (cache de routes obsolète), puis réessayez.'
          } else if (st === 403) {
            msg = 'Accès refusé à cette image.'
          }
          previewErrors.value = { ...previewErrors.value, [id]: msg }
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

function blobPreviewUrl(id) {
  return blobUrls.value[id] || ''
}

function previewErrorMsg(id) {
  return previewErrors.value[id] || ''
}

function emitReplace(replaceId, file) {
  emit('replace-or-add', { typeDocument: props.typeDocument, replaceId, file })
}

async function downloadDoc(doc) {
  const url = blobPreviewUrl(doc.id)
  if (!url) return
  try {
    await downloadPhotoFile(doc, { url, filename: doc.description || `document-${doc.id}` })
  } catch (e) {
    console.error('Download document failed', e)
  }
}

async function printDoc(doc) {
  const url = blobPreviewUrl(doc.id)
  if (!url) return
  try {
    await printPhotoFile(doc, { url, title: doc.description || `document-${doc.id}` })
  } catch (e) {
    console.error('Print document failed', e)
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
