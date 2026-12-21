<template>
  <div class="demande-wizard">
    <!-- Stepper horizontal moderne avec pastilles d'étapes -->
    <div class="demande-wizard-stepper q-mb-xs">
      <div class="demande-wizard-stepper-track">
        <div
          v-for="stepNum in stepsOrder"
          :key="stepNum"
          class="demande-wizard-step-node"
          :class="{
            'demande-wizard-step-node--active': currentStep === stepNum,
            'demande-wizard-step-node--done': isStepDone(stepNum),
            'demande-wizard-step-node--clickable': isStepDone(stepNum),
          }"
          @click="onStepHeaderClick(stepNum)"
        >
          <div class="demande-wizard-step-bubble">
            <q-icon v-if="isStepDone(stepNum)" name="check" size="12px" />
            <span v-else>{{ stepsOrder.indexOf(stepNum) + 1 }}</span>
          </div>
          <span class="demande-wizard-step-text">
            {{ stepShortLabels[stepNum] }}
          </span>
        </div>
      </div>
      <q-linear-progress
        :value="progress"
        color="primary"
        track-color="grey-3"
        size="3px"
        rounded
        class="q-mt-xs demande-wizard-progress"
      />
    </div>

    <!-- En-tête de l'étape courante avec badge et icône -->
    <div class="row items-center justify-between q-mb-sm demande-wizard-step-header">
      <div class="row items-center q-gutter-x-sm">
        <q-avatar size="26px" color="primary" text-color="white" :icon="stepIcons[currentStep]" font-size="16px" />
        <div>
          <div class="text-subtitle2 text-weight-bold text-primary" style="line-height: 1.2">
            {{ currentTitle }}
          </div>
          <div class="text-caption text-grey-6" style="font-size: 0.72rem; line-height: 1">
            Étape {{ stepIndex + 1 }} sur {{ stepsOrder.length }}
          </div>
        </div>
      </div>
    </div>

    <div class="demande-wizard-steps q-mt-none">
      <Step1Client v-show="currentStep === 1" />
      <Step2Vehicule v-show="currentStep === 2" />
      <Step4Chronotachygraphe v-show="currentStep === 3" />
      <Step3Prestation v-show="currentStep === 4" :demande-types="demandeTypes" :auto-routing="autoRouting" />
      <Step5EtudeFaisabilite v-show="currentStep === 5" />
      <Step6ConditionsConflit v-show="currentStep === 6" />
      <Step7ValidationFinale v-show="currentStep === 7" />
    </div>

    <q-separator class="q-mt-sm q-mb-xs" />

    <div class="row justify-between q-gutter-sm items-center demande-wizard-footer">
      <q-btn
        v-if="stepIndex > 0"
        flat
        color="primary"
        icon="arrow_back"
        label="Précédent"
        no-caps
        @click="prev"
      >
        <q-tooltip>Revenir à l’étape précédente</q-tooltip>
      </q-btn>
      <q-space v-else />
      <div class="row q-gutter-sm items-center">
        <q-btn
          flat
          dense
          color="grey-7"
          icon="delete_outline"
          label="Effacer le brouillon"
          no-caps
          class="q-px-sm"
          @click="confirmClearDraft"
        >
          <q-tooltip>Réinitialiser le formulaire et le brouillon enregistré</q-tooltip>
        </q-btn>
        <q-btn
          v-if="!isLastStep"
          unelevated
          color="primary"
          icon-right="arrow_forward"
          label="Suivant"
          no-caps
          class="q-px-md text-weight-medium"
          :disable="!currentStepIsValid"
          @click="next"
        >
          <q-tooltip>Valider cette étape et continuer</q-tooltip>
        </q-btn>
        <q-btn
          v-else
          unelevated
          color="positive"
          icon="check_circle"
          label="Créer la demande"
          no-caps
          class="q-px-lg text-weight-bold"
          :loading="submitting"
          :disable="submitting || !currentStepIsValid"
          @click="submitFinal"
        >
          <q-tooltip>Enregistrer la demande (toutes les étapes doivent être valides)</q-tooltip>
        </q-btn>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, provide, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import { useForm } from 'vee-validate'
import { debounce, useQuasar } from 'quasar'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import { useClientStore } from '../../stores/client'
import {
  defaultWizardValues,
  cloneForYup,
  step1Schema,
  buildStep2Schema,
  step3Schema,
  step5EtudeSchema,
  step6ConditionsSchema,
  step7ValidationSchema,
  validateSteps5to7,
  validateChronoIfInstallation,
  isInstallationPrestation,
  getPrestationCodes,
} from '../../schemas/demandeWizardSchemas'
import { useAuthStore } from '../../stores/auth'
import { normalizeWizardValuesForDb } from '../../utils/demandeTextNormalize'
import { useChronoReferencesStore } from '../../stores/chronoReferences'
import { saveWizardFiles, loadWizardFiles, clearWizardFiles } from '../../utils/wizardFilesStorage'
import Step1Client from './Step1Client.vue'
import Step2Vehicule from './Step2Vehicule.vue'
import Step3Prestation from './Step3Prestation.vue'
import Step4Chronotachygraphe from './Step4Chronotachygraphe.vue'
import Step5EtudeFaisabilite from './Step5EtudeFaisabilite.vue'
import Step6ConditionsConflit from './Step6ConditionsConflit.vue'
import Step7ValidationFinale from './Step7ValidationFinale.vue'

