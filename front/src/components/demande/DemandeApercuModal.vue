<template>
  <q-dialog
    :model-value="modelValue"
    persistent
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <q-card
      class="demande-apercu-card column no-wrap"
      :class="{ 'demande-apercu-card--rejetee': detail?.statut === 'rejetee' }"
      style="width: min(96vw, 960px); max-height: 92vh"
    >
      <q-toolbar class="demande-apercu-toolbar">
        <div class="demande-apercu-head">
        <div class="column q-py-sm demande-apercu-head__main">
          <div class="row items-center demande-apercu-title-row">
            <q-icon name="assignment" size="28px" color="primary" />
            <q-toolbar-title class="text-h5 text-weight-bold ellipsis demande-apercu-title">
              {{ formatDocumentNumeroAnneeCourte(detail?.numero_demande) || '…' }}
            </q-toolbar-title>
            <!-- Statut sur la MÊME ligne que le n° de demande -->
            <BadgeStatut
              v-if="detail"
              :statut="detail.statut"
              :label-override="isDemandeNonConforme(detail) ? 'Non Conforme' : ''"
              class="demande-apercu-statut"
            />
          </div>
          <div class="text-caption demande-apercu-sub q-mt-xs">
            <span class="text-weight-medium">N° ODS</span> : {{ demandeNumeroOrdreServiceAffiche(detail) }}
            <span class="q-mx-sm">·</span>
            <span class="text-weight-medium">N° Demande</span> : {{ demandeNumeroOdsAffiche(detail) }}
            <template v-if="certificatNumeroFormatted">
              <span class="q-mx-sm">·</span>
              <span class="text-weight-medium">N° Certificat</span> : {{ certificatNumeroFormatted }}
            </template>
          </div>
        </div>
        <div class="demande-apercu-head__actions">
          <q-btn
            v-if="showQuickOpenTraitementBtn"
            unelevated
            no-caps
            color="primary"
            text-color="white"
            icon="play_circle"
            :label="quickOpenTraitementLabel"
            class="demande-apercu-toolbar-action"
            :disable="!canOpenTraitementFromToolbar"
            @click="openTraitementFromToolbar"
          >
            <q-tooltip v-if="!canOpenTraitementFromToolbar">
              {{ traitementToolbarDisabledHint }}
            </q-tooltip>
          </q-btn>
          <q-btn flat round dense icon="close" aria-label="Fermer" class="demande-apercu-close" @click="close">
            <q-tooltip>Fermer</q-tooltip>
          </q-btn>
        </div>
        </div>
      </q-toolbar>

      <q-separator />

      <div
        v-if="isNonAffecteeDemande && canManageAssign"
        class="demande-apercu-affectation-banner"
      >
        <div class="row items-center no-wrap q-gutter-md q-pa-md">
          <q-avatar color="warning" text-color="white" size="36px">
            <q-icon name="person_add" size="18px" />
          </q-avatar>
          <div class="col">
            <div class="text-subtitle2 text-weight-bold">
              Affecter un technicien
            </div>
            <div class="text-body2" style="opacity: 0.7">
              Cette demande n'est pas encore affectée.
            </div>
          </div>
          <q-btn
            unelevated
            color="warning"
            text-color="white"
            icon="person_add"
            label="Affecter"
            no-caps
            class="demande-apercu-affectation-btn"
            @click="scrollToAssignSection"
          />
        </div>
      </div>

      <q-card-section class="col scroll q-pa-md demande-apercu-body">
        <div v-if="loading" class="flex flex-center q-py-xl">
          <q-spinner color="primary" size="40px" />
        </div>

        <template v-else-if="detail">
          <!-- Installateur (hors rejet) : récap + actions en cartes pour une lecture plus claire -->
          <template v-if="isInstallateur && detail.statut !== 'rejetee'">
            <div class="text-subtitle2 q-mb-sm row items-center q-gutter-sm">
              <q-icon name="summarize" color="primary" />
              Récapitulatif
            </div>
            <div class="demande-apercu-installer-kv rounded-borders q-mb-lg">
              <div class="demande-apercu-installer-kv__item">
                <span class="demande-apercu-installer-kv__label">N° ODS</span>
                <span class="demande-apercu-installer-kv__value">{{ demandeNumeroOrdreServiceAffiche(detail) }}</span>
              </div>
              <div class="demande-apercu-installer-kv__item">
                <span class="demande-apercu-installer-kv__label">N° Demande</span>
                <span class="demande-apercu-installer-kv__value">{{ demandeNumeroOdsAffiche(detail) }}</span>
              </div>
              <div class="demande-apercu-installer-kv__item">
                <span class="demande-apercu-installer-kv__label">Propriétaire</span>
                <span class="demande-apercu-installer-kv__value">{{ displayUpperText(detail.vehicule?.proprietaire) }}</span>
              </div>
              <div class="demande-apercu-installer-kv__item">
                <span class="demande-apercu-installer-kv__label">Véhicule</span>
                <span class="demande-apercu-installer-kv__value">{{ displayUpperText(detail.vehicule?.immatriculation) }}</span>
              </div>
              <div class="demande-apercu-installer-kv__item demande-apercu-installer-kv__item--wide">
                <span class="demande-apercu-installer-kv__label">Type de demande</span>
                <span class="demande-apercu-installer-kv__value">{{ demandePrestationLabel }}</span>
              </div>
            </div>

            <template v-if="showDemandeCorrectionsBanner || showDemandeCorrectionsOptional">
              <div class="text-caption demande-apercu-muted q-mb-sm text-weight-medium">Avant l’intervention</div>
            </template>

            <q-card
              v-if="showDemandeCorrectionsBanner"
              flat
              bordered
              class="demande-apercu-installer-card demande-apercu-installer-card--attention q-mb-md"
            >
              <q-card-section class="row no-wrap q-gutter-md q-pb-sm">
                <q-icon name="warning_amber" color="warning" size="28px" class="q-mt-xs" />
                <div class="col">
                  <div class="text-subtitle2 text-weight-medium demande-apercu-warning-title">
                    Données à compléter
                  </div>
                  <p class="text-body2 demande-apercu-muted q-mb-sm q-mt-xs">
                    Corrigez ces points avant de poursuivre le traitement sur site.
                  </p>
                  <ul class="q-pl-md q-my-none demande-apercu-issue-list">
                    <li v-for="iss in demandeDataIssues" :key="iss.id">{{ iss.label }}</li>
                  </ul>
                </div>
              </q-card-section>
              <q-separator />
              <q-card-actions align="stretch" class="q-pa-md column q-gutter-sm">
                <q-btn
                  unelevated
                  color="warning"
                  text-color="dark"
                  no-caps
                  dense
                  class="full-width demande-apercu-action-btn"
                  @click="correctionsOpen = true"
                >
                  <q-badge v-if="showDistanceParcourueIssue" color="negative" floating rounded />
                  <q-icon name="notifications_active" size="20px" left />
                  Corriger les informations
                </q-btn>
              </q-card-actions>
            </q-card>

            <q-card
              v-else-if="showDemandeCorrectionsOptional"
              flat
              bordered
              class="demande-apercu-installer-card q-mb-md"
            >
              <q-card-section class="q-pb-sm">
                <div class="text-subtitle2 text-weight-medium">Fiche demande</div>
                <p class="text-body2 demande-apercu-muted q-mb-none q-mt-xs">
                  Vous pouvez ajuster client, véhicule ou chronotachygraphe avant de commencer.
                </p>
              </q-card-section>
              <q-separator />
              <q-card-actions align="stretch" class="q-pa-md">
                <q-btn
                  outline
                  color="primary"
                  icon="edit"
                  label="Modifier les informations"
                  no-caps
                  dense
                  class="full-width demande-apercu-action-btn"
                  @click="correctionsOpen = true"
                />
              </q-card-actions>
            </q-card>
          </template>

          <template v-else>
            <q-card flat bordered class="demande-apercu-synthese-card q-mb-sm">
              <q-card-section class="q-py-sm q-px-md">
                <div class="row q-col-gutter-none">
                  <div class="col-6">
                    <div class="demande-apercu-synthese-item">
                      <q-icon name="directions_car" color="grey-6" size="14px" />
                      <div>
                        <div class="text-caption" style="opacity: 0.7; font-size: 0.7rem">Propriétaire</div>
                        <div class="text-weight-medium" style="font-size: 0.82rem">{{ displayUpperText(detail.vehicule?.proprietaire) }}</div>
                      </div>
                    </div>
                  </div>
                  <div class="col-6">
                    <div class="demande-apercu-synthese-item">
                      <q-icon name="person" color="grey-6" size="14px" />
                      <div>
                        <div class="text-caption" style="opacity: 0.7; font-size: 0.7rem">Chauffeur</div>
                        <div class="text-weight-medium" style="font-size: 0.82rem">{{ displayUpperText(detail.chauffeur_nom) }}</div>
                      </div>
                    </div>
                  </div>
                  <div class="col-6">
                    <div class="demande-apercu-synthese-item">
                      <q-icon name="confirmation_number" color="grey-6" size="14px" />
                      <div>
                        <div class="text-caption" style="opacity: 0.7; font-size: 0.7rem">Véhicule</div>
                        <div class="text-weight-medium" style="font-size: 0.82rem">{{ displayUpperText(detail.vehicule?.immatriculation) }}</div>
                      </div>
                    </div>
                  </div>
                  <div class="col-6">
                    <div class="demande-apercu-synthese-item">
                      <q-icon name="phone" color="grey-6" size="14px" />
                      <div>
                        <div class="text-caption" style="opacity: 0.7; font-size: 0.7rem">Téléphone</div>
                        <div class="text-weight-medium" style="font-size: 0.82rem">{{ displayUpperText(detail.chauffeur_tel) }}</div>
                      </div>
                    </div>
                  </div>
                </div>
              </q-card-section>
            </q-card>

            <q-card
              v-if="authStore.hasRole('admin')"
              flat
              bordered
              class="demande-apercu-type-card q-mb-md"
            >
              <q-card-section class="row items-center no-wrap q-gutter-md">
                <q-avatar color="secondary" text-color="white" size="40px">
                  <q-icon name="swap_horiz" size="20px" />
                </q-avatar>
                <div class="col">
                  <div class="text-caption" style="opacity: 0.7">Type de demande</div>
                  <div class="text-subtitle2 text-weight-bold">{{ demandePrestationLabel }}</div>
                </div>
                <q-btn
                  unelevated
                  color="secondary"
                  icon="swap_horiz"
                  label="Changer le type"
                  no-caps
                  class="demande-apercu-type-btn"
                  @click="openChangeTypeDialog"
                />
              </q-card-section>
            </q-card>

            <div v-else class="q-mb-md">
              <div class="text-caption demande-apercu-muted q-mb-xs">Type de demande</div>
              <div class="text-weight-bold">{{ demandePrestationLabel }}</div>
            </div>

            <q-card
              v-if="showDemandeCorrectionsBanner || showDemandeCorrectionsOptional"
              flat
              bordered
              class="demande-apercu-modify-card q-mb-md"
            >
              <q-card-section class="row items-center no-wrap q-gutter-md q-pb-sm">
                <q-avatar color="primary" text-color="white" size="40px">
                  <q-icon name="edit" size="20px" />
                </q-avatar>
                <div class="col">
                  <div class="text-subtitle2 text-weight-bold">
                    Modifier ou corriger la demande
                  </div>
                  <div class="text-body2" style="opacity: 0.7">
                    Vous pouvez modifier les informations de cette demande à tout moment.
                  </div>
                </div>
              </q-card-section>
              <q-separator />
              <q-card-actions align="stretch" class="q-pa-md">
                <q-btn
                  unelevated
                  color="primary"
                  icon="edit"
                  label="Modifier la demande"
                  no-caps
                  dense
                  class="full-width demande-apercu-modify-btn"
                  @click="correctionsOpen = true"
                />
              </q-card-actions>
            </q-card>
          </template>

          <q-separator class="q-my-md" />
          <DemandeChatPanel v-if="detail?.id && !isDemandeRefusClient(detail)" :demande-id="Number(detail.id)" />

          <div class="q-mt-lg" />

          <template v-if="authStore.hasRole(['installateur', 'verificateur']) && canShowFieldTechTraitement">
            <template v-if="isInstallateur">
              <div class="text-caption demande-apercu-muted q-mb-sm text-weight-medium q-mt-md">Actions</div>

              <q-card
                v-if="canDeclinerAffectation"
                flat
                bordered
                class="demande-apercu-installer-card demande-apercu-installer-card--release q-mb-md"
              >
                <q-card-section class="row no-wrap q-gutter-md q-pb-sm">
                  <q-icon name="assignment_return" color="warning" size="28px" class="q-mt-xs" />
                  <div class="col">
                    <div class="text-subtitle2 text-weight-medium">Renoncer à cette demande</div>
                    <p class="text-body2 demande-apercu-muted q-mb-none q-mt-xs">
                      La demande repasse en <strong>attente d’affectation</strong>. L’ADV ou l’administrateur est informé
                      pour réaffecter un autre installateur.
                    </p>
                  </div>
                </q-card-section>
                <q-separator />
                <q-card-actions align="stretch" class="q-pa-md">
                  <q-btn
                    outline
                    color="negative"
                    icon="logout"
                    label="Libérer la demande"
                    no-caps
                    dense
                    class="full-width demande-apercu-action-btn"
                    @click="declineDialogOpen = true"
                  />
                </q-card-actions>
              </q-card>

              <q-card flat bordered class="demande-apercu-installer-card demande-apercu-installer-card--work">
                <q-card-section class="q-pb-sm">
                  <div class="text-subtitle2 row items-center no-wrap q-gutter-sm">
                    <q-icon name="engineering" color="primary" />
                    Intervention sur site
                  </div>
                  <p class="text-body2 demande-apercu-muted q-mb-none q-mt-xs">
                    Saisissez les mesures et validez lorsque l’installation est terminée.
                  </p>
                </q-card-section>
                <q-separator />
                <q-card-section>
                  <template v-if="currentInstallationInterventionId">
                    <q-btn
                      color="primary"
                      unelevated
                      icon="play_circle"
                      label="Commencer le traitement"
                      no-caps
                      class="demande-apercu-action-btn full-width"
                      :disable="!canStartInstallateurTraitement"
                      @click="openInstallateurTraitementModal"
                    />
                    <div v-if="!canStartInstallateurTraitement" class="text-caption demande-apercu-muted q-mt-sm">
                      Complétez d'abord les informations demandées via « Corriger les informations ».
                    </div>
                  </template>
                  <q-banner v-else rounded class="demande-apercu-banner q-mb-none">
                    Espace réservé aux informations saisies lors du traitement sur le terrain (champs à ajouter
                    prochainement).
                  </q-banner>
                </q-card-section>
              </q-card>
            </template>
            <template v-else>
              <div class="text-caption demande-apercu-muted q-mb-sm text-weight-medium q-mt-md">Actions</div>

              <q-card flat bordered class="demande-apercu-installer-card demande-apercu-installer-card--work q-mb-md">
                <q-card-section class="q-pb-sm">
                  <div class="text-subtitle2 row items-center no-wrap q-gutter-sm">
                    <q-icon name="fact_check" color="primary" />
                    Vérification technique
                  </div>
                  <p class="text-body2 demande-apercu-muted q-mb-none q-mt-xs">
                    Saisissez les mesures de la vérification et validez lorsque le contrôle est terminé.
                  </p>
                </q-card-section>
                <q-separator />
                <q-card-section>
                  <template v-if="currentVerificationInterventionId">
                    <q-btn
                      color="primary"
                      unelevated
                      icon="play_circle"
                      label="Commencer la vérification"
                      no-caps
                      class="demande-apercu-action-btn full-width"
                      :disable="!canStartVerificateurTraitement"
                      @click="openVerificateurTraitementModal"
                    />
                    <div v-if="!canStartVerificateurTraitement" class="text-caption demande-apercu-muted q-mt-sm">
                      Complétez d'abord les informations demandées via « Corriger les informations ».
                    </div>
                  </template>
                  <q-banner v-else rounded class="demande-apercu-banner q-mb-none">
                    Espace réservé aux informations saisies lors de la vérification technique.
                  </q-banner>
                </q-card-section>
              </q-card>

              <q-banner
                v-if="canDeclinerAffectation"
                rounded
                class="demande-apercu-banner demande-apercu-banner--warning q-mb-md"
              >
                <template #avatar>
                  <q-icon name="assignment_return" color="warning" size="md" />
                </template>
                <div class="text-weight-medium">Renoncer au traitement</div>
                <div class="text-body2 q-mt-xs demande-apercu-muted">
                  La demande repasse en attente d’affectation. L’ADV / l’administrateur est signalé pour réaffecter un
                  autre {{ roleLabelDecline }}.
                </div>
                <template #action>
                  <q-btn
                    outline
                    color="negative"
                    label="Libérer la demande"
                    no-caps
                    dense
                    class="demande-apercu-action-btn"
                    @click="declineDialogOpen = true"
                  />
                </template>
              </q-banner>
            </template>
          </template>

          <template v-if="detail.statut === 'rejetee'">
            <q-separator class="q-mb-md" />
            <div ref="affectationSectionRef" class="text-subtitle2 q-mb-sm row items-center q-gutter-sm">
              <q-icon name="cancel" color="negative" />
              Motif de rejet
            </div>
            <q-banner rounded class="demande-apercu-banner demande-apercu-banner--rejet q-mb-lg">
              <div class="text-body2 demande-apercu-motif-rejet">{{ detail.motif_rejet || '—' }}</div>
              <div class="text-caption q-mt-sm demande-apercu-muted">
                Aucune suite de traitement (affectation, installation ou vérification) n’est appliquée sur cette demande.
              </div>
            </q-banner>
          </template>

          <template v-if="canManageAssign && detail.statut !== 'rejetee' && !autoAffectationMasquee">
            <q-separator class="q-mb-md" />
            <div id="assign-section" class="text-subtitle2 q-mb-sm row items-center q-gutter-sm">
              <q-icon name="person_add" color="primary" />
              Affectation
            </div>

            <q-banner
              v-if="canManagerCancelAssignment && !showRtsRouting"
              rounded
              class="demande-apercu-banner demande-apercu-banner--warning q-mb-md"
            >
              <template #avatar>
                <q-icon name="assignment_return" color="warning" size="md" />
              </template>
              <div class="text-weight-medium">Affectation en cours</div>
              <template #action>
                <q-btn
                  outline
                  color="negative"
                  icon="cancel"
                  label="Annuler l'affectation"
                  no-caps
                  dense
                  class="demande-apercu-action-btn"
                  :loading="managerUnassignSubmitting"
                  @click="managerUnassignDialogOpen = true"
                >
                  <q-tooltip>
                    Annule l'affectation actuelle et libere la demande pour choisir un autre intervenant.
                  </q-tooltip>
                </q-btn>
              </template>
            </q-banner>

            <template v-if="assignAllowed && nextRole">
              <p class="text-body2 demande-apercu-muted q-mb-sm">
                Sélectionnez un <strong>{{ nextRoleLabelFr(nextRole) }}</strong> pour continuer le workflow.
              </p>
              <q-select
                v-model="selectedUserId"
                :options="userOptions"
                option-value="id"
                option-label="nom"
                emit-value
                map-options
                outlined
                dense
                clearable
                label="Technicien"
                :loading="usersLoading"
                class="q-mb-md full-width"
              />
              <q-banner v-if="assignHint" rounded dense class="demande-apercu-banner q-mb-md">
                {{ assignHint }}
              </q-banner>
              <q-btn
                color="primary"
                unelevated
                label="Affecter"
                no-caps
                class="demande-apercu-action-btn"
                :disable="!selectedUserId || assignSubmitting"
                :loading="assignSubmitting"
                @click="submitAssign"
              />
            </template>
            <template v-else-if="showRtsReassign">
              <p class="text-body2 demande-apercu-muted q-mb-sm">
                Affectation RTC annulée : sélectionnez un <strong>RTC / S-RTC</strong>
                pour reprendre la validation, sans modifier l’état actuel de la demande.
              </p>
              <q-select
                v-model="selectedRtsUserId"
                :options="rtsOptions"
                option-value="id"
                option-label="nom"
                emit-value
                map-options
                outlined
                dense
                clearable
                label="RTC / S-RTC"
                :loading="rtsUsersLoading"
                class="q-mb-md full-width"
              />
              <q-btn
                color="primary"
                unelevated
                label="Réaffecter RTC / S-RTC"
                no-caps
                class="demande-apercu-action-btn"
                :disable="!selectedRtsUserId || assignSubmitting"
                :loading="assignSubmitting"
                @click="submitRtsReassign"
              />
            </template>
            <template v-else-if="showRtsRouting">
              <q-banner rounded class="demande-apercu-banner q-mb-md">
                <div class="text-body2">
                  Intervention terminee. Prochaine etape : soumettre la demande au RTC (fiche detail).
                </div>
                <div class="q-mt-sm">
                  <q-select
                    v-model="selectedRtsUserId"
                    :options="rtsOptions"
                    option-value="id"
                    option-label="nom"
                    emit-value
                    map-options
                    outlined
                    dense
                    clearable
                    label="RTC / S-RTC"
                    :loading="rtsUsersLoading"
                    class="q-mb-sm full-width"
                  />
                  <q-btn
                    color="primary"
                    unelevated
                    label="Envoyer au RTC / S-RTC"
                    no-caps
                    class="demande-apercu-action-btn"
                    :disable="!selectedRtsUserId || assignSubmitting"
                    :loading="assignSubmitting"
                    @click="submitRtsRouting"
                  />
                </div>
              </q-banner>
            </template>
            <q-banner v-else-if="detail?.statut === 'validee'" rounded class="demande-apercu-banner q-mb-md">
              <template #avatar>
                <q-icon name="task_alt" color="positive" />
              </template>
              <div class="text-body2">
                Demande terminée (validée par RTC). Aucune nouvelle affectation technicien n'est possible.
              </div>
            </q-banner>
            <q-banner v-else-if="assignAllowed && !nextRole" rounded class="demande-apercu-banner">
              Aucune affectation technicien requise à ce stade. Utilisez la fiche détail pour la suite (ex. envoi au RTC).
            </q-banner>
          </template>

          <template v-if="authStore.hasRole(['admin', 'dv']) && detail?.can_resend_signature">
            <q-separator class="q-mb-md" />
            <q-card flat bordered class="q-mb-md">
              <q-card-section class="row no-wrap q-gutter-md q-pb-sm">
                <q-icon name="assignment_return" color="primary" size="28px" class="q-mt-xs" />
                <div class="col">
                  <div class="text-subtitle2 text-weight-medium">Signature client manquante</div>
                  <p class="text-body2 demande-apercu-muted q-mb-none q-mt-xs">
                    La décision (acceptation/refus) est déjà enregistrée. Le client n'a pas signé.
                    Renvoyez la demande pour permettre au client d'apposer sa signature.
                  </p>
                </div>
              </q-card-section>
              <q-separator />
              <q-card-actions align="stretch" class="q-pa-md">
                <q-btn
                  unelevated
                  color="primary"
                  icon="assignment_return"
                  label="Renvoyer pour signature"
                  no-caps
                  dense
                  class="full-width demande-apercu-action-btn"
                  @click="confirmResetSignature"
                />
              </q-card-actions>
            </q-card>
          </template>
        </template>
      </q-card-section>

      <q-separator />
      <q-card-actions class="demande-apercu-actions q-pa-md">
        <div v-if="canViewOrdreService" class="demande-apercu-doc-actions">
          <div class="row items-center justify-between demande-apercu-doc-actions__head">
            <div class="text-caption text-uppercase demande-apercu-doc-actions__title">Documents</div>
          </div>
          <div class="demande-apercu-doc-grid">
            <q-btn
              outline
              dense
              no-caps
              color="primary"
              icon="description"
              label="Ordre de service"
              class="demande-apercu-doc-btn"
              :disable="!detail"
              @click="emitOpenOrdreService"
            />
            <q-btn
              v-if="detail && demandeSupportsRapportDemandeRejetee(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="assignment_late"
              label="Rapport rejet"
              class="demande-apercu-doc-btn"
              :disable="!detail || !demandeRapportDemandeRejeteeAccessible(detail)"
              @click="tryOpenRapportDemandeRejetee"
            />
            <q-btn
              v-if="detail && demandeSupportsRapportVerification(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="assignment"
              label="Rapport vérification"
              class="demande-apercu-doc-btn"
              :disable="!detail || !demandeRapportVerificationAccessible(detail) || isDemandeNonConforme(detail)"
              @click="tryOpenRapportVerification"
            />
            <q-btn
              v-if="detail && demandeSupportsFicheInstallation(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="build"
              label="Fiche installation"
              class="demande-apercu-doc-btn"
              :disable="!detail || !demandeFicheInstallationAccessible(detail)"
              @click="tryOpenFicheInstallation"
            />
            <q-btn
              v-if="detail && demandeSupportsFicheInterventionVai(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="fact_check"
              label="Fiche intervention VAI"
              class="demande-apercu-doc-btn"
              :disable="!detail || !demandeFicheInterventionVaiAccessible(detail)"
              @click="tryOpenFicheInterventionVai"
            />
            <q-btn
              v-if="detail && demandeSupportsFicheInterventionVp(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="fact_check"
              label="Fiche intervention VP"
              class="demande-apercu-doc-btn"
              :disable="!detail || !demandeFicheInterventionVpAccessible(detail)"
              @click="tryOpenFicheInterventionVp"
            />
            <q-btn
              v-if="detail && demandeSupportsPlaquetteInstallation(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="label"
              label="Plaquette installation"
              class="demande-apercu-doc-btn"
              :disable="!detail || isDemandeNonConforme(detail)"
              @click="tryOpenPlaquetteInstallation"
            />
            <q-btn
              v-if="detail && demandeInstallationPrestationSeule(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="verified"
              label="Certificat provisoire"
              class="demande-apercu-doc-btn"
              :disable="!detail || !demandeCertificatInstallationProvisoireAccessible(detail)"
              @click="tryOpenCertificatInstallationProvisoire"
            />
            <q-btn
              v-if="detail && demandeSupportsCertificatInstallation(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="badge"
              label="Certificat installation"
              class="demande-apercu-doc-btn"
              :disable="!detail || !demandeCertificatInstallationAccessible(detail)"
              @click="tryOpenCertificatInstallation"
            />
            <q-btn
              v-if="detail && demandeVpPrestationSeule(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="fact_check"
              label="Certificat VP"
              class="demande-apercu-doc-btn"
              :disable="!detail || !demandeCertificatVerificationPeriodiqueAccessible(detail)"
              @click="tryOpenCertificatVerificationPeriodique"
            />
            <q-btn
              v-if="detail && demandeVpPrestationSeule(detail)"
              outline
              dense
              no-caps
              color="primary"
              icon="qr_code_2"
              label="Plaquette contrôle"
              class="demande-apercu-doc-btn"
              :disable="!detail"
              @click="tryOpenPlaquetteControleVp"
            />
          </div>
        </div>
        <div class="demande-apercu-actions__footer row items-center q-gutter-sm">
          <q-space />
          <q-btn flat label="Fermer" color="grey-8" @click="close" />
        </div>
      </q-card-actions>
    </q-card>
  </q-dialog>

  <q-dialog v-model="certProvUploadDialogOpen" persistent>
    <q-card style="min-width: 360px; max-width: 520px">
      <q-card-section class="text-h6">Image obligatoire (administrateur / ADV)</q-card-section>
      <q-card-section class="q-pt-none text-body2 text-grey-8">
        Pour ouvrir le certificat provisoire, une photo du véhicule doit être enregistrée sur l'intervention d'installation
        <strong>par un administrateur ou un ADV</strong>. Les photos déposées par un installateur ou un vérificateur ne
        servent pas de clé pour ce document.
      </q-card-section>
      <q-card-section v-if="canUploadCertProvKeyPhoto">
        <q-file
          v-model="certProvUploadFile"
          outlined
          dense
          accept="image/*"
          label="Image véhicule"
          clearable
        />
      </q-card-section>
      <q-card-section v-else class="q-pt-none text-body2 text-grey-8">
        Connectez-vous avec un compte administrateur ou ADV pour téléverser cette image, ou demandez-le à votre
        responsable.
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat label="Annuler" @click="certProvUploadDialogOpen = false" />
        <q-btn
          v-if="canUploadCertProvKeyPhoto"
          color="primary"
          label="Uploader et ouvrir"
          :loading="certProvUploadSubmitting"
          @click="submitCertProvImageUpload"
        />
      </q-card-actions>
    </q-card>
  </q-dialog>

  <DemandeCorrectionsDialog
    v-if="correctionsOpen"
    v-model="correctionsOpen"
    :demande="detail"
    @saved="onCorrectionsSaved"
    @documents-changed="onCorrectionsDocumentsChanged"
    @intervention-saved="onInterventionSaved"
  />

  <DemandeDocumentPages
    v-if="detail"
    v-model:open="docPageOpen"
    :demande-id="detail?.id"
    :document-keys="documentPageKeys"
    :initial-key="docPageKey"
    :refresh-key="documentsRefreshKey"
  />

  <RapportVerificationDemandeModal
    v-if="canViewOrdreService && detail && demandeRapportVerificationAccessible(detail)"
    v-model="rapportOpen"
    :demande-id="detail?.id"
    :refresh-key="documentsRefreshKey"
  />

  <RapportDemandeRejeteeDemandeModal
    v-if="canViewOrdreService && detail && demandeRapportDemandeRejeteeAccessible(detail)"
    v-model="rapportRejetOpen"
    :demande-id="detail?.id"
    :refresh-key="documentsRefreshKey"
  />

  <FicheInstallationDemandeModal
    v-if="canViewOrdreService && detail && demandeFicheInstallationAccessible(detail)"
    v-model="ficheInstallOpen"
    :demande-id="detail?.id"
    :refresh-key="documentsRefreshKey"
  />

  <FicheInterventionVaiDemandeModal
    v-if="canViewOrdreService && detail && demandeFicheInterventionVaiAccessible(detail)"
    v-model="ficheInterventionVaiOpen"
    :demande-id="detail?.id"
    :refresh-key="documentsRefreshKey"
  />

  <FicheInterventionVpDemandeModal
    v-if="canViewOrdreService && detail && demandeFicheInterventionVpAccessible(detail)"
    v-model="ficheInterventionVpOpen"
    :demande-id="detail?.id"
    :refresh-key="documentsRefreshKey"
  />

  <CertificatInstallationProvisoireDemandeModal
    v-if="canViewOrdreService && detail && demandeCertificatInstallationProvisoireAccessible(detail)"
    v-model="certProvOpen"
    :demande-id="detail?.id"
  />

  <CertificatInstallationDemandeModal
    v-if="canViewOrdreService && detail && demandeCertificatInstallationAccessible(detail)"
    v-model="certDefOpen"
    :demande-id="detail?.id"
  />

  <CertificatVerificationPeriodiqueDemandeModal
    v-if="canViewOrdreService && detail && demandeCertificatVerificationPeriodiqueAccessible(detail)"
    v-model="cvpOpen"
    :demande-id="detail?.id"
  />

  <PlaquetteControleVpDemandeModal
    v-if="canViewOrdreService && detail && demandeVpPrestationSeule(detail)"
    v-model="plaquetteOpen"
    :demande-id="detail?.id"
    :refresh-key="documentsRefreshKey"
  />

  <PlaquetteInstallationDemandeModal
    v-if="canViewOrdreService && detail && demandeSupportsPlaquetteInstallation(detail)"
    v-model="plaquetteInstallOpen"
    :demande-id="detail?.id"
    :refresh-key="documentsRefreshKey"
  />

  <q-dialog v-model="declineDialogOpen" persistent>
    <q-card style="min-width: 320px; max-width: 480px">
      <q-card-section class="text-h6">Libérer la demande</q-card-section>
      <q-card-section class="q-pt-none text-body2 text-grey-8">
        Les saisies d’intervention en cours seront supprimées. Indiquez un motif si vous le souhaitez (visible par l’ADV).
      </q-card-section>
      <q-card-section>
        <q-input v-model="declineMotif" type="textarea" outlined dense label="Motif (optionnel)" autogrow />
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat label="Annuler" @click="declineDialogOpen = false" />
        <q-btn color="negative" label="Confirmer" :loading="declineSubmitting" @click="submitDeclineAffectation" />
      </q-card-actions>
    </q-card>
  </q-dialog>

  <q-dialog v-model="managerUnassignDialogOpen" persistent>
    <q-card style="min-width: 320px; max-width: 520px">
      <q-card-section class="text-h6">Annuler l'affectation</q-card-section>
      <q-card-section class="q-pt-none text-body2 text-grey-8">
        Cette action libère la demande et supprime les saisies d'intervention en cours pour permettre une nouvelle affectation.
      </q-card-section>
      <q-card-section>
        <q-input
          v-model="managerUnassignMotif"
          type="textarea"
          outlined
          dense
          label="Motif (optionnel)"
          autogrow
        />
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat label="Annuler" @click="managerUnassignDialogOpen = false" />
        <q-btn
          color="negative"
          label="Confirmer l'annulation"
          :loading="managerUnassignSubmitting"
          @click="submitManagerUnassign"
        />
      </q-card-actions>
    </q-card>
  </q-dialog>

  <q-dialog v-model="changeTypeDialogOpen" persistent>
    <q-card style="min-width: 360px; max-width: 480px">
      <q-card-section class="row items-center q-pb-none">
        <q-icon name="swap_horiz" size="24px" color="primary" class="q-mr-sm" />
        <div class="text-h6">Changer le type de demande</div>
      </q-card-section>
      <q-card-section class="q-pt-sm">
        <div class="text-body2 text-grey-8 q-mb-md">
          Type actuel : <strong>{{ demandePrestationLabel }}</strong>
        </div>
        <div class="text-body2 text-grey-8 q-mb-md">
          Sélectionnez le nouveau type :
        </div>
        <q-option-group
          v-model="changeTypeSelected"
          :options="changeTypeOptions"
          type="radio"
          color="primary"
          class="q-mb-sm"
        />
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat label="Annuler" @click="changeTypeDialogOpen = false" :disable="changeTypeSubmitting" />
        <q-btn
          color="primary"
          label="Confirmer"
          :loading="changeTypeSubmitting"
          :disable="!changeTypeSelected || String(changeTypeSelected) === String(currentTypeDemandeId ?? '')"
          @click="submitChangeType"
        />
      </q-card-actions>
    </q-card>
  </q-dialog>

  <q-dialog v-model="traitementModalOpen" persistent maximized transition-show="slide-up" transition-hide="slide-down">
    <q-card class="demande-traitement-card column no-wrap full-height">
      <q-toolbar class="bg-primary text-white no-print">
        <q-toolbar-title>
          {{ isInstallateur ? 'Traitement installateur' : 'Traitement vérificateur' }}
        </q-toolbar-title>
        <q-space />
        <q-btn flat round dense icon="close" @click="traitementModalOpen = false">
          <q-tooltip>Fermer</q-tooltip>
        </q-btn>
      </q-toolbar>
      <q-card-section class="col scroll q-pa-md">
        <InstallateurForm
          v-if="isInstallateur && currentInstallationInterventionId"
          :intervention-id="currentInstallationInterventionId"
          :activite-vitesse-kmh="installationActiviteVitesseKmh"
          :distance-parcourue-kmh="installationDistanceParcourueKm"
          :prestation-codes="detail?.prestation_codes || []"
          :show-close-button="false"
          @saved="onInterventionSaved"
          @finished="onInterventionFinished"
        />
        <VaiVerifierForm
          v-else-if="isVerificateur && currentVerificationInterventionId"
          :intervention-id="currentVerificationInterventionId"
          :demande-id="detail?.id"
          :photos-documents="detail?.photos_documents || []"
          :activite-vitesse-kmh="installationActiviteVitesseKmh"
          :distance-parcourue-kmh="installationDistanceParcourueKm"
          :kilometrage-avant-prefill-kmh="verificationKilometrageAvantFromInstallationKm"
          :tests-vitesse-plage-vp="isVpPrestationSeule"
          :prestation-codes="detail?.prestation_codes || []"
          :show-close-button="false"
          @saved="onInterventionSaved"
          @finished="onInterventionFinished"
          @documents-changed="onInterventionSaved"
        />
        <q-banner v-else rounded class="demande-apercu-banner demande-apercu-banner--warning">
          Le traitement n'est pas disponible pour cette demande.
        </q-banner>
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, computed, watch, nextTick, defineAsyncComponent } from 'vue'
import http from '../../api/http'
import { useAuthStore } from '../../stores/auth'
import { useDemandeStore } from '../../stores/demande'
import { useInterventionStore } from '../../stores/intervention'
import { useNotificationStore } from '../../stores/notification'
import {
  getCachedDemandeDetail,
  setCachedDemandeDetail,
} from '../../utils/demandeDetailCache'
// Chargé à la demande : l'aperçu s'ouvre plus vite (le dialogue n'est utile
// qu'au clic sur « Modifier la demande »).
const DemandeCorrectionsDialog = defineAsyncComponent(() => import('./DemandeCorrectionsDialog.vue'))
import RapportVerificationDemandeModal from './RapportVerificationDemandeModal.vue'
import RapportDemandeRejeteeDemandeModal from './RapportDemandeRejeteeDemandeModal.vue'
import FicheInstallationDemandeModal from './FicheInstallationDemandeModal.vue'
import FicheInterventionVaiDemandeModal from './FicheInterventionVaiDemandeModal.vue'
import FicheInterventionVpDemandeModal from './FicheInterventionVpDemandeModal.vue'
import CertificatInstallationProvisoireDemandeModal from './CertificatInstallationProvisoireDemandeModal.vue'
import CertificatInstallationDemandeModal from './CertificatInstallationDemandeModal.vue'
import CertificatVerificationPeriodiqueDemandeModal from './CertificatVerificationPeriodiqueDemandeModal.vue'
import PlaquetteControleVpDemandeModal from './PlaquetteControleVpDemandeModal.vue'
import PlaquetteInstallationDemandeModal from './PlaquetteInstallationDemandeModal.vue'
import DemandeDocumentPages from './DemandeDocumentPages.vue'
import BadgeStatut from '../ui/BadgeStatut.vue'
import InstallateurForm from '../intervention/InstallateurForm.vue'
import VaiVerifierForm from '../intervention/VaiVerifierForm.vue'
import {
  demandeSupportsRapportVerification,
  demandeRapportVerificationAccessible,
  demandeSupportsFicheInstallation,
  demandeFicheInstallationAccessible,
  demandeSupportsFicheInterventionVai,
  demandeFicheInterventionVaiAccessible,
  demandeSupportsFicheInterventionVp,
  demandeFicheInterventionVpAccessible,
  demandeInstallationPrestationSeule,
  demandeCertificatInstallationProvisoireAccessible,
  demandeHasCertificatProvisoireKeyPhoto,
  getCertificatProvisoireInstallationInterventionId,
  demandeSupportsCertificatInstallation,
  demandeCertificatInstallationAccessible,
  demandeVpPrestationSeule,
  demandeSupportsPlaquetteInstallation,
  demandeCertificatVerificationPeriodiqueAccessible,
  demandeSupportsRapportDemandeRejetee,
  demandeRapportDemandeRejeteeAccessible,
  roleLabelFr,
  isDemandeRefusClient,
  isDemandeNonConforme,
  isInstallationPlusVai,
  isNonAffectee,
  formatDemandePrestationLabel,
  displayUpperText,
  demandeNumeroOdsAffiche,
  demandeNumeroOrdreServiceAffiche,
} from '../../utils/demandeListDisplay'
import {
  getDemandeDataIssues,
  getFieldTechTraitementIssues,
  isBeforeTreatmentPhase,
  canUserEditDemandeFields,
} from '../../utils/demandeDataCompleteness'
import { parseDecimalInput } from '../../utils/decimalInput'
import { formatDocumentNumeroAnneeCourte } from '../../utils/documentNumeroDisplay'
import { formatCertificatNumeroAffichage } from '../../utils/certificatNumeroDisplay'
import { pickInterventionForFieldTech, pickInterventionRecordByType } from '../../utils/demandeInterventionResolve'
import { invalidateDemandeReportDataCacheByDemandeId } from '../../utils/demandeReportDataCache'
import { invalidateDemandePdfBlobCacheByDemandeId } from '../../utils/ordreServicePdfActions'
import {
  canAssignTechnicien,
  nextTechnicianRoleNeeded,
  assignSectionHint,
  nextRoleLabelFr,
  canDeclinerAffectationTechnicien,
  canAnnulerAffectationManager,
} from '../../utils/demandeAssignWorkflow'
import { test1000mEstConforme } from '../../utils/demandeListDisplay'

