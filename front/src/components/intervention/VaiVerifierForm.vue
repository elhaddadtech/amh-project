<template>
  <div v-if="loading" class="flex flex-center q-pa-xl">
    <q-spinner color="primary" size="48px" />
  </div>

  <div v-else-if="iv">
    <div class="text-h6 q-mb-sm">{{ ficheInterventionHeading }}</div>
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
      <q-tab
        v-for="tab in verifierStepTabs"
        :key="tab.displayStep"
        :name="tab.displayStep"
        :label="tab.label"
        :disable="isVerifierTabDisabled(tab)"
      />
    </q-tabs>

    <q-tab-panels v-model="currentStep" animated keep-alive>
      <q-tab-panel :name="displayStepForLogical(1)" class="q-pa-none q-pt-sm">
        <div class="row q-col-gutter-md">
          <q-card flat bordered class="col-12 q-pa-md">
            <div class="text-subtitle2 q-mb-sm">Présence de conflit d'intérêt</div>
            <q-option-group
              v-model="metadataVai.conflit_interet"
              :options="yesNoOptions"
              inline
            />
            <div v-if="metadataVai.conflit_interet === true" class="q-mt-sm">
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

          <q-card flat bordered class="col-12 q-pa-md">
            <div class="text-subtitle2 q-mb-sm">Critères de conformité ({{ step1Progress.done }}/{{ step1Progress.total }})</div>
            <q-card
              v-for="q in step1Questions"
              :key="q.id"
              flat
              bordered
              class="q-pa-sm q-mb-md question-card"
            >
              <div class="text-body2 text-weight-medium q-mb-sm">{{ toQuestionUpper(q.question_text) }}</div>
              <div class="row q-gutter-sm">
                <q-btn
                  class="col"
                  no-caps
                  :color="repMap[q.id].reponse_ok_nok === true ? 'positive' : 'grey-4'"
                  :text-color="repMap[q.id].reponse_ok_nok === true ? 'white' : 'dark'"
                  label="OK"
                  @click="repMap[q.id].reponse_ok_nok = true"
                />
                <q-btn
                  class="col"
                  no-caps
                  :color="repMap[q.id].reponse_ok_nok === false ? 'negative' : 'grey-4'"
                  :text-color="repMap[q.id].reponse_ok_nok === false ? 'white' : 'dark'"
                  label="NOK"
                  @click="repMap[q.id].reponse_ok_nok = false"
                />
              </div>
              <q-input
                v-model="repMap[q.id].observation"
                type="textarea"
                autogrow
                outlined
                dense
                label="Observation (optionnel)"
                class="q-mt-sm"
              />
            </q-card>
          </q-card>

          <q-card flat bordered class="col-12 q-pa-md">
            <div class="text-subtitle2 q-mb-sm">Mesures pneus</div>
            <div class="row q-col-gutter-sm q-mb-md">
              <DecimalMeasureInput
                v-model="conditions.ptac_kg"
                class="col-12 col-md-4"
                label="PTAC (kg)"
              />
              <div class="col-12 col-md-8 text-caption text-grey-7 q-pt-sm">
                {{ ptacUsureHint }}
              </div>
            </div>
            <div class="text-body2 text-weight-medium q-mb-sm">Pression et usure par pneu</div>
            <div class="text-caption text-grey-7 q-mb-sm">
              4 mesures d'usure par pneu. Conformité PTAC sur <strong>AG, AD, ARG, ARD</strong> (G1, D1, G5, D5).
            </div>

            <div class="pneu-measure-sides">
              <div
                v-for="side in pneuSideGroups"
                :key="side.side"
                class="pneu-measure-side"
              >
                <div
                  v-for="group in side.groups"
                  :key="group.key"
                  class="pneu-measure-card"
                >
                  <div class="pneu-measure-card__head">
                    <div>
                      <div class="pneu-measure-card__title">{{ group.title }}</div>
                      <div class="pneu-measure-card__subtitle">{{ group.usureCode }}</div>
                    </div>
                    <div class="pneu-measure-card__code">{{ group.code }}</div>
                  </div>
                  <DecimalMeasureInput
                    v-model="conditions[group.pressionKey]"
                    class="q-mb-sm"
                    :label="group.pressionLabel"
                  />
                  <div class="pneu-measure-card__section">Usure</div>
                  <div class="row q-col-gutter-sm">
                    <DecimalMeasureInput
                      v-for="idx in group.usureIndexes"
                      :key="`${group.key}-usure-${idx}`"
                      :model-value="conditions.usure_pneus[group.usureSide][idx]"
                      class="col-6 col-sm-3"
                      :label="usureInputLabel(group, idx)"
                      :error="usureCornerPtacNok(group.usureSide, idx)"
                      :error-message="usureCornerPtacErrorMessage(group.usureSide, idx)"
                      @update:model-value="(v) => { conditions.usure_pneus[group.usureSide][idx] = v }"
                    />
                  </div>
                </div>
              </div>
            </div>
            <q-separator class="q-my-md" style="border-top: 1px dotted rgba(255, 255, 255, 0.35)" />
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
              <q-input v-model="conditions.reference_pneu" class="col-12 col-md-6" outlined dense label="Référence pneu" />
            </div>
          </q-card>
        </div>
      </q-tab-panel>

      <q-tab-panel :name="displayStepForLogical(2)" class="q-pa-none q-pt-sm">
        <q-card flat bordered class="q-pa-md">
          <div class="text-subtitle2 q-mb-sm">Contrôles chronotachygraphe ({{ step2Progress.done }}/{{ step2Progress.total }})</div>
          <q-card
            v-for="q in step2Questions"
            :key="q.id"
            flat
            bordered
            class="q-pa-sm q-mb-md question-card"
          >
            <div class="text-body2 text-weight-medium q-mb-sm">{{ toQuestionUpper(q.question_text) }}</div>
            <div class="row q-gutter-sm">
              <q-btn
                class="col"
                no-caps
                :color="repMap[q.id].reponse_ok_nok === true ? 'positive' : 'grey-4'"
                :text-color="repMap[q.id].reponse_ok_nok === true ? 'white' : 'dark'"
                label="OK"
                @click="repMap[q.id].reponse_ok_nok = true"
              />
              <q-btn
                class="col"
                no-caps
                :color="repMap[q.id].reponse_ok_nok === false ? 'negative' : 'grey-4'"
                :text-color="repMap[q.id].reponse_ok_nok === false ? 'white' : 'dark'"
                label="NOK"
                @click="repMap[q.id].reponse_ok_nok = false"
              />
            </div>
            <q-input
              v-model="repMap[q.id].observation"
              type="textarea"
              autogrow
              outlined
              dense
              label="Observation (optionnel)"
              class="q-mt-sm"
            />
          </q-card>
          <q-separator class="q-my-md" style="border-top: 1px dotted rgba(255, 255, 255, 0.35)" />
          <div class="row q-col-gutter-md">
            <q-input
              v-model.number="temperatureControle"
              class="col-12"
              outlined
              dense
              type="number"
              label="MESURE TEMPERATURE (°C)"
            />
            <div class="col-12 q-mt-xs">
              <div class="text-body2 q-mb-xs text-weight-medium">DEPOSE POUR ECHANGE STANDARD</div>
              <div class="row q-gutter-sm">
                <q-btn
                  class="col"
                  no-caps
                  :color="metadataVai.depose_echange_standard === true ? 'positive' : 'grey-4'"
                  :text-color="metadataVai.depose_echange_standard === true ? 'white' : 'dark'"
                  label="Oui"
                  @click="metadataVai.depose_echange_standard = true"
                />
                <q-btn
                  class="col"
                  no-caps
                  :color="metadataVai.depose_echange_standard === false ? 'negative' : 'grey-4'"
                  :text-color="metadataVai.depose_echange_standard === false ? 'white' : 'dark'"
                  label="Non"
                  @click="metadataVai.depose_echange_standard = false"
                />
              </div>
            </div>
            <div class="col-12 q-mt-xs">
              <div class="text-body2 q-mb-xs text-weight-medium">VOLTAGE</div>
              <div class="row q-gutter-sm">
                <q-btn
                  class="col"
                  no-caps
                  :color="metadataVai.voltage === '12V' ? 'primary' : 'grey-4'"
                  :text-color="metadataVai.voltage === '12V' ? 'white' : 'dark'"
                  label="12V"
                  @click="metadataVai.voltage = '12V'"
                />
                <q-btn
                  class="col"
                  no-caps
                  :color="metadataVai.voltage === '24V' ? 'primary' : 'grey-4'"
                  :text-color="metadataVai.voltage === '24V' ? 'white' : 'dark'"
                  label="24V"
                  @click="metadataVai.voltage = '24V'"
                />
              </div>
            </div>
          </div>
        </q-card>
      </q-tab-panel>

      <q-tab-panel :name="displayStepForLogical(3)" class="q-pa-none q-pt-sm">
        <q-card flat bordered class="q-pa-md">
          <div class="row items-center justify-between q-mb-sm">
            <div class="text-subtitle2">Matériels contrôlés</div>
            <q-chip dense color="grey-3" text-color="dark" class="text-weight-medium">
              {{ selectedEquipementsCount }} matériel{{ selectedEquipementsCount > 1 ? 's' : '' }}
            </q-chip>
          </div>
          <div class="materiels-grid q-mb-sm">
            <q-btn
              v-for="m in activeMateriels"
              :key="m.code_amh"
              flat
              no-caps
              class="materiel-item"
              :class="{ 'materiel-item--selected': isMaterielSelected(m.code_amh) }"
              @click="toggleMateriel(m.code_amh)"
            >
              <div class="row items-center no-wrap full-width">
                <q-checkbox
                  :model-value="isMaterielSelected(m.code_amh)"
                  dense
                  disable
                  class="q-mr-sm"
                />
                <span class="text-body1">{{ m.code_amh }}</span>
              </div>
            </q-btn>
          </div>

          <q-separator class="q-my-md" />

          <div class="row q-col-gutter-md">
            <div class="col-12 col-md-6">
              <div class="text-subtitle2 q-mb-sm">Compatibilité avec plage d'étalonnage 2400 imp/km &lt; k et/ou W &lt; 35000 imp/km</div>
              <div class="row q-gutter-sm">
                <q-btn
                  class="col"
                  no-caps
                  :color="essais.compatible_etalonnage === true ? 'positive' : 'grey-4'"
                  :text-color="essais.compatible_etalonnage === true ? 'white' : 'dark'"
                  label="Oui"
                  @click="essais.compatible_etalonnage = true"
                />
                <q-btn
                  class="col"
                  no-caps
                  :color="essais.compatible_etalonnage === false ? 'negative' : 'grey-4'"
                  :text-color="essais.compatible_etalonnage === false ? 'white' : 'dark'"
                  label="Non"
                  @click="essais.compatible_etalonnage = false"
                />
              </div>
              <q-input
                v-model="essais.refus_incompatibilite"
                class="q-mt-sm"
                outlined
                dense
                type="textarea"
                autogrow
                label="Motif de refus (obligatoire si Non)"
              />
            </div>
            <div class="col-12 col-md-6">
              <div class="text-subtitle2 q-mb-sm">Inspection sous accréditation</div>
              <div class="row q-gutter-sm">
                <q-btn
                  class="col"
                  no-caps
                  :color="metadataVai.inspection_sous_accreditation === true ? 'positive' : 'grey-4'"
                  :text-color="metadataVai.inspection_sous_accreditation === true ? 'white' : 'dark'"
                  label="Oui"
                  @click="metadataVai.inspection_sous_accreditation = true"
                />
                <q-btn
                  class="col"
                  no-caps
                  :color="metadataVai.inspection_sous_accreditation === false ? 'negative' : 'grey-4'"
                  :text-color="metadataVai.inspection_sous_accreditation === false ? 'white' : 'dark'"
                  label="Non"
                  @click="metadataVai.inspection_sous_accreditation = false"
                />
              </div>
            </div>
          </div>
        </q-card>
      </q-tab-panel>

      <q-tab-panel :name="displayStepForLogical(4)" class="q-pa-none q-pt-sm">
        <q-card flat bordered class="q-pa-md q-mb-md">
          <div class="text-subtitle2 q-mb-sm">Contrôle disque</div>
          <div v-if="useHorloge85p7Rule" class="text-caption text-grey-7 q-mb-sm">
            Dérive d’horloge : saisir la <strong>valeur (s)</strong>. L’<strong>écart calculé</strong> (colonne rapport)
            est dérivé automatiquement ; conforme si |écart| ≤ {{ HORLOGE_ECART_MAX }} s.
          </div>
          <div class="row q-col-gutter-sm">
            <DecimalMeasureInput
              :model-value="disque.kilometrage_avant"
              class="col-12 col-md-6"
              label="Kilométrage avant"
              :error="kilometrageOrderInvalid"
              :error-message="kilometrageOrderErrorMessage"
              @live="(v) => { kilometrageDraft.avant = v }"
              @update:model-value="onKilometrageAvant"
            />
            <DecimalMeasureInput
              :model-value="disque.kilometrage_apres"
              class="col-12 col-md-6"
              label="Kilométrage après"
              :error="kilometrageOrderInvalid"
              :error-message="kilometrageOrderErrorMessage"
              @live="(v) => { kilometrageDraft.apres = v }"
              @update:model-value="onKilometrageApres"
            />
          </div>

          <div class="row q-col-gutter-sm q-mt-sm">
            <template v-if="useHorloge85p7Rule">
              <DecimalMeasureInput
                v-model="disque.horloge_valeur"
                class="col-12 col-md-4"
                label="Dérive horloge (s)"
                :hint="horlogeEcartHint"
                signed-display
              />
              <div class="col-12 col-md-8">
                <div class="text-subtitle2 q-mb-xs">Conforme (auto.)</div>
                <q-chip
                  :color="disque.horloge_conforme === true ? 'positive' : (disque.horloge_conforme === false ? 'negative' : 'grey-5')"
                  text-color="white"
                  class="text-weight-medium"
                >
                  {{ disque.horloge_conforme === true ? 'Conforme' : (disque.horloge_conforme === false ? 'Non conforme' : '—') }}
                </q-chip>
              </div>
            </template>
            <template v-else>
              <DecimalMeasureInput
                v-model="disque.horloge_valeur"
                class="col-12 col-md-4"
                label="Dérive horloge (valeur)"
                hint="Nombre avec virgule ou point (négatif autorisé)"
                signed-display
              />
              <div class="col-12 col-md-8">
                <div class="text-subtitle2 q-mb-xs">Dérive horloge conforme</div>
                <div class="row q-gutter-sm">
                  <q-btn
                    class="col"
                    no-caps
                    :color="disque.horloge_conforme === true ? 'positive' : 'grey-4'"
                    :text-color="disque.horloge_conforme === true ? 'white' : 'dark'"
                    label="Oui"
                    @click="disque.horloge_conforme = true"
                  />
                  <q-btn
                    class="col"
                    no-caps
                    :color="disque.horloge_conforme === false ? 'negative' : 'grey-4'"
                    :text-color="disque.horloge_conforme === false ? 'white' : 'dark'"
                    label="Non"
                    @click="disque.horloge_conforme = false"
                  />
                </div>
              </div>
            </template>
          </div>

          <div class="row q-col-gutter-sm q-mt-sm">
            <DecimalMeasureInput
              :model-value="disque.distance_valeur"
              class="col-12 col-md-4"
              label="Distance (valeur)"
              readonly
              :hint="distanceConformiteHintText"
            />
            <div class="col-12 col-md-8">
              <div class="text-subtitle2 q-mb-xs">Distance conforme (auto.)</div>
              <q-chip
                :color="disque.distance_conforme === true ? 'positive' : (disque.distance_conforme === false ? 'negative' : 'grey-5')"
                text-color="white"
                class="text-weight-medium"
              >
                {{ disque.distance_conforme === true ? 'Conforme' : (disque.distance_conforme === false ? 'Non conforme' : '—') }}
              </q-chip>
            </div>
          </div>
        </q-card>
      </q-tab-panel>

      <q-tab-panel :name="displayStepForLogical(5)" class="q-pa-none q-pt-sm">
        <q-card flat bordered class="q-pa-md q-mb-md">
          <div class="text-subtitle2 q-mb-sm">Essais métrologiques</div>
          <div class="text-caption text-grey-7 q-mb-sm">
            Saisir d’abord <strong>L (mm)</strong> : <strong>strictement</strong> entre
            {{ L_UNIQUE_MIN_MM }} et {{ L_UNIQUE_MAX_MM }} mm. Si L ≥
            {{ L_METRO_SEUIL_MM }} : ensuite
            <template v-if="effectiveTestsVitessePlageVp">
              <strong>uniquement W et k</strong> (pas de Ld / Lg).
            </template>
            <template v-else>
              <strong>uniquement W1, W2, W3, W moyen, k</strong> (pas de Ld / Lg).
            </template>
            Si L &lt; {{ L_METRO_SEUIL_MM }} : saisir
            <strong>Ld</strong> et <strong>Lg</strong> ; Lm = (Ld + Lg) / 2, puis
            <strong>W</strong><template v-if="!effectiveTestsVitessePlageVp"> (W1…W moyen)</template> et k.
            &nbsp;W et k : {{ W_METRO_PLAGE_TEXTE }}.
          </div>
          <div class="row q-col-gutter-sm q-mb-sm">
            <q-input
              v-model.number="metadataVai.metrologie_l"
              class="col-12 col-md-6"
              outlined
              dense
              type="number"
              label="L (mm)"
              :rules="[ruleLPlage1000_5000]"
              lazy-rules
              @blur="onLPlageBlurAlert"
            />
          </div>
          <div v-if="metrologieCourtL" class="row q-col-gutter-sm q-mb-sm">
            <q-input v-model.number="essais.l_ins_mm" class="col-6 col-md-3" outlined dense type="number" label="Ld (mm)" />
            <q-input v-model.number="essais.l_cor_mm" class="col-6 col-md-3" outlined dense type="number" label="Lg (mm)" />
            <q-input
              :model-value="lMoyenMetrologieCalc"
              class="col-6 col-md-3"
              outlined
              dense
              readonly
              type="text"
              label="Lm (mm) = (Ld + Lg) / 2"
            />
          </div>
          <div v-if="lPlageValide" class="row q-col-gutter-sm">
            <template v-if="effectiveTestsVitessePlageVp">
              <q-input
                v-model.number="essais.w_moyen"
                class="col-12 col-md-6"
                outlined
                dense
                type="number"
                label="W"
                hint="Valeur reprise dans le rapport (imp/km)"
                persistent-hint
                :rules="[ruleWQuasarObligatoire]"
                lazy-rules
                @blur="() => onWBlurAlert('W', essais.w_moyen)"
              />
              <q-input
                v-model.number="essais.k_ins"
                class="col-12 col-md-6"
                outlined
                dense
                type="number"
                label="k"
                :rules="[ruleKQuasarObligatoire]"
                lazy-rules
                @blur="onKBlurAlert"
              />
            </template>
            <template v-else>
              <q-input
                v-model.number="essais.w1"
                class="col-6 col-md-3"
                outlined
                dense
                type="number"
                label="W1"
                :rules="[ruleWQuasarObligatoire]"
                lazy-rules
                @blur="() => onWBlurAlert('W1', essais.w1)"
              />
              <q-input
                v-model.number="essais.w2"
                class="col-6 col-md-3"
                outlined
                dense
                type="number"
                label="W2"
                :rules="[ruleWQuasarObligatoire]"
                lazy-rules
                @blur="() => onWBlurAlert('W2', essais.w2)"
              />
              <q-input
                v-model.number="essais.w3"
                class="col-6 col-md-3"
                outlined
                dense
                type="number"
                label="W3"
                :rules="[ruleWQuasarObligatoire]"
                lazy-rules
                @blur="() => onWBlurAlert('W3', essais.w3)"
              />
              <q-input
                v-model.number="essais.w_moyen"
                class="col-6 col-md-3"
                outlined
                dense
                type="number"
                label="W moyen (imp/km)"
                hint="Valeur principale reprise dans le rapport"
                persistent-hint
                :rules="[ruleWQuasarObligatoire]"
                lazy-rules
                @blur="() => onWBlurAlert('W (moyen)', essais.w_moyen)"
              />
              <q-input
                v-model.number="essais.k_ins"
                class="col-6 col-md-3"
                outlined
                dense
                type="number"
                label="k"
                :rules="[ruleKQuasarObligatoire]"
                lazy-rules
                @blur="onKBlurAlert"
              />
            </template>
          </div>
        </q-card>

        <q-card flat bordered class="q-pa-md q-mb-md">
          <div class="text-subtitle2 q-mb-sm">Tests de vitesse</div>
          <p class="text-body2 text-grey-7 q-mb-md">
            Grille selon la <strong>V max</strong> de la demande (chronotachygraphe) : même logique que pour
            l’installateur (profil 125, 140 ou 180 km/h).
            <template v-if="effectiveTestsVitessePlageVp">
              <span class="text-weight-medium"> Plage d’écart conforme (VP) : ±6 km/h.</span>
            </template>
          </p>
          <VitesseActiviteTestsList
            v-model="activityTests"
            :cible-verrouillee-kmh="effectiveActiviteKmh"
            append-demande-zero-row
            :conforme-ecart-min="activityConformeEcartMin"
            :conforme-ecart-max="activityConformeEcartMax"
          />
        </q-card>

        <q-card flat bordered class="q-pa-md">
          <div class="text-subtitle2 q-mb-sm">Test 1000m</div>
          <p class="text-body2 text-grey-7 q-mb-sm">
            <template v-if="effectiveTestsVitessePlageVp">
              <span class="text-weight-medium">Demande de type VP</span> — test 1000 m : saisir vitesse banc
              et vitesse chrono ; <strong>écart vitesse</strong> calculé automatiquement
              (chrono − banc, conforme si <span class="text-weight-medium">±6 km/h</span>).
              Saisir distance banc, distance chrono et <strong>écart distance (%)</strong>
              (conforme si <span class="text-weight-medium">±4 %</span>).
            </template>
            <template v-else>
              Saisir vitesse banc et vitesse chrono ; <strong>écart vitesse</strong> calculé automatiquement
              (chrono − banc, conforme si <span class="text-weight-medium">±4 km/h</span>).
              Saisir distance banc, distance chrono et <strong>écart distance (%)</strong>
              (conforme si <span class="text-weight-medium">±2 %</span>).
            </template>
          </p>
          <div class="text-subtitle2 q-mb-xs">Vitesse</div>
          <div class="row q-col-gutter-sm q-mb-sm items-start">
            <DecimalMeasureInput
              v-model="test1000.vitesse_banc_kmh"
              class="col-4 col-md-3"
              label="Vitesse banc"
              @live="onTest1000VitesseBancLive"
            />
            <DecimalMeasureInput
              v-model="test1000.vitesse_chrono_kmh"
              class="col-4 col-md-3"
              label="Vitesse chrono"
              @live="onTest1000VitesseChronoLive"
            />
            <DecimalMeasureInput
              :model-value="test1000.ecart_vitesse_kmh"
              class="col-4 col-md-4"
              label="Écart vitesse"
              signed-display
              readonly
              hint="Calculé : vitesse chrono − vitesse banc"
            />
            <div class="col-6 col-md-2">
              <div class="text-subtitle2 q-mb-xs">Conformité vitesse</div>
              <q-chip
                :color="test1000VitesseConforme === true ? 'positive' : (test1000VitesseConforme === false ? 'negative' : 'grey-5')"
                text-color="white"
                class="text-weight-medium"
              >
                {{ test1000VitesseConforme === true ? 'Conforme' : (test1000VitesseConforme === false ? 'Non conforme' : '—') }}
              </q-chip>
            </div>
          </div>

          <div class="text-subtitle2 q-mb-xs q-mt-sm">Distance</div>
          <div class="row q-col-gutter-sm items-end">
            <DecimalMeasureInput
              v-model="test1000.distance_banc_m"
              class="col-6 col-md-3"
              label="Distance banc"
              @live="onTest1000DistanceBancLive"
            />
            <DecimalMeasureInput
              v-model="test1000.distance_chrono_m"
              class="col-6 col-md-3"
              label="Distance chrono"
              @live="onTest1000DistanceChronoLive"
            />
            <DecimalMeasureInput
              v-model="test1000.ecart_distance_pct"
              class="col-6 col-md-4"
              label="Écart distance (%)"
              signed-display
              @live="onTest1000EcartDistanceLive"
            />
            <div class="col-6 col-md-2">
              <div class="text-subtitle2 q-mb-xs">Conformité distance</div>
              <q-chip
                :color="test1000DistanceConforme === true ? 'positive' : (test1000DistanceConforme === false ? 'negative' : 'grey-5')"
                text-color="white"
                class="text-weight-medium"
              >
                {{ test1000DistanceConforme === true ? 'Conforme' : (test1000DistanceConforme === false ? 'Non conforme' : '—') }}
              </q-chip>
            </div>
          </div>
        </q-card>
      </q-tab-panel>

      <q-tab-panel :name="displayStepForLogical(6)" class="q-pa-none q-pt-sm">
        <template v-if="nonConformRejetUiActive">
          <q-banner rounded dense class="bg-warning text-dark q-mb-md">
            <strong>Non-conformité détectée.</strong>
            Complétez les rubriques ci-dessous puis confirmez le rejet,
            ou revenez aux étapes précédentes pour corriger.
          </q-banner>

          <InterventionPhotoTypeSection
            :key="nonConformVehiculePhotoSection.type"
            :title="nonConformVehiculePhotoSection.title"
            :caption="nonConformVehiculePhotoSection.caption"
            :min-count="nonConformVehiculePhotoSection.min"
            :photos="photosByType(nonConformVehiculePhotoSection.type)"
            :uploading="photosUploadingType === nonConformVehiculePhotoSection.type"
            :show-camera="showCameraButton"
            :deleting-photo-ids="deletingPhotoIds"
            class="q-mb-md"
            @files-picked="(files) => onSectionFilesPicked(nonConformVehiculePhotoSection, files)"
            @take-camera="() => takePhotoWithCameraForSection(nonConformVehiculePhotoSection)"
            @delete="deleteInterventionPhoto"
          />

          <InterventionPhotoTypeSection
            :key="nonConformMotifPhotoSection.type"
            :title="nonConformMotifPhotoSection.title"
            :caption="nonConformMotifPhotoSection.caption"
            :min-count="nonConformMotifPhotoSection.min"
            :photos="photosByType(nonConformMotifPhotoSection.type)"
            :uploading="photosUploadingType === nonConformMotifPhotoSection.type"
            :show-camera="showCameraButton"
            :deleting-photo-ids="deletingPhotoIds"
            class="q-mb-md"
            @files-picked="(files) => onSectionFilesPicked(nonConformMotifPhotoSection, files)"
            @take-camera="() => takePhotoWithCameraForSection(nonConformMotifPhotoSection)"
            @delete="deleteInterventionPhoto"
          />

          <q-card flat bordered class="q-pa-md">
            <div class="text-subtitle2 q-mb-xs">Motif de non-conformité</div>
            <div class="text-caption text-grey-7 q-mb-sm">
              Décrivez précisément la non-conformité constatée (obligatoire).
            </div>
            <q-input
              v-model="rejetMotifTerrain"
              type="textarea"
              autogrow
              outlined
              :rows="5"
              placeholder="Saisir le motif de rejet…"
              :rules="[(v) => !!(String(v || '').trim()) || 'Motif obligatoire']"
            />
          </q-card>
        </template>

        <template v-else>
          <q-banner v-if="!adminCorrectionMode" rounded dense class="bg-info text-white q-mb-md">
            Toutes les rubriques ci-dessous sont <strong>obligatoires</strong> avant de valider la fiche d'intervention.
            Sur mobile, chaque champ permet la <strong>caméra</strong> ou la <strong>galerie</strong>.
          </q-banner>

          <q-banner
            v-if="demandeCarnetPhotoCount > 0"
            rounded
            dense
            class="bg-grey-9 q-mb-md"
          >
            Carnet métrologique : {{ demandeCarnetPhotoCount }} photo(s) déjà enregistrée(s) sur la fiche demande (ADV).
          </q-banner>

          <InterventionPhotoTypeSection
            v-for="section in vaiPhotoSections"
            :key="section.type"
            :title="section.title"
            :caption="section.caption"
            :min-count="effectiveMinForSection(section)"
            :photos="sectionPhotosForDisplay(section)"
            :readonly-photo-ids="section.type === 'carnet_metrologique' ? carnetReadonlyPhotoIds : []"
            :uploading="photosUploadingType === section.type"
            :show-camera="showCameraButton"
            :deleting-photo-ids="deletingPhotoIds"
            @files-picked="(files) => onSectionFilesPicked(section, files)"
            @take-camera="() => takePhotoWithCameraForSection(section)"
            @delete="deleteInterventionPhoto"
          />
        </template>
      </q-tab-panel>
    </q-tab-panels>

    <q-banner v-if="!currentStepValid && missingFields.length" rounded dense class="bg-warning text-dark q-mb-md">
      <strong>Champs à compléter :</strong>
      <ul class="q-ma-none q-pl-md">
        <li v-for="f in missingFields" :key="f">{{ f }}</li>
      </ul>
    </q-banner>

    <div class="row q-gutter-sm q-mt-md intervention-form-actions">
      <q-btn flat color="primary" label="Précédent" :disable="currentStep <= 1 || stepping" @click="goPrev" />
      <q-btn
        v-if="currentStep < 6"
        color="primary"
        :label="nonConformRejetUiActive ? 'Photos (non-conformité)' : 'Suivant'"
        :disable="(!currentStepValid && !nonConformRejetUiActive) || stepping"
        :loading="stepping"
        @click="goNext"
      />
      <q-btn outline color="grey-8" :label="saveDraftButtonLabel" :loading="saving" @click="handleSaveDraft" />
      <q-btn
        v-if="currentStep === 6 && !adminCorrectionMode"
        :color="nonConformRejetUiActive ? 'negative' : 'positive'"
        :label="finishButtonLabel"
        :loading="finishing"
        :disable="finishDisabled"
        @click="finish"
      />
      <q-btn v-if="showCloseButton" flat color="grey-8" label="Fermer" @click="$emit('close')" />
    </div>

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

    <q-dialog v-model="test1000RenvoiDialogOpen" persistent>
      <q-card style="min-width: 420px; max-width: 95vw">
        <q-card-section class="bg-negative text-white row items-center q-gutter-sm">
          <q-icon name="report" size="26px" />
          <div class="text-h6">TEST 1000 m NON CONFORME</div>
        </q-card-section>
        <q-card-section class="text-body2">
          Le TEST 1000 m (banc à rouleaux 50 km/h ±5 km/h) est <strong>non conforme</strong>.
          La demande sera <strong>renvoyée à l'Installateur</strong> pour retraitement de la demande.
          <div class="text-caption text-grey-7 q-mt-sm hidden">
            Les valeurs actuelles seront conservées dans l'historique, et les nouvelles valeurs
            saisies par l'Installateur deviendront les valeurs de référence.
          </div>
        </q-card-section>
        <q-separator />
        <q-card-actions align="right">
          <q-btn flat color="grey-8" label="Continuer la saisie" :disable="renvoiSubmitting" @click="test1000RenvoiDialogOpen = false" />
          <q-btn
            unelevated
            color="negative"
            icon="send"
            label="Enregistrer & Renvoyer à l'Installateur"
            :loading="renvoiSubmitting"
            @click="confirmRenvoiTest1000m"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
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
import { useOfflineQueueStore } from '../../stores/offlineQueue'
import {
  vaiFindFirstNonConformLogicalStep,
  vaiHasBlockingNonConformite,
  vaiHasMesuresBlockingNonConformite,
  vaiHasQuestionsBlockingNonConformite,
  vaiHasSaisieBlockingNonConformite,
} from '../../utils/interventionNonConforme'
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
  CONFORME_ECART_MAX,
  CONFORME_ECART_MIN,
  CONFORME_ECART_VP_MAX,
  CONFORME_ECART_VP_MIN,
  normalizeTestsActiviteVitesse,
  toPayloadTestActiviteRow,
  VITESSE_MATRIX_ROW_COUNT_VERIFIER,
} from '../../utils/vitesseActiviteCible'
import VitesseActiviteTestsList from './VitesseActiviteTestsList.vue'
import DecimalMeasureInput from './DecimalMeasureInput.vue'
import InterventionPhotoTypeSection from './InterventionPhotoTypeSection.vue'
import {
  ensureMarquePneuInOptions,
  marquePneuToSelectOptions,
  normalizeMarquesPneuList,
} from '../../utils/marquesPneu'
import {
  VAI_VERIFIER_PHOTO_SECTIONS,
  NON_CONFORM_VEHICULE_PHOTO_SECTION,
  NON_CONFORM_MOTIF_PHOTO_SECTION,
  interventionPhotosByType,
  vaiVerifierPhotosComplete,
  vaiVerifierPhotoSectionsMissing,
  nonConformRejetPhotosComplete,
  nonConformRejetPhotosMissing,
} from '../../utils/vaiVerifierPhotoSections'
import {
  DOC_CARNET_METROLOGIQUE,
  filterPhotosByType,
  normalizePhotosDocuments,
} from '../../utils/demandePhotosDocuments'
import {
  useHorlogeDeriveRule85p7,
  HORLOGE_DERIVE_ECART_MAX_SEC as HORLOGE_ECART_MAX,
  horlogeEcartConformiteHint,
  parseHorlogeEcartInput,
  horlogeConformeFromEcart,
  normalizeHorlogeEcartFromLegacyDisque,
} from '../../utils/controleDisqueHorloge85p7'
import {
  computeDistanceEcartPercent,
  distanceConformeFromEcartPercent,
  distanceConformiteHint,
} from '../../utils/controleDisqueDistanceConformite'
import {
  emptyUsurePneus,
  normalizeUsurePneus,
  serializeUsurePneus,
  usurePneusIsComplete,
  USURE_PNEUS_ARRIERE_OFFSET,
} from '../../utils/usurePneus'
import {
  evaluateUsurePneusPtacCorners,
  isUsureDesPneusControleQuestion,
  isUsurePneusCornerIndex,
  usureMinimaleMmHintFromPtac,
} from '../../utils/usurePneusPtacConformite'
import { normalizeControleDisqueKmForApi, parseDecimalInput } from '../../utils/decimalInput'
import { computeLmFromLdLgMm, formatLmFromLdLgDisplay } from '../../utils/metrologieLm'

