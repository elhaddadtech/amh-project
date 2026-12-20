<template>
  <div v-if="loading" class="flex flex-center q-pa-xl">
    <q-spinner color="primary" size="48px" />
  </div>

  <div v-else-if="iv">
    <div class="text-h6 q-mb-sm">Fiche d'intervention Installation — Installateur</div>
    <div class="text-caption text-grey-6 q-mb-md">Intervention #{{ iv.id }} - Phase {{ iv.phase }}</div>

    <q-tabs
      v-model="currentStep"
      dense
      class="q-mb-sm"
      active-color="primary"
      indicator-color="primary"
      align="left"
      outside-arrows
      mobile-arrows
      no-caps
    >
      <q-tab :name="1" label="1. PNEUS & CONTRÔLE DISQUE" />
      <q-tab :name="2" label="2. TESTS ACTIVITÉ & ESSAIS MÉTROLOGIQUES" :disable="!props.adminCorrectionMode && !step1Valid" />
      <q-tab :name="3" :label="step3TabLabel" :disable="!props.adminCorrectionMode && (!step1Valid || !step2Valid)" />
    </q-tabs>

    <q-tab-panels v-model="currentStep" animated keep-alive>
      <q-tab-panel :name="1" class="q-pa-none q-pt-sm">
        <q-card flat bordered class="q-pa-md q-mb-md">
          <div class="text-subtitle2 q-mb-sm">Présence de conflit d'intérêt</div>
          <q-option-group v-model="metadataInstallation.conflit_interet" :options="yesNoOptions" inline />
          <div v-if="metadataInstallation.conflit_interet === true" class="q-mt-sm">
            <q-btn
              dense
              flat
              color="warning"
              icon="warning"
              label="Formulaire conflit d'intérêt"
              @click="openConflictUnavailableDialog"
            />
          </div>
        </q-card>

        <q-card flat bordered class="q-pa-md q-mb-md">
          <div class="text-subtitle2 q-mb-sm">Identification des pneus</div>
          <div class="row q-col-gutter-sm">
            <q-select
              v-model="conditions.marque_pneu"
              class="col-12 col-md-6"
              outlined
              dense
              label="Marque pneu"
              emit-value
              map-options
              :options="marquePneuSelectOptions"
              :loading="marquesPneuLoading"
            />
            <q-input v-model="conditions.reference_pneu" class="col-12 col-md-6" outlined dense label="Dimension" />
          </div>
        </q-card>

        <q-banner
          v-if="!hasValue(disque.distance_parcourue)"
          rounded
          class="bg-warning text-dark q-mb-md"
          dense
        >
          <template #avatar>
            <q-icon name="info" color="warning" size="md" />
          </template>
          <span class="text-weight-medium">Kilométrage parcouru manquant</span> — saisissez-le via
          <strong>Modifier la demande</strong> (onglet Véhicule), obligatoire sur la fiche demande.
        </q-banner>
        <q-card flat bordered class="q-pa-md q-mb-md">
          <div class="text-subtitle2 q-mb-sm">Kilométrage</div>
          <div class="text-caption text-grey-7 q-mb-sm">
            <strong>Kilométrage parcouru (km)</strong> est défini sur la demande (écran « Modifier la demande ») — valeur enregistrée :
            <strong>{{ formatKmDisque(disque.distance_parcourue) }}</strong>
          </div>
          <div class="row q-col-gutter-sm">
            <DecimalMeasureInput
              :model-value="disque.kilometrage_avant"
              class="col-12 col-md-6"
              :allow-negative="false"
              label="Kilométrage avant le cycle"
              :error="kilometrageOrderInvalid && kilometrageTouched"
              :error-message="kilometrageOrderInvalid && kilometrageTouched ? kilometrageOrderErrorMessage : undefined"
              @live="(v) => { kilometrageDraft.avant = v }"
              @update:model-value="onKilometrageAvant"
              @focus="onKilometrageFocus"
              @blur="onKilometrageBlur"
            />
            <DecimalMeasureInput
              :model-value="disque.kilometrage_apres"
              class="col-12 col-md-6"
              :allow-negative="false"
              label="Kilométrage après le cycle"
              :error="kilometrageOrderInvalid && kilometrageTouched"
              :error-message="kilometrageOrderInvalid && kilometrageTouched ? kilometrageOrderErrorMessage : undefined"
              @live="(v) => { kilometrageDraft.apres = v }"
              @update:model-value="onKilometrageApres"
              @focus="onKilometrageFocus"
              @blur="onKilometrageBlur"
            />
          </div>
        </q-card>

        <q-card flat bordered class="q-pa-md">
          <div class="text-subtitle2 q-mb-sm">Contrôle disque</div>
          <div v-if="useHorloge85p7Rule" class="text-caption text-grey-7 q-mb-sm">
            Dérive d’horloge : saisir l’<strong>écart (s)</strong>.
            <strong>Conforme</strong> si l’écart est entre −{{ HORLOGE_ECART_MAX }} et {{ HORLOGE_ECART_MAX }} s (vérification automatique).
          </div>
          <div class="row q-col-gutter-sm q-mb-sm">
            <template v-if="useHorloge85p7Rule">
              <DecimalMeasureInput
                v-model="disque.horloge_valeur"
                class="col-12 col-md-6"
                label="Dérive d'horloge — écart (s)"
                :hint="horlogeEcartHint"
                signed-display
              />
              <div class="col-12 col-md-6">
                <div class="text-caption text-grey-7 q-mb-xs">Conforme (auto.)</div>
                <q-option-group :model-value="disque.horloge_conforme" :options="yesNoOptions" inline disable />
              </div>
            </template>
            <template v-else>
              <DecimalMeasureInput
                v-model="disque.horloge_valeur"
                class="col-12 col-md-4"
                label="Dérive d'horloge (valeur)"
                hint="Nombre avec virgule ou point (négatif autorisé)"
                signed-display
              />
              <div class="col-12 col-md-8">
                <div class="text-caption text-grey-7 q-mb-xs">Dérive d'horloge conforme</div>
                <q-option-group v-model="disque.horloge_conforme" :options="yesNoOptions" inline />
              </div>
            </template>
          </div>
          <div class="row q-col-gutter-sm">
            <DecimalMeasureInput
              :model-value="disque.distance_valeur"
              class="col-12 col-md-4"
              label="Distance (valeur)"
              readonly
              :hint="distanceConformiteHintText"
            />
            <div class="col-12 col-md-8">
              <div class="text-caption text-grey-7 q-mb-xs">Distance conforme (auto.)</div>
              <q-option-group :model-value="disque.distance_conforme" :options="yesNoOptions" inline disable />
            </div>
          </div>
        </q-card>
      </q-tab-panel>

      <q-tab-panel :name="2" class="q-pa-none q-pt-sm">
        <q-card flat bordered class="q-pa-md q-mb-md">
          <div class="text-subtitle2 q-mb-sm">Tests d'activité</div>
          <div class="text-caption text-grey-7 q-mb-sm">
            Ligne 1 = V max de la demande
            <strong class="q-ml-xs">({{ effectiveActiviteKmh }} km/h)</strong>
            · Ligne 2 = {{ ACTIVITE_REF_SPEED_KMH }} km/h.
            L’<strong>écart</strong> = vitesse de la ligne − valeur mesurée. Conforme si l’écart est entre
            <strong>−4 et 4</strong> km/h (inclus), sinon non conforme — calculé automatiquement.
            <span v-if="activiteVitesseKmh == null" class="q-ml-sm text-grey-6">
              (V max non renseignée sur la fiche — 125 km/h par défaut pour la ligne 1.)
            </span>
          </div>
          <div class="row text-caption text-grey-7 q-px-sm q-pb-sm install-tests-head">
            <div class="col-3">Vitesse (km/h)</div>
            <div class="col-3">Valeur mesurée</div>
            <div class="col-3">Écart (auto.)</div>
            <div class="col-3">Conforme (auto. ±4 km/h)</div>
          </div>
          <div
            v-for="(test, index) in activityTests"
            :key="test._id || `activite-${test.vitesse}-${index}`"
            class="row q-col-gutter-sm q-mb-sm items-start"
          >
            <div class="col-12 col-md-3">
              <q-input :model-value="test.vitesse_label" outlined dense readonly />
            </div>
            <DecimalMeasureInput
              :model-value="test.valeur_mesuree"
              class="col-12 col-md-3"
              label="Valeur mesurée (km/h)"
              :allow-negative="false"
              @update:model-value="(v) => onActivityMesureeUpdate(index, v)"
              @focus="onActivityValeurFocus"
              @blur="onActivityValeurBlur"
            />
            <q-input
              :model-value="test.ecart"
              class="col-12 col-md-3"
              outlined
              dense
              readonly
              type="number"
              label="Écart = V − mesurée"
            />
            <q-input
              :model-value="conformeActiviteLigne(test.conforme)"
              class="col-12 col-md-3"
              outlined
              dense
              readonly
              label="Conforme"
            />
          </div>
        </q-card>

        <q-card flat bordered class="q-pa-md">
          <div class="text-subtitle2 q-mb-sm">Essais métrologiques</div>
          <q-banner v-if="lwkReworkBannerActive" rounded dense class="bg-deep-purple-1 text-deep-purple-10 q-mb-md">
            <template #avatar>
              <q-icon name="history_edu" color="deep-purple-8" />
            </template>
            <strong>Retraitement après TEST 1000 m non conforme.</strong>
            Toutes les valeurs précédemment saisies ont été réinitialisées :
            refaites le traitement complet (conditions, contrôles, essais L/W/K).
            Les anciennes valeurs restent conservées dans l'historique de la demande
            et vos nouvelles valeurs deviendront les valeurs de référence
            après validation du nouveau test.
          </q-banner>
          <div class="text-caption text-grey-7 q-mb-sm">
            Saisir d’abord <strong>L (mm)</strong> : obligatoire <strong>strictement</strong> entre
            {{ L_UNIQUE_MIN_MM }} et {{ L_UNIQUE_MAX_MM }} mm. Si L ≥ {{ L_METRO_SEUIL_MM }} : ensuite
            <strong>uniquement W1, W2, W3, W, k</strong> (pas de Ld / Lg). Si L &lt; {{ L_METRO_SEUIL_MM }} : saisir
            <strong>Ld</strong> et             <strong>Lg</strong> ; Lm = (Ld + Lg) / 2, puis <strong>W</strong> et k.
            &nbsp;W et k : {{ W_METRO_PLAGE_TEXTE }}.
          </div>
          <div class="row q-col-gutter-sm q-mb-sm">
            <DecimalMeasureInput
              v-model="metadataInstallation.l_mm"
              class="col-12 col-md-6"
              :allow-negative="false"
              label="L (mm)"
              :rules="[ruleLPlage1000_5000]"
              lazy-rules
              @blur="onLPlageBlurAlert"
            />
          </div>
          <div v-if="metrologieCourtL" class="row q-col-gutter-sm q-mb-sm">
            <DecimalMeasureInput v-model="essais.l_ins_mm" class="col-12 col-md-3" :allow-negative="false" label="Ld (mm)" />
            <DecimalMeasureInput v-model="essais.l_cor_mm" class="col-12 col-md-3" :allow-negative="false" label="Lg (mm)" />
            <q-input :model-value="lMoyenCalc" class="col-12 col-md-3" outlined dense readonly type="text" label="Lm (mm)" />
          </div>
          <div v-if="lPlageValide" class="row q-col-gutter-sm">
            <DecimalMeasureInput
              v-model="essais.w1"
              class="col-12 col-md-3"
              :allow-negative="false"
              label="W1"
              :rules="[ruleWQuasarObligatoire]"
              lazy-rules
              @blur="() => onWBlurAlert('W1', essais.w1)"
            />
            <DecimalMeasureInput
              v-model="essais.w2"
              class="col-12 col-md-3"
              :allow-negative="false"
              label="W2"
              :rules="[ruleWQuasarObligatoire]"
              lazy-rules
              @blur="() => onWBlurAlert('W2', essais.w2)"
            />
            <DecimalMeasureInput
              v-model="essais.w3"
              class="col-12 col-md-3"
              :allow-negative="false"
              label="W3"
              :rules="[ruleWQuasarObligatoire]"
              lazy-rules
              @blur="() => onWBlurAlert('W3', essais.w3)"
            />
            <DecimalMeasureInput
              v-model="essais.w_moyen"
              class="col-12 col-md-3"
              :allow-negative="false"
              label="W moyen (imp/km)"
              hint="Valeur principale reprise dans le rapport"
              persistent-hint
              :rules="[ruleWQuasarObligatoire]"
              lazy-rules
              @blur="() => onWBlurAlert('W (moyen)', essais.w_moyen)"
            />
            <DecimalMeasureInput
              v-model="essais.k_ins"
              class="col-12 col-md-3"
              :allow-negative="false"
              label="k"
              :rules="[ruleKQuasarObligatoire]"
              lazy-rules
              @blur="onKBlurAlert"
            />
          </div>
        </q-card>
      </q-tab-panel>

      <q-tab-panel :name="3" class="q-pa-none q-pt-sm">
        <q-card v-if="adminCorrectionMode" flat bordered class="q-pa-md q-mb-md">
          <div class="text-subtitle2 q-mb-sm">Photos du véhicule</div>
          <div class="text-caption text-grey-7 q-mb-md">
            Minimum 2 photos. Sur mobile, le même champ permet la <strong>caméra</strong> ou la <strong>galerie</strong> (selon l’appareil).
          </div>

          <q-file
            outlined
            dense
            multiple
            accept="image/*"
            label="Ajouter des photos (caméra ou fichiers)"
            class="full-width q-mb-md"
            :disable="photosUploading"
            @update:model-value="onPhotoFilesPicked"
          />
          <q-btn
            v-if="showCameraButton"
            color="primary"
            outline
            icon="photo_camera"
            label="Prendre une photo"
            class="q-mb-md mobile-camera-btn"
            @click="takePhotoWithCamera"
          />

          <div v-if="selectedPhotoPreviews.length" class="q-mb-md">
            <div class="text-subtitle2 q-mb-sm">Prévisualisation des photos sélectionnées</div>
            <div class="install-photo-grid">
              <q-card v-for="(photo, index) in selectedPhotoPreviews" :key="photo.key" flat bordered class="install-photo-card">
                <q-img :src="photo.url" ratio="1.15" fit="cover" style="cursor: zoom-in" @click="openPreviewViewer(photo)" />
                <q-card-section class="q-pa-sm">
                  <div class="text-caption ellipsis">{{ photo.name }}</div>
                </q-card-section>
                <q-card-actions align="right" class="q-pt-none q-px-sm q-pb-sm">
                  <q-btn
                    flat
                    dense
                    round
                    size="sm"
                    color="primary"
                    icon="download"
                    aria-label="Télécharger l'image"
                    :disable="!photo?.url"
                    @click.stop="downloadInstallerPhoto(photo)"
                  >
                    <q-tooltip>Télécharger l'image</q-tooltip>
                  </q-btn>
                  <q-btn flat dense color="warning" icon="delete" label="Supprimer" @click="removeSelectedPhoto(index)" />
                </q-card-actions>
              </q-card>
            </div>
          </div>

          <div class="row items-center q-gutter-sm q-mb-md">
            <q-badge color="primary" outline>
              {{ photoVehiculeList.length + pendingPhotoCount }}/2 photos minimum
            </q-badge>
            <q-spinner v-if="photosUploading" color="primary" size="20px" />
          </div>
          <q-linear-progress
            :value="Math.min((photoVehiculeList.length + pendingPhotoCount) / 2, 1)"
            :color="(photoVehiculeList.length + pendingPhotoCount) >= 2 ? 'positive' : 'primary'"
            class="q-mb-md"
            rounded
          />

          <div v-if="photoVehiculeList.length" class="install-photo-grid">
            <q-card v-for="photo in photoVehiculeList" :key="photo.id" flat bordered class="install-photo-card">
              <q-img :src="photo.url" ratio="1.15" fit="cover" style="cursor: zoom-in" @click="openSavedPhotoViewer(photo)" />
              <q-card-section class="q-pa-sm">
                <div class="text-caption ellipsis">{{ photo.description || photo.type_photo || `Photo #${photo.id}` }}</div>
              </q-card-section>
              <q-card-actions align="right" class="q-pt-none q-px-sm q-pb-sm">
                <q-btn
                  flat
                  dense
                  round
                  size="sm"
                  color="primary"
                  icon="download"
                  aria-label="Télécharger l'image"
                  :disable="!photo?.url && photo?.id == null"
                  :loading="downloadingPhotoId === String(photo.id ?? '')"
                  @click.stop="downloadInstallerPhoto(photo)"
                >
                  <q-tooltip>Télécharger l'image</q-tooltip>
                </q-btn>
                <q-btn flat dense color="negative" icon="delete" label="Supprimer" :loading="deletingPhotoIds.includes(photo.id)" @click="deleteVehiclePhoto(photo)" />
              </q-card-actions>
            </q-card>
          </div>
        </q-card>

        <q-card flat bordered class="q-pa-md">
          <div class="text-subtitle2 q-mb-sm">Apposition des scellements</div>
          <div class="text-caption text-grey-7 q-mb-xs">Scellements apposés</div>
          <q-option-group v-model="scellementsApposes" :options="yesNoOptions" inline />
          <q-input v-model="plombages.observations" class="q-mt-sm" outlined dense type="textarea" autogrow label="Observations" />
        </q-card>
      </q-tab-panel>
    </q-tab-panels>

    <q-banner v-if="!currentStepValid && missingFields.length" rounded dense class="bg-warning text-dark q-mb-md">
      <strong>Champs à compléter :</strong>
      <ul class="q-ma-none q-pl-md">
        <li v-for="f in missingFields" :key="f">{{ f }}</li>
      </ul>
    </q-banner>

    <div class="row q-gutter-sm q-mt-md intervention-form-actions">
      <q-btn flat color="primary" label="Précédent" :disable="currentStep <= 1" @click="goPrev" />
      <q-btn
        v-if="currentStep < 3"
        color="primary"
        label="Suivant"
        :disable="!currentStepValid || stepping"
        :loading="stepping"
        @click="goNext"
      />
      <q-btn outline color="grey-8" :label="adminCorrectionMode ? 'Enregistrer les modifications' : 'Enregistrer brouillon'" :loading="saving" @click="handleSaveDraft" />
      <q-btn
        v-if="currentStep === 3 && !adminCorrectionMode"
        color="positive"
        label="Enregistrer"
        :loading="finishing"
        :disable="!currentStepValid || stepping || (!props.adminCorrectionMode && allMissingFields.length > 0)"
        @click="finish"
      />
      <q-btn v-if="showCloseButton" flat color="grey-8" label="Fermer" @click="$emit('close')" />

    <q-dialog v-model="missingFieldsDialogOpen">
      <q-card style="min-width: 320px; max-width: 90vw">
        <q-card-section class="row items-center q-gutter-sm">
          <q-icon name="warning" color="warning" size="26px" />
          <div class="text-subtitle1">Champs à compléter</div>
        </q-card-section>
        <q-separator />
        <q-card-section>
          <p class="text-body2 q-mb-sm">Les champs suivants ne sont pas encore remplis :</p>
          <ul class="q-ma-none q-pl-md">
            <li v-for="f in allMissingFields" :key="f">{{ f }}</li>
          </ul>
          <p class="text-caption text-grey-7 q-mt-sm">Complétez tous les onglets avant d'enregistrer.</p>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn color="primary" label="Fermer" @click="missingFieldsDialogOpen = false" />
        </q-card-actions>
      </q-card>
    </q-dialog>
    </div>

    <q-dialog v-model="conflictUnavailableDialogOpen" persistent>
      <q-card style="min-width: 420px; max-width: 95vw">
        <q-card-section class="row items-center q-gutter-sm">
          <q-icon name="warning" color="warning" size="26px" />
          <div class="text-subtitle1">Formulaire conflit d'intérêt</div>
        </q-card-section>
        <q-separator />
        <q-card-section>
          <div class="text-body2">
            Le formulaire de conflit d'intérêt n'est pas disponible pour le moment.
          </div>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat color="primary" label="Fermer" @click="conflictUnavailableDialogOpen = false" />
        </q-card-actions>
      </q-card>
    </q-dialog>
    <PhotoFullscreenViewer v-model="viewerOpen" :src="viewerUrl" :title="viewerTitle" />
  </div>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch, onBeforeUnmount } from 'vue'
