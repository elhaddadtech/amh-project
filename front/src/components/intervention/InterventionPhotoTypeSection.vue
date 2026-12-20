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
    <q-linear-progress
      v-if="minCount > 0"
      :value="Math.min(savedCount / minCount, 1)"
      :color="countOk ? 'positive' : 'primary'"
      class="q-mb-md"
      rounded
    />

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
      class="q-mb-md mobile-camera-btn"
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
              class="mobile-delete-btn"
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

async function compressImage(file) {
  if (!file || !file.type || !file.type.startsWith('image/')) return file
  try {
    const bitmap = await createImageBitmap(file)
    const maxDim = 1920
    let { width, height } = bitmap
    if (width > maxDim || height > maxDim) {
      const scale = maxDim / Math.max(width, height)
      width = Math.round(width * scale)
      height = Math.round(height * scale)
    }
    const canvas = document.createElement('canvas')
    canvas.width = width
    canvas.height = height
    const ctx = canvas.getContext('2d')
    ctx.drawImage(bitmap, 0, 0, width, height)
    bitmap.close()
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.8))
    if (!blob) return file
    const name = (file.name || 'photo').replace(/\.[^.]+$/, '') + '.jpg'
    return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() })
  } catch (e) {
    return file
  }
}

async function onFilesPicked(value) {
  const list = (Array.isArray(value) ? value : value ? [value] : []).filter((f) => f instanceof File)
  if (!list.length) return
  const compressed = await Promise.all(list.map((f) => compressImage(f)))
  emit('files-picked', compressed)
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

@media (max-width: 1023px) {
  /* Cibles tactiles plus grandes sur mobile/tablette */
  .intervention-photo-section .q-field--dense .q-field__control,
  .intervention-photo-section .q-btn--dense {
    min-height: 44px;
  }
  .intervention-photo-section .q-field__input,
  .intervention-photo-section .q-select__input {
    font-size: 16px;
  }
  .mobile-camera-btn {
    width: 100%;
    min-height: 48px;
    font-size: 16px;
  }
  .intervention-photo-section .q-btn--round {
    min-width: 40px;
    min-height: 40px;
  }
  .mobile-delete-btn {
    width: 100%;
    min-height: 44px;
    justify-content: center;
  }
}
</style>
