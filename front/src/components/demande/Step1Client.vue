<template>
  <!-- Une seule grille (sans q-gutter-md) : même largeur de piste pour select, inputs et textarea -->
  <div
    class="demande-wizard-step client-fields-grid"
    role="group"
    aria-label="Recherche client, identité et coordonnées"
  >
    <div class="client-fields-grid__span-2">
      <q-select
        ref="clientSelectRef"
        outlined
        dense
        label="Rechercher un client existant"
        use-input
        hide-selected
        fill-input
        input-debounce="0"
        :loading="clientSearchLoading"
        :options="clientOptions"
        option-value="id"
        option-label="nom"
        emit-value
        map-options
        clearable
        hint="Au moins 2 caractères — recherche par nom du client ou par immatriculation uniquement"
        class="full-width demande-wizard-client-search"
        @filter="filterClients"
        @filter-abort="onFilterAbort"
        :model-value="values.client_id"
        @update:model-value="onPickClient"
      >
        <template #option="scope">
          <q-item v-bind="scope.itemProps">
            <q-item-section>
              <q-item-label class="text-weight-medium">{{ scope.opt.nom }}</q-item-label>
              <q-item-label v-if="clientIdentityLine(scope.opt)" caption class="q-mt-xs">
                {{ clientIdentityLine(scope.opt) }}
              </q-item-label>
              <q-item-label
                v-if="vehiculesLines(scope.opt).length"
                caption
                class="q-mt-xs client-opt-veh-block text-body2"
              >
                {{ vehiculesLines(scope.opt).join('\n') }}
              </q-item-label>
              <q-item-label v-else caption class="q-mt-xs text-grey-7">
                Aucun véhicule enregistré
              </q-item-label>
            </q-item-section>
          </q-item>
        </template>
      </q-select>
    </div>
    <div class="client-fields-grid__span-2">
      <Field name="client.nom" v-slot="{ value, handleChange, errorMessage }">
        <q-input
          outlined
          dense
          label="Nom du client"
          class="full-width"
          :model-value="value"
          @update:model-value="handleChange"
          @blur="handleChange(sentenceCase(value))"
          :error="!!errorMessage"
          :error-message="errorMessage"
        />
      </Field>
    </div>
    <Field name="client.cin" v-slot="{ value, handleChange }">
      <q-input
        outlined
        dense
        label="CIN"
        class="full-width"
        :model-value="value"
        @update:model-value="handleChange"
        @blur="handleChange(sentenceCase(value))"
      />
    </Field>
    <Field name="client.telephone" v-slot="{ value, handleChange }">
      <q-input
        outlined
        dense
        label="Téléphone *"
        class="full-width"
        :model-value="value"
        @update:model-value="handleChange"
        @blur="onPhoneBlur(value)"
        :error="!!telephoneError"
        :error-message="telephoneError"
      />
    </Field>
    <Field name="client.contact_personne" v-slot="{ value, handleChange }">
      <q-input
        outlined
        dense
        label="Personne à contacter"
        class="full-width"
        :model-value="value"
        @update:model-value="handleChange"
        @blur="handleChange(sentenceCase(value))"
      />
    </Field>
    <Field name="client.email" v-slot="{ value, handleChange, errorMessage }">
      <q-input
        outlined
        dense
        label="E-mail"
        class="full-width"
        :model-value="value"
        @update:model-value="handleChange"
        @blur="handleChange(trimLower(value))"
        :error="!!errorMessage"
        :error-message="errorMessage"
      />
    </Field>
    <div class="client-fields-grid__span-2">
      <Field name="client.adresse" v-slot="{ value, handleChange }">
        <q-input
          outlined
          dense
          label="Adresse"
          type="textarea"
          autogrow
          class="full-width"
          :model-value="value"
          @update:model-value="handleChange"
          @blur="handleChange(sentenceCase(value))"
        />
      </Field>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, nextTick } from 'vue'
import { Field, useFormContext } from 'vee-validate'
import { useClientStore } from '../../stores/client'
import { sentenceCase, trimLower } from '../../utils/demandeTextNormalize'
import { step1Schema } from '../../schemas/demandeWizardSchemas'

const EMPTY_CLIENT = {
  nom: '',
  cin: '',
  adresse: '',
  contact_personne: '',
  telephone: '',
  email: '',
}

const EMPTY_VEHICULE = {
  marque: '',
  proprietaire: '',
  immatriculation: '',
  numero_chassis: '',
  date_mec: '',
  type_vehicule: 'RAS',
}

