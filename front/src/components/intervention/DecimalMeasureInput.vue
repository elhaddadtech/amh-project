<template>
  <q-input
    :model-value="text"
    type="text"
    :inputmode="inputMode"
    autocomplete="off"
    autocorrect="off"
    autocapitalize="off"
    spellcheck="false"
    outlined
    dense
    hide-bottom-space
    v-bind="$attrs"
    @update:model-value="onInput"
    @focus="onFocus"
    @blur="onBlur"
  />
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import {
  formatDecimalField,
  formatSignedDecimalField,
  parseDecimalInput,
  sanitizeDecimalInput,
} from '../../utils/decimalInput'

const props = defineProps({
  modelValue: { type: [Number, String], default: null },
  /** Affiche + devant les valeurs strictement positives (ex. écart vitesse). */
  signedDisplay: { type: Boolean, default: false },
  /** Autorise −0,7 / +6,5 — utilise inputmode="text" pour le clavier Android. */
  allowNegative: { type: Boolean, default: true },
})

const emit = defineEmits(['update:modelValue', 'live', 'focus', 'blur'])

const text = ref('')
const focused = ref(false)

const inputMode = computed(() => (props.allowNegative ? 'text' : 'decimal'))

function formatDisplay(v) {
  return props.signedDisplay ? formatSignedDecimalField(v) : formatDecimalField(v)
}

watch(
  () => [props.modelValue, props.signedDisplay, props.allowNegative],
  ([v]) => {
    if (focused.value) return
    text.value = formatDisplay(v)
  },
  { immediate: true },
)

function onInput(v) {
  text.value = sanitizeDecimalInput(v, { allowNegative: props.allowNegative })
  emit('live', parseDecimalInput(text.value))
}

function onFocus(e) {
  focused.value = true
  emit('focus', e)
}

function onBlur(e) {
  focused.value = false
  const n = parseDecimalInput(text.value)
  emit('update:modelValue', n)
  text.value = formatDisplay(n)
  emit('blur', e)
}
</script>