const props = defineProps({
  demandeTypes: { type: Array, default: () => [] },
  /** Mode liste modale : pas de redirection, événement success */
  embedded: { type: Boolean, default: false },
  storageKey: { type: String, default: 'amh_demande_wizard_draft' },
})

const emit = defineEmits(['success'])

const router = useRouter()
const notify = useNotificationStore()
const clientStore = useClientStore()
const authStore = useAuthStore()

function dateMecOptionalForUser() {
  return authStore.hasRole(['admin', 'dv'])
}

function wizardUserRole() {
  return authStore.user?.role ?? null
}

function carnetUploadEnabledForUser() {
  return !authStore.hasRole(['admin', 'dv'])
}

function normalizePrestationDraft(s, base) {
  const codes = Array.isArray(s.prestation_codes) && s.prestation_codes.length
    ? [...new Set(s.prestation_codes.filter((c) => ['installation', 'vai', 'vp'].includes(c)))]
    : s.prestation_code && ['installation', 'vai', 'vp'].includes(s.prestation_code)
      ? s.prestation_code === 'installation'
        ? ['installation', 'vai']
        : [s.prestation_code]
      : base.prestation_codes
  const hasP = codes.includes('vp')
  const hasI = codes.includes('installation')
  const hasV = codes.includes('vai')
  let clean =
    hasP && (hasI || hasV)
      ? ['vp']
      : hasI && !hasV
        ? ['installation', 'vai']
        : codes.length
          ? codes
          : base.prestation_codes
  const choice =
    s.prestation_choice && ['installation_vai', 'vai', 'vp'].includes(s.prestation_choice)
      ? s.prestation_choice
      : clean.length === 0
        ? null
        : clean.includes('vp')
          ? 'vp'
          : clean.includes('installation')
            ? 'installation_vai'
            : clean.includes('vai')
              ? 'vai'
              : null
  if (!choice) {
    return { prestation_choice: null, prestation_codes: [], prestation_code: null }
  }
  if (choice === 'installation_vai') clean = ['installation', 'vai']
  else if (choice === 'vai') clean = ['vai']
  else if (choice === 'vp') clean = ['vp']
  const primary = choice === 'installation_vai' ? 'installation' : choice
  return { prestation_choice: choice, prestation_codes: clean, prestation_code: primary }
}

function loadDraft() {
  const base = defaultWizardValues()
  try {
    const raw = localStorage.getItem(props.storageKey)
    if (!raw) return base
    const s = JSON.parse(raw)
    const prest = normalizePrestationDraft(s, base)
    const d = new Date()
    const todayStr = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
    return {
      ...base,
      ...s,
      ...prest,
      client: { ...base.client, ...(s.client || {}) },
      vehicule: { ...base.vehicule, ...(s.vehicule || {}) },
      chrono: { ...base.chrono, ...(s.chrono || {}) },
      etude_faisabilite: { ...base.etude_faisabilite, ...(s.etude_faisabilite || {}) },
      conditions_contractuelles: { ...base.conditions_contractuelles, ...(s.conditions_contractuelles || {}) },
      /* Fichiers ne sont pas rejouables depuis le stockage local */
      wizard_files: { ...base.wizard_files },
      /* Chaque nouvelle demande : date du jour (évite une date figée dans le brouillon / client existant). */
      date_demande: todayStr,
    }
  } catch {
    return base
  }
}

const { values, resetForm, meta, setFieldValue } = useForm({
  initialValues: loadDraft(),
  /** Ne pas perdre fichiers wizard (carte grise / carnet) quand une étape démonte le Field (v-if ou navigation). */
  keepValuesOnUnmount: true,
})

const stepIndex = ref(0)
const submitting = ref(false)
const currentStepIsValid = ref(false)

/** Ordre fixe : 1 client, 2 véhicule, 3 chrono, 4 prestation, 5 étude, 6 conditions, 7 validation */
const stepsOrder = computed(() => [1, 2, 3, 4, 5, 6, 7])

const currentStep = computed(() => stepsOrder.value[stepIndex.value] ?? 1)

/** Passe à une étape par son numéro (1–7), ex. 4 = Demande client (prestation) */
function goToWizardStep(stepNumber) {
  const idx = stepsOrder.value.indexOf(stepNumber)
  if (idx === -1) return
  stepIndex.value = idx
  nextTick(() => {
    validateCurrentStepOnly()
  })
}

