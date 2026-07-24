<template>
  <div class="q-pa-md public-signature-page">
    <q-card flat bordered class="q-pa-md" style="max-width: 920px; margin: 0 auto">
      <div class="text-h6 q-mb-xs">Signature client de la demande</div>
      <div class="text-caption text-grey-7 q-mb-md">Validation client (acceptation / refus) avec signature.</div>

      <q-banner v-if="loading" rounded class="bg-grey-2 text-dark q-mb-md">
        Chargement en cours...
      </q-banner>

      <q-banner v-else-if="errorMessage" rounded class="bg-red-1 text-negative q-mb-md">
        {{ errorMessage }}
      </q-banner>

      <template v-else-if="demande">
        <q-expansion-item
          v-model="odsExpanded"
          class="rounded-borders q-mb-md"
          dense-toggle
          switch-toggle-side
          header-class="bg-grey-2"
        >
          <template #header>
            <q-item-section avatar>
              <q-icon name="article" color="primary" />
            </q-item-section>
            <q-item-section>
              <q-item-label class="text-weight-medium">Ordre de service (EN-VER-02)</q-item-label>
              <q-item-label caption>À lire avant d’accepter ou de refuser</q-item-label>
            </q-item-section>
          </template>
          <div class="q-pa-sm public-sig-ods-scroll">
            <OrdreService v-if="odsExpanded && route.params.id" :demande-id="Number(route.params.id)" hide-toolbar />
          </div>
        </q-expansion-item>

        <div class="row q-gutter-md q-mb-md">
          <q-radio :model-value="validationAccord" :val="true" label="Accepter la réalisation" @update:model-value="setAccord(true)" />
          <q-radio :model-value="validationAccord" :val="false" label="Refuser la réalisation" @update:model-value="setAccord(false)" />
        </div>

        <q-input
          v-if="validationAccord === false"
          v-model="refusCommentaire"
          outlined
          dense
          autogrow
          type="textarea"
          label="Motif de refus (facultatif — obligatoire pour ADV/Admin si vide)"
          class="q-mb-md"
        />

        <q-input
          v-model="commentaireValidation"
          outlined
          dense
          autogrow
          type="textarea"
          label="Commentaire (facultatif)"
          class="q-mb-md"
        />

        <div class="text-subtitle2 q-mb-xs">Signature du client *</div>
        <SignaturePad v-model="signatureData" :width="signatureCanvasW" />

        <div class="row q-gutter-sm q-mt-md">
          <q-btn color="primary" :loading="saving" label="Enregistrer la signature" @click="submitSignature" />
        </div>
      </template>
    </q-card>
  </div>
</template>

<script setup>
import axios from 'axios'
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useQuasar } from 'quasar'
import SignaturePad from '../components/ui/SignaturePad.vue'
import OrdreService from '../components/demande/OrdreService.vue'

const AMH_TOKEN_KEY = 'amh_token'

const route = useRoute()
const $q = useQuasar()

const loading = ref(true)
const saving = ref(false)
const errorMessage = ref('')
const demande = ref(null)
const apiToken = ref('')

const validationAccord = ref(null)
const refusCommentaire = ref('')
const commentaireValidation = ref('')
const signatureData = ref('')
const signatureCanvasW = ref(typeof window !== 'undefined' ? Math.min(620, Math.max(280, window.innerWidth - 96)) : 420)
const odsExpanded = ref(false)

const apiBase = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api'
const client = axios.create({
  baseURL: apiBase,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

function setAccord(v) {
  validationAccord.value = v
}

async function ensureSignatureSession() {
  if (apiToken.value) {
    localStorage.setItem(AMH_TOKEN_KEY, apiToken.value)
    return
  }
  const { data } = await client.post('/login', {
    email: 'signature@amh.ma',
    password: 'password',
  })
  apiToken.value = data?.token || ''
  if (!apiToken.value) throw new Error('Session signature indisponible.')
  localStorage.setItem(AMH_TOKEN_KEY, apiToken.value)
}

async function loadDemande() {
  const id = route.params.id
  if (!id) throw new Error('Identifiant de demande manquant.')
  await ensureSignatureSession()
  const { data } = await client.get(`/public-signature/demandes/${id}`, {
    headers: { Authorization: `Bearer ${apiToken.value}` },
  })
  demande.value = data?.demande || null
  const accord = demande.value?.validation_client?.accord
  validationAccord.value = accord === null || accord === undefined ? null : !!accord
  refusCommentaire.value = demande.value?.validation_client?.refus_commentaire || ''
}

async function submitSignature() {
  const id = route.params.id
  if (!id || !demande.value) return
  if (!signatureData.value || !String(signatureData.value).startsWith('data:image/')) {
    $q.notify({ type: 'warning', message: 'La signature est obligatoire.' })
    return
  }
  if (validationAccord.value !== true && validationAccord.value !== false) {
    $q.notify({ type: 'warning', message: 'Choisissez Accord ou Refus avant de signer.' })
    return
  }
  saving.value = true
  try {
    await ensureSignatureSession()
    await client.post(
      `/public-signature/demandes/${id}`,
      {
        validation_accord: !!validationAccord.value,
        refus_commentaire: validationAccord.value ? '' : refusCommentaire.value,
        commentaire_validation: commentaireValidation.value || '',
        signature_data: signatureData.value,
      },
      { headers: { Authorization: `Bearer ${apiToken.value}` } },
    )
    $q.notify({ type: 'positive', message: 'Signature enregistrée avec succès.' })
    await loadDemande()
  } catch (e) {
    $q.notify({ type: 'negative', message: e?.response?.data?.message || 'Impossible d’enregistrer la signature.' })
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    await loadDemande()
  } catch (e) {
    errorMessage.value = e?.response?.data?.message || e?.message || 'Accès impossible à la signature.'
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.public-sig-ods-scroll {
  max-height: min(72vh, 620px);
  overflow: auto;
  border-radius: 8px;
  background: rgba(0, 0, 0, 0.02);
}

.public-sig-ods-scroll :deep(.ordre-service-root) {
  max-width: 100%;
}
</style>