const props = defineProps({
  interventionId: { type: [Number, String], required: true },
  demandeId: { type: [Number, String], default: null },
  photosDocuments: { type: Array, default: () => [] },
  /** V max (km/h) de la fiche demande — même cible que pour l’installateur */
  activiteVitesseKmh: { type: Number, default: null },
  /** Kilométrage parcouru (km) saisi sur la demande — reprise sur distance_parcourue et kilométrage avant si absent */
  distanceParcourueKmh: { type: Number, default: null },
  /** Installation + VAI : kilométrage après installateur repris comme kilométrage avant vérificateur. */
  kilometrageAvantPrefillKmh: { type: Number, default: null },
  /** VP seule : tests activité ±6 km/h ; VAI / autres : ±4 (inchangé). */
  testsVitessePlageVp: { type: Boolean, default: false },
  prestationCodes: { type: Array, default: null },
  showCloseButton: { type: Boolean, default: false },
  /** Admin via « Modifier la demande » : sauvegarde sans terminer / sans rejet auto */
  adminCorrectionMode: { type: Boolean, default: false },
})

const emit = defineEmits(['saved', 'finished', 'close', 'documents-changed'])

const toast = useToast()
const $q = useQuasar()
const ivStore = useInterventionStore()
const offlineQueue = useOfflineQueueStore()
const showCameraButton = computed(() => {
  const platform = Capacitor.getPlatform()
  return platform === 'android' || platform === 'ios'
})

