<template>
  <div class="demande-history-page q-pa-md q-pa-lg-lg">
    <!-- Hero Header -->
    <div class="history-hero-card q-mb-lg">
      <div class="row items-center justify-between q-col-gutter-md">
        <div class="col-12 col-md-8">
          <div class="row items-center q-gutter-x-sm q-mb-xs">
            <q-badge color="primary" text-color="white" class="text-weight-bold q-px-sm q-py-xs text-uppercase hero-badge">
              <q-icon name="admin_panel_settings" size="14px" class="q-mr-xs" />
              Super Administration
            </q-badge>
            <q-badge outline color="positive" class="q-px-sm q-py-xs hero-badge">
              <q-icon name="manage_search" size="14px" class="q-mr-xs text-positive" />
              Audit Réglementaire & Traçabilité
            </q-badge>
          </div>
          <h1 class="history-hero-title q-my-none">Historique & Audit des Demandes</h1>
          <p class="history-hero-sub text-grey-4 q-my-xs">
            Moteur de traçabilité intégrale NM ISO/CEI 17020 : recherche multi-critères, journal des modifications, timeline des statuts, certificats officiels et pièces jointes.
          </p>

          <div class="row items-center q-gutter-x-md q-mt-sm flex-wrap text-caption text-grey-4">
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="verified_user" size="15px" color="primary" />
              <span>Accès réservé :</span>
              <strong class="text-white">{{ allowedEmail }}</strong>
            </div>
            <div v-if="demande" class="row items-center q-gutter-x-xs">
              <q-icon name="assignment" size="15px" color="positive" />
              <span>Demande auditée :</span>
              <strong class="text-positive">{{ demande.numero_demande }}</strong>
            </div>
            <div v-if="demande?.vehicule?.immatriculation" class="row items-center q-gutter-x-xs">
              <q-icon name="directions_car" size="15px" color="secondary" />
              <span>Véhicule :</span>
              <strong class="text-white">{{ demande.vehicule.immatriculation.toUpperCase() }}</strong>
            </div>
          </div>
        </div>

        <div v-if="demande" class="col-12 col-md-4 text-right row items-center justify-end q-gutter-sm">
          <q-btn
            flat
            round
            icon="refresh"
            color="grey-4"
            class="bg-grey-9"
            :loading="loading"
            @click="searchHistory"
          >
            <q-tooltip>Recharger les données de cette demande</q-tooltip>
          </q-btn>
          <q-btn
            unelevated
            color="primary"
            icon="open_in_new"
            label="Voir Dossier"
            class="q-px-md text-weight-bold"
            style="border-radius: 8px; min-height: 42px;"
            :to="`/demandes?id=${demande.id}`"
          >
            <q-tooltip>Ouvrir dans la liste principale des demandes</q-tooltip>
          </q-btn>
        </div>
      </div>
    </div>

    <q-banner v-if="!canAccess" rounded class="bg-negative text-white q-mb-md">
      Accès réservé exclusivement au compte Super Administrateur {{ allowedEmail }}.
    </q-banner>

    <!-- Search Card -->
    <q-card flat bordered class="history-search q-mb-md">
      <q-card-section class="q-pa-md">
        <div class="row q-col-gutter-sm items-center">
          <div class="col-12 col-md">
            <q-input
              v-model.trim="search"
              outlined
              dense
              clearable
              :label="searchLabel"
              :placeholder="searchPlaceholder"
              :disable="!canAccess || loading"
              @keyup.enter="searchHistory"
            >
              <template #prepend>
                <q-icon name="manage_search" color="primary" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-md-auto">
            <q-select
              v-model="critere"
              :options="critereOptions"
              outlined
              dense
              emit-value
              map-options
              label="Critère de recherche"
              :disable="!canAccess || loading"
              style="min-width: 250px"
              class="history-critere-select"
            >
              <template #prepend>
                <q-icon name="filter_alt" color="primary" />
              </template>
            </q-select>
          </div>
          <div class="col-12 col-md-auto">
            <q-btn
              color="primary"
              unelevated
              no-caps
              icon="search"
              label="Rechercher"
              class="full-width text-weight-bold"
              style="min-height: 40px; border-radius: 8px;"
              :disable="!canAccess || !search"
              :loading="loading"
              @click="searchHistory"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <q-banner v-if="error" rounded class="bg-negative text-white q-mb-md">
      {{ error }}
    </q-banner>

    <q-banner v-if="candidats.length" rounded class="bg-warning text-dark q-mb-md">
      <div class="text-weight-bold text-subtitle1">
        {{ candidats.length }} demande(s) correspondent à « {{ search }} »
      </div>
      <div class="text-body2 q-mt-xs">Cliquez sur une correspondance pour l'ouvrir.</div>
      <div class="row wrap q-gutter-sm q-mt-sm">
        <q-chip
          v-for="c in candidats"
          :key="c.id"
          square
          dense
          color="white"
          text-color="primary"
          icon="open_in_new"
          clickable
          @click="openCandidat(c)"
        >
          {{ c.numero_demande || `#${c.id}` }}
          <span class="text-caption q-ml-xs">· {{ libelleChamps(c.champs) }}</span>
        </q-chip>
      </div>
    </q-banner>

    <q-banner v-if="demande && demande.deleted_at" rounded class="history-deleted q-mb-md">
      <template #avatar>
        <q-icon name="delete_forever" size="34px" />
      </template>
      <div class="text-weight-bold text-subtitle1">Demande supprimée</div>
      <div class="text-body2 q-mt-xs">
        Cette demande a été <strong>supprimée</strong> ; les données sont conservées pour traçabilité
        (suppression réversible — restauration possible).
      </div>
      <div class="text-body2 q-mt-xs">
        <strong>Date / heure de suppression :</strong> {{ formatDate(demande.deleted_at) }}
      </div>
      <q-chip
        square
        dense
        color="white"
        text-color="red-9"
        icon="schedule"
        class="q-mt-xs"
        :label="`Supprimée le ${formatDate(demande.deleted_at)}`"
      />
      <template #action>
        <q-btn
          color="white"
          text-color="red-9"
          unelevated
          no-caps
          icon="restore"
          label="Restaurer"
          :loading="restoring"
          @click="restoreDemande"
        />
      </template>
    </q-banner>

    <q-card v-if="demande" flat bordered class="q-mb-md">
      <q-card-section class="history-head">
        <div>
          <div class="text-h6">Demande {{ demande.numero_demande }}</div>
          <div class="text-body2 text-grey-7">
            ODS {{ valueOrDash(demande.numero_ordre_service) }} ·
            {{ prestationsLabel }}
          </div>
        </div>
        <q-chip square color="blue-grey-8" text-color="white" :label="libelleStatut(demande.statut)" />
      </q-card-section>

      <q-separator />

      <q-card-section>
        <div class="history-grid">
          <section v-for="section in summarySections" :key="section.title" class="history-section">
            <div class="history-section__title">{{ section.title }}</div>
            <div class="history-kv" v-for="row in section.rows" :key="row.label">
              <span>{{ row.label }}</span>
              <strong>{{ valueOrDash(row.value) }}</strong>
            </div>
          </section>
        </div>
      </q-card-section>
    </q-card>

    <q-banner v-if="demande && nonConformInfo" rounded class="history-nonconform q-mb-md">
      <template #avatar>
        <q-icon :name="nonConformInfo.icon" size="30px" />
      </template>
      <div class="text-weight-bold text-subtitle1">{{ nonConformInfo.title }}</div>
      <div class="text-body2 q-mt-xs">
        <strong>Cause :</strong> {{ nonConformInfo.motif || '—' }}
      </div>
      <div v-if="nonConformInfo.par || nonConformInfo.date" class="text-caption q-mt-xs">
        {{ nonConformInfo.par ? `Par ${nonConformInfo.par}` : '' }}{{ nonConformInfo.role ? ` (${nonConformInfo.role})` : ''
        }}{{ nonConformInfo.date ? ` · ${nonConformInfo.date}` : '' }}
      </div>
    </q-banner>

    <q-card v-if="demande" flat bordered class="q-mb-md">
      <q-card-section>
        <div class="row items-center">
          <div class="col">
            <div class="text-subtitle1 text-weight-medium">Scénario / Parcours de la demande</div>
            <div class="text-caption text-grey-6">{{ prestationsLabel }}</div>
          </div>
        </div>
        <div class="row wrap items-center q-gutter-xs q-mt-sm">
          <template v-for="(step, i) in scenarioSteps" :key="step.key">
            <q-icon v-if="i > 0" name="chevron_right" size="18px" color="grey-5" />
            <q-chip
              square
              :icon="step.icon"
              :color="step.fail ? 'red-2' : step.done ? 'green-2' : 'grey-3'"
              :text-color="step.fail ? 'red-10' : step.done ? 'green-10' : 'grey-8'"
            >
              {{ step.label }}
              <span v-if="step.date" class="text-weight-regular">&nbsp;· {{ step.date }}</span>
            </q-chip>
          </template>
        </div>
      </q-card-section>
    </q-card>

    <q-card v-if="demande && photosDocuments.length" flat bordered class="q-mb-md">
      <q-card-section>
        <div class="text-subtitle1 text-weight-medium">Photos et documents</div>
        <div class="text-caption text-grey-6">{{ photosDocuments.length }} fichier(s)</div>
      </q-card-section>
      <q-separator />
      <q-card-section>
        <div class="history-photos-grid">
          <a
            v-for="ph in photosDocuments"
            :key="ph.id"
            :href="ph.url"
            target="_blank"
            class="history-photo-card"
            @click="openPhoto($event, ph)"
          >
            <q-img
              v-if="photoBlobUrls[ph.id]"
              :src="photoBlobUrls[ph.id]"
              :alt="photoLabel(ph)"
              fit="cover"
              class="history-photo-img"
              @error="onPhotoImgError(ph)"
            >
              <q-badge color="dark" class="history-photo-zoom-hint">
                <q-icon name="zoom_in" size="14px" class="q-mr-xs" />Zoom
              </q-badge>
            </q-img>
            <div v-else-if="nonImagePhotoIds.has(ph.id)" class="history-photo-placeholder column flex-center">
              <q-icon :name="photoFileIcon(ph)" size="32px" />
              <div class="text-caption q-mt-xs">{{ photoFileExt(ph) || 'Fichier' }}</div>
            </div>
            <div v-else class="history-photo-placeholder column flex-center">
              <q-icon name="image" size="32px" />
              <div class="text-caption q-mt-xs">Chargement...</div>
            </div>
            <div class="history-photo-label">
              {{ photoLabel(ph) }}
            </div>
          </a>
        </div>
      </q-card-section>
    </q-card>

    <div v-if="demande" class="row q-col-gutter-md">
      <div class="col-12 col-lg-5">
        <q-card flat bordered class="history-panel">
          <q-card-section class="row items-center">
            <div class="col">
              <div class="text-subtitle1 text-weight-medium">Timeline historique</div>
              <div class="text-caption text-grey-6">{{ filteredHistoriqueItems.length }} / {{ historiqueItems.length }} evenement(s)</div>
            </div>
            <q-select
              v-model="actionFilter"
              :options="actionFilterOptions"
              outlined
              dense
              emit-value
              map-options
              style="min-width: 180px"
            />
            <q-chip dense square color="primary" text-color="white" :label="meta?.searched || search" class="q-ml-sm" />
          </q-card-section>
          <q-separator />
          <q-card-section>
            <q-timeline v-if="filteredHistoriqueItems.length" color="primary" layout="dense">
              <q-timeline-entry
                v-for="entry in filteredHistoriqueItems"
                :key="entry.id"
                :title="historyTitle(entry)"
                :subtitle="formatDate(entry.date_changement)"
                :color="historyColor(entry)"
                :icon="historyIcon(entry)"
              >
                <div class="history-entry-meta">
                  <q-chip dense square :color="historyCategory(entry).chipBg" :text-color="historyCategory(entry).chipFg" :icon="historyCategory(entry).icon">
                    {{ historyCategory(entry).label }}
                  </q-chip>
                  <q-chip dense square color="blue-grey-1" text-color="blue-grey-9" icon="person">
                    {{ entry.utilisateur?.nom || 'Utilisateur inconnu' }}
                  </q-chip>
                  <q-chip
                    v-if="entry.utilisateur?.role_label || entry.utilisateur?.role"
                    dense
                    square
                    color="indigo-1"
                    text-color="indigo-10"
                    icon="badge"
                  >
                    {{ entry.utilisateur?.role_label || entry.utilisateur?.role }}
                  </q-chip>
                  <q-chip dense square color="grey-2" text-color="grey-9" icon="schedule">
                    {{ formatDate(entry.date_changement) }}
                  </q-chip>
                  <q-chip v-if="entry.context_label" dense square color="orange-1" text-color="orange-10" icon="construction">
                    {{ entry.context_label }}
                  </q-chip>
                </div>

                <div v-if="entry.changementsLisibles.length" class="history-change-list">
                  <div v-for="change in entry.changementsLisibles" :key="change.key" class="history-change-card">
                    <div class="history-change-field">
                      <q-icon :name="change.type === 'statut' ? 'swap_horiz' : 'edit_note'" />
                      <span>{{ change.champ_libelle }}</span>
                    </div>
                    <div class="history-change-values">
                      <div class="history-change-value history-change-value--old">
                        <span>Ancienne valeur</span>
                        <strong>{{ valueOrDash(change.ancienne_valeur) }}</strong>
                      </div>
                      <q-icon class="history-change-arrow" name="arrow_forward" />
                      <div class="history-change-value history-change-value--new">
                        <span>Nouvelle valeur</span>
                        <strong>{{ valueOrDash(change.nouvelle_valeur) }}</strong>
                      </div>
                    </div>
                  </div>
                </div>

                <pre v-else class="history-entry-comment">{{ entry.commentaire || 'Aucun changement de donnee enregistre pour cet evenement.' }}</pre>
              </q-timeline-entry>
            </q-timeline>
            <q-banner v-else rounded class="bg-grey-2 text-grey-8">
              Aucun historique enregistre pour cette demande.
            </q-banner>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-lg-7">
        <q-card flat bordered class="history-panel q-mb-md">
          <q-card-section>
            <div class="text-subtitle1 text-weight-medium">Interventions et valeurs terrain</div>
            <div class="text-caption text-grey-6">{{ interventions.length }} intervention(s)</div>
          </q-card-section>
          <q-separator />

          <div v-for="wSection in interventionWorkflowSections" :key="'wf-' + wSection.key">
            <q-card-section class="history-workflow-head row items-center">
              <q-icon
                :name="wSection.icon"
                size="20px"
                class="q-mr-sm"
                :class="wSection.key === 'installateur' ? 'workflow-icon--installer' : 'workflow-icon--verificateur'"
              />
              <div class="workflow-title">{{ wSection.label }}</div>
              <span class="workflow-count q-ml-sm">{{ wSection.items.length }} intervention(s)</span>
            </q-card-section>
            <q-list bordered separator>
              <q-expansion-item
                v-for="iv in wSection.items"
                :key="iv.id"
                expand-separator
                :icon="interventionIcon(iv)"
                :label="interventionTitle(iv)"
                :caption="interventionCaption(iv, wSection.key)"
              >
                <div class="q-pa-md">
                  <div class="history-grid history-grid--compact">
                    <section v-for="sec in interventionSections(iv)" :key="sec.title" class="history-section">
                      <div class="history-section__title">{{ sec.title }}</div>
                      <div v-if="sec.rows.length">
                        <div class="history-kv" v-for="row in sec.rows" :key="row.label">
                          <span>{{ row.label }}</span>
                          <strong>{{ valueOrDash(row.value) }}</strong>
                        </div>
                      </div>
                      <div v-else class="text-caption text-grey-6">Aucune donnee.</div>
                    </section>
                  </div>

                  <div v-if="(iv.lwk_historiques || []).length" class="q-mt-md">
                    <div class="text-weight-medium q-mb-xs">
                      <q-icon name="history_edu" size="18px" class="q-mr-xs" />Historique L/W/K — retraitements
                      <span class="text-caption text-grey-6">({{ iv.lwk_historiques.length }})</span>
                    </div>
                    <div class="history-lwk">
                      <div v-for="h in [...iv.lwk_historiques].reverse()" :key="h.id" class="history-lwk-row">
                        <div class="history-lwk-head row items-center justify-between">
                          <q-badge color="deep-purple-7" :label="`Tentative ${h.tentative}`" />
                          <span class="text-caption text-grey-6">
                            {{ formatDate(h.created_at) }} · par {{ h.modificateur_nom || '—' }}{{ h.modificateur_role ? ` (${h.modificateur_role})` : '' }}
                          </span>
                        </div>
                        <div class="history-lwk-values">
                          <div class="history-lwk-box history-lwk-box--old">
                            <span>Anciennes valeurs</span>
                            <strong>{{ lwkCompact(h.anciennes) }}</strong>
                          </div>
                          <q-icon name="arrow_forward" color="grey-6" />
                          <div class="history-lwk-box history-lwk-box--new">
                            <span>Nouvelles valeurs</span>
                            <strong>{{ lwkCompact(h.nouvelles) }}</strong>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <q-expansion-item
                    v-if="(iv.reponses_questions || []).length"
                    icon="quiz"
                    :label="`Questions & réponses (${iv.reponses_questions.length})`"
                    caption="Questionnaire de contrôle"
                    class="history-qa-expansion q-mt-md"
                    header-class="history-qa-header"
                  >
                    <q-separator />
                    <div class="history-qa q-pa-sm">
                      <div
                        v-for="qa in iv.reponses_questions"
                        :key="qa.id || qa.question_id"
                        class="history-qa-row"
                        :class="`history-qa-row--${qaState(qa)}`"
                      >
                        <div class="history-qa-top">
                          <span class="history-qa-q">
                            <q-badge
                              v-if="qa.question_categorie"
                              outline
                              :label="qa.question_categorie"
                              class="q-mr-xs"
                            />
                            {{ qa.question_text || `Question #${qa.question_id}` }}
                          </span>
                          <q-badge :color="qaBadge(qa).color" :label="qaBadge(qa).label" />
                        </div>
                        <div v-if="hasQaDetails(qa)" class="history-qa-details">
                          <span v-if="qa.reponse_valeur !== null && qa.reponse_valeur !== ''">
                            <strong>Valeur :</strong> {{ valueOrDash(qa.reponse_valeur) }}
                          </span>
                          <span v-if="qa.reponse_texte">
                            <strong>Réponse :</strong> {{ qa.reponse_texte }}
                          </span>
                          <span v-if="qa.observation">
                            <strong>Observation :</strong> {{ qa.observation }}
                          </span>
                        </div>
                      </div>
                    </div>
                  </q-expansion-item>
                </div>
              </q-expansion-item>
            </q-list>
          </div>

          <q-banner
            v-if="interventions.length && !interventionWorkflowSections.length"
            rounded
            class="bg-orange-2 text-orange-10 q-ma-md"
          >
            {{ interventions.length }} intervention(s) detectee(s) mais aucune section affichable (type inconnu).
          </q-banner>
        </q-card>

        <q-card flat bordered class="history-panel">
          <q-expansion-item icon="data_object" label="Details complets JSON" caption="Donnees retournees par l'API pour audit technique">
            <q-separator />
            <q-card-section>
              <pre class="history-json">{{ demandeJson }}</pre>
            </q-card-section>
          </q-expansion-item>
        </q-card>
      </div>
    </div>

    <q-dialog v-model="viewer.open" maximized transition-show="fade" transition-hide="fade">
      <div
        class="pv-stage"
        @wheel.prevent="onViewerWheel"
        @pointerdown="startViewerDrag"
        @pointermove="moveViewerDrag"
        @pointerup="endViewerDrag"
        @pointercancel="endViewerDrag"
      >
        <img :src="viewer.src" :style="viewerImgStyle" draggable="false" alt="Aperçu" />
        <div
          class="pv-toolbar"
          @pointerdown.stop
          @pointerup.stop
          @pointermove.stop
          @wheel.stop
        >
          <q-btn round dense color="white" text-color="dark" icon="zoom_in" @click.stop="zoomStep(1.25)">
            <q-tooltip>Zoom avant (+)</q-tooltip>
          </q-btn>
          <q-btn round dense color="white" text-color="dark" icon="zoom_out" @click.stop="zoomStep(0.8)">
            <q-tooltip>Zoom arrière (-)</q-tooltip>
          </q-btn>
          <q-btn round dense color="white" text-color="dark" icon="restart_alt" @click.stop="resetViewerTransform">
            <q-tooltip>Réinitialiser (0)</q-tooltip>
          </q-btn>
          <q-btn round dense color="red-7" icon="close" @click.stop="viewer.open = false">
            <q-tooltip>Fermer (Échap)</q-tooltip>
          </q-btn>
        </div>
        <div class="pv-hint">Molette : zoom · Glisser : déplacer</div>
      </div>
    </q-dialog>
  </div>