import { useQuasar } from 'quasar'
import { Capacitor } from '@capacitor/core'
import { Camera, CameraResultType, CameraSource } from '@capacitor/camera'
import { useToast } from 'vue-toastification'
import http from '../../api/http'
import { useInterventionStore } from '../../stores/intervention'
import {
  ensureMarquePneuInOptions,
  marquePneuToSelectOptions,
  normalizeMarquesPneuList,
} from '../../utils/marquesPneu'
import { installationHasBlockingNonConformite } from '../../utils/interventionNonConforme'
import {
  W_METRO_PLAGE_TEXTE,
  wDansPlage2400_35000,
  kDansPlage2400_35000,
  ruleWQuasarObligatoire,
  ruleKQuasarObligatoire,
  messageToastWInvalide,
  messageToastKInvalide,
} from '../../utils/metrologieWPlage'
import {
  useHorlogeDeriveRule85p7,
  HORLOGE_DERIVE_ECART_MAX_SEC as HORLOGE_ECART_MAX,
  horlogeEcartConformiteHint,
  parseHorlogeEcartInput,
  horlogeConformeFromEcart,
  normalizeHorlogeEcartFromLegacyDisque,
} from '../../utils/controleDisqueHorloge85p7'
import DecimalMeasureInput from './DecimalMeasureInput.vue'
import {
  KILOMETRAGE_ORDER_ERROR,
  effectiveKilometrageFromDraft,
  isKilometrageOrderInvalid,
  computeDistanceValeurFromKilometrage,
} from '../../utils/controleDisqueKilometrage'
import {
  computeDistanceEcartPercentInstallateur,
  distanceConformeFromEcartPercentInstallateur,
  distanceConformiteHintInstallateur,
} from '../../utils/controleDisqueDistanceConformite'
import { formatDecimalField, normalizeControleDisqueKmForApi } from '../../utils/decimalInput'
import { computeLmFromLdLgMm, formatLmFromLdLgDisplay } from '../../utils/metrologieLm'
import PhotoFullscreenViewer from '../ui/PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const props = defineProps({
  interventionId: { type: [Number, String], required: true },
  /** V max (km/h) issue de la fiche demande / création — ligne 1 des tests d'activité (avec ligne 2 à 60 km/h) */
  activiteVitesseKmh: { type: Number, default: null },
  /** Kilométrage parcouru (km) saisi sur la demande (« Modifier la demande ») — reprise sur distance_parcourue et kilométrage avant si absent */
  distanceParcourueKmh: { type: Number, default: null },
  /** Codes prestation (demande) — règle dérive horloge 2 mesures / 85,7 s pour profils listés dans l’utilitaire */
  prestationCodes: { type: Array, default: null },
  showCloseButton: { type: Boolean, default: false },
  /** Admin via « Modifier la demande » : sauvegarde sans terminer / sans rejet auto */
  adminCorrectionMode: { type: Boolean, default: false },
})