const DemandeChatPanel = defineAsyncComponent(() => import('./DemandeChatPanel.vue'))

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  demandeId: { type: [Number, String], default: null },
})

const emit = defineEmits(['update:modelValue', 'updated', 'open-ordre-service'])

const authStore = useAuthStore()
const demandeStore = useDemandeStore()
const interventionStore = useInterventionStore()
const notify = useNotificationStore()

const loading = ref(false)
const detail = ref(null)
const userOptions = ref([])
const rtsUserOptions = ref([])
const usersLoading = ref(false)
const rtsUsersLoading = ref(false)
const selectedUserId = ref(null)
const selectedRtsUserId = ref(null)
const assignSubmitting = ref(false)
const correctionsOpen = ref(false)
// La vue pages est toujours utilisée pour ouvrir les documents.
const docPagesMode = ref(true)
const docPageOpen = ref(false)
const docPageKey = ref(null)
const rapportOpen = ref(false)
const rapportRejetOpen = ref(false)
const ficheInstallOpen = ref(false)
const ficheInterventionVaiOpen = ref(false)
const ficheInterventionVpOpen = ref(false)
const certProvOpen = ref(false)
const certProvUploadDialogOpen = ref(false)
const certProvUploadFile = ref(null)
const certProvUploadSubmitting = ref(false)
const certDefOpen = ref(false)
const cvpOpen = ref(false)
const plaquetteOpen = ref(false)
const plaquetteInstallOpen = ref(false)
const documentsRefreshKey = ref(0)
const affectationSectionRef = ref(null)
const declineDialogOpen = ref(false)
const declineMotif = ref('')
const declineSubmitting = ref(false)
const managerUnassignDialogOpen = ref(false)
const managerUnassignMotif = ref('')
const managerUnassignSubmitting = ref(false)
const traitementModalOpen = ref(false)
const autoRoutingEnabled = ref(false)
const changeTypeDialogOpen = ref(false)
const changeTypeSelected = ref(null)
const changeTypeSubmitting = ref(false)

