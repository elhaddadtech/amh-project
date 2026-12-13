<template>
  <div class="photo-pair-uploader">
    <div v-if="caption" class="text-caption text-grey-7 q-mb-xs">{{ caption }}</div>
    <q-file
      outlined
      dense
      multiple
      use-chips
      :max-files="2"
      accept="image/*"
      clearable
      class="full-width"
      :model-value="qFileModel"
      :label="`${labelPrefix} — ${filledCount}/2${optional ? '' : ' *'}`"
      :hint="hintInline"
      @update:model-value="onQFileUpdate"
    />
    <q-btn
      v-if="showCameraButton"
      color="primary"
      outline
      icon="photo_camera"
      label="Prendre une photo"
      class="q-mt-sm"
      @click="takePhoto"
    />
    <div v-if="filledCount > 0" class="row q-col-gutter-sm q-mt-xs">
      <div v-for="idx in 2" :key="idx" class="col-12 col-sm-6">
        <template v-if="slotAt(idx - 1)">
          <div class="row items-center q-gutter-x-sm no-wrap">
            <span class="text-caption text-grey-7">Photo {{ idx }}</span>
            <q-img
              :src="previewUrls[idx - 1]"
              class="photo-pair-uploader__thumb"
              fit="cover"
              style="cursor: zoom-in"
              @click="openViewer(previewUrls[idx - 1], `Photo ${idx}`)"
            >
              <div class="absolute-top-right q-pa-xs">
                <q-btn round dense flat size="sm" icon="print" color="white" style="background: rgba(0,0,0,.45)" aria-label="Imprimer l'image" @click.stop="printPreview(idx - 1, `Photo ${idx}`)">
                  <q-tooltip>Imprimer l'image</q-tooltip>
                </q-btn>
                <q-btn round dense flat size="sm" icon="download" color="white" style="background: rgba(0,0,0,.45)" aria-label="Télécharger l'image" @click.stop="downloadPreview(idx - 1, `Photo ${idx}`)">
                  <q-tooltip>Télécharger l'image</q-tooltip>
                </q-btn>
              </div>
            </q-img>
            <q-btn flat dense round icon="delete" size="sm" color="negative" @click="setAt(idx - 1, null)">
              <q-tooltip>Retirer cette photo</q-tooltip>
            </q-btn>
          </div>
        </template>
      </div>
    </div>
    <PhotoFullscreenViewer v-model="viewerOpen" :src="viewerUrl" :title="viewerTitle" />
  </div>
</template>

<script setup>
import { computed, ref, watch, onBeforeUnmount } from 'vue'
import { useQuasar } from 'quasar'
import { Capacitor } from '@capacitor/core'
import { Camera, CameraResultType, CameraSource } from '@capacitor/camera'
import PhotoFullscreenViewer from './PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const props = defineProps({
  /** Ex. « Carte grise », « Carnet métrologique » */
  labelPrefix: { type: String, default: 'Photos' },
  caption: { type: String, default: '' },
  hintInline: {
    type: String,
    default: '2 photos max : sélectionnez les deux dans la même fenêtre, ou ajoutez-les une par une.',
  },
  /** Si true, pas d’astérisque « obligatoire » sur le libellé (ex. ajout optionnel hors assistant). */
  optional: { type: Boolean, default: false },
  /** Paire [fichier ou null, fichier ou null] — exactement 2 pour valider */
  modelValue: { type: Array, default: () => [null, null] },
})

const emit = defineEmits(['update:modelValue'])
const $q = useQuasar()
const showCameraButton = computed(() => {
  const platform = Capacitor.getPlatform()
  return platform === 'android' || platform === 'ios'
})

const previewUrls = ref(['', ''])

const viewerOpen = ref(false)
const viewerUrl = ref('')
const viewerTitle = ref('')

function openViewer(url, title) {
  if (!url) return
  viewerUrl.value = url
  viewerTitle.value = title || 'Photo'
  viewerOpen.value = true
}

async function downloadPreview(index, title) {
  const url = previewUrls.value[index]
  if (!url) return
  try {
    await downloadPhotoFile(null, { url, filename: title || `photo-${index + 1}` })
  } catch (e) {
    console.error('Download preview failed', e)
  }
}

async function printPreview(index, title) {
  const url = previewUrls.value[index]
  if (!url) return
  try {
    await printPhotoFile(null, { url, title: title || `photo-${index + 1}` })
  } catch (e) {
    console.error('Print preview failed', e)
  }
}

function normalizePair(v) {
  if (!Array.isArray(v)) return [null, null]
  return [v[0] ?? null, v[1] ?? null]
}

const pair = computed(() => normalizePair(props.modelValue))