</template>

<script setup>
import { computed, reactive, ref, onBeforeUnmount, watch } from 'vue'
import { useQuasar } from 'quasar'
import { useRoute, useRouter } from 'vue-router'
import http, { getApiErrorMessage } from '../api/http'
import { useAuthStore } from '../stores/auth'

const allowedEmail = 'a.elhaddad@uca.ac.ma'
const $q = useQuasar()

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const search = ref(typeof route.query.q === 'string' ? route.query.q : '')
const critere = ref(typeof route.query.critere === 'string' ? route.query.critere : 'auto')
const loading = ref(false)
const restoring = ref(false)
const error = ref('')
const result = ref(null)
const meta = ref(null)
const candidats = ref([])

/** Valeurs acceptees par l'API (`DemandeHistoriqueController::CRITERES`). */
const CRITERES = [
  { value: 'auto', label: 'Tous les champs (auto)' },
  { value: 'numero_demande', label: 'N° demande' },
  { value: 'numero_ordre_service', label: 'N° ODS (ordre de service)' },
  { value: 'numero_certificat', label: 'N° certificat' },
  { value: 'numero_rapport_verification', label: 'N° rapport de vérification' },
  { value: 'numero_fiche_intervention', label: "N° fiche d'intervention" },
  { value: 'id', label: 'ID (base)' },
]