const canViewOrdreService = computed(() => !authStore.hasRole(['installateur', 'verificateur']))

/** Liste ordonnée des documents affichables en pages dans la modale (mode test). */
const documentPageKeys = computed(() => {
  const d = detail.value
  if (!d || !canViewOrdreService.value) return []
  const keys = []
  const add = (key, ok) => {
    if (ok) keys.push(key)
  }
  add('ordre-service', true)
  add('rapport-demande-rejetee', demandeSupportsRapportDemandeRejetee(d) && demandeRapportDemandeRejeteeAccessible(d))
  add('rapport-verification', demandeSupportsRapportVerification(d) && demandeRapportVerificationAccessible(d) && !isDemandeNonConforme(d))
  add('fiche-installation', demandeSupportsFicheInstallation(d) && demandeFicheInstallationAccessible(d))
  add('fiche-intervention-vai', demandeSupportsFicheInterventionVai(d) && demandeFicheInterventionVaiAccessible(d))
  add('fiche-intervention-vp', demandeSupportsFicheInterventionVp(d) && demandeFicheInterventionVpAccessible(d))
  add('plaquette-installation', demandeSupportsPlaquetteInstallation(d) && !isDemandeNonConforme(d) && test1000mEstConforme(d))
  add('certificat-installation-provisoire', demandeInstallationPrestationSeule(d) && demandeCertificatInstallationProvisoireAccessible(d))
  add('certificat-installation', demandeSupportsCertificatInstallation(d) && demandeCertificatInstallationAccessible(d))
  add('certificat-verification-periodique', demandeVpPrestationSeule(d) && demandeCertificatVerificationPeriodiqueAccessible(d))
  add('plaquette-controle-vp', demandeVpPrestationSeule(d))
  return keys
})

