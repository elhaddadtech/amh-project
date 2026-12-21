<template>
  <div class="rts-review-panel">
    <div class="row items-center justify-between q-mb-sm q-gutter-sm">
      <div class="text-subtitle2">Audit RTC / S-RTC - vérification métier</div>
      <q-btn outline color="primary" icon="rule" :label="auditEntryLabel" @click="openAuditAtStep(1)" />
    </div>

    <q-banner rounded class="rts-review-panel__hint q-mb-md">
      Parcours métier en 6 étapes : ouvrez chaque étape, validez ou refusez l’étape, puis passez à la suivante.
    </q-banner>

    <q-list bordered separator class="rounded-borders rts-review-panel__step-list">
      <q-item
        v-for="(step, idx) in RTS_REVIEW_STEPS"
        :key="step.id"
        :class="['rts-review-panel__step-row', stepRowClass(step.id)]"
      >
        <q-item-section>
          <q-item-label class="text-weight-medium">{{ step.label }}</q-item-label>
          <q-item-label caption>
            {{ stepStatusLabel(step.id) }}
          </q-item-label>
        </q-item-section>
        <q-item-section side top class="items-end q-gutter-xs">
          <q-badge
            v-if="stepReviewState(step.id) === 'ok'"
            color="positive"
            outline
          >
            Validée
          </q-badge>
          <q-badge
            v-else-if="stepReviewState(step.id) === 'nok'"
            color="negative"
            outline
          >
            Non validée
          </q-badge>
          <q-btn
            flat
            dense
            color="primary"
            :label="idx === firstUnreviewedStepIndex ? 'Traiter étape' : 'Ouvrir étape'"
            @click="openStepModal(step.id)"
          />
        </q-item-section>
      </q-item>
    </q-list>

    <q-dialog
      v-model="detailsModalOpen"
      persistent
      maximized
      transition-show="fade"
      transition-hide="fade"
    >
      <q-card class="column no-wrap rts-audit-modal">
        <q-toolbar class="rts-audit-modal__toolbar">
          <q-icon name="verified_user" size="28px" class="q-mr-sm text-primary" />
          <q-toolbar-title class="rts-audit-modal__title-wrap">
            <div class="text-h6 text-weight-bold">Validation RTC</div>
            <div class="text-caption rts-audit-modal__subtitle">
              Validation RTC — étape {{ detailsStep }}/{{ totalSteps }} · {{ reviewedStepsCount }}/{{ totalSteps }} étapes traitées
            </div>
          </q-toolbar-title>
          <q-btn flat round dense icon="close" aria-label="Fermer" @click="detailsModalOpen = false" />
        </q-toolbar>
        <div class="q-px-md q-pb-sm">
          <q-linear-progress
            :value="reviewProgressRatio"
            color="primary"
            track-color="grey-8"
            rounded
            size="8px"
            class="rts-audit-modal__progress"
          />
        </div>
        <q-separator />

        <q-card-section class="col scroll rts-audit-modal__body">
          <q-card flat bordered class="q-pa-md q-mb-md rts-audit-step-header" :class="currentStepHeaderClass">
            <div class="row items-start no-wrap q-gutter-sm">
              <q-icon :name="currentStepStatusIcon" size="28px" class="rts-audit-step-header__ico" />
              <div class="col" style="min-width: 0">
                <div class="text-subtitle1 text-weight-medium">{{ currentStep?.label }}</div>
                <div class="text-caption rts-audit-step-header__status">
                  {{ stepStatusLabel(currentStep?.id) }}
                </div>
                <q-item-label v-if="currentStepProof" caption class="q-mt-xs">
                  {{ validationProofLabel(currentStepProof) }}
                </q-item-label>
              </div>
              <q-badge
                v-if="stepReviewState(currentStep?.id) === 'ok'"
                color="positive"
                class="rts-audit-step-header__badge"
              >
                OK
              </q-badge>
              <q-badge
                v-else-if="stepReviewState(currentStep?.id) === 'nok'"
                color="negative"
                class="rts-audit-step-header__badge"
              >
                NOK
              </q-badge>
              <q-badge v-else color="grey-7" outline class="rts-audit-step-header__badge">À traiter</q-badge>
            </div>
          </q-card>

          <template
            v-if="currentStep?.id !== 'traitement_verificateur' &&
              currentStep?.id !== 'questions_rtc' &&
              currentStep?.id !== 'photos_vehicule'"
          >
            <div
              v-if="currentStep?.id === 'vehicule' || currentStep?.id === 'chronotachygraphe'"
              class="rts-step-columns"
            >
              <div class="rts-step-columns__text">
                <q-list bordered separator>
                  <q-item v-for="line in getStepDetailLines(currentStep?.id)" :key="`${currentStep?.id}-${line}`">
                    <q-item-section>{{ line }}</q-item-section>
                  </q-item>
                </q-list>
              </div>
              <div class="rts-step-columns__photos">
                <div v-if="currentStep?.id === 'vehicule'" class="text-subtitle2 q-mb-sm">Photos carte grise du véhicule</div>
                <div v-else class="text-subtitle2 q-mb-sm">Photos carnet métrologique</div>
                <div
                  v-if="currentStep?.id === 'vehicule' && !carteGrisePhotos.length"
                  class="text-caption text-grey-7"
                >
                  Aucune photo carte grise enregistrée.
                </div>
                <div
                  v-else-if="currentStep?.id === 'chronotachygraphe' && !carnetMetrologiquePhotos.length"
                  class="text-caption text-grey-7"
                >
                  <div>Aucune photo carnet métrologique enregistrée.</div>
                  <div v-if="demandeInstallationPrestation" class="q-mt-xs">
                    Les photos peuvent être déposées par le vérificateur (fiche VAI/VP) ou sur la fiche demande (création / corrections ADV).
                  </div>
                  <div v-else class="q-mt-xs">
                    Les photos sont déposées par le vérificateur lors du traitement VAI ou VP.
                  </div>
                </div>
                <div v-else class="rts-doc-photo-grid">
                  <q-card
                    v-for="photo in (currentStep?.id === 'vehicule' ? carteGrisePhotos : carnetMetrologiquePhotos)"
                    :key="`${currentStep?.id}-doc-${photo.id}`"
                    flat
                    bordered
                    class="rts-photo-card"
                  >
                    <q-img
                      v-if="photo.url"
                      :src="photo.url"
                      ratio="1.15"
                      fit="cover"
                      spinner-color="primary"
                      class="rts-photo-card__img"
                      @click="openPhotoViewer(photo)"
                    >
                      <template #error>
                        <div class="column flex-center text-center q-pa-md rts-photo-card__error">
                          <q-icon name="broken_image" size="30px" class="q-mb-sm" />
                          <div class="text-caption">{{ photo.error || 'Image non affichable' }}</div>
                        </div>
                      </template>
                    </q-img>
                    <div
                      v-else-if="photo.loading"
                      class="column flex-center text-center q-pa-md rts-photo-card__error"
                    >
                      <q-spinner color="primary" size="30px" class="q-mb-sm" />
                      <div class="text-caption">Chargement de l’image...</div>
                    </div>
                    <div v-else class="column flex-center text-center q-pa-md rts-photo-card__error">
                      <q-icon name="broken_image" size="30px" class="q-mb-sm" />
                      <div class="text-caption">{{ photo.error || 'Aperçu indisponible' }}</div>
                    </div>
                    <q-card-section class="q-pa-sm">
                      <div class="text-caption text-weight-medium ellipsis">
                        {{
                          photo.description
                            || (currentStep?.id === 'vehicule'
                              ? `Carte grise #${photo.id}`
                              : `Carnet métrologique #${photo.id}`)
                        }}
                      </div>
                    </q-card-section>
                    <q-card-actions align="right" class="rts-photo-card__actions">
                      <q-btn
                        flat
                        dense
                        round
                        size="sm"
                        color="primary"
                        icon="print"
                        aria-label="Imprimer l'image"
                        :disable="photo.loading || (!photo.url && photo.id == null)"
                        :loading="printingPhotoKey === photoDownloadKey(photo)"
                        @click.stop="printReviewPhoto(photo)"
                      >
                        <q-tooltip>Imprimer l'image</q-tooltip>
                      </q-btn>
                      <q-btn
                        flat
                        dense
                        round
                        size="sm"
                        color="primary"
                        icon="download"
                        aria-label="Télécharger l'image"
                        :disable="photo.loading || (!photo.url && photo.id == null)"
                        :loading="isDownloadingPhoto(photo)"
                        @click.stop="downloadReviewPhoto(photo)"
                      >
                        <q-tooltip>Télécharger l'image</q-tooltip>
                      </q-btn>
                      <q-btn
                        flat
                        dense
                        color="primary"
                        icon="fullscreen"
                        label="Plein écran"
                        :disable="!photo.url"
                        @click="openPhotoViewer(photo)"
                      />
                    </q-card-actions>
                  </q-card>
                </div>
              </div>
            </div>
            <q-list v-else bordered separator>
              <q-item v-for="line in getStepDetailLines(currentStep?.id)" :key="`${currentStep?.id}-${line}`">
                <q-item-section>{{ line }}</q-item-section>
              </q-item>
            </q-list>
          </template>

          <template v-else-if="currentStep?.id === 'traitement_verificateur'">
            <p v-if="step4AuditBannerText" class="text-body2 text-grey-7 q-mb-md">
              {{ step4AuditBannerText }}
            </p>
            <div class="column q-gutter-lg">
              <section
                v-for="section in roleDetailSections"
                :key="section.key"
                class="rts-step4-role-section"
              >
                <div class="row items-center q-gutter-sm q-mb-sm">
                  <q-icon :name="section.icon" size="28px" color="primary" />
                  <div>
                    <div class="text-subtitle1 text-weight-medium">{{ section.title }}</div>
                    <div class="text-caption text-grey-7">{{ section.subtitle }}</div>
                  </div>
                </div>
                <q-banner
                  v-if="!section.blocks.length"
                  rounded
                  class="bg-grey-2 text-dark q-mb-sm"
                  dense
                >
                  {{ section.emptyMessage }}
                </q-banner>
                <div v-else class="column q-gutter-md">
              <q-card v-for="block in section.blocks" :key="block.key" flat bordered class="q-pa-md">
                <div class="row items-center q-gutter-sm q-mb-sm">
                  <div class="text-subtitle2">{{ block.title }}</div>
                  <q-badge v-if="block.partial" color="warning" outline>En cours — données partielles</q-badge>
                </div>
                <div
                  v-if="isConflictTargetRole(block.roleKey)"
                  class="row items-center justify-between q-gutter-sm q-mb-sm rts-conflict-row"
                >
                  <div class="text-body2">
                    Présence de conflit d'intérêt :
                    <span class="text-weight-medium">{{ conflictInterestMarks(block.conflitInteret) }}</span>
                  </div>
                  <q-btn
                    v-if="block.conflitInteret === true"
                    dense
                    flat
                    color="warning"
                    icon="warning"
                    label="Formulaire conflit"
                    @click="openConflictUnavailableDialog(block)"
                  />
                </div>
                <q-list dense separator>
                  <q-item v-for="entry in block.entries" :key="`${block.key}-${entry}`">
                    <q-item-section>{{ entry }}</q-item-section>
                  </q-item>
                </q-list>
              </q-card>
                </div>
              </section>
            </div>
          </template>

          <template v-else-if="currentStep?.id === 'questions_rtc'">
            <div v-if="!rtcTargetIntervention?.id" class="text-caption text-negative">
              Aucune intervention vérificateur (VAI / VP) trouvée : impossible d’enregistrer les réponses questionnaire sur cette demande.
            </div>
            <div v-else-if="rtcQuestionsLoading" class="row flex-center justify-center q-pa-xl">
              <q-spinner color="primary" size="40px" class="q-mr-md" />
              <span class="text-caption text-grey-7">Chargement des questions RTC…</span>
            </div>
            <div v-else-if="!rtcQuestions.length" class="text-caption text-grey-7">
              Aucune question active en catégorie « RTC ». Validez ou refusez l’étape sans saisie.
            </div>
            <div v-else class="rts-rtc-questions">
              <div class="rts-rtc-questions__summary">
                <div class="rts-rtc-questions__summary-main">
                  <div class="rts-rtc-questions__summary-title">
                    <q-icon name="fact_check" size="22px" class="rts-rtc-questions__summary-ico" />
                    <span>Questionnaire conformité</span>
                  </div>
                  <p class="rts-rtc-questions__summary-hint">
                    Intervention vérificateur n° {{ rtcTargetIntervention.id }} — les réponses sont enregistrées lorsque vous validez ou refusez l’étape.
                  </p>
                </div>
                <div class="rts-rtc-questions__summary-stats">
                  <div class="rts-rtc-questions__stat">
                    <span class="rts-rtc-questions__stat-value">{{ rtcAnsweredCount }}</span>
                    <span class="rts-rtc-questions__stat-label">/ {{ rtcQuestions.length }} répondues</span>
                  </div>
                  <q-badge
                    v-if="rtcAllAnswered"
                    color="positive"
                    outline
                    class="rts-rtc-questions__complete-badge"
                  >
                    Complet
                  </q-badge>
                  <q-badge v-else color="warning" outline class="rts-rtc-questions__complete-badge">
                    À compléter
                  </q-badge>
                </div>
              </div>
              <q-linear-progress
                :value="rtcAnswerProgressRatio"
                :color="rtcAllAnswered ? 'positive' : 'primary'"
                track-color="grey-8"
                rounded
                size="6px"
                class="rts-rtc-questions__progress"
              />
              <div class="rts-rtc-questions__list">
                <article
                  v-for="(q, qIdx) in rtcQuestions"
                  :key="`rtc-q-${q.id}`"
                  class="rts-rtc-q-card"
                  :class="rtcQuestionCardClass(q.id)"
                >
                  <header class="rts-rtc-q-card__head">
                    <span class="rts-rtc-q-card__num" aria-hidden="true">{{ qIdx + 1 }}</span>
                    <p class="rts-rtc-q-card__text">{{ q.question_text }}</p>
                    <q-badge
                      v-if="rtcAnswerLabel(q.id)"
                      :color="rtcAnswers[q.id] === true ? 'positive' : 'negative'"
                      outline
                      class="rts-rtc-q-card__status"
                    >
                      {{ rtcAnswerLabel(q.id) }}
                    </q-badge>
                  </header>
                  <div
                    class="rts-rtc-q-card__choices"
                    role="radiogroup"
                    :aria-label="`Réponse : ${q.question_text}`"
                  >
                    <button
                      type="button"
                      class="rts-rtc-choice rts-rtc-choice--ok"
                      :class="{ 'rts-rtc-choice--selected': rtcAnswers[q.id] === true }"
                      :aria-pressed="rtcAnswers[q.id] === true"
                      @click="setRtcAnswer(q.id, true)"
                    >
                      <q-icon name="check_circle" size="26px" class="rts-rtc-choice__icon" />
                      <span class="rts-rtc-choice__label">Conforme</span>
                      <span class="rts-rtc-choice__hint">Critère respecté</span>
                    </button>
                    <button
                      type="button"
                      class="rts-rtc-choice rts-rtc-choice--nok"
                      :class="{ 'rts-rtc-choice--selected': rtcAnswers[q.id] === false }"
                      :aria-pressed="rtcAnswers[q.id] === false"
                      @click="setRtcAnswer(q.id, false)"
                    >
                      <q-icon name="cancel" size="26px" class="rts-rtc-choice__icon" />
                      <span class="rts-rtc-choice__label">Non conforme</span>
                      <span class="rts-rtc-choice__hint">Écart constaté</span>
                    </button>
                  </div>
                  <div
                    v-if="rtcQuestionShowsPlaquetteChronoPhotos(q, qIdx)"
                    class="rts-rtc-q-card__photos"
                  >
                    <div class="text-subtitle2 q-mb-sm">Plaquette signalétique de Chrono</div>
                    <div v-if="!plaquetteChronoPhotos.length" class="text-caption text-grey-7">
                      Aucune photo plaquette chrono enregistrée par le vérificateur.
                    </div>
                    <div v-else class="rts-doc-photo-grid">
                      <q-card
                        v-for="photo in plaquetteChronoPhotos"
                        :key="`rtc-plaquette-chrono-${photo.id}`"
                        flat
                        bordered
                        class="rts-photo-card"
                      >
                        <q-img
                          v-if="photo.url"
                          :src="photo.url"
                          ratio="1.15"
                          fit="cover"
                          spinner-color="primary"
                          class="rts-photo-card__img"
                          @click="openPhotoViewer(photo)"
                        >
                          <template #error>
                            <div class="column flex-center text-center q-pa-md rts-photo-card__error">
                              <q-icon name="broken_image" size="30px" class="q-mb-sm" />
                              <div class="text-caption">{{ photo.error || 'Image non affichable' }}</div>
                            </div>
                          </template>
                        </q-img>
                        <div v-else class="column flex-center text-center q-pa-md rts-photo-card__error">
                          <q-icon name="broken_image" size="30px" class="q-mb-sm" />
                          <div class="text-caption">{{ photo.error || 'Aperçu indisponible' }}</div>
                        </div>
                        <q-card-section class="q-pa-sm">
                          <div class="text-caption text-weight-medium ellipsis">
                            {{ photo.description || `Plaquette chrono #${photo.id}` }}
                          </div>
                        </q-card-section>
                        <q-card-actions align="right" class="rts-photo-card__actions">
                          <q-btn
                            flat
                            dense
                            round
                            size="sm"
                            color="primary"
                            icon="print"
                            aria-label="Imprimer l'image"
                            :disable="photo.loading || (!photo.url && photo.id == null)"
                            :loading="printingPhotoKey === photoDownloadKey(photo)"
                            @click.stop="printReviewPhoto(photo)"
                          >
                            <q-tooltip>Imprimer l'image</q-tooltip>
                          </q-btn>
                          <q-btn
                            flat
                            dense
                            round
                            size="sm"
                            color="primary"
                            icon="download"
                            aria-label="Télécharger l'image"
                            :disable="photo.loading || (!photo.url && photo.id == null)"
                            :loading="isDownloadingPhoto(photo)"
                            @click.stop="downloadReviewPhoto(photo)"
                          >
                            <q-tooltip>Télécharger l'image</q-tooltip>
                          </q-btn>
                          <q-btn
                            flat
                            dense
                            color="primary"
                            icon="fullscreen"
                            label="Plein écran"
                            :disable="!photo.url"
                            @click="openPhotoViewer(photo)"
                          />
                        </q-card-actions>
                      </q-card>
                    </div>
                  </div>
                  <div
                    v-if="rtcQuestionShowsPlaquetteInstallationPhotos(q, qIdx)"
                    class="rts-rtc-q-card__photos"
                  >
                    <div class="text-subtitle2 q-mb-sm">Plaquette (installation/contrôle)</div>
                    <div v-if="!plaquetteInstallationPhotos.length" class="text-caption text-grey-7">
                      Aucune photo plaquette installation/contrôle enregistrée par le vérificateur.
                    </div>
                    <div v-else class="rts-doc-photo-grid">
                      <q-card
                        v-for="photo in plaquetteInstallationPhotos"
                        :key="`rtc-plaquette-install-${photo.id}`"
                        flat
                        bordered
                        class="rts-photo-card"
                      >
                        <q-img
                          v-if="photo.url"
                          :src="photo.url"
                          ratio="1.15"
                          fit="cover"
                          spinner-color="primary"
                          class="rts-photo-card__img"
                          @click="openPhotoViewer(photo)"
                        >
                          <template #error>
                            <div class="column flex-center text-center q-pa-md rts-photo-card__error">
                              <q-icon name="broken_image" size="30px" class="q-mb-sm" />
                              <div class="text-caption">{{ photo.error || 'Image non affichable' }}</div>
                            </div>
                          </template>
                        </q-img>
                        <div v-else class="column flex-center text-center q-pa-md rts-photo-card__error">
                          <q-icon name="broken_image" size="30px" class="q-mb-sm" />
                          <div class="text-caption">{{ photo.error || 'Aperçu indisponible' }}</div>
                        </div>
                        <q-card-section class="q-pa-sm">
                          <div class="text-caption text-weight-medium ellipsis">
                            {{ photo.description || `Plaquette installation #${photo.id}` }}
                          </div>
                        </q-card-section>
                        <q-card-actions align="right" class="rts-photo-card__actions">
                          <q-btn
                            flat
                            dense
                            round
                            size="sm"
                            color="primary"
                            icon="print"
                            aria-label="Imprimer l'image"
                            :disable="photo.loading || (!photo.url && photo.id == null)"
                            :loading="printingPhotoKey === photoDownloadKey(photo)"
                            @click.stop="printReviewPhoto(photo)"
                          >
                            <q-tooltip>Imprimer l'image</q-tooltip>
                          </q-btn>
                          <q-btn
                            flat
                            dense
                            round
                            size="sm"
                            color="primary"
                            icon="download"
                            aria-label="Télécharger l'image"
                            :disable="photo.loading || (!photo.url && photo.id == null)"
                            :loading="isDownloadingPhoto(photo)"
                            @click.stop="downloadReviewPhoto(photo)"
                          >
                            <q-tooltip>Télécharger l'image</q-tooltip>
                          </q-btn>
                          <q-btn
                            flat
                            dense
                            color="primary"
                            icon="fullscreen"
                            label="Plein écran"
                            :disable="!photo.url"
                            @click="openPhotoViewer(photo)"
                          />
                        </q-card-actions>
                      </q-card>
                    </div>
                  </div>
                </article>
              </div>
            </div>
          </template>

          <template v-else>
            <div class="rts-photo-audit">
              <q-banner
                v-if="photosAuditBannerText"
                rounded
                dense
                class="rts-photo-audit__banner bg-info text-white"
              >
                <template #avatar>
                  <q-icon name="info" />
                </template>
                {{ photosAuditBannerText }}
              </q-banner>
              <section
                v-for="section in rolePhotoSections"
                :key="section.key"
                class="rts-photo-audit__section"
              >
                <header class="rts-photo-audit__section-head">
                  <q-icon :name="section.icon" size="28px" class="rts-photo-audit__section-ico" />
                  <div class="rts-photo-audit__section-text">
                    <h3 class="rts-photo-audit__section-title">{{ section.title }}</h3>
                    <p class="rts-photo-audit__section-sub">{{ section.subtitle }}</p>
                  </div>
                  <q-badge color="primary" outline class="rts-photo-audit__section-count">
                    {{ sectionPhotoCount(section) }} photo(s)
                  </q-badge>
                </header>
                <div v-if="!section.blocks.length" class="rts-photo-audit__empty">
                  <q-icon name="photo_camera" size="32px" />
                  <span>{{ section.emptyMessage }}</span>
                </div>
                <div v-else class="rts-photo-blocks">
              <div v-for="block in section.blocks" :key="block.key" class="rts-photo-block">
                <div class="row items-center justify-between q-col-gutter-md rts-photo-block__head">
                  <div class="col">
                    <div class="row items-center q-gutter-sm">
                      <div class="text-subtitle2">{{ block.title }}</div>
                      <q-badge v-if="block.partial" color="warning" outline>{{ block.partialLabel || 'Incomplet' }}</q-badge>
                    </div>
                    <div class="text-caption text-grey-6">
                      Contrôle visuel — {{ roleLabel(section.key) }}
                    </div>
                  </div>
                  <div class="col-auto">
                    <q-badge color="primary" outline class="q-px-sm q-py-xs">
                      {{ block.photos.length }} photo(s)
                    </q-badge>
                  </div>
                </div>
                <div class="rts-photo-grid">
                  <div v-for="photo in block.photos" :key="`${block.key}-photo-${photo.id}`" class="rts-photo-grid__item">
                    <q-card flat bordered class="rts-photo-card">
                      <q-img
                        :src="photo.url"
                        height="180px"
                        fit="cover"
                        spinner-color="primary"
                        class="rts-photo-card__img"
                        @click="openPhotoViewer(photo)"
                      >
                        <template #error>
                          <div class="column flex-center text-center q-pa-md rts-photo-card__error">
                            <q-icon name="broken_image" size="30px" class="q-mb-sm" />
                            <div class="text-caption">Image non affichable</div>
                          </div>
                        </template>
                      </q-img>
                      <q-card-section class="rts-photo-card__meta">
                        <div class="text-caption text-weight-medium ellipsis">
                          {{ photo.description || photo.type_photo || `Photo #${photo.id}` }}
                        </div>
                        <div class="text-caption text-grey-6">ID photo: {{ photo.id }}</div>
                      </q-card-section>
                      <q-card-actions align="right" class="rts-photo-card__actions">
                        <q-btn
                          flat
                          dense
                          round
                          size="sm"
                          color="primary"
                          icon="print"
                          aria-label="Imprimer l'image"
                          :disable="!photo?.url && photo?.id == null"
                          :loading="printingPhotoKey === photoDownloadKey(photo)"
                          @click.stop="printReviewPhoto(photo)"
                        >
                          <q-tooltip>Imprimer l'image</q-tooltip>
                        </q-btn>
                        <q-btn
                          flat
                          dense
                          round
                          size="sm"
                          color="primary"
                          icon="download"
                          aria-label="Télécharger l'image"
                          :disable="!photo?.url && photo?.id == null"
                          :loading="isDownloadingPhoto(photo)"
                          @click.stop="downloadReviewPhoto(photo)"
                        >
                          <q-tooltip>Télécharger l'image</q-tooltip>
                        </q-btn>
                        <q-btn flat dense color="primary" icon="fullscreen" label="Plein écran" @click="openPhotoViewer(photo)" />
                      </q-card-actions>
                    </q-card>
                  </div>
                </div>
              </div>
                </div>
              </section>
            </div>
          </template>
        </q-card-section>

        <q-separator />
        <q-card-actions align="between" class="q-pa-md rts-audit-modal__footer row wrap q-gutter-y-sm">
          <div class="row q-gutter-sm rts-audit-modal__nav">
            <q-btn
              flat
              color="primary"
              icon="chevron_left"
              label="Précédent"
              no-caps
              class="rts-audit-modal__nav-btn"
              :disable="detailsStep <= 1"
              @click="detailsStep -= 1"
            />
            <q-btn
              flat
              color="primary"
              icon-right="chevron_right"
              label="Suivant"
              no-caps
              class="rts-audit-modal__nav-btn"
              :disable="!canMoveNext"
              @click="detailsStep += 1"
            >
              <q-tooltip v-if="canValidate && !currentStepProof">
                Indiquez d’abord si vous validez ou refusez l’étape
              </q-tooltip>
            </q-btn>
          </div>
          <div class="row q-gutter-sm rts-audit-modal__review-actions">
            <q-btn
              v-if="canShowReviewActions"
              color="negative"
              outline
              icon="cancel"
              no-caps
              class="rts-audit-modal__review-btn"
              :loading="currentStep ? stepLoading[currentStep.id] === 'nok' : false"
              label="Refuser l’étape"
              @click="reviewCurrentStep('nok')"
            />
            <q-btn
              v-if="canShowReviewActions"
              color="positive"
              unelevated
              icon="check_circle"
              no-caps
              class="rts-audit-modal__review-btn"
              :loading="currentStep ? stepLoading[currentStep.id] === 'ok' : false"
              label="Valider l’étape"
              @click="reviewCurrentStep('ok')"
            />
            <q-btn
              outline
              color="grey-7"
              icon="done_all"
              label="Clôturer l’audit"
              no-caps
              class="rts-audit-modal__close-btn"
              @click="finishReview"
            />
          </div>
        </q-card-actions>
      </q-card>
    </q-dialog>

    <PhotoFullscreenViewer
      v-model="photoViewerOpen"
      :src="selectedPhoto?.url || ''"
      :title="selectedPhoto?.description || selectedPhoto?.type_photo || `Photo #${selectedPhoto?.id || ''}`"
    />

    <q-dialog v-model="conflictUnavailableDialogOpen" persistent>
      <q-card style="min-width: 420px; max-width: 95vw">
        <q-card-section class="row items-center q-gutter-sm">
          <q-icon name="warning" color="warning" size="26px" />
          <div class="text-subtitle1">Formulaire conflit d'intérêt</div>
        </q-card-section>
        <q-separator />
        <q-card-section>
          <div class="text-body2 q-mb-sm">
            Rôle : <strong>{{ conflictUnavailableRoleLabel }}</strong>
          </div>
          <div class="text-body2">
            Ce formulaire n'est pas disponible pour le moment. Il sera activé dans une prochaine version.
          </div>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat color="primary" label="Fermer" @click="conflictUnavailableDialogOpen = false" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </div>