const critereOptions = CRITERES

/** Libelles des criteres, alignes sur `DemandeHistoriqueController::CRITERES_LABELS`. */
const CRITERES_LABELS = {
  id: 'ID',
  numero_demande: 'N° demande',
  numero_ordre_service: 'N° ODS',
  numero_certificat: 'N° certificat',
  numero_rapport_verification: 'N° rapport',
  numero_fiche_intervention: 'N° fiche',
}

const CRITERES_HINTS = {
  auto: {
    label: 'N° demande / N° ODS / N° rapport / N° certificat / ID',
    placeholder: 'Ex: 0013/26, 1737, CERT- 0283 /2026, 350',
  },
  numero_demande: { label: 'N° demande', placeholder: 'Ex: 0013/26 ou 0013/2026' },
  numero_ordre_service: { label: 'N° ODS (ordre de service)', placeholder: 'Ex: 1737 ou 1737/2026' },
  numero_certificat: { label: 'N° certificat', placeholder: 'Ex: 1235, CERT- 1235 /2026, CERT-1235/2026' },
  numero_rapport_verification: { label: 'N° rapport de vérification', placeholder: 'Ex: 1464 ou RV- 1464 /2026' },
  numero_fiche_intervention: { label: "N° fiche d'intervention", placeholder: 'Ex: 1568 ou RV- 1568 /2026' },
  id: { label: 'ID (base)', placeholder: 'Ex: 350' },
}

const critereHint = computed(() => CRITERES_HINTS[critere.value] || CRITERES_HINTS.auto)
const searchLabel = computed(() => critereHint.value.label)
const searchPlaceholder = computed(() => critereHint.value.placeholder)

function libelleChamps(champs) {
  const list = Array.isArray(champs) ? champs : []
  if (!list.length) return '—'
  return list.map((c) => CRITERES_LABELS[c] || c).join(' / ')
}

function openCandidat(c) {
  const list = Array.isArray(c?.champs) ? c.champs : []
  const critereChoisi = list.find((c2) => CRITERES.some((o) => o.value === c2)) || critere.value
  critere.value = critereChoisi
  if (list.length) {
    const champ = c.champs.find((x) => CRITERES_LABELS[x])
    if (champ) search.value = champ
  }
  searchHistory()
}

const canAccess = computed(() =>
  String(authStore.user?.email || '').toLowerCase() === allowedEmail,
)