provide('demandeWizardGoToStep', goToWizardStep)
provide('demandeWizardSendToSignature', sendToSignatureFromStep6)

async function validateCurrentStepOnly() {
  try {
    const v = cloneForYup(values)
    const step = currentStep.value
    if (step === 1) await step1Schema.validate(v, { abortEarly: false })
    else if (step === 2)
      await buildStep2Schema({ dateMecOptional: dateMecOptionalForUser() }).validate(v, { abortEarly: false })
    else if (step === 3) await validateChronoIfInstallation(v, wizardUserRole())
    else if (step === 4) await step3Schema({ autoRouting: autoRouting.value }).validate(v, { abortEarly: false })
    else if (step === 5) await step5EtudeSchema.validate(v, { abortEarly: false })
    else if (step === 6) await step6ConditionsSchema.validate(v, { abortEarly: false })
    else if (step === 7) await step7ValidationSchema.validate(v, { abortEarly: false })
    currentStepIsValid.value = true
  } catch {
    currentStepIsValid.value = false
  }
}

const debouncedRevalidateStep = debounce(() => {
  validateCurrentStepOnly()
}, 120)

let saveTimer = null
/* Dès qu'une demande est créée (succès), on ne sauvegarde plus le brouillon : le localStorage est vidé. */
let demandeCreee = false
function saveDraftNow() {
  if (demandeCreee) return
  try {
    const serializable = JSON.parse(
      JSON.stringify(values, (_key, val) => (val instanceof File ? undefined : val)),
    )
    if (!serializable.wizard_files) serializable.wizard_files = { ...defaultWizardValues().wizard_files }
    else {
      serializable.wizard_files.carte_grise_vehicule = [null, null]
      serializable.wizard_files.carnet_metrologique = [null, null]
    }
    localStorage.setItem(props.storageKey, JSON.stringify(serializable))
  } catch {
    /* ignore */
  }
  /* Sauvegarde des photos (Carte grise, Carnet) dans IndexedDB pour ne pas les perdre à la fermeture */
  if (values.wizard_files) {
    saveWizardFiles(props.storageKey, values.wizard_files).catch(() => {})
  }
}
watch(
  values,
  () => {
    clearTimeout(saveTimer)
    saveTimer = setTimeout(saveDraftNow, 400)
  },
  { deep: true },
)

const autoRouting = ref(false)

async function loadAutoRoutingSetting() {
  try {
    const { data } = await http.get('/app-settings/terrain')
    autoRouting.value = data?.auto_routing_enabled === true
  } catch {
    autoRouting.value = false
  }
}

watch(stepIndex, () => debouncedRevalidateStep())
watch(values, () => debouncedRevalidateStep(), { deep: true })

onMounted(() => {
  useChronoReferencesStore()
    .fetchWizardReferences()
    .finally(() => {
      validateCurrentStepOnly()
    })
  loadAutoRoutingSetting()
  clientStore.loadVehiculesPool().catch(() => {})

  /* Restauration asynchrone des photos sauvegardées depuis IndexedDB */
  loadWizardFiles(props.storageKey).then((savedFiles) => {
    if (savedFiles && !demandeCreee) {
      const carteGrise = savedFiles.carte_grise_vehicule || []
      const carnet = savedFiles.carnet_metrologique || []
      const hasCarteGrise = carteGrise.some((f) => f instanceof File)
      const hasCarnet = carnet.some((f) => f instanceof File)

      if (hasCarteGrise) {
        setFieldValue('wizard_files.carte_grise_vehicule', carteGrise)
      }
      if (hasCarnet) {
        setFieldValue('wizard_files.carnet_metrologique', carnet)
      }
      if (hasCarteGrise || hasCarnet) {
        nextTick(() => {
          validateCurrentStepOnly()
        })
      }
    }
  }).catch(() => {})
})

/* Sauvegarder le dernier changement avant de détruire l’instance (fermeture du modal) :
   les champs texte vont dans localStorage et les photos dans IndexedDB. */
onBeforeUnmount(() => {
  clearTimeout(saveTimer)
  if (!demandeCreee) {
    saveDraftNow()
    if (values.wizard_files) {
      saveWizardFiles(props.storageKey, values.wizard_files).catch(() => {})
    }
  }
})

function resetWizard() {
  clearWizardFiles(props.storageKey).catch(() => {})
  localStorage.removeItem(props.storageKey)
  resetForm({ values: defaultWizardValues() })
  stepIndex.value = 0
  validateCurrentStepOnly()
}

defineExpose({
  meta,
  resetWizard,
})

const isLastStep = computed(() => stepIndex.value === stepsOrder.value.length - 1)

const progress = computed(() => (stepIndex.value + 1) / stepsOrder.value.length)