const loading = ref(true)
const saving = ref(false)
const finishing = ref(false)
const stepping = ref(false)
/** Dernière valeur connue de non-conformité bloquante (évite dialogue au chargement ; transition false→true = ouverture immédiate). */
const lastHadBlockingNonConform = ref(false)
/** Non-conformité mesures confirmée via « Suivant » (pas pendant la saisie). */
const mesuresNonConformTriggered = ref(false)
/** Étapes logiques avec champs de saisie — vérification non-conformité au « Suivant » uniquement. */
const SAISIE_LOGICAL_STEPS = [1, 4, 5]
/** Délai avant rejet auto (photos + motif complets) — laisser le temps de saisir / corriger. */
const AUTO_REJECT_DELAY_MS = 60_000
const autoRejectTimer = ref(null)
const currentStep = ref(1)
const iv = ref(null)
const questions = ref([])
const materiels = ref([])
const temperatureControle = ref(null)
const deletingPhotoIds = ref([])
const photosUploadingType = ref(null)
const cameraTargetSection = ref(null)
const localPhotosDocuments = ref([])
const rejetMotifTerrain = ref('')
const repMap = reactive({})
const conflictUnavailableDialogOpen = ref(false)
const marquesPneu = ref([])
const marquesPneuLoading = ref(false)
/** Dernière valeur demande appliquée — permet de resynchroniser si la correction change le km parcouru. */
const lastDemandeDistanceKmApplied = ref(null)
/** Dernier kilométrage avant prérempli depuis le cycle installateur. */
const lastKilometrageAvantPrefillApplied = ref(null)

const marquePneuSelectOptions = computed(() =>
  marquePneuToSelectOptions(ensureMarquePneuInOptions(marquesPneu.value, conditions.marque_pneu)),
)

const yesNoOptions = [
  { label: 'Oui', value: true },
  { label: 'Non', value: false },
]
const okNokOptions = [
  { label: 'OK', value: true },
  { label: 'NOK', value: false },
]

const pneuMesureGroups = [
  {
    key: 'ag',
    title: 'Gauche',
    code: 'AG',
    pressionKey: 'pression_ag',
    pressionLabel: 'Pression AG',
    usureCode: 'Usure DAG - G1 à G4',
    usureSide: 'g',
    usurePrefix: 'G',
    usureIndexes: [0, 1, 2, 3],
  },
  {
    key: 'ad',
    title: 'Droite',
    code: 'AD',
    pressionKey: 'pression_ad',
    pressionLabel: 'Pression AD',
    usureCode: 'Usure DAD - D1 à D4',
    usureSide: 'd',
    usurePrefix: 'D',
    usureIndexes: [0, 1, 2, 3],
  },
  {
    key: 'arg',
    title: 'Gauche',
    code: 'ARG',
    pressionKey: 'pression_arg',
    pressionLabel: 'Pression ARG',
    usureCode: 'Usure DAG - G5 à G8',
    usureSide: 'g',
    usurePrefix: 'G',
    usureIndexes: [4, 5, 6, 7],
  },
  {
    key: 'ard',
    title: 'Droite',
    code: 'ARD',
    pressionKey: 'pression_ard',
    pressionLabel: 'Pression ARD',
    usureCode: 'Usure DAD - D5 à D8',
    usureSide: 'd',
    usurePrefix: 'D',
    usureIndexes: [4, 5, 6, 7],
  },
]

