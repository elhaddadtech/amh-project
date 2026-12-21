<template>
  <q-input
    class="app-date-field"
    outlined
    dense
    :readonly="!manual"
    :maxlength="manual ? 10 : undefined"
    :placeholder="manual ? 'JJ/MM/AAAA' : undefined"
    :inputmode="manual ? 'numeric' : undefined"
    :autocomplete="manual ? 'off' : undefined"
    hide-bottom-space
    :disable="disable"
    :label="label"
    :hint="hint || undefined"
    :model-value="manual ? manualText : displayValue"
    :error="error"
    :error-message="errorMessage || undefined"
    @click="onFieldClick"
    @update:model-value="onManualInput"
    @blur="onManualBlur"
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
              :range="range"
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
import { computed, ref, watch } from 'vue'
import { useQuasar } from 'quasar'
import {
  formatManualDateFrInput,
  isoDateToFrDisplay,
  manualDateFieldDisplay,
  parseManualDateFrToIso,
} from '../../utils/manualDateFr'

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
  /** Date ISO `YYYY-MM-DD`, objet `{ from, to }` ou chaîne vide */
  modelValue: { type: [String, Number, Object], default: '' },
  label: { type: String, default: '' },
  hint: { type: String, default: '' },
  error: { type: Boolean, default: false },
  errorMessage: { type: String, default: '' },
  disable: { type: Boolean, default: false },
  /** Mode plage de dates : le QDate accepte une sélection from/to */
  range: { type: Boolean, default: false },
  /** Saisie clavier rapide JJ/MM/AAAA (chiffres seuls : 12122010 → 12/12/2010) + calendrier */
  manual: { type: Boolean, default: false },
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

function isRangeObj(v) {
  return v != null && typeof v === 'object' && 'from' in v
}

const displayValue = computed(() => {
  const v = props.modelValue
  if (v == null || v === '') return ''
  if (isRangeObj(v)) {
    const from = isoDateToDisplayFr(v.from)
    const to = isoDateToDisplayFr(v.to)
    return from === to ? from : `${from} – ${to}`
  }
  const s = String(v).slice(0, 10)
  if (!/^\d{4}-\d{2}-\d{2}$/.test(s)) return s
  return isoDateToDisplayFr(s)
})

const pickerModel = computed(() => {
  const v = props.modelValue
  if (v == null || v === '') return null
  if (isRangeObj(v)) {
    const from = /^\d{4}-\d{2}-\d{2}$/.test(String(v.from).slice(0, 10)) ? String(v.from).slice(0, 10) : null
    const to = /^\d{4}-\d{2}-\d{2}$/.test(String(v.to).slice(0, 10)) ? String(v.to).slice(0, 10) : null
    if (from && to) return { from, to }
    return null
  }
  const s = String(v).slice(0, 10)
  return /^\d{4}-\d{2}-\d{2}$/.test(s) ? s : null
})

const yearMonth = computed(() => {
  const raw = props.modelValue
  let iso = ''
  if (isRangeObj(raw)) {
    iso = String(raw.from || '').slice(0, 10)
  } else if (raw != null && raw !== '') {
    iso = String(raw).slice(0, 10)
  }
  if (iso) {
    const p = iso.split('-')
    if (p.length >= 2 && p[0].length === 4 && p[1].length === 2) {
      return `${p[0]}/${p[1]}`
    }
  }
  const d = new Date()
  return `${d.getFullYear()}/${String(d.getMonth() + 1).padStart(2, '0')}`
})

const manualText = ref('')

function syncManualTextFromModel() {
  if (!props.manual) return
  if (isRangeObj(props.modelValue)) return
  manualText.value = manualDateFieldDisplay(props.modelValue)
}

watch(() => props.modelValue, syncManualTextFromModel, { immediate: true })
watch(() => props.manual, syncManualTextFromModel)

function onFieldClick() {
  if (props.manual) return
  openPicker()
}

function onManualInput(val) {
  if (!props.manual) return
  manualText.value = formatManualDateFrInput(val)
  const iso = parseManualDateFrToIso(manualText.value)
  if (/^\d{4}-\d{2}-\d{2}$/.test(iso)) {
    emit('update:modelValue', iso)
  } else if (!manualText.value) {
    emit('update:modelValue', '')
  }
}

function onManualBlur() {
  if (!props.manual) return
  const iso = parseManualDateFrToIso(manualText.value)
  if (/^\d{4}-\d{2}-\d{2}$/.test(iso)) {
    emit('update:modelValue', iso)
    manualText.value = isoDateToFrDisplay(iso)
  } else if (!String(manualText.value ?? '').trim()) {
    emit('update:modelValue', '')
  }
}

function openPicker() {
  if (props.disable) return
  popupRef.value?.show()
}

function onPick(val) {
  if (val == null || val === '') {
    emit('update:modelValue', '')
    popupRef.value?.hide()
    return
  }
  if (typeof val === 'object' && 'from' in val) {
    emit('update:modelValue', { from: val.from, to: val.to })
  } else {
    const s = String(val).slice(0, 10)
    emit('update:modelValue', s)
    if (props.manual) manualText.value = isoDateToFrDisplay(s)
  }
  popupRef.value?.hide()
}

function clearAndClose() {
  emit('update:modelValue', '')
  if (props.manual) manualText.value = ''
  popupRef.value?.hide()
}

function setTodayAndClose() {
  const d = new Date()
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  const iso = `${y}-${m}-${day}`
  emit('update:modelValue', props.range ? { from: iso, to: iso } : iso)
  if (props.manual && !props.range) manualText.value = isoDateToFrDisplay(iso)
  popupRef.value?.hide()
}
</script>

<style scoped>
.app-date-field :deep(.q-field__native) {
  cursor: pointer;
}
</style>
