<template>
  <div class="demande-wizard-step">
    <div class="row q-col-gutter-sm">
      <!-- Colonne Gauche : Conditions & Décision -->
      <div class="col-12 col-sm-6 column q-gutter-sm">
        <q-card flat bordered class="q-pa-sm conditions-subcard">
          <div class="row items-center q-gutter-x-sm q-mb-xs">
            <q-icon name="send_and_archive" size="18px" color="primary" />
            <div class="text-subtitle2 text-weight-bold">Transmission du rapport d’inspection</div>
          </div>
          <div class="text-caption text-grey-7 q-mb-xs">Transmettre le rapport d'inspection au client ?</div>
          <q-btn-toggle
            :model-value="values.conditions_contractuelles.transmission_rapport"
            no-caps
            dense
            rounded
            unelevated
            toggle-color="primary"
            color="grey-2"
            text-color="grey-8"
            style="max-width: 180px"
            :options="[
              { label: 'Oui', value: true, icon: 'check' },
              { label: 'Non', value: false, icon: 'close' },
            ]"
            @update:model-value="setTransmission"
          />
        </q-card>

        <q-card flat bordered class="q-pa-sm conditions-subcard">
          <div class="row items-center q-gutter-x-sm q-mb-xs">
            <q-icon name="gavel" size="18px" color="primary" />
            <div class="text-subtitle2 text-weight-bold">Conflit d’intérêt ADV</div>
          </div>
          <div class="text-caption text-grey-7 q-mb-xs">Existe-t-il un conflit d'intérêt pour ce dossier ?</div>
          <q-btn-toggle
            :model-value="values.conflit_interet"
            no-caps
            dense
            rounded
            unelevated
            :toggle-color="values.conflit_interet ? 'negative' : 'positive'"
            color="grey-2"
            text-color="grey-8"
            style="max-width: 240px"
            :options="[
              { label: 'NON (aucun conflit)', value: false, icon: 'verified_user' },
              { label: 'OUI (conflit)', value: true, icon: 'warning' },
            ]"
            @update:model-value="setConflit"
          />
        </q-card>

        <q-card flat bordered class="q-pa-sm conditions-subcard">
          <div class="row items-center q-gutter-x-sm q-mb-xs">
            <q-icon name="how_to_reg" size="18px" color="primary" />
            <div class="text-subtitle2 text-weight-bold">Décision du client</div>
            <q-badge color="grey-6" text-color="white" label="Optionnel" class="q-ml-xs" style="font-size: 0.68rem; padding: 2px 6px; border-radius: 4px;" />
          </div>
          <div class="text-caption text-grey-6 q-mb-xs">
            Si la décision est connue à l'avance — sinon, le client choisira et signera directement sur la tablette.
          </div>
          <div class="row q-gutter-sm q-mb-xs">
            <q-radio
              dense
              :model-value="values.validation_accord"
              :val="true"
              label="Accord"
              @update:model-value="setValidation"
            />
            <q-radio
              dense
              :model-value="values.validation_accord"
              :val="false"
              label="Refus"
              @update:model-value="setValidation"
            />
            <q-btn
              v-if="values.validation_accord !== null && values.validation_accord !== undefined"
              flat
              dense
              size="xs"
              icon="close"
              color="grey-6"
              class="q-ml-xs"
              @click="setValidation(null)"
            >
              <q-tooltip>Effacer la décision pré-enregistrée</q-tooltip>
            </q-btn>
          </div>
          <q-input
            v-if="values.validation_accord === false"
            v-model="refusCommentaireModel"
            outlined
            dense
            type="textarea"
            autogrow
            :rows="2"
            label="Motif de refus *"
            class="q-mt-xs"
            @blur="setFieldValue('refus_commentaire', values.refus_commentaire ? values.refus_commentaire.trim().toUpperCase() : '')"
          />
        </q-card>
      </div>

      <!-- Colonne Droite : Signature tablette & Confidentialité -->
      <div class="col-12 col-sm-6 column q-gutter-sm">
        <q-card flat bordered class="q-pa-sm demande-wizard-subcard full-height">
          <div class="row items-center q-gutter-x-sm q-mb-xs">
            <q-icon name="tablet_mac" size="18px" color="primary" />
            <div class="text-subtitle2 text-weight-bold">Signature sur tablette séparée</div>
          </div>
          <div class="text-caption text-grey-7 q-mb-sm">
            Envoyez la demande à <strong>signature@amh.ma</strong> pour signature client sur tablette dédiée.
          </div>

          <div class="row items-center q-gutter-sm q-mb-sm">
            <q-btn
              color="primary"
              unelevated
              size="md"
              no-caps
              icon="send"
              class="q-px-md text-weight-bold"
              style="border-radius: 8px; min-height: 40px;"
              :loading="sendingToSignature"
              label="Envoyer à la tablette"
              @click="sendToSignatureTablet"
            />
            <q-btn
              v-if="signatureLink"
              outline
              size="md"
              no-caps
              color="primary"
              icon="content_copy"
              label="Copier lien"
              class="q-px-sm"
              style="border-radius: 8px; min-height: 40px;"
              @click="copySignatureLink"
            />
          </div>

          <div v-if="signatureDemandeId" class="text-caption text-grey-7 q-mb-xs">
            Demande liée : <strong>#{{ signatureDemandeId }}</strong>
          </div>
          <q-banner v-if="signatureStatus === 'signed'" rounded dense class="bg-green-1 text-positive q-mb-sm">
            Signature client reçue et injectée à l’étape 7.
          </q-banner>
          <q-banner v-else-if="signatureDemandeId" rounded dense class="bg-orange-1 text-warning q-mb-sm">
            En attente de signature sur la tablette…
          </q-banner>

          <q-banner dense rounded class="bg-blue-1 text-primary text-caption q-mt-auto">
            <template #avatar>
              <q-icon name="security" color="primary" size="18px" />
            </template>
            Impartialité et confidentialité : les règles internes AMH s’appliquent à l’ensemble du dossier.
          </q-banner>
        </q-card>
      </div>
    </div>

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
  /* La décision (validation_accord) est OPTIONNELLE avant l'envoi à la tablette.
     Si elle est null, c'est le client qui choisira et signera directement sur la tablette.
     Si elle est false (refus), le motif est obligatoire. */
  if (values.validation_accord === false && !String(values.refus_commentaire || '').trim()) {
    $q.notify({ type: 'warning', message: 'Le motif de refus est obligatoire si la décision est pré-enregistrée comme Refus.' })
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

<style scoped>
.conditions-subcard {
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--bg-secondary);
}
</style>