function usureInputLabel(group, idx) {
  return `${group.usurePrefix} ${idx + 1}`
}

/** Regroupement visuel des cartes pneu par côté (gauche / droite). */
const pneuSideGroups = [
  {
    side: 'gauche',
    groups: [pneuMesureGroups.find((g) => g.key === 'ag'), pneuMesureGroups.find((g) => g.key === 'arg')],
  },
  {
    side: 'droite',
    groups: [pneuMesureGroups.find((g) => g.key === 'ad'), pneuMesureGroups.find((g) => g.key === 'ard')],
  },
]

const conditions = reactive({
  pression_ag: null,
  pression_ad: null,
  pression_arg: null,
  pression_ard: null,
  ptac_kg: null,
  usure_ag: null,
  usure_ad: null,
  usure_arg: null,
  usure_ard: null,
  usure_pneus: emptyUsurePneus(),
  marque_pneu: '',
  reference_pneu: '',
})

function assignConditionsPrealable(cp) {
  const row = cp && typeof cp === 'object' ? cp : {}
  conditions.pression_ag = row.pression_ag ?? null
  conditions.pression_ad = row.pression_ad ?? null
  conditions.pression_arg = row.pression_arg ?? null
  conditions.pression_ard = row.pression_ard ?? null
  conditions.ptac_kg = row.ptac_kg ?? null
  conditions.marque_pneu = row.marque_pneu ?? ''
  conditions.reference_pneu = row.reference_pneu ?? ''
  conditions.usure_pneus = normalizeUsurePneus(row.usure_pneus, row)
  const s = serializeUsurePneus(conditions.usure_pneus)
  conditions.usure_ag = s.g[0]
  conditions.usure_ad = s.d[0]
  conditions.usure_arg = s.g[USURE_PNEUS_ARRIERE_OFFSET]
  conditions.usure_ard = s.d[USURE_PNEUS_ARRIERE_OFFSET]
}

function conditionsPrealablePayload() {
  const s = serializeUsurePneus(conditions.usure_pneus)
  return {
    pression_ag: conditions.pression_ag,
    pression_ad: conditions.pression_ad,
    pression_arg: conditions.pression_arg,
    pression_ard: conditions.pression_ard,
    ptac_kg: conditions.ptac_kg,
    marque_pneu: conditions.marque_pneu,
    reference_pneu: conditions.reference_pneu,
    usure_pneus: s,
    usure_ag: s.g[0],
    usure_ad: s.d[0],
    usure_arg: s.g[USURE_PNEUS_ARRIERE_OFFSET],
    usure_ard: s.d[USURE_PNEUS_ARRIERE_OFFSET],
  }
}

const usurePtacEvaluation = computed(() =>
  evaluateUsurePneusPtacCorners(conditions.usure_pneus, conditions.ptac_kg),
)

const ptacUsureHint = computed(() => usureMinimaleMmHintFromPtac(conditions.ptac_kg))

const usurePtacNokLabels = computed(() =>
  usurePtacEvaluation.value.corners.filter((c) => c.conforme === false).map((c) => c.label),
)

function usureCornerPtacNok(side, idx) {
  if (!isUsurePneusCornerIndex(side, idx)) return false
  const corner = usurePtacEvaluation.value.corners.find((c) => c.side === side && c.idx === idx)
  return corner?.conforme === false
}

function usureCornerPtacErrorMessage(side, idx) {
  if (!usureCornerPtacNok(side, idx)) return undefined
  const min = usurePtacEvaluation.value.minMm
  return min != null ? `Non conforme (NOK) — minimum ${min} mm` : 'Non conforme (NOK)'
}

function buildUsurePtacRejetMotifDefault() {
  const ev = usurePtacEvaluation.value
  const labels = usurePtacNokLabels.value.join(', ')
  const ptac = conditions.ptac_kg
  return `Usure des pneus non conforme (PTAC ${ptac} kg, seuil minimal ${ev.minMm} mm) : ${labels}.`
}

/** Critère « USURE DES PNEUS » : OK/NOK aligné sur la mesure PTAC (AG, AD, ARG, ARD). */
function syncUsureDesPneusQuestionFromPtac({ forceNok = false } = {}) {
  const q = orderedVaiQuestions.value.find(isUsureDesPneusControleQuestion)
  if (!q?.id) return
  ensureRepMap([q])
  const rep = repMap[q.id]
  const ev = usurePtacEvaluation.value
  if (ev.hasNok && (forceNok || ev.allMeasured)) {
    rep.reponse_ok_nok = false
    const detail = buildUsurePtacRejetMotifDefault()
    if (!String(rep.observation ?? '').trim()) {
      rep.observation = detail
    }
  } else if (ev.allConforme) {
    rep.reponse_ok_nok = true
  }
}

const metadataVai = reactive({
  conflit_interet: null,
  conflit_observation: '',
  depose_echange_standard: null,
  voltage: null,
  equipements_codes: [],
  inspection_sous_accreditation: null,
  horloge_ecart: null,
  distance_ecart: null,
  metrologie_l: null,
})

const KILOMETRAGE_ORDER_ERROR =
  'Le kilométrage après doit être supérieur au kilométrage avant.'

/** Valeurs en cours de saisie (live) pour validation immédiate avant blur. */
const kilometrageDraft = reactive({ avant: undefined, apres: undefined })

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

const essais = reactive({
  l_moyen_mm: null,
  l_ins_mm: null,
  l_cor_mm: null,
  w1: null,
  w2: null,
  w3: null,
  w_moyen: null,
  k_ins: null,
  k_cor: null,
  compatible_etalonnage: null,
  refus_incompatibilite: '',
})

const L_METRO_SEUIL_MM = 2400
const L_UNIQUE_MIN_MM = 1000
const L_UNIQUE_MAX_MM = 5000

const test1000 = reactive({
  vitesse_banc_kmh: null,
  vitesse_chrono_kmh: null,
  ecart_vitesse_kmh: null,
  distance_banc_m: null,
  distance_chrono_m: null,
  ecart_distance_pct: null,
  conforme: null,
})

function hasNumericValue(v) {
  return parseDecimalInput(v) !== null
}

const test1000VitesseConforme = computed(() => {
  const ev = parseDecimalInput(test1000.ecart_vitesse_kmh)
  if (ev === null) return null
  const min = effectiveTestsVitessePlageVp.value ? CONFORME_ECART_VP_MIN : CONFORME_ECART_MIN
  const max = effectiveTestsVitessePlageVp.value ? CONFORME_ECART_VP_MAX : CONFORME_ECART_MAX
  return ev >= min && ev <= max
})

const test1000DistanceConforme = computed(() => {
  const ed = parseDecimalInput(test1000.ecart_distance_pct)
  if (ed === null) return null
  const min = effectiveTestsVitessePlageVp.value ? -4 : -2
  const max = effectiveTestsVitessePlageVp.value ? 4 : 2
  return ed >= min && ed <= max
})

function onTest1000VitesseBancLive(v) {
  test1000.vitesse_banc_kmh = v
  recomputeTest1000EcartVitesse()
}

function onTest1000VitesseChronoLive(v) {
  test1000.vitesse_chrono_kmh = v
  recomputeTest1000EcartVitesse()
}

function recomputeTest1000EcartVitesse() {
  const banc = parseDecimalInput(test1000.vitesse_banc_kmh)
  const chrono = parseDecimalInput(test1000.vitesse_chrono_kmh)
  if (banc === null || chrono === null) {
    test1000.ecart_vitesse_kmh = null
  } else {
    test1000.ecart_vitesse_kmh = Math.round((chrono - banc) * 100) / 100
  }
  recomputeTest1000Conforme()
}

function onTest1000DistanceBancLive(v) {
  test1000.distance_banc_m = v
}

function onTest1000DistanceChronoLive(v) {
  test1000.distance_chrono_m = v
}

function onTest1000EcartDistanceLive(v) {
  test1000.ecart_distance_pct = v
  recomputeTest1000Conforme()
}

/** Écart distance (%) : saisie manuelle — écart vitesse dérivé de banc/chrono. */
function recomputeTest1000Conforme() {
  if (test1000VitesseConforme.value !== null && test1000DistanceConforme.value !== null) {
    test1000.conforme =
      test1000VitesseConforme.value === true &&
      test1000DistanceConforme.value === true
  } else {
    test1000.conforme = null
  }
}

const effectiveActiviteKmh = computed(() => {
  const n = Number(props.activiteVitesseKmh)
  return Number.isFinite(n) && n > 0 ? n : 125
})

const effectivePrestationCodes = computed(() => {
  if (Array.isArray(props.prestationCodes) && props.prestationCodes.length > 0) {
    return props.prestationCodes
  }
  const fromIv = iv.value?.prestation_codes
  return Array.isArray(fromIv) ? fromIv : []
})

const distanceConformiteHintText = computed(() =>
  distanceConformiteHint(effectivePrestationCodes.value, effectiveActiviteKmh.value),
)

/** Aligné sur `questions_controle.categorie` : INSTALLATION, VAI, VP, RTC */
const DEFAULT_QUESTIONS_CONTROLE_CATEGORIE = 'VAI'

/**
 * Règle métier : VAI (seul ou avec installation) → VAI ; VP sans VAI → VP ;
 * installation seule (sans VAI) → INSTALLATION ; sinon VAI.
 */
function resolveQuestionsControleCategory(codes) {
  const s = new Set(
    (Array.isArray(codes) ? codes : [])
      .map((c) => String(c).toLowerCase().trim())
      .filter((c) => c === 'installation' || c === 'vai' || c === 'vp'),
  )
  if (s.has('vai')) return 'VAI'
  if (s.has('vp')) return 'VP'
  if (s.has('installation')) return 'INSTALLATION'
  return DEFAULT_QUESTIONS_CONTROLE_CATEGORIE
}

async function fetchQuestionsActivesForCategorie(categorie) {
  const { data } = await http.get('/questions', { params: { categorie, actif: 1 } })
  const raw = data?.data ?? data
  return Array.isArray(raw) ? raw : []
}

/** Si la catégorie cible n’a aucune question en base, on conserve le comportement historique (liste VAI). */
async function loadQuestionsForVerifierForm() {
  const cat = resolveQuestionsControleCategory(effectivePrestationCodes.value)
  let list = await fetchQuestionsActivesForCategorie(cat)
  if (list.length === 0 && cat !== DEFAULT_QUESTIONS_CONTROLE_CATEGORIE) {
    list = await fetchQuestionsActivesForCategorie(DEFAULT_QUESTIONS_CONTROLE_CATEGORIE)
  }
  questions.value = list
}

const useHorloge85p7Rule = computed(() => useHorlogeDeriveRule85p7(effectivePrestationCodes.value))

const horlogeEcartHint = horlogeEcartConformiteHint()

function recomputeDistanceConformite() {
  const dist = disque.distance_valeur
  if (dist === null || dist === undefined || dist === '') {
    metadataVai.distance_ecart = null
    disque.distance_conforme = null
    return
  }
  const ecartPct = computeDistanceEcartPercent(dist, effectiveActiviteKmh.value)
  if (ecartPct === null) {
    metadataVai.distance_ecart = null
    disque.distance_conforme = null
    return
  }
  metadataVai.distance_ecart = ecartPct
  disque.distance_conforme = distanceConformeFromEcartPercent(ecartPct, effectivePrestationCodes.value)
}

function recomputeHorlogeDerive85p7() {
  if (!useHorloge85p7Rule.value) return
  const ecart = parseHorlogeEcartInput(disque.horloge_valeur)
  if (ecart === null) {
    metadataVai.horloge_ecart = null
    disque.horloge_conforme = null
    return
  }
  metadataVai.horloge_ecart = ecart
  disque.horloge_conforme = horlogeConformeFromEcart(ecart)
}

watch(
  () => [disque.horloge_valeur, useHorloge85p7Rule.value],
  () => recomputeHorlogeDerive85p7(),
  { immediate: true },
)

watch(
  () => effectivePrestationCodes.value,
  () => recomputeHorlogeDerive85p7(),
)

watch(
  () => [disque.distance_valeur, effectiveActiviteKmh.value, effectivePrestationCodes.value],
  () => recomputeDistanceConformite(),
  { immediate: true },
)

/** Demande VP : test 1000 m ±6 km/h et ±4 % distance ; prop parent et/ou intervention `type_intervention === 'vp'`. */
const effectiveTestsVitessePlageVp = computed(() => {
  if (props.testsVitessePlageVp) return true
  const t = iv.value?.type_intervention
  return t != null && String(t).toLowerCase() === 'vp'
})

/** Ordre des onglets : VP = chrono en 1er ; VAI / installation+VAI inchangé. */
const VAI_VERIFIER_STEP_ORDER = [1, 2, 3, 4, 5, 6]
const VP_VERIFIER_STEP_ORDER = [2, 1, 3, 4, 5, 6]
const VERIFIER_STEP_LABELS = {
  1: "Conditions d'essai & pneus",
  2: 'Contrôle chronotachygraphe & température',
  3: 'Équipements & compatibilité',
  4: 'Contrôle disque',
  5: 'Essais, tests vitesse & 1000 m',
  6: 'Photos obligatoires',
}

