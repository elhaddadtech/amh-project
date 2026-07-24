<template>
  <q-dialog :model-value="modelValue" persistent>
    <q-card
      flat
      bordered
      class="q-pa-lg lazy-modal-loader-card"
      :class="cardClass"
    >
      <div class="row items-center no-wrap q-gutter-sm">
        <q-spinner-dots color="primary" size="32px" />
        <div class="text-body2 text-weight-medium">{{ label }}</div>
      </div>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { computed } from 'vue'
import { useQuasar } from 'quasar'

const $q = useQuasar()

defineProps({
  modelValue: { type: Boolean, default: false },
  label: { type: String, default: 'Ouverture de la fenêtre...' },
})

const cardClass = computed(() =>
  $q.dark.isActive
    ? 'lazy-modal-loader-card--dark'
    : 'lazy-modal-loader-card--light',
)
</script>

<style scoped>
.lazy-modal-loader-card {
  min-width: 220px;
  border-radius: 14px;
}

.lazy-modal-loader-card--light {
  background: #ffffff;
  color: #1f2937;
  border-color: #e5e7eb;
}

.lazy-modal-loader-card--dark {
  background: #1f2937;
  color: #f3f4f6;
  border-color: #374151;
}
</style>
