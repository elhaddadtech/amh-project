<template>
  <div>
    <q-file
      outlined
      dense
      :label="label"
      accept="image/*"
      @update:model-value="onFile"
    />
    <q-linear-progress v-if="progress > 0 && progress < 100" :value="progress / 100" class="q-mt-sm" />
    <div v-if="preview" class="q-mt-sm row items-center q-gutter-sm">
      <div style="position: relative; max-width: 160px;">
        <q-img :src="preview" style="max-width: 160px; max-height: 120px; border-radius: 8px; cursor: zoom-in" @click="viewerOpen = true" />
        <q-btn round dense flat size="sm" icon="print" color="white" aria-label="Imprimer l'image" style="position:absolute; top:4px; right:32px; background: rgba(0,0,0,.45)" @click.stop="printPreview">
          <q-tooltip>Imprimer l'image</q-tooltip>
        </q-btn>
        <q-btn round dense flat size="sm" icon="download" color="white" aria-label="Télécharger l'image" style="position:absolute; top:4px; right:4px; background: rgba(0,0,0,.45)" @click.stop="downloadPreview">
          <q-tooltip>Télécharger l'image</q-tooltip>
        </q-btn>
      </div>
      <q-btn flat dense icon="delete" color="negative" @click="clear" />
    </div>
    <PhotoFullscreenViewer v-model="viewerOpen" :src="preview" :title="label" />
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import PhotoFullscreenViewer from './PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const props = defineProps({
  label: { type: String, default: 'Photo' },
  modelValue: [String, File, null],
})

const emit = defineEmits(['update:modelValue', 'upload'])

const preview = ref('')
const progress = ref(0)

watch(
  () => props.modelValue,
  (v) => {
    if (typeof v === 'string') preview.value = v
  },
  { immediate: true },
)

function onFile(file) {
  if (!file) {
    clear()
    return
  }
  emit('update:modelValue', file)
  preview.value = URL.createObjectURL(file)
  emit('upload', file)
}

function clear() {
  preview.value = ''
  progress.value = 0
  emit('update:modelValue', null)
}

defineExpose({ setProgress: (p) => (progress.value = p) })
</script>
