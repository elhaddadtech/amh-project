<script setup>
import { ref, watch, onUnmounted, useAttrs } from 'vue'
import http from '../../api/http'
import { signatureMediaSrc } from '../../utils/signatureMediaSrc'

defineOptions({ inheritAttrs: false })

const attrs = useAttrs()

const props = defineProps({
  /** URL absolue / relative /storage/... ou data:image/... */
  src: { type: String, default: null },
  cropTransparent: { type: Boolean, default: false },
})

const displaySrc = ref(null)
let blobUrl = null
let syncSeq = 0

function extractPublicStoragePath(url) {
  if (!url || typeof url !== 'string') {
    return null
  }
  const s = url.trim()
  const i = s.indexOf('/storage/')
  if (i === -1) {
    return null
  }
  let rest = s.slice(i + '/storage/'.length)
  const q = rest.indexOf('?')
  if (q !== -1) {
    rest = rest.slice(0, q)
  }
  try {
    return decodeURIComponent(rest.replace(/^\/+/, ''))
  } catch {
    return rest.replace(/^\/+/, '')
  }
}

function extractApiSignaturePath(url) {
  if (!url || typeof url !== 'string') {
    return null
  }
  const s = url.trim()
  if (!s) return null
  try {
    const u = new URL(s, window.location.origin)
    if (!u.pathname.includes('/signatures/fichier')) return null
    const p = (u.searchParams.get('path') || '').trim()
    return p || null
  } catch {
    return null
  }
}

async function sync() {
  const seq = ++syncSeq
  if (blobUrl) {
    URL.revokeObjectURL(blobUrl)
    blobUrl = null
  }
  displaySrc.value = null

  const raw = props.src
  if (!raw || typeof raw !== 'string' || !raw.trim()) {
    return
  }
  const t = raw.trim()
  if (t.toLowerCase().startsWith('data:') || t.startsWith('blob:')) {
    displaySrc.value = await preparedSrc(t, seq)
    return
  }

  const resolved = signatureMediaSrc(t) || t
  let diskPath = extractPublicStoragePath(resolved)
  if (!diskPath) {
    diskPath = extractApiSignaturePath(resolved)
  }
  if (!diskPath && /^signatures\//i.test(t)) {
    diskPath = t.replace(/^\/+/, '')
  }

  if (!diskPath || !diskPath.startsWith('signatures/')) {
    displaySrc.value = await preparedSrc(resolved, seq)
    return
  }

  try {
    const { data } = await http.get('/signatures/fichier', {
      params: { path: diskPath },
      responseType: 'blob',
      skipLoadingBar: true,
    })
    blobUrl = URL.createObjectURL(data)
    displaySrc.value = await preparedSrc(blobUrl, seq)
  } catch {
    displaySrc.value = await preparedSrc(resolved, seq)
  }
}

function loadImage(src) {
  return new Promise((resolve, reject) => {
    const img = new Image()
    img.onload = () => resolve(img)
    img.onerror = reject
    img.crossOrigin = 'anonymous'
    img.src = src
  })
}

async function cropSignatureSource(src) {
  const img = await loadImage(src)
  const w = img.naturalWidth || img.width
  const h = img.naturalHeight || img.height
  if (!w || !h) return src

  const canvas = document.createElement('canvas')
  canvas.width = w
  canvas.height = h
  const ctx = canvas.getContext('2d', { willReadFrequently: true })
  if (!ctx) return src
  ctx.drawImage(img, 0, 0)

  const { data } = ctx.getImageData(0, 0, w, h)
  let minX = w
  let minY = h
  let maxX = -1
  let maxY = -1
  for (let y = 0; y < h; y += 1) {
    for (let x = 0; x < w; x += 1) {
      const i = (y * w + x) * 4
      const a = data[i + 3]
      const r = data[i]
      const g = data[i + 1]
      const b = data[i + 2]
      const hasInk = a > 12 && (a < 245 || r < 245 || g < 245 || b < 245)
      if (!hasInk) continue
      minX = Math.min(minX, x)
      minY = Math.min(minY, y)
      maxX = Math.max(maxX, x)
      maxY = Math.max(maxY, y)
    }
  }
  if (maxX < minX || maxY < minY) return src

  const pad = Math.max(8, Math.round(Math.min(w, h) * 0.04))
  const sx = Math.max(0, minX - pad)
  const sy = Math.max(0, minY - pad)
  const sw = Math.min(w - sx, maxX - minX + 1 + pad * 2)
  const sh = Math.min(h - sy, maxY - minY + 1 + pad * 2)
  if (sw <= 0 || sh <= 0 || (sw > w * 0.92 && sh > h * 0.92)) return src

  const out = document.createElement('canvas')
  out.width = sw
  out.height = sh
  const outCtx = out.getContext('2d')
  if (!outCtx) return src
  outCtx.clearRect(0, 0, sw, sh)
  outCtx.drawImage(canvas, sx, sy, sw, sh, 0, 0, sw, sh)
  return out.toDataURL('image/png')
}

async function preparedSrc(src, seq) {
  if (!props.cropTransparent) return src
  try {
    const cropped = await cropSignatureSource(src)
    return seq === syncSeq ? cropped : null
  } catch {
    return src
  }
}

watch(() => [props.src, props.cropTransparent], sync, { immediate: true })

onUnmounted(() => {
  if (blobUrl) {
    URL.revokeObjectURL(blobUrl)
    blobUrl = null
  }
})
</script>

<template>
  <img v-if="displaySrc" :src="displaySrc" alt="" v-bind="attrs" />
</template>
