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
import { ref, watch, onUnmounted, shallowRef } from 'vue'
import { getDemandeTypesCached, isDemandeTypesCached } from '../../utils/demandeTypesCache'
import { useClientStore } from '../../stores/client'
import { useChronoReferencesStore } from '../../stores/chronoReferences'
import DemandeWizard from './DemandeWizard.vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue', 'created'])

const clientStore = useClientStore()

const loadingTypes = ref(false)
const demandeTypes = shallowRef([])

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
      clientStore.ensureWizardPoolLoaded().catch(() => {})
      clientStore.loadVehiculesPool().catch(() => {})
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

function closeModal() {
  emit('update:modelValue', false)
}

function tryClose() {
  /* Fermer sans rien perdre : le brouillon est déjà sauvegardé automatiquement.
     Au prochain passage sur « Nouvelle demande », la création reprend où elle s’est arrêtée.
     L’effacement explicite se fait via le bouton « Effacer le brouillon » du wizard. */
  closeModal()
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
  max-width: min(1060px, 95vw);
  max-height: min(94vh, 900px);
  display: flex;
  flex-direction: column;
  border-radius: 14px;
  border: 1px solid var(--border);
  box-shadow:
    0 25px 50px -12px rgba(0, 0, 0, 0.28),
    0 0 0 1px rgba(0, 0, 0, 0.04);
  overflow: hidden;
}

.create-demande-title {
  margin: 0;
  padding: 0.625rem 2.75rem 0.625rem 1.25rem;
  font-size: 1.05rem;
  font-weight: 600;
  line-height: 1.3;
  color: var(--text-primary);
  border-bottom: 1px solid var(--border);
}

@media (min-width: 600px) {
  .create-demande-title {
    padding-left: 1.5rem;
    padding-right: 3rem;
  }
}

.create-demande-close {
  position: absolute;
  top: 8px;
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

/* Zone des étapes : conteneur flexible avec scrollbar fine si nécessaire */
.create-demande-body {
  flex: 1;
  overflow-y: auto;
  overflow-x: hidden;
  box-sizing: border-box;
  scrollbar-width: thin;
  padding: 0.75rem 1.25rem 0.875rem;
  padding-bottom: calc(0.875rem + env(safe-area-inset-bottom, 0px));
}

@media (min-width: 600px) {
  .create-demande-body {
    padding: 0.75rem 1.5rem 0.875rem;
    padding-bottom: calc(0.875rem + env(safe-area-inset-bottom, 0px));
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

/* Affichage en majuscules pour toutes les informations saisies dans la modale Nouvelle demande */
.create-demande-panel :deep(.q-field__native),
.create-demande-panel :deep(.q-field__input),
.create-demande-panel :deep(input:not([type="password"])),
.create-demande-panel :deep(textarea),
.create-demande-panel :deep(.q-chip__content) {
  text-transform: uppercase;
}

.create-demande-panel :deep(input::placeholder),
.create-demande-panel :deep(textarea::placeholder) {
  text-transform: none;
}
</style>