</template>

<script setup>
import { computed, ref, watch, onBeforeUnmount, reactive } from 'vue'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'
import { formatDateFr } from '../../utils/demandeListDisplay'
import { getPrestationCodes } from '../../schemas/demandeWizardSchemas'
import { RTS_REVIEW_STEPS, getRtsStepValidationMap, getRtsStepValidationType } from '../../utils/rtsStepReview'
import {
  computeDistanceValeurFromKilometrage,
  kilometrageNumeric,
} from '../../utils/controleDisqueKilometrage'
import {
  VAI_VERIFIER_PHOTO_SECTIONS,
  VAI_VERIFIER_PHOTO_SECTIONS_AUDIT_STEP6,
  interventionPhotosByType,
  vaiVerifierPhotosComplete,
} from '../../utils/vaiVerifierPhotoSections'
import { DOC_CARNET_METROLOGIQUE } from '../../utils/demandePhotosDocuments'
import PhotoFullscreenViewer from '../ui/PhotoFullscreenViewer.vue'
import { downloadPhotoFile } from '../../utils/downloadPhotoFile'
import { printPhotoFile } from '../../utils/printPhotoFile'

const DOC_CARTE_GRISE = 'carte_grise_vehicule'
const DOC_CARNET = DOC_CARNET_METROLOGIQUE
const DOC_PLAQUETTE_CHRONO = 'plaquette_chrono'
const DOC_PLAQUETTE_INSTALLATION = 'plaquette_installation_controle'

