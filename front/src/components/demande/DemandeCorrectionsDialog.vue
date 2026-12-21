<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    :maximized="hasInterventionTabs"
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <q-card class="column no-wrap" :class="hasInterventionTabs ? 'corr-shell corr-shell--wide' : 'corr-shell'">
      <q-card-section class="corr-head row items-center no-wrap q-px-md q-py-sm">
        <q-icon name="edit_note" size="28px" color="primary" class="q-mr-sm" />
        <div class="column" style="min-width: 0">
          <div class="text-h6 ellipsis">Modifier la demande</div>
          <div v-if="demande?.numero_ordre_service || demande?.numero_demande" class="text-caption corr-head-sub ellipsis">
            {{ demande.numero_ordre_service || demande.numero_demande }} · comparez l’état actuel puis modifiez si besoin
          </div>
          <div v-if="isAdminRole && hasInterventionTabs" class="text-caption corr-head-hint q-mt-xs">
            Onglets Installateur / Vérification : données saisies sur le terrain (mesures, contrôles, photos).
          </div>
          <div class="text-caption corr-head-hint q-mt-xs">
            Fermez avec ✕ ou « Annuler » — le clic à l’extérieur ne ferme pas la fenêtre.
          </div>
        </div>
        <q-space />
        <q-btn flat round dense icon="close" aria-label="Fermer" @click="close" />
      </q-card-section>

      <q-separator />

      <template v-if="!demande">
        <q-card-section class="text-grey-7">Aucune demande chargée.</q-card-section>
      </template>

      <template v-else>
        <q-tabs
          v-model="tab"
          dense
          align="justify"
          class="corr-tabs q-px-xs"
          active-color="primary"
          indicator-color="primary"
          narrow-indicator
          outside-arrows
          mobile-arrows
        >
          <q-tab v-if="showClientTab" name="1" class="corr-tab">
            <div class="column items-center q-py-xs">
              <q-icon name="person" size="20px" />
              <span class="text-caption text-weight-medium">1 · Information client</span>
            </div>
          </q-tab>
          <q-tab name="2" class="corr-tab">
            <div class="column items-center q-py-xs">
              <q-icon name="directions_car" size="20px" />
              <span class="text-caption text-weight-medium">2 · Information véhicule</span>
            </div>
          </q-tab>
          <q-tab name="3" class="corr-tab">
            <div class="column items-center q-py-xs">
              <q-icon name="speed" size="20px" />
              <span class="text-caption text-weight-medium">{{ chronoTabLabel }}</span>
            </div>
          </q-tab>
          <q-tab v-if="showInstallationTab" name="installation" class="corr-tab">
            <div class="column items-center q-py-xs">
              <q-icon name="engineering" size="20px" />
              <span class="text-caption text-weight-medium">{{ installationTabLabel }}</span>
            </div>
          </q-tab>
          <q-tab v-if="showVerificationTab" name="verification" class="corr-tab">
            <div class="column items-center q-py-xs">
              <q-icon name="fact_check" size="20px" />
              <span class="text-caption text-weight-medium">{{ verificationTabLabel }}</span>
            </div>
          </q-tab>
        </q-tabs>

        <q-separator />

        <q-card-section class="corr-body col scroll q-pa-md">
          <q-tab-panels v-model="tab" animated swipeable class="corr-panels bg-transparent">
            <q-tab-panel v-if="showClientTab" name="1" class="q-pa-none">
              <div class="column q-gutter-y-md">
                <q-card flat bordered class="corr-ref-card">
                  <q-card-section class="q-py-sm q-px-md">
                    <div class="text-subtitle2 row items-center q-gutter-xs q-mb-sm">
                      <q-icon name="visibility" color="primary" size="20px" />
                      État actuel — information client
                    </div>
                    <q-markup-table flat bordered dense wrap-cells class="corr-table">
                      <tbody>
                        <tr v-for="row in snapshotClientRows" :key="row.k">
                          <th class="text-left corr-th">{{ row.k }}</th>
                          <td class="corr-td">{{ row.v }}</td>
                        </tr>
                      </tbody>
                    </q-markup-table>
                  </q-card-section>
                </q-card>

                <div class="text-subtitle2 text-primary q-mb-xs">Modifier — information client</div>

                <div class="row q-col-gutter-md">
                  <div class="col-12">
                    <q-select
                      v-model="form.client_id"
                      outlined
                      dense
                      label="Rechercher un client existant"
                      :options="clientOptions"
                      option-value="id"
                      option-label="nom"
                      emit-value
                      map-options
                      clearable
                      :loading="clientsLoading"
                      behavior="menu"
                      popup-content-class="corr-select-popup"
                      hint="Les champs ci-dessous reprennent les valeurs de la demande ; ajustez-les si besoin"
                      @update:model-value="onClientSelectChange"
                    />
                  </div>
                  <div class="col-12">
                    <q-input v-model="form.client.nom" outlined dense label="Nom du client *" />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input v-model="form.client.cin" outlined dense label="CIN" />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input v-model="form.client.telephone" outlined dense label="Téléphone *" />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input v-model="form.client.contact_personne" outlined dense label="Personne à contacter" />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input v-model="form.client.email" outlined dense label="E-mail" />
                  </div>
                  <div class="col-12">
                    <q-input v-model="form.client.adresse" outlined dense type="textarea" label="Adresse" rows="2" />
                  </div>
                </div>
              </div>
            </q-tab-panel>

            <q-tab-panel name="2" class="q-pa-none">
              <div class="column q-gutter-y-md">
                <q-card flat bordered class="corr-ref-card">
                  <q-card-section class="q-py-sm q-px-md">
                    <div class="text-subtitle2 row items-center q-gutter-xs q-mb-sm">
                      <q-icon name="visibility" color="primary" size="20px" />
                      État actuel — véhicule
                    </div>
                    <q-markup-table flat bordered dense wrap-cells class="corr-table">
                      <tbody>
                        <tr v-for="row in snapshotVehiculeRows" :key="row.k">
                          <th class="text-left corr-th">{{ row.k }}</th>
                          <td class="corr-td">{{ row.v }}</td>
                        </tr>
                      </tbody>
                    </q-markup-table>
                  </q-card-section>
                </q-card>

                <div class="text-subtitle2 text-primary q-mb-xs">Modifier</div>

                <q-banner
                  v-if="fieldTechReverificationMode"
                  rounded
                  dense
                  class="corr-warn-banner q-mb-sm"
                >
                  Saisissez à nouveau <strong>toutes les données du véhicule</strong> (marque, propriétaire,
                  immatriculation, N° de châssis, date de MEC, type) — identiques à la création de la demande.
                </q-banner>

                <q-banner
                  v-if="isFieldTechRole && !requiresFieldTechReverification"
                  rounded
                  dense
                  class="corr-info-banner q-mb-sm"
                >
                  Les champs sont <strong>préremplis</strong> avec l’état actuel — modifiez ce qui est nécessaire.
                </q-banner>

                <div class="row q-col-gutter-md">
                  <div v-if="!isFieldTechRole" class="col-12">
                    <q-select
                      v-model="form.vehicule_id"
                      outlined
                      dense
                      label="Rechercher un véhicule existant"
                      :options="vehiculeOptions"
                      option-value="id"
                      :option-label="vehiculeOptionLabel"
                      emit-value
                      map-options
                      clearable
                      :loading="vehiculesLoading"
                      :disable="!form.client_id"
                      behavior="menu"
                      popup-content-class="corr-select-popup"
                      hint="Sans client sélectionné, liez d’abord un client à l’onglet 1"
                      @update:model-value="onVehiculeSelectChange"
                    />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input
                      v-model="form.vehicule.marque"
                      outlined
                      dense
                      label="Marque *"
                    />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input v-model="form.vehicule.proprietaire" outlined dense label="Propriétaire du véhicule *" />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input
                      v-model="form.vehicule.immatriculation"
                      outlined
                      dense
                      label="Immatriculation *"
                    />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input
                      :model-value="form.vehicule.numero_chassis"
                      outlined
                      dense
                      label="N° du châssis *"
                      @update:model-value="(val) => { form.vehicule.numero_chassis = sanitizeChassisVinInput(val) }"
                      @blur="form.vehicule.numero_chassis = normalizeChassisVinForStorage(form.vehicule.numero_chassis)"
                    />
                  </div>
                  <div class="col-12 col-md-6">
                    <AppDateField
                      v-model="form.vehicule.date_mec"
                      manual
                      label="Date de MEC *"
                    />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input
                      v-model="form.vehicule.type_vehicule"
                      outlined
                      dense
                      label="Type véhicule"
                      hint="RAS si sans objet"
                    />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input
                      v-model="distanceParcourueText"
                      outlined
                      dense
                      type="text"
                      inputmode="decimal"
                      label="Kilométrage parcouru (km) *"
                      :rules="[ruleDistanceParcourueObligatoire]"
                      lazy-rules
                      hint="Nombre positif — ex. 4000 ou 400,5 (virgule ou point)"
                      @blur="onDistanceParcourueBlur"
                    />
                  </div>
                </div>

                <DemandeCorrDocumentsBlock
                  title="Carte grise du véhicule"
                  caption="Jusqu’à 2 photos — affichage des images enregistrées ; remplacez-les si une pièce est incorrecte."
                  :type-document="DOC_CARTE_GRISE"
                  :documents="carteGriseDocuments"
                  :demande-id="demande?.id"
                  :uploading="documentsUploading"
                  @replace-or-add="onDocumentReplaceOrAdd"
                  @delete="onDocumentDelete"
                />
              </div>
            </q-tab-panel>

            <q-tab-panel name="3" class="q-pa-none">
              <div class="column q-gutter-y-md">
                <q-banner v-if="!chronoFieldsRequired" rounded dense class="corr-info-banner">
                  Même écran qu’à la création (étape 3). Les champs sont
                  <strong>optionnels</strong> si la prestation n’inclut pas d’installation ; sinon ils deviennent
                  <strong>obligatoires</strong>.
                </q-banner>
                <q-banner v-else rounded dense class="corr-warn-banner">
                  Prestation avec <strong>installation</strong> : tous les champs chronotachygraphe sont obligatoires.
                </q-banner>

                <q-card flat bordered class="corr-ref-card">
                  <q-card-section class="q-py-sm q-px-md">
                    <div class="text-subtitle2 row items-center q-gutter-xs q-mb-sm">
                      <q-icon name="visibility" color="primary" size="20px" />
                      État actuel — chronotachygraphe
                    </div>
                    <q-markup-table flat bordered dense wrap-cells class="corr-table">
                      <tbody>
                        <tr v-for="row in snapshotChronoRows" :key="row.k">
                          <th class="text-left corr-th">{{ row.k }}</th>
                          <td class="corr-td">{{ row.v }}</td>
                        </tr>
                      </tbody>
                    </q-markup-table>
                  </q-card-section>
                </q-card>

                <div class="text-subtitle2 text-primary q-mb-xs">Modifier</div>

                <q-banner
                  v-if="fieldTechReverificationMode"
                  rounded
                  dense
                  class="corr-warn-banner q-mb-sm"
                >
                  Saisissez à nouveau <strong>toutes les données du chronotachygraphe</strong> (marque, type,
                  N° de série, année de fabrication, V max, N° d’homologation) — identiques à la création de la demande.
                </q-banner>

                <q-banner
                  v-if="isFieldTechRole && !requiresFieldTechReverification"
                  rounded
                  dense
                  class="corr-info-banner q-mb-sm"
                >
                  Les champs sont <strong>préremplis</strong> avec l’état actuel — modifiez ce qui est nécessaire.
                </q-banner>

                <div class="row q-col-gutter-md">
                  <div v-if="!isFieldTechRole" class="col-12">
                    <q-select
                      v-model="form.chronotachygraphe_id"
                      outlined
                      dense
                      label="Rechercher un chronotachygraphe existant"
                      :options="chronoOptions"
                      option-value="id"
                      :option-label="chronoOptionLabel"
                      emit-value
                      map-options
                      clearable
                      :loading="chronosLoading"
                      behavior="menu"
                      popup-content-class="corr-select-popup"
                      hint="Choisir un boîtier existant remplit les champs ; les valeurs actuelles restent visibles ci-dessus"
                      @update:model-value="onChronoSelectChange"
                    />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-select
                      v-model="form.chrono.marque"
                      outlined
                      dense
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      :label="'Marque' + chronoReqMark"
                      :options="filteredMarques"
                      behavior="menu"
                      popup-content-class="corr-select-popup"
                      @filter="filterMarques"
                    />
                  </div>
                  <div class="col-12 col-md-6">
                    <q-input
                      v-model="form.chrono.numero_serie"
                      outlined
                      dense
                      :label="'N° de série' + chronoReqMark"
                    />
                  </div>
                  <div class="col-12">
                    <q-select
                      v-model="form.chrono.type_modele"
                      outlined
                      dense
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      :label="'Type' + chronoReqMark"
                      class="full-width"
                      :options="filteredTypes"
                      :disable="!isFieldTechRole && !form.chrono.marque"
                      behavior="menu"
                      popup-content-class="corr-select-popup"
                      @filter="filterTypes"
                      new-value-mode="add-unique"
                      @new-value="onNewTypeValue"
                    />
                  </div>
                  <div class="col-12 col-md-4">
                    <q-input
                      v-model.number="form.chrono.annee_fabrication"
                      outlined
                      dense
                      type="number"
                      :label="'Année de fabrication' + chronoReqMark"
                    />
                  </div>
                  <div class="col-12 col-md-4">
                    <q-select
                      v-model="form.chrono.v_max"
                      outlined
                      dense
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      :label="'V max (km/h)' + chronoReqMark"
                      emit-value
                      map-options
                      option-value="value"
                      option-label="label"
                      :options="filteredVmax"
                      behavior="menu"
                      popup-content-class="corr-select-popup"
                      @filter="filterVmax"
                    />
                  </div>
                  <div class="col-12 col-md-4">
                    <q-select
                      v-model="form.chrono.numero_homologation"
                      outlined
                      dense
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      :label="'N° homologation' + chronoReqMark"
                      :options="filteredHomolog"
                      :disable="!isFieldTechRole && !form.chrono.marque"
                      behavior="menu"
                      popup-content-class="corr-select-popup"
                      @filter="filterHomolog"
                      new-value-mode="add-unique"
                      @new-value="onNewHomologValue"
                    />
                  </div>
                </div>

                <DemandeCarnetMetrologiqueCorrBlock
                  v-if="isAdminRole"
                  title="Carnet métrologique"
                  caption="Photos du carnet métrologique téléversées par le vérificateur ; l’admin peut ajouter ou remplacer des photos (2 maximum)."
                  :verifier-photos="verifierCarnetPhotos"
                  :documents="carnetDocuments"
                  :demande-id="demande?.id"
                  :intervention-id="verificationInterventionId"
                  @changed="onInterventionDocumentsChanged"
                />
                <DemandeCorrDocumentsBlock
                  v-else
                  title="Carnet métrologique"
                  caption="Jusqu’à 2 photos — dossier client ; ajoutez ou remplacez les images si besoin (toutes prestations)."
                  :type-document="DOC_CARNET"
                  :documents="carnetDocuments"
                  :demande-id="demande?.id"
                  :uploading="documentsUploading"
                  @replace-or-add="onDocumentReplaceOrAdd"
                  @delete="onDocumentDelete"
                />
              </div>
            </q-tab-panel>

            <q-tab-panel v-if="showInstallationTab" name="installation" class="q-pa-none">
              <q-banner rounded dense class="corr-info-banner q-mb-md">
                Données saisies par l’<strong>installateur</strong> — enregistrez sans relancer le flux de validation terrain.
              </q-banner>
              <InstallateurForm
                v-if="installationInterventionId"
                :key="'install-' + installationInterventionId"
                :intervention-id="installationInterventionId"
                :activite-vitesse-kmh="activiteVitesseKmh"
                :distance-parcourue-kmh="distanceParcourueKm"
                :prestation-codes="demande?.prestation_codes || []"
                admin-correction-mode
                @saved="onInterventionSaved"
              />
              <div v-else class="text-grey-7">Aucune intervention installation disponible.</div>
            </q-tab-panel>

            <q-tab-panel v-if="showVerificationTab" name="verification" class="q-pa-none">
              <q-banner rounded dense class="corr-info-banner q-mb-md">
                Données saisies par le <strong>vérificateur</strong> — enregistrez sans relancer le flux de validation terrain.
              </q-banner>
              <VaiVerifierForm
                v-if="verificationInterventionId"
                :key="'verify-' + verificationInterventionId"
                :intervention-id="verificationInterventionId"
                :demande-id="demande?.id"
                :photos-documents="photosDocumentsList"
                :activite-vitesse-kmh="activiteVitesseKmh"
                :distance-parcourue-kmh="distanceParcourueKm"
                :kilometrage-avant-prefill-kmh="verificationKilometrageAvantFromInstallationKm"
                :tests-vitesse-plage-vp="isVpPrestationSeule"
                :prestation-codes="demande?.prestation_codes || []"
                admin-correction-mode
                @saved="onInterventionSaved"
                @documents-changed="onInterventionDocumentsChanged"
              />
              <div v-else class="text-grey-7">Aucune intervention vérification disponible.</div>
            </q-tab-panel>
          </q-tab-panels>
        </q-card-section>
      </template>

      <q-separator />
      <q-card-actions v-if="showDemandeSaveActions" align="right" class="corr-foot q-px-md q-py-sm">
        <q-btn flat label="Annuler" color="grey-8" @click="close" />
        <q-btn
          color="primary"
          label="Enregistrer"
          :loading="saving"
          :disable="!canSaveCorrections"
          @click="save"
        >
          <q-tooltip v-if="saveDisabledReason">{{ saveDisabledReason }}</q-tooltip>
        </q-btn>

      </q-card-actions>
      <q-card-actions v-else align="right" class="corr-foot q-px-md q-py-sm">
        <q-btn flat label="Fermer" color="grey-8" @click="close" />
      </q-card-actions>
    </q-card>
  </q-dialog>

  <q-dialog v-model="showMismatchModal" persistent>
    <q-card style="min-width: 320px; max-width: 560px">
      <q-card-section class="row items-center q-pb-none">
        <q-icon name="warning" color="warning" size="24px" class="q-mr-sm" />
        <div class="text-h6">Informations non identiques</div>
        <q-space />
        <q-btn icon="close" flat round dense v-close-popup />
      </q-card-section>
      <q-card-section class="text-body2">
        Les informations ressaisies ne correspondent pas à celles de la création de la demande :
        <ul class="q-mt-sm">
          <li v-for="(r, i) in mismatchRows" :key="i">
            <strong>{{ r.tab }} — {{ r.label }}</strong> :
            saisi « {{ r.entered }} » ≠ création « {{ r.expected }} »
          </li>
        </ul>
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat label="Corriger" color="primary" :loading="saving" @click="corrigerMismatch" />
        <q-btn flat label="Marqué NOK" color="negative" :loading="saving" @click="marquerNokMismatch" />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch, computed, onMounted, onBeforeUnmount } from 'vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useDemandeStore } from '../../stores/demande'