function openDocPage(key) {
  docPageKey.value = key
  docPageOpen.value = true
}

const canUploadCertProvKeyPhoto = computed(() => authStore.hasRole(['admin', 'dv']))
const isInstallateur = computed(() => authStore.hasRole('installateur'))
const isVerificateur = computed(() => authStore.hasRole('verificateur'))

const certificatNumeroFormatted = computed(() => {
  const raw = detail.value?.numero_certificat || detail.value?.numero_certificat_provisoire || null
  return formatCertificatNumeroAffichage(raw) || ''
})

const demandePrestationLabel = computed(() => formatDemandePrestationLabel(detail.value))

const currentTypeDemandeId = computed(() => detail.value?.demande_type?.id ?? null)

const demandeTypesAvailable = ref([])
function normalizeDemandeTypeCode(code) {
  const c = String(code ?? '').toLowerCase().trim()
  if (c === 'installation' || c === 'inst+vai' || c === 'installation+vai') return 'installation'
  if (c === 'vp') return 'vp'
  if (c === 'vai') return 'vai'
  return c
}

function demandeTypeDisplayLabel(t) {
  // Affichage demandé : colonne code de demande_types (fallback libelle/id)
  return t?.code || t?.libelle || String(t?.id ?? '')
}

const changeTypeOptions = computed(() => {
  const currentCode = normalizeDemandeTypeCode(detail.value?.demande_type?.code)
  const currentId = currentTypeDemandeId.value ?? detail.value?.type_demande_id ?? null
  const isValidee = detail.value?.statut === 'validee'
  const activeTypes = (demandeTypesAvailable.value || []).filter((t) => t.actif)

  // Garder le type actuel dans la liste même s'il est inactif (sinon impossible de le présélectionner)
  const currentRow = (demandeTypesAvailable.value || []).find((t) =>
    (currentId != null && String(t.id) === String(currentId)) ||
    (currentCode && normalizeDemandeTypeCode(t.code) === currentCode),
  )
  const types = (currentRow && !activeTypes.some((t) => String(t.id) === String(currentRow.id)))
    ? [currentRow, ...activeTypes]
    : activeTypes

  return types.map((t) => {
    const tCode = normalizeDemandeTypeCode(t.code)
    const disabled = currentCode === 'vp' && tCode === 'installation' && isValidee
    // Source: demande_types (actif=1) — affichage colonne code
    const label = demandeTypeDisplayLabel(t)
    return {
      label: disabled ? `${label} (demande déjà validée)` : label,
      value: t.id,
      code: t.code,
      disable: disabled,
    }
  })
})

