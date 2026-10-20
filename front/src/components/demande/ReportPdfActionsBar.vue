<template>
  <div class="report-pdf-actions-bar row items-center no-wrap">
    <q-btn
      v-if="showDownload"
      flat
      no-caps
      class="report-pdf-actions-bar__btn"
      icon="picture_as_pdf"
      :label="downloadLabel"
      :loading="downloadLoading"
      :disable="downloadDisabled"
      @click="$emit('download')"
    >
      <q-tooltip v-if="downloadTooltip">{{ downloadTooltip }}</q-tooltip>
    </q-btn>
    <q-btn
      flat
      no-caps
      class="report-pdf-actions-bar__btn"
      icon="print"
      :label="printLabel"
      :loading="printLoading"
      :disable="printDisabled"
      @click="$emit('print')"
    >
      <q-tooltip>{{ printTooltip || 'Impression rapide (instantanée)' }}</q-tooltip>
    </q-btn>
  </div>
</template>

<script setup>
defineProps({
  showDownload: { type: Boolean, default: true },
  downloadLoading: { type: Boolean, default: false },
  printLoading: { type: Boolean, default: false },
  downloadDisabled: { type: Boolean, default: false },
  printDisabled: { type: Boolean, default: false },
  downloadLabel: { type: String, default: 'Télécharger PDF' },
  printLabel: { type: String, default: 'Imprimer PDF' },
  downloadTooltip: { type: String, default: '' },
  printTooltip: { type: String, default: '' },
})

defineEmits(['download', 'print'])
</script>

<style scoped>
.report-pdf-actions-bar {
  background: #f97316;
  padding: 6px 14px;
  border-radius: 4px;
  gap: 20px;
}

.report-pdf-actions-bar__btn {
  color: #fff !important;
  font-weight: 700;
  font-size: 13px;
  letter-spacing: 0.03em;
  min-height: 40px;
  padding-left: 10px;
  padding-right: 10px;
}

.report-pdf-actions-bar__btn :deep(.q-btn__content) {
  text-transform: uppercase;
}

.report-pdf-actions-bar__btn :deep(.q-icon) {
  color: #fff;
}
</style>
