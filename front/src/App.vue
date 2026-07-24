<template>
  <div :class="{ 'dark': isDark }">
    <router-view />
  </div>
</template>

<script setup>
import { ref, watch, provide, onMounted } from 'vue'
import { useQuasar } from 'quasar'
import { useAuthStore } from './stores/auth'
import { useAppUpdate } from './composables/useAppUpdate'

const $q = useQuasar()
const authStore = useAuthStore()
const { updateAvailable, latestVersion, releaseNotes, download, check, checking } = useAppUpdate()

function syncBodyThemeClass(active) {
  if (typeof document === 'undefined') return
  document.body.classList.toggle('body--dark', active)
  document.body.classList.toggle('body--light', !active)
}

const isDark = ref($q.dark.isActive)

watch(
  () => $q.dark.isActive,
  (val) => {
    isDark.value = val
    syncBodyThemeClass(val)
  },
  { immediate: true },
)

onMounted(async () => {
  authStore.fetchUser().catch(() => {})

  if (!import.meta.env.DEV) {
    await check()
    if (updateAvailable.value) {
      $q.dialog({
        title: 'Mise à jour disponible',
        message: `Version ${latestVersion.value} disponible.${releaseNotes.value ? `\n\n${releaseNotes.value}` : ''}\n\nTélécharger et installer ?`,
        cancel: 'Plus tard',
        ok: { label: 'Télécharger', color: 'primary' },
        persistent: false,
      }).onOk(() => {
        download()
      })
    }
  }
})

provide('isDark', isDark)
</script>

<style>
html, body, #app {
  margin: 0;
  padding: 0;
  min-height: 100vh;
}

.dark {
  --bg-main: #0f172a;
  --bg-secondary: #1e293b;
  --bg-hover: #334155;
  --text-primary: #e2e8f0;
  --text-secondary: #94a3b8;
  --accent: #6366f1;
  --accent-hover: #818cf8;
  --border: #334155;
  background: var(--bg-main);
  color: var(--text-primary);
  min-height: 100vh;
}

html:not(.dark) {
  --bg-main: #f9fafb;
  --bg-secondary: #ffffff;
  --bg-hover: #f1f5f9;
  --text-primary: #1f2937;
  --text-secondary: #4b5563;
  --accent: #f97316;
  --accent-hover: #ea580c;
  --accent-soft: #ffedd5;
  --border: #e5e7eb;
  --q-primary: #f97316;
  --q-secondary: #4b5563;
  --q-accent: #f97316;
  --q-positive: #10b981;
  --q-negative: #ef4444;
  --q-warning: #f59e0b;
  --q-info: #0284c7;
  background: var(--bg-main);
  color: var(--text-primary);
  min-height: 100vh;
}

* {
  box-sizing: border-box;
}
</style>
