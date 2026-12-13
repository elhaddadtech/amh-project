<template>
  <q-card flat bordered class="q-pa-md q-mb-md intervention-photo-section">
    <div class="text-subtitle2 q-mb-sm">{{ title }}</div>
    <div class="text-caption text-grey-7 q-mb-sm">{{ caption }}</div>
    <div class="row items-center q-gutter-sm q-mb-md">
      <q-badge :color="countOk ? 'positive' : 'primary'" outline>
        {{ badgeLabel }}
      </q-badge>
      <q-spinner v-if="uploading" color="primary" size="20px" />
    </div>

    <q-file
      outlined
      dense
      multiple
      accept="image/*"
      label="Ajouter des photos (caméra ou fichiers)"
      class="full-width q-mb-sm"
      :disable="uploading"
      @update:model-value="onFilesPicked"
    />
    <q-btn
      v-if="showCamera"
      color="primary"
      outline
      dense
      icon="photo_camera"
      label="Prendre une photo"
      class="q-mb-md"
      :disable="uploading"
      @click="emit('take-camera')"
    />

    <div v-if="!photos.length" class="text-caption text-grey-7">
      Aucune photo enregistrée pour cette rubrique.
    </div>
    <div v-else class="row q-col-gutter-md">
      <div v-for="photo in photos" :key="photo.id" class="col-12 col-sm-6 col-md-4">
        <q-card flat bordered class="full-height">
          <q-img
            :src="photo.url"
            ratio="1.2"
            fit="cover"
            spinner-color="primary"
            style="cursor: zoom-in"
            @click="openViewer(photo)"
          />
          <q-card-section class="q-pa-sm">
            <div class="text-caption ellipsis">
              {{ photo.description || photo.type_photo || `Photo #${photo.id}` }}
            </div>
          </q-card-section>
          <q-card-actions align="right" class="q-pt-none">
            <q-btn
              flat
              dense
              round
              size="sm"
              color="primary"
              icon="print"
              aria-label="Imprimer l'image"
              :disable="!photo?.url && photo?.id == null"
              :loading="printingPhotoKey === photoDownloadKey(photo)"
              @click.stop="printPhoto(photo)"
            >
              <q-tooltip>Imprimer l'image</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              size="sm"
              color="primary"
              icon="download"
              aria-label="Télécharger l'image"
              :disable="!photo?.url && photo?.id == null"
              :loading="downloadingPhotoKey === photoDownloadKey(photo)"
              @click.stop="downloadPhoto(photo)"
            >
              <q-tooltip>Télécharger l'image</q-tooltip>
            </q-btn>
            <q-btn
              v-if="!readonlyPhotoIds.includes(photo.id)"
              flat
              dense
              color="negative"
              icon="delete"
              label="Supprimer"
              :loading="deletingPhotoIds.includes(photo.id)"
              :disable="uploading"
              @click="emit('delete', photo)"
            />
          </q-card-actions>
        </q-card>
      </div>
    </div>
    <PhotoFullscreenViewer
      v-model="viewerOpen"
      :src="viewerUrl"
      :title="viewerTitle"
    />
  </q-card>
</template>

<script setup>
import { computed, ref } from 'vue'
import PhotoFullscreenViewer from '../ui/PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const props = defineProps({
  title: { type: String, required: true },
  caption: { type: String, default: '' },
  minCount: { type: Number, default: 1 },
  photos: { type: Array, default: () => [] },
  uploading: { type: Boolean, default: false },
  showCamera: { type: Boolean, default: false },
  deletingPhotoIds: { type: Array, default: () => [] },
  /** IDs non supprimables (ex. carnet déjà sur la fiche demande). */
  readonlyPhotoIds: { type: Array, default: () => [] },
})

const emit = defineEmits(['files-picked', 'take-camera', 'delete'])

const savedCount = computed(() => (Array.isArray(props.photos) ? props.photos.length : 0))
const countOk = computed(() => savedCount.value >= props.minCount)
const badgeLabel = computed(() => {
  if (props.minCount <= 0) {
    return savedCount.value
      ? `${savedCount.value} photo(s) · optionnel`
      : 'Optionnel'
  }
  return `${savedCount.value} / ${props.minCount} minimum`
})

function onFilesPicked(value) {
  const list = (Array.isArray(value) ? value : value ? [value] : []).filter((f) => f instanceof File)
  if (!list.length) return
  emit('files-picked', list)
}

const viewerOpen = ref(false)
const viewerUrl = ref('')
const viewerTitle = ref('')
const downloadingPhotoKey = ref('')
const printingPhotoKey = ref('')

function photoDownloadKey(photo) {
  return `${photo?.type_photo || 'photo'}-${photo?.id ?? ''}`
}

function openViewer(photo) {
  if (!photo?.url) return
  viewerUrl.value = photo.url
  viewerTitle.value = photo.description || photo.type_photo || `Photo #${photo.id}`
  viewerOpen.value = true
}

async function downloadPhoto(photo) {
  const key = photoDownloadKey(photo)
  if (downloadingPhotoKey.value === key) return
  downloadingPhotoKey.value = key
  try {
    await downloadPhotoFile(photo)
  } catch (e) {
    console.error('Download verifier photo failed', e)
  }
}

async function printPhoto(photo) {
  const key = photoDownloadKey(photo)
  if (printingPhotoKey.value === key) return
  printingPhotoKey.value = key
  try {
    await printPhotoFile(photo)
  } catch (e) {
    console.error('Print verifier photo failed', e)
  } finally {
    if (printingPhotoKey.value === key) {
      printingPhotoKey.value = ''
    }
  }
}
</script>

<style scoped>
.intervention-photo-section {
  border-color: var(--border, rgba(255, 255, 255, 0.12));
}
</style>
