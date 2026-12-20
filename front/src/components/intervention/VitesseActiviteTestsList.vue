<template>
  <div class="vitesse-activite-tests">
    <template v-if="isCibleLocked">
      <div class="text-subtitle1 q-mb-sm">Vitesse cible (V max de la demande)</div>
      <q-select
        class="vitesse-activite-tests__locked-select q-mb-md"
        :model-value="lockedSpeedValue"
        :options="lockedSpeedOptions"
        label="V max retenue (création demande)"
        dense
        outlined
        emit-value
        map-options
        :readonly="!disabled"
        :disable="disabled"
        hide-dropdown-icon
      />
    </template>
    <template v-else>
      <div class="text-subtitle1 q-mb-sm">Choix de vitesse</div>
      <q-select
        v-model="selectedSpeed"
        :options="speedOptions"
        dense
        outlined
        emit-value
        map-options
        :disable="disabled"
        style="max-width: 180px"
        class="q-mb-md"
      />
    </template>

    <q-markup-table v-if="rows.length" class="q-mb-md vitesse-activite-tests__table" flat dense bordered>
      <thead>
        <tr>
          <th class="text-left">Test</th>
          <th class="text-left">Valeur mesurée (km/h)</th>
          <th class="text-left">Écart (km/h)</th>
          <th class="text-left">Résultat</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="test in rows"
          :key="test._id"
          :class="{
            'vitesse-row--conforme': test.conforme === true,
            'vitesse-row--nonconforme': test.conforme === false,
          }"
        >
          <td class="text-weight-medium">
            <div>{{ test.point_test }} km/h</div>
            <div v-if="test.test_type" class="text-caption text-grey-7">{{ test.test_type }}</div>
          </td>
          <td>
            <q-input
              v-model.number="test.valeur_mesuree"
              type="number"
              step="any"
              inputmode="decimal"
              dense
              outlined
              :disable="disabled"
              hide-bottom-space
              @update:model-value="onMesuree(test)"
            />
          </td>
          <td>
            <q-input
              :model-value="test.ecart"
              type="number"
              step="any"
              dense
              outlined
              readonly
              hide-bottom-space
            />
          </td>
          <td class="text-center">
            <q-chip
              :color="test.conforme === true ? 'positive' : (test.conforme === false ? 'negative' : 'grey-5')"
              text-color="white"
              class="text-weight-medium"
              dense
            >
              {{ resultLabel(test.conforme) }}
            </q-chip>
          </td>
        </tr>
      </tbody>
    </q-markup-table>

  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import {
  CONFORME_ECART_MAX,
  CONFORME_ECART_MIN,
  recomputeEcartKmh,
  SPEED_OPTIONS,
  createDefaultVitesseMatrix,
  normalizeTestsActiviteVitesse,
} from '../../utils/vitesseActiviteCible.js'

const props = defineProps({
  disabled: { type: Boolean, default: false },
  cibleVerrouilleeKmh: { type: Number, default: null },
  appendDemandeZeroRow: { type: Boolean, default: false },
  conformeEcartMin: { type: Number, default: CONFORME_ECART_MIN },
  conformeEcartMax: { type: Number, default: CONFORME_ECART_MAX },
})

const rows = defineModel({ type: Array, default: () => [] })
const speedRowsCache = ref({})

const matrixOpts = () => ({ appendDemandeZeroRow: props.appendDemandeZeroRow })

const speedOptions = SPEED_OPTIONS.map((v) => ({ label: `${v} km/h`, value: v }))

function resultLabel(conforme) {
  if (conforme === true) return 'Conforme'
  if (conforme === false) return 'Non conforme'
  return '—'
}

const isCibleLocked = computed(
  () => props.cibleVerrouilleeKmh != null && Number.isFinite(Number(props.cibleVerrouilleeKmh)),
)

const lockedSpeedValue = computed(() => {
  if (!isCibleLocked.value) return ''
  return String(Math.round(Number(props.cibleVerrouilleeKmh)))
})

const lockedSpeedOptions = computed(() => {
  if (!isCibleLocked.value) return []
  const v = lockedSpeedValue.value
  return [{ label: `${v} km/h`, value: v }]
})

function normalizeSpeedValue(v) {
  const s = v != null ? String(v) : ''
  if (s && Number.isFinite(Number(s))) return String(Math.round(Number(s)))
  return SPEED_OPTIONS[0]
}

