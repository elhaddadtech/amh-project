<template>
  <div class="espace-signature-page">
    <div class="espace-signature-shell">
      <header class="espace-signature-header">
        <span class="espace-signature-header__title">Espace signature client</span>
      </header>

      <q-card flat bordered class="espace-signature-card">
        <q-banner v-if="errorMessage" rounded class="espace-signature-error-banner q-mb-md">
          {{ errorMessage }}
        </q-banner>

        <div v-if="loading && !demande" class="flex flex-center q-py-xl">
          <q-spinner color="primary" size="48px" />
        </div>

        <template v-else-if="demande">
          <q-expansion-item
            v-model="infoExpanded"
            class="espace-signature-accordion rounded-borders espace-signature-stack-gap"
            header-class="espace-signature-accordion__header"
            expand-icon-class="espace-signature-accordion__toggle-icon"
            dense-toggle
            switch-toggle-side
          >
            <template #header>
              <q-item-section avatar top>
                <q-icon name="article" color="primary" size="sm" />
              </q-item-section>
              <q-item-section>
                <q-item-label class="text-body2 text-weight-medium" lines="2">
                  {{ collapsibleHeaderTitle }}
                </q-item-label>
              </q-item-section>
              <q-item-section side class="no-wrap">
                <q-btn
                  flat
                  dense
                  round
                  icon="info_outline"
                  color="grey-7"
                  aria-label="Aide"
                  @click.stop
                >
                  <q-tooltip anchor="bottom middle" self="top middle" class="bg-grey-9 text-body2" :offset="[0, 8]">
                    Compte signature@amh.ma : ouvrez ce panneau pour lire l’ordre de service, puis choisissez Accepter ou Refuser
                    et signez.
                  </q-tooltip>
                </q-btn>
              </q-item-section>
            </template>

            <q-card flat class="espace-signature-accordion__body q-pa-md q-pt-none">
              <p class="text-caption text-grey-7 q-mb-sm q-mt-none">
                Document officiel (EN-VER-02) — à consulter avant votre choix et votre signature.
              </p>
              <div class="espace-signature-ods-scroll">
                <OrdreService
                  v-if="infoExpanded && currentDemandeId"
                  :demande-id="Number(currentDemandeId)"
                  hide-toolbar
                />
              </div>
            </q-card>
          </q-expansion-item>

          <div class="row q-col-gutter-sm espace-signature-actions espace-signature-stack-gap">
            <div class="col-12 col-sm-6">
              <q-btn
                no-caps
                unelevated
                class="full-width espace-signature-choice-btn"
                :class="{ 'espace-signature-choice-btn--active': validationAccord === true }"
                color="positive"
                icon="check_circle_outline"
                label="Accepter"
                :outline="validationAccord !== true"
                :disable="decisionLocked"
                @click="setAccord(true)"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-btn
                no-caps
                unelevated
                class="full-width espace-signature-choice-btn"
                :class="{ 'espace-signature-choice-btn--active': validationAccord === false }"
                color="negative"
                icon="cancel_outline"
                label="Refuser"
                :outline="validationAccord !== false"
                :disable="decisionLocked"
                @click="setAccord(false)"
              />
            </div>
          </div>
          <div v-if="decisionLocked" class="text-caption text-grey q-mb-md text-center">
            Décision pré-enregistrée par ADV/Admin. Vous ne pouvez que signer.
          </div>

          <q-slide-transition>
            <div v-if="validationAccord === false" class="q-mb-md">
              <div class="text-subtitle2 q-mb-xs">
                <q-icon name="edit_note" size="sm" class="q-mr-xs" />
                Motif de refus
              </div>
              <q-input
                v-model="refusCommentaire"
                outlined
                autogrow
                type="textarea"
                placeholder="Précisez le motif (facultatif ici — complété par ADV/Admin si besoin)"
                class="espace-signature-input"
                :readonly="decisionLocked"
              />
            </div>
          </q-slide-transition>

          <div class="espace-signature-stack-gap">
            <div class="text-subtitle2 q-mb-xs">
              <q-icon name="chat_bubble_outline" size="sm" class="q-mr-xs" />
              Commentaire (facultatif)
            </div>
            <q-input
              v-model="commentaireValidation"
              outlined
              autogrow
              type="textarea"
              placeholder="Remarques éventuelles"
              class="espace-signature-input"
              :readonly="decisionLocked"
            />
          </div>

          <q-card flat bordered class="espace-signature-pad-card">
            <div
              class="text-subtitle1 text-weight-medium text-center q-mb-md espace-signature-pad-title row items-center justify-center flex-wrap q-gutter-sm"
            >
              <q-icon name="draw" size="sm" color="primary" class="espace-signature-pad-title-icon" aria-hidden="true" />
              <span>Signature du client</span>
            </div>
            <div class="flex flex-center espace-signature-canvas-wrap">
              <SignaturePad
                ref="signaturePadRef"
                v-model="signatureData"
                :width="signatureCanvasW"
                :height="signatureCanvasH"
                hide-actions
              />
            </div>
            <div class="row justify-center items-center q-col-gutter-md q-mt-lg espace-signature-pad-actions">
              <div class="col-auto">
                <q-btn
                  outline
                  no-caps
                  color="grey-8"
                  icon="delete_outline"
                  label="Effacer"
                  class="espace-signature-pad-footer-btn"
                  @click="clearSignaturePad"
                />
              </div>
              <div class="col-auto">
                <q-btn
                  no-caps
                  unelevated
                  color="primary"
                  icon="task_alt"
                  label="Valider"
                  class="espace-signature-pad-footer-btn"
                  :loading="saving"
                  @click="submitSignature"
                />
              </div>
            </div>
          </q-card>
        </template>

        <template v-else>
          <q-banner rounded class="espace-signature-wait-banner q-mb-lg">
            {{ errorMessage || 'En attente d’une nouvelle demande à signer…' }}
          </q-banner>
          <div class="text-caption espace-signature-wait-hint q-mb-md text-center">
            La demande apparaît automatiquement lorsque ADV/Admin l’envoie vers ce poste.
          </div>
        </template>
      </q-card>
    </div>
  </div>