import { useNotificationStore } from '../../stores/notification'
import { useAuthStore } from '../../stores/auth'
import {
  getChronoMarquesList,
  getChronoVmaxList,
  chronoTypesForMarqueCached,
  chronoHomologationForMarqueCached,
} from '../../utils/chronoReferencesCache'
import { useChronoReferencesStore } from '../../stores/chronoReferences'
import { isInstallationPrestation } from '../../schemas/demandeWizardSchemas'
import { demandeToCorrectionsForm, demandeToWizardPrestationShape } from '../../utils/demandeCorrectionsForm'
import {
  buildPartialDemandeCorrectionPayload,
  validatePartialCorrection,
} from '../../utils/demandeCorrectionsPartialPayload'
import AppDateField from '../ui/AppDateField.vue'
import DemandeCorrDocumentsBlock from './DemandeCorrDocumentsBlock.vue'
import DemandeCarnetMetrologiqueCorrBlock from './DemandeCarnetMetrologiqueCorrBlock.vue'
import InstallateurForm from '../intervention/InstallateurForm.vue'
import VaiVerifierForm from '../intervention/VaiVerifierForm.vue'
import { pickInterventionByType, pickInterventionRecordByType } from '../../utils/demandeInterventionResolve'
import {
  normalizeChassisVinForStorage,
  sanitizeChassisVinInput,
} from '../../utils/vehiculeVinChassis'
import { parseDecimalInput, formatDecimalField } from '../../utils/decimalInput'
import { isInstallationPlusVai } from '../../utils/demandeListDisplay'
import { WIZARD_META_VERIFICATEUR_FICHE_TERRAIN_OK } from '../../utils/demandeDataCompleteness'
import { invalidateDemandeReportDataCacheByDemandeId } from '../../utils/demandeReportDataCache'
import { invalidateDemandePdfBlobCacheByDemandeId } from '../../utils/ordreServicePdfActions'

