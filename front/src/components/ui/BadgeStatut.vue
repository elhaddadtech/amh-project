<template>
  <q-badge :label="label" rounded class="text-weight-medium status-badge" :class="badgeClass" />
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  statut: { type: String, default: '' },
  labelOverride: { type: String, default: '' },
})

const map = {
  brouillon: { label: 'Brouillon', tone: 'neutral' },
  en_attente_affectation: { label: 'En attente affectation', tone: 'pending' },
  en_cours: { label: 'En cours', tone: 'in-progress' },
  terminee_technicien: { label: 'Terminée technicien', tone: 'done' },
  en_attente_validation_rts: { label: 'En attente validation RTC', tone: 'review' },
  validee: { label: 'Validée', tone: 'success' },
  rejetee: { label: 'Rejetée', tone: 'error' },
  annulee: { label: 'Annulée', tone: 'neutral' },
}

const label = computed(() => {
  const custom = String(props.labelOverride || '').trim()
  if (custom) return custom
  return map[props.statut]?.label ?? props.statut
})
const badgeClass = computed(() => `status-badge--${map[props.statut]?.tone ?? 'neutral'}`)
</script>

<style scoped>
.status-badge {
  border: 1px solid transparent;
  padding: 4px 10px;
}

.status-badge--success {
  background: var(--status-success-soft) !important;
  color: var(--status-success) !important;
  border-color: var(--status-success-border) !important;
}

.status-badge--done {
  background: #dcfce7 !important;
  color: #15803d !important;
  border-color: #86efac !important;
}

.status-badge--pending {
  background: #ffedd5 !important;
  color: #c2410c !important;
  border-color: #fdba74 !important;
}

.status-badge--in-progress {
  background: var(--status-warning-soft) !important;
  color: var(--status-warning) !important;
  border-color: var(--status-warning-border) !important;
}

.status-badge--review {
  background: #ede9fe !important;
  color: #6d28d9 !important;
  border-color: #c4b5fd !important;
}

.status-badge--error {
  background: var(--status-error-soft) !important;
  color: var(--status-error) !important;
  border-color: var(--status-error-border) !important;
}

.status-badge--neutral {
  background: var(--status-neutral-soft) !important;
  color: var(--status-neutral) !important;
  border-color: var(--status-neutral-border) !important;
}

:global(.body--dark) .status-badge--done {
  background: rgba(34, 197, 94, 0.2) !important;
  color: #86efac !important;
  border-color: rgba(34, 197, 94, 0.45) !important;
}

:global(.body--dark) .status-badge--pending {
  background: rgba(249, 115, 22, 0.18) !important;
  color: #fdba74 !important;
  border-color: rgba(249, 115, 22, 0.45) !important;
}

:global(.body--dark) .status-badge--review {
  background: rgba(139, 92, 246, 0.2) !important;
  color: #c4b5fd !important;
  border-color: rgba(139, 92, 246, 0.45) !important;
}
</style>
