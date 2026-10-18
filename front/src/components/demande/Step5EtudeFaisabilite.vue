<template>
  <div class="demande-wizard-step full-height">
    <div class="row q-col-gutter-sm full-height">
      <!-- Section Capacité & Ressources -->
      <div class="col-12 col-sm-6">
        <q-card flat bordered class="q-pa-sm faisabilite-card full-height column justify-between">
          <div>
            <div class="row items-center q-gutter-x-sm q-mb-sm">
              <q-avatar size="24px" color="blue-1" text-color="primary" icon="inventory_2" font-size="14px" />
              <div class="text-subtitle2 text-weight-bold">Ressources & Disponibilité</div>
            </div>

            <div class="row q-col-gutter-sm q-mb-xs">
              <div class="col-12 col-sm-6">
                <div class="text-caption text-weight-medium text-grey-8 q-mb-xs">Ressources disponibles *</div>
                <q-btn-toggle
                  :model-value="values.etude_faisabilite.ressources_disponibles"
                  spread
                  dense
                  no-caps
                  rounded
                  unelevated
                  class="faisabilite-toggle"
                  toggle-color="primary"
                  color="grey-2"
                  text-color="grey-8"
                  :options="[
                    { label: 'Oui', value: true, icon: 'check' },
                    { label: 'Non', value: false, icon: 'close' },
                  ]"
                  @update:model-value="setRessources"
                />
              </div>

              <div class="col-12 col-sm-6">
                <div class="text-caption text-weight-medium text-grey-8 q-mb-xs">File d’attente *</div>
                <q-btn-toggle
                  :model-value="values.etude_faisabilite.file_attente"
                  spread
                  dense
                  no-caps
                  rounded
                  unelevated
                  class="faisabilite-toggle"
                  toggle-color="primary"
                  color="grey-2"
                  text-color="grey-8"
                  :options="[
                    { label: 'Non', value: false, icon: 'close' },
                    { label: 'Oui', value: true, icon: 'check' },
                  ]"
                  @update:model-value="setFileAttente"
                />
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
                class="q-mt-xs"
                hint="Sera repris sur l’ordre de service."
              >
                <template #prepend>
                  <q-icon name="people" color="grey-6" />
                </template>
              </q-input>
            </Field>
          </div>

          <q-banner dense rounded class="bg-blue-1 text-primary text-caption q-mt-auto">
            <template #avatar>
              <q-icon name="verified" color="primary" size="18px" />
            </template>
            Capacité atelier : validation de la disponibilité immédiate du banc et de l'opérateur technique.
          </q-banner>
        </q-card>
      </div>

      <!-- Section Modalités Financières -->
      <div class="col-12 col-sm-6">
        <q-card flat bordered class="q-pa-sm faisabilite-card full-height column justify-between">
          <div>
            <div class="row items-center q-gutter-x-sm q-mb-sm">
              <q-avatar size="24px" color="blue-1" text-color="primary" icon="payments" font-size="14px" />
              <div class="text-subtitle2 text-weight-bold">Règlement & Modalités financières</div>
            </div>

            <div class="column q-gutter-xs">
              <Field name="etude_faisabilite.mode_paiement" v-slot="{ value, handleChange, errorMessage }">
                <q-select
                  outlined
                  dense
                  class="full-width"
                  :options="modePaiementOptions"
                  label="Mode de paiement *"
                  :model-value="value"
                  @update:model-value="handleChange"
                  :error="!!errorMessage"
                  :error-message="errorMessage"
                >
                  <template #prepend>
                    <q-icon name="account_balance_wallet" color="grey-6" />
                  </template>
                </q-select>
              </Field>

              <Field name="etude_faisabilite.modalites_paiement" v-slot="{ value, handleChange, errorMessage }">
                <q-select
                  outlined
                  dense
                  class="full-width"
                  :options="modalitesPaiementOptions"
                  label="Modalités de paiement *"
                  :model-value="value"
                  @update:model-value="handleChange"
                  :error="!!errorMessage"
                  :error-message="errorMessage"
                >
                  <template #prepend>
                    <q-icon name="receipt_long" color="grey-6" />
                  </template>
                </q-select>
              </Field>
            </div>
          </div>

          <q-banner dense rounded class="bg-blue-1 text-primary text-caption q-mt-auto">
            <template #avatar>
              <q-icon name="receipt" color="primary" size="18px" />
            </template>
            Conditions financières : les modalités choisies figureront sur l'ordre de service remis au client.
          </q-banner>
        </q-card>
      </div>
    </div>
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

<style scoped>
.faisabilite-card {
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--bg-secondary);
}

.faisabilite-toggle {
  border: 1px solid var(--border);
  min-height: 38px;
}
</style>