const $q = useQuasar()

const titles = {
  1: 'Information client',
  2: 'Information véhicule',
  3: 'Information chronotachygraphe',
  4: 'Demande client',
  5: 'Étude de faisabilité',
  6: 'Conditions contractuelles',
  7: 'Validation de la demande',
}

const currentTitle = computed(() => titles[currentStep.value] || '')

const stepShortLabels = {
  1: 'Client',
  2: 'Véhicule',
  3: 'Chrono',
  4: 'Prestation',
  5: 'Faisabilité',
  6: 'Conditions',
  7: 'Validation',
}

const stepIcons = {
  1: 'person',
  2: 'directions_car',
  3: 'speed',
  4: 'assignment',
  5: 'fact_check',
  6: 'gavel',
  7: 'verified',
}

function isStepDone(stepNum) {
  const targetIdx = stepsOrder.value.indexOf(stepNum)
  return targetIdx !== -1 && targetIdx < stepIndex.value
}

function onStepHeaderClick(stepNum) {
  if (isStepDone(stepNum)) {
    goToWizardStep(stepNum)
  }
}

function confirmClearDraft() {
  $q.dialog({
    title: 'Effacer le brouillon ?',
    message: 'Toutes les informations saisies seront réinitialisées. Cette action est irréversible.',
    cancel: { label: 'Annuler', flat: true, noCaps: true },
    ok: { label: 'Effacer', color: 'negative', unelevated: true, noCaps: true },
    persistent: true,
  }).onOk(() => {
    const existingId = Number(values.signature_demande_id || 0)
    if (existingId > 0) {
      http.delete(`/demandes/${existingId}`).catch(() => {})
    }
    resetWizard()
    notify.info('Brouillon réinitialisé.')
  })
}

watch(stepsOrder, (order) => {
  if (stepIndex.value >= order.length) stepIndex.value = Math.max(0, order.length - 1)
})

function firstYupMessage(err) {
  if (err?.inner?.length) return err.inner[0].message
  return err?.message || 'Vérifiez les champs du formulaire'
}

function formatNotifyError(msg) {
  const s = String(msg)
  return /^erreur\s*:/i.test(s) ? s : `Erreur : ${s}`
}

async function validateCurrent() {
  const v = cloneForYup(values)
  try {
    const step = currentStep.value
    if (step === 1) await step1Schema.validate(v, { abortEarly: false })
    else if (step === 2)
      await buildStep2Schema({ dateMecOptional: dateMecOptionalForUser() }).validate(v, { abortEarly: false })
    else if (step === 3) await validateChronoIfInstallation(v, wizardUserRole())
    else if (step === 4) await step3Schema({ autoRouting: autoRouting.value }).validate(v, { abortEarly: false })
    else if (step === 5) await step5EtudeSchema.validate(v, { abortEarly: false })
    else if (step === 6) await step6ConditionsSchema.validate(v, { abortEarly: false })
    else if (step === 7) await step7ValidationSchema.validate(v, { abortEarly: false })
    return true
  } catch (e) {
    notify.error(formatNotifyError(firstYupMessage(e)))
    return false
  }
}

/**
 * Après l’étape chronotachygraphe (installation) : enregistrer la fiche sur le client existant
 * pour ne plus la redemander aux prochaines demandes.
 */
async function persistDefaultChronoForClientIfNeeded() {
  const v = cloneForYup(values)
  if (!v.client_id) return true
  if (!isInstallationPrestation(v)) return true
  try {
    await validateChronoIfInstallation(v, wizardUserRole())
  } catch {
    return false
  }
  const payload = buildChronotachygraphePayloadForApi(v)
  const body = {
    marque: payload.marque,
    type_modele: (payload.type_modele || '').trim() || null,
    numero_serie: payload.numero_serie,
    annee_fabrication: payload.annee_fabrication ?? null,
    v_max: payload.v_max ?? null,
    numero_homologation: (payload.numero_homologation || '').trim() || null,
  }
  let chronoId = v.chrono_id
  try {
    if (!chronoId) {
      const { data } = await http.post('/chronotachygraphes', body, { skipLoadingBar: true })
      const row = data.data ?? data
      chronoId = row.id
      setFieldValue('chrono_id', chronoId)
    } else {
      await http.put(`/chronotachygraphes/${chronoId}`, body, { skipLoadingBar: true })
    }
    await http.put(
      `/clients/${v.client_id}`,
      { default_chronotachygraphe_id: chronoId },
      { skipLoadingBar: true },
    )
    clientStore.ensureWizardPoolLoaded(true).catch(() => {})
    return true
  } catch (e) {
    const errs = e?.response?.data?.errors
    const msg = e?.response?.data?.message
    let detail = typeof msg === 'string' ? msg : 'Enregistrement impossible'
    if (errs && typeof errs === 'object') {
      const first = Object.values(errs).flat()[0]
      if (first) detail = Array.isArray(first) ? first[0] : String(first)
    }
    notify.error(formatNotifyError(detail))
    return false
  }
}