</template>

<script setup>
import { computed, onActivated, onBeforeUnmount, onDeactivated, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import http from '../api/http'
import SignaturePad from '../components/ui/SignaturePad.vue'
import OrdreService from '../components/demande/OrdreService.vue'

const router = useRouter()
const $q = useQuasar()

const loading = ref(false)
const saving = ref(false)
const errorMessage = ref('')
const demande = ref(null)
const currentDemandeId = ref(null)
const validationAccord = ref(null)
const refusCommentaire = ref('')
const commentaireValidation = ref('')
const signatureData = ref('')
const signaturePadRef = ref(null)
const existingDecision = ref(null)
const infoExpanded = ref(false)

const decisionLocked = computed(() => existingDecision.value !== null)

/** Thème Quasar avant entrée sur cette page — restauré à la sortie (keep-alive). */
let savedThemeBeforeSignature = null
let mediaQuery = null

function applySystemPreferredDark() {
  if (typeof window === 'undefined' || !mediaQuery) return
  $q.dark.set(mediaQuery.matches)
}

function onPreferredColorSchemeChange() {
  applySystemPreferredDark()
}

function enterSignatureTheme() {
  if (savedThemeBeforeSignature === null) {
    savedThemeBeforeSignature = $q.dark.isActive
  }
  applySystemPreferredDark()
}

function leaveSignatureTheme() {
  if (savedThemeBeforeSignature !== null) {
    $q.dark.set(savedThemeBeforeSignature)
    savedThemeBeforeSignature = null
  }
}

/** Hauteur zone de dessin : confort desktop (stylet / souris), compact sur petit écran */
const SIGNATURE_CANVAS_H_MOBILE = 220
const SIGNATURE_CANVAS_H_DESKTOP = 280
/** Largeur ≤ cette valeur → hauteur mobile (évite défilement excessif) */
const SIGNATURE_MOBILE_BREAKPOINT_PX = 600

function canvasHeightForViewportWidth(w) {
  if (w <= SIGNATURE_MOBILE_BREAKPOINT_PX) return SIGNATURE_CANVAS_H_MOBILE
  return SIGNATURE_CANVAS_H_DESKTOP
}

const signatureCanvasH = ref(
  typeof window !== 'undefined'
    ? canvasHeightForViewportWidth(window.innerWidth)
    : SIGNATURE_CANVAS_H_DESKTOP,
)
const signatureCanvasW = ref(
  typeof window !== 'undefined' ? Math.min(720, Math.max(260, window.innerWidth - 32)) : 420,
)

let idleRefreshTimer = null

const typeDemandeLibelle = computed(
  () =>
    demande.value?.type_demande?.libelle ||
    demande.value?.type_demande?.code ||
    '—',
)

const clientNomAvecSuffixe = computed(() => {
  const n = String(demande.value?.client?.nom || '').trim()
  return n ? `${n} (client)` : '— (client)'
})

const collapsibleHeaderTitle = computed(() => {
  const num = demande.value?.numero_demande || '—'
  return `Ordre de service — demande ${num} · ${clientNomAvecSuffixe.value} (${typeDemandeLibelle.value})`
})

function updateCanvasSize() {
  if (typeof window === 'undefined') return
  const pad = 20
  const vw = window.innerWidth
  signatureCanvasW.value = Math.min(720, Math.max(260, vw - pad))
  signatureCanvasH.value = canvasHeightForViewportWidth(vw)
}

function setAccord(v) {
  if (decisionLocked.value) return
  validationAccord.value = v
}

function clearSignaturePad() {
  signaturePadRef.value?.clear?.()
  signatureData.value = ''
}

function clearSignatureScreen(message = '') {
  demande.value = null
  currentDemandeId.value = null
  validationAccord.value = null
  refusCommentaire.value = ''
  commentaireValidation.value = ''
  signatureData.value = ''
  existingDecision.value = null
  signaturePadRef.value?.clear?.()
  errorMessage.value = message
  router.replace({ path: '/espace-signature', query: {} })
}

function stopIdleAutoRefresh() {
  if (idleRefreshTimer) {
    clearInterval(idleRefreshTimer)
    idleRefreshTimer = null
  }
}

function startIdleAutoRefresh() {
  if (idleRefreshTimer) return
  idleRefreshTimer = setInterval(async () => {
    try {
      const autoId = await resolveAutoDemandeId()
      if (!autoId) {
        if (demande.value || currentDemandeId.value) {
          clearSignatureScreen('En attente d’une nouvelle demande à signer...')
        }
        return
      }
      if (String(currentDemandeId.value || '') === String(autoId) && demande.value) return
      currentDemandeId.value = autoId
      await loadDemande()
    } catch {
      // silencieux
    }
  }, 7000)
}

async function loadDemande() {
  const id = String(currentDemandeId.value || '').trim()
  if (!id) {
    clearSignatureScreen('Aucune demande en attente de signature pour le moment.')
    startIdleAutoRefresh()
    return
  }
  demande.value = null
  validationAccord.value = null
  refusCommentaire.value = ''
  commentaireValidation.value = ''
  signatureData.value = ''
  existingDecision.value = null
  loading.value = true
  errorMessage.value = ''
  try {
    const { data } = await http.get(`/public-signature/demandes/${id}`)
    demande.value = data?.demande || null
    const accord = demande.value?.validation_client?.accord
    if (accord !== null && accord !== undefined) {
      existingDecision.value = accord
      validationAccord.value = accord
      refusCommentaire.value = demande.value?.validation_client?.refus_commentaire || ''
    } else {
      existingDecision.value = null
      validationAccord.value = null
      refusCommentaire.value = demande.value?.validation_client?.refus_commentaire || ''
    }
    commentaireValidation.value = demande.value?.validation_client?.commentaire || ''
    signatureData.value = ''
    router.replace({ path: '/espace-signature' })
    stopIdleAutoRefresh()
  } catch (e) {
    errorMessage.value = e?.response?.data?.message || 'Impossible de charger la demande.'
    demande.value = null
    startIdleAutoRefresh()
  } finally {
    loading.value = false
  }
}

async function resolveAutoDemandeId() {
  const { data } = await http.get('/public-signature/me', { skipLoadingBar: true })
  const pendingId = String(data?.pending_demande_id || '').trim()
  return pendingId || ''
}

async function submitSignature() {
  const id = String(currentDemandeId.value || '').trim()
  if (!id || !demande.value) return
  if (!signatureData.value || !String(signatureData.value).startsWith('data:image/')) {
    $q.notify({ type: 'warning', message: 'La signature est obligatoire.' })
    return
  }
  if (validationAccord.value !== true && validationAccord.value !== false) {
    $q.notify({ type: 'warning', message: 'Choisissez Accepter ou Refuser avant de valider.' })
    return
  }
  saving.value = true
  try {
    await http.post(`/public-signature/demandes/${id}`, {
      validation_accord: !!validationAccord.value,
      refus_commentaire: validationAccord.value ? '' : refusCommentaire.value,
      commentaire_validation: commentaireValidation.value || '',
      signature_data: signatureData.value,
    })
    $q.notify({ type: 'positive', message: 'Signature enregistrée avec succès.' })
    clearSignatureScreen('Signature enregistrée. En attente d’une nouvelle demande...')
    const nextPendingId = await resolveAutoDemandeId()
    if (nextPendingId) {
      currentDemandeId.value = nextPendingId
      await loadDemande()
    } else {
      startIdleAutoRefresh()
    }
  } catch (e) {
    $q.notify({ type: 'negative', message: e?.response?.data?.message || 'Impossible d’enregistrer la signature.' })
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  if (typeof window !== 'undefined') {
    mediaQuery = window.matchMedia('(prefers-color-scheme: dark)')
    mediaQuery.addEventListener('change', onPreferredColorSchemeChange)
  }
  enterSignatureTheme()
  updateCanvasSize()
  window.addEventListener('resize', updateCanvasSize)
  ;(async () => {
    try {
      const autoId = await resolveAutoDemandeId()
      if (autoId) {
        currentDemandeId.value = autoId
        await loadDemande()
      } else {
        clearSignatureScreen('Aucune demande en attente de signature pour le moment.')
        startIdleAutoRefresh()
      }
    } catch (e) {
      errorMessage.value = e?.response?.data?.message || 'Impossible de récupérer la demande en attente.'
    }
  })()
})

onActivated(() => {
  enterSignatureTheme()
  startIdleAutoRefresh()
})

onDeactivated(() => {
  leaveSignatureTheme()
  stopIdleAutoRefresh()
})

onBeforeUnmount(() => {
  leaveSignatureTheme()
  stopIdleAutoRefresh()
  if (mediaQuery) {
    mediaQuery.removeEventListener('change', onPreferredColorSchemeChange)
    mediaQuery = null
  }
  window.removeEventListener('resize', updateCanvasSize)
})
</script>

<style scoped>
/* Pleine hauteur visible : pas de « trou » blanc sous le contenu ; scroll uniquement si nécessaire */
.espace-signature-page {
  width: 100%;
  max-width: 100vw;
  overflow-x: hidden;
  box-sizing: border-box;
  min-height: calc(100vh - 50px);
  min-height: calc(100dvh - 50px);
  display: flex;
  flex-direction: column;
  align-items: stretch;
  justify-content: flex-start;
  padding: clamp(8px, 2.4vw, 18px);
  padding-bottom: max(12px, env(safe-area-inset-bottom, 0px));
  background: linear-gradient(
    180deg,
    var(--bg-main) 0%,
    var(--bg-hover) 52%,
    var(--bg-main) 100%
  );
  color: var(--text-primary);
}

.espace-signature-shell {
  width: 100%;
  max-width: min(720px, 100%);
  margin: 0 auto;
  flex: 1 1 auto;
  display: flex;
  flex-direction: column;
  min-height: 0;
}

.espace-signature-stack-gap {
  margin-bottom: clamp(12px, 2.8vw, 18px);
}

.espace-signature-header {
  text-align: center;
  padding: clamp(8px, 2vw, 14px) clamp(4px, 2vw, 12px) clamp(10px, 2.5vw, 18px);
  letter-spacing: 0.12em;
  font-size: clamp(0.62rem, 1.8vw, 0.72rem);
  font-weight: 700;
  text-transform: uppercase;
  color: var(--text-secondary);
}

.espace-signature-header__title {
  display: inline-block;
  padding-bottom: 4px;
  border-bottom: 2px solid var(--border);
}

.espace-signature-card {
  border-radius: clamp(12px, 3vw, 16px);
  padding: clamp(14px, 3.5vw, 22px) clamp(12px, 3vw, 18px) clamp(16px, 4vw, 26px);
  background: var(--bg-secondary);
  border-color: var(--border);
  box-shadow: 0 6px 28px rgba(15, 23, 42, 0.07);
}

.body--dark .espace-signature-card {
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.35);
}

