<template>
  <q-card flat bordered class="overflow-hidden">
    <div
      v-if="previewUrl"
      class="photo-doc-preview__img-wrap"
      role="button"
      tabindex="0"
      aria-label="Agrandir la photo"
      @click="openViewer"
      @keydown.enter.prevent="openViewer"
      @keydown.space.prevent="openViewer"
    >
      <q-img
        :src="previewUrl"
        :ratio="4 / 3"
        fit="cover"
        class="bg-grey-3 photo-doc-preview__img"
        spinner-color="primary"
      >
        <template #error>
          <div class="absolute-full flex flex-center text-caption text-grey-7 q-pa-sm text-center">
            Aperçu indisponible
          </div>
        </template>
        <div class="absolute-top-right q-pa-xs row q-gutter-xs">
          <q-btn
            round
            dense
            flat
            icon="print"
            color="white"
            class="photo-doc-preview__fs-btn"
            aria-label="Imprimer l'image"
            :loading="printing"
            @click.stop="onPrint"
          >
            <q-tooltip>Imprimer l'image</q-tooltip>
          </q-btn>
          <q-btn
            round
            dense
            flat
            icon="download"
            color="white"
            class="photo-doc-preview__fs-btn"
            aria-label="Télécharger l'image"
            :loading="downloading"
            @click.stop="onDownload"
          >
            <q-tooltip>Télécharger l'image</q-tooltip>
          </q-btn>
          <q-btn
            round
            dense
            flat
            icon="fullscreen"
            color="white"
            class="photo-doc-preview__fs-btn"
            aria-label="Plein écran"
            @click.stop="openViewer"
          >
            <q-tooltip>Agrandir / zoom</q-tooltip>
          </q-btn>
        </div>
      </q-img>
    </div>
    <div
      v-else-if="loading"
      class="cv-carte-preview-placeholder flex flex-center bg-grey-3"
    >
      <q-spinner color="primary" size="28px" />
    </div>
    <div
      v-else
      class="cv-carte-preview-placeholder flex flex-center bg-grey-3 text-caption text-grey-7 q-pa-sm text-center"
    >
      {{ errorMessage || 'Aperçu indisponible' }}
    </div>
    <q-card-actions v-if="$slots.actions" align="right" dense>
      <slot name="actions" />
    </q-card-actions>

    <PhotoFullscreenViewer
      v-model="viewerOpen"
      :src="previewUrl"
      :title="viewerTitle"
    />
  </q-card>
</template>

<script setup>
import { ref } from 'vue'
import PhotoFullscreenViewer from './PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const props = defineProps({
  previewUrl: { type: String, default: '' },
  loading: { type: Boolean, default: false },
  errorMessage: { type: String, default: '' },
  viewerTitle: { type: String, default: 'Carte grise' },
})

const viewerOpen = ref(false)
const downloading = ref(false)
const printing = ref(false)

function openViewer() {
  if (!props.previewUrl) return
  viewerOpen.value = true
}

async function onDownload() {
  if (!props.previewUrl || downloading.value) return
  downloading.value = true
  try {
    await downloadPhotoFile(null, {
      url: props.previewUrl,
      filename: props.viewerTitle || 'document',
    })
  } catch (e) {
    console.error('Download photo failed', e)
  } finally {
    downloading.value = false
  }
}

async function onPrint() {
  if (!props.previewUrl || printing.value) return
  printing.value = true
  try {
    await printPhotoFile(null, {
      url: props.previewUrl,
      title: props.viewerTitle || 'document',
    })
  } catch (e) {
    console.error('Print photo failed', e)
  } finally {
    printing.value = false
  }
}
</script>

<style scoped>
.cv-carte-preview-placeholder {
  aspect-ratio: 4 / 3;
}

.photo-doc-preview__img-wrap {
  cursor: zoom-in;
}

.photo-doc-preview__img-wrap:focus-visible {
  outline: 2px solid var(--q-primary);
  outline-offset: 2px;
}

.photo-doc-preview__fs-btn {
  background: rgba(0, 0, 0, 0.45);
}
</style>
