<template>
  <div class="demande-wizard-step full-height" role="group" aria-label="Recherche client, identité et coordonnées">
    <q-card flat bordered class="q-pa-sm full-height column no-wrap step1-client-card">
      <div class="step1-header-row row items-center justify-between q-mb-xs">
        <div class="row items-center q-gutter-x-sm">
          <q-icon name="person" size="20px" color="primary" />
          <div class="text-subtitle1 text-weight-bold">Informations du client</div>
        </div>
        <div class="header-info-badge row items-center q-gutter-x-xs text-caption">
          <q-icon name="info" size="14px" color="primary" />
          <span class="ellipsis">Dossier client et informations de contact pour le suivi réglementaire.</span>
        </div>
      </div>

      <div class="client-step-container">
          <!-- Ligne 1 : Recherche client existant (pleine largeur) -->
          <div>
            <q-select
              ref="clientSelectRef"
              outlined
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
              class="full-width wizard-medium-input demande-wizard-client-search"
              @filter="filterClients"
              @filter-abort="onFilterAbort"
              :model-value="values.client_id"
              @update:model-value="onPickClient"
            >
              <template #prepend>
                <q-icon name="person_search" color="primary" />
              </template>
              <template #option="scope">
                <q-item v-bind="scope.itemProps">
                  <q-item-section>
                    <q-item-label class="text-weight-medium text-uppercase">{{ scope.opt.nom }}</q-item-label>
                    <q-item-label v-if="clientIdentityLine(scope.opt)" caption class="q-mt-xs text-uppercase">
                      {{ clientIdentityLine(scope.opt) }}
                    </q-item-label>
                    <q-item-label
                      v-if="vehiculesLines(scope.opt).length"
                      caption
                      class="q-mt-xs client-opt-veh-block text-body2 text-uppercase"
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

          <!-- Ligne 2 : Nom du client (pleine largeur) -->
          <div>
            <Field name="client.nom" v-slot="{ value, handleChange, errorMessage }">
              <q-input
                outlined
                label="Nom du client *"
                class="full-width wizard-medium-input"
                :model-value="value"
                @update:model-value="handleChange"
                @blur="handleChange(sentenceCase(value))"
                :error="!!errorMessage"
                :error-message="errorMessage"
                hide-bottom-space
              >
                <template #prepend>
                  <q-icon name="business" color="grey-6" />
                </template>
              </q-input>
            </Field>
          </div>

          <!-- Ligne 3 : CIN & Téléphone (2 colonnes) -->
          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
              <Field name="client.cin" v-slot="{ value, handleChange }">
                <q-input
                  outlined
                  label="CIN"
                  class="full-width wizard-medium-input"
                  :model-value="value"
                  @update:model-value="handleChange"
                  @blur="handleChange(sentenceCase(value))"
                  hide-bottom-space
                >
                  <template #prepend>
                    <q-icon name="badge" color="grey-6" />
                  </template>
                </q-input>
              </Field>
            </div>
            <div class="col-12 col-sm-6">
              <Field name="client.telephone" v-slot="{ value, handleChange }">
                <q-input
                  outlined
                  label="Téléphone *"
                  class="full-width wizard-medium-input"
                  :model-value="value"
                  @update:model-value="handleChange"
                  @blur="onPhoneBlur(value)"
                  :error="!!telephoneError"
                  :error-message="telephoneError"
                  hide-bottom-space
                >
                  <template #prepend>
                    <q-icon name="phone" color="grey-6" />
                  </template>
                </q-input>
              </Field>
            </div>
          </div>

          <!-- Ligne 4 : Personne à contacter & E-mail (2 colonnes) -->
          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
              <Field name="client.contact_personne" v-slot="{ value, handleChange }">
                <q-input
                  outlined
                  label="Personne à contacter"
                  class="full-width wizard-medium-input"
                  :model-value="value"
                  @update:model-value="handleChange"
                  @blur="handleChange(sentenceCase(value))"
                  hide-bottom-space
                >
                  <template #prepend>
                    <q-icon name="contact_phone" color="grey-6" />
                  </template>
                </q-input>
              </Field>
            </div>
            <div class="col-12 col-sm-6">
              <Field name="client.email" v-slot="{ value, handleChange, errorMessage }">
                <q-input
                  outlined
                  label="E-mail"
                  class="full-width wizard-medium-input"
                  :model-value="value"
                  @update:model-value="handleChange"
                  @blur="handleChange(trimLower(value))"
                  :error="!!errorMessage"
                  :error-message="errorMessage"
                  hide-bottom-space
                >
                  <template #prepend>
                    <q-icon name="email" color="grey-6" />
                  </template>
                </q-input>
              </Field>
            </div>
          </div>

          <!-- Ligne 5 : Adresse (pleine largeur) -->
          <div>
            <Field name="client.adresse" v-slot="{ value, handleChange }">
              <q-input
                outlined
                label="Adresse"
                class="full-width wizard-medium-input"
                :model-value="value"
                @update:model-value="handleChange"
                @blur="handleChange(sentenceCase(value))"
                hide-bottom-space
              >
                <template #prepend>
                  <q-icon name="place" color="grey-6" />
                </template>
              </q-input>
            </Field>
          </div>
        </div>
      </q-card>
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
  // Recherche serveur à la demande (plus de chargement complet du pool clients).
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

let clientSearchTimer = null
let clientSearchSeq = 0

function filterClients(val, update) {
  const q = (val || '').trim()

  if (q.length < 2) {
    clearTimeout(clientSearchTimer)
    clientSearchSeq += 1
    update(() => {
      clientOptions.value = []
    })
    return
  }

  if (clientSearchTimer) clearTimeout(clientSearchTimer)
  const seq = ++clientSearchSeq
  clientSearchTimer = setTimeout(() => {
    clientStore
      .searchWizardClients(q)
      .then(() => {
        if (seq !== clientSearchSeq) return
        update(() => {
          clientOptions.value = clientSearchPool.value.slice(0, 50)
        })
      })
      .catch(() => {
        if (seq !== clientSearchSeq) return
        update(() => {
          clientOptions.value = []
        })
      })
  }, 220)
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

.client-step-container {
  width: 100% !important;
  display: flex;
  flex-direction: column;
  flex: 1 1 auto;
  gap: clamp(4px, 1vh, 8px);
}

.wizard-medium-input :deep(.q-field__control) {
  min-height: 44px;
  height: 44px;
  border-radius: 8px;
}

.wizard-medium-input :deep(.q-field__marginal) {
  height: 44px;
}

.wizard-medium-input :deep(.q-field__native),
.wizard-medium-input :deep(.q-field__input) {
  font-size: 0.9375rem;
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

.demande-wizard-client-search :deep(.q-field__bottom) {
  padding-top: 2px;
  min-height: 14px;
  line-height: 1.1;
  font-size: 0.72rem;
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

.step1-client-card {
  width: 100% !important;
  display: flex !important;
  flex-direction: column !important;
  flex-wrap: nowrap !important;
}

.step1-header-row {
  width: 100% !important;
  flex-shrink: 0;
  min-height: 26px;
}

.header-info-badge {
  color: var(--text-secondary);
  font-size: 0.75rem;
  padding: 2px 8px;
  border-radius: 6px;
  background: rgba(25, 118, 210, 0.06);
  border: 1px solid rgba(25, 118, 210, 0.14);
  white-space: nowrap;
}

.body--dark .header-info-badge {
  background: rgba(100, 181, 246, 0.08);
  border-color: rgba(100, 181, 246, 0.18);
  color: #94a3b8;
}
</style>