async function loadDemandeTypesForChange() {
  try {
    const { data } = await http.get('/admin/demande-types')
    demandeTypesAvailable.value = Array.isArray(data) ? data : data?.data ?? []
  } catch {
    // Fallback: essayer la route publique
    try {
      const { data } = await http.get('/public/demande-types')
      demandeTypesAvailable.value = Array.isArray(data) ? data : data?.data ?? []
    } catch {
      // silence
    }
  }
}

async function openChangeTypeDialog() {
  await loadDemandeTypesForChange()
  const currentId = currentTypeDemandeId.value ?? detail.value?.type_demande_id ?? null
  const currentCode = normalizeDemandeTypeCode(detail.value?.demande_type?.code)
  const match =
    (demandeTypesAvailable.value || []).find((t) => currentId != null && String(t.id) === String(currentId)) ||
    (demandeTypesAvailable.value || []).find((t) => currentCode !== '' && normalizeDemandeTypeCode(t.code) === currentCode)
  // Utiliser exactement la valeur de l'option (même type) pour que q-option-group présélectionne
  changeTypeSelected.value = match ? match.id : (currentId ?? null)
  changeTypeDialogOpen.value = true
}

async function submitChangeType() {
  if (!changeTypeSelected.value || !detail.value?.id) return
  if (String(changeTypeSelected.value) === String(currentTypeDemandeId.value ?? '')) return

  changeTypeSubmitting.value = true
  try {
    await http.patch(`/demandes/${detail.value.id}/change-type`, {
      type_demande_id: changeTypeSelected.value,
    })
    notify.success('Type de demande modifié avec succès.')
    changeTypeDialogOpen.value = false
    await loadDetail()
    emit('updated')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur lors du changement de type.')
  } finally {
    changeTypeSubmitting.value = false
  }
}

/** V max choisie à la création (étape chronotachygraphe) — une seule ligne de test activité côté installateur */
const installationActiviteVitesseKmh = computed(() => {
  const v = detail.value?.chronotachygraphe?.v_max
  if (v === null || v === undefined || v === '') return null
  const n = Number(v)
  return Number.isFinite(n) ? n : null
})

/** VP seule : plage ±6 km/h sur les tests activité (vérificateur) ; VAI / autres inchangés (±4). */
const isVpPrestationSeule = computed(() => {
  const codes = detail.value?.prestation_codes
  if (!Array.isArray(codes) || codes.length !== 1) return false
  return String(codes[0]).toLowerCase().trim() === 'vp'
})

/** Kilométrage parcouru (km) saisi sur la demande — reprise fiche installateur (wizard_metadata). */
const installationDistanceParcourueKm = computed(() => {
  const n = parseDecimalInput(detail.value?.wizard_metadata?.distance_parcourue)
  return n !== null && n >= 0 ? n : null
})

const installationInterventionForVerifierBaseline = computed(() => {
  const interventions = Array.isArray(detail.value?.interventions) ? detail.value.interventions : []
  return pickInterventionRecordByType(
    interventions,
    (i) => i?.type_intervention === 'installation',
  )
})

const verificationKilometrageAvantFromInstallationKm = computed(() => {
  if (!isInstallationPlusVaiDemande.value) return null
  const n = parseDecimalInput(installationInterventionForVerifierBaseline.value?.controle_disque?.kilometrage_apres)
  return n !== null && n >= 0 ? n : null
})

const isFieldTechViewer = computed(() =>
  authStore.hasRole(['installateur', 'verificateur']),
)

const demandeDataIssues = computed(() =>
  getDemandeDataIssues(detail.value, {
    requireKilometrageParcouru: isFieldTechViewer.value,
    fieldTech: isFieldTechViewer.value,
  }),
)