const demande = computed(() => result.value)
const historique = computed(() =>
  [...(demande.value?.historique || [])].sort((a, b) => new Date(b.date_changement || 0) - new Date(a.date_changement || 0)),
)
const historiqueItems = computed(() =>
  historique.value.map((entry) => ({
    ...entry,
    changementsLisibles: normalizeHistoryChanges(entry),
    context_label: entry.context_label || extractContextLabel(entry.commentaire),
  })),
)
const interventions = computed(() => {
  const all = [...(demande.value?.interventions || [])]
    .sort((a, b) => Number(a.phase || 0) - Number(b.phase || 0) || Number(a.id || 0) - Number(b.id || 0))
  return all.filter((iv) => hasInterventionData(iv))
})

/** Libellé complet des prestations : « Installation + VAI », « Vérification périodique (VP) »… */
const PRESTATION_LABELS = {
  installation: 'Installation',
  vai: 'VAI',
  vp: 'Vérification périodique (VP)',
}

const prestationsLabel = computed(() => {
  const d = demande.value || {}
  let codes = Array.isArray(d.wizard_metadata?.prestation_codes)
    ? d.wizard_metadata.prestation_codes.map((c) => String(c).toLowerCase())
    : []
  if (!codes.length) {
    codes = [...new Set((d.interventions || []).map((iv) => String(iv.type_intervention || '').toLowerCase()))]
  }
  codes = codes.filter((c) => PRESTATION_LABELS[c])
  if (!codes.length) return d.demande_type?.libelle || d.demande_type?.code || 'Type non defini'
  return codes.map((c) => PRESTATION_LABELS[c]).join(' + ')
})

/** Sections par étape du workflow : Installateur (type installation) PUIS Vérificateur (vai/vp).
 * Le technicien réel de chaque saisie est affiché dans la légende (nom + rôle). */
const WORKFLOW_SECTIONS = [
  { key: 'installateur', label: 'Installateur', icon: 'build', stageTypes: ['installation'] },
  { key: 'verificateur', label: 'Vérificateur', icon: 'fact_check', stageTypes: ['vai', 'vp'] },
]

const interventionWorkflowSections = computed(() =>
  WORKFLOW_SECTIONS.map((section) => ({
    ...section,
    items: interventions.value.filter((iv) =>
      section.stageTypes.includes(String(iv.type_intervention || '').trim().toLowerCase()),
    ),
  })).filter((section) => section.items.length > 0),
)

function interventionRoleMismatch(iv, sectionKey) {
  const techRole = String(iv.technicien?.role || '').toLowerCase()
  return techRole !== '' && techRole !== sectionKey
}

/** Non-conformité / refus client : titre, cause, auteur et date du rejet. */
const nonConformInfo = computed(() => {
  const d = demande.value
  if (!d || d.statut !== 'rejetee') return null
  const isRefus = String(d.rejet_categorie || '') === 'refus_client'
  const hist = [...(d.historique || [])].sort(
    (a, b) => new Date(b.date_changement || 0) - new Date(a.date_changement || 0),
  )
  const rejEntry = hist.find((h) => /rejet/i.test(String(h.commentaire || '')))
  return {
    title: isRefus ? 'Demande refusée par le client' : 'Demande NON CONFORME',
    icon: isRefus ? 'pan_tool' : 'report',
    motif: d.motif_rejet || rejEntry?.commentaire || '',
    par: rejEntry?.utilisateur?.nom || '',
    role: rejEntry?.utilisateur?.role_label || rejEntry?.utilisateur?.role || '',
    date: rejEntry ? formatDate(rejEntry.date_changement) : '',
  }
})

/** Questions & réponses : état conforme / non conforme / sans réponse. */
function qaState(qa) {
  if (qa.reponse_ok_nok === true) return 'ok'
  if (qa.reponse_ok_nok === false) return 'nok'
  return 'none'
}

function qaBadge(qa) {
  const state = qaState(qa)
  if (state === 'ok') return { color: 'green-7', label: 'Conforme' }
  if (state === 'nok') return { color: 'red-7', label: 'Non conforme' }
  return { color: 'grey-6', label: 'Sans réponse' }
}

function hasQaDetails(qa) {
  return (qa.reponse_valeur !== null && qa.reponse_valeur !== undefined && qa.reponse_valeur !== '')
    || !!qa.reponse_texte
    || !!qa.observation
}

/** Résumé compact L/W/K pour une entrée d'historique de retraitement. */
function lwkCompact(v) {
  if (!v) return '—'
  let l = v.l_moyen_mm
  if (l === null || l === undefined) {
    const parts = [v.l_ins_mm, v.l_cor_mm].filter((x) => x !== null && x !== undefined)
    l = parts.length ? parts.join(' / ') : null
  }
  const w = v.w_moyen ?? v.w_cor ?? v.w_ins
  const k = v.k_cor ?? v.k_ins
  return `L=${valueOrDash(l)} · W=${valueOrDash(w)} · K=${valueOrDash(k)}`
}

const actionFilter = ref('all')

/** Libellés lisibles des statuts (l'API renvoie les valeurs brutes de la base). */
const STATUT_LABELS = {
  brouillon: 'Brouillon',
  en_attente_affectation: "En attente d'affectation",
  en_cours: 'En cours de traitement',
  terminee_technicien: 'Intervention terminée (technicien)',
  en_attente_validation_rts: 'En attente de validation RTC',
  terminee_rtc: 'Traitement RTC terminé',
  validee: 'Validée',
  rejetee: 'Rejetée',
  annulee: 'Annulée',
}

const VALEUR_ABSENTE = 'Non renseigné'

const STATUT_ACRONYMES = {
  rtc: 'RTC',
  rts: 'RTS',
  vai: 'VAI',
  vsp: 'VSP',
  gcf: 'GCF',
  adv: 'ADV',
  cn: 'CN',
  ck: 'CK',
  vp: 'VP',
}

/** Rend un statut inconnu lisible sans perdre l'information : en_attente_rtc -> En attente RTC. */
function humanizeStatut(key) {
  return String(key)
    .split(/[_\s-]+/)
    .filter(Boolean)
    .map((part, index) => {
      const sigle = STATUT_ACRONYMES[part.toLowerCase()]
      if (sigle) return sigle
      if (index === 0) return part.charAt(0).toUpperCase() + part.slice(1)
      return part
    })
    .join(' ')
}

function libelleStatut(value) {
  if (value === null || value === undefined || value === '') return VALEUR_ABSENTE
  const key = String(value).trim()
  if (!key) return VALEUR_ABSENTE
  return STATUT_LABELS[key] || humanizeStatut(key)
}

const ACTION_CATEGORIES = [
  { value: 'all', label: 'Toutes les actions' },
  { value: 'creation', label: 'Création' },
  { value: 'affectation', label: 'Affectations' },
  { value: 'terrain', label: 'Traitement terrain' },
  { value: 'rtc', label: 'RTC / Validation' },
  { value: 'rejet', label: 'Rejets' },
  { value: 'correction', label: 'Corrections admin' },
]

const actionFilterOptions = ACTION_CATEGORIES

function historyCategory(entry) {
  const c = String(entry.commentaire || '').toLowerCase()
  if (entry.nouveau_statut === 'rejetee' || c.includes('rejet')) {
    return { key: 'rejet', label: 'Rejet', icon: 'block', chipBg: 'red-1', chipFg: 'red-10' }
  }
  if (c.includes('correction')) {
    return { key: 'correction', label: 'Correction admin', icon: 'edit_note', chipBg: 'orange-1', chipFg: 'orange-10' }
  }
  if (c.includes('validation rtc') || c.includes('soumission') || entry.nouveau_statut === 'validee') {
    return { key: 'rtc', label: 'RTC / Validation', icon: 'verified', chipBg: 'green-1', chipFg: 'green-10' }
  }
  if (c.includes('intervention terminée')) {
    return { key: 'terrain', label: 'Traitement terrain', icon: 'engineering', chipBg: 'deep-purple-1', chipFg: 'deep-purple-10' }
  }
  if (c.includes('création')) {
    return { key: 'creation', label: 'Création', icon: 'add_circle', chipBg: 'blue-1', chipFg: 'blue-10' }
  }
  if (c.includes('affectation') || c.includes('réaffectation')) {
    return { key: 'affectation', label: 'Affectation', icon: 'assignment_ind', chipBg: 'teal-1', chipFg: 'teal-10' }
  }
  return { key: 'autre', label: 'Autre action', icon: 'history', chipBg: 'grey-2', chipFg: 'grey-9' }
}

const filteredHistoriqueItems = computed(() => {
  if (actionFilter.value === 'all') return historiqueItems.value
  return historiqueItems.value.filter((entry) => historyCategory(entry).key === actionFilter.value)
})

