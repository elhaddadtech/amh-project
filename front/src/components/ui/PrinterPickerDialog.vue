<template>
  <q-dialog ref="dialogRef" persistent @hide="onDialogHide">
    <q-card style="min-width: 320px; max-width: 480px; width: 92vw">
      <q-card-section class="row items-center q-pb-none">
        <div class="text-h6">{{ title }}</div>
        <q-space />
        <q-btn flat round dense icon="close" @click="onCancel" />
      </q-card-section>

      <q-card-section class="text-caption text-grey-7 q-pt-xs">
        Aucune imprimante n’est sélectionnée pour ce document. Choisissez une imprimante pour lancer l’impression.
      </q-card-section>

      <q-card-section class="q-pt-sm">
        <q-list bordered separator>
          <q-item
            v-for="p in printers"
            :key="p"
            clickable
            v-ripple
            :active="p === initial"
            active-class="bg-blue-1 text-primary"
            @click="onChoose(p)"
          >
            <q-item-section avatar>
              <q-icon name="print" />
            </q-item-section>
            <q-item-section>{{ p }}</q-item-section>
          </q-item>
        </q-list>
      </q-card-section>

      <q-card-actions align="right">
        <q-btn flat label="Annuler" no-caps @click="onCancel" />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { useDialogPluginComponent } from 'quasar'

defineProps({
  title: { type: String, default: 'Choisir une imprimante' },
  printers: { type: Array, default: () => [] },
  initial: { type: String, default: null },
})

defineEmits([...useDialogPluginComponent.emits])

const { dialogRef, onDialogHide, onDialogOK, onDialogCancel } = useDialogPluginComponent()

function onChoose(p) {
  onDialogOK(p)
}

function onCancel() {
  onDialogCancel()
}
</script>