const verifierStepOrder = computed(() =>
  effectiveTestsVitessePlageVp.value ? VP_VERIFIER_STEP_ORDER : VAI_VERIFIER_STEP_ORDER,
)

const verifierStepTabs = computed(() =>
  verifierStepOrder.value.map((logicalStep, idx) => ({
    displayStep: idx + 1,
    logicalStep,
    label: `${idx + 1}. ${VERIFIER_STEP_LABELS[logicalStep]}`,
  })),
)

function displayStepForLogical(logicalStep) {
  const idx = verifierStepOrder.value.indexOf(logicalStep)
  return idx >= 0 ? idx + 1 : logicalStep
}

function logicalStepAtDisplay(displayStep) {
  return verifierStepOrder.value[displayStep - 1] ?? displayStep
}

const ficheInterventionHeading = computed(() => {
  const label = effectiveTestsVitessePlageVp.value ? 'VP' : 'VAI'
  return `Fiche d'intervention ${label} — Vérificateur`
})

const activityConformeEcartMin = computed(() =>
  effectiveTestsVitessePlageVp.value ? CONFORME_ECART_VP_MIN : CONFORME_ECART_MIN,
)
const activityConformeEcartMax = computed(() =>
  effectiveTestsVitessePlageVp.value ? CONFORME_ECART_VP_MAX : CONFORME_ECART_MAX,
)

const ACTIVITY_MATRIX_OPTS = { appendDemandeZeroRow: true }

const activityTests = ref(
  normalizeTestsActiviteVitesse([], null, CONFORME_ECART_MIN, CONFORME_ECART_MAX, ACTIVITY_MATRIX_OPTS),
)

function normalizeActivityTestsFromPersisted(list, km) {
  return normalizeTestsActiviteVitesse(
    Array.isArray(list) ? list : [],
    km,
    activityConformeEcartMin.value,
    activityConformeEcartMax.value,
    ACTIVITY_MATRIX_OPTS,
  )
}

const lMoyenMetrologieCalc = computed(() => formatLmFromLdLgDisplay(essais.l_ins_mm, essais.l_cor_mm))

/** 1000 < L < 5000 (strict) */
function lDansPlage1000_5000(v) {
  if (v === null || v === undefined || v === '') return false
  const n = Number(v)
  if (!Number.isFinite(n)) return false
  return n > L_UNIQUE_MIN_MM && n < L_UNIQUE_MAX_MM
}

const nMetrologieL = computed(() => {
  const v = metadataVai.metrologie_l
  if (v === null || v === undefined || v === '') return Number.NaN
  const n = Number(v)
  return Number.isFinite(n) ? n : Number.NaN
})

const lPlageValide = computed(() => lDansPlage1000_5000(metadataVai.metrologie_l))
const metrologieLongL = computed(() => lPlageValide.value && nMetrologieL.value >= L_METRO_SEUIL_MM)
const metrologieCourtL = computed(() => lPlageValide.value && nMetrologieL.value < L_METRO_SEUIL_MM)

function ruleLPlage1000_5000(v) {
  if (v === null || v === undefined || v === '') return 'L (mm) est obligatoire'
  if (lDansPlage1000_5000(v)) return true
  return `L doit être strictement entre ${L_UNIQUE_MIN_MM} et ${L_UNIQUE_MAX_MM} mm.`
}