/** Étapes du scénario dans l'ordre chronologique du workflow. */
const scenarioSteps = computed(() => {
  const d = demande.value || {}
  const hist = [...(d.historique || [])].sort((a, b) => new Date(a.date_changement || 0) - new Date(b.date_changement || 0))
  const findDate = (predicate) => {
    const hit = hist.find(predicate)
    return hit ? formatDateShort(hit.date_changement) : ''
  }

  const instIv = interventions.value.find((iv) => String(iv.type_intervention).toLowerCase() === 'installation')
  const verifIv = interventions.value.find((iv) => ['vai', 'vp'].includes(String(iv.type_intervention).toLowerCase()))
  const typeLabel = String(d.demande_type?.libelle || d.demande_type?.code || '').toLowerCase()

  const steps = [
    {
      key: 'creation',
      label: 'Création',
      icon: 'add_circle',
      done: !!d.date_demande || hist.some((h) => String(h.commentaire || '').toLowerCase().includes('création')),
      date: d.date_demande ? formatDateShort(d.date_demande) : findDate((h) => String(h.commentaire || '').toLowerCase().includes('création')),
    },
    {
      key: 'affectation',
      label: 'Affectation technicien',
      icon: 'assignment_ind',
      done: !!d.assigned_user || hist.some((h) => String(h.commentaire || '').toLowerCase().includes('affectation')),
      date: findDate((h) => String(h.commentaire || '').toLowerCase().includes('affectation')),
    },
  ]

  if (instIv || typeLabel.includes('install')) {
    steps.push({
      key: 'saisie_installateur',
      label: 'Saisie installateur',
      icon: 'build',
      done: !!instIv,
      date: instIv ? formatDateShort(instIv.date_intervention) : '',
    })
  }

  if (verifIv || typeLabel.includes('vai') || typeLabel.includes('vp') || typeLabel.includes('périodique')) {
    steps.push({
      key: 'saisie_verificateur',
      label: 'Saisie vérificateur',
      icon: 'fact_check',
      done: !!verifIv,
      date: verifIv ? formatDateShort(verifIv.date_intervention) : '',
    })
  }

  steps.push(
    {
      key: 'soumission_rtc',
      label: 'Soumission RTC',
      icon: 'send',
      done: hist.some((h) => String(h.commentaire || '').toLowerCase().includes('soumission')),
      date: findDate((h) => String(h.commentaire || '').toLowerCase().includes('soumission')),
    },
    {
      key: 'decision_finale',
      label: d.statut === 'validee' ? 'Validée RTC' : d.statut === 'rejetee' ? 'Rejetée' : `Statut : ${libelleStatut(d.statut)}`,
      icon: d.statut === 'validee' ? 'verified' : d.statut === 'rejetee' ? 'block' : 'pending_actions',
      done: d.statut === 'validee',
      fail: d.statut === 'rejetee',
      date: findDate((h) => h.nouveau_statut === d.statut && h.nouveau_statut),
    },
  )

  return steps
})

const photosDocuments = computed(() => {
  const docs = demande.value?.photos_documents || []
  const vehiclePhotos = (demande.value?.interventions || [])
    .flatMap((iv) => iv.photos_vehicule || [])
  return [...docs, ...vehiclePhotos]
})

const photoBlobUrls = ref({})
const nonImagePhotoIds = ref(new Set())
let photoBlobGen = 0

function photoLabel(ph) {
  return ph.description || ph.type_document || ph.type_photo || 'Fichier'
}

function photoFileExt(ph) {
  const src = String(ph.url || '')
  const m = src.match(/\.([a-z0-9]{2,5})(?:\?|$)/i)
  return m ? m[1].toUpperCase() : ''
}

function photoFileIcon(ph) {
  return /\.pdf(?:\?|$)/i.test(String(ph.url || '')) ? 'picture_as_pdf' : 'insert_drive_file'
}

function onPhotoImgError(ph) {
  if (!photoBlobUrls.value[ph.id]) return
  const url = photoBlobUrls.value[ph.id]
  delete photoBlobUrls.value[ph.id]
  photoBlobUrls.value = { ...photoBlobUrls.value }
  if (url.startsWith('blob:')) URL.revokeObjectURL(url)
  const next = new Set(nonImagePhotoIds.value)
  next.add(ph.id)
  nonImagePhotoIds.value = next
}

function revokePhotoBlobs() {
  Object.values(photoBlobUrls.value).forEach((url) => {
    if (typeof url === 'string' && url.startsWith('blob:')) {
      URL.revokeObjectURL(url)
    }
  })
  photoBlobUrls.value = {}
  nonImagePhotoIds.value = new Set()
}

async function loadPhotoBlobs() {
  const all = photosDocuments.value
  if (!all.length) return
  const gen = ++photoBlobGen
  revokePhotoBlobs()
  const map = {}
  const files = new Set()
  await Promise.all(
    all.map(async (ph) => {
      try {
        const endpoint = ph.type_photo
          ? `/photos-vehicule/${ph.id}/fichier`
          : `/photos-documents/${ph.id}/fichier`
        const { data } = await http.get(endpoint, {
          responseType: 'blob',
          skipLoadingBar: true,
          headers: { Accept: '*/*' },
        })
        if (gen !== photoBlobGen) return
        const mime = String(data?.type || '').toLowerCase()
        const size = Number(data?.size || 0)
        // On tente l'affichage image dès qu'il y a des octets, même sans Content-Type fiable ;
        // le <img> @error basculera la carte en mode « fichier » si ce n'est pas une image.
        if (size > 0 && (mime.startsWith('image/') || mime === '' || mime === 'application/octet-stream')) {
          map[ph.id] = URL.createObjectURL(new Blob([data], { type: mime.startsWith('image/') ? mime : 'image/jpeg' }))
        } else {
          files.add(ph.id)
        }
      } catch {
        // fichier inaccessible -> affiche une carte fichier au lieu d'un chargement infini
        if (gen === photoBlobGen) files.add(ph.id)
      }
    }),
  )
  if (gen === photoBlobGen) {
    photoBlobUrls.value = map
    nonImagePhotoIds.value = files
  }
}

/** Visionneuse intégrée : zoom +/-, molette, déplacement — sans quitter la page. */
const viewer = reactive({ open: false, src: '', scale: 1, tx: 0, ty: 0 })
let viewerDrag = null

const viewerImgStyle = computed(() => ({
  transform: `translate(${viewer.tx}px, ${viewer.ty}px) scale(${viewer.scale})`,
}))

function clampScale(v) {
  return Math.min(8, Math.max(0.2, v))
}

function resetViewerTransform() {
  viewer.scale = 1
  viewer.tx = 0
  viewer.ty = 0
}

function openPhoto(event, ph) {
  const blobSrc = photoBlobUrls.value[ph.id]
  if (!blobSrc) return // fichier non-image ou inaccessible : lien natif (nouvel onglet)
  event.preventDefault()
  viewer.src = blobSrc
  resetViewerTransform()
  viewer.open = true
}

function zoomStep(factor) {
  viewer.scale = clampScale(viewer.scale * factor)
}

function onViewerWheel(e) {
  const rect = e.currentTarget.getBoundingClientRect()
  const cx = e.clientX - rect.left - rect.width / 2
  const cy = e.clientY - rect.top - rect.height / 2
  const old = viewer.scale
  const next = clampScale(old * (e.deltaY < 0 ? 1.15 : 1 / 1.15))
  const k = next / old
  viewer.tx = cx - k * (cx - viewer.tx)
  viewer.ty = cy - k * (cy - viewer.ty)
  viewer.scale = next
}

function startViewerDrag(e) {
  if (e.button !== 0) return
  viewerDrag = { x: e.clientX - viewer.tx, y: e.clientY - viewer.ty }
  e.currentTarget.setPointerCapture?.(e.pointerId)
}

function moveViewerDrag(e) {
  if (!viewerDrag) return
  viewer.tx = e.clientX - viewerDrag.x
  viewer.ty = e.clientY - viewerDrag.y
}

function endViewerDrag() {
  viewerDrag = null
}

watch(demande, () => {
  if (demande.value) {
    loadPhotoBlobs()
  } else {
    revokePhotoBlobs()
  }
})

onBeforeUnmount(() => {
  revokePhotoBlobs()
})
const demandeJson = computed(() => JSON.stringify(demande.value || {}, null, 2))