.espace-signature-accordion {
  border: 1px solid var(--border);
  background: var(--bg-secondary);
}

:deep(.espace-signature-accordion__header) {
  padding-top: 10px;
  padding-bottom: 10px;
  min-height: 48px;
}

:deep(.espace-signature-accordion__toggle-icon) {
  color: var(--text-secondary);
}

.espace-signature-accordion__body {
  border-top: 1px solid var(--border);
}

.espace-signature-ods-scroll {
  max-height: min(72vh, 620px);
  overflow: auto;
  border-radius: 10px;
  background: var(--bg-main);
  padding: 10px;
  border: 1px solid var(--border);
}

.espace-signature-ods-scroll :deep(.ordre-service-root) {
  max-width: 100%;
}

.espace-signature-choice-btn {
  min-height: clamp(46px, 12vw, 52px);
  font-size: clamp(0.92rem, 2.6vw, 1.02rem);
  border-radius: 12px;
}

.espace-signature-choice-btn--active {
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.14);
}

.body--dark .espace-signature-choice-btn--active {
  box-shadow: 0 4px 18px rgba(0, 0, 0, 0.38);
}

.espace-signature-input :deep(.q-field__control) {
  border-radius: 12px;
}

.espace-signature-pad-card {
  border-radius: clamp(12px, 3vw, 16px);
  padding: clamp(14px, 3.5vw, 22px) clamp(12px, 3vw, 18px) clamp(16px, 4vw, 24px);
  background: linear-gradient(180deg, var(--bg-secondary) 0%, var(--bg-hover) 100%);
  border-color: var(--border);
}

