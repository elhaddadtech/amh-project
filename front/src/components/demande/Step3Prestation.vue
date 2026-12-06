<template>
  <div class="demande-wizard-step column justify-between full-height">
    <div>
      <div class="text-subtitle1 text-weight-bold text-white q-mb-xs">Type de prestation *</div>
      <Field name="prestation_choice" v-slot="{ value, handleChange, errorMessage }">
        <div class="row q-col-gutter-sm prestation-cards-grid">
          <div
            v-for="opt in prestationOptions"
            :key="opt.value"
            class="col-12 col-sm-6"
          >
            <div
              class="prestation-card"
              :class="{ 'prestation-card--active': value === opt.value }"
              @click="() => { handleChange(opt.value); onPrestationChoice(opt.value); }"
            >
              <div class="row items-center no-wrap q-gutter-x-sm">
                <q-avatar
                  size="32px"
                  :color="value === opt.value ? 'primary' : 'grey-8'"
                  text-color="white"
                  :icon="opt.value === 'installation_vai' ? 'build' : 'verified'"
                  font-size="18px"
                />
                <div class="col">
                  <div
                    class="prestation-card__title text-weight-bold"
                    :class="value === opt.value ? 'text-primary' : 'text-white'"
                  >
                    {{ opt.label }}
                  </div>
                  <q-badge
                    outline
                    dense
                    :color="opt.value === 'installation_vai' ? 'cyan-4' : 'teal-4'"
                    class="text-weight-medium"
                  >
                    {{ opt.value === 'installation_vai' ? 'Rôle : Installateur' : 'Rôle : Vérificateur' }}
                  </q-badge>
                </div>
                <q-icon
                  v-if="value === opt.value"
                  name="check_circle"
                  color="primary"
                  size="22px"
                  class="prestation-card__check"
                />
                <div v-else class="prestation-card__uncheck" />
              </div>
              <div class="text-caption prestation-card__desc q-mt-xs">
                {{ opt.value === 'installation_vai'
                  ? 'Pose complète du tachygraphe et vérification initiale après installation.'
                  : 'Contrôle périodique réglementaire de conformité, étalonnage et scellement.' }}
              </div>
            </div>
          </div>
        </div>
        <div v-if="errorMessage" class="text-negative text-caption q-mt-xs">{{ errorMessage }}</div>
      </Field>
    </div>

    <!-- Affectation & Exigences -->
    <q-card flat bordered class="q-pa-sm prestation-subcard col column justify-between q-mt-xs">
      <div>
        <div class="row items-center q-gutter-x-sm q-mb-xs">
          <q-icon name="engineering" size="18px" color="primary" />
          <div class="text-subtitle2 text-weight-bold">Affectation technique & exigences</div>
        </div>

        <div class="row q-col-gutter-sm q-mb-xs">
          <div class="col-12 col-sm-6">
            <Field name="affectation_role" v-slot="{ value, handleChange }">
              <q-select
                class="full-width"
                outlined
                dense
                disable
                label="Rôle technique requis *"
                :options="roleOptions"
                emit-value
                map-options
                option-value="value"
                option-label="label"
                :model-value="value"
                @update:model-value="handleChange"
                :hint="affectationHint"
                :placeholder="hasPrestationChoice ? undefined : 'Sélectionnez une prestation'"
              >
                <template #prepend>
                  <q-icon name="badge" color="grey-6" />
                </template>
              </q-select>
            </Field>
          </div>

          <div class="col-12 col-sm-6">
            <Field name="affectation_user_id" v-slot="{ value, handleChange, errorMessage }">
              <q-select
                class="full-width"
                outlined
                dense
                :label="autoRoutingEnabled ? 'Technicien' : 'Technicien assigné *'"
                :options="userOptions"
                option-value="id"
                option-label="nom"
                emit-value
                map-options
                clearable
                :disable="!hasPrestationChoice || autoRoutingEnabled"
                :loading="usersLoading"
                :model-value="value"
                @update:model-value="(val) => {
                  const num = val != null ? (typeof val === 'object' ? Number(val.id) : Number(val)) : null
                  handleChange(num)
                  setFieldValue('affectation_user_id', num)
                }"
                :error="!!errorMessage && !autoRoutingEnabled"
                :error-message="autoRoutingEnabled ? undefined : errorMessage"
                :hint="autoRoutingEnabled ? 'Attribué automatiquement au technicien connecté' : undefined"
              >
                <template #prepend>
                  <q-icon name="person" color="grey-6" />
                </template>
              </q-select>
            </Field>
          </div>
        </div>

        <div v-if="autoRoutingEnabled" class="q-mb-xs">
          <q-banner rounded dense class="bg-blue-1 text-primary text-caption">
            <template #avatar>
              <q-icon name="auto_mode" color="primary" size="18px" />
            </template>
            Routage automatique actif : attribution automatique au technicien disponible.
          </q-banner>
        </div>
      </div>

      <Field name="exigences_client" v-slot="{ value, handleChange }">
        <q-input
          class="full-width"
          outlined
          dense
          type="textarea"
          :rows="2"
          label="Exigences spécifiques du client (facultatif)"
          placeholder="Remarques particulières, demandes du client…"
          :model-value="value"
          @update:model-value="handleChange"
          @blur="handleChange(sentenceCase(value))"
        >
          <template #prepend>
            <q-icon name="notes" color="grey-6" />
          </template>
        </q-input>
      </Field>
    </q-card>
  </div>
