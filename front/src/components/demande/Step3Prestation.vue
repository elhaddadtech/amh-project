<template>
  <div class="demande-wizard-step column q-gutter-md">
    <div class="text-caption text-weight-medium" style="color: var(--text-secondary)">Prestation demandée *</div>
    <Field name="prestation_choice" v-slot="{ value, handleChange, errorMessage }">
      <q-option-group
        class="prestation-choice-inline"
        :model-value="value"
        @update:model-value="(v) => { handleChange(v); onPrestationChoice(v) }"
        :options="prestationOptions"
        type="radio"
        color="primary"
        inline
      />
      <div v-if="errorMessage" class="text-negative text-caption q-mt-xs">{{ errorMessage }}</div>
    </Field>
    <Field name="exigences_client" v-slot="{ value, handleChange }">
      <q-input
        class="full-width"
        outlined
        dense
        type="textarea"
        autogrow
        label="Exigences spécifiques du client"
        :model-value="value"
        @update:model-value="handleChange"
        @blur="handleChange(sentenceCase(value))"
      />
    </Field>
    <Field name="affectation_role" v-slot="{ value, handleChange }">
      <q-select
        class="full-width"
        outlined
        dense
        disable
        label="Rôle pour l’affectation *"
        :options="roleOptions"
        emit-value
        map-options
        option-value="value"
        option-label="label"
        :model-value="value"
        @update:model-value="handleChange"
        :hint="affectationHint"
        :placeholder="hasPrestationChoice ? undefined : '—'"
      />
    </Field>
    <Field name="affectation_user_id" v-slot="{ value, handleChange, errorMessage }">
      <q-select
        class="full-width"
        outlined
        dense
        :label="autoRoutingEnabled ? 'Technicien' : 'Technicien *'"
        :options="userOptions"
        option-value="id"
        option-label="nom"
        emit-value
        map-options
        clearable
        :disable="!hasPrestationChoice || autoRoutingEnabled"
        :loading="usersLoading"
        :model-value="value"
        @update:model-value="handleChange"
        :error="!!errorMessage && !autoRoutingEnabled"
        :error-message="autoRoutingEnabled ? undefined : errorMessage"
        :hint="autoRoutingEnabled ? 'Routage automatique : la demande sera affectée automatiquement au technicien selon le type de prestation.' : undefined"
      />
    </Field>
    <div
      v-if="autoRoutingEnabled"
      class="text-caption text-grey-7 hidden"
      style="line-height: 1.4"
    >
      Routage automatique activé : la sélection du technicien est désactivée. La demande
      sera attribuée automatiquement au technicien connecté du rôle requis selon le type
      de prestation choisie.
    </div>
  </div>
</template>

<script setup>
import { ref, watch, computed, onMounted } from 'vue'
import { Field, useFormContext } from 'vee-validate'
import http from '../../api/http'
import { sentenceCase } from '../../utils/demandeTextNormalize'
import {
  getPrestationChoice,
  prestationCodesFromChoice,
  PRESTATION_CHOICE_VALUES,
  PRESTATION_CHOICE_OPTIONS,
} from '../../schemas/demandeWizardSchemas'

const props = defineProps({
  demandeTypes: { type: Array, default: () => [] },
  autoRouting: { type: Boolean, default: false },
})

const { values, setFieldValue } = useFormContext()

const userOptions = ref([])
const usersLoading = ref(false)

const autoRoutingEnabled = computed(() => props.autoRouting === true)

watch(
  autoRoutingEnabled,
  (enabled) => {
    if (enabled) setFieldValue('affectation_user_id', null)
  },
  { immediate: true },
)

const INSTALLATEUR_OPT = { label: 'Installateur', value: 'installateur' }
const VERIFICATEUR_OPT = { label: 'Vérificateur', value: 'verificateur' }

/** Options affichées : masquer « VAI seul » (parcours frontal uniquement — API / schéma inchangés). */
const prestationOptions = PRESTATION_CHOICE_OPTIONS.filter((o) => o.value !== 'vai')

/** Retire un ancien choix « vai » (brouillon) : option non plus proposée. */
function clearHiddenVaiChoice() {
  if (values.prestation_choice !== 'vai') return
  setFieldValue('prestation_choice', null)
  syncFromPrestationChoice(null)
}

onMounted(() => {
  clearHiddenVaiChoice()
})

watch(() => values.prestation_choice, clearHiddenVaiChoice)

const hasPrestationChoice = computed(() => {
  const c = getPrestationChoice(values)
  return c != null && PRESTATION_CHOICE_VALUES.includes(c)
})

const roleOptions = computed(() => {
  const choice = getPrestationChoice(values)
  if (!choice) return []
  if (choice === 'installation_vai') return [INSTALLATEUR_OPT]
  return [VERIFICATEUR_OPT]
})

const affectationHint = computed(() => {
  const choice = getPrestationChoice(values)
  if (choice === 'installation_vai') return 'Parcours : installateur, puis vérificateur'
  if (!choice) return 'Sélectionnez une prestation'
  return undefined
})

function onPrestationChoice(choice) {
  syncFromPrestationChoice(choice)
}

function typeIdForCode(code) {
  const row = props.demandeTypes.find((t) => t.code === code)
  return row?.id ?? null
}

function syncFromPrestationChoice(choice) {
  if (!choice || !PRESTATION_CHOICE_VALUES.includes(choice)) {
    setFieldValue('prestation_codes', [])
    setFieldValue('prestation_code', null)
    setFieldValue('type_demande_id', null)
    setFieldValue('affectation_role', null)
    setFieldValue('affectation_user_id', null)
    setFieldValue('conditions_contractuelles.procedure_appliquee', '')
    return
  }
  const codes = prestationCodesFromChoice(choice)
  setFieldValue('prestation_codes', codes)
  const primary = choice === 'installation_vai' ? 'installation' : choice
  setFieldValue('prestation_code', primary)
  setFieldValue('type_demande_id', typeIdForCode(primary))
  if (choice === 'installation_vai') {
    setFieldValue('affectation_role', 'installateur')
  } else {
    setFieldValue('affectation_role', 'verificateur')
  }
  setFieldValue('affectation_user_id', null)
  let proc = 'VP'
  if (choice === 'installation_vai') proc = 'Inst+VAI'
  else if (choice === 'vai') proc = 'VAI'
  setFieldValue('conditions_contractuelles.procedure_appliquee', proc)
  if (!codes.includes('installation')) {
    const wf = values.wizard_files || {}
    setFieldValue('wizard_files', {
      ...wf,
      carnet_metrologique: [null, null],
    })
  }
}

watch(
  () => values.affectation_role,
  async (role) => {
    if (!role || autoRoutingEnabled.value) {
      userOptions.value = []
      return
    }
    usersLoading.value = true
    userOptions.value = []
    setFieldValue('affectation_user_id', null)
    try {
      const { data } = await http.get('/utilisateurs', { params: { role, per_page: 100, active: 1 } })
      userOptions.value = data.data || []
    } catch {
      userOptions.value = []
    } finally {
      usersLoading.value = false
    }
  },
  { immediate: true },
)

watch(
  () => props.demandeTypes,
  () => {
    const choice = getPrestationChoice(values)
    if (choice) syncFromPrestationChoice(choice)
  },
  { deep: true, immediate: true },
)
</script>

<style scoped>
.prestation-choice-inline :deep(.q-option-group) {
  display: flex;
  flex-direction: row;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem 1.25rem;
}
</style>
