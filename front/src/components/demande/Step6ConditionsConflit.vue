<template>
  <div class="demande-wizard-step column q-gutter-md">
    <q-card flat bordered class="q-pa-md demande-wizard-subcard">
      <div class="q-mb-md">
        <div class="text-caption q-mb-xs">Transmission du rapport d’inspection</div>
        <div class="row q-gutter-md">
          <q-radio :model-value="values.conditions_contractuelles.transmission_rapport" :val="true" label="Oui" @update:model-value="setTransmission" />
          <q-radio :model-value="values.conditions_contractuelles.transmission_rapport" :val="false" label="Non" @update:model-value="setTransmission" />
        </div>
      </div>
      <q-banner dense rounded class="demande-wizard-banner">
        Impartialité et confidentialité : les règles internes AMH s’appliquent à l’ensemble du traitement de cette demande.
      </q-banner>
    </q-card>

    <q-card flat bordered class="q-pa-md demande-wizard-subcard">
      <div class="text-subtitle2 q-mb-md">Conflit d’intérêt ADV</div>
      <div class="row q-gutter-md">
        <q-radio :model-value="values.conflit_interet" :val="false" label="NON" @update:model-value="setConflit(false)" />
        <q-radio :model-value="values.conflit_interet" :val="true" label="OUI" @update:model-value="setConflit(true)" />
      </div>
    </q-card>

    <q-card flat bordered class="q-pa-md demande-wizard-subcard">
      <div class="text-subtitle2 q-mb-xs">Décision du client (pré-enregistrée)</div>
      <div class="text-caption text-grey-7 q-mb-md">
        La décision est transmise au compte <strong>signature@amh.ma</strong> et verrouillée :
        le client ne pourra que signer, sans modifier ce choix (la demande étant déjà traitée).
      </div>
      <div class="row q-gutter-md q-mb-md">
        <q-radio
          :model-value="values.validation_accord"
          :val="true"
          label="Accord pour la réalisation"
          @update:model-value="setValidation"
        />
        <q-radio
          :model-value="values.validation_accord"
          :val="false"
          label="Refus de la réalisation"
          @update:model-value="setValidation"
        />
      </div>
      <q-input
        v-if="values.validation_accord === false"
        v-model="refusCommentaireModel"
        outlined
        dense
        type="textarea"
        autogrow
        :rows="2"
        label="Motif de refus (obligatoire si refus) *"
      />
    </q-card>

    <q-card flat bordered class="q-pa-md demande-wizard-subcard">
      <div class="text-subtitle2 q-mb-xs">Signature client sur tablette séparée</div>
      <div class="text-caption text-grey-7 q-mb-md">
        La demande est envoyée automatiquement au compte <strong>signature@amh.ma</strong>.
        Le client signe sur une tablette séparée, puis la signature remonte à l’étape 7.
      </div>

      <div class="row q-gutter-sm q-mb-sm">
        <q-btn
          color="primary"
          icon="send"
          :loading="sendingToSignature"
          label="Envoyer la demande au compte signature"
          @click="sendToSignatureTablet"
        />
        <q-btn
          v-if="signatureLink"
          flat
          color="primary"
          icon="content_copy"
          label="Copier le lien de signature"
          @click="copySignatureLink"
        />
      </div>

      <div v-if="signatureDemandeId" class="text-caption text-grey-7 q-mb-sm">
        Demande liée à la signature: <strong>#{{ signatureDemandeId }}</strong>
      </div>
      <q-banner v-if="signatureStatus === 'signed'" rounded dense class="bg-green-1 text-positive">
        Signature client reçue. Les informations sont déjà injectées à l’étape 7.
      </q-banner>
      <q-banner v-else-if="signatureDemandeId" rounded dense class="bg-orange-1 text-warning">
        En attente de signature client sur la tablette dédiée...
      </q-banner>
    </q-card>

    <q-dialog v-model="conflitDialog" persistent>
      <q-card style="min-width: 320px">
        <q-card-section class="text-h6">Conflit d’intérêt</q-card-section>
        <q-card-section>Veuillez remplir le formulaire de déclaration de conflit d’intérêt.</q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Fermer" color="primary" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </div>
</template>

<script setup>
import { computed, inject, onBeforeUnmount, ref, watch } from 'vue'
import { useFormContext } from 'vee-validate'
import { useQuasar } from 'quasar'
import http from '../../api/http'