const emit = defineEmits(['saved', 'finished', 'close'])

const toast = useToast()
const $q = useQuasar()
const ivStore = useInterventionStore()
const showCameraButton = computed(() => {
  const platform = Capacitor.getPlatform()
  return platform === 'android' || platform === 'ios'
})

const loading = ref(true)
const saving = ref(false)
const finishing = ref(false)
const stepping = ref(false)
const lastHadBlockingNonConform = ref(false)
const AUTO_REJECT_DELAY_MS = 1500
const autoRejectTimer = ref(null)
const editingKilometrage = ref(false)
const currentStep = ref(1)
const iv = ref(null)
const photoFiles = ref([])
const selectedPhotoPreviews = ref([])

const viewerOpen = ref(false)
const viewerUrl = ref('')
const viewerTitle = ref('')
const downloadingPhotoId = ref('')

function openPreviewViewer(photo) {
  if (!photo?.url) return
  viewerUrl.value = photo.url
  viewerTitle.value = photo.name || 'Prévisualisation photo'
  viewerOpen.value = true
}

function openSavedPhotoViewer(photo) {
  if (!photo?.url) return
  viewerUrl.value = photo.url
  viewerTitle.value = photo.description || photo.type_photo || `Photo #${photo.id}`
  viewerOpen.value = true
}

async function downloadInstallerPhoto(photo) {
  const key = String(photo?.id ?? '')
  if (key && downloadingPhotoId.value === key) return
  if (key) downloadingPhotoId.value = key
  try {
    await downloadPhotoFile(photo)
  } catch (e) {
    console.error('Download installer photo failed', e)
    toast.error('Impossible de télécharger cette image.')
  } finally {
    if (downloadingPhotoId.value === key) {
      downloadingPhotoId.value = ''
    }
  }
}
async function printInstallerPhoto(photo) {
  try {
    await printPhotoFile(photo)
  } catch (e) {
    console.error('Print installer photo failed', e)
    toast.error("Impossible d'imprimer cette image.")
  }
}
const deletingPhotoIds = ref([])
const photosUploading = ref(false)
const conflictUnavailableDialogOpen = ref(false)
const marquesPneu = ref([])
const marquesPneuLoading = ref(false)
/** Dernière valeur demande appliquée — permet de resynchroniser si la correction change le km parcouru. */
const lastDemandeDistanceKmApplied = ref(null)