function onLPlageBlurAlert() {
  if (lDansPlage1000_5000(metadataVai.metrologie_l)) return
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

const orderedVaiQuestions = computed(() =>
  [...questions.value]
    .filter((q) => !(q?.actif === false || q?.actif === 0 || q?.actif === '0'))
    .sort((a, b) => (a.ordre || 0) - (b.ordre || 0)),
)

const step1Questions = computed(() => orderedVaiQuestions.value.slice(0, 4))
// Affiche toutes les questions VAI restantes dans l'étape 2 (plus de limite fixe à 12).
const step2Questions = computed(() => orderedVaiQuestions.value.slice(4))
const step1Progress = computed(() => {
  const total = step1Questions.value.length
  const done = step1Questions.value.filter((q) => repMap[q.id]?.reponse_ok_nok !== null && repMap[q.id]?.reponse_ok_nok !== undefined).length
  return { done, total }
})
const step2Progress = computed(() => {
  const total = step2Questions.value.length
  const done = step2Questions.value.filter((q) => repMap[q.id]?.reponse_ok_nok !== null && repMap[q.id]?.reponse_ok_nok !== undefined).length
  return { done, total }
})
const activeMateriels = computed(() =>
  (Array.isArray(materiels.value) ? materiels.value : [])
    .filter((m) => !(m?.actif === false || m?.actif === 0 || m?.actif === '0'))
    .sort((a, b) => String(a?.code_amh || '').localeCompare(String(b?.code_amh || ''), 'fr')),
)
const selectedEquipementsCount = computed(() =>
  Array.isArray(metadataVai.equipements_codes) ? metadataVai.equipements_codes.length : 0,
)
const draftKey = computed(() => `vai_intervention_draft_${props.interventionId}`)
const vaiPhotoSections = VAI_VERIFIER_PHOTO_SECTIONS
const nonConformVehiculePhotoSection = NON_CONFORM_VEHICULE_PHOTO_SECTION
const nonConformMotifPhotoSection = NON_CONFORM_MOTIF_PHOTO_SECTION

const nonConformRejetUiActive = computed(() => {
  if (props.adminCorrectionMode) return false
  if (hasVerifierQuestionNonConformite.value) return true
  return mesuresNonConformTriggered.value && hasVerifierSaisieNonConformite.value
})

const finishButtonLabel = computed(() =>
  nonConformRejetUiActive.value ? 'Rejeter pour non-conformité' : 'Enregistrer',
)
const saveDraftButtonLabel = computed(() =>
  props.adminCorrectionMode
    ? 'Enregistrer les modifications'
    : (nonConformRejetUiActive.value ? 'Enregistrer' : 'Enregistrer brouillon'),
)
const allInterventionPhotos = computed(() =>
  Array.isArray(iv.value?.photos_vehicule) ? iv.value.photos_vehicule : [],
)

function photosByType(type) {
  return interventionPhotosByType(allInterventionPhotos.value, type)
}

function sectionPhotosForDisplay(section) {
  const intervention = photosByType(section.type)
  if (section.type !== 'carnet_metrologique') return intervention
  const fromDemande = carnetMetrologiqueDocuments.value.map((doc) => ({
    id: `demande-${doc.id}`,
    url: doc.url,
    chemin_fichier: doc.chemin_fichier || doc.cheminFichier || '',
    description: `${doc.description || 'Carnet métrologique'} (fiche demande)`,
    type_photo: 'carnet_metrologique',
  }))
  return [...fromDemande, ...intervention]
}

const carnetReadonlyPhotoIds = computed(() =>
  carnetMetrologiqueDocuments.value.map((doc) => `demande-${doc.id}`),
)

const effectiveDemandeId = computed(() => props.demandeId ?? iv.value?.demande_id ?? null)

const carnetMetrologiqueDocuments = computed(() =>
  filterPhotosByType(localPhotosDocuments.value, DOC_CARNET_METROLOGIQUE).sort(
    (a, b) => (a.id ?? 0) - (b.id ?? 0),
  ),
)

const demandeCarnetPhotoCount = computed(() => carnetMetrologiqueDocuments.value.length)

function effectiveMinForSection(section) {
  if (section.type !== 'carnet_metrologique') return section.min
  return Math.max(0, section.min - demandeCarnetPhotoCount.value)
}

watch(
  () => props.photosDocuments,
  (docs) => {
    localPhotosDocuments.value = normalizePhotosDocuments(docs)
  },
  { immediate: true, deep: true },
)

function mergeUploadedPhoto(body) {
  if (!body?.id) return
  const currentPhotos = allInterventionPhotos.value
  const mergedPhotos = [...currentPhotos, body]
  iv.value = { ...(iv.value || {}), photos_vehicule: mergedPhotos }
  if (ivStore.current && Number(ivStore.current.id) === Number(props.interventionId)) {
    ivStore.current = { ...ivStore.current, photos_vehicule: mergedPhotos }
  }
}

async function uploadPhotoFileForSection(section, file) {
  if (!props.interventionId || !(file instanceof File)) return null
  const fd = new FormData()
  fd.append('type_photo', section.type)
  fd.append('description', `${section.title} — intervention ${props.interventionId}`)
  fd.append('file', file)
  const response = await ivStore.uploadPhoto(props.interventionId, fd)
  return response?.data ?? response
}

async function onSectionFilesPicked(section, files) {
  if (!files?.length || photosUploadingType.value) return
  photosUploadingType.value = section.type
  let uploaded = 0
  try {
    const bodies = await Promise.all(
      Array.from(files).map((file) => uploadPhotoFileForSection(section, file))
    )
    for (const body of bodies) {
      if (body?.id) {
        mergeUploadedPhoto(body)
        uploaded += 1
      }
    }
    if (uploaded > 0) {
      toast.success(
        uploaded === 1 ? `${section.title} : photo enregistrée.` : `${section.title} : ${uploaded} photo(s) enregistrée(s).`,
      )
    }
  } catch (error) {
    toast.error(error?.response?.data?.message || 'Téléversement photo impossible.')
  } finally {
    photosUploadingType.value = null
  }
}

async function deleteInterventionPhoto(photo) {
  if (!photo?.id) return
  deletingPhotoIds.value = [...deletingPhotoIds.value, photo.id]
  try {
    await ivStore.deletePhoto(photo.id)
    const remaining = allInterventionPhotos.value.filter((p) => p.id !== photo.id)
    iv.value = { ...(iv.value || {}), photos_vehicule: remaining }
    if (ivStore.current && Number(ivStore.current.id) === Number(props.interventionId)) {
      ivStore.current = { ...ivStore.current, photos_vehicule: remaining }
    }
    toast.success('Photo supprimée')
  } catch (error) {
    toast.error(error?.response?.data?.message || 'Suppression impossible')
  } finally {
    deletingPhotoIds.value = deletingPhotoIds.value.filter((id) => id !== photo.id)
  }
}

function step6PhotosComplete() {
  return vaiVerifierPhotosComplete(allInterventionPhotos.value, demandeCarnetPhotoCount.value)
}

function step6PhotosMissingMessage() {
  const missing = vaiVerifierPhotoSectionsMissing(
    allInterventionPhotos.value,
    demandeCarnetPhotoCount.value,
  )
  if (!missing.length) return ''
  return missing.map((m) => `${m.title} (${m.missing} manquante(s))`).join(' · ')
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

async function takePhotoWithCameraForSection(section) {
  cameraTargetSection.value = section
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
    await onSectionFilesPicked(section, [file])
  } catch (error) {
    if (isCameraCancelError(error)) return
    toast.error("Impossible d'ouvrir la caméra.")
  } finally {
    cameraTargetSection.value = null
  }
}

function hasValue(value) {
  return value !== null && value !== undefined && value !== ''
}

function kilometrageNumeric(v) {
  if (v === null || v === undefined || v === '') return null
  const n = Number(v)
  return Number.isFinite(n) ? n : null
}

function effectiveKilometrageAvant() {
  const d = kilometrageDraft.avant
  if (d !== undefined) return kilometrageNumeric(d)
  return kilometrageNumeric(disque.kilometrage_avant)
}

function effectiveKilometrageApres() {
  const d = kilometrageDraft.apres
  if (d !== undefined) return kilometrageNumeric(d)
  return kilometrageNumeric(disque.kilometrage_apres)
}

const kilometrageOrderInvalid = computed(() => {
  const avant = effectiveKilometrageAvant()
  const apres = effectiveKilometrageApres()
  if (avant === null || apres === null) return false
  return apres <= avant
})

const kilometrageOrderErrorMessage = computed(() =>
  kilometrageOrderInvalid.value ? KILOMETRAGE_ORDER_ERROR : undefined,
)

/** distance = (kilométrage après − kilométrage avant) */
function syncDistanceValeurFromKilometrage() {
  const avant = effectiveKilometrageAvant()
  const apres = effectiveKilometrageApres()
  if (avant === null || apres === null || apres <= avant) {
    disque.distance_valeur = null
    return
  }
  disque.distance_valeur = Math.round((apres - avant) * 100) / 100
  recomputeDistanceConformite()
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

watch(
  () => [kilometrageDraft.avant, kilometrageDraft.apres],
  () => syncDistanceValeurFromKilometrage(),
)

function applyDistanceParcourueFromDemande() {
  const km = props.distanceParcourueKmh
  const n = km == null || !Number.isFinite(Number(km)) ? null : Number(km)
  const prev = lastDemandeDistanceKmApplied.value

  if (n !== null && (!hasValue(disque.distance_parcourue) || (prev != null && Number(disque.distance_parcourue) === prev))) {
    disque.distance_parcourue = n
  }

  if (applyKilometrageAvantPrefillFromInstallation(n)) {
    if (n !== null) lastDemandeDistanceKmApplied.value = n
    return
  }

  if (n === null) return
  const avant = disque.kilometrage_avant
  if (!hasValue(avant) || (prev != null && Number(avant) === prev)) {
    onKilometrageAvant(n)
  }

  lastDemandeDistanceKmApplied.value = n
}

function applyKilometrageAvantPrefillFromInstallation(demandeDistanceKm = null) {
  const km = props.kilometrageAvantPrefillKmh
  if (km == null || !Number.isFinite(Number(km))) return false

  const n = Number(km)
  const current = disque.kilometrage_avant
  const prevPrefill = lastKilometrageAvantPrefillApplied.value
  const prevDistance = lastDemandeDistanceKmApplied.value
  const shouldApply =
    !hasValue(current)
    || (prevPrefill != null && Number(current) === prevPrefill)
    || (prevDistance != null && Number(current) === prevDistance)
    || (demandeDistanceKm != null && Number(current) === Number(demandeDistanceKm))

  if (shouldApply) {
    onKilometrageAvant(n)
  }
  lastKilometrageAvantPrefillApplied.value = n
  return true
}

function toQuestionUpper(text) {
  if (text == null) return ''
  return String(text).toLocaleUpperCase('fr-FR')
}

function openConflictUnavailableDialog() {
  conflictUnavailableDialogOpen.value = true
}

function isMaterielSelected(code) {
  return Array.isArray(metadataVai.equipements_codes) && metadataVai.equipements_codes.includes(code)
}

function toggleMateriel(code) {
  if (!Array.isArray(metadataVai.equipements_codes)) metadataVai.equipements_codes = []
  if (isMaterielSelected(code)) {
    metadataVai.equipements_codes = metadataVai.equipements_codes.filter((c) => c !== code)
    return
  }
  metadataVai.equipements_codes = [...metadataVai.equipements_codes, code]
}

function ensureRepMap(questionList) {
  for (const q of questionList) {
    if (!repMap[q.id]) {
      repMap[q.id] = {
        question_id: q.id,
        reponse_ok_nok: null,
        reponse_valeur: null,
        reponse_texte: null,
        observation: '',
      }
    }
  }
}

function hydrateFromIntervention() {
  const row = iv.value
  if (!row) return

  assignConditionsPrealable(row.conditions_prealable)
  Object.assign(disque, row.controle_disque || {})
  if (useHorlogeDeriveRule85p7(effectivePrestationCodes.value)) {
    normalizeHorlogeEcartFromLegacyDisque(disque, row.metadata_vai?.horloge_ecart)
  }
  kilometrageDraft.avant = undefined
  kilometrageDraft.apres = undefined
  syncDistanceValeurFromKilometrage()
  Object.assign(essais, row.essais_metrologique || {})
  Object.assign(test1000, row.test_1000m || {})
  Object.assign(metadataVai, row.metadata_vai || {})
  if (!Array.isArray(metadataVai.equipements_codes)) metadataVai.equipements_codes = []
  recomputeHorlogeDerive85p7()
  recomputeDistanceConformite()
  temperatureControle.value = row.temperature_controle ?? null

  const persistedTests = row.controle_disque?.tests_activite
  activityTests.value = normalizeActivityTestsFromPersisted(
    Array.isArray(persistedTests) ? persistedTests : [],
    effectiveActiviteKmh.value,
  )
  recomputeTest1000EcartVitesse()

  const answers = row.reponses_questions || row.reponsesQuestions || []
  for (const q of orderedVaiQuestions.value) {
    const existing = answers.find((answer) => answer.question_id === q.id)
    if (existing) {
      repMap[q.id] = {
        question_id: q.id,
        reponse_ok_nok: existing.reponse_ok_nok,
        reponse_valeur: existing.reponse_valeur,
        reponse_texte: existing.reponse_texte,
        observation: existing.observation || '',
      }
    }
  }

  const rawL = metadataVai.metrologie_l
  const nInst = rawL === null || rawL === undefined || rawL === '' ? Number.NaN : Number(rawL)
  const nLm = essais.l_moyen_mm == null || essais.l_moyen_mm === '' ? Number.NaN : Number(essais.l_moyen_mm)
  if (rawL != null && !Number.isNaN(nInst) && nInst > L_UNIQUE_MIN_MM && nInst < L_UNIQUE_MAX_MM) {
    // conserve L
  } else if (Number.isFinite(nLm) && nLm > L_UNIQUE_MIN_MM && nLm < L_METRO_SEUIL_MM) {
    metadataVai.metrologie_l = nLm
  } else {
    metadataVai.metrologie_l = null
  }
}

function applyDraftIfExists() {
  if (props.adminCorrectionMode) return
  const raw = localStorage.getItem(draftKey.value)
  if (!raw) return
  try {
    const draft = JSON.parse(raw)
    if (draft.currentStep) {
      currentStep.value = displayStepForLogical(Number(draft.currentStep))
    }
    if (draft.temperatureControle !== undefined) temperatureControle.value = draft.temperatureControle
    if (draft.conditions) assignConditionsPrealable(draft.conditions)
    if (draft.disque) {
      Object.assign(disque, draft.disque)
      if (useHorlogeDeriveRule85p7(effectivePrestationCodes.value)) {
        normalizeHorlogeEcartFromLegacyDisque(disque, draft.metadataVai?.horloge_ecart)
        recomputeHorlogeDerive85p7()
      }
    }
    if (draft.essais) Object.assign(essais, draft.essais)
    if (draft.test1000) Object.assign(test1000, draft.test1000)
    recomputeTest1000EcartVitesse()
    if (draft.metadataVai) Object.assign(metadataVai, draft.metadataVai)
    if (Array.isArray(draft.activityTests) && draft.activityTests.length) {
      activityTests.value = normalizeActivityTestsFromPersisted(draft.activityTests, effectiveActiviteKmh.value)
    }
    if (draft.repMap && typeof draft.repMap === 'object') {
      for (const key of Object.keys(draft.repMap)) {
        repMap[key] = { ...draft.repMap[key] }
      }
    }
    if (typeof draft.rejetMotifTerrain === 'string') {
      rejetMotifTerrain.value = draft.rejetMotifTerrain
    }
    toast.info('Brouillon chargé')
  } catch {
    localStorage.removeItem(draftKey.value)
  }
}

function saveDraftLocal() {
  if (props.adminCorrectionMode) return
  const snapshot = {
    currentStep: logicalStepAtDisplay(currentStep.value),
    temperatureControle: temperatureControle.value,
    conditions: { ...conditions },
    disque: { ...disque },
    essais: { ...essais },
    test1000: { ...test1000 },
    metadataVai: { ...metadataVai },
    activityTests: activityTests.value,
    repMap: { ...repMap },
    rejetMotifTerrain: rejetMotifTerrain.value,
  }
  localStorage.setItem(draftKey.value, JSON.stringify(snapshot))
}

function questionsValid(list) {
  return list.every((q) => {
    const rep = repMap[q.id]
    if (!rep || rep.reponse_ok_nok === null) return false
    return true
  })
}

const step1Valid = computed(() =>
  metadataVai.conflit_interet !== null &&
  questionsValid(step1Questions.value) &&
  hasValue(conditions.pression_ag) &&
  hasValue(conditions.pression_ad) &&
  hasValue(conditions.pression_arg) &&
  hasValue(conditions.pression_ard) &&
  hasValue(conditions.ptac_kg) &&
  usurePtacEvaluation.value.allConforme === true &&
  usurePneusIsComplete(conditions.usure_pneus, hasValue) &&
  hasValue(conditions.marque_pneu) &&
  hasValue(conditions.reference_pneu),
)

const step2Valid = computed(() =>
  questionsValid(step2Questions.value) &&
  hasValue(temperatureControle.value) &&
  metadataVai.depose_echange_standard !== null &&
  (metadataVai.voltage === '12V' || metadataVai.voltage === '24V'),
)

const step3Valid = computed(() =>
  Array.isArray(metadataVai.equipements_codes) &&
  metadataVai.equipements_codes.length > 0 &&
  essais.compatible_etalonnage !== null &&
  (essais.compatible_etalonnage || hasValue(essais.refus_incompatibilite)) &&
  metadataVai.inspection_sous_accreditation !== null,
)

const step4HorlogeOk = computed(() => {
  if (useHorloge85p7Rule.value) {
    return (
      hasValue(disque.horloge_valeur) &&
      metadataVai.horloge_ecart != null &&
      (disque.horloge_conforme === true || disque.horloge_conforme === false)
    )
  }
  return hasValue(disque.horloge_valeur) && (disque.horloge_conforme === true || disque.horloge_conforme === false)
})

const step4Valid = computed(
  () =>
    hasValue(disque.kilometrage_avant) &&
    hasValue(disque.kilometrage_apres) &&
    !kilometrageOrderInvalid.value &&
    hasValue(disque.distance_parcourue) &&
    step4HorlogeOk.value &&
    hasValue(disque.distance_valeur) &&
    metadataVai.distance_ecart != null &&
    (disque.distance_conforme === true || disque.distance_conforme === false),
)

const activityTestsStepComplete = computed(
  () =>
    Array.isArray(activityTests.value) &&
    activityTests.value.length === VITESSE_MATRIX_ROW_COUNT_VERIFIER &&
    activityTests.value.every(
      (x) =>
        hasValue(x.valeur_mesuree) &&
        !Number.isNaN(Number(x.valeur_mesuree)) &&
        (x.conforme === true || x.conforme === false),
    ),
)

const step5Valid = computed(() => {
  if (!lDansPlage1000_5000(metadataVai.metrologie_l)) return false
  if (!metrologieLongL.value) {
    if (
      !hasValue(essais.l_ins_mm) ||
      !hasValue(essais.l_cor_mm) ||
      !hasValue(lMoyenMetrologieCalc.value)
    ) {
      return false
    }
  }
  if (effectiveTestsVitessePlageVp.value) {
    if (!hasValue(essais.w_moyen) || !hasValue(essais.k_ins)) return false
    if (!wDansPlage2400_35000(essais.w_moyen)) return false
    if (!kDansPlage2400_35000(essais.k_ins)) return false
  } else {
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
  }
  if (!activityTestsStepComplete.value) return false
  if (
    !hasValue(test1000.vitesse_banc_kmh) ||
    !hasValue(test1000.vitesse_chrono_kmh) ||
    !hasValue(test1000.ecart_vitesse_kmh) ||
    !hasValue(test1000.distance_banc_m) ||
    !hasValue(test1000.distance_chrono_m) ||
    !hasValue(test1000.ecart_distance_pct) ||
    test1000.conforme === null
  ) {
    return false
  }
  return true
})

const step6Valid = computed(() => {
  if (nonConformRejetUiActive.value) {
    return nonConformRejetPhotosComplete(allInterventionPhotos.value)
      && String(rejetMotifTerrain.value || '').trim().length > 0
  }
  return step6PhotosComplete()
})

function isLogicalStepValid(ls) {
  switch (ls) {
    case 1: return step1Valid.value
    case 2: return step2Valid.value
    case 3: return step3Valid.value
    case 4: return step4Valid.value
    case 5: return step5Valid.value
    case 6: return step6Valid.value
    default: return true
  }
}

function isVerifierTabDisabled(tab) {
  if (props.adminCorrectionMode) return false
  const idx = verifierStepOrder.value.indexOf(tab.logicalStep)
  for (let i = 0; i < idx; i++) {
    const ls = verifierStepOrder.value[i]
    if (!isLogicalStepValid(ls)) return true
  }
  return false
}

const currentStepValid = computed(() => {
  if (props.adminCorrectionMode) return true
  switch (logicalStepAtDisplay(currentStep.value)) {
    case 1:
      return step1Valid.value
    case 2:
      return step2Valid.value
    case 3:
      return step3Valid.value
    case 4:
      return step4Valid.value
    case 5:
      return step5Valid.value
    default:
      return step6Valid.value
  }
})

/**
 * En rejet pour non-conformité, seuls les photos de rejet et le motif comptent :
 * les onglets 1 à 5 ne doivent pas bloquer l'enregistrement.
 */
const finishDisabled = computed(() => {
  if (stepping.value) return true
  if (props.adminCorrectionMode) return !currentStepValid.value
  if (nonConformRejetUiActive.value) {
    return !nonConformRejetPhotosComplete(allInterventionPhotos.value)
      || !String(rejetMotifTerrain.value || '').trim()
  }
  return !currentStepValid.value || allMissingFields.value.length > 0
})

/** Champs manquants pour un onglet logique donné (retour utilisateur). */
function missingFieldsForLogicalStep(ls) {
  const list = []
  if (ls === 1) {
    if (metadataVai.conflit_interet === null) list.push("Présence de conflit d'intérêt")
    if (!questionsValid(step1Questions.value)) list.push('Critères de conformité (toutes les questions)')
    if (!hasValue(conditions.pression_ag)) list.push('Pression AG')
    if (!hasValue(conditions.pression_ad)) list.push('Pression AD')
    if (!hasValue(conditions.pression_arg)) list.push('Pression ARG')
    if (!hasValue(conditions.pression_ard)) list.push('Pression ARD')
    if (!hasValue(conditions.ptac_kg)) list.push('PTAC (kg)')
    if (usurePtacEvaluation.value.allConforme !== true) list.push('Usure des pneus (PTAC)')
    if (!usurePneusIsComplete(conditions.usure_pneus, hasValue)) list.push("Mesures d'usure par pneu")
    if (!hasValue(conditions.marque_pneu)) list.push('Marque pneu')
    if (!hasValue(conditions.reference_pneu)) list.push('Référence pneu')
  } else if (ls === 2) {
    if (!questionsValid(step2Questions.value)) list.push('Contrôles chronotachygraphe')
    if (!hasValue(temperatureControle.value)) list.push('MESURE TEMPERATURE (°C)')
    if (metadataVai.depose_echange_standard === null) list.push('DEPOSE POUR ECHANGE STANDARD')
    if (metadataVai.voltage !== '12V' && metadataVai.voltage !== '24V') list.push('VOLTAGE')
  } else if (ls === 3) {
    if (!Array.isArray(metadataVai.equipements_codes) || metadataVai.equipements_codes.length === 0) list.push('Matériels contrôlés')
    if (essais.compatible_etalonnage === null) list.push("Compatibilité avec plage d'étalonnage")
    if (essais.compatible_etalonnage === false && !hasValue(essais.refus_incompatibilite)) list.push('Motif de refus')
    if (metadataVai.inspection_sous_accreditation === null) list.push('Inspection sous accréditation')
  } else if (ls === 4) {
    if (!hasValue(disque.kilometrage_avant)) list.push('Kilométrage avant')
    if (!hasValue(disque.kilometrage_apres)) list.push('Kilométrage après')
    if (kilometrageOrderInvalid.value) list.push('Ordre des kilométrages')
    if (!hasValue(disque.distance_parcourue)) list.push('Distance parcourue')
    if (!step4HorlogeOk.value) list.push("Dérive d'horloge")
    if (!hasValue(disque.distance_valeur)) list.push('Distance (valeur)')
    if (metadataVai.distance_ecart == null) list.push('Écart distance')
    if (!(disque.distance_conforme === true || disque.distance_conforme === false)) list.push('Distance conforme')
  } else if (ls === 5) {
    if (!lDansPlage1000_5000(metadataVai.metrologie_l)) list.push('L (mm)')
    if (!metrologieLongL.value) {
      if (!hasValue(essais.l_ins_mm)) list.push('Ld (mm)')
      if (!hasValue(essais.l_cor_mm)) list.push('Lg (mm)')
    }
    if (effectiveTestsVitessePlageVp.value) {
      if (!hasValue(essais.w_moyen)) list.push('W')
      if (!hasValue(essais.k_ins)) list.push('k')
    } else {
      if (!hasValue(essais.w1)) list.push('W1')
      if (!hasValue(essais.w2)) list.push('W2')
      if (!hasValue(essais.w3)) list.push('W3')
      if (!hasValue(essais.w_moyen)) list.push('W moyen')
      if (!hasValue(essais.k_ins)) list.push('k')
    }
    if (!activityTestsStepComplete.value) list.push("Tests d'activité (toutes les lignes)")
    if (!hasValue(test1000.vitesse_banc_kmh)) list.push('Vitesse banc')
    if (!hasValue(test1000.vitesse_chrono_kmh)) list.push('Vitesse chrono')
    if (!hasValue(test1000.ecart_vitesse_kmh)) list.push('Écart vitesse')
    if (!hasValue(test1000.distance_banc_m)) list.push('Distance banc')
    if (!hasValue(test1000.distance_chrono_m)) list.push('Distance chrono')
    if (!hasValue(test1000.ecart_distance_pct)) list.push('Écart distance (%)')
    if (test1000.conforme === null) list.push('Conformité test 1000m')
  } else {
    if (nonConformRejetUiActive.value) {
      if (!nonConformRejetPhotosComplete(allInterventionPhotos.value)) list.push('Photos non-conformité')
      if (!String(rejetMotifTerrain.value || '').trim()) list.push('Motif de non-conformité')
    } else {
      if (!step6PhotosComplete()) list.push('Photos obligatoires manquantes')
    }
  }
  return list
}

const missingFields = computed(() => {
  if (props.adminCorrectionMode) return []
  const ls = logicalStepAtDisplay(currentStep.value)
  return missingFieldsForLogicalStep(ls)
})

const allMissingFields = computed(() => {
  if (props.adminCorrectionMode) return []
  const out = []
  const labels = {
    1: 'Onglet 1',
    2: 'Onglet 2',
    3: 'Onglet 3',
    4: 'Onglet 4',
    5: 'Onglet 5',
    6: 'Onglet 6',
  }
  for (let ls = 1; ls <= 6; ls++) {
    const fields = missingFieldsForLogicalStep(ls)
    if (fields.length) {
      for (const f of fields) out.push(`${labels[ls]} : ${f}`)
    }
  }
  return out
})

/** N’envoyer que les réponses des questions chargées pour cette prestation (évite les entrées résiduelles repMap / brouillon qui cassent `exists:questions_controle,id`). */
function buildReponsesQuestionsPayload() {
  const rows = []
  for (const q of orderedVaiQuestions.value) {
    const id = q.id
    const qid = Number(id)
    if (!Number.isFinite(qid)) continue
    const entry = repMap[id] ?? repMap[String(id)] ?? repMap[qid]
    if (!entry) continue
    rows.push({
      question_id: qid,
      reponse_ok_nok: entry.reponse_ok_nok ?? null,
      reponse_valeur: entry.reponse_valeur ?? null,
      reponse_texte: entry.reponse_texte ?? null,
      observation: entry.observation ?? null,
    })
  }
  return rows
}

function buildPayload() {
  const n = Number(metadataVai.metrologie_l)
  const isLong = lDansPlage1000_5000(metadataVai.metrologie_l) && n >= L_METRO_SEUIL_MM
  const lMoyenShort = isLong ? null : computeLmFromLdLgMm(essais.l_ins_mm, essais.l_cor_mm)
  const lPourEssaisMoyen = isLong
    ? (Number.isFinite(n) ? n : null)
    : lMoyenShort
  /** L saisie (circonférence) — ne pas écraser par Lm ; seul l_moyen_mm porte la moyenne piste. */
  const lPourMetaMetrologie =
    lDansPlage1000_5000(metadataVai.metrologie_l) && Number.isFinite(n) ? n : null
  const wMoyenValue = hasValue(essais.w_moyen) ? essais.w_moyen : null
  const wInsValue = hasValue(essais.w_ins) ? essais.w_ins : wMoyenValue
  const wCorValue = hasValue(essais.w_cor) ? essais.w_cor : wMoyenValue
  const kVerifierValue = hasValue(essais.k_ins)
    ? essais.k_ins
    : (hasValue(essais.k_cor) ? essais.k_cor : null)
  return {
    temperature_controle: temperatureControle.value,
    conditions_prealable: conditionsPrealablePayload(),
    controle_disque: normalizeControleDisqueKmForApi({
      ...disque,
      horloge_valeur_2: null,
      tests_activite: activityTests.value.map((r) => toPayloadTestActiviteRow(r)),
    }),
    essais_metrologique: {
      ...essais,
      l_ins_mm: isLong ? null : essais.l_ins_mm,
      l_cor_mm: isLong ? null : essais.l_cor_mm,
      l_moyen_mm: lPourEssaisMoyen,
      w1: effectiveTestsVitessePlageVp.value ? null : essais.w1,
      w2: effectiveTestsVitessePlageVp.value ? null : essais.w2,
      w3: effectiveTestsVitessePlageVp.value ? null : essais.w3,
      w_moyen: wMoyenValue,
      w_ins: wInsValue,
      w_cor: wCorValue,
      k_cor: kVerifierValue,
    },
    test_1000m: { ...test1000 },
    reponses_questions: buildReponsesQuestionsPayload(),
    metadata_vai: {
      ...metadataVai,
      metrologie_l: lPourMetaMetrologie,
      controle_disque_horloge_ecart:
        metadataVai.horloge_ecart != null && metadataVai.horloge_ecart !== ''
          ? metadataVai.horloge_ecart
          : null,
    },
  }
}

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
    await loadQuestionsForVerifierForm()
    const materielsRes = await http.get('/materiels', { params: { actif: 1 } })
    materiels.value = materielsRes.data?.data || materielsRes.data || []
    ensureRepMap(orderedVaiQuestions.value)
    lastDemandeDistanceKmApplied.value = null
    lastKilometrageAvantPrefillApplied.value = null
    hydrateFromIntervention()
    applyDraftIfExists()
    applyDistanceParcourueFromDemande()
    syncUsureDesPneusQuestionFromPtac()
    await refreshDemandePhotosDocuments()
    await nextTick()
    lastHadBlockingNonConform.value = false
    mesuresNonConformTriggered.value = false
    if (!props.adminCorrectionMode && hasQuestionBlockingNonConformiteVai()) {
      redirectNonConformToRejetStep()
      scheduleVaiAutoRejectNonConformite()
    }
  } finally {
    loading.value = false
  }
}