const selectedSpeed = computed({
  get: () => {
    if (isCibleLocked.value) {
      return String(Math.round(Number(props.cibleVerrouilleeKmh)))
    }
    const first = Array.isArray(rows.value) && rows.value.length ? rows.value[0] : null
    const c = first?.cible != null ? String(first.cible) : SPEED_OPTIONS[0]
    return SPEED_OPTIONS.includes(c) ? c : normalizeSpeedValue(c)
  },
  set: (nextSpeed) => {
    if (isCibleLocked.value) return
    onSelectedSpeedChange(nextSpeed)
  },
})

function cloneRows(list) {
  if (!Array.isArray(list)) return []
  return list.map((x) => ({ ...x }))
}

function onSelectedSpeedChange(nextSpeed) {
  if (isCibleLocked.value) return
  const normalizedNext = normalizeSpeedValue(nextSpeed)
  const current = normalizeSpeedValue(
    Array.isArray(rows.value) && rows.value.length ? rows.value[0]?.cible : SPEED_OPTIONS[0],
  )
  if (current === normalizedNext) return

  speedRowsCache.value[current] = cloneRows(rows.value)

  const cached = speedRowsCache.value[normalizedNext]
  const nextRows = Array.isArray(cached) && cached.length
    ? cloneRows(cached)
    : createDefaultVitesseMatrix(normalizedNext, matrixOpts())
  for (const t of nextRows) {
    recomputeEcartKmh(t, props.conformeEcartMin, props.conformeEcartMax)
  }
  rows.value = nextRows
}

function onMesuree(test) {
  recomputeEcartKmh(test, props.conformeEcartMin, props.conformeEcartMax)
}

watch(
  rows,
  (list) => {
    if (!Array.isArray(list) || !list.length) return
    if (isCibleLocked.value) return
    const speed = normalizeSpeedValue(list[0]?.cible)
    speedRowsCache.value[speed] = cloneRows(list)
  },
  { deep: true, immediate: true },
)

watch(
  () => props.cibleVerrouilleeKmh,
  (km) => {
    if (!isCibleLocked.value) return
    const n = Number(km)
    if (!Number.isFinite(n)) return
    rows.value = normalizeTestsActiviteVitesse(
      rows.value,
      n,
      props.conformeEcartMin,
      props.conformeEcartMax,
      matrixOpts(),
    )
  },
)

watch(
  () => [props.conformeEcartMin, props.conformeEcartMax],
  () => {
    if (!Array.isArray(rows.value)) return
    for (const test of rows.value) {
      recomputeEcartKmh(test, props.conformeEcartMin, props.conformeEcartMax)
    }
  },
)

</script>

<style scoped>
.vitesse-activite-tests__locked-select {
  min-width: 220px;
  max-width: 280px;
}

.vitesse-activite-tests__table :deep(table) {
  width: 100%;
  table-layout: fixed;
}

.vitesse-activite-tests__table :deep(th),
.vitesse-activite-tests__table :deep(td) {
  white-space: normal;
  word-break: break-word;
  vertical-align: middle;
}

.vitesse-activite-tests__table :deep(th:nth-child(1)),
.vitesse-activite-tests__table :deep(td:nth-child(1)) {
  width: 22%;
}

.vitesse-activite-tests__table :deep(th:nth-child(2)),
.vitesse-activite-tests__table :deep(td:nth-child(2)) {
  width: 29%;
}

.vitesse-activite-tests__table :deep(th:nth-child(3)),
.vitesse-activite-tests__table :deep(td:nth-child(3)) {
  width: 23%;
}

.vitesse-activite-tests__table :deep(th:nth-child(4)),
.vitesse-activite-tests__table :deep(td:nth-child(4)) {
  width: 26%;
}

.vitesse-activite-tests__table :deep(.q-field) {
  width: 100%;
}

.vitesse-activite-tests__table :deep(tbody tr.vitesse-row--conforme) {
  background: rgba(76, 175, 80, 0.12);
}

.vitesse-activite-tests__table :deep(tbody tr.vitesse-row--nonconforme) {
  background: rgba(244, 67, 54, 0.12);
}

@media (max-width: 599px) {
  .vitesse-activite-tests__table :deep(th),
  .vitesse-activite-tests__table :deep(td) {
    padding: 6px 4px;
    font-size: 12px;
  }
  .vitesse-activite-tests__table :deep(.q-field--dense .q-field__control) {
    min-height: 40px;
  }
}
</style>