const { values, setFieldValue } = useFormContext()
const $q = useQuasar()
const sendDemandeToSignature = inject('demandeWizardSendToSignature', null)

const conflitDialog = ref(false)
const sendingToSignature = ref(false)
const signatureDemandeId = computed(() => values.signature_demande_id || null)
const signatureLink = computed(() => {
  if (!signatureDemandeId.value) return ''
  return `${window.location.origin}/espace-signature`
})
const signatureStatus = ref(values.client_signature_status || 'a_signer')
const apiRoot = String(import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api').replace(/\/api\/?$/, '')
let pollTimer = null

watch(
  () => values.conflit_interet,
  (v) => {
    if (v) conflitDialog.value = true
  },
)

function setTransmission(v) {
  setFieldValue('conditions_contractuelles.transmission_rapport', v)
}

function setValidation(v) {
  setFieldValue('validation_accord', v)
  if (v === true) setFieldValue('refus_commentaire', '')
}

const refusCommentaireModel = computed({
  get: () => values.refus_commentaire || '',
  set: (v) => setFieldValue('refus_commentaire', v),
})

function setConflit(v) {
  setFieldValue('conflit_interet', v)
}

function clearSignaturePoll() {
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

async function refreshSignatureStatusOnce() {
  if (!signatureDemandeId.value) return
  try {
    const { data } = await http.get(`/demandes/${signatureDemandeId.value}`, { skipLoadingBar: true })
    const demande = data?.data || data
    const meta = demande?.wizard_metadata || {}
    const validations = Array.isArray(demande?.validations) ? demande.validations : []
    const clientVal = validations
      .filter((v) => String(v.type_validation) === 'client')
      .sort((a, b) => Number(b?.id || 0) - Number(a?.id || 0))[0]
    const signed = !!clientVal
    if (!signed) return

    signatureStatus.value = 'signed'
    setFieldValue('client_signature_status', 'signed')
    const hasAccord = Object.prototype.hasOwnProperty.call(meta, 'validation_accord')
    setFieldValue('validation_accord', hasAccord ? meta.validation_accord : null)
    setFieldValue('refus_commentaire', String(meta.refus_commentaire || '').trim())
    setFieldValue('commentaire_validation', String(meta.commentaire_validation || '').trim())
    const signaturePath = clientVal.signature_path ? `/storage/${String(clientVal.signature_path).replace(/^\/+/, '')}` : ''
    const signatureUrl = signaturePath ? `${apiRoot}${signaturePath}` : ''
    setFieldValue('client_signature_data', signatureUrl || 'signed:remote')
    setFieldValue('client_signature_preview_url', signatureUrl)
    clearSignaturePoll()
    $q.notify({ type: 'positive', message: 'Signature client reçue et synchronisée.' })
  } catch {
    // poll silencieux
  }
}

function startSignaturePoll() {
  clearSignaturePoll()
  pollTimer = setInterval(() => {
    refreshSignatureStatusOnce()
  }, 5000)
}

async function sendToSignatureTablet() {
  if (typeof sendDemandeToSignature !== 'function') {
    $q.notify({ type: 'negative', message: 'Fonction d’envoi signature indisponible.' })
    return
  }
  if (values.validation_accord !== true && values.validation_accord !== false) {
    $q.notify({ type: 'warning', message: 'Choisissez la décision du client (Accord/Refus) avant l’envoi.' })
    return
  }
  if (values.validation_accord === false && !String(values.refus_commentaire || '').trim()) {
    $q.notify({ type: 'warning', message: 'Le motif de refus est obligatoire.' })
    return
  }
  sendingToSignature.value = true
  try {
    const demandeId = await sendDemandeToSignature()
    if (!demandeId) return
    setFieldValue('signature_demande_id', Number(demandeId))
    setFieldValue('client_signature_status', 'a_signer')
    signatureStatus.value = 'a_signer'
    startSignaturePoll()
    $q.notify({ type: 'positive', message: 'Demande envoyée au compte signature. Faites signer sur la tablette.' })
  } finally {
    sendingToSignature.value = false
  }
}

async function copySignatureLink() {
  if (!signatureLink.value) return
  try {
    await navigator.clipboard.writeText(signatureLink.value)
    $q.notify({ type: 'positive', message: 'Lien de signature copié.' })
  } catch {
    $q.notify({ type: 'warning', message: signatureLink.value })
  }
}

watch(
  () => values.signature_demande_id,
  (id) => {
    if (id) startSignaturePoll()
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  clearSignaturePoll()
})
</script>