const summarySections = computed(() => {
  const d = demande.value || {}
  const client = d.client || {}
  const vehicule = d.vehicule || {}
  const chrono = d.chronotachygraphe || {}

  return [
    {
      title: 'Demande',
      rows: [
        row('ID', d.id),
        row('N° demande', d.numero_demande),
        row('N° ODS', d.numero_ordre_service),
        row('N° rapport', d.numero_rapport_verification),
        row('N° certificat', d.numero_certificat),
        row('Date demande', formatDate(d.date_demande)),
        row('Cree par', d.created_by_user?.nom),
        row('Assigne a', d.assigned_user?.nom),
      ],
    },
    {
      title: 'Client',
      rows: [
        row('Nom', client.nom),
        row('CIN', client.cin),
        row('ICE', client.ice),
        row('Telephone', client.telephone),
        row('Email', client.email),
      ],
    },
    {
      title: 'Vehicule',
      rows: [
        row('Immatriculation', vehicule.immatriculation),
        row('Chassis', vehicule.numero_chassis),
        row('Marque', vehicule.marque),
        row('Type', vehicule.type_vehicule),
        row('Date MEC', formatDate(vehicule.date_mec)),
        row('Kilometrage', vehicule.kilometrage_actuel),
      ],
    },
    {
      title: 'Chronotachygraphe',
      rows: [
        row('Marque', chrono.marque),
        row('Modele / Type', chrono.type_modele),
        row('N° serie', chrono.numero_serie),
        row('Homologation', chrono.numero_homologation),
        row('W installe', chrono.coefficient_w_installe),
        row('W corrige', chrono.coefficient_w_corrige),
        row('K installe', chrono.constante_k_installe),
        row('K corrige', chrono.constante_k_corrige),
      ],
    },
  ]
})

function row(label, value) {
  return { label, value }
}

async function searchHistory() {
  if (!canAccess.value || !search.value) return
  loading.value = true
  error.value = ''
  candidats.value = []
  result.value = null
  meta.value = null
  try {
    const { data } = await http.get('/demandes-historique', {
      params: { q: search.value, critere: critere.value },
    })
    result.value = data?.data ?? null
    meta.value = data?.meta ?? null
    router.replace({ query: { q: search.value, critere: critere.value } }).catch(() => {})
  } catch (err) {
    const payload = err?.response?.data
    if (err?.response?.status === 409 && Array.isArray(payload?.candidats)) {
      candidats.value = payload.candidats
      error.value = ''
      router.replace({ query: { q: search.value, critere: critere.value } }).catch(() => {})
    } else {
      candidats.value = []
      error.value = getApiErrorMessage(err, 'Recherche impossible.')
    }
  } finally {
    loading.value = false
  }
}

if (search.value && canAccess.value) {
  searchHistory()
}

async function restoreDemande() {
  if (!demande.value?.deleted_at) return
  $q.dialog({
    title: 'Restaurer la demande',
    message: `Restaurer la demande ${demande.value.numero_demande || `#${demande.value.id}`} ? La suppression sera annulée.`,
    cancel: true,
    persistent: true,
    color: 'primary',
  }).onOk(async () => {
    restoring.value = true
    try {
      const { data } = await http.post(`/demandes-historique/${demande.value.id}/restore`)
      $q.notify({ type: 'positive', message: data?.message || 'Demande restaurée.' })
      searchHistory()
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Restauration impossible.')
      error.value = msg
      $q.notify({ type: 'negative', message: msg })
    } finally {
      restoring.value = false
    }
  })
}

function valueOrDash(value) {
  if (value === null || value === undefined || value === '') return '—'
  if (typeof value === 'boolean') return value ? 'Oui' : 'Non'
  if (Array.isArray(value) || (typeof value === 'object' && value !== null)) {
    return JSON.stringify(value)
  }
  return String(value)
}

function formatDate(value) {
  if (!value) return ''
  const d = new Date(value)
  if (Number.isNaN(d.getTime())) return String(value)
  return d.toLocaleString('fr-FR')
}

function formatDateShort(value) {
  if (!value) return ''
  const d = new Date(value)
  if (Number.isNaN(d.getTime())) return String(value)
  return d.toLocaleDateString('fr-FR')
}

function formatKey(key) {
  return String(key)
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (m) => m.toUpperCase())
}

function objectRows(obj) {
  if (!obj || typeof obj !== 'object') return []
  return Object.entries(obj)
    .filter(([key]) => !['created_at', 'updated_at'].includes(key))
    .map(([key, value]) => row(formatKey(key), value))
}

function normalizeHistoryChanges(entry) {
  const apiChanges = Array.isArray(entry.changements) ? entry.changements : []
  const normalized = apiChanges
    .filter((change) => change && typeof change === 'object')
    .map((change, index) => normalizeHistoryChange(change, index))
    // Une transition sans changement reel (« A → A ») n'apporte rien : elle est masquee.
    .filter((change) => !(change.type === 'statut' && change.ancienne_valeur === change.nouvelle_valeur))

  if (normalized.length) {
    return normalized
  }

  return parseHistoryCommentChanges(entry)
}
function normalizeHistoryChange(change, index) {
  const field = String(change.champ || change.field || `change_${index}`)
  const type = change.type || 'champ'
  const isStatut = type === 'statut' || field === 'statut'

  return {
    key: `${field}-${index}`,
    type,
    champ: field,
    champ_libelle: change.champ_libelle || formatChangeField(field),
    ancienne_valeur: normalizeHistoryDisplayValue(change.ancienne_valeur ?? change.old, isStatut),
    nouvelle_valeur: normalizeHistoryDisplayValue(change.nouvelle_valeur ?? change.new, isStatut),
  }
}

