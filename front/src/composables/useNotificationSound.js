import { ref } from 'vue'

let audioCtx = null
let audioBuffer = null
let audioLoaded = false
let loadAttempted = false
let userHasInteracted = false
let pendingPlay = false
let audioEl = null
let audioElReady = false

const soundReady = ref(false)

function getAudioSrc() {
  const base = import.meta.env.VITE_API_URL?.replace('/api', '') || ''
  return `${base}/notification/notification.mp3`
}

/** Creates the AudioContext and resumes it (safe only inside a user gesture). */
function unlockContext() {
  const Ctx = window.AudioContext || window.webkitAudioContext
  if (!Ctx) return null
  if (!audioCtx) {
    audioCtx = new Ctx()
  }
  if (audioCtx.state === 'suspended') {
    audioCtx.resume().catch(() => {})
  }
  return audioCtx
}

/** Fallback: plain HTMLAudioElement (works cross-origin without CORS). */
function initAudioElement() {
  if (audioEl) return
  audioEl = new Audio(getAudioSrc())
  audioEl.preload = 'auto'
  audioEl.volume = 0.8
  audioEl.addEventListener('canplaythrough', () => {
    audioElReady = true
    soundReady.value = true
    maybePlay()
  })
  audioEl.addEventListener('error', () => {
    console.warn('[NotificationSound] AudioElement load failed')
  })
}

function unlockAudioElement() {
  if (!audioEl || audioElReady) return
  audioEl.play()
    .then(() => {
      audioEl.pause()
      audioEl.currentTime = 0
    })
    .catch(() => {})
}

function findBestAudioSrc() {
  if (audioBuffer) return { buffer: true }
  if (audioElReady) return { element: true }
  return {}
}

function playElement() {
  if (!audioEl || !userHasInteracted) return
  audioEl.currentTime = 0
  audioEl.play().catch((err) => {
    console.warn('[NotificationSound] Element play failed:', err?.message)
  })
}

async function playBuffer() {
  if (!audioBuffer) return
  try {
    const ctx = audioCtx || unlockContext()
    if (!ctx || ctx.state === 'suspended') return
    const source = ctx.createBufferSource()
    source.buffer = audioBuffer
    source.connect(ctx.destination)
    source.start(0)
  } catch (err) {
    console.warn('[NotificationSound] Buffer play failed:', err?.message)
  }
}

function maybePlay() {
  if (!pendingPlay || !userHasInteracted) return
  pendingPlay = false
  const src = findBestAudioSrc()
  if (src.buffer) {
    playBuffer()
  } else if (src.element) {
    playElement()
  }
}

function isSameOrigin(url) {
  try {
    return new URL(url, window.location.href).origin === window.location.origin
  } catch {
    return false
  }
}

function loadAudio() {
  if (audioLoaded || loadAttempted) return
  loadAttempted = true
  const src = getAudioSrc()

  // Le décodage Web Audio passe par fetch(), qui exige CORS. En cross-origin
  // (API sur une autre IP/port), on utilise directement l'élément <audio>,
  // qui lit le fichier sans CORS et évite une requête bloquée ~20 s.
  if (!isSameOrigin(src)) {
    initAudioElement()
    return
  }

  fetch(src)
    .then((res) => {
      if (!res.ok) throw new Error(`HTTP ${res.status}`)
      return res.arrayBuffer()
    })
    .then((buf) => {
      const ctx = unlockContext()
      if (!ctx) throw new Error('AudioContext non supporté')
      return ctx.decodeAudioData(buf)
    })
    .then((decoded) => {
      audioBuffer = decoded
      audioLoaded = true
      soundReady.value = true
      maybePlay()
    })
    .catch(() => {
      initAudioElement()
    })
}

function markUserInteracted() {
  userHasInteracted = true
  unlockContext()
  unlockAudioElement()
  maybePlay()
}

function playSound() {
  if (!audioLoaded) {
    loadAudio()
  }
  if (userHasInteracted) {
    const src = findBestAudioSrc()
    if (src.buffer) {
      playBuffer()
    } else if (src.element) {
      playElement()
    } else {
      pendingPlay = true
      if (!loadAttempted) loadAudio()
    }
  } else {
    pendingPlay = true
  }
}

export default function useNotificationSound() {
  loadAudio()

  if (!userHasInteracted) {
    const unlock = () => {
      markUserInteracted()
      document.removeEventListener('pointerdown', unlock)
      document.removeEventListener('keydown', unlock)
    }
    document.addEventListener('pointerdown', unlock, { once: true })
    document.addEventListener('keydown', unlock, { once: true })
  }

  return {
    playSound,
    markUserInteracted,
    soundReady,
  }
}