async function next() {
  if (!(await validateCurrent())) return
  const step = currentStep.value
  if (step === 3) {
    if (!(await persistDefaultChronoForClientIfNeeded())) return
  }
  /* Depuis « Demande client » (4) : véhicule + chrono doivent être remplis même si l’utilisateur est arrivé ici directement après choix client */
  if (step === 4) {
    const v = cloneForYup(values)
    try {
      await buildStep2Schema({ dateMecOptional: dateMecOptionalForUser() }).validate(v, { abortEarly: false })
    } catch (e) {
      notify.error(formatNotifyError(firstYupMessage(e)))
      goToWizardStep(2)
      return
    }
    try {
      await validateChronoIfInstallation(v, wizardUserRole())
    } catch (e) {
      notify.error(formatNotifyError(firstYupMessage(e)))
      goToWizardStep(3)
      return
    }
  }
  if (stepIndex.value < stepsOrder.value.length - 1) stepIndex.value += 1
}

/**
 * Client existant choisi puis saut vers l’étape « Demande client » (4) sans avoir rempli véhicule/chrono :
 * « Précédent » depuis cette étape ramène à l’étape 1, pas aux étapes 2–3 vides.
 */
function userJumpedToPrestationWithoutVehicleChrono() {
  const v = values
  if (v.client_id == null || v.client_id === '') return false
  if (v.vehicule_id != null && v.vehicule_id !== '') return false
  const imm = String(v.vehicule?.immatriculation ?? '').trim()
  const ch = String(v.vehicule?.numero_chassis ?? '').trim()
  const marque = String(v.vehicule?.marque ?? '').trim()
  if (imm || ch || marque) return false
  const cr = v.chrono || {}
  const chronoTouched =
    String(cr.marque ?? '').trim() ||
    String(cr.type_modele ?? '').trim() ||
    String(cr.numero_serie ?? '').trim() ||
    String(cr.numero_homologation ?? '').trim() ||
    cr.annee_fabrication != null ||
    cr.v_max != null
  if (chronoTouched) return false
  return true
}

function prev() {
  if (stepIndex.value <= 0) return
  const order = stepsOrder.value
  if (order[stepIndex.value] === 4 && userJumpedToPrestationWithoutVehicleChrono()) {
    const i1 = order.indexOf(1)
    if (i1 !== -1) {
      stepIndex.value = i1
      return
    }
  }
  stepIndex.value -= 1
}

function clearDraft() {
  resetWizard()
  notify.info('Brouillon effacé')
}

function toRas(s) {
  const t = (s ?? '').toString().trim()
  return t === '' ? 'RAS' : t
}

/** Champs optionnels API : null si vide ou RAS */
function optionalField(s) {
  const t = (s ?? '').toString().trim()
  if (t === '' || t === 'RAS') return null
  return t
}

function buildClientPayloadForApi(v) {
  const nomClient = v.client.nom.trim()
  const nomProprio = (v.vehicule?.proprietaire ?? '').toString().trim()
  return {
    nom: nomClient || nomProprio || 'RAS',
    ice: null,
    cin: optionalField(v.client.cin),
    adresse: optionalField(v.client.adresse),
    contact_personne: optionalField(v.client.contact_personne),
    telephone: optionalField(v.client.telephone),
    email: optionalField(v.client.email),
  }
}

function buildVehiculePayloadForApi(v) {
  const t = (s) => (s ?? '').toString().trim()
  const typeVeh = t(v.vehicule.type_vehicule)
  return {
    immatriculation: t(v.vehicule.immatriculation),
    numero_chassis: t(v.vehicule.numero_chassis),
    marque: t(v.vehicule.marque),
    type_vehicule: typeVeh === '' || typeVeh === 'RAS' ? 'RAS' : typeVeh,
    date_mec: v.vehicule.date_mec || null,
    proprietaire: t(v.vehicule.proprietaire),
    kilometrage_actuel: null,
  }
}

function chronoHasAnyData(v) {
  const cr = v?.chrono || {}
  return !!(
    String(cr.marque ?? '').trim() ||
    String(cr.type_modele ?? '').trim() ||
    String(cr.numero_serie ?? '').trim() ||
    String(cr.numero_homologation ?? '').trim() ||
    (cr.annee_fabrication != null && cr.annee_fabrication !== '') ||
    (cr.v_max != null && cr.v_max !== '')
  )
}

function buildChronotachygraphePayloadForApi(v) {
  const cr = v.chrono || {}
  return {
    marque: String(cr.marque ?? '').trim(),
    type_modele: String(cr.type_modele ?? '').trim(),
    numero_serie: String(cr.numero_serie ?? '').trim(),
    annee_fabrication: cr.annee_fabrication,
    v_max: cr.v_max,
    numero_homologation: String(cr.numero_homologation ?? '').trim(),
  }
}