.espace-signature-pad-title {
  color: var(--text-primary);
}

.espace-signature-pad-title-icon {
  flex-shrink: 0;
}

.espace-signature-canvas-wrap {
  width: 100%;
}

.espace-signature-canvas-wrap :deep(.signature-canvas) {
  display: block;
  max-width: 100%;
  height: auto;
}

.espace-signature-pad-actions {
  flex-wrap: wrap;
  gap: clamp(10px, 3vw, 16px);
}

.espace-signature-pad-footer-btn {
  min-width: min(168px, 46vw);
  min-height: clamp(52px, 14vw, 56px);
  padding: clamp(12px, 3.5vw, 16px) clamp(22px, 6vw, 36px);
  font-size: clamp(0.95rem, 2.8vw, 1.05rem);
  border-radius: 14px;
}

.espace-signature-error-banner {
  background: var(--status-error-soft, #fee2e2);
  color: var(--status-error, #b91c1c);
}

.body--dark .espace-signature-error-banner {
  background: rgba(127, 29, 29, 0.42);
  color: #fecaca;
}

.espace-signature-wait-banner {
  background: var(--bg-hover);
  color: var(--text-primary);
}

.body--dark .espace-signature-wait-banner {
  background: rgba(30, 41, 59, 0.92);
  color: var(--text-primary);
}

.espace-signature-wait-hint {
  color: var(--text-secondary);
}
</style>