function parseHistoryCommentChanges(entry) {
  const changes = []

  // Une transition de statut n'est listee que si la valeur a reellement change.
  if (entry.ancien_statut || entry.nouveau_statut) {
    const ancien = libelleStatut(entry.ancien_statut)
    const nouveau = libelleStatut(entry.nouveau_statut)
    if (ancien !== nouveau) {
      changes.push({
        key: 'statut-0',
        type: 'statut',
        champ: 'statut',
        champ_libelle: 'Statut',
        ancienne_valeur: ancien,
        nouvelle_valeur: nouveau,
      })
    }
  }

  const comment = String(entry.commentaire || '').trim()
  if (!comment) return changes

  const details = comment.replace(/^Correction admin intervention #[0-9]+\s*\([^)]+\):\s*/i, '')
  details.split(/;\s*/).forEach((part, index) => {
    const match = part.match(/^(.+?):\s*(.*?)\s*->\s*(.*)$/)
    if (!match) return

    changes.push({
      key: `${match[1]}-${index}`,
      type: 'champ',
      champ: match[1],
      champ_libelle: formatChangeField(match[1]),
      ancienne_valeur: normalizeHistoryDisplayValue(match[2]),
      nouvelle_valeur: normalizeHistoryDisplayValue(match[3]),
    })
  })

  return changes
}

function extractContextLabel(commentaire) {
  const match = String(commentaire || '').match(/^Correction admin intervention #([0-9]+)\s*\(([^)]+)\):/i)
  if (!match) return ''
  return `Intervention #${match[1]} - ${match[2]}`
}

function normalizeHistoryDisplayValue(value, isStatut = false) {
  if (value === null || value === undefined || value === '' || value === 'null' || value === 'Vide') {
    return VALEUR_ABSENTE
  }
  if (typeof value === 'boolean') return value ? 'Oui' : 'Non'
  const key = String(value).trim()
  return STATUT_LABELS[key] || (isStatut ? humanizeStatut(key) : key)
}

function formatChangeField(field) {
  const labels = {
    conditions_prealable: 'Conditions prealables',
    plombages_controle: 'Plombages',
    controle_disque: 'Controle disque',
    essais_metrologique: 'Essais metrologiques',
    test_1000m: 'Test 1000m',
    reponses_questions: 'Questions',
    metadata_vai: 'Donnees VAI',
    k_cor: 'K corrige',
    k_ins: 'K installe',
    w_cor: 'W corrige',
    w_ins: 'W installe',
    w_moyen: 'W moyen',
    l_cor_mm: 'L corrige',
    l_ins_mm: 'L installe',
    l_moyen_mm: 'L moyen',
    reponse_ok_nok: 'Reponse OK/NOK',
    reponse_valeur: 'Valeur',
    reponse_texte: 'Texte',
  }

  return String(field)
    .split('.')
    .map((part) => {
      if (labels[part]) return labels[part]
      if (/^[0-9]+$/.test(part)) return `Question ${part}`
      return formatKey(part)
    })
    .join(' / ')
}

function historyTitle(entry) {
  if (entry.changementsLisibles?.length > 1) {
    return `${entry.changementsLisibles.length} modifications detaillees`
  }

  if (entry.changementsLisibles?.length === 1) {
    const change = entry.changementsLisibles[0]
    if (change.type === 'statut') {
      return `${change.ancienne_valeur} → ${change.nouvelle_valeur}`
    }
    return change.champ_libelle
  }

  if (entry.ancien_statut || entry.nouveau_statut) {
    const ancien = libelleStatut(entry.ancien_statut)
    const nouveau = libelleStatut(entry.nouveau_statut)
    return ancien === nouveau ? `Statut inchange : ${nouveau}` : `${ancien} → ${nouveau}`
  }

  return entry.commentaire || 'Evenement enregistre'
}

function historyIcon(entry) {
  const c = String(entry.commentaire || '').toLowerCase()
  if (c.includes('correction')) return 'edit_note'
  if (entry.nouveau_statut === 'validee') return 'verified'
  if (entry.nouveau_statut === 'rejetee') return 'block'
  return 'history'
}

function historyColor(entry) {
  const c = String(entry.commentaire || '').toLowerCase()
  if (c.includes('correction')) return 'orange'
  if (entry.nouveau_statut === 'validee') return 'positive'
  if (entry.nouveau_statut === 'rejetee') return 'negative'
  return 'primary'
}

function hasInterventionData(iv) {
  if (!iv || typeof iv !== 'object') return false
  if (iv.conditions_prealable && typeof iv.conditions_prealable === 'object' && Object.keys(iv.conditions_prealable).length) return true
  if (iv.plombages_controle && typeof iv.plombages_controle === 'object' && Object.keys(iv.plombages_controle).length) return true
  if (iv.controle_disque && typeof iv.controle_disque === 'object' && Object.keys(iv.controle_disque).length) return true
  if (iv.essais_metrologique && typeof iv.essais_metrologique === 'object' && Object.keys(iv.essais_metrologique).length) return true
  if (iv.test_1000m && typeof iv.test_1000m === 'object' && Object.keys(iv.test_1000m).length) return true
  if (Array.isArray(iv.reponses_questions) && iv.reponses_questions.length) return true
  if (iv.observations_generales && String(iv.observations_generales).trim()) return true
  if (iv.lieu_controle && String(iv.lieu_controle).trim()) return true
  if (iv.temperature_controle !== null && iv.temperature_controle !== undefined && iv.temperature_controle !== '') return true
  return false
}

function interventionIcon(iv) {
  const t = String(iv.type_intervention || '').toLowerCase()
  if (t === 'installation') return 'build'
  if (t === 'vp') return 'verified'
  return 'fact_check'
}

const TECH_ROLE_LABELS = {
  installateur: 'Installateur',
  verificateur: 'Vérificateur',
  rts: 'RTC',
  sous_rts: 'S-RTC',
  admin: 'Administrateur',
  dv: 'ADV',
  super_admin: 'Super Admin',
  signature_client: 'Signature client',
}

function techRoleLabel(iv) {
  const raw = iv.technicien?.role_label || iv.technicien?.role
  if (!raw) return ''
  const key = String(raw).toLowerCase()
  return TECH_ROLE_LABELS[key] || String(raw)
}

function interventionTitle(iv) {
  return `Intervention #${iv.id} · ${String(iv.type_intervention || '').toUpperCase()} · phase ${iv.phase ?? '—'}`
}

function interventionCaption(iv, sectionKey) {
  const tech = iv.technicien?.nom || 'Technicien non defini'
  const role = techRoleLabel(iv)
  let when = formatDateShort(iv.date_intervention)
  if (iv.heure_debut && iv.heure_fin) {
    when += ` · ${iv.heure_debut} → ${iv.heure_fin}`
  } else if (iv.heure_debut) {
    when += ` · dès ${iv.heure_debut}`
  } else if (iv.heure_fin) {
    when += ` · jusqu'à ${iv.heure_fin}`
  }
  const mismatch = sectionKey && interventionRoleMismatch(iv, sectionKey) ? '⚠ ' : ''
  return `${mismatch}${tech}${role ? ` (${role})` : ''} · ${when}`
}

function interventionSections(iv) {
  const em = iv.essais_metrologique || {}
  const sections = [
    {
      title: 'General',
      rows: [
        row('Date intervention', formatDate(iv.date_intervention)),
        row('Technicien', iv.technicien?.nom),
        row('Role', iv.technicien?.role_label || iv.technicien?.role),
        row('Temperature', iv.temperature_controle),
        row('Lieu controle', iv.lieu_controle),
        row('Observations', iv.observations_generales),
      ].filter((r) => r.value !== null && r.value !== undefined && r.value !== ''),
    },
    {
      title: 'Essais metrologiques',
      rows: [
        row('L moyen', em.l_moyen_mm),
        row('L ins', em.l_ins_mm),
        row('L cor', em.l_cor_mm),
        row('W1', em.w1),
        row('W2', em.w2),
        row('W3', em.w3),
        row('W moyen', em.w_moyen),
        row('W ins', em.w_ins),
        row('W cor', em.w_cor),
        row('K ins', em.k_ins),
        row('K cor', em.k_cor),
      ].filter((r) => r.value !== null && r.value !== undefined && r.value !== ''),
    },
    {
      title: 'Controle disque',
      rows: objectRows(iv.controle_disque),
    },
    {
      title: 'Conditions prealables',
      rows: objectRows(iv.conditions_prealable),
    },
    {
      title: 'Plombages',
      rows: objectRows(iv.plombages_controle),
    },
    {
      title: 'Test 1000m',
      rows: objectRows(iv.test_1000m),
    },
  ]
  return sections.filter((s) => s.rows.length)
}
</script>

<style scoped>
.demande-history-page {
  max-width: 1440px;
  margin: 0 auto;
}

/* Hero Card */
.history-hero-card {
  background: linear-gradient(135deg, rgba(30, 41, 59, 0.95) 0%, rgba(15, 23, 42, 0.98) 100%);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 16px;
  padding: 24px 28px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25), 0 8px 10px -6px rgba(0, 0, 0, 0.2);
}

.hero-badge {
  border-radius: 6px;
  letter-spacing: 0.5px;
}

.history-hero-title {
  font-size: 1.75rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
}

.history-hero-sub {
  font-size: 0.92rem;
  max-width: 720px;
  line-height: 1.45;
}

.history-search {
  border-radius: 14px;
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.body--dark .history-search {
  background: rgba(30, 41, 59, 0.7);
  border-color: rgba(255, 255, 255, 0.08);
}

.history-panel {
  background: rgba(255, 255, 255, 0.96);
}

.history-critere-select {
  min-width: 250px;
  width: 100%;
}

@media (max-width: 599px) {
  .history-critere-select {
    min-width: 0;
  }
}

.history-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.history-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 14px;
}

.history-grid--compact {
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
}

.history-section {
  border: 1px solid rgba(15, 23, 42, 0.12);
  border-radius: 8px;
  overflow: hidden;
}

.history-section__title {
  background: #1f3f68;
  color: white;
  font-weight: 700;
  padding: 8px 10px;
}

.history-workflow-head {
  background: #eef2f7;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
}

.workflow-title {
  font-weight: 600;
  color: #334155;
}

.workflow-count {
  font-size: 12px;
  padding: 2px 8px;
  border-radius: 999px;
  border: 1px solid rgba(15, 23, 42, 0.25);
  color: #475569;
}

.workflow-icon--installer {
  color: #6d28d9;
}

.workflow-icon--verificateur {
  color: #0f766e;
}

.history-nonconform {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}

.history-deleted {
  background: #fff1f2;
  border: 1px solid #fecdd3;
  color: #881337;
}

.history-qa {
  display: grid;
  gap: 8px;
}

.history-qa-row {
  border: 1px solid rgba(15, 23, 42, 0.1);
  border-left-width: 4px;
  border-radius: 8px;
  background: #ffffff;
  padding: 8px 10px;
}

.history-qa-row--ok {
  border-left-color: #16a34a;
}

.history-qa-row--nok {
  border-left-color: #dc2626;
  background: #fef2f2;
}

.history-qa-row--none {
  border-left-color: #94a3b8;
}

.history-qa-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}