function buildWizardPayload(v) {
  const hasValidationChoice = v.validation_accord === true || v.validation_accord === false
  const clientPayload = {
    nom: v.client.nom.trim(),
    cin: toRas(v.client.cin),
    adresse: toRas(v.client.adresse),
    personne_contact: toRas(v.client.contact_personne),
    telephone: toRas(v.client.telephone),
    email: toRas(v.client.email),
  }
  const vehiculePayload = {
    marque: toRas(v.vehicule.marque),
    proprietaire: toRas(v.vehicule.proprietaire),
    immatriculation: v.vehicule.immatriculation.trim(),
    numero_chassis: v.vehicule.numero_chassis.trim(),
    date_mec: v.vehicule.date_mec,
    type_vehicule: toRas(v.vehicule.type_vehicule) || 'RAS',
  }
  const cr = v.chrono || {}
  const chronoPayload = {
    marque: toRas(cr.marque),
    type: toRas(cr.type_modele),
    numero_serie: toRas(cr.numero_serie),
    annee_fabrication: cr.annee_fabrication ?? null,
    v_max: cr.v_max ?? null,
    numero_homologation: toRas(cr.numero_homologation),
  }

  const pcodes = getPrestationCodes(v)
  const prestationLabel = (() => {
    if (pcodes.includes('vp')) return 'VP'
    if (pcodes.includes('installation') && pcodes.includes('vai')) return 'Installation + VAI'
    if (pcodes.includes('vai')) return 'VAI'
    return 'Installation + VAI'
  })()

  return {
    client: clientPayload,
    vehicule: vehiculePayload,
    prestation: prestationLabel,
    prestation_codes: pcodes,
    exigences_client: toRas(v.exigences_client),
    affectation: { role: v.affectation_role, user_id: v.affectation_user_id },
    chronotachygraphe: chronoPayload,
    etude_faisabilite: { ...v.etude_faisabilite },
    conditions_contractuelles: { ...v.conditions_contractuelles },
    conflit_interet: !!v.conflit_interet,
    validation_accord: hasValidationChoice ? v.validation_accord : null,
    refus_commentaire: v.validation_accord === false ? (v.refus_commentaire || '').trim() || null : null,
    commentaire_validation: (v.commentaire_validation || '').trim() || null,
    client_signature_data: (v.client_signature_data || '').trim() || null,
    client_signature_status: (v.client_signature_data || '').trim() ? 'signee' : 'a_signer',
    ordre_service: (v.ordre_service || '').trim() || null,
    date_demande: v.date_demande,
  }
}

async function submitClientSignatureAsDedicatedAccount(demandeId, v) {
  const signatureData = String(v.client_signature_data || '').trim()
  if (!signatureData) return
  if (v.validation_accord !== true && v.validation_accord !== false) {
    throw new Error('Choix validation client manquant')
  }
  await http.post(`/demandes/${demandeId}/signature-client`, {
    validation_accord: v.validation_accord,
    refus_commentaire: v.validation_accord === false ? (v.refus_commentaire || '').trim() : '',
    commentaire_validation: (v.commentaire_validation || '').trim(),
    signature_data: signatureData,
  })
}

async function uploadDemandeScan(demandeId, typeDocument, file, description = null) {
  const fd = new FormData()
  fd.append('type_document', typeDocument)
  fd.append('file', file)
  if (description) fd.append('description', description)
  return http.post(`/demandes/${demandeId}/documents`, fd, {
    skipLoadingBar: true,
    transformRequest: [(data, headers) => {
      if (data instanceof FormData) delete headers['Content-Type']
      return data
    }],
  })
}

function extractWizardFiles(raw) {
  const carteGriseFiles = Array.isArray(raw.wizard_files?.carte_grise_vehicule)
    ? [raw.wizard_files.carte_grise_vehicule[0], raw.wizard_files.carte_grise_vehicule[1]].filter((f) => f instanceof File)
    : []
  const carnetMetrologiqueFiles = carnetUploadEnabledForUser() && Array.isArray(raw.wizard_files?.carnet_metrologique)
    ? [raw.wizard_files.carnet_metrologique[0], raw.wizard_files.carnet_metrologique[1]].filter((f) => f instanceof File)
    : []
  return { carteGriseFiles, carnetMetrologiqueFiles }
}

