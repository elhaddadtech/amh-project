<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    maximized
    transition-show="fade"
    transition-hide="fade"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <q-card class="photo-fs-viewer column no-wrap">
      <q-toolbar class="photo-fs-viewer__toolbar">
        <q-toolbar-title class="ellipsis">{{ title || 'Photo' }}</q-toolbar-title>
        <q-btn
          v-if="src"
          flat
          round
          dense
          icon="print"
          aria-label="Imprimer l'image"
          :loading="printing"
          @click="onPrint"
        >
          <q-tooltip>Imprimer l'image</q-tooltip>
        </q-btn>
        <q-btn
          v-if="src"
          flat
          round
          dense
          icon="download"
          aria-label="Télécharger l'image"
          :loading="downloading"
          @click="onDownload"
        >
          <q-tooltip>Télécharger l'image</q-tooltip>
        </q-btn>
        <q-btn flat round dense icon="remove" aria-label="Zoom arrière" @click="zoomOut" />
        <q-btn flat dense no-caps class="photo-fs-viewer__zoom-label" :label="`${Math.round(scale * 100)}%`" @click="resetView" />
        <q-btn flat round dense icon="add" aria-label="Zoom avant" @click="zoomIn" />
        <q-btn flat round dense icon="fit_screen" aria-label="Réinitialiser" @click="resetView">
          <q-tooltip>Réinitialiser zoom</q-tooltip>
        </q-btn>
        <q-btn flat round dense icon="close" aria-label="Fermer" @click="close" />
      </q-toolbar>
      <q-separator dark />
      <div
        ref="viewportRef"
        class="photo-fs-viewer__viewport col"
        :class="{ 'photo-fs-viewer__viewport--pan': scale > 1 }"
        @wheel.prevent="onWheel"
        @mousedown="onMouseDown"
        @mousemove="onMouseMove"
        @mouseup="onMouseUp"
        @mouseleave="onMouseUp"
        @dblclick="onDoubleClick"
        @touchstart.passive="onTouchStart"
        @touchmove.prevent="onTouchMove"
        @touchend="onTouchEnd"
        @touchcancel="onTouchEnd"
      >
        <img
          v-if="src"
          :src="src"
          :style="imageStyle"
          class="photo-fs-viewer__img"
          draggable="false"
          alt=""
        />
        <div v-else class="photo-fs-viewer__empty flex flex-center text-grey-5">
          Aperçu indisponible
        </div>
      </div>
      <div class="photo-fs-viewer__hint text-caption text-grey-5 q-pa-sm text-center">
        Molette ou pincement pour zoomer · Glisser pour déplacer · Double-clic pour agrandir / réinitialiser
      </div>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  src: { type: String, default: '' },
  title: { type: String, default: '' },
  downloadFilename: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue'])

const MIN_SCALE = 1
const MAX_SCALE = 5
const ZOOM_STEP = 0.25

const viewportRef = ref(null)
const scale = ref(1)
const panX = ref(0)
const panY = ref(0)
const downloading = ref(false)
const printing = ref(false)

const dragging = ref(false)
let lastPointerX = 0
let lastPointerY = 0

let pinchStartDistance = 0
let pinchStartScale = 1
let activeTouchPan = false

const imageStyle = computed(() => ({
  transform: `translate(${panX.value}px, ${panY.value}px) scale(${scale.value})`,
}))

function clampScale(v) {
  return Math.min(MAX_SCALE, Math.max(MIN_SCALE, v))
}

function resetView() {
  scale.value = 1
  panX.value = 0
  panY.value = 0
}

function close() {
  emit('update:modelValue', false)
}

async function onDownload() {
  if (!props.src || downloading.value) return
  downloading.value = true
  try {
    await downloadPhotoFile(null, {
      url: props.src,
      filename: props.downloadFilename || props.title || 'photo',
    })
  } catch (e) {
    console.error('Download image failed', e)
  } finally {
    downloading.value = false
  }
}