const isInstallationPlusVaiDemande = computed(() => isInstallationPlusVai(detail.value))

const fieldTechTraitementIssues = computed(() =>
  getFieldTechTraitementIssues(detail.value, {
    verificateurInstallationVai: isVerificateur.value && isInstallationPlusVaiDemande.value,
  }),
)

const showDistanceParcourueIssue = computed(() =>
  demandeDataIssues.value.some((i) => i.id === 'distance_parcourue'),
)

const canEditDemandeFields = computed(() => canUserEditDemandeFields(detail.value, authStore))

const showDemandeCorrectionsBanner = computed(
  () => canEditDemandeFields.value && demandeDataIssues.value.length > 0,
)

const showDemandeCorrectionsOptional = computed(
  () => {
    if (!canEditDemandeFields.value || demandeDataIssues.value.length !== 0) return false
    /* Admin : peut corriger les informations (client / véhicule / chronotachygraphe) à n'importe
     * quel statut de la demande, y compris après validation RTC. La policy backend l'autorise
     * déjà ; on ne masque donc pas le bouton côté UI. */
    if (authStore.hasRole('admin')) return true
    if (isVerificateur.value) return true
    return isBeforeTreatmentPhase(detail.value)
  },
)

const isAdminCorrections = computed(() => authStore.hasRole('admin'))

const adminCorrectionsButtonLabel = computed(() =>
  isAdminCorrections.value ? 'Modifier la demande' : 'Modifier les informations de la demande',
)

const adminCorrectionsButtonTooltip = computed(() => {
  if (isAdminCorrections.value) {
    return 'Client, véhicule, chrono, données installateur et vérificateur'
  }
  return 'Client, véhicule, chronotachygraphe, chauffeur — avant de démarrer le traitement'
})

const canManageAssign = computed(() => authStore.hasRole(['admin', 'dv']))

const isNonAffecteeDemande = computed(() => isNonAffectee(detail.value))

/* Routage automatique actif : l'affectation passe automatiquement AVG/ADV → masquer la section pour admin/ADV. */
const autoAffectationMasquee = computed(() => canManageAssign.value && autoRoutingEnabled.value)

async function loadAutoRoutingSetting() {
  try {
    const { data } = await http.get('/app-settings/terrain')
    autoRoutingEnabled.value = data?.auto_routing_enabled === true
  } catch {
    autoRoutingEnabled.value = false
  }
}

const canDeclinerAffectation = computed(() =>
  canDeclinerAffectationTechnicien(detail.value, authStore.user),
)

const roleLabelDecline = computed(() =>
  roleLabelFr((authStore.user?.role ?? '').toLowerCase()) || 'technicien',
)

const assignAllowed = computed(() => canAssignTechnicien(detail.value))

const nextRole = computed(() => nextTechnicianRoleNeeded(detail.value))

const assignHint = computed(() => assignSectionHint(detail.value))
const showRtsRouting = computed(
  () => canManageAssign.value && detail.value?.statut === 'terminee_technicien' && !nextRole.value,
)
const reaffectRoleConstraint = computed(() => {
  const role = String(detail.value?.wizard_metadata?.reaffect_role_cible || '')
    .toLowerCase()
    .trim()
  return ['rts', 'sous_rts'].includes(role) ? role : null
})
const showRtsReassign = computed(
  () => canManageAssign.value
    && detail.value?.statut === 'en_attente_validation_rts'
    && (!!reaffectRoleConstraint.value || !(detail.value?.assigned_user?.id ?? detail.value?.assigned_to)),
)
const canManagerCancelAssignment = computed(() =>
  canAnnulerAffectationManager(detail.value, authStore.user),
)
const rtsOptions = computed(() => rtsUserOptions.value)
/** Installateur / vérificateur : kilométrage parcouru enregistré (re-saisie véhicule = dialogue corrections). */
const fieldTechDemandeReadyForTraitement = computed(() => fieldTechTraitementIssues.value.length === 0)

const hasFieldTechInterventionForTraitement = computed(
  () =>
    (isInstallateur.value && !!currentInstallationInterventionId.value)
    || (isVerificateur.value && !!currentVerificationInterventionId.value),
)

const canStartInstallateurTraitement = computed(
  () =>
    isInstallateur.value
    && !!currentInstallationInterventionId.value
    && fieldTechDemandeReadyForTraitement.value,
)
const canStartVerificateurTraitement = computed(
  () =>
    isVerificateur.value
    && !!currentVerificationInterventionId.value
    && fieldTechDemandeReadyForTraitement.value,
)
/**
 * Traitement terrain possible uniquement pendant la phase technique
 * (mêmes statuts que la vue « À traiter » du backend). Dès que la demande passe
 * en « Terminée technicien », « En attente validation RTC » ou qu'elle est
 * clôturée, les actions de traitement sont masquées (installateur et vérificateur).
 */
const FIELD_TECH_ACTIVE_STATUTS = ['brouillon', 'en_attente_affectation', 'en_cours']
const canShowFieldTechTraitement = computed(() =>
  FIELD_TECH_ACTIVE_STATUTS.includes(String(detail.value?.statut || '')),
)
const showQuickOpenTraitementBtn = computed(
  () => canShowFieldTechTraitement.value && (isInstallateur.value || isVerificateur.value),
)
const quickOpenTraitementLabel = computed(() =>
  isVerificateur.value ? 'Ouvrir la vérification' : 'Ouvrir traitement',
)
const canOpenTraitementFromToolbar = computed(
  () => canStartInstallateurTraitement.value || canStartVerificateurTraitement.value,
)

const traitementToolbarDisabledHint = computed(() => {
  if (canOpenTraitementFromToolbar.value) return ''
  if (!hasFieldTechInterventionForTraitement.value) {
    return 'Aucune intervention n’est disponible pour votre compte sur cette demande.'
  }
  const issues = fieldTechTraitementIssues.value
  if (issues.length > 0) return issues[0].label
  return 'Complétez les informations via « Corriger les informations ».'
})

/** Vérification terrain : VAI ou VP (même formulaire et API que la VAI). */
const currentVerificationInterventionId = computed(() => {
  if (!isVerificateur.value) return null
  const interventions = Array.isArray(detail.value?.interventions) ? detail.value.interventions : []
  return pickInterventionForFieldTech(
    interventions,
    (i) => i?.type_intervention === 'vai' || i?.type_intervention === 'vp',
    detail.value,
    authStore.user?.id,
  )
})

const currentInstallationInterventionId = computed(() => {
  if (!isInstallateur.value) return null
  const interventions = Array.isArray(detail.value?.interventions) ? detail.value.interventions : []
  return pickInterventionForFieldTech(
    interventions,
    (i) => i?.type_intervention === 'installation',
    detail.value,
    authStore.user?.id,
  )
})

function close() {
  emit('update:modelValue', false)
}