function buildCreationBody(v, todayStr, wizard_metadata, forSignatureOnly = false) {
  const body = {
    type_demande_id: v.type_demande_id,
    assigned_to: v.affectation_user_id,
    date_demande: todayStr,
    numero_ordre_service: (v.ordre_service || '').trim() || null,
    wizard_metadata,
    for_signature_only: forSignatureOnly,
  }
  if (v.client_id) body.client_id = v.client_id
  else body.client = buildClientPayloadForApi(v)
  if (v.vehicule_id) body.vehicule_id = v.vehicule_id
  else body.vehicule = buildVehiculePayloadForApi(v)
  if (v.chrono_id) body.chronotachygraphe_id = v.chrono_id
  else {
    const needChronoBody = isInstallationPrestation(v) || chronoHasAnyData(v)
    if (needChronoBody) body.chronotachygraphe = buildChronotachygraphePayloadForApi(v)
  }
  return body
}

async function uploadWizardDocumentsForDemande(demandeId, carteGriseFiles, carnetMetrologiqueFiles) {
  const uploadFailures = []
  if (carteGriseFiles.length) {
    for (let i = 0; i < carteGriseFiles.length; i++) {
      try {
        await uploadDemandeScan(demandeId, 'carte_grise_vehicule', carteGriseFiles[i], `Carte grise — photo ${i + 1}/2`)
      } catch {
        uploadFailures.push(`carte grise (${i + 1}/2)`)
      }
    }
  }
  if (carnetMetrologiqueFiles.length) {
    for (let i = 0; i < carnetMetrologiqueFiles.length; i++) {
      try {
        await uploadDemandeScan(demandeId, 'carnet_metrologique', carnetMetrologiqueFiles[i], `Carnet métrologique — photo ${i + 1}/2`)
      } catch {
        uploadFailures.push(`carnet métrologique (${i + 1}/2)`)
      }
    }
  }
  if (uploadFailures.length) notify.warning(`Téléversement partiel: ${uploadFailures.join(', ')}.`)
}

async function createDemandeFromWizard(v, raw, { forSignatureOnly = false } = {}) {
  const d = new Date()
  const todayStr = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
  v.date_demande = todayStr
  const wizard_metadata = buildWizardPayload(v)
  if (forSignatureOnly) {
    wizard_metadata.for_signature_only = true
    wizard_metadata.client_signature_status = 'a_signer'
    wizard_metadata.client_signature_data = null
  }
  const body = buildCreationBody(v, todayStr, wizard_metadata, forSignatureOnly)
  const { data } = await http.post('/demandes/creation-transactionnelle', body)
  const created = data.data ?? data
  const { carteGriseFiles, carnetMetrologiqueFiles } = extractWizardFiles(raw)
  await uploadWizardDocumentsForDemande(created.id, carteGriseFiles, carnetMetrologiqueFiles)
  return created
}

async function sendToSignatureFromStep6() {
  const raw = cloneForYup(values)
  try {
    await step1Schema.validate(raw, { abortEarly: false })
    await buildStep2Schema({ dateMecOptional: dateMecOptionalForUser() }).validate(raw, { abortEarly: false })
    await validateChronoIfInstallation(raw, wizardUserRole())
    await step3Schema({ autoRouting: autoRouting.value }).validate(raw, { abortEarly: false })
    await step5EtudeSchema.validate(raw, { abortEarly: false })
    await step6ConditionsSchema.validate(raw, { abortEarly: false })
  } catch (e) {
    notify.error(formatNotifyError(firstYupMessage(e)))
    return null
  }
  if (raw.validation_accord === false && !String(raw.refus_commentaire || '').trim()) {
    notify.error('Le motif de refus est obligatoire.')
    return null
  }
  const existingId = Number(values.signature_demande_id || 0)
  if (existingId > 0) return existingId
  const v = normalizeWizardValuesForDb(raw)
  try {
    const created = await createDemandeFromWizard(v, raw, { forSignatureOnly: true })
    setFieldValue('signature_demande_id', created.id)
    setFieldValue('client_signature_status', 'a_signer')
    if (created.numero_ordre_service) {
      setFieldValue('ordre_service', String(created.numero_ordre_service))
    }
    notify.success(`Demande transmise à la tablette pour signature client.`)
    return created.id
  } catch (e) {
    notify.error(formatNotifyError(e?.response?.data?.message || 'Envoi au compte signature impossible.'))
    return null
  }
}