const marquePneuSelectOptions = computed(() =>
  marquePneuToSelectOptions(ensureMarquePneuInOptions(marquesPneu.value, conditions.marque_pneu)),
)

const yesNoOptions = [
  { label: 'Oui', value: true },
  { label: 'Non', value: false },
]

const conditions = reactive({
  marque_pneu: '',
  reference_pneu: '',
})

/** Valeurs en cours de saisie (live) pour validation immédiate avant blur. */
const kilometrageDraft = reactive({ avant: undefined, apres: undefined })
const kilometrageTouched = ref(false)

const disque = reactive({
  kilometrage_avant: null,
  kilometrage_apres: null,
  distance_parcourue: null,
  horloge_valeur: null,
  horloge_valeur_2: null,
  horloge_conforme: null,
  distance_valeur: null,
  distance_conforme: null,
})

const L_METRO_SEUIL_MM = 2400
const L_UNIQUE_MIN_MM = 1000
const L_UNIQUE_MAX_MM = 5000

const essais = reactive({
  l_ins_mm: null,
  l_cor_mm: null,
  l_moyen_mm: null,
  w1: null,
  w2: null,
  w3: null,
  w_moyen: null,
  k_ins: null,
  k_cor: null,
})

const metadataInstallation = reactive({
  conflit_interet: null,
  horloge_ecart: null,
  distance_ecart: null,
  l_mm: null,
})

/** Bandeau retraitement L/W/K : visible uniquement pour le traitement Installateur. */
const lwkReworkBannerActive = computed(
  () => !props.adminCorrectionMode && iv.value?.lwk_retraitement_en_cours === true,
)

const effectivePrestationCodes = computed(() =>
  Array.isArray(props.prestationCodes) ? props.prestationCodes : [],
)

const effectiveActiviteKmh = computed(() => {
  const n = Number(props.activiteVitesseKmh)
  return Number.isFinite(n) && n > 0 ? n : 125
})

const distanceConformiteHintText = computed(() =>
  distanceConformiteHintInstallateur(effectiveActiviteKmh.value),
)

const useHorloge85p7Rule = computed(() => {
  const c = effectivePrestationCodes.value
  if (c.length === 0) return true
  return useHorlogeDeriveRule85p7(c)
})

const horlogeEcartHint = horlogeEcartConformiteHint()

function recomputeDistanceConformite() {
  const dist = disque.distance_valeur
  if (dist === null || dist === undefined || dist === '') {
    metadataInstallation.distance_ecart = null
    disque.distance_conforme = null
    return
  }
  const ecartPct = computeDistanceEcartPercentInstallateur(dist, effectiveActiviteKmh.value)
  if (ecartPct === null) {
    metadataInstallation.distance_ecart = null
    disque.distance_conforme = null
    return
  }
  metadataInstallation.distance_ecart = ecartPct
  disque.distance_conforme = distanceConformeFromEcartPercentInstallateur(ecartPct)
}

function recomputeHorlogeDerive85p7() {
  if (!useHorloge85p7Rule.value) return
  const ecart = parseHorlogeEcartInput(disque.horloge_valeur)
  if (ecart === null) {
    metadataInstallation.horloge_ecart = null
    disque.horloge_conforme = null
    return
  }
  metadataInstallation.horloge_ecart = ecart
  disque.horloge_conforme = horlogeConformeFromEcart(ecart)
}

watch(
  () => [disque.horloge_valeur, useHorloge85p7Rule.value],
  () => recomputeHorlogeDerive85p7(),
  { immediate: true },
)

watch(
  () => [disque.distance_valeur, effectiveActiviteKmh.value],
  () => recomputeDistanceConformite(),
  { immediate: true },
)

const LEGACY_ACTIVITY_SPEED_ORDER = [125, 140, 180]

const plombages = reactive({
  plombage_tachygraphe: null,
  plombage_capteur: null,
  plombage_connexions: null,
  plaque_installation_presente: null,
  plaque_installation_plombee: null,
  observations: '',
})

/**
 * Ligne 1 : V max demande. Ligne 2 : 60 km/h.
 * Écart = vitesse (nominal) − valeur mesurée. Conforme si écart ∈ [−4, 4] km/h.
 */
const ACTIVITE_REF_SPEED_KMH = 60
const CONFORME_ECART_MIN = -4
const CONFORME_ECART_MAX = 4

function recomputeEcartForActivityRow(row) {
  if (!row) return
  const c = Number(row.vitesse)
  const m = row.valeur_mesuree
  if (m === null || m === undefined || m === '' || !Number.isFinite(c) || Number.isNaN(Number(m))) {
    row.ecart = null
    row.conforme = null
    return
  }
  const mes = Number(m)
  row.ecart = Math.round((c - mes) * 100) / 100
  const e = row.ecart
  row.conforme = e >= CONFORME_ECART_MIN && e <= CONFORME_ECART_MAX
}

function conformeActiviteLigne(c) {
  if (c === true) return 'Oui'
  if (c === false) return 'Non'
  return '—'
}

function defaultActivityPair(vmax) {
  const s = Number.isFinite(Number(vmax)) && Number(vmax) > 0 ? Math.round(Number(vmax)) : 125
  return [
    {
      _id: `install-activity-${s}-0`,
      cible: String(s),
      matrix_slot: 0,
      point_test: String(s),
      test_type: 'Vitesse max',
      vitesse_label: `${s} km/h`,
      vitesse: s,
      valeur_mesuree: null,
      ecart: null,
      conforme: null,
    },
    {
      _id: `install-activity-${s}-1`,
      cible: String(s),
      matrix_slot: 1,
      point_test: String(ACTIVITE_REF_SPEED_KMH),
      test_type: 'Conduite',
      vitesse_label: `${ACTIVITE_REF_SPEED_KMH} km/h`,
      vitesse: ACTIVITE_REF_SPEED_KMH,
      valeur_mesuree: null,
      ecart: null,
      conforme: null,
    },
  ]
}

/**
 * V max + ligne 60 km/h. Migration depuis l'ancien format 1 ou 3 lignes.
 */
function normalizeActivityTestsFromApi(tests, targetKmh) {
  const speed = Number.isFinite(Number(targetKmh)) && Number(targetKmh) > 0 ? Math.round(Number(targetKmh)) : 125
  const out = defaultActivityPair(speed)

  if (!Array.isArray(tests) || tests.length === 0) {
    return out
  }

  const bySlot = (slot) => tests.find((t) => t && Number(t.matrix_slot) === slot)
  const byPoint = (v) => tests.find((t) => t && Number(t.point_test) === v)
  const byV = (v) => tests.find((t) => t && Number(t.vitesse) === v)

  let hitVmax = bySlot(0) || byPoint(speed) || byV(speed)
  let hit60 = bySlot(1) || byPoint(ACTIVITE_REF_SPEED_KMH) || byV(ACTIVITE_REF_SPEED_KMH)

  if (!hitVmax && tests.length === 3) {
    const idx = LEGACY_ACTIVITY_SPEED_ORDER.indexOf(speed)
    if (idx >= 0 && tests[idx]) hitVmax = tests[idx]
  }
  if (!hitVmax && tests.length === 1) {
    const t0 = tests[0]
    const v0 = Number(t0.vitesse)
    if (v0 === speed) hitVmax = t0
    if (v0 === ACTIVITE_REF_SPEED_KMH) hit60 = t0
  }
  if (!hitVmax && !hit60 && tests.length === 1 && tests[0]) {
    hitVmax = tests[0]
  }

  const pick = (base, hit) => {
    if (!hit) {
      recomputeEcartForActivityRow(base)
      return base
    }
    const r = { ...base }
    if (hit.cible != null && hit.cible !== '') r.cible = String(hit.cible)
    if (hit.matrix_slot != null && hit.matrix_slot !== '') r.matrix_slot = Number(hit.matrix_slot)
    if (hit.point_test != null && hit.point_test !== '') r.point_test = String(hit.point_test)
    if (hit.test_type != null && hit.test_type !== '') r.test_type = String(hit.test_type)
    const vm = hit.valeur_mesuree
    if (vm !== null && vm !== undefined && vm !== '') {
      const n = Number(vm)
      r.valeur_mesuree = Number.isFinite(n) ? n : null
    } else {
      r.valeur_mesuree = null
    }
    recomputeEcartForActivityRow(r)
    return r
  }

  return [pick({ ...out[0] }, hitVmax), pick({ ...out[1] }, hit60)]
}

function onActivityMesureeUpdate(index, v) {
  const row = activityTests.value[index]
  if (!row) return
  if (v === null || v === undefined || v === '') {
    row.valeur_mesuree = null
  } else {
    const n = typeof v === 'number' ? v : Number(v)
    row.valeur_mesuree = Number.isFinite(n) ? n : null
  }
  recomputeEcartForActivityRow(row)
}