.history-qa-q {
  font-size: 13px;
  font-weight: 600;
  color: #0f172a;
}

.history-qa-details {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 16px;
  margin-top: 6px;
  font-size: 12.5px;
  color: #475569;
}

.history-lwk {
  display: grid;
  gap: 8px;
}

.history-lwk-row {
  border: 1px solid rgba(15, 23, 42, 0.1);
  border-left-width: 4px;
  border-left-color: #6d28d9;
  border-radius: 8px;
  background: #ffffff;
  padding: 8px 10px;
}

.history-lwk-head {
  margin-bottom: 6px;
}

.history-lwk-values {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
  align-items: center;
  gap: 8px;
}

.history-lwk-box {
  min-width: 0;
  border-radius: 6px;
  padding: 6px 10px;
  font-size: 13px;
}

.history-lwk-box span {
  display: block;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  margin-bottom: 2px;
}

.history-lwk-box--old {
  background: #fff1f2;
  color: #9f1239;
}

.history-lwk-box--new {
  background: #ecfdf5;
  color: #166534;
}

.history-qa-expansion {
  border: 1px solid rgba(15, 23, 42, 0.1);
  border-radius: 8px;
  overflow: hidden;
}

.history-qa-header {
  background: #f1f5f9;
  font-weight: 600;
}

body.body--dark .history-qa-expansion {
  border-color: rgba(148, 163, 184, 0.25);
}

body.body--dark .history-qa-header {
  background: #1f2937;
}

/* --- Visionneuse zoom --- */
.pv-stage {
  position: relative;
  width: 100%;
  height: 100vh;
  background: #0b1220;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  cursor: grab;
}

.pv-stage:active {
  cursor: grabbing;
}

.pv-img {
  max-width: 94%;
  max-height: 92%;
  transform-origin: center center;
  user-select: none;
  box-shadow: 0 10px 50px rgba(0, 0, 0, 0.55);
  border-radius: 4px;
}

.pv-toolbar {
  position: absolute;
  top: 14px;
  right: 16px;
  display: flex;
  align-items: center;
  gap: 8px;
  z-index: 10;
}

.pv-scale {
  font-size: 12px;
  padding: 4px 8px;
}

.pv-hint {
  position: absolute;
  bottom: 14px;
  left: 50%;
  transform: translateX(-50%);
  color: rgba(255, 255, 255, 0.65);
  font-size: 12px;
  pointer-events: none;
}

.history-photo-zoom-hint {
  position: absolute;
  top: 6px;
  right: 6px;
  opacity: 0.85;
  font-size: 11px;
}

.history-kv {
  display: grid;
  grid-template-columns: minmax(110px, 42%) 1fr;
  gap: 10px;
  padding: 7px 10px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
  font-size: 13px;
}

.history-kv span {
  color: #64748b;
}

.history-kv strong {
  color: #0f172a;
  overflow-wrap: anywhere;
}

.history-entry-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 10px;
}

.history-change-list {
  display: grid;
  gap: 10px;
}

.history-change-card {
  border: 1px solid rgba(15, 23, 42, 0.1);
  border-radius: 8px;
  background: #ffffff;
  overflow: hidden;
}

.history-change-field {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  background: #f1f5f9;
  color: #0f172a;
  font-size: 13px;
  font-weight: 700;
}

.history-change-values {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
  align-items: stretch;
  gap: 8px;
  padding: 10px;
}

.history-change-value {
  min-width: 0;
  border-radius: 6px;
  padding: 8px 10px;
  border: 1px solid transparent;
}

.history-change-value span {
  display: block;
  margin-bottom: 4px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
}

.history-change-value strong {
  display: block;
  overflow-wrap: anywhere;
  font-size: 14px;
}

.history-change-value--old {
  background: #fff1f2;
  border-color: #fecdd3;
  color: #9f1239;
}

.history-change-value--new {
  background: #ecfdf5;
  border-color: #bbf7d0;
  color: #166534;
}

.history-change-arrow {
  align-self: center;
  color: #64748b;
}

.history-entry-comment,
.history-json {
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 10px;
  margin: 0;
  color: #0f172a;
  font-size: 12px;
  line-height: 1.5;
}

.history-json {
  max-height: 520px;
  overflow: auto;
}

.history-photos-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 12px;
}

.history-photo-card {
  display: block;
  border: 1px solid rgba(15, 23, 42, 0.12);
  border-radius: 8px;
  overflow: hidden;
  text-decoration: none;
  transition: box-shadow 0.15s;
}

.history-photo-card:hover {
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.history-photo-img {
  height: 120px;
  width: 100%;
}

.history-photo-error {
  height: 120px;
  background: #f1f5f9;
  color: #94a3b8;
}

.history-photo-placeholder {
  height: 120px;
  background: #f1f5f9;
  color: #94a3b8;
}

.history-photo-label {
  padding: 6px 8px;
  font-size: 12px;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  background: #fff;
}

@media (max-width: 700px) {
  .history-change-values {
    grid-template-columns: 1fr;
  }

  .history-change-arrow {
    justify-self: center;
    transform: rotate(90deg);
  }
}

body.body--dark .history-search,
body.body--dark .history-panel {
  background: rgba(15, 23, 42, 0.94);
}

body.body--dark .history-section {
  border-color: rgba(148, 163, 184, 0.25);
}

body.body--dark .history-workflow-head {
  background: rgba(148, 163, 184, 0.1);
  border-bottom-color: rgba(148, 163, 184, 0.2);
}

body.body--dark .workflow-title {
  color: #cbd5e1;
}

body.body--dark .workflow-count {
  border-color: rgba(148, 163, 184, 0.45);
  color: #94a3b8;
}

body.body--dark .workflow-icon--installer {
  color: #c4b5fd;
}

body.body--dark .workflow-icon--verificateur {
  color: #5eead4;
}

body.body--dark .history-nonconform {
  background: rgba(127, 29, 29, 0.28);
  border-color: rgba(248, 113, 113, 0.35);
  color: #fecaca;
}

body.body--dark .history-deleted {
  background: rgba(136, 19, 55, 0.3);
  border-color: rgba(244, 114, 182, 0.4);
  color: #fbcfe8;
}

body.body--dark .history-qa-row {
  background: #111827;
  border-color: rgba(148, 163, 184, 0.25);
}

body.body--dark .history-qa-q {
  color: #e2e8f0;
}

body.body--dark .history-qa-details {
  color: #94a3b8;
}

body.body--dark .history-qa-row--nok {
  background: rgba(127, 29, 29, 0.22);
}

body.body--dark .history-lwk-row {
  background: #111827;
  border-color: rgba(148, 163, 184, 0.25);
}

body.body--dark .history-lwk-box--old {
  background: rgba(127, 29, 29, 0.32);
  color: #fecaca;
}

body.body--dark .history-lwk-box--new {
  background: rgba(20, 83, 45, 0.32);
  color: #bbf7d0;
}

body.body--dark .history-kv {
  border-top-color: rgba(148, 163, 184, 0.16);
}

body.body--dark .history-kv span {
  color: #94a3b8;
}

body.body--dark .history-kv strong {
  color: #e2e8f0;
}

body.body--dark .history-change-card {
  background: #111827;
  border-color: rgba(148, 163, 184, 0.25);
}

body.body--dark .history-change-field {
  background: #1f2937;
  color: #e2e8f0;
}

body.body--dark .history-change-value--old {
  background: rgba(127, 29, 29, 0.32);
  border-color: rgba(248, 113, 113, 0.34);
  color: #fecaca;
}

body.body--dark .history-change-value--new {
  background: rgba(20, 83, 45, 0.32);
  border-color: rgba(74, 222, 128, 0.34);
  color: #bbf7d0;
}

body.body--dark .history-entry-comment,
body.body--dark .history-json {
  background: #0f172a;
  border-color: #334155;
  color: #e2e8f0;
}

body.body--dark .history-photo-card {
  border-color: rgba(148, 163, 184, 0.25);
}

body.body--dark .history-photo-label {
  background: #1e293b;
  color: #e2e8f0;
}

body.body--dark .history-photo-error {
  background: #1e293b;
  color: #64748b;
}

body.body--dark .history-photo-placeholder {
  background: #1e293b;
  color: #64748b;
}
</style>