const FIELD_VEHICULE_REQUIRED_KEYS = ['marque', 'immatriculation', 'numero_chassis']

const FIELD_VEHICULE_VERIFY_KEYS = [
  { key: 'marque', label: 'Marque' },
  { key: 'immatriculation', label: 'Immatriculation' },
  { key: 'numero_chassis', label: 'N° du châssis' },
  { key: 'date_mec', label: 'Date de MEC' },
  { key: 'type_vehicule', label: 'Type véhicule' },
]

const FIELD_CHRONO_REQUIRED_KEYS = ['numero_serie', 'type_modele', 'numero_homologation']

const FIELD_CHRONO_VERIFY_KEYS = [
  { key: 'marque', label: 'Marque' },
  { key: 'type_modele', label: 'Type' },
  { key: 'numero_serie', label: 'N° de série' },
  { key: 'annee_fabrication', label: 'Année de fabrication' },
  { key: 'v_max', label: 'V max' },
  { key: 'numero_homologation', label: 'N° homologation' },
]

const FIELD_VERIFY_ERROR_MSG = 'Ne correspond pas à la création'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  demande: { type: Object, default: null },
})

const emit = defineEmits(['update:modelValue', 'saved', 'documents-changed', 'intervention-saved'])

const $q = useQuasar()
const notify = useNotificationStore()
const demandeStore = useDemandeStore()
const authStore = useAuthStore()

/* Verrouillage d'edition : empeche deux utilisateurs de modifier la meme demande en meme temps. */
const editLockHeld = ref(false)
let editLockReleased = false

onMounted(async () => {
  const id = props.demande?.id
  if (!id) return
  try {
    await http.post(`/demandes/${id}/verrou`)
    editLockHeld.value = true
  } catch (e) {
    if (e?.response?.status === 423) {
      notify.warning(e?.response?.data?.message || 'Cette demande est en cours de modification par un autre utilisateur.')
      emit('update:modelValue', false)
    }
  }
})

function releaseEditLock() {
  const id = props.demande?.id
  if (!id || !editLockHeld.value || editLockReleased) return
  editLockReleased = true
  http.delete(`/demandes/${id}/verrou`, { skipErrorNotify: true, skipLoadingBar: true }).catch(() => {})
}

onBeforeUnmount(releaseEditLock)

/** Installateur / vérificateur : pas d’accès client ; re-saisie véhicule obligatoire. */
const isFieldTechRole = computed(() => authStore.hasRole(['installateur', 'verificateur']))
const isAdminRole = computed(() => authStore.hasRole('admin'))

const effectiveDemande = computed(() => detailedDemande.value ?? props.demande)

const requiresFieldTechReverification = computed(
  () => effectiveDemande.value?.reverification_fiche_terrain !== false,
)
const fieldTechReverificationMode = computed(
  () => isFieldTechRole.value && requiresFieldTechReverification.value,
)

const showClientTab = computed(() => !isFieldTechRole.value)