const props = defineProps({
  demande: { type: Object, default: null },
  canValidate: { type: Boolean, default: false },
})

const emit = defineEmits(['validations-patch', 'demande-statut-patch', 'intervention-patch'])
const notify = useNotificationStore()

const stepLoading = ref({})
const detailsModalOpen = ref(false)
const detailsStep = ref(1)
const photoViewerOpen = ref(false)
const selectedPhoto = ref(null)
const downloadingPhotoKey = ref('')
const printingPhotoKey = ref('')
const conflictUnavailableDialogOpen = ref(false)
const conflictUnavailableRoleLabel = ref('—')
const documentBlobUrls = ref({})
const documentPreviewErrors = ref({})
const documentPreviewLoading = ref({})
const rtcQuestions = ref([])
const rtcQuestionsLoading = ref(false)
const rtcAnswers = reactive({})
let documentBlobLoadGen = 0

const validationMap = computed(() => getRtsStepValidationMap(props.demande?.validations))
const stepIndexById = computed(() =>
  Object.fromEntries(RTS_REVIEW_STEPS.map((step, idx) => [step.id, idx + 1])),
)
const currentStep = computed(() => RTS_REVIEW_STEPS[detailsStep.value - 1] || null)
const currentStepReview = computed(() => (currentStep.value ? validationMap.value[currentStep.value.id] : null))
const currentStepProof = computed(() => currentStepReview.value?.validation || null)

const rtcTargetIntervention = computed(() => {
  const d = props.demande || {}
  const list = Array.isArray(d.interventions) ? d.interventions : []
  const verifierRows = list.filter((iv) => isVerifierInterventionForAudit(iv))
  return pickBestInterventionForAudit(verifierRows)
})

const rtcAnsweredCount = computed(() =>
  rtcQuestions.value.filter((q) => rtcAnswers[q.id] === true || rtcAnswers[q.id] === false).length,
)

const rtcAnswerProgressRatio = computed(() => {
  const total = rtcQuestions.value.length
  if (!total) return 1
  return rtcAnsweredCount.value / total
})

const rtcAllAnswered = computed(() => {
  if (!rtcQuestions.value.length) return true
  return rtcQuestions.value.every((q) => rtcAnswers[q.id] === true || rtcAnswers[q.id] === false)
})

const totalSteps = computed(() => RTS_REVIEW_STEPS.length)
const auditEntryLabel = computed(
  () => `Audit RTC / S-RTC — démarrer (1/${totalSteps.value})`,
)
const reviewedStepsCount = computed(
  () => RTS_REVIEW_STEPS.filter((s) => !!validationMap.value[s.id]?.validation).length,
)
const allStepsLatestOk = computed(
  () => RTS_REVIEW_STEPS.every((s) => validationMap.value[s.id]?.decision === 'ok'),
)
const canShowReviewActions = computed(
  () => props.canValidate && !allStepsLatestOk.value,
)
const reviewProgressRatio = computed(() =>
  totalSteps.value ? reviewedStepsCount.value / totalSteps.value : 0,
)
const firstUnreviewedStepIndex = computed(() => {
  const idx = RTS_REVIEW_STEPS.findIndex((step) => !validationMap.value[step.id]?.validation)
  return idx >= 0 ? idx : 0
})
const canMoveNext = computed(() => {
  if (detailsStep.value >= RTS_REVIEW_STEPS.length) return false
  if (!props.canValidate) return true
  return !!currentStepProof.value
})

const currentStepHeaderClass = computed(() => {
  const id = currentStep.value?.id
  const st = stepReviewState(id)
  if (st === 'ok') return 'rts-audit-step-header--ok'
  if (st === 'nok') return 'rts-audit-step-header--nok'
  return 'rts-audit-step-header--pending'
})

const currentStepStatusIcon = computed(() => {
  const id = currentStep.value?.id
  const st = stepReviewState(id)
  if (st === 'ok') return 'check_circle'
  if (st === 'nok') return 'highlight_off'
  return 'pending_actions'
})

function stepRowClass(stepId) {
  const st = stepReviewState(stepId)
  if (st === 'ok') return 'rts-review-panel__step-row--ok'
  if (st === 'nok') return 'rts-review-panel__step-row--nok'
  return 'rts-review-panel__step-row--pending'
}

function finishReview() {
  detailsModalOpen.value = false
  notify.success('Audit RTC / S-RTC clôturé.')
}

function openPhotoViewer(photo) {
  if (!photo?.url) return
  selectedPhoto.value = photo
  photoViewerOpen.value = true
}

function photoDownloadKey(photo) {
  return `${photo?.type_document || photo?.type_photo || 'photo'}-${photo?.id ?? ''}`
}

function isDownloadingPhoto(photo) {
  return downloadingPhotoKey.value !== '' && downloadingPhotoKey.value === photoDownloadKey(photo)
}

async function downloadReviewPhoto(photo) {
  const key = photoDownloadKey(photo)
  if (downloadingPhotoKey.value === key) return
  downloadingPhotoKey.value = key
  try {
    await downloadPhotoFile(photo)
  } catch (e) {
    console.error('Download review photo failed', e)
    notify.error('Impossible de télécharger cette image.')
  } finally {
    if (downloadingPhotoKey.value === key) {
      downloadingPhotoKey.value = ''
    }
  }
}

async function printReviewPhoto(photo) {
  const key = photoDownloadKey(photo)
  if (printingPhotoKey.value === key) return
  printingPhotoKey.value = key
  try {
    await printPhotoFile(photo)
  } catch (e) {
    console.error('Print review photo failed', e)
    notify.error("Impossible d'imprimer cette image.")
  } finally {
    if (printingPhotoKey.value === key) {
      printingPhotoKey.value = ''
    }
  }
}

function revokeDocumentBlobUrls() {
  for (const u of Object.values(documentBlobUrls.value)) {
    if (u && String(u).startsWith('blob:')) {
      URL.revokeObjectURL(u)
    }
  }
}

function documentsWatchKey() {
  return normalizePhotosDocuments(props.demande)
    .map((d) => `${d?.id ?? ''}:${d?.chemin_fichier ?? d?.cheminFichier ?? ''}`)
    .join('|')
}

watch(
  () => documentsWatchKey(),
  () => {
    const gen = ++documentBlobLoadGen
    revokeDocumentBlobUrls()
    documentBlobUrls.value = {}
    documentPreviewErrors.value = {}
    const docs = normalizePhotosDocuments(props.demande).filter((d) => d?.id != null)
    documentPreviewLoading.value = Object.fromEntries(docs.map((d) => [d.id, true]))
    Promise.all(
      docs.map(async (doc) => {
        try {
          const { data } = await http.get(`/photos-documents/${doc.id}/fichier`, {
            responseType: 'blob',
            skipLoadingBar: true,
            headers: { Accept: '*/*' },
          })
          if (gen !== documentBlobLoadGen) return
          const mime = String(data?.type || '').toLowerCase()
          if (!mime.startsWith('image/')) {
            documentPreviewErrors.value = {
              ...documentPreviewErrors.value,
              [doc.id]: `Fichier non image retourné (${mime || 'type inconnu'}).`,
            }
            return
          }
          documentBlobUrls.value = { ...documentBlobUrls.value, [doc.id]: URL.createObjectURL(data) }
        } catch (e) {
          if (gen !== documentBlobLoadGen) return
          const st = e?.response?.status
          let msg = 'Aperçu indisponible.'
          if (st === 403) msg = 'Accès refusé à la photo (403).'
          else if (st === 404) msg = 'Photo introuvable (404).'
          documentPreviewErrors.value = { ...documentPreviewErrors.value, [doc.id]: msg }
        } finally {
          if (gen !== documentBlobLoadGen) return
          documentPreviewLoading.value = { ...documentPreviewLoading.value, [doc.id]: false }
        }
      }),
    )
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  documentBlobLoadGen++
  revokeDocumentBlobUrls()
})

