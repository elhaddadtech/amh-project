<template>
  <div class="demande-wizard-step full-height">
    <div class="row q-col-gutter-sm full-height">
      <!-- Colonne Gauche : Synthèse & Décision client -->
      <div class="col-12 col-sm-5">
        <q-card flat bordered class="q-pa-md full-height column justify-between">
          <div>
            <div class="row items-center q-gutter-x-sm q-mb-xs">
              <q-icon name="receipt_long" size="20px" color="primary" />
              <div class="text-subtitle1 text-weight-bold">Synthèse de la demande</div>
            </div>

            <!-- Bloc récapitulatif détaillé -->
            <div class="summary-details-box q-pa-sm q-mb-sm">
              <div class="row items-center q-py-xs summary-row">
                <q-icon name="assignment_ind" size="18px" color="primary" class="q-mr-xs" />
                <span class="text-grey-4 q-mr-xs">Propriétaire :</span>
                <span class="text-weight-bold text-white ellipsis col">
                  {{ values.vehicule?.proprietaire || values.client?.nom || '—' }}
                </span>
                <span v-if="values.client?.telephone" class="text-caption text-grey-3 q-ml-xs">
                  ({{ values.client.telephone }})
                </span>
              </div>

              <div class="row items-center q-py-xs summary-row">
                <q-icon name="directions_car" size="18px" color="primary" class="q-mr-xs" />
                <span class="text-grey-4 q-mr-xs">Véhicule :</span>
                <span class="text-weight-bold text-white ellipsis col">
                  {{ values.vehicule?.immatriculation || '—' }}
                  <span class="text-weight-regular text-grey-3">({{ values.vehicule?.marque || '—' }})</span>
                </span>
              </div>

              <div class="row items-center q-py-xs summary-row">
                <q-icon name="build_circle" size="18px" color="primary" class="q-mr-xs" />
                <span class="text-grey-4 q-mr-xs">Prestation :</span>
                <span class="prestation-badge">
                  {{ prestationLabelShort }}
                </span>
              </div>

              <div class="row items-center q-py-xs summary-row">
                <q-icon name="speed" size="18px" color="primary" class="q-mr-xs" />
                <span class="text-grey-4 q-mr-xs">Chrono :</span>
                <span class="text-weight-bold text-white ellipsis col">
                  {{ values.chrono?.marque || '—' }}
                  <span v-if="values.chrono?.numero_serie" class="text-weight-regular text-grey-3">({{ values.chrono.numero_serie }})</span>
                </span>
              </div>
            </div>

            <!-- Décision du client -->
            <div class="q-mb-xs">
              <div class="row items-center justify-between q-mb-xs">
                <div class="text-caption text-weight-bold text-white">Décision du client :</div>
                <div class="row q-gutter-sm">
                  <q-radio
                    dense
                    :model-value="values.validation_accord"
                    :val="true"
                    label="Accord"
                    color="positive"
                    class="text-white"
                    @update:model-value="setValidation(true)"
                  />
                  <q-radio
                    dense
                    :model-value="values.validation_accord"
                    :val="false"
                    label="Refus"
                    color="negative"
                    class="text-white"
                    @update:model-value="setValidation(false)"
                  />
                </div>
              </div>
            </div>

            <!-- Commentaire facultatif / Motif de refus -->
            <Field name="commentaire_validation" v-slot="{ value, handleChange, errorMessage }">
              <q-input
                outlined
                dense
                label="Commentaire (facultatif)"
                class="full-width"
                style="border-radius: 8px"
                :model-value="value"
                @update:model-value="handleChange"
                @blur="handleChange(typeof value === 'string' ? value.trim().toUpperCase() : value)"
                :error="!!errorMessage"
                :error-message="errorMessage"
                hide-bottom-space
              >
                <template #prepend>
                  <q-icon name="chat" size="16px" color="grey-6" />
                </template>
              </q-input>
            </Field>

            <Field v-if="values.validation_accord === false" name="refus_commentaire" v-slot="{ value, handleChange, errorMessage }">
              <q-input
                outlined
                dense
                label="Motif de refus *"
                class="full-width q-mt-xs"
                style="border-radius: 8px"
                :model-value="value"
                @update:model-value="handleChange"
                @blur="handleChange(sentenceCase(value))"
                :error="!!errorMessage"
                :error-message="errorMessage"
                hide-bottom-space
              >
                <template #prepend>
                  <q-icon name="warning" size="16px" color="negative" />
                </template>
              </q-input>
            </Field>
          </div>

          <div class="text-caption text-grey-6 q-mt-xs">
            Enregistrement contractuel conforme aux dispositions réglementaires.
          </div>
        </q-card>
      </div>

      <!-- Colonne Droite : Signature tactile -->
      <div class="col-12 col-sm-7">
        <q-card flat bordered class="q-pa-md full-height column justify-between">
          <div>
            <div class="row items-center justify-between q-mb-sm">
              <div class="row items-center q-gutter-x-sm">
                <q-icon name="draw" size="20px" color="primary" />
                <div class="text-subtitle1 text-weight-bold">Signature tactile du client *</div>
              </div>
              <div class="row items-center q-gutter-x-xs">
                <q-badge :color="signatureStatusColor" text-color="white" class="q-px-sm q-py-xs">
                  {{ signatureStatusLabel }}
                </q-badge>
                <q-btn
                  flat
                  dense
                  size="sm"
                  color="warning"
                  icon="restart_alt"
                  :loading="resetLoading"
                  label="Effacer"
                  class="q-ml-xs"
                  @click="confirmResetClientValidation"
                />
              </div>
            </div>

            <div v-if="values.signature_demande_id" class="text-caption text-grey-7 q-mb-xs">
              Ordre de service lié : <strong>{{ numeroOdsAffiche }}</strong>
            </div>

            <Field name="client_signature_data" v-slot="{ value, handleChange, errorMessage }">
              <div class="signature-container full-width">
                <SignaturePad
                  :key="signaturePadKey"
                  :model-value="value"
                  :initial-data-url="values.client_signature_preview_url || value"
                  @update:model-value="onSignatureChange(handleChange, $event)"
                  :height="155"
                  :hide-actions="true"
                />
                <div v-if="errorMessage" class="text-negative text-caption q-mt-xs">{{ errorMessage }}</div>
              </div>
            </Field>
          </div>

          <div class="row items-center justify-between text-caption text-grey-6 q-mt-xs">
            <span>Signature certifiée et archivée avec la demande.</span>
            <span class="text-grey-5">Tracé direct à l'écran ou tablette</span>
          </div>
        </q-card>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Field, useFormContext } from 'vee-validate'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { sentenceCase } from '../../utils/demandeTextNormalize'
