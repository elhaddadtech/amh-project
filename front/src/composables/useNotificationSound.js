import { ref } from 'vue'

const audio = ref(null)
const soundReady = ref(false)
const userInteracted = ref(false)

function initAudio() {
  if (audio.value) return
  const src = `${import.meta.env.VITE_API_URL?.replace('/api', '') || ''}/notification/notification.mp3`
  audio.value = new Audio(src)
  audio.value.preload = 'auto'
  audio.value.volume = 0.8
  audio.value.addEventListener('canplaythrough', () => {
    soundReady.value = true
  })
  audio.value.addEventListener('error', () => {
    soundReady.value = false
  })
}

function markUserInteracted() {
  if (!userInteracted.value) {
    userInteracted.value = true
    if (audio.value) {
      audio.value.play().catch(() => {}).then(() => {
        audio.value.pause()
        audio.value.currentTime = 0
      })
    }
  }
}

function playSound() {
  if (!audio.value) initAudio()
  if (!audio.value) return

  if (!userInteracted.value) return

  audio.value.currentTime = 0
  audio.value.play().catch(() => {})
}

function useNotificationSound() {
  initAudio()

  return {
    soundReady,
    userInteracted,
    markUserInteracted,
    playSound,
  }
}

export default useNotificationSound