async function loadRtcQuestionsIfNeeded() {
  rtcQuestionsLoading.value = true
  try {
    const { data } = await http.get('/questions', {
      params: { categorie: 'RTC', actif: 1 },
      skipLoadingBar: true,
    })
    rtcQuestions.value = Array.isArray(data)
      ? [...data].sort(
          (a, b) =>
            Number(a?.ordre ?? 0) - Number(b?.ordre ?? 0) || Number(a?.id ?? 0) - Number(b?.id ?? 0),
        )
      : []
    hydrateRtcAnswersFromIntervention()
  } catch (e) {
    rtcQuestions.value = []
    notify.error(e?.response?.data?.message || 'Impossible de charger les questions RTC.')
  } finally {
    rtcQuestionsLoading.value = false
  }
}

function hydrateRtcAnswersFromIntervention() {
  const iv = rtcTargetIntervention.value
  if (!rtcQuestions.value.length || !iv?.id) return
  const rows = Array.isArray(iv.reponses_questions) ? iv.reponses_questions : []
  for (const q of rtcQuestions.value) {
    const row = rows.find((r) => Number(r.question_id) === Number(q.id))
    const v = row?.reponse_ok_nok
    if (v === true || v === false) {
      rtcAnswers[q.id] = v
    } else {
      delete rtcAnswers[q.id]
    }
  }
}

function setRtcAnswer(qid, val) {
  if (val === true || val === false) {
    rtcAnswers[qid] = val
  }
}

function normalizeRtcQuestionText(q) {
  return String(q?.question_text || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/\p{M}/gu, '')
}

function rtcQuestionShowsPlaquetteChronoPhotos(q, qIdx) {
  const text = normalizeRtcQuestionText(q)
  if (text.includes('plaquette')) return false
  if (text.includes('plombage') && text.includes('tachygraphe')) return true
  return Number(qIdx) === 2
}

function rtcQuestionShowsPlaquetteInstallationPhotos(q, qIdx) {
  const text = normalizeRtcQuestionText(q)
  if (text.includes('plaquette') && text.includes('plombage')) return true
  if (text.includes('plaquette') && (text.includes('installation') || text.includes('controle'))) {
    return true
  }
  return Number(qIdx) === 3
}

function rtcQuestionCardClass(qid) {
  const v = rtcAnswers[qid]
  if (v === true) return 'rts-rtc-q-card--ok'
  if (v === false) return 'rts-rtc-q-card--nok'
  return 'rts-rtc-q-card--pending'
}

function rtcAnswerLabel(qid) {
  const v = rtcAnswers[qid]
  if (v === true) return 'Conforme'
  if (v === false) return 'Non conforme'
  return ''
}

function allRtcAnswersComplete() {
  if (!rtcQuestions.value.length) return true
  return rtcQuestions.value.every(
    (q) => rtcAnswers[q.id] === true || rtcAnswers[q.id] === false,
  )
}

async function persistRtcAnswersForStep() {
  if (!rtcQuestions.value.length) {
    return true
  }
  const iv = rtcTargetIntervention.value
  if (!iv?.id) {
    notify.error('Aucune intervention vérificateur (VAI / VP) pour associer les réponses RTC.')
    return false
  }
  if (!allRtcAnswersComplete()) {
    notify.error(
      'Répondez à toutes les questions RTC (Conforme / Non conforme) avant de valider ou refuser l’étape.',
    )
    return false
  }
  const payload = rtcQuestions.value.map((q) => ({
    question_id: q.id,
    reponse_ok_nok: rtcAnswers[q.id],
  }))
  try {
    const { data } = await http.put(`/interventions/${iv.id}`, { reponses_questions: payload })
    const body = data?.data ?? data
    if (body && typeof body === 'object') {
      emit('intervention-patch', body)
    }
    return true
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Enregistrement des réponses RTC impossible.')
    return false
  }
}

watch(detailsModalOpen, (open) => {
  if (open) {
    loadRtcQuestionsIfNeeded()
  }
})

watch(
  () => ({
    open: detailsModalOpen.value,
    step: detailsStep.value,
    ivId: rtcTargetIntervention.value?.id,
    qIds: rtcQuestions.value.map((q) => q.id).join(','),
  }),
  () => {
    if (!detailsModalOpen.value || currentStep.value?.id !== 'questions_rtc') return
    hydrateRtcAnswersFromIntervention()
  },
)

watch(
  () => props.demande?.interventions,
  () => {
    if (!detailsModalOpen.value || currentStep.value?.id !== 'questions_rtc') return
    hydrateRtcAnswersFromIntervention()
  },
  { deep: true },
)

function safe(v, fallback = '—') {
  if (v == null) return fallback
  const t = String(v).trim()
  return t !== '' ? t : fallback
}

function boolLabel(v) {
  if (v === true) return 'Oui'
  if (v === false) return 'Non'
  return '—'
}

function roleLabel(role) {
  const map = {
    installateur: 'Installateur',
    verificateur: 'Vérificateur',
    rts: 'RTC',
    sous_rts: 'S-RTC',
    admin: 'Admin',
    dv: 'ADV',
  }
  const k = String(role || '').toLowerCase()
  return map[k] || safe(role)
}

/** Libellé bloc audit selon le type d’intervention (_installation_ / VAI / VP). */
function interventionAuditTypeLabel(typeIntervention) {
  const t = String(typeIntervention || '').toLowerCase()
  if (t === 'installation') return 'Installation'
  if (t === 'vai') return 'Vérification (VAI)'
  if (t === 'vp') return 'Vérification (VP)'
  if (!t) return 'Intervention'
  return t.toUpperCase()
}

/** Ordre phase → date → heure début → id (Installation avant VAI pour le combo Installation+VAI). */
function sortInterventionsForAudit(list) {
  if (!Array.isArray(list)) return []
  return [...list].sort((a, b) => {
    const pa = Number(a?.phase ?? 0)
    const pb = Number(b?.phase ?? 0)
    if (pa !== pb) return pa - pb
    const da = a?.date_intervention ? String(a.date_intervention).slice(0, 10) : ''
    const db = b?.date_intervention ? String(b.date_intervention).slice(0, 10) : ''
    if (da !== db) return da.localeCompare(db)
    const ha = String(a?.heure_debut || '')
    const hb = String(b?.heure_debut || '')
    if (ha !== hb) return ha.localeCompare(hb)
    return Number(a?.id ?? 0) - Number(b?.id ?? 0)
  })
}

function normalizeBoolean(value) {
  if (value === true || value === false) return value
  const t = String(value ?? '').trim().toLowerCase()
  if (['1', 'true', 'oui', 'yes'].includes(t)) return true
  if (['0', 'false', 'non', 'no'].includes(t)) return false
  return null
}

function isConflictTargetRole(roleKey) {
  return String(roleKey || '').toLowerCase() === 'verificateur'
}

function conflictInterestMarks(value) {
  const v = normalizeBoolean(value)
  if (v === true) return '☒ OUI / ☐ NON'
  if (v === false) return '☐ OUI / ☒ NON'
  return '☐ OUI / ☐ NON'
}

function openConflictUnavailableDialog(block) {
  conflictUnavailableRoleLabel.value = roleLabel(block?.roleKey)
  conflictUnavailableDialogOpen.value = true
}

function prestationLabel(demande) {
  const codes = Array.isArray(demande?.prestation_codes) ? demande.prestation_codes : []
  if (codes.length) return codes.map((x) => String(x).toUpperCase()).join(' + ')
  return safe(demande?.demande_type?.code).toUpperCase()
}

function formatEquipements(codes) {
  const list = Array.isArray(codes) ? codes : []
  if (!list.length) return '—'
  return list
    .map((c) => String(c || '').trim())
    .filter(Boolean)
    .join(', ')
}

function addField(entries, label, value, formatter = safe) {
  const formatted = formatter(value)
  const str = String(formatted ?? '').trim()
  if (str === '' || str === '—' || /^[-—/\s]+$/.test(str) || str.toLowerCase() === 'null') return
  entries.push(`${label}: ${formatted}`)
}

function hasRealValue(v) {
  return v !== null && v !== undefined && String(v).trim() !== '' && String(v).toLowerCase() !== 'null'
}

function tupleOrDash(values) {
  return values.some((v) => hasRealValue(v)) ? values.map((v) => safe(v)).join('/') : '—'
}

function appendUsurePneusAuditLines(entries, cp = {}) {
  const raw = cp?.usure_pneus
  if (!raw || typeof raw !== 'object') return
  const g = Array.isArray(raw.g) ? raw.g : []
  const d = Array.isArray(raw.d) ? raw.d : []
  const sliceHas = (arr, start, len) => arr.slice(start, start + len).some((v) => hasRealValue(v))
  if (!sliceHas(g, 0, 8) && !sliceHas(d, 0, 8)) return
  entries.push(`Usure DAG avant (G1–G4): ${g.slice(0, 4).map((v) => safe(v, '—')).join(' / ')}`)
  entries.push(`Usure DAD avant (D1–D4): ${d.slice(0, 4).map((v) => safe(v, '—')).join(' / ')}`)
  entries.push(`Usure DAG arrière (G5–G8): ${g.slice(4, 8).map((v) => safe(v, '—')).join(' / ')}`)
  entries.push(`Usure DAD arrière (D5–D8): ${d.slice(4, 8).map((v) => safe(v, '—')).join(' / ')}`)
}

function hasSectionData(obj = {}) {
  return Object.values(obj || {}).some((v) => {
    if (Array.isArray(v)) return v.some((x) => hasRealValue(x))
    if (v && typeof v === 'object') return hasSectionData(v)
    return hasRealValue(v)
  })
}

/** Intervention avec au moins un jeu de données terrain (hors fiche vide / brouillon minimal). */
function hasMeaningfulInterventionData(iv = {}) {
  const topLevel = [
    iv?.heure_debut,
    iv?.heure_fin,
    iv?.temperature_controle,
    iv?.lieu_controle,
    iv?.observations_generales,
  ]
  if (topLevel.some((v) => hasRealValue(v))) return true
  if (hasSectionData(iv?.conditions_prealable || {})) return true
  if (hasSectionData(iv?.metadata_vai || {})) return true
  if (hasSectionData(iv?.controle_disque || {})) return true
  if (hasSectionData(iv?.essais_metrologique || {})) return true
  if (hasSectionData(iv?.test_1000m || {})) return true
  if ((Array.isArray(iv?.reponses_questions) ? iv.reponses_questions : []).length > 0) return true
  return false
}

function disqueEtapeTerrainComplete(cd) {
  if (!cd) return false
  return (
    hasRealValue(cd.kilometrage_avant) &&
    hasRealValue(cd.kilometrage_apres) &&
    hasRealValue(cd.distance_parcourue) &&
    hasRealValue(cd.horloge_valeur) &&
    (cd.horloge_conforme === true || cd.horloge_conforme === false) &&
    hasRealValue(cd.distance_valeur) &&
    (cd.distance_conforme === true || cd.distance_conforme === false)
  )
}

function testsActiviteRemplis(cd) {
  const tests = Array.isArray(cd?.tests_activite) ? cd.tests_activite : []
  if (!tests.length) return false
  return tests.every(
    (t) =>
      hasRealValue(t?.valeur_mesuree) &&
      hasRealValue(t?.ecart) &&
      (t?.conforme === true || t?.conforme === false),
  )
}

function essaisMetrologieInstallationOuVaiComplets(em) {
  if (!em) return false
  const wOk =
    hasRealValue(em.w1) &&
    hasRealValue(em.w2) &&
    hasRealValue(em.w3) &&
    hasRealValue(em.w_moyen) &&
    hasRealValue(em.k_ins ?? em.k_cor)
  const troisPoints =
    hasRealValue(em.l_ins_mm) && hasRealValue(em.l_cor_mm) && hasRealValue(em.l_moyen_mm)
  if (troisPoints) return wOk
  return wOk
}

function photosVehiculeForAudit(iv) {
  const photos = Array.isArray(iv?.photos_vehicule) ? iv.photos_vehicule : []
  return photos.filter(
    (p) => p && (hasRealValue(p.url) || hasRealValue(p.chemin_fichier) || p.id != null),
  )
}

function photosVehiculeCount(iv) {
  return photosVehiculeForAudit(iv).length
}