const missingFieldsDialogOpen = ref(false)

async function handleSaveDraft() {
  if (!props.adminCorrectionMode && nonConformRejetUiActive.value) {
    if (!ensureNonConformRejetReadyOrWarn()) return
    saving.value = true
    try {
      await handleNonConformiteRejet()
    } catch (error) {
      toast.error(error?.response?.data?.message || 'Erreur lors du rejet')
    } finally {
      saving.value = false
    }
    return
  }
  if (allMissingFields.value.length > 0) {
    missingFieldsDialogOpen.value = true
    return
  }
  saveDraft()
}

async function saveDraft() {
  saving.value = true
  try {
    await persistCurrentDraft()
    toast.success(
      props.adminCorrectionMode
        ? 'Modifications enregistrées dans la base de données'
        : 'Brouillon enregistré',
    )
  } catch (error) {
    if (!error?.response) {
      offlineQueue.enqueueInterventionSave(props.interventionId, buildPayload())
      toast.info('Hors ligne : brouillon enregistré localement. Synchronisation automatique au retour du réseau.')
      return
    }
    toast.error(error?.response?.data?.message || 'Erreur lors de l\'enregistrement')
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

async function refreshDemandePhotosDocuments() {
  const id = effectiveDemandeId.value
  if (id == null) return
  try {
    const { data } = await http.get(`/demandes/${id}`, { skipLoadingBar: true })
    const row = data?.data ?? data
    localPhotosDocuments.value = normalizePhotosDocuments(row)
  } catch {
    /* conserve la liste locale */
  }
}

function formatNonConformPhotosMissingMessage() {
  const missing = nonConformRejetPhotosMissing(allInterventionPhotos.value)
  if (!missing.length) return ''
  return missing.map((m) => `${m.title} (${m.missing} manquante(s))`).join(' · ')
}

function ensureNonConformRejetReadyOrWarn() {
  if (!nonConformRejetUiActive.value) return true

  redirectNonConformToRejetStep()

  if (!nonConformRejetPhotosComplete(allInterventionPhotos.value)) {
    const detail = formatNonConformPhotosMissingMessage()
    toast.warning(
      detail
        ? `Photos obligatoires pour le rejet : ${detail}.`
        : 'Importez les photos du véhicule (min. 2) et du motif (min. 1).',
    )
    return false
  }

  if (!String(rejetMotifTerrain.value || '').trim()) {
    toast.warning('Saisissez le motif de non-conformité avant de confirmer le rejet.')
    return false
  }

  return true
}

function resolveRejetMotifText() {
  const inline = String(rejetMotifTerrain.value || '').trim()
  if (inline) return inline
  if (usurePtacEvaluation.value.hasNok) {
    return buildUsurePtacRejetMotifDefault()
  }
  return ''
}

function promptMotifRejetTerrain() {
  const defaultMotif = resolveRejetMotifText()
  return new Promise((resolve) => {
    $q.dialog({
      title: 'Rejet pour non-conformité',
      message:
        'Un motif de rejet est obligatoire (texte libre). La demande passera au statut « Rejetée » et le traitement sera arrêté.',
      prompt: {
        model: defaultMotif,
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

/** Complet : questions OK/NOK + mesures — déclenche le rejet auto après délai. */
function hasBlockingNonConformiteVai() {
  return vaiHasBlockingNonConformite({
    step1Questions: step1Questions.value,
    step2Questions: step2Questions.value,
    repMap,
    conditions,
    essais,
    disque,
    test1000,
    activityTests,
    activityConformeEcartMin: activityConformeEcartMin.value,
    activityConformeEcartMax: activityConformeEcartMax.value,
  })
}

function hasQuestionBlockingNonConformiteVai() {
  return vaiHasQuestionsBlockingNonConformite({
    step1Questions: step1Questions.value,
    step2Questions: step2Questions.value,
    repMap,
    essais,
  })
}

function hasSaisieBlockingNonConformiteVai(options = {}) {
  return vaiHasSaisieBlockingNonConformite({
    conditions,
    disque,
    test1000,
    activityTests,
    activityConformeEcartMin: activityConformeEcartMin.value,
    activityConformeEcartMax: activityConformeEcartMax.value,
    skipUsurePtac: options.skipUsurePtac === true,
  })
}

const hasVerifierQuestionNonConformite = computed(() => hasQuestionBlockingNonConformiteVai())
const hasVerifierSaisieNonConformite = computed(() => hasSaisieBlockingNonConformiteVai())

/** Mesures uniquement — conservé pour sync usure PTAC. */
function hasMesuresBlockingNonConformiteVai(options = {}) {
  return vaiHasMesuresBlockingNonConformite({
    conditions,
    essais,
    disque,
    test1000,
    activityTests,
    activityConformeEcartMin: activityConformeEcartMin.value,
    activityConformeEcartMax: activityConformeEcartMax.value,
    skipUsurePtac: options.skipUsurePtac === true,
  })
}

function checkSaisieNonConformiteOnStepLeave(logicalStep) {
  if (!SAISIE_LOGICAL_STEPS.includes(logicalStep)) return false
  if (logicalStep === 1) syncUsureDesPneusQuestionFromPtac({ forceNok: true })
  if (!hasSaisieBlockingNonConformiteVai()) return false
  mesuresNonConformTriggered.value = true
  redirectNonConformToRejetStep()
  scheduleVaiAutoRejectNonConformite()
  return true
}

async function submitNonConformiteRejet(motif) {
  const payload = buildPayload()
  await ivStore.save(props.interventionId, payload)
  await ivStore.rejeterDemande(props.interventionId, { description: motif })
  localStorage.removeItem(draftKey.value)
  toast.warning('Demande rejetée pour non-conformité')
  emit('finished', iv.value)
  return true
}

async function handleNonConformiteRejet() {
  if (!ensureNonConformRejetReadyOrWarn()) {
    return false
  }
  let motif = resolveRejetMotifText()
  if (!motif) {
    motif = await promptMotifRejetTerrain()
  }
  if (!motif) {
    toast.warning('Rejet annulé : le motif est obligatoire.')
    return false
  }
  return submitNonConformiteRejet(motif)
}

function findFirstNonConformLogicalStep() {
  return vaiFindFirstNonConformLogicalStep({
    step1Questions: step1Questions.value,
    step2Questions: step2Questions.value,
    repMap,
    conditions,
    essais,
    disque,
    test1000,
    activityTests,
    activityConformeEcartMin: activityConformeEcartMin.value,
    activityConformeEcartMax: activityConformeEcartMax.value,
  })
}

function redirectNonConformToRejetStep() {
  syncUsureDesPneusQuestionFromPtac()
  currentStep.value = displayStepForLogical(6)
  if (!String(rejetMotifTerrain.value || '').trim() && usurePtacEvaluation.value.hasNok) {
    rejetMotifTerrain.value = buildUsurePtacRejetMotifDefault()
  }
}

function redirectToFirstNonConformStep() {
  const logical = findFirstNonConformLogicalStep()
  if (logical != null) {
    currentStep.value = displayStepForLogical(logical)
  }
}

async function runScheduledNonConformRejet() {
  if (!hasBlockingNonConformiteVai() || loading.value || stepping.value || finishing.value) {
    return
  }
  if (!nonConformRejetPhotosComplete(allInterventionPhotos.value) || !String(rejetMotifTerrain.value || '').trim()) {
    lastHadBlockingNonConform.value = false
    return
  }
  if (lastHadBlockingNonConform.value) {
    return
  }

  syncUsureDesPneusQuestionFromPtac()
  lastHadBlockingNonConform.value = true
  stepping.value = true
  try {
    await handleNonConformiteRejet()
  } catch (error) {
    toast.error(error?.response?.data?.message || 'Erreur lors du rejet')
  } finally {
    stepping.value = false
    lastHadBlockingNonConform.value = hasBlockingNonConformiteVai()
  }
}

function scheduleVaiAutoRejectNonConformite() {
  if (props.adminCorrectionMode) return
  if (loading.value || stepping.value || finishing.value) return
  if (!hasBlockingNonConformiteVai()) return
  if (lastHadBlockingNonConform.value) return
  if (autoRejectTimer.value) {
    clearTimeout(autoRejectTimer.value)
    autoRejectTimer.value = null
  }

  autoRejectTimer.value = setTimeout(async () => {
    autoRejectTimer.value = null
    await runScheduledNonConformRejet()
  }, AUTO_REJECT_DELAY_MS)
}

async function finish() {
  finishing.value = true
  try {
    if (hasBlockingNonConformiteVai()) {
      await handleNonConformiteRejet()
      return
    }
    if (!step6PhotosComplete()) {
      const detail = step6PhotosMissingMessage()
      toast.warning(
        detail
          ? `Photos obligatoires incomplètes : ${detail}.`
          : 'Complétez toutes les photos obligatoires avant de valider.',
      )
      currentStep.value = displayStepForLogical(6)
      return
    }
    await ivStore.save(props.interventionId, buildPayload())
    await ivStore.terminer(props.interventionId)
    localStorage.removeItem(draftKey.value)
    toast.success('Intervention VAI enregistrée avec succès')
    emit('finished', iv.value)
  } catch (error) {
    if (!error?.response) {
      offlineQueue.enqueueInterventionSave(props.interventionId, buildPayload())
      toast.info('Hors ligne : saisie enregistrée localement. La validation sera à refaire après synchronisation.')
      return
    }
    toast.error(error?.response?.data?.message || 'Erreur lors de l\'enregistrement')
  } finally {
    finishing.value = false
  }
}

async function goPrev() {
  if (currentStep.value <= 1 || stepping.value) return
  stepping.value = true
  try {
    await persistCurrentDraft()
    const onPhotosStep = logicalStepAtDisplay(currentStep.value) === 6
    if (onPhotosStep && nonConformRejetUiActive.value) {
      redirectToFirstNonConformStep()
      return
    }
    currentStep.value -= 1
  } catch (error) {
    toast.error(error?.response?.data?.message || 'Erreur lors de l\'enregistrement automatique')
  } finally {
    stepping.value = false
  }
}

async function goNext() {
  if (currentStep.value >= 6 || stepping.value) return
  stepping.value = true
  try {
    if (hasQuestionBlockingNonConformiteVai()) {
      redirectNonConformToRejetStep()
      scheduleVaiAutoRejectNonConformite()
      await persistCurrentDraft()
      return
    }

    if (nonConformRejetUiActive.value) {
      redirectNonConformToRejetStep()
      await persistCurrentDraft()
      return
    }

    if (!currentStepValid.value) return

    const logical = logicalStepAtDisplay(currentStep.value)

    /* Sortie de l'onglet 5 : si le TEST 1000 m est NON CONFORME, proposer
     * d'abord le renvoi automatique à l'Installateur (sans photos de motif).
     * « Continuer la saisie » referme et laisse corriger les valeurs sur place. */
    if (
      logical === 5 &&
      !props.adminCorrectionMode &&
      test1000.conforme === false
    ) {
      await persistCurrentDraft()
      test1000RenvoiDialogOpen.value = true
      return
    }

    const redirectedForNonConformite = checkSaisieNonConformiteOnStepLeave(logical)
    await persistCurrentDraft()
    if (redirectedForNonConformite) return

    currentStep.value += 1
  } catch (error) {
    toast.error(error?.response?.data?.message || 'Erreur lors de l\'enregistrement automatique')
  } finally {
    stepping.value = false
  }
}

watch(
  () => usurePtacEvaluation.value.allConforme,
  () => {
    if (props.adminCorrectionMode) return
    if (loading.value) return
    if (usurePtacEvaluation.value.allConforme) {
      syncUsureDesPneusQuestionFromPtac()
    }
  },
)

watch(hasVerifierQuestionNonConformite, (shouldReject) => {
  if (props.adminCorrectionMode) return
  if (loading.value || stepping.value || finishing.value) return
  if (shouldReject) {
    syncUsureDesPneusQuestionFromPtac({ forceNok: true })
    redirectNonConformToRejetStep()
    scheduleVaiAutoRejectNonConformite()
    return
  }
  if (autoRejectTimer.value) {
    clearTimeout(autoRejectTimer.value)
    autoRejectTimer.value = null
  }
  if (!mesuresNonConformTriggered.value) {
    lastHadBlockingNonConform.value = false
  }
})

watch(hasVerifierSaisieNonConformite, (hasSaisieNok) => {
  if (!hasSaisieNok) {
    mesuresNonConformTriggered.value = false
    if (!hasVerifierQuestionNonConformite.value && autoRejectTimer.value) {
      clearTimeout(autoRejectTimer.value)
      autoRejectTimer.value = null
    }
    if (!hasVerifierQuestionNonConformite.value) {
      lastHadBlockingNonConform.value = false
    }
  }
})

watch(
  () => [
    allInterventionPhotos.value.length,
    nonConformRejetPhotosComplete(allInterventionPhotos.value),
    String(rejetMotifTerrain.value || '').trim(),
    hasVerifierQuestionNonConformite.value,
    mesuresNonConformTriggered.value,
    hasVerifierSaisieNonConformite.value,
  ],
  () => {
    if (props.adminCorrectionMode) return
    if (!nonConformRejetUiActive.value) return
    if (!nonConformRejetPhotosComplete(allInterventionPhotos.value)) return
    if (!String(rejetMotifTerrain.value || '').trim()) return
    if (lastHadBlockingNonConform.value) return
    if (loading.value || stepping.value || finishing.value) return
    scheduleVaiAutoRejectNonConformite()
  },
)

onBeforeUnmount(() => {
  if (autoRejectTimer.value) clearTimeout(autoRejectTimer.value)
})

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

watch(
  () => props.distanceParcourueKmh,
  () => {
    if (loading.value) return
    applyDistanceParcourueFromDemande()
  },
)

watch(
  () => props.kilometrageAvantPrefillKmh,
  () => {
    if (loading.value) return
    applyDistanceParcourueFromDemande()
  },
)

watch(
  () => metadataVai.conflit_interet,
  (v) => {
    if (v === true) openConflictUnavailableDialog()
  },
)

watch(
  () => [test1000.vitesse_banc_kmh, test1000.vitesse_chrono_kmh, test1000.ecart_distance_pct],
  () => {
    if (loading.value) return
    recomputeTest1000EcartVitesse()
  },
)

watch(
  () => effectiveTestsVitessePlageVp.value,
  () => {
    if (loading.value) return
    recomputeTest1000Conforme()
  },
)

/** Renvoi automatique à l'Installateur quand le TEST 1000 m est NON CONFORME :
 * contrôle déclenché à la sortie de l'onglet 5 (clic « Suivant »), après que
 * le technicien a pu saisir librement toutes les valeurs du test. */
const test1000RenvoiDialogOpen = ref(false)
const renvoiSubmitting = ref(false)

async function confirmRenvoiTest1000m() {
  renvoiSubmitting.value = true
  try {
    const payload = buildPayload()
    await ivStore.save(props.interventionId, payload)
    await ivStore.renvoyerTest1000m(props.interventionId)
    localStorage.removeItem(draftKey.value)
    toast.success("Demande renvoyée à l'Installateur pour retraitement L/W/K.")
    test1000RenvoiDialogOpen.value = false
    emit('finished', iv.value)
  } catch (e) {
    toast.error(e?.response?.data?.message || 'Renvoi impossible.')
  } finally {
    renvoiSubmitting.value = false
  }
}

watch(
  [effectiveActiviteKmh, activityConformeEcartMin, activityConformeEcartMax],
  () => {
    if (loading.value || !iv.value) return
    const km = effectiveActiviteKmh.value
    const raw = Array.isArray(iv.value.controle_disque?.tests_activite)
      ? iv.value.controle_disque.tests_activite
      : []
    activityTests.value = normalizeTestsActiviteVitesse(
      raw,
      km,
      activityConformeEcartMin.value,
      activityConformeEcartMax.value,
      ACTIVITY_MATRIX_OPTS,
    )
  },
)
</script>

<style scoped>
.materiels-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(104px, 1fr));
  gap: 10px;
}

@media (max-width: 599px) {
  .materiels-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
  .materiel-item {
    min-height: 48px;
  }
}

.materiel-item {
  border: 1px solid rgba(255, 255, 255, 0.18);
  border-radius: 8px;
  min-height: 44px;
  justify-content: flex-start;
  padding: 0 8px;
}

.materiel-item--selected {
  border-color: #ff5a1f;
  background: rgba(255, 90, 31, 0.12);
}

.pneu-measure-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.pneu-measure-sides {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.pneu-measure-side {
  border: 1px dotted rgba(255, 138, 71, 0.6);
  border-radius: 8px;
  padding: 10px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.pneu-measure-card {
  border: 1px solid rgba(255, 255, 255, 0.18);
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.03);
  padding: 12px;
}

.pneu-measure-card__head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 10px;
  margin-bottom: 10px;
}

.pneu-measure-card__title {
  color: #fff;
  font-weight: 700;
  line-height: 1.2;
}

.pneu-measure-card__subtitle {
  color: rgba(255, 255, 255, 0.62);
  font-size: 12px;
  line-height: 1.25;
  margin-top: 2px;
}

.pneu-measure-card__code {
  color: #ff8a47;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

.pneu-measure-card__section {
  color: rgba(255, 255, 255, 0.72);
  font-size: 12px;
  font-weight: 700;
  margin: 2px 0 6px;
  text-transform: uppercase;
}

@media (max-width: 1023px) {
  .pneu-measure-grid {
    grid-template-columns: 1fr;
  }
  .pneu-measure-sides {
    grid-template-columns: 1fr;
  }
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
  .q-btn:not(.q-btn--round) {
    min-height: 44px;
  }
  .intervention-form-actions {
    padding-bottom: calc(16px + env(safe-area-inset-bottom, 0px));
  }
}

</style>