async function onPrint() {
  if (!props.src || printing.value) return
  printing.value = true
  try {
    await printPhotoFile(null, {
      url: props.src,
      title: props.downloadFilename || props.title || 'Photo',
    })
  } catch (e) {
    console.error('Print image failed', e)
  } finally {
    printing.value = false
  }
}

function zoomIn() {
  scale.value = clampScale(scale.value + ZOOM_STEP)
}

function zoomOut() {
  const next = clampScale(scale.value - ZOOM_STEP)
  scale.value = next
  if (next <= 1) {
    panX.value = 0
    panY.value = 0
  }
}

function onWheel(e) {
  const delta = e.deltaY > 0 ? -0.12 : 0.12
  const next = clampScale(scale.value + delta)
  scale.value = next
  if (next <= 1) {
    panX.value = 0
    panY.value = 0
  }
}

function onDoubleClick() {
  if (scale.value > 1) {
    resetView()
    return
  }
  scale.value = 2
}

function onMouseDown(e) {
  if (scale.value <= 1 || e.button !== 0) return
  dragging.value = true
  lastPointerX = e.clientX
  lastPointerY = e.clientY
}

function onMouseMove(e) {
  if (!dragging.value) return
  panX.value += e.clientX - lastPointerX
  panY.value += e.clientY - lastPointerY
  lastPointerX = e.clientX
  lastPointerY = e.clientY
}

function onMouseUp() {
  dragging.value = false
}

function touchDistance(touches) {
  if (touches.length < 2) return 0
  const dx = touches[0].clientX - touches[1].clientX
  const dy = touches[0].clientY - touches[1].clientY
  return Math.hypot(dx, dy)
}

function onTouchStart(e) {
  if (e.touches.length === 2) {
    pinchStartDistance = touchDistance(e.touches)
    pinchStartScale = scale.value
    activeTouchPan = false
    dragging.value = false
    return
  }
  if (e.touches.length === 1 && scale.value > 1) {
    activeTouchPan = true
    lastPointerX = e.touches[0].clientX
    lastPointerY = e.touches[0].clientY
  }
}

function onTouchMove(e) {
  if (e.touches.length === 2 && pinchStartDistance > 0) {
    const dist = touchDistance(e.touches)
    const ratio = dist / pinchStartDistance
    const next = clampScale(pinchStartScale * ratio)
    scale.value = next
    if (next <= 1) {
      panX.value = 0
      panY.value = 0
    }
    return
  }
  if (activeTouchPan && e.touches.length === 1) {
    const t = e.touches[0]
    panX.value += t.clientX - lastPointerX
    panY.value += t.clientY - lastPointerY
    lastPointerX = t.clientX
    lastPointerY = t.clientY
  }
}

function onTouchEnd(e) {
  if (e.touches.length < 2) {
    pinchStartDistance = 0
  }
  if (e.touches.length === 0) {
    activeTouchPan = false
    dragging.value = false
  }
}

watch(
  () => props.modelValue,
  (open) => {
    if (open) resetView()
  },
)

watch(
  () => props.src,
  () => {
    if (props.modelValue) resetView()
  },
)
</script>

<style scoped lang="scss">
.photo-fs-viewer {
  background: rgba(15, 23, 42, 0.98);
  color: #fff;
}

.photo-fs-viewer__toolbar {
  background: rgba(15, 23, 42, 0.98);
  color: #fff;
}

.photo-fs-viewer__zoom-label {
  min-width: 52px;
}

.photo-fs-viewer__viewport {
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  touch-action: none;
  user-select: none;
}

.photo-fs-viewer__viewport--pan {
  cursor: grab;
}

.photo-fs-viewer__viewport--pan:active {
  cursor: grabbing;
}

.photo-fs-viewer__img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  transform-origin: center center;
  will-change: transform;
  pointer-events: none;
}

.photo-fs-viewer__empty {
  width: 100%;
  height: 100%;
}

.photo-fs-viewer__hint {
  background: rgba(15, 23, 42, 0.98);
}
</style>