const EMPTY_CHRONO = {
  marque: '',
  type_modele: '',
  numero_serie: '',
  annee_fabrication: undefined,
  v_max: undefined,
  numero_homologation: '',
}

const clientSelectRef = ref(null)
const clientOptions = ref([])
const { values, setFieldValue } = useFormContext()
const clientStore = useClientStore()
const clientSearchLoading = computed(() => clientStore.wizardPoolLoading)
const clientSearchPool = computed(() => (Array.isArray(clientStore.wizardPool) ? clientStore.wizardPool : []))

/* Validation « téléphone » visible sous le champ : l'erreur n'apparaît pas via VeeValidate
   (le formulaire wizard n'a pas de schema), on la calcule donc à partir de step1Schema. */
const telephoneError = ref('')
const phoneTouched = ref(false)

function validatePhone(phone) {
  const raw = String(phone ?? '').trim()
  if (!raw) return phoneTouched.value ? 'Le téléphone est obligatoire.' : ''
  try {
    step1Schema.validateSync({ client: { ...values.client, telephone: raw } }, { abortEarly: false })
    return ''
  } catch (e) {
    const errs = Array.isArray(e?.errors) ? e.errors : (e?.inner || []).map((x) => x.message)
    return errs[0] || 'Numéro invalide.'
  }
}

watch(
  () => values.client?.telephone,
  (val) => {
    telephoneError.value = validatePhone(val)
  },
  { immediate: true },
)

function onPhoneBlur(value) {
  phoneTouched.value = true
  setFieldValue('client.telephone', String(value ?? '').trim())
  telephoneError.value = validatePhone(values.client?.telephone)
}

onMounted(() => {
  clientStore.ensureWizardPoolLoaded().catch(() => {})
})

function onFilterAbort() {
  // Pas d'appel API à annuler: recherche locale en mémoire.
}

function findClientById(id) {
  if (id == null || id === '') return null
  const sid = String(id)
  const fromOptions = clientOptions.value.find((c) => c.id === id || String(c.id) === sid)
  if (fromOptions) return fromOptions
  return clientSearchPool.value.find((c) => c.id === id || String(c.id) === sid) ?? null
}

function onPickClient(id) {
  setFieldValue('client_id', id)
  if (!id) {
    setFieldValue('vehicule_id', null)
    setFieldValue('vehicule', { ...EMPTY_VEHICULE })
    setFieldValue('chrono_id', null)
    setFieldValue('chrono', { ...EMPTY_CHRONO })
    return
  }
  const opt = findClientById(id)
  if (opt) {
    setFieldValue('client', {
      nom: opt.nom ?? '',
      cin: opt.cin ?? '',
      adresse: opt.adresse ?? '',
      contact_personne: opt.contact_personne ?? '',
      telephone: opt.telephone ?? '',
      email: opt.email ?? '',
    })
    /* Nouvelle demande : étapes 2–3 vides — pas de reprise véhicule / chrono existants. */
    setFieldValue('vehicule_id', null)
    setFieldValue('vehicule', { ...EMPTY_VEHICULE })
    setFieldValue('chrono_id', null)
    setFieldValue('chrono', { ...EMPTY_CHRONO })
    setFieldValue('wizard_files.carte_grise_vehicule', [null, null])
    setFieldValue('wizard_files.carnet_metrologique', [null, null])
  } else {
    setFieldValue('client', { ...EMPTY_CLIENT })
    setFieldValue('vehicule_id', null)
    setFieldValue('vehicule', { ...EMPTY_VEHICULE })
    setFieldValue('chrono_id', null)
    setFieldValue('chrono', { ...EMPTY_CHRONO })
  }
  nextTick(() => {
    clientSelectRef.value?.updateInputValue('')
    clientOptions.value = []
  })
}