import SignaturePad from '../ui/SignaturePad.vue'

const { values, setFieldValue } = useFormContext()
const $q = useQuasar()
const signaturePadKey = ref(0)
const signatureCanvasW = ref(typeof window !== 'undefined' ? Math.min(520, Math.max(280, window.innerWidth - 96)) : 420)
const resetLoading = ref(false)
const lastClientValidationId = ref(0)
let pollTimer = null
const validationLabel = computed(() => {
  if (values.validation_accord === true) return 'Accepté'
  if (values.validation_accord === false) return 'Refusé'
  return 'Non renseigné'
})
const signatureStatusLabel = computed(() =>
  String(values.client_signature_status || '').toLowerCase() === 'signee'
    ? 'Signée'
    : 'En attente signature client',
)
const signatureStatusColor = computed(() =>
  String(values.client_signature_status || '').toLowerCase() === 'signee' ? 'positive' : 'warning',
)

const prestationLabelShort = computed(() => {
  const p = values.prestation_choice
  if (p === 'installation_vai') return 'Installation + VAI'
  if (p === 'vai') return 'VAI'
  if (p === 'vp') return 'Vérification Périodique (VP)'
  return 'Non renseigné'
})

const numeroOdsAffiche = computed(() => {
  const s = String(values.ordre_service ?? '').trim()
  return s || '—'
})

async function loadOrdreServiceIfNeeded() {
  const id = Number(values.signature_demande_id || 0)
  if (!id || String(values.ordre_service ?? '').trim()) return
  try {
    const { data } = await http.get(`/demandes/${id}`, { skipLoadingBar: true })
    const d = data?.data || data
    const os = d?.numero_ordre_service
    if (os) setFieldValue('ordre_service', String(os))
  } catch {
    /* brouillon / pas encore chargé */
  }
}

function setValidation(v) {
  setFieldValue('validation_accord', v)
}

function onSignatureChange(handleChange, nextValue) {
  handleChange(nextValue)
  // Si ADV/Admin efface ou redessine, on retire l’aperçu distant pour forcer la nouvelle valeur locale.
  if (!nextValue || String(nextValue).startsWith('data:image/')) {
    setFieldValue('client_signature_preview_url', '')
  }
}

function resetClientValidationFields() {
  setFieldValue('validation_accord', null)
  setFieldValue('refus_commentaire', '')
  setFieldValue('commentaire_validation', '')
  setFieldValue('client_signature_data', '')
  setFieldValue('client_signature_preview_url', '')
  setFieldValue('client_signature_status', 'a_signer')
  signaturePadKey.value += 1
}