/** Évite d’ouvrir le dialogue de rejet à chaque frappe (watch sur non-conformité) : on ne bloque qu’hors saisie. */
const activiteValeurFocusCount = ref(0)
function onActivityValeurFocus() {
  activiteValeurFocusCount.value += 1
}
function onActivityValeurBlur() {
  nextTick(() => {
    activiteValeurFocusCount.value = Math.max(0, activiteValeurFocusCount.value - 1)
  })
}

const activityTests = ref(defaultActivityPair(125))

const photoVehiculeList = computed(() => (Array.isArray(iv.value?.photos_vehicule) ? iv.value.photos_vehicule : []))

const pendingPhotoCount = computed(() => {
  const f = photoFiles.value
  if (Array.isArray(f)) return f.length
  return f ? 1 : 0
})

function getPhotoFilesArray() {
  const f = photoFiles.value
  if (Array.isArray(f)) return f.filter((file) => file instanceof File)
  return f instanceof File ? [f] : []
}
const draftKey = computed(() => `installation_intervention_draft_${props.interventionId}`)

const step3TabLabel = computed(() =>
  props.adminCorrectionMode ? '3. PHOTOS & SCELLEMENTS' : '3. SCELLEMENTS',
)

const scellementsApposes = computed({
  get: () => plombages.plombage_tachygraphe,
  set: (value) => {
    plombages.plombage_tachygraphe = value
    plombages.plombage_capteur = value
    plombages.plombage_connexions = value
    plombages.plaque_installation_presente = value
    plombages.plaque_installation_plombee = value
  },
})

const lMoyenCalc = computed(() => formatLmFromLdLgDisplay(essais.l_ins_mm, essais.l_cor_mm))

/** 1000 < L < 5000 (strict) */
function lDansPlage1000_5000(v) {
  if (v === null || v === undefined || v === '') return false
  const n = Number(v)
  if (!Number.isFinite(n)) return false
  return n > L_UNIQUE_MIN_MM && n < L_UNIQUE_MAX_MM
}

const nL = computed(() => {
  const v = metadataInstallation.l_mm
  if (v === null || v === undefined || v === '') return Number.NaN
  const n = Number(v)
  return Number.isFinite(n) ? n : Number.NaN
})

const lPlageValide = computed(() => lDansPlage1000_5000(metadataInstallation.l_mm))
const metrologieLongL = computed(() => lPlageValide.value && nL.value >= L_METRO_SEUIL_MM)
const metrologieCourtL = computed(() => lPlageValide.value && nL.value < L_METRO_SEUIL_MM)

function ruleLPlage1000_5000(v) {
  if (v === null || v === undefined || v === '') return 'L (mm) est obligatoire'
  if (lDansPlage1000_5000(v)) return true
  return `L doit être strictement entre ${L_UNIQUE_MIN_MM} et ${L_UNIQUE_MAX_MM} mm.`
}

function onLPlageBlurAlert() {
  if (lDansPlage1000_5000(metadataInstallation.l_mm)) return
  toast.error(`L doit être strictement entre ${L_UNIQUE_MIN_MM} et ${L_UNIQUE_MAX_MM} mm.`)
}

function onWBlurAlert(label, v) {
  if (wDansPlage2400_35000(v) || v === null || v === undefined || v === '') return
  toast.error(messageToastWInvalide(label))
}

function onKBlurAlert() {
  if (kDansPlage2400_35000(essais.k_ins) || essais.k_ins === null || essais.k_ins === undefined || essais.k_ins === '') return
  toast.error(messageToastKInvalide())
}

function hasValue(value) {
  return value !== null && value !== undefined && value !== ''
}

function effectiveKilometrageAvant() {
  return effectiveKilometrageFromDraft(kilometrageDraft.avant, disque.kilometrage_avant)
}

function effectiveKilometrageApres() {
  return effectiveKilometrageFromDraft(kilometrageDraft.apres, disque.kilometrage_apres)
}

const kilometrageOrderInvalid = computed(() =>
  isKilometrageOrderInvalid(effectiveKilometrageAvant(), effectiveKilometrageApres()),
)

const kilometrageOrderErrorMessage = computed(() =>
  kilometrageOrderInvalid.value ? KILOMETRAGE_ORDER_ERROR : undefined,
)

function syncDistanceValeurFromKilometrage() {
  disque.distance_valeur = computeDistanceValeurFromKilometrage(
    effectiveKilometrageAvant(),
    effectiveKilometrageApres(),
  )
}

function onKilometrageAvant(v) {
  disque.kilometrage_avant = v
  kilometrageDraft.avant = v
  syncDistanceValeurFromKilometrage()
}

function onKilometrageApres(v) {
  disque.kilometrage_apres = v
  kilometrageDraft.apres = v
  syncDistanceValeurFromKilometrage()
}

function onKilometrageFocus() {
  editingKilometrage.value = true
  if (autoRejectTimer.value) {
    clearTimeout(autoRejectTimer.value)
    autoRejectTimer.value = null
  }
}

function onKilometrageBlur() {
  editingKilometrage.value = false
  kilometrageTouched.value = true
  if (props.adminCorrectionMode) return
  if (loading.value || stepping.value || finishing.value) return
  triggerRejetSiBlocant()
}

watch(
  () => [kilometrageDraft.avant, kilometrageDraft.apres],
  () => syncDistanceValeurFromKilometrage(),
)

function formatKmDisque(v) {
  if (v === null || v === undefined || v === '') return '—'
  const s = formatDecimalField(v)
  return s !== '' ? s : '—'
}

function openConflictUnavailableDialog() {
  conflictUnavailableDialogOpen.value = true
}

function applyDistanceParcourueFromDemande() {
  const km = props.distanceParcourueKmh
  if (km == null || !Number.isFinite(Number(km))) return
  const n = Number(km)
  const prev = lastDemandeDistanceKmApplied.value

  if (!hasValue(disque.distance_parcourue) || (prev != null && Number(disque.distance_parcourue) === prev)) {
    disque.distance_parcourue = n
  }

  const avant = disque.kilometrage_avant
  if (!hasValue(avant) || (prev != null && Number(avant) === prev)) {
    onKilometrageAvant(n)
  }

  lastDemandeDistanceKmApplied.value = n
}

function revokeSelectedPhotoPreviews() {
  for (const preview of selectedPhotoPreviews.value) {
    if (preview?.url) URL.revokeObjectURL(preview.url)
  }
  selectedPhotoPreviews.value = []
}

function rebuildSelectedPhotoPreviews() {
  revokeSelectedPhotoPreviews()
  selectedPhotoPreviews.value = getPhotoFilesArray().map((file, index) => ({
    key: `${file.name || 'photo'}-${index}-${file.size || 0}`,
    name: file.name || `Photo ${index + 1}`,
    url: URL.createObjectURL(file),
  }))
}

async function uploadPhotoFile(file) {
  if (!props.interventionId || !(file instanceof File)) return null
  const fd = new FormData()
  fd.append('type_photo', 'vehicule')
  fd.append('description', `Photo véhicule - intervention ${props.interventionId}`)
  fd.append('file', file)
  const response = await ivStore.uploadPhoto(props.interventionId, fd)
  return response?.data ?? response
}

async function uploadPhotoFiles(files) {
  if (!props.interventionId || !files?.length) return 0
  photosUploading.value = true
  let uploaded = 0
  try {
    const bodies = await Promise.all(files.map((file) => uploadPhotoFile(file)))
    const currentPhotos = Array.isArray(iv.value?.photos_vehicule) ? [...iv.value.photos_vehicule] : []
    for (const body of bodies) {
      if (body?.id) {
        uploaded += 1
        currentPhotos.push(body)
      }
    }
    if (uploaded > 0) {
      iv.value = { ...(iv.value || {}), photos_vehicule: currentPhotos }
      if (ivStore.current && Number(ivStore.current.id) === Number(props.interventionId)) {
        ivStore.current = { ...ivStore.current, photos_vehicule: currentPhotos }
      }
      emit('saved')
    }
    return uploaded
  } finally {
    photosUploading.value = false
  }
}

async function uploadPendingVehiclePhotos() {
  const files = getPhotoFilesArray()
  if (!files.length) return 0
  const uploaded = await uploadPhotoFiles(files)
  if (uploaded > 0) {
    photoFiles.value = []
    revokeSelectedPhotoPreviews()
  }
  return uploaded
}