const filledCount = computed(() => {
  const [a, b] = pair.value
  return (a instanceof File ? 1 : 0) + (b instanceof File ? 1 : 0)
})

/** Valeur affichée par q-file : uniquement les File réels (pas de null). */
const qFileModel = computed(() => {
  const [a, b] = pair.value
  const out = []
  if (a instanceof File) out.push(a)
  if (b instanceof File) out.push(b)
  return out.length ? out : null
})

function slotAt(i) {
  const p = pair.value
  return p[i] instanceof File ? p[i] : null
}

function toFileArray(v) {
  if (v == null) return []
  if (Array.isArray(v)) return v.filter((f) => f instanceof File)
  if (typeof FileList !== 'undefined' && v instanceof FileList) {
    return [...v].filter((f) => f instanceof File)
  }
  if (v instanceof File) return [v]
  return []
}

/**
 * Une seule fenêtre de sélection : 2 fichiers d’un coup → on les prend tels quels.
 * Un fichier à la fois : on remplit d’abord le 1er slot puis le 2e ; si les deux sont pleins,
 * un nouveau choix isolé remplace la 2e image (reprendre la 2e photo).
 */
function onQFileUpdate(newVal) {
  const picked = toFileArray(newVal)
  if (picked.length === 0) {
    emit('update:modelValue', [null, null])
    return
  }

  if (picked.length >= 2) {
    emit('update:modelValue', [picked[0], picked[1]])
    return
  }

  const one = picked[0]
  const [a, b] = pair.value

  if (!(one instanceof File)) {
    emit('update:modelValue', [null, null])
    return
  }

  if (!a || !(a instanceof File)) {
    emit('update:modelValue', [one, null])
    return
  }
  if (!b || !(b instanceof File)) {
    emit('update:modelValue', [a, one])
    return
  }
  emit('update:modelValue', [a, one])
}

function isCameraCancelError(error) {
  const msg = String(error?.message || error || '').toLowerCase()
  return msg.includes('cancel') || msg.includes('user cancelled') || msg.includes('no image selected')
}

async function photoToFileFromWebPath(webPath, format) {
  const response = await fetch(webPath)
  const blob = await response.blob()
  const normalizedExt = String(format || 'jpeg').toLowerCase()
  const ext = normalizedExt === 'jpeg' ? 'jpg' : normalizedExt
  const mime = blob.type || `image/${normalizedExt === 'jpg' ? 'jpeg' : normalizedExt}`
  return new File([blob], `camera_${Date.now()}.${ext}`, {
    type: mime,
    lastModified: Date.now(),
  })
}

function appendCapturedFile(file) {
  const [a, b] = pair.value
  if (!(a instanceof File)) {
    emit('update:modelValue', [file, b instanceof File ? b : null])
    return
  }
  if (!(b instanceof File)) {
    emit('update:modelValue', [a, file])
    return
  }
  emit('update:modelValue', [a, file])
}

async function takePhoto() {
  try {
    const photo = await Camera.getPhoto({
      source: CameraSource.Camera,
      resultType: CameraResultType.Uri,
      quality: 80,
      correctOrientation: true,
    })
    if (!photo?.webPath) {
      $q.notify({ type: 'warning', message: 'Photo non disponible.' })
      return
    }
    const file = await photoToFileFromWebPath(photo.webPath, photo.format)
    appendCapturedFile(file)
  } catch (error) {
    if (isCameraCancelError(error)) return
    $q.notify({ type: 'negative', message: "Impossible d'ouvrir la caméra." })
  }
}

function revokeBlob(url) {
  if (url && String(url).startsWith('blob:')) {
    try {
      URL.revokeObjectURL(url)
    } catch {
      /* ignore */
    }
  }
}

function setAt(index, file) {
  const [a, b] = pair.value
  const next = index === 0 ? [file || null, b] : [a, file || null]
  emit('update:modelValue', next)
}

watch(
  () => props.modelValue,
  (v) => {
    const [p0, p1] = normalizePair(v)
    const prev = previewUrls.value
    revokeBlob(prev[0])
    revokeBlob(prev[1])
    previewUrls.value = [
      p0 instanceof File ? URL.createObjectURL(p0) : '',
      p1 instanceof File ? URL.createObjectURL(p1) : '',
    ]
  },
  { deep: true, immediate: true },
)

onBeforeUnmount(() => {
  revokeBlob(previewUrls.value[0])
  revokeBlob(previewUrls.value[1])
})
</script>

<style scoped>
.photo-pair-uploader__thumb {
  width: 90px;
  max-width: 100%;
  height: 64px;
  border-radius: 6px;
  border: 1px solid var(--q-separator-color, rgba(0, 0, 0, 0.12));
}
</style>