function scrollToAssignSection() {
  const el = document.getElementById('assign-section')
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

async function confirmResetSignature() {
  const id = detail.value?.id
  if (!id) return
  try {
    await http.post(`/demandes/${id}/signature-client/reset-signature-only`)
    notify.success('Demande renvoyée pour signature client.')
    await loadDetail()
    emit('updated')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur lors du renvoi pour signature.')
  }
}

function openInstallateurTraitementModal() {
  if (!canStartInstallateurTraitement.value) return
  traitementModalOpen.value = true
}

function openVerificateurTraitementModal() {
  if (!canStartVerificateurTraitement.value) return
  traitementModalOpen.value = true
}

function openTraitementFromToolbar() {
  if (!canOpenTraitementFromToolbar.value) return
  if (isInstallateur.value) {
    openInstallateurTraitementModal()
    return
  }
  if (isVerificateur.value) {
    openVerificateurTraitementModal()
  }
}

function tryOpenRapportVerification() {
  if (!detail.value || !demandeRapportVerificationAccessible(detail.value) || isDemandeNonConforme(detail.value)) return
  if (docPagesMode.value) {
    openDocPage('rapport-verification')
    return
  }
  rapportOpen.value = true
}

function tryOpenRapportDemandeRejetee() {
  if (!detail.value || !demandeRapportDemandeRejeteeAccessible(detail.value)) return
  if (docPagesMode.value) {
    openDocPage('rapport-demande-rejetee')
    return
  }
  rapportRejetOpen.value = true
}

function tryOpenFicheInstallation() {
  if (!detail.value || !demandeFicheInstallationAccessible(detail.value)) return
  if (docPagesMode.value) {
    openDocPage('fiche-installation')
    return
  }
  ficheInstallOpen.value = true
}

function tryOpenFicheInterventionVai() {
  if (!detail.value || !demandeFicheInterventionVaiAccessible(detail.value)) return
  if (docPagesMode.value) {
    openDocPage('fiche-intervention-vai')
    return
  }
  ficheInterventionVaiOpen.value = true
}

function tryOpenFicheInterventionVp() {
  if (!detail.value || !demandeFicheInterventionVpAccessible(detail.value)) return
  if (docPagesMode.value) {
    openDocPage('fiche-intervention-vp')
    return
  }
  ficheInterventionVpOpen.value = true
}

function tryOpenCertificatInstallationProvisoire() {
  if (!detail.value || !demandeCertificatInstallationProvisoireAccessible(detail.value)) return
  if (!demandeHasCertificatProvisoireKeyPhoto(detail.value)) {
    if (!canUploadCertProvKeyPhoto.value) {
      notify.error(
        "Une photo du véhicule doit être téléversée sur l'intervention d'installation par un administrateur ou un ADV pour ouvrir le certificat provisoire.",
      )
      return
    }
    certProvUploadFile.value = null
    certProvUploadDialogOpen.value = true
    return
  }
  if (docPagesMode.value) {
    openDocPage('certificat-installation-provisoire')
  } else {
    certProvOpen.value = true
  }
}

function tryOpenCertificatInstallation() {
  if (!detail.value || !demandeCertificatInstallationAccessible(detail.value)) return
  if (docPagesMode.value) {
    openDocPage('certificat-installation')
    return
  }
  certDefOpen.value = true
}

function tryOpenCertificatVerificationPeriodique() {
  if (!detail.value || !demandeCertificatVerificationPeriodiqueAccessible(detail.value)) return
  if (docPagesMode.value) {
    openDocPage('certificat-verification-periodique')
    return
  }
  cvpOpen.value = true
}

function tryOpenPlaquetteControleVp() {
  if (!detail.value || !demandeVpPrestationSeule(detail.value)) return
  if (docPagesMode.value) {
    openDocPage('plaquette-controle-vp')
    return
  }
  plaquetteOpen.value = true
}

function tryOpenPlaquetteInstallation() {
  if (
    !detail.value
    || !demandeSupportsPlaquetteInstallation(detail.value)
    || isDemandeNonConforme(detail.value)
    || !test1000mEstConforme(detail.value)
  )
    return
  if (docPagesMode.value) {
    openDocPage('plaquette-installation')
    return
  }
  plaquetteInstallOpen.value = true
}


async function submitCertProvImageUpload() {
  if (certProvUploadSubmitting.value) return
  if (!canUploadCertProvKeyPhoto.value) {
    notify.error('Seuls les comptes administrateur ou ADV peuvent téléverser cette photo.')
    return
  }
  if (!certProvUploadFile.value) {
    notify.error("Sélectionnez une image avant de continuer.")
    return
  }
  const interventionId = getCertificatProvisoireInstallationInterventionId(detail.value)
  if (!interventionId) {
    notify.error("Impossible d'associer l'image: intervention d'installation introuvable.")
    return
  }

  certProvUploadSubmitting.value = true
  try {
    const fd = new FormData()
    fd.append('type_photo', 'vehicule')
    fd.append('description', `Photo obligatoire certificat provisoire - demande ${detail.value?.id}`)
    fd.append('file', certProvUploadFile.value)
    await interventionStore.uploadPhoto(interventionId, fd)
    certProvUploadDialogOpen.value = false
    certProvUploadFile.value = null
    await loadDetail()
    emit('updated')
    notify.success("Image uploadée avec succès.")
    if (docPagesMode.value) {
      openDocPage('certificat-installation-provisoire')
    } else {
      certProvOpen.value = true
    }
  } catch (e) {
    notify.error(e?.response?.data?.message || "Upload image impossible.")
  } finally {
    certProvUploadSubmitting.value = false
  }
}

async function loadDetail(options = {}) {
  const { keepPrevious = false } = options
  const id = props.demandeId
  if (id == null || id === '') {
    detail.value = null
    return
  }

  // 1) Donnée déjà connue : cache mémoire, store Pinia (current) ou ligne de la
  //    liste déjà chargée → l'en-tête s'affiche immédiatement, sans attendre l'API.
  const cached = getCachedDemandeDetail(id)
  const fromStore =
    !cached && demandeStore.current && String(demandeStore.current?.id) === String(id)
      ? demandeStore.current
      : null
  const fromList =
    !cached && !fromStore
      ? (demandeStore.list || []).find((r) => String(r?.id) === String(id)) || null
      : null
  const seed = cached || fromStore || fromList
  if (seed) {
    detail.value = seed
    if (seed.documents && typeof seed.documents === 'object') {
      demandeStore.setDemandeDocuments(id, seed.documents)
    }
  } else if (!keepPrevious) {
    detail.value = null
  }
  // Affiche immédiatement si une donnée est déjà disponible (pas d'attente).
  loading.value = !(seed || detail.value)

  try {
    const { data } = await http.get(`/demandes/${id}`)
    detail.value = data.data ?? data
    setCachedDemandeDetail(id, detail.value)
    if (detail.value?.documents && typeof detail.value.documents === 'object') {
      demandeStore.setDemandeDocuments(id, detail.value.documents)
    } else {
      demandeStore.clearDemandeDocuments(id)
    }
    if (demandeStore.current && String(demandeStore.current?.id) === String(id)) {
      demandeStore.current = detail.value
    }
  } catch (e) {
    if (seed) {
      notify.warning('Données partielles : actualisation impossible pour le moment.')
    } else {
      notify.error(e?.response?.data?.message || 'Impossible de charger la demande.')
      close()
    }
  } finally {
    loading.value = false
  }
}

async function loadUsersForRole(role) {
  if (!role) {
    userOptions.value = []
    return
  }
  usersLoading.value = true
  selectedUserId.value = null
  try {
    const { data } = await http.get('/utilisateurs', { params: { role, per_page: 100, active: 1 } })
    userOptions.value = data.data || []
  } catch {
    userOptions.value = []
  } finally {
    usersLoading.value = false
  }
}

async function loadRtsUsers() {
  rtsUsersLoading.value = true
  selectedRtsUserId.value = null
  try {
    // Affectation / réaffectation RTC : charger les deux rôles pour laisser l'ADV choisir.
    const [rtsRes, sRtsRes] = await Promise.all([
      http.get('/utilisateurs', { params: { role: 'rts', per_page: 100, active: 1 } }),
      http.get('/utilisateurs', { params: { role: 'sous_rts', per_page: 100, active: 1 } }),
    ])
    const rts = rtsRes.data?.data || []
    const sRts = sRtsRes.data?.data || []
    rtsUserOptions.value = [...rts, ...sRts]
  } catch {
    rtsUserOptions.value = []
  } finally {
    rtsUsersLoading.value = false
  }
}

watch(
  () => [props.modelValue, props.demandeId],
  ([open]) => {
    if (open && props.demandeId != null && props.demandeId !== '') {
      loadAutoRoutingSetting()
      loadDetail()
    } else if (!open) {
      detail.value = null
      selectedUserId.value = null
      userOptions.value = []
      selectedRtsUserId.value = null
      rtsUserOptions.value = []
      declineDialogOpen.value = false
      declineMotif.value = ''
      managerUnassignDialogOpen.value = false
      managerUnassignMotif.value = ''
      plaquetteOpen.value = false
      plaquetteInstallOpen.value = false
      cvpOpen.value = false
      rapportOpen.value = false
      rapportRejetOpen.value = false
      ficheInstallOpen.value = false
      ficheInterventionVaiOpen.value = false
      ficheInterventionVpOpen.value = false
      certProvOpen.value = false
      certProvUploadDialogOpen.value = false
      certProvUploadFile.value = null
      certProvUploadSubmitting.value = false
      certDefOpen.value = false
      traitementModalOpen.value = false
      docPageOpen.value = false
      docPageKey.value = null
    }
  },
  { immediate: true },
)

watch(
  () => [detail.value, props.modelValue],
  async () => {
    if (!props.modelValue || !detail.value) return
    const role = nextTechnicianRoleNeeded(detail.value)
    if (canManageAssign.value && canAssignTechnicien(detail.value) && role) {
      loadUsersForRole(role)
    } else {
      userOptions.value = []
      selectedUserId.value = null
    }

    if (showRtsRouting.value || showRtsReassign.value) {
      await loadRtsUsers()
      await nextTick()
      if (affectationSectionRef.value?.scrollIntoView) {
        affectationSectionRef.value.scrollIntoView({ behavior: 'smooth', block: 'start' })
      }
    } else {
      rtsUserOptions.value = []
      selectedRtsUserId.value = null
    }
  },
)

function emitOpenOrdreService() {
  if (detail.value?.id != null) {
    if (docPagesMode.value) {
      openDocPage('ordre-service')
      return
    }
    emit('open-ordre-service', detail.value.id)
  }
}

function invalidateDocumentsForDemande(id) {
  invalidateDemandeReportDataCacheByDemandeId(id)
  invalidateDemandePdfBlobCacheByDemandeId(id)
  demandeStore.clearDemandeDocuments(id)
  documentsRefreshKey.value += 1
}

async function onCorrectionsSaved(updatedDemande) {
  const id = detail.value?.id ?? props.demandeId
  invalidateDocumentsForDemande(id)
  if (updatedDemande && typeof updatedDemande === 'object') {
    detail.value = updatedDemande
  }
  await loadDetail({ keepPrevious: true })
  emit('updated')
}

async function onCorrectionsDocumentsChanged() {
  const id = detail.value?.id ?? props.demandeId
  invalidateDocumentsForDemande(id)
  await loadDetail()
  emit('updated')
}

async function onInterventionSaved() {
  const id = detail.value?.id ?? props.demandeId
  invalidateDocumentsForDemande(id)
  await loadDetail({ keepPrevious: true })
  emit('updated')
}

async function onInterventionFinished() {
  const id = detail.value?.id ?? props.demandeId
  invalidateDocumentsForDemande(id)
  await loadDetail()
  emit('updated')
  close()
}

async function submitAssign() {
  if (!detail.value?.id || !selectedUserId.value) return
  assignSubmitting.value = true
  try {
    await http.post(`/demandes/${detail.value.id}/assigner`, { assigned_to: selectedUserId.value })
    notify.success('Demande affectée')
    await loadDetail()
    emit('updated')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Affectation impossible.')
  } finally {
    assignSubmitting.value = false
  }
}

async function submitRtsRouting() {
  if (!detail.value?.id || !selectedRtsUserId.value) return
  assignSubmitting.value = true
  try {
    await http.post(`/demandes/${detail.value.id}/assigner`, { assigned_to: selectedRtsUserId.value })
    await http.post(`/demandes/${detail.value.id}/soumettre-rts`)
    notify.success('Demande envoyée au RTC / S-RTC')
    await loadDetail()
    emit('updated')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Envoi au RTC / S-RTC impossible.')
  } finally {
    assignSubmitting.value = false
  }
}

async function submitRtsReassign() {
  if (!detail.value?.id || !selectedRtsUserId.value) return
  assignSubmitting.value = true
  try {
    await http.post(`/demandes/${detail.value.id}/assigner`, { assigned_to: selectedRtsUserId.value })
    notify.success('Affectation RTC mise à jour')
    await loadDetail()
    emit('updated')
  } catch (e) {
    notify.error(e?.response?.data?.message || "Réaffectation RTC impossible.")
  } finally {
    assignSubmitting.value = false
  }
}

async function submitDeclineAffectation() {
  if (!detail.value?.id) return
  declineSubmitting.value = true
  try {
    const body = {}
    const m = String(declineMotif.value || '').trim()
    if (m) body.motif = m
    await http.post(`/demandes/${detail.value.id}/decliner-affectation`, body)
    notify.success('Demande libérée. L’ADV / l’administrateur peut réaffecter un autre technicien.')
    declineDialogOpen.value = false
    declineMotif.value = ''
    await loadDetail()
    emit('updated')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Action impossible.')
  } finally {
    declineSubmitting.value = false
  }
}

async function submitManagerUnassign() {
  if (!detail.value?.id) return
  managerUnassignSubmitting.value = true
  try {
    const body = {}
    const m = String(managerUnassignMotif.value || '').trim()
    if (m) body.motif = m
    await http.post(`/demandes/${detail.value.id}/annuler-affectation`, body)
    notify.success("Affectation annulée. Vous pouvez réaffecter un autre technicien.")
    managerUnassignDialogOpen.value = false
    managerUnassignMotif.value = ''
    await loadDetail()
    emit('updated')
  } catch (e) {
    notify.error(e?.response?.data?.message || "Impossible d'annuler l'affectation.")
  } finally {
    managerUnassignSubmitting.value = false
  }
}
</script>

<style scoped lang="scss">
.demande-apercu-card {
  background: var(--bg-secondary);
  color: var(--text-primary);
  border: 1px solid var(--border);
  border-radius: 12px;
}

.demande-apercu-card--rejetee {
  border-color: rgba(220, 38, 38, 0.45);
  box-shadow: inset 0 0 0 1px rgba(220, 38, 38, 0.12);
  background: linear-gradient(180deg, rgba(239, 68, 68, 0.1) 0%, var(--bg-secondary) 120px);
}

.demande-apercu-toolbar {
  background: var(--bg-hover);
  border-bottom: 1px solid var(--border);
}

.demande-apercu-head {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  grid-template-areas: 'main actions';
  align-items: center;
  gap: 12px;
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
}

.demande-apercu-head__main {
  grid-area: main;
  min-width: 0;
  overflow: hidden;
}

/* Titre + badge : le badge passe à la ligne si la place manque */
.demande-apercu-title-row {
  flex-wrap: wrap;
  gap: 8px;
  min-width: 0;
  width: 100%;
}

.demande-apercu-title-row .demande-apercu-title {
  flex: 1 1 auto;
  min-width: 0;
}

.demande-apercu-head__actions {
  grid-area: actions;
  display: flex;
  align-items: center;
  gap: 8px;
}

/* Action principale de l'en-tête : toujours lisible (libellé complet, icône, couleur) */
.demande-apercu-toolbar-action {
  border-radius: 999px;
  padding: 0 16px;
  min-height: 40px;
  font-weight: 600;
  letter-spacing: 0.01em;
  white-space: nowrap;
  box-shadow: 0 2px 8px rgba(25, 118, 210, 0.28);
}

.demande-apercu-toolbar-action :deep(.q-btn__content) {
  gap: 8px;
}

/* Écrans étroits : l'action passe sous le titre et prend toute la largeur */
@media (max-width: 700px) {
  .demande-apercu-head {
    grid-template-columns: minmax(0, 1fr) auto;
    grid-template-areas:
      'main close'
      'action action';
    align-items: start;
    row-gap: 8px;
  }

  .demande-apercu-head__actions {
    display: contents;
  }

  .demande-apercu-close {
    grid-area: close;
  }

  .demande-apercu-toolbar-action {
    grid-area: action;
    width: 100%;
    min-height: 44px;
    font-size: 0.95rem;
  }
}

.demande-apercu-title {
  color: var(--text-primary);
  font-size: 1.35rem;
  line-height: 1.3;
}

/* Badge de statut : collé au n° de demande, sur la même ligne */
.demande-apercu-statut {
  flex: 0 0 auto;
  margin-left: 4px;
}

.demande-apercu-sub {
  color: var(--text-secondary);
  font-size: 0.85rem;
  line-height: 1.4;
  /* Référence des documents sur UNE seule ligne (tronquée si la modale est étroite) */
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  min-width: 0;
  max-width: 100%;
}

.demande-apercu-body {
  background: var(--bg-secondary);
}

.demande-apercu-muted {
  color: var(--text-secondary);
}

.demande-apercu-banner {
  background: var(--bg-main);
  color: var(--text-secondary);
  border: 1px solid var(--border);
}

.demande-apercu-banner--warning {
  border-color: rgba(245, 124, 0, 0.45);
  background: rgba(245, 124, 0, 0.08);
}

.demande-apercu-banner--rejet {
  border-color: rgba(220, 38, 38, 0.45);
  background: rgba(239, 68, 68, 0.1);
  color: var(--text-primary);
}

.demande-apercu-motif-rejet {
  white-space: pre-wrap;
  word-break: break-word;
  line-height: 1.45;
  color: var(--text-primary);
}

.demande-apercu-warning-title {
  color: var(--text-primary);
}

.demande-apercu-issue-list {
  color: var(--text-secondary);
  margin-bottom: 0;
}

.demande-apercu-actions {
  background: var(--bg-hover);
  border-top: 1px solid var(--border);
}

.demande-apercu-doc-actions {
  width: 100%;
}

.demande-apercu-doc-actions__head {
  margin-bottom: 8px;
}

.demande-apercu-doc-actions__title {
  color: var(--text-secondary);
  letter-spacing: 0.04em;
  margin-bottom: 8px;
}

.demande-apercu-doc-actions__head .demande-apercu-doc-actions__title {
  margin-bottom: 0;
}

.demande-apercu-doc-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
  gap: 8px;
}

