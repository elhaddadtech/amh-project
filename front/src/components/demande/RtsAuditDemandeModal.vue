<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    maximized
    transition-show="fade"
    transition-hide="fade"
    @update:model-value="onDialogUpdate"
  >
    <q-card class="column no-wrap rts-audit-demande-modal">
      <q-toolbar class="rts-audit-demande-modal__toolbar">
        <q-icon name="verified_user" size="26px" class="q-mr-sm text-primary" />
        <q-toolbar-title class="ellipsis">
          {{ demande?.numero_demande || 'Audit RTC / S-RTC' }}
        </q-toolbar-title>
        <q-btn flat round dense icon="close" aria-label="Fermer" @click="close" />
      </q-toolbar>
      <q-separator />

      <div v-if="loading" class="col flex flex-center q-pa-xl">
        <q-spinner color="primary" size="48px" />
      </div>

      <q-card-section v-else-if="demande" class="col scroll q-pa-md">
        <template v-if="canReleaseAssignment">
          <div class="text-caption rts-audit-demande-modal__muted q-mb-sm text-weight-medium">Actions</div>

          <q-card flat bordered class="rts-audit-demande-modal__action-card q-mb-md">
            <q-card-section class="q-pb-sm">
              <div class="text-subtitle2 row items-center no-wrap q-gutter-sm">
                <q-icon name="rule" color="primary" />
                Traiter la demande
              </div>
              <p class="text-body2 rts-audit-demande-modal__muted q-mb-none q-mt-xs">
                Ouvrez le parcours d’audit en 6 étapes pour valider ou refuser la demande.
              </p>
            </q-card-section>
            <q-separator />
            <q-card-actions align="stretch" class="q-pa-md">
              <q-btn
                unelevated
                color="primary"
                icon="rule"
                label="Traiter la demande"
                no-caps
                dense
                class="full-width rts-audit-demande-modal__action-btn"
                @click="panelRef?.openAuditAtStep?.(1)"
              />
            </q-card-actions>
          </q-card>

          <q-card flat bordered class="rts-audit-demande-modal__action-card rts-audit-demande-modal__action-card--release q-mb-md">
            <q-card-section class="q-pb-sm">
              <div class="text-subtitle2 row items-center no-wrap q-gutter-sm">
                <q-icon name="assignment_return" color="warning" />
                Renoncer à cette demande
              </div>
              <p class="text-body2 rts-audit-demande-modal__muted q-mb-none q-mt-xs">
                La demande reste en attente de validation RTC. L’ADV / l’administrateur est informé pour la
                réaffecter à un autre RTC / S-RTC.
              </p>
            </q-card-section>
            <q-separator />
            <q-card-actions align="stretch" class="q-pa-md">
              <q-btn
                outline
                color="negative"
                icon="assignment_return"
                label="Libérer la demande"
                no-caps
                dense
                class="full-width rts-audit-demande-modal__action-btn"
                @click="releaseDialogOpen = true"
              />
            </q-card-actions>
          </q-card>
        </template>
        <q-banner
          v-if="showRevalidationHint"
          rounded
          class="q-mb-md rts-audit-demande-modal__hint"
        >
          Revalidation autorisée après correction des données.
        </q-banner>
        <RtsReviewPanel
          ref="panelRef"
          :demande="demande"
          :can-validate="canValidateRts"
          @validations-patch="onValidationsPatch"
          @demande-statut-patch="onDemandeStatutPatch"
          @intervention-patch="onInterventionPatch"
        />
        <q-separator class="q-my-md" />
        <DemandeChatPanel v-if="demande?.id && !isDemandeRefusClient(demande)" :demande-id="Number(demande.id)" />
      </q-card-section>

      <q-card-section v-else class="col flex flex-center text-caption text-grey-7">
        Impossible de charger la demande.
      </q-card-section>
    </q-card>
  </q-dialog>

  <q-dialog v-model="releaseDialogOpen" persistent>
    <q-card style="min-width: 320px; max-width: 480px">
      <q-card-section class="text-h6">Libérer la demande</q-card-section>
      <q-card-section class="q-pt-none text-body2 text-grey-8">
        Votre affectation sera annulée. La demande reste en attente de validation RTC.
        L'ADV / l'administrateur est informé pour la réaffecter à un autre RTC / S-RTC.
      </q-card-section>
      <q-card-section>
        <q-input v-model="releaseMotif" type="textarea" outlined dense label="Motif (optionnel)" autogrow />
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat label="Annuler" @click="releaseDialogOpen = false" :disable="releaseSubmitting" />
        <q-btn color="negative" label="Confirmer" :loading="releaseSubmitting" @click="submitReleaseAssignment" />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, computed, watch, defineAsyncComponent } from 'vue'