</template>

<script setup>
import { ref, watch, computed, onMounted } from 'vue'
import { Field, useFormContext } from 'vee-validate'
import http from '../../api/http'
import { sentenceCase } from '../../utils/demandeTextNormalize'
import { DEFAULT_DEMANDE_TYPES } from '../../utils/demandeTypesCache'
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
let currentLoadedRole = null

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

function normalizeTypeCode(code) {
  const c = String(code ?? '').toLowerCase().trim()
  if (c === 'installation' || c === 'inst+vai' || c === 'installation+vai') return 'installation'
  if (c === 'vp') return 'vp'
  if (c === 'vai') return 'vai'
  return c
}

function typeLabelForChoice(choice) {
  const code = choice === 'vp' ? 'vp' : 'installation'
  const rows = props.demandeTypes || []
  const row =
    rows.find((t) => t?.actif && normalizeTypeCode(t.code) === code) ||
    rows.find((t) => normalizeTypeCode(t.code) === code)
  // Affichage demandé : colonne code de demande_types
  return row?.code || row?.libelle || (choice === 'vp' ? 'VP' : 'Installation + VAI')
}

/** Options affichées : masquer « VAI seul » (parcours frontal uniquement — API / schéma inchangés). */
const prestationOptions = computed(() =>
  PRESTATION_CHOICE_OPTIONS
    .filter((o) => o.value !== 'vai')
    .map((o) => ({
      ...o,
      label: typeLabelForChoice(o.value),
    })),
)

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
  const target = normalizeTypeCode(code)
  const rows = props.demandeTypes || []
  const row =
    rows.find((t) => t?.actif && normalizeTypeCode(t.code) === target) ||
    rows.find((t) => normalizeTypeCode(t.code) === target)
  if (row?.id != null) return Number(row.id)
  const defaultRow = DEFAULT_DEMANDE_TYPES.find((t) => normalizeTypeCode(t.code) === target)
  if (defaultRow?.id != null) return Number(defaultRow.id)
  return target === 'installation' ? 1 : (target === 'vp' ? 3 : null)
}

function syncFromPrestationChoice(choice) {
  if (!choice || !PRESTATION_CHOICE_VALUES.includes(choice)) {
    setFieldValue('prestation_choice', null)
    setFieldValue('prestation_codes', [])
    setFieldValue('prestation_code', null)
    setFieldValue('type_demande_id', null)
    setFieldValue('affectation_role', null)
    setFieldValue('affectation_user_id', null)
    setFieldValue('conditions_contractuelles.procedure_appliquee', '')
    return
  }
  setFieldValue('prestation_choice', choice)
  const codes = prestationCodesFromChoice(choice)
  setFieldValue('prestation_codes', codes)
  const primary = choice === 'installation_vai' ? 'installation' : choice
  setFieldValue('prestation_code', primary)
  setFieldValue('type_demande_id', typeIdForCode(primary))

  const newRole = choice === 'installation_vai' ? 'installateur' : 'verificateur'
  if (values.affectation_role !== newRole) {
    setFieldValue('affectation_role', newRole)
    setFieldValue('affectation_user_id', null)
  }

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
      currentLoadedRole = null
      return
    }
    if (role === currentLoadedRole && userOptions.value.length > 0) {
      return
    }
    usersLoading.value = true
    currentLoadedRole = role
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
.prestation-card {
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px 14px;
  background: var(--bg-secondary);
  cursor: pointer;
  transition: all 0.2s cubic-bezier(0.2, 0, 0, 1);
  position: relative;
  display: flex;
  flex-direction: column;
  height: 100%;
}

.prestation-card .prestation-card__title {
  color: #ffffff;
  font-size: 0.95rem;
  line-height: 1.25;
}

.prestation-card--active .prestation-card__title {
  color: var(--primary, #ff9800) !important;
}

.prestation-card .prestation-card__desc {
  color: #cbd5e1 !important;
  font-size: 0.775rem;
  line-height: 1.35;
}

.prestation-card:hover {
  border-color: rgba(255, 152, 0, 0.45);
  background: var(--bg-hover);
  transform: translateY(-1px);
}

.prestation-card--active {
  border: 2px solid var(--primary, #ff9800) !important;
  background: rgba(255, 152, 0, 0.08) !important;
  box-shadow: 0 4px 12px rgba(255, 152, 0, 0.15);
}

.prestation-card__uncheck {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  border: 2px solid rgba(255, 255, 255, 0.25);
  flex-shrink: 0;
}

.prestation-subcard {
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--bg-secondary);
}
</style>
