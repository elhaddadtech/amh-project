<template>
  <Teleport to="body">
    <Transition name="create-demande-overlay">
      <div v-if="modelValue" class="create-demande-overlay" role="presentation">
        <Transition name="create-demande-panel">
          <div
            v-if="modelValue"
            class="create-demande-panel q-card create-demande-panel--themed"
            role="dialog"
            aria-modal="true"
            aria-labelledby="create-demande-title"
          >
            <q-btn
              class="create-demande-close"
              round
              unelevated
              icon="close"
              size="sm"
              aria-label="Fermer"
              @click="tryClose"
            >
              <q-tooltip>Fermer la fenêtre (le brouillon est conservé)</q-tooltip>
            </q-btn>
            <h2 id="create-demande-title" class="create-demande-title">
              Nouvelle demande
            </h2>
            <div class="create-demande-body">
              <div v-if="loadingTypes" class="create-demande-loading flex flex-center">
                <q-spinner color="primary" size="40px" />
              </div>
              <DemandeWizard
                v-else
                ref="wizardRef"
                :demande-types="demandeTypes"
                embedded
                storage-key="amh_demande_wizard_modal"
                @success="onWizardSuccess"
              />
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, watch, unref, onUnmounted, shallowRef } from 'vue'
import { useQuasar } from 'quasar'
import { getDemandeTypesCached, isDemandeTypesCached } from '../../utils/demandeTypesCache'
import { useClientStore } from '../../stores/client'
import { useChronoReferencesStore } from '../../stores/chronoReferences'
import DemandeWizard from './DemandeWizard.vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue', 'created'])

const $q = useQuasar()
const clientStore = useClientStore()

const loadingTypes = ref(false)
const demandeTypes = shallowRef([])
const wizardRef = ref(null)

async function ensureTypes() {
  if (!isDemandeTypesCached()) {
    loadingTypes.value = true
  }
  try {
    demandeTypes.value = await getDemandeTypesCached()
  } finally {
    loadingTypes.value = false
  }
}

function onEscapeKey(e) {
  if (e.key === 'Escape' && props.modelValue) tryClose()
}

watch(
  () => props.modelValue,
  (open) => {
    if (open) {
      ensureTypes()
      clientStore.ensureWizardPoolLoaded(true).catch(() => {})
      useChronoReferencesStore().fetchWizardReferences().catch(() => {})
      window.addEventListener('keydown', onEscapeKey)
    } else {
      window.removeEventListener('keydown', onEscapeKey)
    }
  },
)

onUnmounted(() => {
  window.removeEventListener('keydown', onEscapeKey)
})

function isWizardDirty() {
  const m = wizardRef.value?.meta
  return !!(m && unref(m)?.dirty)
}

function closeModal() {
  emit('update:modelValue', false)
}

function tryClose() {
  if (!isWizardDirty()) {
    closeModal()
    return
  }
  $q.dialog({
    title: 'Fermer le formulaire ?',
    message: 'Des données ont été saisies. Voulez-vous fermer sans enregistrer la demande ?',
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Fermer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(() => {
    wizardRef.value?.resetWizard?.()
    closeModal()
  })
}

function onWizardSuccess() {
  closeModal()
  emit('created')
}

</script>

<style scoped>
.create-demande-overlay {
  position: fixed;
  inset: 0;
  z-index: 6000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  background: rgba(15, 23, 42, 0.58);
  backdrop-filter: blur(3px);
}

.create-demande-panel {
  position: relative;
  width: 100%;
  max-width: 56rem;
  max-height: min(90vh, 920px);
  display: flex;
  flex-direction: column;
  border-radius: 12px;
  border: 1px solid var(--border);
  box-shadow:
    0 25px 50px -12px rgba(0, 0, 0, 0.28),
    0 0 0 1px rgba(0, 0, 0, 0.04);
  overflow: hidden;
}

.create-demande-title {
  margin: 0;
  padding: 1rem 3rem 0.25rem 1.25rem;
  font-size: 1.125rem;
  font-weight: 600;
  line-height: 1.35;
  color: var(--text-primary);
  border-bottom: 1px solid var(--border);
}

@media (min-width: 600px) {
  .create-demande-title {
    padding-left: 1.5rem;
    padding-right: 3.25rem;
  }
}

.create-demande-close {
  position: absolute;
  top: 10px;
  right: 10px;
  z-index: 2;
  color: var(--text-secondary) !important;
  background: var(--bg-hover) !important;
  border: 1px solid var(--border);
}

.create-demande-close:hover {
  color: var(--text-primary) !important;
  background: var(--bg-main) !important;
}

/* Zone des étapes : même inset horizontal que le titre, bas un peu plus aéré (actions + scroll) */
.create-demande-body {
  flex: 1;
  overflow: auto;
  min-height: 200px;
  box-sizing: border-box;
  /* Largeur stable : évite que la zone utile change quand la scrollbar apparaît (décalage champs) */
  scrollbar-gutter: stable;
  padding: 0.875rem 1.25rem 1.25rem;
  padding-bottom: calc(1.25rem + env(safe-area-inset-bottom, 0px));
}

@media (min-width: 600px) {
  .create-demande-body {
    padding: 1rem 1.5rem 1.375rem;
    padding-bottom: calc(1.375rem + env(safe-area-inset-bottom, 0px));
  }
}

.create-demande-loading {
  min-height: 220px;
}

.create-demande-overlay-enter-active,
.create-demande-overlay-leave-active {
  transition: opacity 0.18s ease;
}

.create-demande-overlay-enter-from,
.create-demande-overlay-leave-to {
  opacity: 0;
}

.create-demande-panel-enter-active,
.create-demande-panel-leave-active {
  transition:
    opacity 0.22s ease,
    transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
}

.create-demande-panel-enter-from,
.create-demande-panel-leave-to {
  opacity: 0;
  transform: scale(0.98) translateY(6px);
}
</style>