function normalizeSearchText(input) {
  return String(input || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
}

function normalizeCompact(input) {
  return normalizeSearchText(input).replace(/\s+/g, '')
}

function filterClientPoolLocal(searchRaw) {
  const needle = normalizeSearchText(searchRaw).trim()
  const needleCompact = normalizeCompact(searchRaw)
  if (needle.length < 2) return []

  const out = []
  for (const c of clientSearchPool.value) {
    const nom = String(c?.nom || '')
    const nomLower = normalizeSearchText(nom)
    const nomCompact = normalizeCompact(nom)
    const nomMatch = (needle && nomLower.includes(needle)) || (needleCompact && nomCompact.includes(needleCompact))
    const vehicules = Array.isArray(c?.vehicules) ? c.vehicules : []
    const vehMatched = vehicules.filter((v) => {
      const imm = String(v?.immatriculation || '')
      const immLower = normalizeSearchText(imm)
      const immCompact = normalizeCompact(imm)
      return (needle && immLower.includes(needle)) || (needleCompact && immCompact.includes(needleCompact))
    })

    if (!nomMatch && vehMatched.length === 0) continue
    out.push({
      ...c,
      vehicules: nomMatch ? vehicules : vehMatched,
    })
    if (out.length >= 50) break
  }
  return out
}

function clientIdentityLine(opt) {
  if (!opt) return ''
  const bits = []
  if (opt.ice) bits.push(`ICE : ${opt.ice}`)
  if (opt.cin) bits.push(`CIN : ${opt.cin}`)
  if (opt.contact_personne) bits.push(`Contact : ${opt.contact_personne}`)
  if (opt.telephone) bits.push(`Tél. : ${opt.telephone}`)
  if (opt.email) bits.push(opt.email)
  return bits.join(' · ')
}

function vehiculesLines(opt) {
  const list = opt?.vehicules
  if (!Array.isArray(list) || !list.length) return []
  return list.map((v) => {
    const imm = (v.immatriculation || '').trim() || '—'
    const ch = (v.numero_chassis || '').trim() || '—'
    return `Immat. ${imm} — N° châssis : ${ch}`
  })
}

function filterClients(val, update) {
  const q = (val || '').trim()

  if (q.length < 2) {
    update(() => {
      clientOptions.value = []
    })
    return
  }

  if (!clientStore.wizardPoolLoaded && !clientStore.wizardPoolLoading) {
    clientStore.ensureWizardPoolLoaded()
      .then(() => {
        update(() => {
          clientOptions.value = filterClientPoolLocal(q)
        })
      })
      .catch(() => {
        update(() => {
          clientOptions.value = []
        })
      })
    return
  }

  update(() => {
    clientOptions.value = filterClientPoolLocal(q)
  })
}
</script>

<style scoped>
/* q-select : bordure alignée sur les autres champs pleine largeur ; zone de saisie flexible */
.demande-wizard-client-search {
  width: 100%;
  max-width: 100%;
  min-width: 0;
}

.demande-wizard-client-search :deep(.q-field__inner),
.demande-wizard-client-search :deep(.q-field__control) {
  width: 100%;
  max-width: 100%;
}

.demande-wizard-client-search :deep(.q-field__control-container) {
  min-width: 0;
  flex: 1 1 auto;
}

.demande-wizard-client-search :deep(.q-field__native) {
  min-width: 0;
  width: 100%;
}

.demande-wizard-client-search :deep(.q-field__input) {
  min-width: 0;
}

/* Grille unique : select, nom, paires, adresse partagent les mêmes colonnes (pas de marge q-gutter par enfant) */
.client-fields-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
  width: 100%;
  box-sizing: border-box;
}

.client-fields-grid > * {
  min-width: 0;
}

.client-fields-grid__span-2 {
  grid-column: 1 / -1;
  min-width: 0;
}

.client-fields-grid :deep(.q-field) {
  width: 100%;
}

@media (max-width: 599px) {
  .client-fields-grid {
    grid-template-columns: 1fr;
  }

  .client-fields-grid__span-2 {
    grid-column: 1;
  }
}

.client-opt-veh-block {
  white-space: pre-line;
  line-height: 1.4;
}

/* Recherche client : se démarque des champs de saisie classiques */
.demande-wizard-client-search :deep(.q-field__control) {
  background: linear-gradient(135deg, rgba(25, 118, 210, 0.1), rgba(25, 118, 210, 0.02));
}

.demande-wizard-client-search :deep(.q-field__control::before) {
  border-color: rgba(21, 101, 192, 0.55);
  border-width: 2px;
}

.demande-wizard-client-search :deep(.q-field__label) {
  color: #1565c0;
  font-weight: 600;
}

.body--dark .demande-wizard-client-search :deep(.q-field__control) {
  background: linear-gradient(135deg, rgba(100, 181, 246, 0.14), rgba(100, 181, 246, 0.04));
}

.body--dark .demande-wizard-client-search :deep(.q-field__control::before) {
  border-color: rgba(100, 181, 246, 0.5);
}

.body--dark .demande-wizard-client-search :deep(.q-field__label) {
  color: #90caf9;
}
</style>