import { useDemandeStore } from '../../stores/demande'
import { getCachedDemandeDetail } from '../../utils/demandeDetailCache'
import { useAuthStore } from '../../stores/auth'
import { useNotificationStore } from '../../stores/notification'
import RtsReviewPanel from './RtsReviewPanel.vue'
import http from '../../api/http'
import { RTS_REVIEW_STEPS, getRtsStepValidationMap } from '../../utils/rtsStepReview'
import { isDemandeRefusClient } from '../../utils/demandeListDisplay'
import { invalidateDemandeReportDataCacheByDemandeId } from '../../utils/demandeReportDataCache'

const DemandeChatPanel = defineAsyncComponent(() => import('./DemandeChatPanel.vue'))

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  demandeId: { type: [Number, String], default: null },
})

const emit = defineEmits(['update:modelValue', 'updated'])

const demandeStore = useDemandeStore()
const authStore = useAuthStore()
const notify = useNotificationStore()

const loading = ref(false)
const demande = ref(null)
const panelRef = ref(null)
const releaseDialogOpen = ref(false)
const releaseMotif = ref('')
const releaseSubmitting = ref(false)

const canReleaseAssignment = computed(() => {
  if (!demande.value || !authStore.hasRole(['rts', 'sous_rts'])) return false
  if (String(demande.value.statut || '') !== 'en_attente_validation_rts') return false
  const aid = demande.value.assigned_user?.id ?? demande.value.assigned_to
  return Number(aid) === Number(authStore.user?.id)
})

const canValidateRts = computed(
  () => {
    if (!demande.value || !authStore.hasRole(['admin', 'rts', 'sous_rts'])) return false
    if (demande.value.statut === 'en_attente_validation_rts') return true
    const validations = Array.isArray(demande.value.validations) ? demande.value.validations : []
    // Autorise la revalidation d'un audit déjà engagé (ex: NOK -> OK après correction des données).
    return validations.some((v) => String(v?.type_validation || '').startsWith('rts_step_'))
  },
)
const showRevalidationHint = computed(() => {
  if (!demande.value || !canValidateRts.value) return false
  if (demande.value.statut === 'en_attente_validation_rts') return false
  const byStep = getRtsStepValidationMap(demande.value.validations)
  return RTS_REVIEW_STEPS.some((step) => byStep[step.id]?.decision === 'nok')
})

function close() {
  emit('update:modelValue', false)
}

function onDialogUpdate(open) {
  emit('update:modelValue', open)
  if (!open) {
    demande.value = null
    releaseDialogOpen.value = false
    releaseMotif.value = ''
  }
}

async function submitReleaseAssignment() {
  if (!demande.value?.id || releaseSubmitting.value) return
  releaseSubmitting.value = true
  try {
    const body = {}
    const m = String(releaseMotif.value || '').trim()
    if (m) body.motif = m
    await http.post(`/demandes/${demande.value.id}/annuler-affectation-rtc`, body)
    notify.success('Affectation annulée. La demande est libre pour réaffectation ADV.')
    releaseDialogOpen.value = false
    releaseMotif.value = ''
    emit('updated')
    close()
  } catch (e) {
    notify.error(e?.response?.data?.message || "Impossible d'annuler l'affectation.")
  } finally {
    releaseSubmitting.value = false
  }
}

