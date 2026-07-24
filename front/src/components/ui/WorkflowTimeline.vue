<template>
  <q-timeline color="primary" layout="comfortable">
    <q-timeline-entry
      v-for="(a, i) in sorted"
      :key="a.id ?? i"
      :title="a.etape || 'Étape'"
      :subtitle="formatDate(a.created_at || a.date_debut)"
      :icon="iconFor(a.statut)"
    >
      <div class="text-caption">
        <span v-if="a.role_cible">Rôle : {{ roleLabelFr(a.role_cible) }}</span>
        <span v-if="a.assigne_a?.nom"> — {{ a.assigne_a.nom }}</span>
      </div>
      <div v-if="a.commentaire" class="q-mt-xs text-body2">{{ a.commentaire }}</div>
    </q-timeline-entry>
  </q-timeline>
</template>

<script setup>
import { computed } from 'vue'
import { roleLabelFr } from '../../utils/demandeListDisplay'

const props = defineProps({
  affectations: { type: Array, default: () => [] },
})

const sorted = computed(() =>
  [...(props.affectations || [])].sort((x, y) => (x.id || 0) - (y.id || 0)),
)

function formatDate(d) {
  if (!d) return ''
  return new Date(d).toLocaleString('fr-FR')
}

function iconFor(statut) {
  if (statut === 'terminee') return 'check_circle'
  if (statut === 'rejetee') return 'cancel'
  return 'schedule'
}
</script>