function installationInterventionAuditComplete(iv) {
  const cp = iv?.conditions_prealable || {}
  if (!hasRealValue(cp.marque_pneu) || !hasRealValue(cp.reference_pneu)) return false
  const meta = iv?.metadata_vai || {}
  if (meta.conflit_interet !== true && meta.conflit_interet !== false) return false

  const cd = iv?.controle_disque
  if (!disqueEtapeTerrainComplete(cd)) return false
  if (!testsActiviteRemplis(cd)) return false
  if (!essaisMetrologieInstallationOuVaiComplets(iv?.essais_metrologique)) return false
  const pl = iv?.plombages_controle
  if (!pl || (pl.plombage_tachygraphe !== true && pl.plombage_tachygraphe !== false)) return false
  return true
}

function conditionsPressionUsureComplete(cp) {
  const press = ['pression_ag', 'pression_ad', 'pression_arg', 'pression_ard']
  const usure = ['usure_ag', 'usure_ad', 'usure_arg', 'usure_ard']
  if (!press.every((k) => hasRealValue(cp[k]))) return false
  if (!usure.every((k) => hasRealValue(cp[k]))) return false
  return true
}

function vaiInterventionAuditComplete(iv) {
  const cp = iv?.conditions_prealable || {}
  if (!hasRealValue(cp.marque_pneu) || !hasRealValue(cp.reference_pneu)) return false
  if (!conditionsPressionUsureComplete(cp)) return false
  if (!hasRealValue(iv?.temperature_controle)) return false

  const meta = iv?.metadata_vai || {}
  if (meta.conflit_interet !== true && meta.conflit_interet !== false) return false
  if (meta.depose_echange_standard !== true && meta.depose_echange_standard !== false) return false
  if (meta.voltage !== '12V' && meta.voltage !== '24V') return false
  const eq = Array.isArray(meta.equipements_codes) ? meta.equipements_codes : []
  if (!eq.length) return false
  if (meta.inspection_sous_accreditation !== true && meta.inspection_sous_accreditation !== false) return false

  const em = iv?.essais_metrologique
  if (em?.compatible_etalonnage !== true && em?.compatible_etalonnage !== false) return false
  if (em?.compatible_etalonnage === false && !hasRealValue(em?.refus_incompatibilite)) return false

  const cd = iv?.controle_disque
  if (!disqueEtapeTerrainComplete(cd)) return false
  if (!testsActiviteRemplis(cd)) return false
  if (!essaisMetrologieInstallationOuVaiComplets(em)) return false

  const t1 = iv?.test_1000m || {}
  if (
    !hasRealValue(t1.vitesse_banc_kmh) ||
    !hasRealValue(t1.vitesse_chrono_kmh) ||
    !hasRealValue(t1.ecart_vitesse_kmh) ||
    !hasRealValue(t1.distance_banc_m) ||
    !hasRealValue(t1.distance_chrono_m) ||
    !hasRealValue(t1.ecart_distance_pct) ||
    (t1.conforme !== true && t1.conforme !== false)
  )
    return false

  const rq = Array.isArray(iv?.reponses_questions) ? iv.reponses_questions : []
  if (!rq.length) return false
  if (rq.some((r) => r?.reponse_ok_nok === null || r?.reponse_ok_nok === undefined)) return false

  const demandeCarnetCount = getDocumentPhotosByType(DOC_CARNET).length
  if (!vaiVerifierPhotosComplete(iv?.photos_vehicule, demandeCarnetCount)) return false
  return true
}

/** Intervention installateur (phase installation). */
function isInstallateurInterventionForAudit(iv) {
  return String(iv?.type_intervention || '').toLowerCase() === 'installation'
}

/** Intervention vérificateur (fiche VAI / VP) pour l’étape 4 RTC. */
function isVerifierInterventionForAudit(iv) {
  const type = String(iv?.type_intervention || '').toLowerCase()
  return type === 'vp' || type === 'vai'
}

/** Retient l’intervention la plus avancée (phase puis id) — évite les doublons à l’audit. */
function pickBestInterventionForAudit(list) {
  const items = Array.isArray(list) ? list : []
  if (!items.length) return null
  return items.reduce((best, iv) => {
    if (!best) return iv
    const pa = Number(best?.phase ?? 0)
    const pb = Number(iv?.phase ?? 0)
    if (pb !== pa) return pb > pa ? iv : best
    return Number(iv?.id ?? 0) > Number(best?.id ?? 0) ? iv : best
  }, null)
}

function hasMeaningfulInstallateurInterventionData(iv) {
  if (!iv) return false
  if (hasMeaningfulInterventionData(iv)) return true
  if (hasSectionData(iv?.plombages_controle || {})) return true
  if (photosVehiculeCount(iv) > 0) return true
  return hasRealValue(iv?.date_intervention)
}

/** Étape 4 : saisie installateur ou vérificateur (fiche en cours incluse). */
function interventionVisibleForRtsStep4ByRole(iv, roleKey) {
  if (!iv) return false
  if (roleKey === 'installateur') {
    return isInstallateurInterventionForAudit(iv) && hasMeaningfulInstallateurInterventionData(iv)
  }
  if (roleKey === 'verificateur') {
    return isVerifierInterventionForAudit(iv) && hasMeaningfulInterventionData(iv)
  }
  return false
}

/** @deprecated — préférer {@link interventionVisibleForRtsStep4ByRole} */
function interventionVisibleForRtsStep4(iv) {
  return interventionVisibleForRtsStep4ByRole(iv, 'verificateur')
}

/** Étape 6 : photos installateur — uniquement intervention « installation » (évite doublon avec VAI). */
function isInstallateurInterventionForPhotos(iv) {
  return String(iv?.type_intervention || '').toLowerCase() === 'installation'
}

/** Étape 6 : photos vérificateur — uniquement interventions « vai » ou « vp ». */
function isVerificateurInterventionForPhotos(iv) {
  const type = String(iv?.type_intervention || '').toLowerCase()
  return type === 'vai' || type === 'vp'
}

function interventionVisibleForRtsPhotosByRole(iv, roleKey) {
  if (!iv) return false
  if (photosVehiculeForAudit(iv).length === 0) return false
  if (roleKey === 'installateur') return isInstallateurInterventionForPhotos(iv)
  if (roleKey === 'verificateur') return isVerificateurInterventionForPhotos(iv)
  return false
}

/** Déduplique les photos (même id / url) si plusieurs interventions renvoient les mêmes fichiers. */
function dedupePhotosForAudit(photos) {
  const seen = new Set()
  return (Array.isArray(photos) ? photos : []).filter((p) => {
    const key = p?.id != null ? `id:${p.id}` : p?.url || p?.chemin_fichier || null
    if (!key) return true
    if (seen.has(key)) return false
    seen.add(key)
    return true
  })
}

function mapVerifierInterventionPhoto(photo, typePhoto, fallbackLabel) {
  const interventionId = photo?.intervention_id
  const baseLabel = photo?.description || `${fallbackLabel} #${photo?.id ?? ''}`
  return {
    id: photo?.id != null ? `intervention-${photo.id}` : `intervention-${photo?.chemin_fichier ?? 'photo'}`,
    intervention_id: interventionId ?? null,
    chemin_fichier: photo?.chemin_fichier || photo?.cheminFichier || '',
    url: photo?.url || null,
    loading: false,
    error: photo?.url ? '' : 'Aperçu indisponible',
    description: interventionId
      ? `${baseLabel} (vérificateur, intervention ${interventionId})`
      : `${baseLabel} (vérificateur)`,
    type_photo: typePhoto,
  }
}

function verifierInterventionPhotosByType(demande, typePhoto, fallbackLabel) {
  const interventions = Array.isArray(demande?.interventions) ? demande.interventions : []
  const verifierRows = interventions.filter((iv) => isVerificateurInterventionForPhotos(iv))
  const allPhotos = dedupePhotosForAudit(verifierRows.flatMap((iv) => photosVehiculeForAudit(iv)))

  return interventionPhotosByType(allPhotos, typePhoto).map((photo) =>
    mapVerifierInterventionPhoto(photo, typePhoto, fallbackLabel),
  )
}

function mapVerifierCarnetInterventionPhoto(photo) {
  return mapVerifierInterventionPhoto(photo, DOC_CARNET, 'Carnet métrologique')
}

function verifierInterventionCarnetPhotos(demande) {
  return verifierInterventionPhotosByType(demande, DOC_CARNET, 'Carnet métrologique')
}

function resolvePhotoAuditRoleConfigs(codes) {
  const isVpOnly = codes.includes('vp') && !codes.includes('installation') && !codes.includes('vai')
  const isInstallationVai = codes.includes('installation') && codes.includes('vai')

  if (isVpOnly) {
    return [
      {
        key: 'verificateur',
        title: 'Photos obligatoires — Vérificateur',
        subtitle: 'Prestation VP : véhicule et plombage manogénérateur (carnet — étape 3 ; plaquettes chrono et installation — étape 5).',
        icon: 'verified',
        emptyMessage: 'Aucune photo obligatoire enregistrée par le vérificateur pour cette demande.',
      },
    ]
  }
  if (isInstallationVai) {
    return [
      {
        key: 'verificateur',
        title: 'Photos obligatoires — Vérificateur',
        subtitle: 'Prestation Installation + VAI : 2 rubriques photos (carnet — étape 3 ; plaquettes — étape 5).',
        icon: 'verified',
        emptyMessage: 'Aucune photo obligatoire enregistrée par le vérificateur (VAI).',
      },
    ]
  }

  const configs = []
  if (codes.includes('vai') || codes.includes('vp')) {
    configs.push({
      key: 'verificateur',
      title: 'Photos obligatoires — Vérificateur',
      subtitle: codes.includes('vp')
        ? 'Véhicule et plombage manogénérateur (carnet — étape 3 ; plaquettes — étape 5).'
        : 'Véhicule et plombage manogénérateur (carnet — étape 3 ; plaquettes — étape 5).',
      icon: 'verified',
      emptyMessage: 'Aucune photo obligatoire enregistrée par le vérificateur.',
    })
  }
  if (!configs.length) {
    configs.push({
      key: 'verificateur',
      title: 'Photos obligatoires — Vérificateur',
      subtitle: 'Véhicule et plombage manogénérateur (carnet — étape 3 ; plaquettes — étape 5).',
      icon: 'verified',
      emptyMessage: 'Aucune photo obligatoire enregistrée par le vérificateur pour cette demande.',
    })
  }
  return configs
}

function photoTypeCountForVerifierAudit(allPhotos, sectionType, demandeCarnetCount = 0) {
  const count = interventionPhotosByType(allPhotos, sectionType).length
  if (sectionType === 'carnet_metrologique') {
    return count + Math.max(0, demandeCarnetCount)
  }
  return count
}

function buildVerifierPhotoTypeBlocks(interventions) {
  const filtered = sortInterventionsForAudit(interventions).filter((iv) =>
    isVerificateurInterventionForPhotos(iv),
  )
  const allPhotos = dedupePhotosForAudit(filtered.flatMap((iv) => photosVehiculeForAudit(iv)))

  return VAI_VERIFIER_PHOTO_SECTIONS_AUDIT_STEP6.map((sec) => {
    const interventionPhotos = dedupePhotosForAudit(
      allPhotos.filter((p) => String(p?.type_photo || '').toLowerCase() === sec.type),
    )
    const effectiveCount = interventionPhotosByType(allPhotos, sec.type).length
    return {
      key: `verificateur-photo-${sec.type}`,
      title: sec.title,
      photos: interventionPhotos,
      partial: effectiveCount < sec.min,
      partialLabel: `${effectiveCount}/${sec.min} photo(s)`,
      roleKey: 'verificateur',
    }
  })
}

function buildPhotoBlocksForRole(interventions, roleKey, prestationCodes = []) {
  const codes = Array.isArray(prestationCodes) ? prestationCodes : []

  if (roleKey === 'verificateur') {
    return buildVerifierPhotoTypeBlocks(interventions)
  }

  const isInstallationVai = codes.includes('installation') && codes.includes('vai')
  const filtered = sortInterventionsForAudit(interventions).filter((iv) =>
    interventionVisibleForRtsPhotosByRole(iv, roleKey),
  )

  /* Installation + VAI : une seule carte par section (pas une carte par intervention). */
  if (isInstallationVai) {
    const photos = dedupePhotosForAudit(filtered.flatMap((iv) => photosVehiculeForAudit(iv)))
    if (!photos.length) return []
    const title =
      roleKey === 'installateur'
        ? 'Intervention d’installation'
        : 'Intervention de vérification (VAI)'
    return [
      {
        key: `${roleKey}-photos-merged`,
        title,
        photos,
        partial: photos.length < 2,
        partialLabel: `${photos.length}/2 photo(s)`,
        roleKey,
      },
    ]
  }

  return filtered.map((iv, index) => {
    const photos = dedupePhotosForAudit(photosVehiculeForAudit(iv))
    return {
      key: `${roleKey}-intervention-photo-${iv?.id ?? `idx-${index}`}`,
      title: `Intervention #${index + 1} — ${interventionAuditTypeLabel(iv?.type_intervention)}`,
      photos,
      partial: photos.length < 2,
      partialLabel: `${photos.length}/2 photo(s)`,
      roleKey,
    }
  })
}

