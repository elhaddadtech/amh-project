<template>
  <q-input
    class="app-date-field"
    outlined
    dense
    readonly
    hide-bottom-space
    :disable="disable"
    :label="label"
    :hint="hint || undefined"
    :model-value="displayValue"
    :error="error"
    :error-message="errorMessage || undefined"
    @click="openPicker"
  >
    <template #append>
      <q-icon
        name="event"
        class="cursor-pointer"
        :class="{ 'text-grey-5': disable }"
        @click.stop="openPicker"
      >
        <q-popup-proxy
          ref="popupRef"
          cover
          transition-show="scale"
          transition-hide="scale"
          :breakpoint="992"
        >
          <q-card flat :class="popupCardClass">
            <q-date
              :model-value="pickerModel"
              mask="YYYY-MM-DD"
              :locale="FR_DATE_LOCALE"
              first-day-of-week="1"
              :default-year-month="yearMonth"
              :dark="dark"
              color="primary"
              flat
              @update:model-value="onPick"
            />
            <q-separator :dark="dark" />
            <q-card-actions align="between" :class="actionsBarClass">
              <q-btn flat dense no-caps color="grey-7" label="Effacer" @click="clearAndClose" />
              <q-btn flat dense no-caps color="primary" label="Aujourd'hui" @click="setTodayAndClose" />
            </q-card-actions>
          </q-card>
        </q-popup-proxy>
      </q-icon>
    </template>
  </q-input>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useQuasar } from 'quasar'

const FR_DATE_LOCALE = {
  days: 'Dimanche_Lundi_Mardi_Mercredi_Jeudi_Vendredi_Samedi'.split('_'),
  daysShort: 'Dim_Lun_Mar_Mer_Jeu_Ven_Sam'.split('_'),
  months:
    'Janvier_Février_Mars_Avril_Mai_Juin_Juillet_Août_Septembre_Octobre_Novembre_Décembre'.split(
      '_',
    ),
  monthsShort: 'Jan_Fév_Mar_Avr_Mai_Juin_Juil_Août_Sept_Oct_Nov_Déc'.split('_'),
}

const props = defineProps({
  /** Date au format ISO `YYYY-MM-DD` ou chaîne vide */
  modelValue: { type: [String, Number], default: '' },
  label: { type: String, default: '' },
  hint: { type: String, default: '' },
  error: { type: Boolean, default: false },
  errorMessage: { type: String, default: '' },
  disable: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

const $q = useQuasar()
const popupRef = ref(null)

const dark = computed(() => $q.dark.isActive)

const popupCardClass = computed(() =>
  dark.value ? 'bg-grey-10 text-white' : 'bg-white text-grey-9',
)

const actionsBarClass = computed(() =>
  dark.value ? 'bg-grey-9' : 'bg-grey-2',
)

/** Affichage FR sans conversion fuseau (évite 06/05 → 05/05 sur ISO date-only). */
function isoDateToDisplayFr(iso) {
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso).slice(0, 10))
  if (!m) return String(iso)
  return `${m[3]}/${m[2]}/${m[1]}`
}

const displayValue = computed(() => {
  const v = props.modelValue
  if (v == null || v === '') return ''
  const s = String(v).slice(0, 10)
  if (!/^\d{4}-\d{2}-\d{2}$/.test(s)) return s
  return isoDateToDisplayFr(s)
})

const pickerModel = computed(() => {
  const v = props.modelValue
  if (v == null || v === '') return null
  const s = String(v).slice(0, 10)
  return /^\d{4}-\d{2}-\d{2}$/.test(s) ? s : null
})

const yearMonth = computed(() => {
  const raw = props.modelValue
  if (raw != null && raw !== '') {
    const p = String(raw).slice(0, 10).split('-')
    if (p.length >= 2 && p[0].length === 4 && p[1].length === 2) {
      return `${p[0]}/${p[1]}`
    }
  }
  const d = new Date()
  return `${d.getFullYear()}/${String(d.getMonth() + 1).padStart(2, '0')}`
})

function openPicker() {
  if (props.disable) return
  popupRef.value?.show()
}

function onPick(val) {
  const s = val == null || val === '' ? '' : String(val).slice(0, 10)
  emit('update:modelValue', s)
  popupRef.value?.hide()
}

function clearAndClose() {
  emit('update:modelValue', '')
  popupRef.value?.hide()
}

function setTodayAndClose() {
  const d = new Date()
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  emit('update:modelValue', `${y}-${m}-${day}`)
  popupRef.value?.hide()
}
</script>

<style scoped>
.app-date-field :deep(.q-field__native) {
  cursor: pointer;
}
</style>
