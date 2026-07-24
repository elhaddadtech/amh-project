<template>
  <div class="demande-wizard-step column q-gutter-md">
    <q-card flat bordered class="q-pa-md demande-wizard-subcard">
      <div class="text-subtitle2 q-mb-md">Étude de faisabilité</div>
      <div class="q-mb-md">
        <div class="text-caption q-mb-xs">Ressources disponibles</div>
        <div class="row q-gutter-md">
          <q-radio :model-value="values.etude_faisabilite.ressources_disponibles" :val="true" label="Oui" @update:model-value="setRessources" />
          <q-radio :model-value="values.etude_faisabilite.ressources_disponibles" :val="false" label="Non" @update:model-value="setRessources" />
        </div>
      </div>
      <div class="q-mb-md">
        <div class="text-caption q-mb-xs">File d’attente</div>
        <div class="row q-gutter-md">
          <q-radio :model-value="values.etude_faisabilite.file_attente" :val="false" label="Non" @update:model-value="setFileAttente" />
          <q-radio :model-value="values.etude_faisabilite.file_attente" :val="true" label="Oui" @update:model-value="setFileAttente" />
        </div>
      </div>
      <Field v-if="values.etude_faisabilite.file_attente" name="etude_faisabilite.file_attente_nombre" v-slot="{ value, handleChange, errorMessage }">
        <q-input
          outlined
          dense
          type="number"
          min="1"
          step="1"
          label="Nombre de clients en attente *"
          :model-value="value"
          @update:model-value="(v) => handleChange(v === '' || v === null ? undefined : Number(v))"
          :error="!!errorMessage"
          :error-message="errorMessage"
          class="q-mb-md"
          hint="Sera repris sur l’ordre de service (ex. « 5 clients en attente »)."
        />
      </Field>
      <Field name="etude_faisabilite.mode_paiement" v-slot="{ value, handleChange, errorMessage }">
        <q-select
          outlined
          dense
          :options="modePaiementOptions"
          label="Mode de paiement *"
          :model-value="value"
          @update:model-value="handleChange"
          :error="!!errorMessage"
          :error-message="errorMessage"
          class="q-mb-md"
        />
      </Field>
      <Field name="etude_faisabilite.modalites_paiement" v-slot="{ value, handleChange, errorMessage }">
        <q-select
          outlined
          dense
          :options="modalitesPaiementOptions"
          label="Modalités de paiement *"
          :model-value="value"
          @update:model-value="handleChange"
          :error="!!errorMessage"
          :error-message="errorMessage"
        />
      </Field>
    </q-card>
  </div>
</template>

<script setup>
import { Field, useFormContext } from 'vee-validate'
import { MODE_PAIEMENT_OPTIONS, MODALITES_PAIEMENT_OPTIONS } from '../../schemas/demandeWizardSchemas'

const { values, setFieldValue } = useFormContext()

const modePaiementOptions = MODE_PAIEMENT_OPTIONS
const modalitesPaiementOptions = MODALITES_PAIEMENT_OPTIONS

function setRessources(v) {
  setFieldValue('etude_faisabilite.ressources_disponibles', v)
}

function setFileAttente(v) {
  setFieldValue('etude_faisabilite.file_attente', v)
  if (!v) {
    setFieldValue('etude_faisabilite.file_attente_nombre', undefined)
  }
}
</script>
