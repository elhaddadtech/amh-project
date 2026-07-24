<template>
  <div class="signature-pad">
    <canvas
      ref="canvasRef"
      class="signature-canvas"
      @pointerdown="start"
      @pointermove="move"
      @pointerup="end"
      @pointerleave="end"
    />
    <div v-if="!hideActions" class="row q-gutter-sm q-mt-sm">
      <q-btn outline dense label="Effacer" color="grey" @click="clear" />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import http from '../../api/http'
import { signatureMediaSrc } from '../../utils/signatureMediaSrc'

const props = defineProps({
  modelValue: { type: [String, null], default: null },
  width: { type: Number, default: 400 },
  height: { type: Number, default: 160 },
  /** Data URL PNG existante (édition) — dessinée sur le canevas au montage / changement */
  initialDataUrl: { type: String, default: null },
  /** Masque la barre « Effacer » intégrée (boutons gérés par le parent) */
  hideActions: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

const canvasRef = ref(null)
let ctx = null
let drawing = false

function paintInitial(url) {
  const c = canvasRef.value
  if (!c || !ctx || !url) return
  const raw = String(url).trim()
  if (!raw) return
  if (raw.startsWith('data:image')) {
    drawImageToCanvas(raw)
    return
  }

  const diskPath = extractDiskPath(raw)
  if (!diskPath) return
  http.get('/signatures/fichier', {
    params: { path: diskPath },
    responseType: 'blob',
    skipLoadingBar: true,
  })
    .then((res) => blobToDataUrl(res.data))
    .then((dataUrl) => {
      if (dataUrl) drawImageToCanvas(dataUrl)
    })
    .catch(() => {})
}

function drawImageToCanvas(dataUrl) {
  const c = canvasRef.value
  if (!c || !ctx || !dataUrl) return
  const img = new Image()
  img.onload = () => {
    ctx.clearRect(0, 0, c.width, c.height)
    ctx.drawImage(img, 0, 0, c.width, c.height)
    emit('update:modelValue', c.toDataURL('image/png'))
  }
  img.onerror = () => {}
  img.src = dataUrl
}

function extractDiskPath(url) {
  const raw = String(url || '').trim()
  if (!raw) return null
  if (/^signatures\//i.test(raw)) return raw.replace(/^\/+/, '')

  const resolved = signatureMediaSrc(raw) || raw
  const s = String(resolved || '').trim()
  if (!s) return null
  if (/^signatures\//i.test(s)) return s.replace(/^\/+/, '')
  const i = s.indexOf('/storage/')
  if (i !== -1) {
    const rest = s.slice(i + '/storage/'.length).split('?')[0]
    return rest ? rest.replace(/^\/+/, '') : null
  }
  try {
    const u = new URL(s, window.location.origin)
    if (u.pathname.includes('/signatures/fichier')) {
      const p = (u.searchParams.get('path') || '').trim()
      return p || null
    }
  } catch {
    return null
  }
  return null
}

function blobToDataUrl(blob) {
  return new Promise((resolve) => {
    const r = new FileReader()
    r.onload = () => resolve(typeof r.result === 'string' ? r.result : null)
    r.onerror = () => resolve(null)
    r.readAsDataURL(blob)
  })
}

onMounted(() => {
  const c = canvasRef.value
  if (!c) return
  c.width = props.width
  c.height = props.height
  ctx = c.getContext('2d')
  ctx.strokeStyle = '#111'
  ctx.lineWidth = 2
  ctx.lineCap = 'round'
  if (props.initialDataUrl) {
    paintInitial(props.initialDataUrl)
  }
})

watch(
  () => props.initialDataUrl,
  (url) => {
    if (!ctx || !canvasRef.value) return
    if (url) {
      paintInitial(url)
    } else {
      ctx.clearRect(0, 0, canvasRef.value.width, canvasRef.value.height)
      emit('update:modelValue', null)
    }
  },
)

watch(
  () => props.width + props.height,
  () => {
    const c = canvasRef.value
    if (!c || !ctx) return
    c.width = props.width
    c.height = props.height
    ctx.strokeStyle = '#111'
    ctx.lineWidth = 2
  },
)

function pos(e) {
  const c = canvasRef.value
  const r = c.getBoundingClientRect()
  return { x: e.clientX - r.left, y: e.clientY - r.top }
}

function start(e) {
  if (!ctx) return
  drawing = true
  const p = pos(e)
  ctx.beginPath()
  ctx.moveTo(p.x, p.y)
  try {
    e.target.setPointerCapture(e.pointerId)
  } catch {
    /* ignore */
  }
}

function move(e) {
  if (!drawing || !ctx) return
  const p = pos(e)
  ctx.lineTo(p.x, p.y)
  ctx.stroke()
}

function end() {
  drawing = false
  emitPng()
}

function clear() {
  if (!ctx || !canvasRef.value) return
  ctx.clearRect(0, 0, canvasRef.value.width, canvasRef.value.height)
  emit('update:modelValue', null)
}

function emitPng() {
  if (!canvasRef.value) return
  const data = canvasRef.value.toDataURL('image/png')
  emit('update:modelValue', data)
}

defineExpose({ clear, toDataURL: () => canvasRef.value?.toDataURL('image/png') })
</script>

<style scoped>
.signature-canvas {
  touch-action: none;
  border: 1px solid var(--border, #334155);
  border-radius: 8px;
  background: #fff;
  cursor: crosshair;
}
</style>