/** Audit RTC étape 5 photos : interventions terminées (installateur ou vérificateur). */
function interventionCompleteForRtsAudit(iv) {
  if (!iv || !hasRealValue(iv.date_intervention)) return false
  if (!hasMeaningfulInterventionData(iv)) return false
  const type = String(iv?.type_intervention || '').toLowerCase()
  if (type === 'installation') return installationInterventionAuditComplete(iv)
  if (type === 'vai' || type === 'vp') return vaiInterventionAuditComplete(iv)
  return true
}

function questionAnswerLine(answer) {
  const rep =
    answer?.reponse_ok_nok === true
      ? 'OK'
      : answer?.reponse_ok_nok === false
        ? 'NOK'
        : safe(answer?.reponse_valeur || answer?.reponse_texte)
  return `${safe(answer?.question_text, `Question #${answer?.question_id || '?'}`)} => ${rep} | Obs: ${safe(answer?.observation)}`
}

/** L pour L/Ld/Lg/Lm : si les métadonnées recopient Lm, reprendre la circonférence chronotachygraphe (réf. métier VP). */
const L_AUDIT_MIN_MM = 1000
const L_AUDIT_MAX_MM = 5000

function installationLmmForAuditLine(iv, demande) {
  const meta = iv?.metadata_vai || {}
  const essais = iv?.essais_metrologique || {}
  const lmNum =
    essais.l_moyen_mm != null && essais.l_moyen_mm !== '' ? Number(essais.l_moyen_mm) : Number.NaN

  const pickDistinctFromLm = (raw) => {
    if (raw == null || raw === '') return null
    const n = Number(raw)
    if (!Number.isFinite(n) || n <= L_AUDIT_MIN_MM || n >= L_AUDIT_MAX_MM) return null
    if (Number.isFinite(lmNum) && n === lmNum) return null
    return raw
  }

  let v = pickDistinctFromLm(meta.installation_l_mm)
  if (v != null) return v
  v = pickDistinctFromLm(meta.metrologie_l)
  if (v != null) return v

  const interventions = Array.isArray(demande?.interventions) ? demande.interventions : []
  for (const o of interventions) {
    v = pickDistinctFromLm(o?.metadata_vai?.installation_l_mm)
    if (v != null) return v
  }

  const ch = demande?.chronotachygraphe || {}
  v = pickDistinctFromLm(ch.circonference_installee)
  if (v != null) return v
  v = pickDistinctFromLm(ch.circonference_corrigee)
  if (v != null) return v

  return meta.installation_l_mm ?? meta.metrologie_l ?? null
}

function formatAuditLmm(v) {
  if (v == null || v === '') return safe(v, '-')
  const n = Number(v)
  if (Number.isFinite(n)) return n.toFixed(2)
  return safe(v, '-')
}

/** Distance parcourue (cycle disque) = km après − km avant — aligné rapport EN-VER-01 / fiche intervention. */
function distanceParcourueDisqueForAudit(disque) {
  if (!disque) return null
  const computed = computeDistanceValeurFromKilometrage(
    kilometrageNumeric(disque.kilometrage_avant),
    kilometrageNumeric(disque.kilometrage_apres),
  )
  if (computed != null) return computed
  if (hasRealValue(disque.distance_valeur)) return disque.distance_valeur
  return null
}

function appendInterventionHeaderEntries(entries, iv) {
  addField(entries, 'Date intervention', iv?.date_intervention, formatDateFr)
  addField(entries, 'Type', iv?.type_intervention, (v) => safe(v).toUpperCase())
  addField(entries, 'Technicien', iv?.technicien?.nom)
  addField(entries, 'Rôle', iv?.technicien?.role, roleLabel)
  addField(entries, 'Heure début', iv?.heure_debut)
  addField(entries, 'Heure fin', iv?.heure_fin)
  addField(entries, 'Température', iv?.temperature_controle, (v) => (hasRealValue(v) ? `${v} °C` : '—'))
  addField(entries, 'Lieu contrôle', iv?.lieu_controle)
  addField(entries, 'Observations générales', iv?.observations_generales)
}

function appendDisqueAndTestsActiviteEntries(entries, iv) {
  const disque = iv?.controle_disque || {}
  addField(entries, 'Kilométrage avant/après', tupleOrDash([disque.kilometrage_avant, disque.kilometrage_apres]).replace('/', ' / '))
  addField(entries, 'Distance parcourue', distanceParcourueDisqueForAudit(disque))
  addField(entries, 'Horloge valeur', disque?.horloge_valeur)
  addField(entries, 'Horloge conforme', disque?.horloge_conforme, boolLabel)
  addField(entries, 'Distance conforme', disque?.distance_conforme, boolLabel)
  ;(Array.isArray(disque?.tests_activite) ? disque.tests_activite : []).forEach((t, i) => {
    if ((t?.cible != null && t.cible !== '') || (t?.vitesse_label != null && t.vitesse_label !== '')) {
      const c = t?.vitesse_label != null && t.vitesse_label !== '' ? t.vitesse_label : t?.cible
      entries.push(
        `Test vitesse ${i + 1}: cible ${safe(c)} | mesurée ${safe(t?.valeur_mesuree)} | écart ${safe(t?.ecart)} | conforme ${boolLabel(t?.conforme)}`,
      )
      return
    }
    if (t?.valeur_mesuree != null || t?.ecart != null) {
      entries.push(
        `Test vitesse ${i + 1}: réf. ${safe(t?.vitesse)} | mesurée ${safe(t?.valeur_mesuree)} | écart ${safe(t?.ecart)} | conforme ${boolLabel(t?.conforme)}`,
      )
      return
    }
    entries.push(
      `Test activité ${i + 1} (ancien) : vitesse ${safe(t?.vitesse)} | durée ${safe(t?.duree)} | activité ${safe(t?.activite)} | conforme ${boolLabel(t?.conforme)}`,
    )
  })
}

function appendEssaisMetrologieEntries(entries, iv, demande) {
  const essais = iv?.essais_metrologique || {}
  const lGlobal = installationLmmForAuditLine(iv, demande)
  const ldVal = essais.l_ins_mm
  const lgVal = essais.l_cor_mm
  const hasLdLg = ldVal != null && ldVal !== '' && lgVal != null && lgVal !== ''
  const lmDisplay = hasLdLg ? essais.l_moyen_mm : null
  entries.push(
    `L/Ld/Lg/Lm : ${formatAuditLmm(lGlobal)} / ${safe(essais.l_ins_mm, '-')} / ${safe(essais.l_cor_mm, '-')} / ${safe(lmDisplay, '-')}`,
  )
  const typeIv = String(iv?.type_intervention || '').toLowerCase()
  if (typeIv === 'vp') {
    addField(entries, 'W', essais.w_moyen)
  } else {
    addField(entries, 'W1/W2/W3/W moyen', tupleOrDash([essais.w1, essais.w2, essais.w3, essais.w_moyen]).replaceAll('/', ' / '))
  }
  addField(entries, 'K', essais.k_ins ?? essais.k_cor, (v) => safe(v, '-'))
  addField(entries, 'Compatible étalonnage', essais?.compatible_etalonnage, boolLabel)
  addField(entries, 'Refus incompatibilité', essais?.refus_incompatibilite)
}

function appendInstallateurSpecificEntries(entries, iv) {
  const pl = iv?.plombages_controle || {}
  addField(entries, 'Plombage tachygraphe', pl.plombage_tachygraphe, boolLabel)
  addField(entries, 'Plombage capteur', pl.plombage_capteur, boolLabel)
  addField(entries, 'Plombage connexions', pl.plombage_connexions, boolLabel)
  addField(entries, 'Plaque installation présente', pl.plaque_installation_presente, boolLabel)
  addField(entries, 'Plaque installation plombée', pl.plaque_installation_plombee, boolLabel)
  addField(entries, 'Observations plombage', pl.observations)
}

function appendVerificateurSpecificEntries(entries, iv, demande) {
  const cp = iv?.conditions_prealable || {}
  addField(entries, 'Pression AG/AD/ARG/ARD', tupleOrDash([cp.pression_ag, cp.pression_ad, cp.pression_arg, cp.pression_ard]))
  appendUsurePneusAuditLines(entries, cp)
  addField(entries, 'Marque pneu', cp?.marque_pneu)
  addField(entries, 'Référence pneu', cp?.reference_pneu)

  const meta = iv?.metadata_vai || {}
  addField(entries, 'Observation conflit', meta?.conflit_observation)
  addField(entries, 'Dépose échange standard', meta?.depose_echange_standard, boolLabel)
  addField(entries, 'Matériels', meta?.equipements_codes, formatEquipements)
  addField(entries, 'Inspection sous accréditation', meta?.inspection_sous_accreditation, boolLabel)
  addField(entries, 'Écart horloge', meta?.horloge_ecart)
  addField(entries, 'Écart distance', meta?.distance_ecart)
  addField(entries, 'Écart horloge disque', meta?.controle_disque_horloge_ecart)
  addField(entries, 'Écart distance disque', meta?.controle_disque_distance_ecart)

  const t1000 = iv?.test_1000m || {}
  addField(entries, 'Test 1000m vitesse banc/chrono', `${safe(t1000.vitesse_banc_kmh)} / ${safe(t1000.vitesse_chrono_kmh)}`)
  addField(entries, 'Test 1000m écart vitesse', t1000?.ecart_vitesse_kmh)
  addField(entries, 'Test 1000m distance banc/chrono', `${safe(t1000.distance_banc_m)} / ${safe(t1000.distance_chrono_m)}`)
  addField(entries, 'Test 1000m écart distance %', t1000?.ecart_distance_pct)
  addField(entries, 'Test 1000m conforme', t1000?.conforme, boolLabel)

  ;(Array.isArray(iv?.reponses_questions) ? iv.reponses_questions : []).forEach((answer) => {
    entries.push(`Question: ${questionAnswerLine(answer)}`)
  })

  const photos = photosVehiculeForAudit(iv)
  const demandeCarnetCount = normalizePhotosDocuments(demande).filter(
    (doc) => docType(doc) === 'carnet_metrologique',
  ).length
  for (const sec of VAI_VERIFIER_PHOTO_SECTIONS) {
    const count = photoTypeCountForVerifierAudit(photos, sec.type, demandeCarnetCount)
    entries.push(`${sec.title}: ${count}/${sec.min} photo(s)`)
  }
}

function buildInterventionAuditBlock(iv, displayNum, demande, roleKey) {
  const entries = []
  appendInterventionHeaderEntries(entries, iv)
  if (roleKey === 'installateur') {
    appendDisqueAndTestsActiviteEntries(entries, iv)
    appendEssaisMetrologieEntries(entries, iv, demande)
    appendInstallateurSpecificEntries(entries, iv)
  } else {
    appendVerificateurSpecificEntries(entries, iv, demande)
    appendDisqueAndTestsActiviteEntries(entries, iv)
    appendEssaisMetrologieEntries(entries, iv, demande)
  }
  const meta = iv?.metadata_vai || {}
  const conflitInteret = normalizeBoolean(meta?.conflit_interet)
  return {
    key: `intervention-${iv?.id ?? `idx-${displayNum}`}`,
    title: `Intervention — ${interventionAuditTypeLabel(iv?.type_intervention)}`,
    entries: entries.length ? entries : ['Aucune donnée saisie.'],
    roleKey: String(iv?.technicien?.role || roleKey).toLowerCase(),
    conflitInteret,
    partial: !interventionCompleteForRtsAudit(iv),
  }
}

function buildRoleDetailBlocksForRole(interventions, roleKey, demande) {
  const filtered = sortInterventionsForAudit(interventions).filter((iv) =>
    interventionVisibleForRtsStep4ByRole(iv, roleKey),
  )
  /* Une seule carte par section (phase la plus haute) — aligné sur l’étape 6 photos. */
  const canonical = pickBestInterventionForAudit(filtered)
  if (!canonical) return []
  return [buildInterventionAuditBlock(canonical, 1, demande, roleKey)]
}

