<template>
  <div class="demande-wizard-step column q-gutter-md">
    <q-card flat bordered class="q-pa-md demande-wizard-subcard">
      <div class="text-subtitle2 q-mb-md">Validation de la demande</div>
      <div
        v-if="values.signature_demande_id"
        class="text-body2 q-mb-sm"
      >
        <span class="text-grey-7">N° ordre de service (ODS) :</span>
        <strong class="q-ml-xs">{{ numeroOdsAffiche }}</strong>
      </div>
      <div class="q-mb-sm">
        <q-badge :color="signatureStatusColor" text-color="white" class="q-px-sm q-py-xs">
          {{ signatureStatusLabel }}
        </q-badge>
      </div>
      <div class="row q-gutter-md q-mb-md">
        <q-radio :model-value="values.validation_accord" :val="true" label="Accord pour la réalisation" @update:model-value="setValidation(true)" />
        <q-radio :model-value="values.validation_accord" :val="false" label="Refus de la réalisation" @update:model-value="setValidation(false)" />
        <q-btn
          flat
          color="warning"
          icon="restart_alt"
          :loading="resetLoading"
          label="Réinitialiser choix + signature client"
          @click="confirmResetClientValidation"
        />
      </div>
      <q-banner rounded class="bg-grey-2 text-dark q-mb-md">
        Choix actuel :
        <strong>{{ validationLabel }}</strong>
      </q-banner>
      <Field name="commentaire_validation" v-slot="{ value, handleChange, errorMessage }">
        <q-input
          outlined
          dense
          type="textarea"
          autogrow
          :rows="2"
          label="Commentaire (facultatif)"
          :model-value="value"
          @update:model-value="handleChange"
          @blur="handleChange(typeof value === 'string' ? value.trim() : value)"
          :error="!!errorMessage"
          :error-message="errorMessage"
          class="q-mb-md"
        />
      </Field>
      <Field v-if="values.validation_accord === false" name="refus_commentaire" v-slot="{ value, handleChange, errorMessage }">
        <q-input
          outlined
          dense
          type="textarea"
          label="Motif de refus (obligatoire si refus) *"
          :model-value="value"
          @update:model-value="handleChange"
          @blur="handleChange(sentenceCase(value))"
          :error="!!errorMessage"
          :error-message="errorMessage"
        />
      </Field>
      <Field name="client_signature_data" v-slot="{ value, handleChange, errorMessage }">
        <div class="q-mt-md">
          <div class="text-subtitle2 q-mb-xs">Signature du client *</div>
          <div class="text-caption text-grey-7 q-mb-sm">Signature tactile obligatoire (tablette / écran tactile).</div>
          <SignaturePad
            :key="signaturePadKey"
            :model-value="value"
            :initial-data-url="values.client_signature_preview_url || value"
            @update:model-value="onSignatureChange(handleChange, $event)"
            :width="signatureCanvasW"
          />
          <div v-if="errorMessage" class="text-negative text-caption q-mt-xs">{{ errorMessage }}</div>
        </div>
      </Field>
    </q-card>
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