async function onPhotoFilesPicked(value) {
  const incoming = (Array.isArray(value) ? value : value ? [value] : []).filter(
    (file) => file instanceof File,
  )
  if (!incoming.length) return

  photoFiles.value = [...getPhotoFilesArray(), ...incoming]
  rebuildSelectedPhotoPreviews()

  try {
    const uploaded = await uploadPhotoFiles(incoming)
    if (uploaded > 0) {
      photoFiles.value = getPhotoFilesArray().filter(
        (file) =>
          !incoming.some(
            (f) => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified,
          ),
      )
      rebuildSelectedPhotoPreviews()
      toast.success(uploaded === 1 ? 'Photo enregistrée.' : `${uploaded} photo(s) enregistrée(s).`)
    }
  } catch (error) {
    toast.error(error?.response?.data?.message || 'Téléversement photo impossible.')
  }
}

function isCameraCancelError(error) {
  const msg = String(error?.message || error || '').toLowerCase()
  return msg.includes('cancel') || msg.includes('user cancelled') || msg.includes('no image selected')
}

async function photoToFileFromWebPath(webPath, format) {
  const response = await fetch(webPath)
  const blob = await response.blob()
  const normalizedExt = String(format || 'jpeg').toLowerCase()
  const ext = normalizedExt === 'jpeg' ? 'jpg' : normalizedExt
  const mime = blob.type || `image/${normalizedExt === 'jpg' ? 'jpeg' : normalizedExt}`
  return new File([blob], `camera_${Date.now()}.${ext}`, {
    type: mime,
    lastModified: Date.now(),
  })
}

async function takePhotoWithCamera() {
  try {
    const photo = await Camera.getPhoto({
      source: CameraSource.Camera,
      resultType: CameraResultType.Uri,
      quality: 80,
      correctOrientation: true,
    })
    if (!photo?.webPath) {
      toast.warning('Photo non disponible.')
      return
    }
    const file = await photoToFileFromWebPath(photo.webPath, photo.format)
    photoFiles.value = [...getPhotoFilesArray(), file]
    rebuildSelectedPhotoPreviews()
    try {
      const uploaded = await uploadPhotoFiles([file])
      if (uploaded > 0) {
        photoFiles.value = getPhotoFilesArray().filter((f) => f !== file)
        rebuildSelectedPhotoPreviews()
        toast.success('Photo enregistrée.')
      }
    } catch (error) {
      toast.error(error?.response?.data?.message || 'Téléversement photo impossible.')
    }
  } catch (error) {
    if (isCameraCancelError(error)) return
    toast.error("Impossible d'ouvrir la caméra.")
  }
}

function removeSelectedPhoto(index) {
  const files = getPhotoFilesArray()
  files.splice(index, 1)
  photoFiles.value = files
  rebuildSelectedPhotoPreviews()
}

/** Renvoi après TEST 1000 m non conforme : TOUTES les saisies repartent de zéro
 * pour l'Installateur (les anciennes valeurs restent dans essais_lwk_historiques). */
function installateurRetraitementActif(row) {
  return !!row && !props.adminCorrectionMode && row.lwk_retraitement_en_cours === true
}

function hydrateFromIntervention() {
  const row = iv.value
  if (!row) return

  if (installateurRetraitementActif(row)) {
    // Réinitialisation complète : formulaire comme au premier traitement.
    Object.assign(conditions, initialState.conditions)
    Object.assign(disque, initialState.disque)
    Object.assign(essais, initialState.essais)
    Object.assign(metadataInstallation, initialState.metadataInstallation)
    Object.assign(plombages, initialState.plombages)
    kilometrageDraft.avant = undefined
    kilometrageDraft.apres = undefined
    kilometrageTouched.value = false
    editingKilometrage.value = false
    syncDistanceValeurFromKilometrage()
    recomputeHorlogeDerive85p7()
    recomputeDistanceConformite()
    activityTests.value = normalizeActivityTestsFromApi([], effectiveActiviteKmh.value)
    return
  }

  Object.assign(conditions, row.conditions_prealable || {})
  Object.assign(disque, row.controle_disque || {})
  kilometrageDraft.avant = undefined
  kilometrageDraft.apres = undefined
  kilometrageTouched.value = false
  editingKilometrage.value = false
  syncDistanceValeurFromKilometrage()
  Object.assign(essais, row.essais_metrologique || {})

  const meta = row.metadata_vai || {}
  if (useHorlogeDeriveRule85p7(effectivePrestationCodes.value)) {
    normalizeHorlogeEcartFromLegacyDisque(disque, meta.controle_disque_horloge_ecart)
  }
  metadataInstallation.conflit_interet = meta.conflit_interet ?? null
  metadataInstallation.horloge_ecart = meta.controle_disque_horloge_ecart ?? null
  metadataInstallation.distance_ecart = meta.controle_disque_distance_ecart ?? null
  recomputeHorlogeDerive85p7()
  recomputeDistanceConformite()
  const rawL = meta.installation_l_mm
  const nInst = rawL === null || rawL === undefined || rawL === '' ? Number.NaN : Number(rawL)
  const nLm = essais.l_moyen_mm == null || essais.l_moyen_mm === '' ? Number.NaN : Number(essais.l_moyen_mm)
  if (rawL != null && !Number.isNaN(nInst) && nInst > L_UNIQUE_MIN_MM && nInst < L_UNIQUE_MAX_MM) {
    metadataInstallation.l_mm = rawL
  } else if (Number.isFinite(nLm) && nLm > L_UNIQUE_MIN_MM && nLm < L_METRO_SEUIL_MM) {
    /* Données deux points : rebrancher sur L < 2400 pour afficher Ld, Lg */
    metadataInstallation.l_mm = nLm
  } else {
    metadataInstallation.l_mm = null
  }

  Object.assign(plombages, row.plombages_controle || {})

  const tests = Array.isArray(row.controle_disque?.tests_activite) ? row.controle_disque.tests_activite : []
  activityTests.value = normalizeActivityTestsFromApi(tests, effectiveActiviteKmh.value)
}

/** Instantané des valeurs par défaut du formulaire, capturé à l'initialisation. */
const initialState = {
  conditions: { ...conditions },
  disque: { ...disque },
  essais: { ...essais },
  metadataInstallation: { ...metadataInstallation },
  plombages: { ...plombages },
}

function applyDraftIfExists() {
  if (props.adminCorrectionMode) return
  if (iv.value && installateurRetraitementActif(iv.value)) {
    // Brouillon périmé après renvoi : on le purge, tout repart de zéro.
    localStorage.removeItem(draftKey.value)
    return
  }
  const raw = localStorage.getItem(draftKey.value)
  if (!raw) return
  try {
    const draft = JSON.parse(raw)
    if (draft.currentStep) currentStep.value = draft.currentStep
    if (draft.conditions) Object.assign(conditions, draft.conditions)
    if (draft.disque) {
      Object.assign(disque, draft.disque)
      kilometrageDraft.avant = undefined
      kilometrageDraft.apres = undefined
      syncDistanceValeurFromKilometrage()
    }
    if (draft.essais) Object.assign(essais, draft.essais)
    if (draft.metadataInstallation) Object.assign(metadataInstallation, draft.metadataInstallation)
    if (draft.plombages) Object.assign(plombages, draft.plombages)
    if (Array.isArray(draft.activityTests) && draft.activityTests.length) {
      activityTests.value = normalizeActivityTestsFromApi(draft.activityTests, effectiveActiviteKmh.value)
    }
  } catch {
    localStorage.removeItem(draftKey.value)
  }
}

function saveDraftLocal() {
  if (props.adminCorrectionMode) return
  localStorage.setItem(
    draftKey.value,
    JSON.stringify({
      currentStep: currentStep.value,
      conditions: { ...conditions },
      disque: { ...disque },
      essais: { ...essais },
      metadataInstallation: { ...metadataInstallation },
      plombages: { ...plombages },
      activityTests: activityTests.value,
    }),
  )
}

const horlogeStep1Ok = computed(() => {
  if (useHorloge85p7Rule.value) {
    return (
      hasValue(disque.horloge_valeur) &&
      metadataInstallation.horloge_ecart != null &&
      (disque.horloge_conforme === true || disque.horloge_conforme === false)
    )
  }
  return hasValue(disque.horloge_valeur) && (disque.horloge_conforme === true || disque.horloge_conforme === false)
})

const step1Valid = computed(
  () =>
    hasValue(conditions.marque_pneu) &&
    hasValue(conditions.reference_pneu) &&
    metadataInstallation.conflit_interet !== null &&
    hasValue(disque.kilometrage_avant) &&
    hasValue(disque.kilometrage_apres) &&
    !kilometrageOrderInvalid.value &&
    hasValue(disque.distance_parcourue) &&
    horlogeStep1Ok.value &&
    hasValue(disque.distance_valeur) &&
    metadataInstallation.distance_ecart != null &&
    (disque.distance_conforme === true || disque.distance_conforme === false),
)