const installationInterventionForVerificationBaseline = computed(() => {
  const interventions = effectiveDemande.value?.interventions ?? []
  return pickInterventionRecordByType(interventions, (i) => i?.type_intervention === 'installation')
})

const installationInterventionId = computed(() => {
  const id = installationInterventionForVerificationBaseline.value?.id
  return id != null ? id : null
})

const verificationInterventionRecord = computed(() => {
  const interventions = effectiveDemande.value?.interventions ?? []
  return pickInterventionRecordByType(
    interventions,
    (i) => i?.type_intervention === 'vai' || i?.type_intervention === 'vp',
  )
})

const verificationInterventionId = computed(() => {
  const id = verificationInterventionRecord.value?.id
  return id != null ? id : null
})

/** Photos « carnet métrologique » téléversées par le vérificateur (intervention VAI / VP). */
const verifierCarnetPhotos = computed(() => {
  const photos = verificationInterventionRecord.value?.photos_vehicule
  if (!Array.isArray(photos)) return []
  return photos.filter(
    (p) => String(p?.type_photo ?? '').trim().toLowerCase() === DOC_CARNET,
  )
})

const showInstallationTab = computed(() => isAdminRole.value && installationInterventionId.value != null)
const showVerificationTab = computed(() => isAdminRole.value && verificationInterventionId.value != null)
const hasInterventionTabs = computed(() => showInstallationTab.value || showVerificationTab.value)

const interventionTabBaseNum = computed(() => (showClientTab.value ? 4 : 3))

const installationTabLabel = computed(() => `${interventionTabBaseNum.value} · Installateur`)
const verificationTabLabel = computed(() => {
  const offset = showInstallationTab.value ? 1 : 0
  return `${interventionTabBaseNum.value + offset} · Vérification`
})
const chronoTabLabel = computed(() => `${showClientTab.value ? 3 : 2} · Information chronotachygraphe`)

const isVpPrestationSeule = computed(() => {
  const codes = props.demande?.prestation_codes
  if (!Array.isArray(codes) || codes.length !== 1) return false
  return String(codes[0]).toLowerCase().trim() === 'vp'
})

const activiteVitesseKmh = computed(() => {
  const d = effectiveDemande.value
  const v = d?.chronotachygraphe?.v_max ?? d?.wizard_metadata?.chronotachygraphe?.v_max
  if (v === null || v === undefined || v === '') return null
  const n = Number(v)
  return Number.isFinite(n) ? n : null
})

const distanceParcourueKm = computed(() => {
  const n = parseDecimalInput(form.value.distance_parcourue)
  if (n !== null && n >= 0) return n
  const meta = effectiveDemande.value?.wizard_metadata
  const fromMeta = parseDecimalInput(meta?.distance_parcourue)
  return fromMeta !== null && fromMeta >= 0 ? fromMeta : null
})

const verificationKilometrageAvantFromInstallationKm = computed(() => {
  if (!isInstallationPlusVai(effectiveDemande.value)) return null
  const n = parseDecimalInput(installationInterventionForVerificationBaseline.value?.controle_disque?.kilometrage_apres)
  return n !== null && n >= 0 ? n : null
})

const isInterventionTab = computed(() => tab.value === 'installation' || tab.value === 'verification')
const showDemandeSaveActions = computed(() => !isInterventionTab.value)

/** Valeurs véhicule à la création (référence pour détecter les contradictions). */
const vehiculeCreationBaseline = ref({
  marque: '',
  proprietaire: '',
  immatriculation: '',
  numero_chassis: '',
  date_mec: '',
  type_vehicule: '',
})

/** Valeurs chrono à la création (référence installateur / vérificateur). */
const chronoCreationBaseline = ref({
  marque: '',
  type_modele: '',
  numero_serie: '',
  annee_fabrication: '',
  v_max: '',
  numero_homologation: '',
})

const tab = ref('1')
const form = ref(demandeToCorrectionsForm(null))
/** Saisie km (virgule ou point) — synchronisée vers form.distance_parcourue. */
const distanceParcourueText = ref('')
/** Copie au chargement pour n’envoyer que le diff à l’API */
const initialForm = ref(null)

const clientOptions = ref([])
const vehiculeOptions = ref([])
const chronoOptions = ref([])
const clientsLoading = ref(false)
const vehiculesLoading = ref(false)
const chronosLoading = ref(false)
const saving = ref(false)

const DOC_CARTE_GRISE = 'carte_grise_vehicule'
const DOC_CARNET = 'carnet_metrologique'

const documentsUploading = ref(false)

/** Détail API (inclut souvent photos_documents) quand la prop demande liste est incomplète */
const detailedDemande = ref(null)

async function refreshDemandeDetails() {
  const id = props.demande?.id
  if (!id) {
    detailedDemande.value = null
    return
  }
  try {
    const { data } = await http.get(`/demandes/${id}`, { skipLoadingBar: true })
    detailedDemande.value = data.data ?? data
  } catch {
    detailedDemande.value = null
  }
}

function normalizePhotosDocuments(demande) {
  const raw = demande?.photos_documents ?? demande?.photosDocuments
  if (!raw) return []
  if (Array.isArray(raw)) return raw
  if (Array.isArray(raw?.data)) return raw.data
  return []
}

/** Même logique que RtsReviewPanel — évite d’exclure des pièces si la casse diffère en base. */
function docType(d) {
  return String(d?.type_document ?? d?.typeDocument ?? '')
    .trim()
    .toLowerCase()
}

/** Union par `id` : la fiche détaillée écrase la prop si les deux ont le même id (fichier à jour). */
function mergedPhotosDocuments(primary, secondary) {
  const byId = new Map()
  for (const dem of [secondary, primary]) {
    if (!dem) continue
    for (const d of normalizePhotosDocuments(dem)) {
      const id = d?.id
      if (id != null) byId.set(id, d)
      else byId.set(`__noid_${byId.size}`, d)
    }
  }
  return [...byId.values()]
}

const photosDocumentsList = computed(() =>
  mergedPhotosDocuments(detailedDemande.value, props.demande),
)

const carteGriseDocuments = computed(() =>
  photosDocumentsList.value
    .filter((d) => docType(d) === DOC_CARTE_GRISE)
    .sort((a, b) => (a.id ?? 0) - (b.id ?? 0)),
)

const carnetDocuments = computed(() =>
  photosDocumentsList.value
    .filter((d) => docType(d) === DOC_CARNET)
    .sort((a, b) => (a.id ?? 0) - (b.id ?? 0)),
)

function countDocsOfType(typeDocument) {
  return photosDocumentsList.value.filter((d) => docType(d) === typeDocument).length
}

async function postDocumentFormData(url, fd) {
  return http.post(url, fd, {
    skipLoadingBar: true,
    transformRequest: [(data, headers) => {
      if (data instanceof FormData) delete headers['Content-Type']
      return data
    }],
  })
}

async function onDocumentReplaceOrAdd({ typeDocument, replaceId, file }) {
  if (!props.demande?.id || !file || !typeDocument) return
  const maxBytes = 20480 * 1024
  if (!(file instanceof File) || file.size <= 0 || file.size > maxBytes) {
    notify.error('Choisir une image valide (20 Mo maximum).')
    return
  }
  if (!replaceId && countDocsOfType(typeDocument) >= 2) {
    notify.warning('Limite de 2 photos atteinte. Supprimez ou remplacez une image existante.')
    return
  }
  documentsUploading.value = true
  try {
    if (replaceId) {
      await http.delete(`/photos-documents/${replaceId}`, { skipLoadingBar: true })
    }
    const fd = new FormData()
    fd.append('type_document', typeDocument)
    fd.append('file', file)
    const kind = typeDocument === DOC_CARTE_GRISE ? 'Carte grise' : 'Carnet métrologique'
    fd.append('description', `${kind} — correction (photo)`)
    await postDocumentFormData(`/demandes/${props.demande.id}/documents`, fd)
    notify.success(replaceId ? 'Photo remplacée.' : 'Photo ajoutée.')
    emit('documents-changed')
    await refreshDemandeDetails()
  } catch (e) {
    const msg = e?.response?.data?.message
    notify.error(msg || 'Téléversement impossible.')
  } finally {
    documentsUploading.value = false
  }
}