function resolveStep4RoleSectionConfigs(codes) {
  const isVpOnly = codes.includes('vp') && !codes.includes('installation') && !codes.includes('vai')
  const isInstallationVai = codes.includes('installation') && codes.includes('vai')

  if (isVpOnly) {
    return [
      {
        key: 'verificateur',
        title: 'Vérificateur',
        subtitle: 'Prestation VP : contrôle des saisies de la vérification périodique.',
        icon: 'verified',
        emptyMessage: 'Aucune intervention vérificateur (VP) enregistrée pour cette demande.',
      },
    ]
  }
  if (isInstallationVai) {
    return [
      {
        key: 'installateur',
        title: 'Installateur',
        subtitle: 'Prestation Installation + VAI : saisies de l’intervention d’installation.',
        icon: 'build',
        emptyMessage: 'Aucune intervention installateur enregistrée pour cette demande.',
      },
      {
        key: 'verificateur',
        title: 'Vérificateur',
        subtitle: 'Prestation Installation + VAI : saisies de l’intervention de vérification (VAI).',
        icon: 'verified',
        emptyMessage: 'Aucune intervention vérificateur (VAI) enregistrée pour cette demande.',
      },
    ]
  }
  if (codes.includes('vai') || codes.includes('vp')) {
    return [
      {
        key: 'verificateur',
        title: 'Vérificateur',
        subtitle: 'Contrôle des saisies terrain du vérificateur.',
        icon: 'verified',
        emptyMessage: 'Aucune intervention vérificateur enregistrée.',
      },
    ]
  }
  return [
    {
      key: 'installateur',
      title: 'Installateur',
      subtitle: 'Contrôle des saisies terrain de l’installateur.',
      icon: 'build',
      emptyMessage: 'Aucune intervention installateur enregistrée.',
    },
  ]
}

const step4AuditBannerText = computed(() => {
  const codes = getPrestationCodes(props.demande || {})
  if (codes.includes('installation') && codes.includes('vai')) {
    return 'Prestation Installation + VAI : validez les saisies de l’installateur puis du vérificateur avant de passer à l’étape suivante.'
  }
  if (codes.includes('vp') && !codes.includes('installation') && !codes.includes('vai')) {
    return 'Prestation VP : validez les saisies du vérificateur avant de passer à l’étape suivante.'
  }
  return null
})

const roleDetailSections = computed(() => {
  const demande = props.demande || {}
  const codes = getPrestationCodes(demande)
  const interventions = Array.isArray(demande.interventions) ? demande.interventions : []
  return resolveStep4RoleSectionConfigs(codes).map((cfg) => ({
    ...cfg,
    blocks: buildRoleDetailBlocksForRole(interventions, cfg.key, demande),
  }))
})

/** Liste à plat (compatibilité interne éventuelle). */
const roleDetailBlocks = computed(() => roleDetailSections.value.flatMap((s) => s.blocks))

const rolePhotoSections = computed(() => {
  const demande = props.demande || {}
  const codes = getPrestationCodes(demande)
  const interventions = Array.isArray(demande.interventions) ? demande.interventions : []
  return resolvePhotoAuditRoleConfigs(codes).map((cfg) => ({
    ...cfg,
    blocks: buildPhotoBlocksForRole(interventions, cfg.key, codes),
  }))
})

const photosAuditBannerText = computed(() => {
  const codes = getPrestationCodes(props.demande || {})
  if (codes.includes('installation') && codes.includes('vai')) {
    return 'Prestation Installation + VAI : contrôlez les 2 rubriques photos du vérificateur (carnet et plaquettes déjà aux étapes 3 et 5).'
  }
  if (codes.includes('vp') && !codes.includes('installation') && !codes.includes('vai')) {
    return 'Prestation VP : contrôlez les 2 rubriques photos déposées par le vérificateur (carnet et plaquettes déjà aux étapes 3 et 5).'
  }
  return ''
})

function sectionPhotoCount(section) {
  return (section?.blocks || []).reduce((sum, b) => sum + (b.photos?.length || 0), 0)
}

function normalizePhotosDocuments(demande) {
  const raw = demande?.photos_documents ?? demande?.photosDocuments
  return Array.isArray(raw) ? raw : []
}

function docType(doc) {
  return String(doc?.type_document ?? doc?.typeDocument ?? '').toLowerCase()
}

function docUrl(doc) {
  if (doc?.id != null && documentBlobUrls.value[doc.id]) {
    return documentBlobUrls.value[doc.id]
  }
  return null
}

function getDocumentPhotosByType(typeDocument) {
  return normalizePhotosDocuments(props.demande)
    .filter((doc) => docType(doc) === typeDocument)
    .map((doc, index) => ({
      id: doc?.id ?? `${typeDocument}-${index}`,
      chemin_fichier: doc?.chemin_fichier || doc?.cheminFichier || '',
      url: docUrl(doc),
      loading: doc?.id != null ? !!documentPreviewLoading.value[doc.id] : false,
      error: doc?.id != null ? documentPreviewErrors.value[doc.id] || '' : '',
      description: doc?.description || doc?.nom || doc?.name || '',
      type_document: doc?.type_document || doc?.typeDocument || '',
      type_photo: doc?.type_document || doc?.typeDocument || '',
    }))
    .sort((a, b) => Number(a.id || 0) - Number(b.id || 0))
}

const carteGrisePhotos = computed(() => getDocumentPhotosByType(DOC_CARTE_GRISE))

const carnetMetrologiquePhotos = computed(() =>
  dedupePhotosForAudit([
    ...getDocumentPhotosByType(DOC_CARNET),
    ...verifierInterventionCarnetPhotos(props.demande),
  ]),
)

const plaquetteChronoPhotos = computed(() =>
  verifierInterventionPhotosByType(
    props.demande,
    DOC_PLAQUETTE_CHRONO,
    'Plaquette signalétique de Chrono',
  ),
)

const plaquetteInstallationPhotos = computed(() =>
  verifierInterventionPhotosByType(
    props.demande,
    DOC_PLAQUETTE_INSTALLATION,
    'Plaquette (installation/contrôle)',
  ),
)

const demandeInstallationPrestation = computed(() => {
  const codes = props.demande?.prestation_codes
  if (!Array.isArray(codes)) return false
  return codes.some((c) => String(c).toLowerCase() === 'installation')
})

function getStepDetailLines(stepId) {
  const demande = props.demande || {}
  const meta = demande.wizard_metadata || {}
  const etude = meta.etude_faisabilite || {}
  const conditions = meta.conditions_contractuelles || {}

  if (stepId === 'creation') {
    const wc = meta.client && typeof meta.client === 'object' ? meta.client : {}
    const c = demande.client || {}
    const lines = [
      `N° demande (ODS): ${safe(demande.numero_demande)}`,
      `N° ordre de service: ${safe(demande.numero_ordre_service)}`,
      `Date demande: ${formatDateFr(demande.date_demande)}`,
      `Statut: ${safe(demande.statut)}`,
      `Créée par: ${safe(demande.created_by_user?.nom)}`,
      `Client (fiche): ${safe(c.nom)}`,
      `CIN / ICE: ${safe(c.cin || wc.cin)} / ${safe(c.ice || wc.ice)}`,
      `Téléphone: ${safe(c.telephone || wc.telephone)}`,
      `Email: ${safe(c.email || wc.email)}`,
      `Adresse: ${safe(c.adresse || wc.adresse)}`,
      `Contact: ${safe(c.contact_personne || wc.contact_personne || wc.personne_contact)}`,
      `Exigences client: ${safe(meta.exigences_client)}`,
      `Chauffeur: ${safe(demande.chauffeur_nom)} | CIN: ${safe(demande.chauffeur_cin)} | Tél: ${safe(demande.chauffeur_tel)}`,
    ]
    return lines
  }
  if (stepId === 'vehicule') {
    return [
      `Immatriculation: ${safe(demande.vehicule?.immatriculation)}`,
      `Marque: ${safe(demande.vehicule?.marque)}`,
      `Châssis: ${safe(demande.vehicule?.numero_chassis)}`,
      `Propriétaire: ${safe(demande.vehicule?.proprietaire)}`,
    ]
  }
  if (stepId === 'prestation') {
    return [
      `Prestation: ${prestationLabel(demande)}`,
      `Type demande: ${safe(demande.demande_type?.libelle || demande.demande_type?.code)}`,
      `Assignée à: ${safe(demande.assigned_user?.nom)} (${roleLabel(demande.assigned_user?.role)})`,
    ]
  }
  if (stepId === 'chronotachygraphe') {
    return [
      `Marque: ${safe(demande.chronotachygraphe?.marque || meta.chronotachygraphe?.marque)}`,
      `Type: ${safe(demande.chronotachygraphe?.type_modele || meta.chronotachygraphe?.type_modele || meta.chronotachygraphe?.type)}`,
      `N° série: ${safe(demande.chronotachygraphe?.numero_serie || meta.chronotachygraphe?.numero_serie)}`,
      `N° homologation: ${safe(demande.chronotachygraphe?.numero_homologation || meta.chronotachygraphe?.numero_homologation)}`,
    ]
  }
  if (stepId === 'etude_faisabilite') {
    return [
      `Ressources disponibles: ${boolLabel(etude.ressources_disponibles)}`,
      `File d’attente: ${boolLabel(etude.file_attente)}`,
      `Nombre clients en attente: ${safe(etude.file_attente_nombre)}`,
      `Mode paiement: ${safe(etude.mode_paiement)}`,
      `Modalités paiement: ${safe(etude.modalites_paiement)}`,
    ]
  }
  if (stepId === 'conditions') {
    return [
      `Procédure appliquée: ${safe(conditions.procedure_appliquee)}`,
      `Transmission rapport: ${boolLabel(conditions.transmission_rapport)}`,
      `Conflit d’intérêt: ${boolLabel(meta.conflit_interet)}`,
      `Validation accord: ${boolLabel(meta.validation_accord)}`,
      `Commentaire (création): ${safe(meta.commentaire_validation)}`,
      `Commentaire refus: ${safe(meta.refus_commentaire)}`,
    ]
  }
  if (stepId === 'photos_vehicule') {
    const lines = []
    for (const section of rolePhotoSections.value) {
      for (const block of section.blocks || []) {
        lines.push(`${block.title}: ${block.photos?.length || 0} photo(s)`)
      }
    }
    return lines.length ? lines : ['Photos obligatoires: aucune photo']
  }
  return ['Voir les blocs détaillés ci-dessous (saisie par rôle).']
}

function validationProofLabel(validation) {
  if (!validation) return ''
  const by = validation.utilisateur?.nom ? `Par ${validation.utilisateur.nom}` : 'Par utilisateur'
  const date = validation.date_validation ? ` le ${formatDateFr(validation.date_validation)}` : ''
  return `${by}${date}`
}

function stepReviewState(stepId) {
  const step = validationMap.value[stepId]
  if (!step?.validation) return null
  return step.decision === 'nok' ? 'nok' : 'ok'
}

function stepStatusLabel(stepId) {
  const state = stepReviewState(stepId)
  if (state === 'ok') return 'Étape revue et validée'
  if (state === 'nok') return 'Étape revue et marquée non validée'
  return 'Étape en attente de revue'
}

function openStepModal(stepId) {
  if (stepId) {
    detailsStep.value = stepIndexById.value[stepId] || 1
  } else {
    detailsStep.value = firstUnreviewedStepIndex.value + 1
  }
  detailsModalOpen.value = true
}

/** Ouvre l’audit à une étape donnée (1-based), sans recharger la page. */
function openAuditAtStep(stepOneBased = 1) {
  const n = Number(stepOneBased) || 1
  detailsStep.value = Math.min(Math.max(1, n), RTS_REVIEW_STEPS.length)
  detailsModalOpen.value = true
}

defineExpose({ openAuditAtStep })

async function reviewCurrentStep(decision) {
  const step = currentStep.value
  if (!props.demande?.id || !step?.id || !props.canValidate) return
  if (step.id === 'questions_rtc' && rtcQuestionsLoading.value) {
    notify.error('Les questions RTC sont encore en cours de chargement.')
    return
  }
  if (step.id === 'questions_rtc') {
    const persisted = await persistRtcAnswersForStep()
    if (!persisted) return
  }
  stepLoading.value = { ...stepLoading.value, [step.id]: decision }
  try {
    const { data: body } = await http.post(`/demandes/${props.demande.id}/validations`, {
      type_validation: getRtsStepValidationType(step.id, decision),
      commentaire:
        decision === 'nok'
          ? `Audit RTC / S-RTC - étape refusée: ${step.label}`
          : `Audit RTC / S-RTC - étape validée: ${step.label}`,
    })
    const created = body?.data ?? body
    if (created && typeof created === 'object') {
      emit('validations-patch', created)
    }
    const demandeStatut = body?.meta?.demande_statut
    if (demandeStatut) {
      emit('demande-statut-patch', { statut: demandeStatut })
    }
    if (demandeStatut === 'validee') {
      notify.success('Demande validée - audit RTC / S-RTC validé.')
    } else {
      notify.success(
        decision === 'nok'
          ? `${step.label} refusée.`
          : `${step.label} validée.`,
      )
    }
    if (detailsStep.value < RTS_REVIEW_STEPS.length) {
      detailsStep.value += 1
    }
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Revue étape impossible')
  } finally {
    stepLoading.value = { ...stepLoading.value, [step.id]: null }
  }
}
</script>