const step2Valid = computed(() => {
  if (
    !activityTests.value.every(
      (x) => hasValue(x.valeur_mesuree) && hasValue(x.ecart) && (x.conforme === true || x.conforme === false),
    )
  ) {
    return false
  }
  if (!lDansPlage1000_5000(metadataInstallation.l_mm)) return false
  if (!metrologieLongL.value) {
    if (
      !hasValue(essais.l_ins_mm) ||
      !hasValue(essais.l_cor_mm) ||
      !hasValue(lMoyenCalc.value)
    ) {
      return false
    }
  }
  if (
    !hasValue(essais.w1) ||
    !hasValue(essais.w2) ||
    !hasValue(essais.w3) ||
    !hasValue(essais.w_moyen) ||
    !hasValue(essais.k_ins)
  ) {
    return false
  }
  if (![essais.w1, essais.w2, essais.w3, essais.w_moyen].every((v) => wDansPlage2400_35000(v))) return false
  if (!kDansPlage2400_35000(essais.k_ins)) return false
  return true
})

const step3Valid = computed(() => {
  const scellementsOk = scellementsApposes.value !== null
  if (!props.adminCorrectionMode) return scellementsOk
  return photoVehiculeList.value.length + pendingPhotoCount.value >= 2 && scellementsOk
})

const currentStepValid = computed(() => {
  if (props.adminCorrectionMode) return true
  if (currentStep.value === 1) return step1Valid.value
  if (currentStep.value === 2) return step2Valid.value
  return step3Valid.value
})

function missingFieldsForStep(step) {
  const list = []
  if (step === 1) {
    if (!hasValue(conditions.marque_pneu)) list.push('Marque pneu')
    if (!hasValue(conditions.reference_pneu)) list.push('Dimension')
    if (metadataInstallation.conflit_interet === null) list.push('Présence de conflit d\'intérêt')
    if (!hasValue(disque.kilometrage_avant)) list.push('Kilométrage avant')
    if (!hasValue(disque.kilometrage_apres)) list.push('Kilométrage après')
    if (kilometrageOrderInvalid.value) list.push('Ordre des kilométrages')
    if (!hasValue(disque.distance_parcourue)) list.push('Distance parcourue')
    if (!horlogeStep1Ok.value) list.push("Dérive d'horloge")
    if (!hasValue(disque.distance_valeur)) list.push('Distance (valeur)')
    if (metadataInstallation.distance_ecart == null) list.push('Écart distance')
    if (!(disque.distance_conforme === true || disque.distance_conforme === false)) list.push('Distance conforme')
  } else if (step === 2) {
    if (!activityTests.value.every((x) => hasValue(x.valeur_mesuree) && (x.conforme === true || x.conforme === false))) list.push("Tests d'activité (toutes les lignes)")
    if (!lDansPlage1000_5000(metadataInstallation.l_mm)) list.push('L (mm)')
    if (!metrologieLongL.value) {
      if (!hasValue(essais.l_ins_mm)) list.push('Ld (mm)')
      if (!hasValue(essais.l_cor_mm)) list.push('Lg (mm)')
    }
    if (!hasValue(essais.w1)) list.push('W1')
    if (!hasValue(essais.w2)) list.push('W2')
    if (!hasValue(essais.w3)) list.push('W3')
    if (!hasValue(essais.w_moyen)) list.push('W moyen')
    if (!hasValue(essais.k_ins)) list.push('k')
  } else {
    if (photoVehiculeList.value.length + pendingPhotoCount.value < 2) list.push('Photos du véhicule (minimum 2)')
    if (scellementsApposes.value === null) list.push('Scellements apposés')
  }
  return list
}

const missingFields = computed(() => {
  if (props.adminCorrectionMode) return []
  return missingFieldsForStep(currentStep.value)
})

const allMissingFields = computed(() => {
  if (props.adminCorrectionMode) return []
  const out = []
  const labels = ['Onglet 1', 'Onglet 2', 'Onglet 3']
  for (let s = 1; s <= 3; s++) {
    const fields = missingFieldsForStep(s)
    if (fields.length) {
      for (const f of fields) out.push(`${labels[s - 1]} : ${f}`)
    }
  }
  return out
})

function toInstallateurActivityPayloadRow(row, index) {
  const vitesse = Number(row?.vitesse)
  const safeVitesse = Number.isFinite(vitesse) ? Math.round(vitesse * 100) / 100 : null
  const cible = String(Math.round(effectiveActiviteKmh.value))
  const slot = Number.isFinite(Number(row?.matrix_slot)) ? Number(row.matrix_slot) : index
  const pointTest = row?.point_test != null && row.point_test !== ''
    ? String(row.point_test)
    : (safeVitesse != null ? String(safeVitesse) : null)
  const testType = row?.test_type || (index === 0 ? 'Vitesse max' : 'Conduite')

  return {
    cible,
    vitesse_cible: Number(effectiveActiviteKmh.value),
    matrix_slot: slot,
    point_test: pointTest,
    test_type: testType,
    vitesse: safeVitesse,
    vitesse_label: row?.vitesse_label || (safeVitesse != null ? `${safeVitesse} km/h` : null),
    duree: row?.duree ?? null,
    activite: `${testType} — point ${pointTest || '—'} km/h`,
    valeur_mesuree: row?.valeur_mesuree ?? null,
    ecart: row?.ecart ?? null,
    conforme: row?.conforme ?? null,
  }
}

function buildPayload() {
  const n = Number(metadataInstallation.l_mm)
  const isLong = lDansPlage1000_5000(metadataInstallation.l_mm) && n >= L_METRO_SEUIL_MM
  const lMoyenShort = isLong ? null : computeLmFromLdLgMm(essais.l_ins_mm, essais.l_cor_mm)
  const lPourEssaisMoyen = isLong
    ? (Number.isFinite(n) ? n : null)
    : lMoyenShort
  /** L saisie — ne pas la confondre avec Lm enregistré dans essais. */
  const lInstallationSaisie =
    lDansPlage1000_5000(metadataInstallation.l_mm) && Number.isFinite(n) ? n : null
  const wMoyenValue = hasValue(essais.w_moyen) ? essais.w_moyen : null
  const wInsValue = hasValue(essais.w_ins) ? essais.w_ins : wMoyenValue
  const wCorValue = hasValue(essais.w_cor) ? essais.w_cor : wMoyenValue
  return {
    conditions_prealable: {
      marque_pneu: conditions.marque_pneu,
      reference_pneu: conditions.reference_pneu,
    },
    controle_disque: normalizeControleDisqueKmForApi({
      kilometrage_avant: disque.kilometrage_avant,
      kilometrage_apres: disque.kilometrage_apres,
      distance_parcourue: disque.distance_parcourue,
      horloge_valeur: disque.horloge_valeur,
      horloge_valeur_2: null,
      horloge_conforme: disque.horloge_conforme,
      distance_valeur: disque.distance_valeur,
      distance_conforme: disque.distance_conforme,
      tests_activite: activityTests.value.map((x, index) => toInstallateurActivityPayloadRow(x, index)),
    }),
    essais_metrologique: {
      l_ins_mm: isLong ? null : essais.l_ins_mm,
      l_cor_mm: isLong ? null : essais.l_cor_mm,
      l_moyen_mm: lPourEssaisMoyen,
      w1: essais.w1,
      w2: essais.w2,
      w3: essais.w3,
      w_moyen: wMoyenValue,
      w_ins: wInsValue,
      w_cor: wCorValue,
      k_ins: essais.k_ins,
      k_cor: essais.k_ins,
    },
    plombages_controle: { ...plombages },
    metadata_vai: {
      conflit_interet: metadataInstallation.conflit_interet,
      horloge_ecart: metadataInstallation.horloge_ecart,
      controle_disque_horloge_ecart: metadataInstallation.horloge_ecart,
      controle_disque_distance_ecart: metadataInstallation.distance_ecart,
      installation_l_mm: isLong ? lPourEssaisMoyen : lInstallationSaisie,
    },
  }
}

watch(
  () => metadataInstallation.conflit_interet,
  (v) => {
    if (v === true) openConflictUnavailableDialog()
  },
)

async function loadMarquesPneu() {
  marquesPneuLoading.value = true
  try {
    const { data } = await http.get('/marques-pneu', { params: { actif_only: 1 }, skipLoadingBar: true })
    marquesPneu.value = normalizeMarquesPneuList(data)
  } catch {
    marquesPneu.value = []
  } finally {
    marquesPneuLoading.value = false
  }
}