function onDocumentDelete(docId) {
  if (!docId || !props.demande?.id) return
  $q.dialog({
    title: 'Supprimer la photo ?',
    message: 'Cette action est définitive. Vous pourrez téléverser une nouvelle image ensuite.',
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    documentsUploading.value = true
    try {
      await http.delete(`/photos-documents/${docId}`, { skipLoadingBar: true })
      notify.success('Photo supprimée.')
      emit('documents-changed')
      await refreshDemandeDetails()
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Suppression impossible.')
    } finally {
      documentsUploading.value = false
    }
  })
}

const chronoFieldsRequired = computed(() =>
  isInstallationPrestation(demandeToWizardPrestationShape(props.demande)),
)

const chronoReqMark = computed(() => (chronoFieldsRequired.value ? ' *' : ''))

function disp(v) {
  if (v == null || v === '') return '—'
  const s = String(v).trim()
  return s === '' ? '—' : s
}

function extractVehiculeBaselineFromDemande(demande) {
  if (!demande) {
    return {
      marque: '',
      proprietaire: '',
      immatriculation: '',
      numero_chassis: '',
      date_mec: '',
      type_vehicule: '',
    }
  }
  const meta = demande.wizard_metadata?.vehicule || {}
  const v = demande.vehicule || {}
  const chassisRaw = String(v.numero_chassis ?? meta.numero_chassis ?? '').trim()
  return {
    marque: String(v.marque ?? meta.marque ?? '').trim(),
    proprietaire: String(v.proprietaire ?? meta.proprietaire ?? '').trim(),
    immatriculation: String(v.immatriculation ?? meta.immatriculation ?? '').trim(),
    numero_chassis: normalizeChassisVinForStorage(chassisRaw) || chassisRaw.toUpperCase(),
    date_mec: v.date_mec ? String(v.date_mec).slice(0, 10) : String(meta.date_mec ?? '').slice(0, 10),
    type_vehicule: String(v.type_vehicule ?? meta.type_vehicule ?? '').trim(),
  }
}

function normVehiculeFieldForCompare(key, value) {
  const s = String(value ?? '').trim()
  if (!s) return ''
  if (key === 'numero_chassis') {
    return normalizeChassisVinForStorage(s) || s.toUpperCase()
  }
  if (key === 'date_mec') {
    return s.slice(0, 10)
  }
  return s.toLowerCase()
}

function vehiculeFieldContradictionKey(key) {
  return vehiculeContradictions.value.some((r) => r.key === key)
}

function extractChronoBaselineFromDemande(demande) {
  if (!demande) {
    return {
      marque: '',
      type_modele: '',
      numero_serie: '',
      annee_fabrication: '',
      v_max: '',
      numero_homologation: '',
    }
  }
  const mc = demande.wizard_metadata?.chronotachygraphe || {}
  const ch = demande.chronotachygraphe || {}
  return {
    marque: String(ch.marque ?? mc.marque ?? '').trim(),
    type_modele: String(ch.type_modele ?? mc.type ?? mc.type_modele ?? '').trim(),
    numero_serie: String(ch.numero_serie ?? mc.numero_serie ?? '').trim(),
    annee_fabrication:
      ch?.annee_fabrication != null && ch.annee_fabrication !== ''
        ? ch.annee_fabrication
        : mc.annee_fabrication != null && mc.annee_fabrication !== ''
          ? mc.annee_fabrication
          : '',
    v_max:
      ch?.v_max != null && ch.v_max !== ''
        ? ch.v_max
        : mc.v_max != null && mc.v_max !== ''
          ? mc.v_max
          : '',
    numero_homologation: String(ch.numero_homologation ?? mc.numero_homologation ?? '').trim(),
  }
}

function normChronoFieldForCompare(key, value) {
  if (key === 'annee_fabrication' || key === 'v_max') {
    if (value == null || value === '') return ''
    const n = Number(value)
    return Number.isFinite(n) ? String(n) : String(value).trim().toLowerCase()
  }
  return String(value ?? '').trim().toLowerCase()
}

function chronoFieldContradictionKey(key) {
  return chronoContradictions.value.some((r) => r.key === key)
}

const vehiculeContradictions = computed(() => {
  if (!fieldTechReverificationMode.value) return []
  const base = vehiculeCreationBaseline.value
  const cur = form.value?.vehicule || {}
  const rows = []
  for (const { key, label } of FIELD_VEHICULE_VERIFY_KEYS) {
    const enteredRaw = cur[key]
    const entered = key === 'date_mec' ? String(enteredRaw ?? '').trim() : String(enteredRaw ?? '').trim()
    if (!entered) continue
    const expectedRaw = base[key]
    const expectedStr = key === 'date_mec' ? String(expectedRaw ?? '').trim() : String(expectedRaw ?? '').trim()
    if (!expectedStr) continue
    const enteredNorm = normVehiculeFieldForCompare(key, enteredRaw)
    const expectedNorm = normVehiculeFieldForCompare(key, expectedRaw)
    if (enteredNorm !== expectedNorm) {
      rows.push({
        key,
        label,
        entered,
        expected: expectedStr,
      })
    }
  }
  return rows
})

const fieldRoleVehiculeKeysIncomplete = computed(() => {
  if (!fieldTechReverificationMode.value) return false
  const v = form.value?.vehicule || {}
  const base = vehiculeCreationBaseline.value || {}
  return FIELD_VEHICULE_VERIFY_KEYS.some(({ key }) => {
    const baselineVal = String(base[key] ?? '').trim()
    const required = FIELD_VEHICULE_REQUIRED_KEYS.includes(key) || baselineVal !== ''
    if (!required) return false
    const val = v[key]
    return !String(val ?? '').trim()
  })
})

const chronoContradictions = computed(() => {
  if (!fieldTechReverificationMode.value) return []
  const base = chronoCreationBaseline.value
  const cur = form.value?.chrono || {}
  const rows = []
  for (const { key, label } of FIELD_CHRONO_VERIFY_KEYS) {
    const enteredRaw = cur[key]
    const entered = String(enteredRaw ?? '').trim()
    if (!entered) continue
    const expectedRaw = base[key]
    const expectedStr = String(expectedRaw ?? '').trim()
    if (!expectedStr) continue
    if (normChronoFieldForCompare(key, enteredRaw) !== normChronoFieldForCompare(key, expectedRaw)) {
      rows.push({ key, label, entered, expected: expectedStr })
    }
  }
  return rows
})

const fieldRoleChronoKeysIncomplete = computed(() => {
  if (!fieldTechReverificationMode.value) return false
  const c = form.value?.chrono || {}
  const base = chronoCreationBaseline.value || {}
  return FIELD_CHRONO_VERIFY_KEYS.some(({ key }) => {
    const baselineVal = String(base[key] ?? '').trim()
    const required = FIELD_CHRONO_REQUIRED_KEYS.includes(key) || baselineVal !== ''
    if (!required) return false
    const val = c[key]
    if (key === 'annee_fabrication' || key === 'v_max') {
      return val == null || val === '' || String(val).trim() === ''
    }
    return !String(val ?? '').trim()
  })
})

const canSaveCorrections = computed(() => {
  if (!props.demande) return false
  return missingFieldLabelsForSave.value.length === 0
})

const missingFieldLabelsForSave = computed(() => {
  const out = []
  if (isFieldTechRole.value) {
    const km = parseDecimalInput(form.value.distance_parcourue)
    if (km === null || km < 0) out.push('Kilométrage parcouru (km)')
  }
  if (fieldTechReverificationMode.value) {
    const v = form.value?.vehicule || {}
    const baseV = vehiculeCreationBaseline.value || {}
    for (const { key, label } of FIELD_VEHICULE_VERIFY_KEYS) {
      const baselineVal = String(baseV[key] ?? '').trim()
      const required = FIELD_VEHICULE_REQUIRED_KEYS.includes(key) || baselineVal !== ''
      if (!required) continue
      const val = v[key]
      const empty = (key === 'date_mec') ? !String(val ?? '').trim() : !String(val ?? '').trim()
      if (empty) out.push(`Véhicule — ${label}`)
    }
    const c = form.value?.chrono || {}
    const baseC = chronoCreationBaseline.value || {}
    for (const { key, label } of FIELD_CHRONO_VERIFY_KEYS) {
      const baselineVal = String(baseC[key] ?? '').trim()
      const required = FIELD_CHRONO_REQUIRED_KEYS.includes(key) || baselineVal !== ''
      if (!required) continue
      const val = c[key]
      const empty = (key === 'annee_fabrication' || key === 'v_max')
        ? (val == null || val === '' || String(val).trim() === '')
        : !String(val ?? '').trim()
      if (empty) out.push(`Chrono — ${label}`)
    }
  }
  return out
})