function confirmResetClientValidation() {
  $q.dialog({
    title: 'Réinitialiser la validation client',
    message: 'La signature et le choix du client seront effacés. Le client devra signer à nouveau.',
    cancel: true,
    persistent: true,
    ok: { color: 'warning', label: 'Réinitialiser' },
  }).onOk(async () => {
    await resetClientValidationServerSide()
  })
}

async function refreshFromServerOnce() {
  const demandeId = Number(values.signature_demande_id || 0)
  if (!demandeId) return
  try {
    const { data } = await http.get(`/demandes/${demandeId}`, { skipLoadingBar: true })
    const demande = data?.data || data
    const meta = demande?.wizard_metadata || {}
    const os = demande?.numero_ordre_service
    if (os) setFieldValue('ordre_service', String(os))
    const validations = Array.isArray(demande?.validations) ? demande.validations : []
    const clientVal = validations
      .filter((v) => String(v.type_validation) === 'client')
      .sort((a, b) => Number(b?.id || 0) - Number(a?.id || 0))[0]

    if (!clientVal) return
    if (Number(clientVal.id || 0) === Number(lastClientValidationId.value || 0)) return
    lastClientValidationId.value = Number(clientVal.id || 0)

    const hasAccord = Object.prototype.hasOwnProperty.call(meta, 'validation_accord')
    setFieldValue('validation_accord', hasAccord ? meta.validation_accord : null)
    setFieldValue('refus_commentaire', String(meta.refus_commentaire || '').trim())
    setFieldValue('commentaire_validation', String(meta.commentaire_validation || '').trim())
    const signaturePath = clientVal.signature_path ? `/storage/${String(clientVal.signature_path).replace(/^\/+/, '')}` : ''
    const apiRoot = String(import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api').replace(/\/api\/?$/, '')
    const signatureUrl = signaturePath ? `${apiRoot}${signaturePath}` : ''
    setFieldValue('client_signature_data', signatureUrl || '')
    setFieldValue('client_signature_preview_url', signatureUrl)
    setFieldValue('client_signature_status', 'signee')
    signaturePadKey.value += 1
  } catch {
    // sync silencieuse
  }
}

function startPoll() {
  stopPoll()
  pollTimer = setInterval(() => {
    refreshFromServerOnce()
  }, 4000)
}

function stopPoll() {
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

async function resetClientValidationServerSide() {
  const demandeId = Number(values.signature_demande_id || 0)
  if (!demandeId) {
    resetClientValidationFields()
    return
  }
  resetLoading.value = true
  try {
    await http.post(`/demandes/${demandeId}/signature-client/reset`)
    lastClientValidationId.value = 0
    resetClientValidationFields()
    $q.notify({
      type: 'positive',
      message: 'Réinitialisation effectuée. Le client pourra signer à nouveau.',
    })
  } catch (e) {
    $q.notify({
      type: 'negative',
      message: e?.response?.data?.message || 'Impossible de réinitialiser la validation client.',
    })
  } finally {
    resetLoading.value = false
  }
}

watch(
  () => values.signature_demande_id,
  (id) => {
    if (Number(id || 0) > 0) {
      loadOrdreServiceIfNeeded()
      startPoll()
      refreshFromServerOnce()
    } else {
      stopPoll()
    }
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  stopPoll()
})
</script>

<style scoped>
.summary-details-box {
  background: rgba(25, 118, 210, 0.04);
  border: 1px solid rgba(25, 118, 210, 0.12);
  border-radius: 8px;
}

.body--dark .summary-details-box {
  background: rgba(255, 255, 255, 0.04);
  border-color: rgba(255, 255, 255, 0.1);
}

.summary-row {
  border-bottom: 1px dashed rgba(0, 0, 0, 0.06);
}

.summary-row:last-child {
  border-bottom: none;
}

.body--dark .summary-row {
  border-bottom-color: rgba(255, 255, 255, 0.06);
}

.signature-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.summary-row .text-white {
  color: #ffffff !important;
  text-transform: uppercase;
}

.summary-row .text-grey-3 {
  color: #e2e8f0 !important;
  text-transform: uppercase;
}

.summary-row .text-grey-4 {
  color: #94a3b8 !important;
}

.prestation-badge {
  display: inline-flex;
  align-items: center;
  padding: 2px 10px;
  border-radius: 6px;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.18);
  color: #ffffff !important;
  font-weight: 600;
  font-size: 0.8125rem;
  letter-spacing: 0.01em;
  text-transform: uppercase;
}
</style>