async function load() {
  if (!props.interventionId) return
  loading.value = true
  try {
    await loadMarquesPneu()
    iv.value = await ivStore.fetchOne(props.interventionId)
    lastDemandeDistanceKmApplied.value = null
    hydrateFromIntervention()
    applyDraftIfExists()
    applyDistanceParcourueFromDemande()
    await nextTick()
    lastHadBlockingNonConform.value = hasBlockingNonConformiteInstallation()
  } finally {
    loading.value = false
  }
}

const missingFieldsDialogOpen = ref(false)

function handleSaveDraft() {
  if (allMissingFields.value.length > 0) {
    missingFieldsDialogOpen.value = true
    return
  }
  saveDraft()
}

async function saveDraft() {
  saving.value = true
  try {
    if (props.adminCorrectionMode && pendingPhotoCount.value > 0) {
      await uploadPendingVehiclePhotos()
    }
    await persistCurrentDraft()
    toast.success(
      props.adminCorrectionMode
        ? 'Modifications enregistrées dans la base de données'
        : 'Brouillon enregistré',
    )
  } catch (error) {
    toast.error(error?.response?.data?.message || "Erreur lors de l'enregistrement")
  } finally {
    saving.value = false
  }
}

async function persistCurrentDraft() {
  const saved = await ivStore.save(props.interventionId, buildPayload())
  if (saved) {
    iv.value = saved
    hydrateFromIntervention()
  }
  if (!props.adminCorrectionMode) saveDraftLocal()
  emit('saved')
  return saved
}

async function deleteVehiclePhoto(photo) {
  if (!photo?.id) return
  deletingPhotoIds.value = [...deletingPhotoIds.value, photo.id]
  try {
    await ivStore.deletePhoto(photo.id)
    await load()
    toast.success('Photo supprimée')
    emit('saved')
  } catch (error) {
    toast.error(error?.response?.data?.message || 'Suppression impossible')
  } finally {
    deletingPhotoIds.value = deletingPhotoIds.value.filter((id) => id !== photo.id)
  }
}

function promptMotifRejetTerrain() {
  return new Promise((resolve) => {
    $q.dialog({
      title: 'Rejet pour non-conformité',
      message:
        'Un motif de rejet est obligatoire (texte libre). La demande passera au statut « Rejetée » et le traitement sera arrêté — les étapes suivantes ne sont plus nécessaires.',
      prompt: {
        model: '',
        type: 'textarea',
        attrs: { rows: 5 },
      },
      cancel: true,
      persistent: true,
    })
      .onOk((val) => resolve(String(val ?? '').trim()))
      .onCancel(() => resolve(''))
      .onDismiss(() => resolve(''))
  })
}

function hasBlockingNonConformiteInstallation() {
  return installationHasBlockingNonConformite({
    disque,
    activityTests,
    plombages,
  })
}

async function handleNonConformiteRejet() {
  const motif = await promptMotifRejetTerrain()
  if (!motif) {
    toast.warning('Rejet annulé : le motif est obligatoire.')
    return false
  }
  const payload = buildPayload()
  await ivStore.save(props.interventionId, payload)
  await ivStore.rejeterDemande(props.interventionId, { description: motif })
  localStorage.removeItem(draftKey.value)
  toast.warning('Demande rejetée pour non-conformité')
  emit('finished', iv.value)
  return true
}

async function finish() {
  finishing.value = true
  try {
    if (hasBlockingNonConformiteInstallation()) {
      await handleNonConformiteRejet()
      return
    }
    if (props.adminCorrectionMode && pendingPhotoCount.value > 0) {
      await uploadPendingVehiclePhotos()
    }
    if (props.adminCorrectionMode) {
      const photoCount = photoVehiculeList.value.length + pendingPhotoCount.value
      if (photoCount < 2 || scellementsApposes.value === null) {
        toast.warning('Au moins 2 photos du véhicule et la question sur les scellements sont obligatoires.')
        return
      }
    } else if (scellementsApposes.value === null) {
      toast.warning('Indiquez si les scellements ont été apposés.')
      return
    }
    await ivStore.save(props.interventionId, buildPayload())
    await ivStore.terminer(props.interventionId)
    localStorage.removeItem(draftKey.value)
    toast.success("Intervention d'installation enregistrée avec succès")
    emit('finished', iv.value)
  } catch (error) {
    toast.error(error?.response?.data?.message || "Erreur lors de l'enregistrement")
  } finally {
    finishing.value = false
  }
}

function goPrev() {
  if (currentStep.value > 1) currentStep.value -= 1
}

async function goNext() {
  if (!currentStepValid.value || currentStep.value >= 3) return
  if (hasBlockingNonConformiteInstallation()) {
    stepping.value = true
    try {
      const rejected = await handleNonConformiteRejet()
      if (!rejected) return
    } catch (error) {
      toast.error(error?.response?.data?.message || 'Erreur lors du rejet')
      return
    } finally {
      stepping.value = false
      lastHadBlockingNonConform.value = hasBlockingNonConformiteInstallation()
    }
  }
  currentStep.value += 1
}

/**
 * Déclenche le rejet pour non-conformité à la sortie d'un champ (blur).
 * Ouvre la modal « Rejet pour non-conformité » seulement si une non-conformité
 * bloquante est effectivement détectée.
 */
async function triggerRejetSiBlocant() {
  if (props.adminCorrectionMode) return
  if (!hasBlockingNonConformiteInstallation()) return
  if (autoRejectTimer.value) {
    clearTimeout(autoRejectTimer.value)
    autoRejectTimer.value = null
  }
  if (loading.value || stepping.value || finishing.value) return
  stepping.value = true
  try {
    const rejected = await handleNonConformiteRejet()
    if (rejected) lastHadBlockingNonConform.value = true
  } catch (error) {
    toast.error(error?.response?.data?.message || 'Erreur lors du rejet')
  } finally {
    stepping.value = false
  }
}

watch(
  () => props.distanceParcourueKmh,
  () => {
    if (loading.value) return
    applyDistanceParcourueFromDemande()
  },
)

watch(
  () => hasBlockingNonConformiteInstallation(),
  async (has) => {
    if (props.adminCorrectionMode) return
    if (loading.value || stepping.value || finishing.value) return
    // Tant que l'installateur saisit encore le kilométrage, on ne bloque pas
    // la saisie : le rejet sera évalué à la sortie du champ (blur).
    if (editingKilometrage.value) return
    const had = lastHadBlockingNonConform.value
    if (has && !had) {
      lastHadBlockingNonConform.value = true
      if (autoRejectTimer.value) clearTimeout(autoRejectTimer.value)
      autoRejectTimer.value = setTimeout(() => {
        autoRejectTimer.value = null
        triggerRejetSiBlocant()
      }, AUTO_REJECT_DELAY_MS)
    } else {
      if (!has && autoRejectTimer.value) {
        clearTimeout(autoRejectTimer.value)
        autoRejectTimer.value = null
      }
      lastHadBlockingNonConform.value = has
    }
  },
)

watch(
  () => currentStep.value,
  (next, prev) => {
    if (prev && next !== prev) saveDraftLocal()
  },
)

watch(
  () => props.interventionId,
  () => load(),
  { immediate: true },
)

/** Quand la fiche demande fournit la V max après coup, ré-aligner les lignes sur les données persistées */
watch(effectiveActiviteKmh, (km) => {
  if (loading.value || !iv.value) return
  const raw = Array.isArray(iv.value.controle_disque?.tests_activite) ? iv.value.controle_disque.tests_activite : []
  activityTests.value = normalizeActivityTestsFromApi(raw, km)
})

onBeforeUnmount(() => {
  if (autoRejectTimer.value) clearTimeout(autoRejectTimer.value)
  revokeSelectedPhotoPreviews()
})
</script>

<style scoped lang="scss">
.install-tests-head {
  font-weight: 600;
}

.install-photo-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 280px));
  gap: 16px;
}

.install-photo-card {
  overflow: hidden;
}

@media (max-width: 1023px) {
  /* Cibles tactiles plus grandes sur mobile/tablette */
  .q-field--dense .q-field__control,
  .q-btn--dense {
    min-height: 44px;
  }
  .q-field__input,
  .q-select__input {
    font-size: 16px;
  }
  .mobile-camera-btn {
    width: 100%;
    min-height: 48px;
    font-size: 16px;
  }
  /* Boutons d'action en pied de formulaire */
  .q-btn:not(.q-btn--round) {
    min-height: 44px;
  }
  .intervention-form-actions {
    padding-bottom: calc(16px + env(safe-area-inset-bottom, 0px));
  }
}
</style>