const saveDisabledReason = computed(() => {
  if (!props.demande) return 'Aucune demande chargée'
  if (missingFieldLabelsForSave.value.length > 0) {
    return 'Champs manquants : ' + missingFieldLabelsForSave.value.join(', ')
  }
  return ''
})

const snapshotClientRows = computed(() => {
  const d = props.demande
  if (!d) return []
  const c = d.client || {}
  return [
    { k: 'ID client', v: disp(c.id) },
    { k: 'Nom du client', v: disp(c.nom) },
    { k: 'CIN', v: disp(c.cin) },
    { k: 'ICE', v: disp(c.ice) },
    { k: 'Adresse', v: disp(c.adresse) },
    { k: 'Personne à contacter', v: disp(c.contact_personne) },
    { k: 'Téléphone', v: disp(c.telephone) },
    { k: 'E-mail', v: disp(c.email) },
  ]
})

const snapshotVehiculeRows = computed(() => {
  const d = props.demande
  if (!d) return []
  const v = d.vehicule || {}
  const dm = v.date_mec ? String(v.date_mec).slice(0, 10) : ''
  return [
    { k: 'ID véhicule', v: disp(v.id) },
    { k: 'Immatriculation', v: disp(v.immatriculation) },
    { k: 'N° châssis', v: disp(v.numero_chassis) },
    { k: 'Marque', v: disp(v.marque) },
    { k: 'Type', v: disp(v.type_vehicule) },
    { k: 'Propriétaire', v: disp(v.proprietaire) },
    { k: 'Date MEC', v: disp(dm) },
    { k: 'Kilométrage parcouru (km)', v: d?.wizard_metadata?.distance_parcourue != null && d?.wizard_metadata?.distance_parcourue !== '' ? String(d.wizard_metadata.distance_parcourue) : '—' },
  ]
})

const snapshotChronoRows = computed(() => {
  const d = props.demande
  if (!d) return []
  const metaChrono = d?.wizard_metadata?.chronotachygraphe || {}
  const linkedChrono = d.chronotachygraphe || {}
  const formChrono = form.value?.chrono || {}
  const fallbackId = form.value?.chronotachygraphe_id ?? null

  // Priorité: relation liée -> valeurs en formulaire (préchargées) -> wizard metadata.
  const ch = {
    id: linkedChrono.id ?? fallbackId,
    marque: linkedChrono.marque ?? formChrono.marque ?? metaChrono.marque,
    type_modele: linkedChrono.type_modele ?? formChrono.type_modele ?? metaChrono.type ?? metaChrono.type_modele,
    numero_serie: linkedChrono.numero_serie ?? formChrono.numero_serie ?? metaChrono.numero_serie,
    annee_fabrication: linkedChrono.annee_fabrication ?? formChrono.annee_fabrication ?? metaChrono.annee_fabrication,
    v_max: linkedChrono.v_max ?? formChrono.v_max ?? metaChrono.v_max,
    numero_homologation: linkedChrono.numero_homologation ?? formChrono.numero_homologation ?? metaChrono.numero_homologation,
  }
  return [
    { k: 'ID chrono', v: disp(ch.id) },
    { k: 'Marque', v: disp(ch.marque) },
    { k: 'Type / modèle', v: disp(ch.type_modele) },
    { k: 'N° série', v: disp(ch.numero_serie) },
    { k: 'Année fabrication', v: ch.annee_fabrication != null && ch.annee_fabrication !== '' ? String(ch.annee_fabrication) : '—' },
    { k: 'V max', v: ch.v_max != null && ch.v_max !== '' ? `${ch.v_max} km/h` : '—' },
    { k: 'N° homologation', v: disp(ch.numero_homologation) },
  ]
})

const filteredMarques = ref([...getChronoMarquesList()])
const typeOptions = ref([])
const homologOptions = ref([])
const filteredTypes = ref([])
const filteredHomolog = ref([])

function vmaxOptionRows() {
  return getChronoVmaxList().map((n) => ({ label: `${n} km/h`, value: n }))
}

const vmaxBase = ref(vmaxOptionRows())
const filteredVmax = ref([...vmaxBase.value])

function refreshChronoDialogLists() {
  vmaxBase.value = vmaxOptionRows()
  filteredVmax.value = [...vmaxBase.value]
  const marque = form.value.chrono?.marque
  typeOptions.value = [...chronoTypesForMarqueCached(marque)]
  homologOptions.value = [...chronoHomologationForMarqueCached(marque)]
  filteredTypes.value = [...typeOptions.value]
  filteredHomolog.value = [...homologOptions.value]
}

watch(
  () => form.value.chrono?.marque,
  (marque) => {
    typeOptions.value = [...chronoTypesForMarqueCached(marque)]
    homologOptions.value = [...chronoHomologationForMarqueCached(marque)]
    filteredTypes.value = [...typeOptions.value]
    filteredHomolog.value = [...homologOptions.value]
  },
  { immediate: true },
)

function ensureChronoMarqueInOptions() {
  const m = (form.value.chrono?.marque || '').trim()
  const list = getChronoMarquesList()
  if (m && !list.includes(m)) {
    filteredMarques.value = [m, ...list]
  } else {
    filteredMarques.value = [...list]
  }
}

function vehiculeOptionLabel(v) {
  if (!v || typeof v !== 'object') return '—'
  const im = v.immatriculation || '—'
  const m = v.marque || ''
  return m ? `${im} · ${m}` : im
}

function chronoOptionLabel(c) {
  if (!c || typeof c !== 'object') return '—'
  const s = c.numero_serie || '—'
  const m = c.marque || ''
  return m ? `${s} · ${m}` : s
}

function ensureLinkedSelectOptions() {
  const d = props.demande
  if (!d) return

  const cid = form.value.client_id
  if (cid != null && !clientOptions.value.some((o) => Number(o.id) === Number(cid))) {
    if (d.client && Number(d.client.id) === Number(cid)) {
      clientOptions.value = [d.client, ...clientOptions.value]
    }
  }

  const vid = form.value.vehicule_id
  if (vid != null && !vehiculeOptions.value.some((o) => Number(o.id) === Number(vid))) {
    if (d.vehicule && Number(d.vehicule.id) === Number(vid)) {
      vehiculeOptions.value = [d.vehicule, ...vehiculeOptions.value]
    }
  }

  const hid = form.value.chronotachygraphe_id
  if (hid != null && !chronoOptions.value.some((o) => Number(o.id) === Number(hid))) {
    if (d.chronotachygraphe && Number(d.chronotachygraphe.id) === Number(hid)) {
      chronoOptions.value = [d.chronotachygraphe, ...chronoOptions.value]
    }
  }
}

function close() {
  emit('update:modelValue', false)
}

async function onInterventionSaved() {
  const id = props.demande?.id
  invalidateDemandeReportDataCacheByDemandeId(id)
  invalidateDemandePdfBlobCacheByDemandeId(id)
  await refreshDemandeDetails()
  emit('intervention-saved')
}

function onInterventionDocumentsChanged() {
  const id = props.demande?.id
  invalidateDemandeReportDataCacheByDemandeId(id)
  invalidateDemandePdfBlobCacheByDemandeId(id)
  emit('documents-changed')
  refreshDemandeDetails()
}

