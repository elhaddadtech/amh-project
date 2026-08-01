<template>
  <div class="q-pa-md" style="min-width: 320px; max-width: 440px">
    <div class="text-h6" style="margin-bottom: 8px">Mise à jour</div>

    <template v-if="status === 'downloading' || status === 'installing'">
      <div class="text-subtitle2" style="margin-bottom: 8px">
        {{ status === 'installing' ? 'Installation de la mise à jour…' : `Téléchargement… ${progress}%` }}
      </div>
      <q-linear-progress
        :value="progress / 100"
        :indeterminate="status === 'installing' || progress <= 0"
        color="primary"
        size="18px"
        class="q-mb-sm"
      >
        <div class="absolute-full flex flex-center text-white text-caption">{{ progress }}%</div>
      </q-linear-progress>
      <div class="text-caption text-grey-7">
        {{ status === 'installing' ? "L'application va redémarrer automatiquement." : 'Merci de patienter…' }}
      </div>
    </template>

    <template v-else-if="status === 'error'">
      <div class="text-negative" style="margin-bottom: 8px">
        <q-icon name="error" size="20px" class="q-mr-xs" style="vertical-align: middle" />
        {{ error || 'Échec du téléchargement de la mise à jour.' }}
      </div>
      <div class="text-caption text-grey-7 q-mb-sm">
        Réessayez ou téléchargez la dernière version manuellement.
      </div>
      <div class="row justify-end">
        <q-btn flat color="primary" label="Fermer" @click="close" />
      </div>
    </template>

    <div v-else class="text-grey-7">Préparation…</div>
  </div>
</template>

<script setup>
defineProps({
  progress: { type: Number, default: 0 },
  status: { type: String, default: 'downloading' },
  error: { type: String, default: '' },
})

const emit = defineEmits(['close'])

function close() {
  emit('close')
}
</script>