.demande-apercu-doc-btn {
  justify-content: flex-start;
  min-height: 34px;
}

.demande-apercu-actions__footer {
  width: 100%;
  display: flex;
  justify-content: flex-end;
  margin-top: 10px;
}

.demande-apercu-action-btn {
  border-radius: 8px;
}

@media (max-width: 720px) {
  .demande-apercu-body .demande-apercu-action-btn {
    width: 100%;
    justify-content: flex-start;
  }
}

:deep(.q-timeline__subtitle) {
  color: var(--text-secondary);
  opacity: 1;
}

:deep(.q-timeline__title) {
  color: var(--text-primary);
}

/* Parcours installateur : récap grille + cartes d’action */
.demande-apercu-installer-kv {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  gap: 0;
  border: 1px solid var(--border);
  background: var(--bg-main);
  overflow: hidden;
}

.demande-apercu-installer-kv__item {
  padding: 12px 14px;
  border-right: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  min-width: 0;
}

.demande-apercu-installer-kv__item--wide {
  grid-column: 1 / -1;
}

@media (min-width: 600px) {
  .demande-apercu-installer-kv__item--wide {
    grid-column: span 2;
  }
}

.demande-apercu-installer-kv__label {
  display: block;
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--text-secondary);
  margin-bottom: 4px;
}

.demande-apercu-installer-kv__value {
  display: block;
  font-size: 0.95rem;
  font-weight: 600;
  color: var(--text-primary);
  word-break: break-word;
  line-height: 1.35;
}

.demande-apercu-installer-card {
  background: var(--bg-main);
  border-color: var(--border) !important;
  border-radius: 10px;
}

.demande-apercu-installer-card--attention {
  border-color: rgba(245, 124, 0, 0.5) !important;
  background: rgba(245, 124, 0, 0.07);
}

.demande-apercu-installer-card--attention .demande-apercu-action-btn {
  overflow: visible;
}

.demande-apercu-installer-card--release {
  border-color: rgba(244, 67, 54, 0.35) !important;
  background: rgba(244, 67, 54, 0.05);
}

.demande-apercu-installer-card--work {
  border-color: rgba(25, 118, 210, 0.35) !important;
  background: var(--bg-secondary);
}

.demande-traitement-card {
  background: var(--bg-secondary);
}

.demande-apercu-modify-card {
  border: 1px solid rgba(25, 118, 210, 0.3) !important;
  background: rgba(25, 118, 210, 0.05);
  border-radius: 10px;
}

.demande-apercu-modify-btn {
  border-radius: 8px;
  font-weight: 500;
  white-space: nowrap;
}

.demande-apercu-affectation-card {
  border: 1px solid rgba(245, 158, 11, 0.4) !important;
  background: rgba(245, 158, 11, 0.06);
  border-radius: 10px;
}

.demande-apercu-affectation-banner {
  border-bottom: 1px solid rgba(245, 158, 11, 0.3);
  background: rgba(245, 158, 11, 0.08);
}

.demande-apercu-affectation-btn {
  border-radius: 8px;
  font-weight: 500;
  white-space: nowrap;
}

.demande-apercu-type-card {
  border: 1px solid rgba(245, 124, 0, 0.3) !important;
  background: rgba(245, 124, 0, 0.05);
  border-radius: 10px;
}

.demande-apercu-type-btn {
  border-radius: 8px;
  font-weight: 500;
  white-space: nowrap;
}

.demande-apercu-synthese-card {
  border: 1px solid rgba(25, 118, 210, 0.2) !important;
  background: rgba(25, 118, 210, 0.03);
  border-radius: 10px;
}

.demande-apercu-synthese-item {
  display: flex;
  align-items: flex-start;
  gap: 4px;
  padding: 2px 0;
}

/* Mobile : modale plein écran, colonnes uniques, cibles tactiles */
@media (max-width: 600px) {
  /* Cartes d'action : passage à la ligne pour éviter le débordement */
  .demande-apercu-modify-card .q-card-section,
  .demande-apercu-type-card .q-card-section,
  .demande-apercu-affectation-banner > div {
    flex-wrap: wrap;
  }
  .demande-apercu-modify-card .q-btn,
  .demande-apercu-type-card .q-btn,
  .demande-apercu-affectation-btn {
    white-space: normal;
    word-break: break-word;
  }
  .demande-apercu-card {
    width: 100vw !important;
    max-width: 100vw !important;
    height: 100vh !important;
    max-height: 100vh !important;
    border-radius: 0 !important;
    margin: 0 !important;
  }
  .demande-apercu-installer-kv,
  .demande-apercu-doc-grid {
    grid-template-columns: 1fr;
  }
  .demande-apercu-action-btn,
  .demande-apercu-doc-btn,
  .demande-apercu-affectation-btn,
  .demande-apercu-modify-btn,
  .demande-apercu-type-btn {
    min-height: 44px;
    width: 100%;
  }
  .demande-apercu-actions {
    padding-bottom: calc(12px + env(safe-area-inset-bottom, 0px));
  }
  .demande-apercu-toolbar-action {
    min-height: 44px;
  }
}

</style>