function resetForm() {
  const d = effectiveDemande.value ?? props.demande
  form.value = demandeToCorrectionsForm(d)
  if (isFieldTechRole.value && requiresFieldTechReverification.value) {
    vehiculeCreationBaseline.value = extractVehiculeBaselineFromDemande(d)
    form.value.vehicule.marque = ''
    form.value.vehicule.immatriculation = ''
    form.value.vehicule.numero_chassis = ''
    form.value.vehicule.date_mec = ''
    form.value.vehicule.type_vehicule = ''
    chronoCreationBaseline.value = extractChronoBaselineFromDemande(d)
    form.value.chrono.marque = ''
    form.value.chrono.type_modele = ''
    form.value.chrono.numero_serie = ''
    form.value.chrono.annee_fabrication = undefined
    form.value.chrono.v_max = undefined
    form.value.chrono.numero_homologation = ''
  } else if (isFieldTechRole.value) {
    vehiculeCreationBaseline.value = extractVehiculeBaselineFromDemande(d)
    chronoCreationBaseline.value = extractChronoBaselineFromDemande(d)
  } else {
    vehiculeCreationBaseline.value = { marque: '', immatriculation: '', numero_chassis: '' }
    chronoCreationBaseline.value = { numero_serie: '', type_modele: '', numero_homologation: '' }
  }
  tab.value = showClientTab.value ? '1' : '2'
  distanceParcourueText.value = formatDecimalField(form.value.distance_parcourue)
  syncDistanceParcourueToForm()
  ensureChronoMarqueInOptions()
  initialForm.value = JSON.parse(JSON.stringify(form.value))
}

function syncDistanceParcourueToForm() {
  form.value.distance_parcourue = parseDecimalInput(distanceParcourueText.value)
}

function onDistanceParcourueBlur() {
  const n = parseDecimalInput(distanceParcourueText.value)
  if (n !== null && n >= 0) {
    distanceParcourueText.value = formatDecimalField(n)
  }
  syncDistanceParcourueToForm()
}

function stripClientFieldsFromCorrectionPayload(payload) {
  if (showClientTab.value || !payload || typeof payload !== 'object') return payload
  delete payload.client_id
  for (const k of ['chauffeur_nom', 'chauffeur_cin', 'chauffeur_tel']) {
    delete payload[k]
  }
  const wz = payload.wizard_metadata
  if (wz && typeof wz === 'object') {
    delete wz.client
    if (Object.keys(wz).length === 0) delete payload.wizard_metadata
  }
  return payload
}

async function loadClients() {
  clientsLoading.value = true
  try {
    const { data } = await http.get('/clients', { params: { per_page: 200 } })
    clientOptions.value = data.data || []
  } catch {
    clientOptions.value = []
    notify.error('Impossible de charger les clients.')
  } finally {
    clientsLoading.value = false
  }
}

async function loadVehicules(clientId) {
  if (!clientId) {
    vehiculeOptions.value = []
    return
  }
  vehiculesLoading.value = true
  try {
    const { data } = await http.get('/vehicules', { params: { client_id: clientId, per_page: 200 } })
    vehiculeOptions.value = data.data || []
  } catch {
    vehiculeOptions.value = []
    notify.error('Impossible de charger les véhicules.')
  } finally {
    vehiculesLoading.value = false
    ensureLinkedSelectOptions()
  }
}

async function loadChronos() {
  chronosLoading.value = true
  try {
    const { data } = await http.get('/chronotachygraphes', { params: { per_page: 100 } })
    chronoOptions.value = data.data || []
  } catch {
    chronoOptions.value = []
  } finally {
    chronosLoading.value = false
  }
}

function onClientSelectChange(id) {
  form.value.vehicule_id = null
  loadVehicules(id)
}

function onVehiculeSelectChange(id) {
  const v = vehiculeOptions.value.find((x) => x.id === id)
  if (v) {
    form.value.vehicule = {
      marque: v.marque || '',
      proprietaire: v.proprietaire || '',
      immatriculation: v.immatriculation || '',
      numero_chassis: v.numero_chassis || '',
      date_mec: v.date_mec ? String(v.date_mec).slice(0, 10) : '',
      type_vehicule: v.type_vehicule || 'RAS',
    }
  }
}

function onChronoSelectChange(id) {
  const c = chronoOptions.value.find((x) => x.id === id)
  if (c) {
    form.value.chrono = {
      marque: c.marque || '',
      type_modele: c.type_modele || '',
      numero_serie: c.numero_serie || '',
      annee_fabrication: c.annee_fabrication != null ? Number(c.annee_fabrication) : undefined,
      v_max: c.v_max != null ? Number(c.v_max) : undefined,
      numero_homologation: c.numero_homologation || '',
    }
    ensureChronoMarqueInOptions()
  }
}

watch(showClientTab, (visible) => {
  if (!visible && tab.value === '1') tab.value = '2'
})

watch(distanceParcourueText, () => {
  syncDistanceParcourueToForm()
})

watch(
  () => props.modelValue,
  async (open) => {
    if (!open) {
      detailedDemande.value = null
      return
    }
    if (!props.demande) return
    // Affichage immédiat avec les données déjà disponibles (props.demande),
    // sans attendre la réponse de l'API.
    resetForm()
    refreshChronoDialogLists()
    ensureLinkedSelectOptions()
    // 1) Détails de la demande + références chrono en PARALLÈLE (1 aller-retour)
    await Promise.all([
      refreshDemandeDetails(),
      useChronoReferencesStore().fetchWizardReferences(),
    ])
    // Re-synchronise avec le détail complet uniquement si l'utilisateur n'a pas encore modifié.
    const unchanged = initialForm.value && JSON.stringify(form.value) === JSON.stringify(initialForm.value)
    if (unchanged) {
      resetForm()
      refreshChronoDialogLists()
      ensureLinkedSelectOptions()
    }

    // 2) Listes des sélecteurs chargées en PARALLÈLE et NON bloquantes :
    //    le modal s'affiche immédiatement (les spinners des listes sont déjà en place)
    const lists = []
    if (showClientTab.value) {
      lists.push(loadClients())
    }
    lists.push(loadChronos())
    if (form.value.client_id) {
      lists.push(loadVehicules(form.value.client_id))
    } else {
      vehiculeOptions.value = []
    }
    await Promise.all(lists)
    ensureLinkedSelectOptions()
  },
  { immediate: true },
)

watch(
  () => props.demande?.id,
  async () => {
    if (props.modelValue && props.demande) {
      resetForm()
      await refreshDemandeDetails()
    }
  },
)

function filterMarques(val, update) {
  update(() => {
    const needle = (val || '').toLowerCase()
    const list = getChronoMarquesList()
    const base =
      form.value.chrono?.marque && !list.includes(form.value.chrono.marque)
        ? [form.value.chrono.marque, ...list]
        : [...list]
    filteredMarques.value = needle ? base.filter((m) => m.toLowerCase().includes(needle)) : base
  })
}

function filterTypes(val, update) {
  update(() => {
    const needle = (val || '').toLowerCase()
    filteredTypes.value = needle
      ? typeOptions.value.filter((x) => x.toLowerCase().includes(needle))
      : [...typeOptions.value]
  })
}

function filterHomolog(val, update) {
  update(() => {
    const needle = (val || '').toLowerCase()
    filteredHomolog.value = needle
      ? homologOptions.value.filter((x) => x.toLowerCase().includes(needle))
      : [...homologOptions.value]
  })
}

function filterVmax(val, update) {
  update(() => {
    const needle = String(val || '').replace(/\s/g, '').toLowerCase()
    const base = vmaxBase.value
    filteredVmax.value = needle
      ? base.filter((o) => String(o.value).includes(needle) || o.label.toLowerCase().includes(needle))
      : [...base]
  })
}

function onNewComboType(val, done) {
  const v = String(val ?? '').trim()
  if (!v) return
  done(v, 'add-unique')
  form.value.chrono.type_modele = v
  if (!typeOptions.value.includes(v)) {
    typeOptions.value = [...typeOptions.value, v]
  }
  filteredTypes.value = [...typeOptions.value]
}

function onNewTypeValue(val, done) {
  onNewComboType(val, done)
}