<style scoped lang="scss">
.rts-review-panel__hint {
  border: 1px solid var(--border);
  background: var(--bg-hover);
  color: var(--text-secondary);
}

.rts-review-panel__step-list {
  overflow: hidden;
}

.rts-review-panel__step-row {
  border-left: 4px solid transparent;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.rts-review-panel__step-row--pending {
  border-left-color: rgba(148, 163, 184, 0.85);
  background: rgba(148, 163, 184, 0.06);
}

.rts-review-panel__step-row--ok {
  border-left-color: rgba(34, 197, 94, 0.95);
  background: rgba(34, 197, 94, 0.08);
}

.rts-review-panel__step-row--nok {
  border-left-color: rgba(239, 68, 68, 0.95);
  background: rgba(239, 68, 68, 0.08);
}

.rts-conflict-row {
  padding: 8px 10px;
  border: 1px dashed var(--border);
  border-radius: 8px;
  background: rgba(245, 158, 11, 0.08);
}

.rts-audit-modal {
  background: var(--bg-secondary);
  color: var(--text-primary);
  border: 1px solid var(--border);
}

.rts-audit-modal__toolbar {
  background: var(--bg-hover);
  border-bottom: 1px solid var(--border);
}

.rts-audit-modal__title-wrap {
  padding-right: 8px;
}

.rts-audit-modal__subtitle {
  color: var(--text-secondary);
  opacity: 0.95;
}

.rts-audit-modal__progress {
  opacity: 0.95;
}

.rts-audit-modal__body {
  background: var(--bg-main);
}

.rts-audit-modal__footer {
  background: var(--bg-hover);
  border-top: 1px solid var(--border);
}

@media (max-width: 1023px) {
  .rts-audit-modal__footer {
    padding: 10px 12px;
    flex-wrap: wrap;
  }

  .rts-audit-modal__nav,
  .rts-audit-modal__review-actions {
    width: 100%;
    margin: 0 !important;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .rts-audit-modal__nav > *,
  .rts-audit-modal__review-actions > * {
    margin: 0 !important;
  }

  .rts-audit-modal__nav > .q-btn,
  .rts-audit-modal__review-btn {
    flex: 1 1 calc(50% - 4px);
    min-width: 0;
    min-height: 40px;
    padding-left: 6px;
    padding-right: 6px;
  }

  .rts-audit-modal__close-btn {
    flex: 1 1 100%;
    min-height: 40px;
  }

  .rts-audit-modal__nav > .q-btn + .q-btn,
  .rts-audit-modal__review-btn + .rts-audit-modal__review-btn,
  .rts-audit-modal__review-btn + .rts-audit-modal__close-btn {
    margin-left: 0 !important;
  }
}

.rts-audit-step-header {
  border-radius: 10px;
  border-left: 5px solid rgba(148, 163, 184, 0.85);
  background: var(--bg-secondary);
}

.rts-audit-step-header--pending {
  border-left-color: rgba(148, 163, 184, 0.95);
}

.rts-audit-step-header--ok {
  border-left-color: rgba(34, 197, 94, 0.95);
  box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.12);
}

.rts-photo-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 8px;
  width: 100%;
  max-width: 280px;
  overflow: hidden;
  height: auto;
  flex: 0 0 auto;
}

.rts-photo-card__meta {
  padding: 8px 8px 4px;
}

.rts-photo-card__actions {
  padding: 0 4px 0;
  min-height: 0;
}

.rts-photo-card :deep(.q-card__actions) {
  padding-bottom: 0;
  min-height: 0;
}

.rts-photo-card__actions .q-btn {
  min-height: 28px;
  padding: 0 6px;
}

.rts-photo-card__img {
  background: var(--bg-hover);
  cursor: zoom-in;
  height: 180px;
  max-height: 180px;
}

.rts-photo-card__img :deep(.q-img__container) {
  padding-bottom: 0 !important;
  height: 180px !important;
}

.rts-photo-card__error {
  min-height: 180px;
  color: var(--text-secondary);
  background: var(--bg-hover);
}

.rts-photo-block {
  box-sizing: border-box;
  width: 100%;
  height: auto;
  min-height: 0;
  flex: 0 0 auto;
  align-self: flex-start;
  margin-bottom: 0;
  padding: 12px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--bg-secondary);
  overflow: hidden;
}

.rts-photo-blocks {
  display: flex;
  flex-direction: column;
  gap: 12px;
  align-items: stretch;
  flex: 0 0 auto;
  width: 100%;
}

.rts-photo-block__head {
  margin-bottom: 8px;
}

.rts-photo-block:last-child {
  margin-bottom: 0;
}

.rts-photo-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 280px));
  gap: 16px;
  align-items: start;
  justify-content: start;
  margin-bottom: 0;
  padding-bottom: 0;
}

.rts-photo-grid__item {
  min-width: 0;
}

.rts-doc-photo-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 12px;
}

.rts-step-columns {
  display: grid;
  grid-template-columns: minmax(320px, 1fr) minmax(320px, 1fr);
  gap: 16px;
  align-items: start;
}

.rts-step-columns__text,
.rts-step-columns__photos {
  min-width: 0;
}

@media (max-width: 1000px) {
  .rts-step-columns {
    grid-template-columns: 1fr;
  }
}

.rts-audit-step-header--nok {
  border-left-color: rgba(239, 68, 68, 0.95);
  box-shadow: 0 0 0 1px rgba(239, 68, 68, 0.12);
}

.rts-audit-step-header__status {
  color: var(--text-secondary);
}

.rts-audit-step-header__ico {
  color: var(--text-secondary);
  flex-shrink: 0;
}

.rts-audit-step-header--ok .rts-audit-step-header__ico {
  color: #22c55e;
}

.rts-audit-step-header--nok .rts-audit-step-header__ico {
  color: #ef4444;
}

.rts-audit-step-header__badge {
  flex-shrink: 0;
  font-weight: 600;
}

/* —— Étape 5 : questionnaire conformité RTC —— */
.rts-rtc-questions {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.rts-rtc-questions__summary {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px 20px;
  padding: 14px 16px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--bg-secondary);
}

.rts-rtc-questions__summary-main {
  flex: 1 1 220px;
  min-width: 0;
}

.rts-rtc-questions__summary-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 1rem;
  font-weight: 600;
  color: var(--text-primary);
}

.rts-rtc-questions__summary-ico {
  color: var(--accent);
  flex-shrink: 0;
}

.rts-rtc-questions__summary-hint {
  margin: 6px 0 0;
  font-size: 0.8125rem;
  line-height: 1.45;
  color: var(--text-secondary);
}

.rts-rtc-questions__summary-stats {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
}

.rts-rtc-questions__stat {
  display: flex;
  align-items: baseline;
  gap: 4px;
}

.rts-rtc-questions__stat-value {
  font-size: 1.35rem;
  font-weight: 700;
  line-height: 1;
  color: var(--text-primary);
}

.rts-rtc-questions__stat-label {
  font-size: 0.8125rem;
  color: var(--text-secondary);
}

.rts-rtc-questions__complete-badge {
  font-weight: 600;
}

.rts-rtc-questions__progress {
  opacity: 0.95;
}

.rts-rtc-questions__list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.rts-rtc-q-card {
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--bg-secondary);
  padding: 14px 16px;
  transition:
    border-color 0.2s ease,
    box-shadow 0.2s ease,
    background-color 0.2s ease;
}

.rts-rtc-q-card--pending {
  border-left: 4px solid var(--status-neutral-border);
}

.rts-rtc-q-card--ok {
  border-left: 4px solid var(--status-success-border);
  box-shadow: 0 0 0 1px var(--status-success-soft);
}

.rts-rtc-q-card--nok {
  border-left: 4px solid var(--status-error-border);
  box-shadow: 0 0 0 1px var(--status-error-soft);
}

.rts-rtc-q-card__head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: 10px 12px;
  margin-bottom: 14px;
}

.rts-rtc-q-card__num {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 28px;
  height: 28px;
  padding: 0 8px;
  border-radius: 8px;
  font-size: 0.8125rem;
  font-weight: 700;
  color: var(--text-primary);
  background: var(--bg-hover);
  border: 1px solid var(--border);
  flex-shrink: 0;
}

.rts-rtc-q-card__text {
  flex: 1 1 200px;
  margin: 0;
  min-width: 0;
  font-size: 0.9375rem;
  line-height: 1.45;
  color: var(--text-primary);
}

.rts-rtc-q-card__status {
  flex-shrink: 0;
  font-weight: 600;
}

.rts-rtc-q-card__choices {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.rts-rtc-q-card__photos {
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px solid rgba(0, 0, 0, 0.08);
}

@media (max-width: 599px) {
  .rts-rtc-q-card__choices {
    grid-template-columns: 1fr;
  }
}

.rts-rtc-choice {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  min-height: 88px;
  padding: 12px 10px;
  border-radius: 10px;
  border: 2px solid var(--border);
  background: var(--bg-hover);
  color: var(--text-primary);
  cursor: pointer;
  font-family: inherit;
  text-align: center;
  transition:
    border-color 0.18s ease,
    background-color 0.18s ease,
    transform 0.12s ease,
    box-shadow 0.18s ease;
}

.rts-rtc-choice:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.rts-rtc-choice:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
}

.rts-rtc-choice__icon {
  opacity: 0.85;
}

.rts-rtc-choice__label {
  font-size: 0.9375rem;
  font-weight: 600;
}

.rts-rtc-choice__hint {
  font-size: 0.75rem;
  color: var(--text-secondary);
  line-height: 1.2;
}

.rts-rtc-choice--ok {
  border-color: var(--status-success-border);
}

.rts-rtc-choice--ok .rts-rtc-choice__icon {
  color: var(--status-success);
}

.rts-rtc-choice--ok.rts-rtc-choice--selected {
  background: var(--status-success-soft);
  border-color: var(--status-success);
  box-shadow: 0 0 0 1px var(--status-success-border);
}

.rts-rtc-choice--ok.rts-rtc-choice--selected .rts-rtc-choice__icon {
  opacity: 1;
}

.rts-rtc-choice--nok {
  border-color: var(--status-error-border);
}

.rts-rtc-choice--nok .rts-rtc-choice__icon {
  color: var(--status-error);
}

.rts-rtc-choice--nok.rts-rtc-choice--selected {
  background: var(--status-error-soft);
  border-color: var(--status-error);
  box-shadow: 0 0 0 1px var(--status-error-border);
}

.rts-rtc-choice--nok.rts-rtc-choice--selected .rts-rtc-choice__icon {
  opacity: 1;
}

.rts-rtc-choice--selected .rts-rtc-choice__label {
  font-weight: 700;
}

.body--dark .rts-rtc-choice:hover {
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.35);
}

/* —— Étape 4 : saisies par rôle —— */
.rts-step4-role-section {
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--bg-secondary);
  padding: 16px;
}

/* —— Étape 6 : photos véhicule par rôle —— */
.rts-photo-audit {
  display: flex;
  flex-direction: column;
  gap: 16px;
  flex: 0 0 auto;
  width: 100%;
}

.rts-photo-audit__banner {
  border-radius: 10px;
}

.rts-photo-audit__section {
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--bg-secondary);
  padding: 16px;
  flex: 0 0 auto;
  height: auto;
}

.rts-photo-audit__section-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: 12px 16px;
  margin-bottom: 16px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--border);
}

.rts-photo-audit__section-ico {
  color: var(--accent);
  flex-shrink: 0;
}

.rts-photo-audit__section-text {
  flex: 1 1 200px;
  min-width: 0;
}

.rts-photo-audit__section-title {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 600;
  color: var(--text-primary);
  line-height: 1.3;
}

.rts-photo-audit__section-sub {
  margin: 6px 0 0;
  font-size: 0.8125rem;
  line-height: 1.45;
  color: var(--text-secondary);
}

.rts-photo-audit__section-count {
  flex-shrink: 0;
  font-weight: 600;
}

.rts-photo-audit__empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 28px 16px;
  border-radius: 10px;
  border: 1px dashed var(--border);
  background: var(--bg-hover);
  color: var(--text-secondary);
  text-align: center;
  font-size: 0.875rem;
}

.rts-photo-audit__empty .q-icon {
  opacity: 0.65;
}
</style>
