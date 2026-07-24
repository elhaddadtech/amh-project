<template>
  <q-dialog :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)" persistent>
    <q-card style="min-width: 360px; max-width: 90vw">
      <q-card-section class="row items-center q-pb-none">
        <div class="text-h6">{{ title }}</div>
        <q-space />
        <q-btn icon="close" flat round dense v-close-popup />
      </q-card-section>
      <q-card-section>
        <slot />
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat label="Annuler" color="grey" v-close-popup />
        <q-btn :label="submitLabel" color="primary" :loading="loading" @click="$emit('submit')" />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup>
defineProps({
  modelValue: Boolean,
  title: { type: String, default: '' },
  submitLabel: { type: String, default: 'Enregistrer' },
  loading: Boolean,
})
defineEmits(['update:modelValue', 'submit'])
</script>