async function loadDetail() {
  const id = props.demandeId
  if (id == null || id === '') {
    demande.value = null
    return
  }
  const cached = getCachedDemandeDetail(id)
  const fromStore =
    !cached && demandeStore.current && String(demandeStore.current?.id) === String(id)
      ? demandeStore.current
      : null
  const fromList =
    !cached && !fromStore
      ? (demandeStore.list || []).find((r) => String(r?.id) === String(id)) || null
      : null
  const seed = cached || fromStore || fromList
  if (seed) {
    demande.value = seed
    loading.value = false
  } else {
    loading.value = true
    demande.value = null
  }
  try {
    demande.value = await demandeStore.fetchOne(id)
    if (demande.value) {
      // cache update not required; fetchOne updates store
    }
  } catch (e) {
    if (seed) {
      // keep seed, warn
    } else {
      notify.error(e?.response?.data?.message || 'Impossible de charger la demande.')
      close()
    }
  } finally {
    loading.value = false
  }
}

function onValidationsPatch(validation) {
  if (!demande.value || !validation) return
  if (!Array.isArray(demande.value.validations)) demande.value.validations = []
  demande.value.validations.push(validation)
  const cur = demandeStore.current
  if (cur && String(cur.id) === String(demande.value.id)) {
    if (!Array.isArray(cur.validations)) cur.validations = []
    cur.validations.push(validation)
  }
  emit('updated')
}

function onDemandeStatutPatch({ statut }) {
  if (!statut || !demande.value) return
  if (statut === 'validee') {
    invalidateDemandeReportDataCacheByDemandeId(demande.value.id)
  }
  demande.value.statut = statut
  const cur = demandeStore.current
  if (cur && String(cur.id) === String(demande.value.id)) {
    cur.statut = statut
  }
  emit('updated')
}

function onInterventionPatch(payload) {
  const iv = payload?.data ?? payload
  if (!iv?.id || !demande.value) return
  invalidateDemandeReportDataCacheByDemandeId(demande.value.id)
  const interventions = demande.value.interventions
  if (!Array.isArray(interventions)) return
  const idx = interventions.findIndex((x) => String(x?.id) === String(iv.id))
  if (idx < 0) return
  const prev = interventions[idx]
  interventions[idx] = {
    ...prev,
    ...iv,
    reponses_questions:
      iv.reponses_questions !== undefined && iv.reponses_questions !== null
        ? iv.reponses_questions
        : prev.reponses_questions,
  }

  const cur = demandeStore.current
  if (cur?.interventions && String(cur.id) === String(demande.value.id)) {
    const cIdx = cur.interventions.findIndex((x) => String(x?.id) === String(iv.id))
    if (cIdx >= 0) {
      const cPrev = cur.interventions[cIdx]
      cur.interventions[cIdx] = {
        ...cPrev,
        ...iv,
        reponses_questions:
          iv.reponses_questions !== undefined && iv.reponses_questions !== null
            ? iv.reponses_questions
            : cPrev.reponses_questions,
      }
    }
  }
  emit('updated')
}

watch(
  () => [props.modelValue, props.demandeId],
  async ([open]) => {
    if (!open) return
    await loadDetail()
    // Ouvre d'abord l'écran « Audit RTC / S-RTC - vérification métier » :
    // le RTC / S-RTC choisit de traiter la demande (étape 1/6) ou de la libérer.
  },
)

defineExpose({ reload: loadDetail })
</script>

<style scoped lang="scss">
.rts-audit-demande-modal {
  background: var(--bg-secondary);
  color: var(--text-primary);
  border: 1px solid var(--border);
}

.rts-audit-demande-modal__toolbar {
  background: var(--bg-hover);
  border-bottom: 1px solid var(--border);
}

.rts-audit-demande-modal__hint {
  background: rgba(245, 158, 11, 0.12);
  border: 1px solid rgba(245, 158, 11, 0.35);
  color: var(--text-primary);
}

.rts-audit-demande-modal__muted {
  opacity: 0.7;
}

.rts-audit-demande-modal__action-card {
  border: 1px solid rgba(25, 118, 210, 0.25) !important;
  border-radius: 10px;
  background: rgba(25, 118, 210, 0.04);
}

.rts-audit-demande-modal__action-card--release {
  border-color: rgba(245, 158, 11, 0.35) !important;
  background: rgba(245, 158, 11, 0.05);
}

.rts-audit-demande-modal__action-btn {
  border-radius: 8px;
  font-weight: 500;
}
</style>