function onNewHomologValue(val, done) {
  const v = String(val ?? '').trim()
  if (!v) return
  done(v, 'add-unique')
  form.value.chrono.numero_homologation = v
  if (!homologOptions.value.includes(v)) {
    homologOptions.value = [...homologOptions.value, v]
  }
  filteredHomolog.value = [...homologOptions.value]
}

function ruleDistanceParcourueObligatoire(v) {
  const raw = String(v ?? '').trim()
  if (!raw) return 'Kilométrage parcouru (km) obligatoire'
  const n = parseDecimalInput(v)
  if (n === null) return 'Nombre positif attendu (ex. 4000 ou 400,5)'
  if (n < 0) return 'Valeur ≥ 0'
  return true
}

const showMismatchModal = ref(false)

const mismatchRows = computed(() => {
  const rows = []
  for (const r of vehiculeContradictions.value) {
    rows.push({ tab: 'Véhicule', label: r.label, entered: r.entered, expected: r.expected })
  }
  for (const r of chronoContradictions.value) {
    rows.push({ tab: 'Chrono', label: r.label, entered: r.entered, expected: r.expected })
  }
  return rows
})

async function save() {
  if (!props.demande?.id) return
  if (!canSaveCorrections.value) {
    if (saveDisabledReason.value) notify.error(saveDisabledReason.value)
    if (isFieldTechRole.value) {
      if (fieldRoleChronoKeysIncomplete.value || chronoContradictions.value.length > 0) {
        tab.value = '3'
      } else {
        tab.value = '2'
      }
    }
    return
  }
  syncDistanceParcourueToForm()
  const kmParcouru = parseDecimalInput(form.value.distance_parcourue)
  if (kmParcouru === null || kmParcouru < 0) {
    notify.error('Le kilométrage parcouru (km) est obligatoire (ex. 4000 ou 400,5).')
    tab.value = '2'
    return
  }
  if (isFieldTechRole.value && fieldTechReverificationMode.value && mismatchRows.value.length > 0) {
    showMismatchModal.value = true
    return
  }
  await saveNow()
}

async function corrigerMismatch() {
  showMismatchModal.value = false
  await saveNow()
}

async function marquerNokMismatch() {
  showMismatchModal.value = false
  saving.value = true
  try {
    const updated = await demandeStore.marquerNonConforme(props.demande.id, {
      description: 'Données véhicule / chronotachygraphe non conformes à la création de la demande.',
    })
    notify.success('Demande marquée non conforme.')
    emit('saved', updated)
    close()
  } catch (e) {
    const msg = e?.response?.data?.message
    notify.error(msg || 'Marquage impossible.')
  } finally {
    saving.value = false
  }
}

async function saveNow() {
  if (!props.demande?.id) return
  if (!canSaveCorrections.value) {
    if (saveDisabledReason.value) notify.error(saveDisabledReason.value)
    if (isFieldTechRole.value) {
      if (fieldRoleChronoKeysIncomplete.value || chronoContradictions.value.length > 0) {
        tab.value = '3'
      } else {
        tab.value = '2'
      }
    }
    return
  }
  syncDistanceParcourueToForm()
  const kmParcouru = parseDecimalInput(form.value.distance_parcourue)
  if (kmParcouru === null || kmParcouru < 0) {
    notify.error('Le kilométrage parcouru (km) est obligatoire (ex. 4000 ou 400,5).')
    tab.value = '2'
    return
  }
  if (!initialForm.value) {
    initialForm.value = JSON.parse(JSON.stringify(form.value))
  }

  let { payload, flags } = buildPartialDemandeCorrectionPayload(
    initialForm.value,
    form.value,
    props.demande.wizard_metadata,
  )
  payload = stripClientFieldsFromCorrectionPayload(payload)
  if (!showClientTab.value) {
    flags = { ...flags, client: false, ids: flags.ids && Object.prototype.hasOwnProperty.call(payload, 'client_id') }
  }

  if (
    isFieldTechRole.value
    && authStore.hasRole('verificateur')
    && isInstallationPlusVai(props.demande)
  ) {
    const wiz = typeof payload.wizard_metadata === 'object' && payload.wizard_metadata
      ? { ...payload.wizard_metadata }
      : {}
    wiz[WIZARD_META_VERIFICATEUR_FICHE_TERRAIN_OK] = true
    wiz.verificateur_fiche_terrain_ok_at = new Date().toISOString()
    payload.wizard_metadata = wiz
  }

  if (Object.keys(payload).length === 0) {
    notify.info('Aucune modification à enregistrer.')
    return
  }

  const validation = validatePartialCorrection(
    payload,
    form.value,
    chronoFieldsRequired.value,
    flags,
  )
  if (!validation.ok) {
    notify.error(validation.message)
    tab.value = !showClientTab.value && validation.tab === '1' ? '2' : validation.tab
    return
  }

  saving.value = true
  try {
    const updated = await demandeStore.update(props.demande.id, payload)
    notify.success('Modifications enregistrées')
    emit('saved', updated)
    close()
  } catch (e) {
    const msg = e?.response?.data?.message
    const errs = e?.response?.data?.errors
    if (errs && typeof errs === 'object') {
      const first = Object.values(errs)[0]
      notify.error(Array.isArray(first) ? first[0] : String(first))
    } else {
      notify.error(msg || 'Enregistrement impossible.')
    }
  } finally {
    saving.value = false
  }
}
</script>

<style scoped lang="scss">
.corr-shell {
  width: min(96vw, 920px);
  max-width: 100%;
  max-height: 92vh;
  min-height: 280px;
  background: var(--bg-secondary);
  color: var(--text-primary);
  border: 1px solid var(--border);
  border-radius: 12px;
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.18);
}

.corr-shell--wide {
  width: 100%;
  max-width: 100%;
  max-height: 100%;
  height: 100%;
  border-radius: 0;
}

.corr-head {
  flex: 0 0 auto;
  background: var(--bg-hover);
  border-radius: 12px 12px 0 0;
}

.corr-head-sub {
  color: var(--text-secondary);
}

.corr-head-hint {
  color: var(--text-secondary);
  opacity: 0.95;
  line-height: 1.35;
}

.corr-tabs {
  flex: 0 0 auto;
  background: var(--bg-secondary);
  border-bottom: 1px solid var(--border);
}

.corr-tab {
  min-height: 48px;
  flex: 1 1 0;
  min-width: 0;
}

.corr-body {
  min-height: 0;
  flex: 1 1 auto;
  background: var(--bg-secondary);
}

.corr-panels :deep(.q-tab-panel) {
  padding-top: 8px;
}

.corr-foot {
  flex: 0 0 auto;
  background: var(--bg-hover);
  border-top: 1px solid var(--border);
  border-radius: 0 0 12px 12px;
}

.corr-ref-card {
  background: var(--bg-main);
  border-color: var(--border) !important;
}

.corr-table {
  font-size: 0.8125rem;
  word-break: break-word;
}

.corr-th {
  width: 38%;
  max-width: 160px;
  vertical-align: top;
  color: var(--text-secondary);
  font-weight: 600;
}

.corr-td {
  vertical-align: top;
  color: var(--text-primary);
}

.corr-info-banner {
  background: rgba(25, 118, 210, 0.08);
  color: var(--text-primary);
  border: 1px solid rgba(25, 118, 210, 0.25);
}

.corr-warn-banner {
  background: rgba(245, 124, 0, 0.1);
  color: var(--text-primary);
  border: 1px solid rgba(245, 124, 0, 0.35);
}

/*
 * Majuscules : informations affichées ET saisie dans les champs.
 * Uniformise la saisie avec les documents PDF (qui sont en majuscules).
 */
.corr-shell :deep(.q-field__native),
.corr-shell :deep(.q-field__input),
.corr-shell :deep(.q-field__native textarea),
.corr-shell :deep(.q-item),
.corr-shell :deep(.q-menu .q-item) {
  text-transform: uppercase;
}

.corr-table th,
.corr-table td,
.corr-th,
.corr-td {
  text-transform: uppercase;
}
</style>

<style lang="scss">
/* Portail : menus déroulants scrollables */
.corr-select-popup {
  max-height: min(60vh, 360px);
}
</style>