async function submitFinal() {
  const raw = cloneForYup(values)
  try {
    await step1Schema.validate(raw, { abortEarly: false })
    await buildStep2Schema({ dateMecOptional: dateMecOptionalForUser() }).validate(raw, { abortEarly: false })
    await validateChronoIfInstallation(raw, wizardUserRole())
    await step3Schema({ autoRouting: autoRouting.value }).validate(raw, { abortEarly: false })
    await validateSteps5to7(raw)
  } catch (e) {
    notify.error(formatNotifyError(firstYupMessage(e)))
    return
  }

  const v = normalizeWizardValuesForDb(raw)

  submitting.value = true
  try {
    const existingId = Number(values.signature_demande_id || 0)
    let created = null
    if (existingId > 0) {
      const wizard_metadata = buildWizardPayload(v)
      delete wizard_metadata.for_signature_only
      await http.patch(`/demandes/${existingId}`, {
        wizard_metadata,
        assigned_to: v.affectation_user_id || undefined,
        finaliser_creation: true,
      })
      try {
        await submitClientSignatureAsDedicatedAccount(existingId, v)
      } catch {
        notify.warning('Demande enregistrée, mais l’enregistrement de la signature client a échoué.')
      }
      const { data } = await http.get(`/demandes/${existingId}`)
      created = data?.data || data
    } else {
      created = await createDemandeFromWizard(v, raw, { forSignatureOnly: false })
      try {
        await submitClientSignatureAsDedicatedAccount(created.id, v)
      } catch {
        notify.warning('Demande créée, mais la transmission automatique au compte signature a échoué.')
      }
    }

    clientStore.ensureWizardPoolLoaded(true).catch(() => {})
    demandeCreee = true
    localStorage.removeItem(props.storageKey)
    clearWizardFiles(props.storageKey).catch(() => {})
    const os = created.numero_ordre_service
    if (created.statut === 'rejetee') {
      notify.warning(
        os
          ? `Demande enregistrée comme rejetée (refus client), n° ${os}. Aucune affectation technicien ni suite de workflow.`
          : 'Demande enregistrée comme rejetée (refus client). Aucune affectation technicien ni suite de workflow.',
      )
    } else {
      const successMsg = os ? `Demande créée avec succès (n° ${os})` : 'Demande créée avec succès'
      notify.success(successMsg)
    }
    if (props.embedded) {
      emit('success', created)
    } else {
      await router.push('/demandes')
    }
  } catch (e) {
    const msg = e?.response?.data?.message
    const errs = e?.response?.data?.errors
    let detail = msg || 'Erreur lors de la création'
    if (errs && typeof errs === 'object') {
      const first = Object.values(errs).flat()[0]
      if (first) detail = Array.isArray(first) ? first[0] : first
    }
    notify.error(formatNotifyError(detail))
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.demande-wizard-stepper {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 8px 12px 10px;
}

.demande-wizard-stepper-track {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 4px;
  overflow-x: auto;
  scrollbar-width: none;
}
.demande-wizard-stepper-track::-webkit-scrollbar {
  display: none;
}

.demande-wizard-step-node {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 4px 8px;
  border-radius: 20px;
  transition: all 0.2s ease;
  user-select: none;
  opacity: 0.6;
}

.demande-wizard-step-node--clickable {
  cursor: pointer;
  opacity: 0.85;
}
.demande-wizard-step-node--clickable:hover {
  opacity: 1;
  background: var(--bg-hover);
}

.demande-wizard-step-node--active {
  opacity: 1;
  background: rgba(37, 99, 235, 0.1);
  color: var(--primary, #1976d2);
  font-weight: 600;
}

.demande-wizard-step-node--done {
  color: #10b981;
}

.demande-wizard-step-bubble {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.72rem;
  font-weight: 700;
  background: var(--border);
  color: var(--text-secondary);
  flex-shrink: 0;
  transition: all 0.2s ease;
}

.demande-wizard-step-node--active .demande-wizard-step-bubble {
  background: var(--primary, #1976d2);
  color: #fff;
  box-shadow: 0 0 0 3px rgba(25, 118, 210, 0.2);
}

.demande-wizard-step-node--done .demande-wizard-step-bubble {
  background: #10b981;
  color: #fff;
}

.demande-wizard-step-text {
  font-size: 0.8125rem;
  white-space: nowrap;
}

.demande-wizard-step-header {
  border-bottom: 1px solid var(--border);
  padding-bottom: 8px;
}

.demande-wizard-progress {
  border-radius: 999px;
  overflow: hidden;
}

/* Conteneur des étapes : hauteur FIXE uniforme basée sur l'étape 6 (Conditions contractuelles) */
.demande-wizard-steps {
  height: 350px;
  min-height: 350px;
  max-height: 350px;
  box-sizing: border-box;
  overflow-y: auto;
  overflow-x: hidden;
  scrollbar-width: thin;
}

/* Même largeur utile pour tous les champs dans la colonne d'étape */
.demande-wizard-steps :deep(.demande-wizard-step) {
  width: 100%;
  min-width: 0;
  min-height: 100%;
  box-sizing: border-box;
}

/* Saisie et affichage en majuscules de toutes les informations dans le wizard */
.demande-wizard :deep(.q-field__native),
.demande-wizard :deep(.q-field__input),
.demande-wizard :deep(input:not([type="password"])),
.demande-wizard :deep(textarea),
.demande-wizard :deep(.q-chip__content) {
  text-transform: uppercase;
}

.demande-wizard :deep(input::placeholder),
.demande-wizard :deep(textarea::placeholder) {
  text-transform: none;
}
</style>

