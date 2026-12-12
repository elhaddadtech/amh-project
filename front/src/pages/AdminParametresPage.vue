<template>
  <div class="admin-parametres-page">
    <!-- En-tête de la page -->
    <div class="row items-center justify-between q-mb-md flex-wrap q-gutter-y-sm">
      <div class="row items-center q-gutter-sm">
        <q-avatar color="primary" text-color="white" icon="tune" size="42px" class="header-avatar" />
        <div>
          <div class="text-h6 text-weight-bold page-title">Paramètres d'administration</div>
          <div class="text-caption text-secondary">
            Gestion des référentiels techniques, questions d'inspection, matériels et configuration système
          </div>
        </div>
      </div>

      <div class="row items-center q-gutter-sm">
        <q-btn
          flat
          round
          dense
          color="primary"
          icon="refresh"
          class="action-refresh-btn"
          @click="refreshAdminData"
        >
          <q-tooltip>Actualiser tous les référentiels</q-tooltip>
        </q-btn>
      </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="row q-col-gutter-sm q-mb-md">
      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card" clickable @click="tab = 'q'">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Questions</div>
              <div class="kpi-value text-primary">{{ questions.length }}</div>
            </div>
            <q-avatar color="primary" text-color="white" icon="quiz" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card" clickable @click="tab = 'm'">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Matériels</div>
              <div class="kpi-value text-secondary">{{ materiels.length }}</div>
            </div>
            <q-avatar color="secondary" text-color="white" icon="build" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card" clickable @click="tab = 'pneus'">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Marques Pneu</div>
              <div class="kpi-value text-teal-8">{{ marquesPneu.length }}</div>
            </div>
            <q-avatar color="teal" text-color="white" icon="tire_repair" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card" clickable @click="tab = 'chrono'">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Réf. Chrono</div>
              <div class="kpi-value text-amber-9">{{ chronoManage.marques?.length || 0 }}</div>
            </div>
            <q-avatar color="warning" text-color="white" icon="speed" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Segmented Navigation Tabs -->
    <div class="segmented-tabs-wrapper q-mb-md">
      <q-tabs
        v-model="tab"
        dense
        no-caps
        inline-label
        class="segmented-tabs"
        active-color="white"
        active-bg-color="primary"
        indicator-color="transparent"
      >
        <q-tab name="q" class="segmented-tab">
          <template #default>
            <div class="row items-center no-wrap q-gutter-xs">
              <q-icon name="quiz" size="18px" />
              <span class="text-weight-medium">Questions</span>
              <q-badge color="grey-3" text-color="grey-9" rounded class="q-ml-xs tab-count-badge">
                {{ questions.length }}
              </q-badge>
            </div>
          </template>
        </q-tab>

        <q-tab name="m" class="segmented-tab">
          <template #default>
            <div class="row items-center no-wrap q-gutter-xs">
              <q-icon name="build" size="18px" />
              <span class="text-weight-medium">Matériels</span>
              <q-badge color="grey-3" text-color="grey-9" rounded class="q-ml-xs tab-count-badge">
                {{ materiels.length }}
              </q-badge>
            </div>
          </template>
        </q-tab>

        <q-tab name="pneus" class="segmented-tab">
          <template #default>
            <div class="row items-center no-wrap q-gutter-xs">
              <q-icon name="tire_repair" size="18px" />
              <span class="text-weight-medium">Marques pneu</span>
              <q-badge color="grey-3" text-color="grey-9" rounded class="q-ml-xs tab-count-badge">
                {{ marquesPneu.length }}
              </q-badge>
            </div>
          </template>
        </q-tab>

        <q-tab name="chrono" class="segmented-tab">
          <template #default>
            <div class="row items-center no-wrap q-gutter-xs">
              <q-icon name="speed" size="18px" />
              <span class="text-weight-medium">Réf. chrono</span>
            </div>
          </template>
        </q-tab>

        <q-tab name="reports" class="segmented-tab">
          <template #default>
            <div class="row items-center no-wrap q-gutter-xs">
              <q-icon name="cached" size="18px" />
              <span class="text-weight-medium">Cache rapports</span>
            </div>
          </template>
        </q-tab>
      </q-tabs>
    </div>

  <q-tab-panels v-model="tab" animated>
    <q-tab-panel name="q" class="q-pa-none">
      <q-card flat bordered class="admin-ref-card">
        <q-item class="admin-ref-card-head">
          <q-item-section avatar>
            <q-avatar rounded color="primary" text-color="white" icon="quiz" />
          </q-item-section>
          <q-item-section>
            <q-item-label class="text-subtitle1 text-weight-medium">Questions</q-item-label>
            <q-item-label caption class="text-grey-7">Liste des questions, regroupées par rubrique (Installation, VAI, VP), tri par ordre.</q-item-label>
          </q-item-section>
          <q-item-section side>
            <q-btn color="primary" unelevated no-caps dense icon="add" label="Ajouter" @click="openQ(null)" />
          </q-item-section>
        </q-item>
        <q-separator />
        <q-card-section class="q-py-sm">
          <div class="row q-col-gutter-sm items-end admin-ref-filters">
            <div class="col-12 col-md-5">
              <q-input
                v-model="filterQSearch"
                dense
                outlined
                clearable
                debounce="200"
                placeholder="Texte, type de réponse, ordre…"
                label="Rechercher"
              >
                <template #prepend>
                  <q-icon name="search" class="text-grey-6" />
                </template>
              </q-input>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
              <q-select
                v-model="filterQCategory"
                :options="questionFilterCategoryOptions"
                emit-value
                map-options
                dense
                outlined
                clearable
                label="Rubrique"
              />
            </div>
            <div class="col-12 col-sm-6 col-md-4">
              <q-btn-toggle
                v-model="filterQActif"
                spread
                no-caps
                dense
                toggle-color="primary"
                color="grey-4"
                text-color="grey-9"
                :options="filterActifToggleOptions"
                class="full-width"
              />
            </div>
            <div class="col-12 row items-center q-gutter-x-sm q-pt-xs">
              <div v-if="questionFilterSummary" class="text-caption text-grey-7 col">
                {{ questionFilterSummary }}
              </div>
              <q-btn
                v-if="questionFiltersActive"
                flat
                dense
                no-caps
                color="primary"
                icon="filter_alt_off"
                label="Réinitialiser"
                @click="resetQuestionFilters"
              />
            </div>
          </div>
        </q-card-section>
        <q-separator />
        <div class="admin-list-wrap">
          <q-skeleton v-if="loadingQuestions && !questions.length" type="rect" height="220px" class="q-ma-md" />
          <div v-else-if="questions.length && !questionsGrouped.length" class="q-pa-lg text-center">
            <q-icon name="search_off" size="48px" color="grey-4" class="q-mb-sm" />
            <div class="text-body1 text-grey-6">Aucune question ne correspond à ces filtres.</div>
            <div class="text-caption text-grey-5 q-mt-xs">Modifiez la recherche ou réinitialisez les filtres.</div>
          </div>
          <div v-else class="q-pa-sm">
            <template v-for="g in questionsGrouped" :key="g.key">
              <div class="admin-ref-group-header row items-center q-gutter-sm q-mt-md q-mb-sm">
                <q-icon :name="g.key === 'INSTALLATION' ? 'build' : g.key === 'VAI' ? 'verified' : g.key === 'VP' ? 'directions_car' : 'help_outline'" size="18px" color="primary" />
                <span class="text-weight-bold text-primary text-uppercase" style="letter-spacing: 0.04em; font-size: 0.8rem;">{{ g.label }}</span>
                <q-badge outline color="primary" class="text-weight-medium">{{ g.count }}</q-badge>
              </div>
              <div class="row q-col-gutter-sm q-mb-sm">
                <div v-for="x in g.items" :key="x.id" class="col-12">
                  <q-card flat bordered class="admin-ref-item-card">
                    <q-card-section class="row items-center no-wrap q-py-sm q-px-md">
                      <div class="admin-ref-item-order q-mr-md">
                        <q-badge :color="isActiveRow(x) ? 'primary' : 'grey-6'" rounded class="text-weight-bold" style="width: 28px; height: 28px; line-height: 28px; font-size: 0.85rem; text-align: center; padding: 0;">
                          {{ x.ordre }}
                        </q-badge>
                      </div>
                      <div class="col">
                        <div class="text-body2 text-weight-medium">{{ x.question_text }}</div>
                        <div class="text-caption text-grey-6 q-mt-xs row items-center q-gutter-x-sm">
                          <span><q-icon name="label" size="12px" class="q-mr-xs" />{{ x.type_reponse }}</span>
                          <q-badge v-if="isSuperAdminQuestions" outline :color="(x.type || 'refus') === 'nok' ? 'orange-8' : 'negative'" :label="(x.type || 'refus') === 'nok' ? 'NOK' : 'Refus'" />
                        </div>
                      </div>
                      <q-chip
                        dense
                        square
                        size="sm"
                        :color="isActiveRow(x) ? 'positive' : 'grey-5'"
                        text-color="white"
                        :icon="isActiveRow(x) ? 'check_circle' : 'visibility_off'"
                        class="q-mr-sm"
                      >
                        {{ isActiveRow(x) ? 'Actif' : 'Inactif' }}
                      </q-chip>
                      <q-btn flat dense round icon="edit" size="sm" color="primary" @click="openQ(x)">
                        <q-tooltip>Modifier</q-tooltip>
                      </q-btn>
                      <q-btn flat dense round icon="delete" size="sm" color="negative" @click="delQ(x)">
                        <q-tooltip>Supprimer</q-tooltip>
                      </q-btn>
                    </q-card-section>
                  </q-card>
                </div>
              </div>
            </template>
            <div v-if="!questions.length" class="q-pa-lg text-center">
              <q-icon name="quiz" size="56px" color="grey-3" class="q-mb-sm" />
              <div class="text-body1 text-grey-5">Aucune question disponible.</div>
              <div class="text-caption text-grey-4 q-mt-xs">Cliquez sur « Ajouter » pour créer la première question.</div>
            </div>
          </div>
        </div>
      </q-card>
    </q-tab-panel>
    <q-tab-panel name="m" class="q-pa-none">
      <q-card flat bordered class="admin-ref-card">
        <q-item class="admin-ref-card-head">
          <q-item-section avatar>
            <q-avatar rounded color="secondary" text-color="white" icon="build" />
          </q-item-section>
          <q-item-section>
            <q-item-label class="text-subtitle1 text-weight-medium">Matériels</q-item-label>
            <q-item-label caption class="text-grey-7">Référentiel par type (électronique / mécanique), puis actifs et inactifs ; tri par code AMH.</q-item-label>
          </q-item-section>
          <q-item-section side>
            <q-btn color="primary" unelevated no-caps dense icon="add" label="Ajouter" @click="openM(null)" />
          </q-item-section>
        </q-item>
        <q-separator />
        <q-card-section class="q-py-sm">
          <div class="row q-col-gutter-sm items-end admin-ref-filters">
            <div class="col-12 col-md-5">
              <q-input
                v-model="filterMSearch"
                dense
                outlined
                clearable
                debounce="200"
                placeholder="Code AMH, désignation…"
                label="Rechercher"
              >
                <template #prepend>
                  <q-icon name="search" class="text-grey-6" />
                </template>
              </q-input>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
              <q-select
                v-model="filterMCategory"
                :options="materielFilterCategoryOptions"
                emit-value
                map-options
                dense
                outlined
                clearable
                label="Type"
              />
            </div>
            <div class="col-12 col-sm-6 col-md-4">
              <q-btn-toggle
                v-model="filterMActif"
                spread
                no-caps
                dense
                toggle-color="primary"
                color="grey-4"
                text-color="grey-9"
                :options="filterActifToggleOptions"
                class="full-width"
              />
            </div>
            <div class="col-12 row items-center q-gutter-x-sm q-pt-xs">
              <div v-if="materielFilterSummary" class="text-caption text-grey-7 col">
                {{ materielFilterSummary }}
              </div>
              <q-btn
                v-if="materielFiltersActive"
                flat
                dense
                no-caps
                color="primary"
                icon="filter_alt_off"
                label="Réinitialiser"
                @click="resetMaterielFilters"
              />
            </div>
          </div>
        </q-card-section>
        <q-separator />
        <div class="admin-list-wrap">
          <q-skeleton v-if="loadingMateriels && !materiels.length" type="rect" height="220px" class="q-ma-md" />
          <div v-else-if="materiels.length && !materielsGrouped.length" class="q-pa-lg text-center">
            <q-icon name="search_off" size="48px" color="grey-4" class="q-mb-sm" />
            <div class="text-body1 text-grey-6">Aucun matériel ne correspond à ces filtres.</div>
            <div class="text-caption text-grey-5 q-mt-xs">Modifiez la recherche ou réinitialisez les filtres.</div>
          </div>
          <div v-else class="q-pa-sm">
            <template v-for="g in materielsGrouped" :key="g.key">
              <div class="admin-ref-group-header row items-center q-gutter-sm q-mt-md q-mb-sm">
                <q-icon :name="g.key === 'electronique' ? 'memory' : g.key === 'mécanique' ? 'settings' : 'category'" size="18px" color="secondary" />
                <span class="text-weight-bold text-secondary text-uppercase" style="letter-spacing: 0.04em; font-size: 0.8rem;">{{ g.label }}</span>
                <q-badge outline color="secondary" class="text-weight-medium">{{ g.totalCount }}</q-badge>
              </div>
              <template v-for="sec in g.sections" :key="`${g.key}-${sec.key}`">
                <div v-if="sec.items.length" class="text-caption text-grey-5 text-weight-medium q-ml-sm q-mb-xs" style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em;">
                  {{ sec.label }}
                </div>
                <div class="row q-col-gutter-sm q-mb-sm">
                  <div v-for="x in sec.items" :key="x.id" class="col-12">
                    <q-card flat bordered class="admin-ref-item-card">
                      <q-card-section class="row items-center no-wrap q-py-sm q-px-md">
                        <q-avatar rounded :color="isActiveRow(x) ? 'secondary' : 'grey-5'" text-color="white" size="36px" icon="memory" class="q-mr-md" />
                        <div class="col">
                          <div class="text-body2 text-weight-medium">{{ x.code_amh }}</div>
                          <div class="text-caption text-grey-6 q-mt-xs">{{ x.designation }}</div>
                        </div>
                        <q-chip
                          dense
                          square
                          size="sm"
                          :color="isActiveRow(x) ? 'positive' : 'grey-5'"
                          text-color="white"
                          :icon="isActiveRow(x) ? 'check_circle' : 'visibility_off'"
                          class="q-mr-sm"
                        >
                          {{ isActiveRow(x) ? 'Actif' : 'Inactif' }}
                        </q-chip>
                        <q-btn flat dense round icon="edit" size="sm" color="secondary" @click="openM(x)">
                          <q-tooltip>Modifier</q-tooltip>
                        </q-btn>
                        <q-btn flat dense round icon="delete" size="sm" color="negative" @click="delM(x)">
                          <q-tooltip>Supprimer</q-tooltip>
                        </q-btn>
                      </q-card-section>
                    </q-card>
                  </div>
                </div>
              </template>
            </template>
            <div v-if="!materiels.length" class="q-pa-lg text-center">
              <q-icon name="build" size="56px" color="grey-3" class="q-mb-sm" />
              <div class="text-body1 text-grey-5">Aucun matériel disponible.</div>
              <div class="text-caption text-grey-4 q-mt-xs">Cliquez sur « Ajouter » pour créer le premier matériel.</div>
            </div>
          </div>
        </div>
      </q-card>
    </q-tab-panel>
    <q-tab-panel name="pneus" class="q-pa-none">
      <q-card flat bordered class="admin-ref-card">
        <q-item class="admin-ref-card-head">
          <q-item-section avatar>
            <q-avatar rounded color="teal" text-color="white" icon="tire_repair" />
          </q-item-section>
          <q-item-section>
            <q-item-label class="text-subtitle1 text-weight-medium">Marques pneu</q-item-label>
            <q-item-label caption class="text-grey-7">
              Liste utilisée dans les fiches installateur et vérificateur (select « Marque pneu »).
            </q-item-label>
          </q-item-section>
          <q-item-section side>
            <q-btn color="primary" unelevated no-caps dense icon="add" label="Ajouter" @click="openMp(null)" />
          </q-item-section>
        </q-item>
        <q-separator />
        <q-skeleton v-if="loadingMarquesPneu && !marquesPneu.length" type="rect" height="220px" class="q-ma-md" />
        <div v-else-if="!marquesPneu.length" class="q-pa-lg text-center">
          <q-icon name="tire_repair" size="56px" color="grey-3" class="q-mb-sm" />
          <div class="text-body1 text-grey-5">Aucune marque pneu disponible.</div>
          <div class="text-caption text-grey-4 q-mt-xs">Cliquez sur « Ajouter » pour créer la première marque.</div>
        </div>
        <div v-else class="q-pa-sm">
          <div class="row q-col-gutter-sm">
            <div v-for="row in marquesPneu" :key="row.id" class="col-12">
              <q-card flat bordered class="admin-ref-item-card">
                <q-card-section class="row items-center no-wrap q-py-sm q-px-md">
                  <div class="admin-ref-item-order q-mr-md">
                    <q-badge :color="row.actif ? 'teal' : 'grey-6'" rounded class="text-weight-bold" style="width: 28px; height: 28px; line-height: 28px; font-size: 0.85rem; text-align: center; padding: 0;">
                      {{ row.ordre ?? 0 }}
                    </q-badge>
                  </div>
                  <q-avatar rounded :color="row.actif ? 'teal' : 'grey-5'" text-color="white" size="36px" icon="tire_repair" class="q-mr-md" />
                  <div class="col">
                    <div class="text-body2 text-weight-medium">{{ row.libelle }}</div>
                  </div>
                  <q-chip
                    dense
                    square
                    size="sm"
                    :color="row.actif ? 'positive' : 'grey-5'"
                    text-color="white"
                    :icon="row.actif ? 'check_circle' : 'visibility_off'"
                    class="q-mr-sm"
                  >
                    {{ row.actif ? 'Active' : 'Inactive' }}
                  </q-chip>
                  <q-toggle
                    dense
                    color="positive"
                    :model-value="!(row.actif === false || row.actif === 0 || row.actif === '0')"
                    @update:model-value="(val) => patchMpActif(row, val)"
                    class="q-mr-sm"
                  />
                  <q-btn flat dense round icon="edit" size="sm" color="teal" @click="openMp(row)">
                    <q-tooltip>Modifier</q-tooltip>
                  </q-btn>
                  <q-btn flat dense round icon="delete" size="sm" color="negative" @click="delMp(row)">
                    <q-tooltip>Supprimer</q-tooltip>
                  </q-btn>
                </q-card-section>
              </q-card>
            </div>
          </div>
        </div>
      </q-card>
    </q-tab-panel>
    <q-tab-panel name="chrono" class="q-pa-none chrono-ref-panel">
      <div class="chrono-ref-page">
        <q-banner rounded class="chrono-ref-banner q-mb-lg">
          <template #avatar>
            <q-icon name="tips_and_updates" color="amber-8" size="28px" />
          </template>
          <div class="text-subtitle2 text-weight-medium">Même logique que les listes du wizard</div>
          <div class="text-body2 q-mt-xs text-grey-7">
            Chaque ligne correspond à une <strong>option de select</strong> (ou à une marque qui regroupe deux listes).
            <strong>Affiché</strong> = visible dans le formulaire « Information chronotachygraphe ».
            <strong>Masqué</strong> = retiré des selects, sans effacer les données déjà enregistrées.
          </div>
        </q-banner>

        <div class="row q-col-gutter-lg">
          <!-- Bloc V max : visuel type « liste du select » -->
          <div class="col-12 col-lg-5">
            <q-card flat bordered class="chrono-ref-card">
              <q-item class="chrono-ref-card-head">
                <q-item-section avatar>
                  <q-avatar rounded color="primary" text-color="white" icon="speed" />
                </q-item-section>
                <q-item-section>
                  <q-item-label class="text-subtitle1 text-weight-medium">Vitesse max.</q-item-label>
                  <q-item-label caption class="text-grey-7">Équivalent du menu « V max (km/h) » dans le wizard</q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-btn color="primary" unelevated no-caps dense icon="add" label="Valeur" @click="openVmax(null)" />
                </q-item-section>
              </q-item>
              <q-separator />
              <q-table
                flat
                dense
                hide-pagination
                :rows="chronoManage.v_max_options"
                :columns="vmaxColumns"
                row-key="id"
                class="chrono-ref-table"
                no-data-label="Aucune valeur — ajoutez au moins une entrée pour le wizard."
              >
                <template #body-cell-valeur="{ row }">
                  <q-td>
                    <span class="text-weight-medium">{{ row.valeur }}</span>
                    <span class="text-grey-6 q-ml-xs">km/h</span>
                  </q-td>
                </template>
                <template #body-cell-vis="{ row }">
                  <q-td class="text-center">
                    <div class="column items-center no-wrap q-gutter-xs">
                      <q-chip
                        dense
                        square
                        size="sm"
                        :color="row.actif ? 'positive' : 'grey-8'"
                        text-color="white"
                        :icon="row.actif ? 'check_circle' : 'visibility_off'"
                      >
                        {{ row.actif ? 'Dans le select' : 'Masquée' }}
                      </q-chip>
                      <q-toggle
                        dense
                        color="positive"
                        :model-value="row.actif"
                        @update:model-value="(val) => patchVmaxActif(row, val)"
                      />
                    </div>
                  </q-td>
                </template>
                <template #body-cell-actions="{ row }">
                  <q-td class="text-right">
                    <q-btn flat round dense icon="edit" @click="openVmax(row)"><q-tooltip>Modifier</q-tooltip></q-btn>
                    <q-btn flat round dense icon="delete" color="negative" @click="delVmax(row)"><q-tooltip>Supprimer</q-tooltip></q-btn>
                  </q-td>
                </template>
              </q-table>
            </q-card>
          </div>

          <!-- Bloc marques : accordéon = une marque = un « groupe » comme dans le formulaire -->
          <div class="col-12 col-lg-7">
            <q-card flat bordered class="chrono-ref-card">
              <q-item class="chrono-ref-card-head chrono-ref-card-head--secondary">
                <q-item-section avatar>
                  <q-avatar rounded color="secondary" text-color="white" icon="precision_manufacturing" />
                </q-item-section>
                <q-item-section>
                  <q-item-label class="text-subtitle1 text-weight-medium">Marques & listes liées</q-item-label>
                  <q-item-label caption class="text-grey-7">
                    Après choix de la marque, le wizard propose deux listes (type + homologation) — comme ci-dessous
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-btn color="secondary" unelevated no-caps dense icon="add" label="Marque" @click="openMarque(null)" />
                </q-item-section>
              </q-item>
              <q-separator />
              <q-list separator class="chrono-ref-exp-list">
                <q-expansion-item
                  v-for="m in chronoManage.marques"
                  :key="m.id"
                  group="chrono-marques"
                  dense
                  switch-toggle-side
                  class="chrono-ref-expansion"
                >
                  <template #header="props">
                    <q-item-section avatar>
                      <q-avatar rounded color="grey-8" text-color="white" icon="label" size="36px" />
                    </q-item-section>
                    <q-item-section>
                      <q-item-label class="text-weight-medium">{{ m.libelle }}</q-item-label>
                      <q-item-label caption>
                        <q-badge color="blue-grey-3" text-color="grey-9" class="q-mr-xs">{{ m.types?.length || 0 }} types</q-badge>
                        <q-badge color="blue-grey-3" text-color="grey-9">{{ m.homologations?.length || 0 }} homolog.</q-badge>
                        <span class="text-grey-6 q-ml-sm">ordre {{ m.ordre }}</span>
                      </q-item-label>
                    </q-item-section>
                    <q-item-section side top>
                      <div class="row items-center no-wrap q-gutter-x-xs">
                        <div class="row items-center no-wrap" @click.stop>
                          <q-chip
                            dense
                            size="sm"
                            :color="m.actif ? 'positive' : 'grey-8'"
                            text-color="white"
                            :icon="m.actif ? 'check_circle' : 'visibility_off'"
                          >
                            {{ m.actif ? 'Dans le select' : 'Masquée' }}
                          </q-chip>
                          <q-toggle
                            dense
                            color="positive"
                            :model-value="m.actif"
                            @update:model-value="(val) => patchMarqueActif(m, val)"
                          />
                          <q-btn flat round dense icon="edit" @click="openMarque(m)"><q-tooltip>Marque</q-tooltip></q-btn>
                          <q-btn flat round dense icon="delete" color="negative" @click="delMarque(m)"><q-tooltip>Supprimer</q-tooltip></q-btn>
                        </div>
                        <q-icon
                          :name="props.expanded ? 'expand_less' : 'expand_more'"
                          class="text-grey-6 q-ml-sm cursor-pointer"
                          size="sm"
                          @click.stop="props.toggle"
                        />
                      </div>
                    </q-item-section>
                  </template>

                  <q-card flat class="chrono-ref-exp-body q-ma-sm q-mb-md">
                    <q-card-section class="row q-col-gutter-md q-pt-sm">
                      <div class="col-12 col-md-6">
                        <div class="chrono-ref-mini-title">
                          <q-icon name="view_list" size="18px" class="q-mr-xs" />
                          Types / modèles
                        </div>
                        <div class="text-caption text-grey-6 q-mb-sm">Options du select « Type » (après marque)</div>
                        <q-btn
                          outline
                          color="primary"
                          dense
                          no-caps
                          size="sm"
                          icon="add"
                          label="Ajouter une ligne"
                          class="full-width q-mb-sm"
                          @click="openOption(m, 'type_modele')"
                        />
                        <q-list bordered dense separator class="rounded-borders chrono-ref-mini-list">
                          <q-item v-for="t in m.types" :key="t.id" dense class="chrono-ref-option-row">
                            <q-item-section>
                              <q-item-label>{{ t.libelle }}</q-item-label>
                            </q-item-section>
                            <q-item-section side>
                              <q-chip dense size="sm" :color="t.actif ? 'positive' : 'grey-8'" text-color="white" class="q-mr-xs">
                                {{ t.actif ? 'OK' : 'Off' }}
                              </q-chip>
                              <q-toggle dense :model-value="t.actif" color="positive" @update:model-value="(val) => patchOptionActif(t, val)" />
                              <q-btn flat dense round size="sm" icon="edit" @click="openOption(m, t.option_type, t)" />
                              <q-btn flat dense round size="sm" icon="delete" color="negative" @click="delOption(t)" />
                            </q-item-section>
                          </q-item>
                          <q-item v-if="!(m.types && m.types.length)" dense>
                            <q-item-section class="text-grey-6 text-caption">Aucune valeur — le select sera vide pour cette marque.</q-item-section>
                          </q-item>
                        </q-list>
                      </div>
                      <div class="col-12 col-md-6">
                        <div class="chrono-ref-mini-title chrono-ref-mini-title--secondary">
                          <q-icon name="verified" size="18px" class="q-mr-xs" />
                          N° homologation
                        </div>
                        <div class="text-caption text-grey-6 q-mb-sm">Options du select « Homologation » (après marque)</div>
                        <q-btn
                          outline
                          color="secondary"
                          dense
                          no-caps
                          size="sm"
                          icon="add"
                          label="Ajouter une ligne"
                          class="full-width q-mb-sm"
                          @click="openOption(m, 'numero_homologation')"
                        />
                        <q-list bordered dense separator class="rounded-borders chrono-ref-mini-list">
                          <q-item v-for="h in m.homologations" :key="h.id" dense class="chrono-ref-option-row">
                            <q-item-section>
                              <q-item-label>{{ h.libelle }}</q-item-label>
                            </q-item-section>
                            <q-item-section side>
                              <q-chip dense size="sm" :color="h.actif ? 'positive' : 'grey-8'" text-color="white" class="q-mr-xs">
                                {{ h.actif ? 'OK' : 'Off' }}
                              </q-chip>
                              <q-toggle dense :model-value="h.actif" color="positive" @update:model-value="(val) => patchOptionActif(h, val)" />
                              <q-btn flat dense round size="sm" icon="edit" @click="openOption(m, h.option_type, h)" />
                              <q-btn flat dense round size="sm" icon="delete" color="negative" @click="delOption(h)" />
                            </q-item-section>
                          </q-item>
                          <q-item v-if="!(m.homologations && m.homologations.length)" dense>
                            <q-item-section class="text-grey-6 text-caption">Aucune valeur — le select sera vide pour cette marque.</q-item-section>
                          </q-item>
                        </q-list>
                      </div>
                    </q-card-section>
                  </q-card>
                </q-expansion-item>
              </q-list>
            </q-card>
          </div>
        </div>
      </div>
    </q-tab-panel>

    <q-tab-panel name="reports" class="q-pa-none">
      <q-card flat bordered class="admin-ref-card">
        <q-item class="admin-ref-card-head">
          <q-item-section avatar>
            <q-avatar rounded color="deep-orange" text-color="white" icon="cached" />
          </q-item-section>
          <q-item-section>
            <q-item-label class="text-subtitle1 text-weight-medium">Cache rapports (fiche installation / rapport de vérification)</q-item-label>
            <q-item-label caption class="text-grey-7">
              Supprime les JSON et PDF pré-générés stockés sur les interventions. Les prochains affichages regénéreront le cache (job après validation ou
              commande Artisan).
            </q-item-label>
          </q-item-section>
        </q-item>
        <q-separator />
        <q-card-section class="q-gutter-md" style="max-width: 520px">
          <q-input
            v-model.number="reportCacheDays"
            type="number"
            outlined
            dense
            clearable
            label="Limiter aux interventions modifiées depuis (jours)"
            hint="Laisser vide pour vider tout le cache en base"
          />
          <q-btn
            color="deep-orange"
            unelevated
            no-caps
            icon="delete_sweep"
            label="Vider le cache"
            :loading="clearingReportCache"
            @click="clearInterventionReportCache"
          />
        </q-card-section>
      </q-card>
    </q-tab-panel>


  </q-tab-panels>

  <ModalForm v-model="modalQ" title="Question" @submit="saveQ" :loading="saving">
    <q-select
      v-model="qForm.categorie"
      :options="questionCategorieOptions"
      outlined
      dense
      emit-value
      map-options
      label="Catégorie"
      class="q-mb-sm"
    />
    <q-input v-model="qForm.question_text" type="textarea" outlined dense label="Texte" class="q-mb-sm" />
    <q-select v-model="qForm.type_reponse" :options="['ok_nok', 'valeur', 'texte', 'select']" outlined dense label="Type réponse" class="q-mb-sm" />
    <q-select
      v-if="isSuperAdminQuestions"
      v-model="qForm.type"
      :options="[
        { label: 'Refus (classement Refus)', value: 'refus' },
        { label: 'NOK (classement Non conforme)', value: 'nok' },
      ]"
      emit-value
      map-options
      outlined
      dense
      label="Type de non-conformité"
      class="q-mb-sm"
      hint="Visible superadmin uniquement : détermine le classement quand la réponse est non conforme."
    />
    <q-input v-model.number="qForm.ordre" type="number" outlined dense label="Ordre" class="q-mb-sm" />
    <q-toggle
      v-model="qForm.actif"
      :label="qForm.actif ? 'Active' : 'Inactive'"
      color="positive"
    />
  </ModalForm>

  <ModalForm v-model="modalM" title="Matériel" @submit="saveM" :loading="saving">
    <q-input v-model="mForm.code_amh" outlined dense label="Code AMH" class="q-mb-sm" />
    <q-input v-model="mForm.designation" outlined dense label="Désignation" class="q-mb-sm" />
    <q-select
      v-model="mForm.categorie"
      :options="materielCategorieOptions"
      outlined
      dense
      emit-value
      map-options
      label="Catégorie"
      class="q-mb-sm"
    />
    <q-toggle
      v-model="mForm.actif"
      :label="mForm.actif ? 'Active' : 'Inactive'"
      color="positive"
    />
  </ModalForm>

  <ModalForm v-model="modalMp" title="Marque pneu" @submit="saveMp" :loading="savingMp">
    <q-input v-model="mpForm.libelle" outlined dense label="Libellé" class="q-mb-sm" />
    <q-input v-model.number="mpForm.ordre" type="number" outlined dense label="Ordre" class="q-mb-sm" />
    <q-toggle v-model="mpForm.actif" label="Active" />
  </ModalForm>

  <ModalForm v-model="modalMarque" title="Marque chronotachygraphe" @submit="saveMarque" :loading="savingChrono">
    <q-input v-model="marqueForm.libelle" outlined dense label="Libellé" class="q-mb-sm" />
    <q-input v-model.number="marqueForm.ordre" type="number" outlined dense label="Ordre" class="q-mb-sm" />
    <q-toggle v-model="marqueForm.actif" label="Actif" />
  </ModalForm>

  <ModalForm v-model="modalOption" title="Option (type ou homologation)" @submit="saveOption" :loading="savingChrono">
    <q-select
      v-model="optionForm.option_type"
      :options="[
        { label: 'Type / modèle', value: 'type_modele' },
        { label: 'N° homologation', value: 'numero_homologation' },
      ]"
      emit-value
      map-options
      outlined
      dense
      label="Catégorie"
      class="q-mb-sm"
    />
    <q-input v-model="optionForm.libelle" outlined dense label="Libellé" class="q-mb-sm" />
    <q-input v-model.number="optionForm.ordre" type="number" outlined dense label="Ordre" class="q-mb-sm" />
    <q-toggle v-model="optionForm.actif" label="Actif" />
  </ModalForm>

  <ModalForm v-model="modalVmax" title="V max (km/h)" @submit="saveVmax" :loading="savingChrono">
    <q-input v-model.number="vmaxForm.valeur" type="number" outlined dense label="Valeur km/h" class="q-mb-sm" />
    <q-input v-model.number="vmaxForm.ordre" type="number" outlined dense label="Ordre" class="q-mb-sm" />
    <q-toggle v-model="vmaxForm.actif" label="Actif" />
  </ModalForm>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, defineAsyncComponent } from 'vue'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { useNotificationStore } from '../stores/notification'
import { useChronoReferencesStore } from '../stores/chronoReferences'
import { useDataRefreshListener } from '../composables/useDataRefreshListener'
import { useAuthStore } from '../stores/auth'
import LazyModalLoader from '../components/ui/LazyModalLoader.vue'

const ModalForm = defineAsyncComponent({
  loader: () => import('../components/ui/ModalForm.vue'),
  delay: 0,
  timeout: 10000,
  loadingComponent: LazyModalLoader,
})

const notify = useNotificationStore()
const chronoRefsStore = useChronoReferencesStore()
const authStore = useAuthStore()
const $q = useQuasar()

const isSuperAdminQuestions = computed(() => {
  const email = String(authStore.user?.email || '').trim().toLowerCase()
  const role = String(authStore.user?.role || '').trim().toLowerCase()
  return role === 'super_admin' || email === 'a.elhaddad@uca.ac.ma'
})

const chronoManage = computed(() => ({
  marques: chronoRefsStore.adminMarques,
  v_max_options: chronoRefsStore.adminVmaxOptions,
}))
const tab = ref('q')
const questions = ref([])
const materiels = ref([])
const marquesPneu = ref([])
const loadingQuestions = ref(false)
const loadingMateriels = ref(false)
const loadingMarquesPneu = ref(false)
const questionCategorieOptions = [
  { label: 'INSTALLATION', value: 'INSTALLATION' },
  { label: 'VAI', value: 'VAI' },
  { label: 'VP', value: 'VP' },
  { label: 'RTC', value: 'RTC' },
]
const materielCategorieOptions = [
  { label: 'electronique', value: 'electronique' },
  { label: 'mecanique', value: 'mecanique' },
]

const MATERIEL_CATEGORY_DISPLAY = {
  electronique: 'Électronique',
  mecanique: 'Mécanique',
}

const questionFilterCategoryOptions = [
  { label: 'Toutes les rubriques', value: null },
  ...questionCategorieOptions.map((o) => ({ label: o.label, value: o.value })),
  { label: 'Sans catégorie', value: '__AUTRE__' },
]

const materielFilterCategoryOptions = [
  { label: 'Tous les types', value: null },
  { label: 'Électronique', value: 'electronique' },
  { label: 'Mécanique', value: 'mecanique' },
  { label: 'Autre type', value: '__AUTRE__' },
]

const saving = ref(false)
const savingMp = ref(false)
const modalQ = ref(false)
const modalM = ref(false)
const modalMp = ref(false)
const editQ = ref(null)
const editM = ref(null)
const editMp = ref(null)
const qForm = ref({})
const mForm = ref({})
const mpForm = ref({ libelle: '', ordre: 0, actif: true })

const savingChrono = ref(false)
const modalMarque = ref(false)
const modalOption = ref(false)
const modalVmax = ref(false)
const editMarqueId = ref(null)
const editOptionId = ref(null)
const editVmaxId = ref(null)
const marqueForm = ref({ libelle: '', ordre: 0, actif: true })
const optionForm = ref({
  chrono_marque_id: null,
  option_type: 'type_modele',
  libelle: '',
  ordre: 0,
  actif: true,
})
const vmaxForm = ref({ valeur: 125, ordre: 0, actif: true })

const reportCacheDays = ref(null)
const clearingReportCache = ref(false)

const filterQSearch = ref('')
const filterQCategory = ref(null)
const filterQActif = ref('all')

const filterMSearch = ref('')
const filterMCategory = ref(null)
const filterMActif = ref('all')

const filterActifToggleOptions = [
  { label: 'Tous', value: 'all' },
  { label: 'Actifs', value: 'active' },
  { label: 'Inactifs', value: 'inactive' },
]

/** Colonnes tableau V max (alignées sur l’idée « liste du select ») */
const vmaxColumns = [
  { name: 'valeur', label: 'Valeur', field: 'valeur', align: 'left' },
  { name: 'ordre', label: 'Ordre', field: 'ordre', align: 'left' },
  { name: 'vis', label: 'Dans le wizard', field: 'actif', align: 'center' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

function asList(data) {
  if (Array.isArray(data)) return data
  if (data?.data && Array.isArray(data.data)) return data.data
  return []
}

function isActiveRow(row) {
  return !(row?.actif === false || row?.actif === 0 || row?.actif === '0')
}

function normalizeFilterNeedle(s) {
  return (s || '').trim().toLowerCase()
}

function matchesQuestionFilters(q) {
  const n = normalizeFilterNeedle(filterQSearch.value)
  if (n) {
    const hay = [q.question_text, q.type_reponse, String(q.ordre ?? ''), q.categorie || ''].join(' ').toLowerCase()
    if (!hay.includes(n)) return false
  }
  if (filterQCategory.value != null && filterQCategory.value !== '') {
    const key = (q.categorie || '').trim() || '__AUTRE__'
    if (key !== filterQCategory.value) return false
  }
  const fa = filterQActif.value
  if (fa === 'active' && !isActiveRow(q)) return false
  if (fa === 'inactive' && isActiveRow(q)) return false
  return true
}

const questionsFiltered = computed(() => questions.value.filter(matchesQuestionFilters))

const questionFiltersActive = computed(
  () =>
    !!normalizeFilterNeedle(filterQSearch.value) || filterQCategory.value != null || filterQActif.value !== 'all',
)

function resetQuestionFilters() {
  filterQSearch.value = ''
  filterQCategory.value = null
  filterQActif.value = 'all'
}

const questionFilterSummary = computed(() => {
  const total = questions.value.length
  const shown = questionsFiltered.value.length
  if (!total || !questionFiltersActive.value) return ''
  return `${shown} affichée${shown > 1 ? 's' : ''} sur ${total}`
})

const QUESTION_CATEGORY_ORDER = ['INSTALLATION', 'VAI', 'VP', 'RTC']

function questionCategoryLabel(slug) {
  const o = questionCategorieOptions.find((c) => c.value === slug)
  return o?.label || slug || 'Autre'
}

/** Questions regroupées par catégorie (installation / VAI / VP / RTC …), tri par ordre puis id */
const questionsGrouped = computed(() => {
  const by = {}
  for (const q of questionsFiltered.value) {
    const raw = (q.categorie || '').trim()
    const key = raw || '__AUTRE__'
    if (!by[key]) by[key] = []
    by[key].push(q)
  }
  const sortFn = (a, b) => {
    const oa = Number(a.ordre) || 0
    const ob = Number(b.ordre) || 0
    if (oa !== ob) return oa - ob
    return (a.id || 0) - (b.id || 0)
  }
  const groups = []
  for (const cat of QUESTION_CATEGORY_ORDER) {
    const items = by[cat]
    if (items?.length) {
      groups.push({
        key: cat,
        label: questionCategoryLabel(cat),
        count: items.length,
        items: [...items].sort(sortFn),
      })
      delete by[cat]
    }
  }
  const restKeys = Object.keys(by).sort((a, b) => a.localeCompare(b, 'fr'))
  for (const cat of restKeys) {
    const items = by[cat]
    const label = cat === '__AUTRE__' ? 'Sans catégorie' : questionCategoryLabel(cat)
    groups.push({
      key: cat,
      label,
      count: items.length,
      items: [...items].sort(sortFn),
    })
  }
  return groups
})

const MATERIEL_CATEGORY_ORDER = ['electronique', 'mecanique']

function materielCategoryLabel(slug) {
  if (MATERIEL_CATEGORY_DISPLAY[slug]) return MATERIEL_CATEGORY_DISPLAY[slug]
  const o = materielCategorieOptions.find((c) => c.value === slug)
  if (o?.label) return o.label.charAt(0).toUpperCase() + o.label.slice(1)
  return slug || 'Autre'
}

function normalizeMaterielCategory(m) {
  const c = (m.categorie || '').trim().toLowerCase()
  if (MATERIEL_CATEGORY_ORDER.includes(c)) return c
  return '__AUTRE__'
}

function matchesMaterielFilters(m) {
  const n = normalizeFilterNeedle(filterMSearch.value)
  if (n) {
    const hay = [m.code_amh, m.designation, m.categorie || ''].join(' ').toLowerCase()
    if (!hay.includes(n)) return false
  }
  if (filterMCategory.value != null && filterMCategory.value !== '') {
    if (normalizeMaterielCategory(m) !== filterMCategory.value) return false
  }
  const fa = filterMActif.value
  if (fa === 'active' && !isActiveRow(m)) return false
  if (fa === 'inactive' && isActiveRow(m)) return false
  return true
}

const materielsFiltered = computed(() => materiels.value.filter(matchesMaterielFilters))

const materielFiltersActive = computed(
  () =>
    !!normalizeFilterNeedle(filterMSearch.value) || filterMCategory.value != null || filterMActif.value !== 'all',
)

function resetMaterielFilters() {
  filterMSearch.value = ''
  filterMCategory.value = null
  filterMActif.value = 'all'
}

const materielFilterSummary = computed(() => {
  const total = materiels.value.length
  const shown = materielsFiltered.value.length
  if (!total || !materielFiltersActive.value) return ''
  return `${shown} affiché${shown > 1 ? 's' : ''} sur ${total}`
})

function sortMateriels(a, b) {
  const ca = String(a.code_amh ?? '')
    .localeCompare(String(b.code_amh ?? ''), 'fr', { numeric: true })
  if (ca !== 0) return ca
  return (a.id || 0) - (b.id || 0)
}

/** Matériels par type (électronique / mécanique / autre), puis Actifs puis Inactifs */
const materielsGrouped = computed(() => {
  const map = {}
  for (const c of [...MATERIEL_CATEGORY_ORDER, '__AUTRE__']) {
    map[c] = { active: [], inactive: [] }
  }
  for (const m of materielsFiltered.value) {
    const cat = normalizeMaterielCategory(m)
    const bucket = isActiveRow(m) ? 'active' : 'inactive'
    map[cat][bucket].push(m)
  }
  const result = []
  for (const catKey of [...MATERIEL_CATEGORY_ORDER, '__AUTRE__']) {
    const { active, inactive } = map[catKey]
    const sections = []
    if (active.length) {
      sections.push({
        key: 'active',
        label: 'Actifs',
        items: [...active].sort(sortMateriels),
      })
    }
    if (inactive.length) {
      sections.push({
        key: 'inactive',
        label: 'Inactifs',
        items: [...inactive].sort(sortMateriels),
      })
    }
    const totalCount = active.length + inactive.length
    if (!totalCount) continue
    result.push({
      key: catKey,
      label: catKey === '__AUTRE__' ? 'Autre type' : materielCategoryLabel(catKey),
      totalCount,
      sections,
    })
  }
  return result
})

async function loadQuestions() {
  loadingQuestions.value = true
  try {
    const { data } = await http.get('/admin/questions')
    questions.value = asList(data)
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Impossible de charger les questions.')
    questions.value = []
  } finally {
    loadingQuestions.value = false
  }
}

async function loadMarquesPneu() {
  loadingMarquesPneu.value = true
  try {
    const { data } = await http.get('/admin/marques-pneu')
    marquesPneu.value = asList(data)
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Impossible de charger les marques pneu.')
    marquesPneu.value = []
  } finally {
    loadingMarquesPneu.value = false
  }
}

async function loadMateriels() {
  loadingMateriels.value = true
  try {
    const { data } = await http.get('/admin/materiels-controle')
    materiels.value = asList(data)
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Impossible de charger les matériels.')
    materiels.value = []
  } finally {
    loadingMateriels.value = false
  }
}

async function clearInterventionReportCache() {
  clearingReportCache.value = true
  try {
    const body = {}
    if (reportCacheDays.value != null && !Number.isNaN(Number(reportCacheDays.value)) && Number(reportCacheDays.value) > 0) {
      body.days = Number(reportCacheDays.value)
    }
    const { data } = await http.post('/admin/intervention-reports/clear-cache', body)
    notify.success(`Cache vidé : ${data.cleared_interventions} intervention(s).`)
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Impossible de vider le cache.')
  } finally {
    clearingReportCache.value = false
  }
}

async function loadChronoManage() {
  try {
    await chronoRefsStore.fetchAdminManage(false)
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Impossible de charger les références chrono.')
  }
}

async function afterChronoMutation() {
  try {
    await chronoRefsStore.afterAdminSave()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur lors de la mise à jour des listes wizard.')
  }
}

function openMarque(row) {
  editMarqueId.value = row?.id || null
  marqueForm.value = row
    ? { libelle: row.libelle, ordre: row.ordre, actif: row.actif !== false }
    : { libelle: '', ordre: (chronoRefsStore.adminMarques?.length || 0) + 1, actif: true }
  modalMarque.value = true
}

async function saveMarque() {
  savingChrono.value = true
  try {
    let savedId
    if (editMarqueId.value) {
      await http.put(`/admin/chrono-marques/${editMarqueId.value}`, marqueForm.value)
      savedId = editMarqueId.value
    } else {
      const { data } = await http.post('/admin/chrono-marques', marqueForm.value)
      savedId = data?.id
    }
    notify.success('Enregistré')
    modalMarque.value = false
    await afterChronoMutation()
    const marques = chronoRefsStore.adminMarques || []
    const sorted = [...marques].sort((a, b) => (Number(a.ordre) || 0) - (Number(b.ordre) || 0) || (a.id || 0) - (b.id || 0))
    if (savedId) {
      const moved = sorted.find((q) => q.id === savedId)
      if (moved) {
        const targetPos = Math.min(Math.max(Number(moved.ordre) || 1, 1), sorted.length) - 1
        const others = sorted.filter((q) => q.id !== savedId)
        others.splice(targetPos, 0, moved)
        await reorderList('/admin/chrono-marques/reorder', others)
      }
    } else {
      await reorderList('/admin/chrono-marques/reorder', sorted)
    }
    await afterChronoMutation()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    savingChrono.value = false
  }
}

async function patchMarqueActif(row, actif) {
  const prev = row.actif
  row.actif = !!actif
  try {
    await http.put(`/admin/chrono-marques/${row.id}`, { actif: !!actif }, { skipLoadingBar: true })
    chronoRefsStore.refreshWizardListsInBackground()
  } catch (e) {
    row.actif = prev
    notify.error(e?.response?.data?.message || 'Erreur')
    try {
      await chronoRefsStore.fetchAdminManage(true)
    } catch {
      /* ignore */
    }
  }
}

async function delMarque(row) {
  const ok = await confirmDelete(`Supprimer la marque « ${row.libelle} » et toutes ses options ?`)
  if (!ok) return
  try {
    await http.delete(`/admin/chrono-marques/${row.id}`)
    notify.success('Supprimé')
    await afterChronoMutation()
    const marques = chronoRefsStore.adminMarques || []
    const sorted = [...marques].sort((a, b) => (Number(a.ordre) || 0) - (Number(b.ordre) || 0) || (a.id || 0) - (b.id || 0))
    await reorderList('/admin/chrono-marques/reorder', sorted)
    await afterChronoMutation()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  }
}

function openOption(marqueRow, optionType, row) {
  editOptionId.value = row?.id || null
  optionForm.value = row
    ? {
        chrono_marque_id: marqueRow.id,
        option_type: row.option_type,
        libelle: row.libelle,
        ordre: row.ordre,
        actif: row.actif !== false,
      }
    : {
        chrono_marque_id: marqueRow.id,
        option_type: optionType,
        libelle: '',
        ordre: 0,
        actif: true,
      }
  modalOption.value = true
}

async function saveOption() {
  savingChrono.value = true
  try {
    let savedId
    if (editOptionId.value) {
      await http.put(`/admin/chrono-marque-options/${editOptionId.value}`, {
        option_type: optionForm.value.option_type,
        libelle: optionForm.value.libelle,
        ordre: optionForm.value.ordre,
        actif: optionForm.value.actif,
      })
      savedId = editOptionId.value
    } else {
      const { data } = await http.post('/admin/chrono-marque-options', optionForm.value)
      savedId = data?.id
    }
    notify.success('Enregistré')
    modalOption.value = false
    await afterChronoMutation()
    const marque = (chronoRefsStore.adminMarques || []).find((m) => m.id === optionForm.value.chrono_marque_id)
    if (marque) {
      const typeKey = optionForm.value.option_type
      const allOpts = (marque.types || []).concat(marque.homologations || [])
      const sameType = allOpts.filter((o) => o.option_type === typeKey)
      const sorted = [...sameType].sort((a, b) => (Number(a.ordre) || 0) - (Number(b.ordre) || 0) || (a.id || 0) - (b.id || 0))
      if (savedId) {
        const moved = sorted.find((q) => q.id === savedId)
        if (moved) {
          const targetPos = Math.min(Math.max(Number(moved.ordre) || 1, 1), sorted.length) - 1
          const others = sorted.filter((q) => q.id !== savedId)
          others.splice(targetPos, 0, moved)
          await reorderList('/admin/chrono-marque-options/reorder', others)
        }
      } else {
        await reorderList('/admin/chrono-marque-options/reorder', sorted)
      }
      await afterChronoMutation()
    }
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    savingChrono.value = false
  }
}

async function patchOptionActif(row, actif) {
  const prev = row.actif
  row.actif = !!actif
  try {
    await http.put(`/admin/chrono-marque-options/${row.id}`, { actif: !!actif }, { skipLoadingBar: true })
    chronoRefsStore.refreshWizardListsInBackground()
  } catch (e) {
    row.actif = prev
    notify.error(e?.response?.data?.message || 'Erreur')
    try {
      await chronoRefsStore.fetchAdminManage(true)
    } catch {
      /* ignore */
    }
  }
}

async function delOption(row) {
  const ok = await confirmDelete('Supprimer cette option ?')
  if (!ok) return
  try {
    await http.delete(`/admin/chrono-marque-options/${row.id}`)
    notify.success('Supprimé')
    await afterChronoMutation()
    const marque = (chronoRefsStore.adminMarques || []).find((m) => m.id === row.chrono_marque_id)
    if (marque) {
      const allOpts = (marque.types || []).concat(marque.homologations || [])
      const sameType = allOpts.filter((o) => o.option_type === row.option_type)
      const sorted = [...sameType].sort((a, b) => (Number(a.ordre) || 0) - (Number(b.ordre) || 0) || (a.id || 0) - (b.id || 0))
      await reorderList('/admin/chrono-marque-options/reorder', sorted)
      await afterChronoMutation()
    }
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  }
}

function openVmax(row) {
  editVmaxId.value = row?.id || null
  vmaxForm.value = row
    ? { valeur: row.valeur, ordre: row.ordre, actif: row.actif !== false }
    : { valeur: 125, ordre: (chronoRefsStore.adminVmaxOptions?.length || 0) + 1, actif: true }
  modalVmax.value = true
}

async function saveVmax() {
  savingChrono.value = true
  try {
    let savedId
    if (editVmaxId.value) {
      await http.put(`/admin/chrono-v-max-options/${editVmaxId.value}`, vmaxForm.value)
      savedId = editVmaxId.value
    } else {
      const { data } = await http.post('/admin/chrono-v-max-options', vmaxForm.value)
      savedId = data?.id
    }
    notify.success('Enregistré')
    modalVmax.value = false
    await afterChronoMutation()
    const vmaxOptions = chronoRefsStore.adminVmaxOptions || []
    const sorted = [...vmaxOptions].sort((a, b) => (Number(a.ordre) || 0) - (Number(b.ordre) || 0) || (a.id || 0) - (b.id || 0))
    if (savedId) {
      const moved = sorted.find((q) => q.id === savedId)
      if (moved) {
        const targetPos = Math.min(Math.max(Number(moved.ordre) || 1, 1), sorted.length) - 1
        const others = sorted.filter((q) => q.id !== savedId)
        others.splice(targetPos, 0, moved)
        await reorderList('/admin/chrono-v-max-options/reorder', others)
      }
    } else {
      await reorderList('/admin/chrono-v-max-options/reorder', sorted)
    }
    await afterChronoMutation()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    savingChrono.value = false
  }
}

async function patchVmaxActif(row, actif) {
  const prev = row.actif
  row.actif = !!actif
  try {
    await http.put(`/admin/chrono-v-max-options/${row.id}`, { actif: !!actif }, { skipLoadingBar: true })
    chronoRefsStore.refreshWizardListsInBackground()
  } catch (e) {
    row.actif = prev
    notify.error(e?.response?.data?.message || 'Erreur')
    try {
      await chronoRefsStore.fetchAdminManage(true)
    } catch {
      /* ignore */
    }
  }
}

async function delVmax(row) {
  const ok = await confirmDelete(`Supprimer la valeur ${row.valeur} km/h ?`)
  if (!ok) return
  try {
    await http.delete(`/admin/chrono-v-max-options/${row.id}`)
    notify.success('Supprimé')
    await afterChronoMutation()
    const vmaxOptions = chronoRefsStore.adminVmaxOptions || []
    const sorted = [...vmaxOptions].sort((a, b) => (Number(a.ordre) || 0) - (Number(b.ordre) || 0) || (a.id || 0) - (b.id || 0))
    await reorderList('/admin/chrono-v-max-options/reorder', sorted)
    await afterChronoMutation()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  }
}

watch(
  () => tab.value,
  (t) => {
    if (t === 'chrono') {
      loadChronoManage().catch((e) => {
        console.error('loadChronoManage error', e)
      })
    }
  },
)

watch(
  () => qForm.value.categorie,
  (newCat) => {
    qForm.value.ordre = nextOrdreInCategory(newCat)
  },
)

function nextOrdreInCategory(cat) {
  const key = (cat || '').trim().toUpperCase()
  const maxOrdre = questions.value.reduce((max, q) => {
    if ((q.categorie || '').trim().toUpperCase() !== key) return max
    const n = Number(q?.ordre)
    return Number.isFinite(n) ? Math.max(max, n) : max
  }, 0)
  return maxOrdre + 1
}

function openQ(row) {
  editQ.value = row?.id || null
  if (row) {
    qForm.value = {
      ...row,
      type: row?.type === 'nok' ? 'nok' : 'refus',
      categorie: String(row.categorie || '').toUpperCase(),
      actif: !(row?.actif === false || row?.actif === 0 || row?.actif === '0'),
    }
    modalQ.value = true
    return
  }
  const defaultCat = 'VAI'
  qForm.value = {
    categorie: defaultCat,
    question_text: '',
    type_reponse: 'ok_nok',
    ordre: nextOrdreInCategory(defaultCat),
    actif: true,
  }
  modalQ.value = true
}

function confirmDelete(message) {
  return new Promise((resolve) => {
    $q.dialog({
      title: 'Confirmation',
      message,
      cancel: true,
      persistent: true,
      ok: { label: 'Supprimer', color: 'negative' },
      cancel: { label: 'Annuler', color: 'grey-7', flat: true },
    })
      .onOk(() => resolve(true))
      .onCancel(() => resolve(false))
      .onDismiss(() => resolve(false))
  })
}

function openMp(row) {
  editMp.value = row?.id || null
  mpForm.value = row
    ? {
        ...row,
        actif: !(row?.actif === false || row?.actif === 0 || row?.actif === '0'),
      }
    : { libelle: '', ordre: (marquesPneu.value.length || 0) + 1, actif: true }
  modalMp.value = true
}

async function reorderList(url, items) {
  const ids = items.map((q) => q.id)
  if (ids.length) await http.post(url, { ids })
}

async function saveMp() {
  savingMp.value = true
  try {
    let savedId
    if (editMp.value) {
      await http.put(`/admin/marques-pneu/${editMp.value}`, mpForm.value)
      savedId = editMp.value
    } else {
      const { data } = await http.post('/admin/marques-pneu', mpForm.value)
      savedId = data?.id
    }
    notify.success('OK')
    modalMp.value = false
    await loadMarquesPneu()
    const sorted = [...marquesPneu.value].sort((a, b) => (Number(a.ordre) || 0) - (Number(b.ordre) || 0) || (a.id || 0) - (b.id || 0))
    if (savedId) {
      const moved = sorted.find((q) => q.id === savedId)
      if (moved) {
        const targetPos = Math.min(Math.max(Number(moved.ordre) || 1, 1), sorted.length) - 1
        const others = sorted.filter((q) => q.id !== savedId)
        others.splice(targetPos, 0, moved)
        await reorderList('/admin/marques-pneu/reorder', others)
      }
    } else {
      await reorderList('/admin/marques-pneu/reorder', sorted)
    }
    await loadMarquesPneu()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    savingMp.value = false
  }
}

async function patchMpActif(row, actif) {
  try {
    await http.put(`/admin/marques-pneu/${row.id}`, { actif: !!actif }, { skipLoadingBar: true })
    row.actif = !!actif
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
    await loadMarquesPneu()
  }
}

async function delMp(row) {
  const ok = await confirmDelete(`Supprimer la marque pneu « ${row.libelle} » ?`)
  if (!ok) return
  await http.delete(`/admin/marques-pneu/${row.id}`)
  await loadMarquesPneu()
  const sorted = [...marquesPneu.value].sort((a, b) => (Number(a.ordre) || 0) - (Number(b.ordre) || 0) || (a.id || 0) - (b.id || 0))
  await reorderList('/admin/marques-pneu/reorder', sorted)
  await loadMarquesPneu()
}

function openM(row) {
  editM.value = row?.id || null
  mForm.value = row
    ? {
        ...row,
        categorie: row.categorie || 'electronique',
        actif: !(row?.actif === false || row?.actif === 0 || row?.actif === '0'),
      }
    : { code_amh: '', designation: '', categorie: 'electronique', actif: true }
  modalM.value = true
}

async function reorderQuestionsInCategory(cat, movedId = null) {
  const key = (cat || '').trim().toUpperCase()
  let catQuestions = questions.value
    .filter((q) => (q.categorie || '').trim().toUpperCase() === key)
    .sort((a, b) => (Number(a.ordre) || 0) - (Number(b.ordre) || 0) || (a.id || 0) - (b.id || 0))

  if (movedId) {
    const moved = catQuestions.find((q) => q.id === movedId)
    if (moved) {
      const targetPos = Math.min(Math.max(Number(moved.ordre) || 1, 1), catQuestions.length) - 1
      const others = catQuestions.filter((q) => q.id !== movedId)
      others.splice(targetPos, 0, moved)
      catQuestions = others
    }
  }

  const ids = catQuestions.map((q) => q.id)
  if (ids.length) await http.post('/admin/questions/reorder', { ids })
}

async function saveQ() {
  saving.value = true
  try {
    const cat = (qForm.value.categorie || '').trim().toUpperCase()
    let savedId
    if (editQ.value) {
      await http.put(`/admin/questions/${editQ.value}`, qForm.value)
      savedId = editQ.value
    } else {
      const { data } = await http.post('/admin/questions', qForm.value)
      savedId = data?.id
    }
    notify.success('OK')
    modalQ.value = false
    await loadQuestions()
    await reorderQuestionsInCategory(cat, savedId)
    await loadQuestions()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    saving.value = false
  }
}

async function saveM() {
  saving.value = true
  try {
    if (editM.value) await http.put(`/admin/materiels-controle/${editM.value}`, mForm.value)
    else await http.post('/admin/materiels-controle', mForm.value)
    notify.success('OK')
    modalM.value = false
    await loadMateriels()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    saving.value = false
  }
}

async function delQ(x) {
  const ok = await confirmDelete('Supprimer cette question ?')
  if (!ok) return
  const cat = (x.categorie || '').trim().toUpperCase()
  await http.delete(`/admin/questions/${x.id}`)
  await loadQuestions()
  await reorderQuestionsInCategory(cat)
  await loadQuestions()
}
async function delM(x) {
  const ok = await confirmDelete('Supprimer ce matériel ?')
  if (!ok) return
  await http.delete(`/admin/materiels-controle/${x.id}`)
  await loadMateriels()
}

async function refreshAdminData() {
  try {
    await Promise.all([loadQuestions(), loadMateriels(), loadMarquesPneu()])
    if (tab.value === 'chrono') await loadChronoManage()
  } catch (e) {
    console.error('AdminParametres refresh error', e)
    notify.error('Impossible de charger les paramètres admin.')
  }
}

onMounted(() => {
  void refreshAdminData()
})
useDataRefreshListener(refreshAdminData)
</script>

<style scoped>
.admin-ref-card {
  overflow: hidden;
}

.admin-ref-card-head {
  background: rgba(25, 118, 210, 0.05);
}

.body--dark .admin-ref-card-head {
  background: rgba(100, 181, 246, 0.1);
}

.admin-list-wrap {
  min-height: 180px;
}

.admin-ref-group-header {
  letter-spacing: 0.02em;
}

.admin-ref-item-card {
  border-radius: 8px;
  transition: box-shadow 0.2s ease, transform 0.15s ease;
}

.admin-ref-item-card:hover {
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
  transform: translateY(-1px);
}

.body--dark .admin-ref-item-card:hover {
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.admin-ref-item-order {
  display: flex;
  align-items: center;
  justify-content: center;
}

.admin-ref-item-order :deep(.q-badge) {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
}

.chrono-ref-page {
  max-width: 1200px;
}

.chrono-ref-banner {
  border: 1px solid rgba(0, 0, 0, 0.08);
  background: rgba(245, 158, 11, 0.08);
}

.body--dark .chrono-ref-banner {
  border-color: rgba(255, 255, 255, 0.12);
  background: rgba(245, 158, 11, 0.1);
}

.chrono-ref-card {
  overflow: hidden;
}

.chrono-ref-card-head {
  background: rgba(25, 118, 210, 0.06);
}

.body--dark .chrono-ref-card-head {
  background: rgba(100, 181, 246, 0.1);
}

.chrono-ref-card-head--secondary {
  background: rgba(156, 39, 176, 0.06);
}

.body--dark .chrono-ref-card-head--secondary {
  background: rgba(186, 104, 200, 0.12);
}

.chrono-ref-table :deep(thead tr th) {
  font-weight: 600;
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}

.chrono-ref-mini-title {
  display: flex;
  align-items: center;
  font-weight: 600;
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--q-primary);
  margin-bottom: 2px;
}

.chrono-ref-mini-title--secondary {
  color: var(--q-secondary);
}

.chrono-ref-mini-list {
  background: rgba(0, 0, 0, 0.02);
}

.body--dark .chrono-ref-mini-list {
  background: rgba(255, 255, 255, 0.04);
}

.chrono-ref-exp-body {
  border-left: 3px solid rgba(25, 118, 210, 0.35);
  background: rgba(0, 0, 0, 0.015);
}

.body--dark .chrono-ref-exp-body {
  border-left-color: rgba(100, 181, 246, 0.5);
  background: rgba(255, 255, 255, 0.03);
}

.chrono-ref-option-row :deep(.q-item__section--side) {
  flex-direction: row;
  align-items: center;
  flex-wrap: wrap;
  justify-content: flex-end;
}

/* Styles UI / UX Modernes */
.admin-parametres-page {
  width: 100%;
  color: var(--text-primary);
}

.header-avatar {
  box-shadow: 0 4px 12px rgba(249, 115, 22, 0.25);
}

.page-title {
  color: var(--text-primary);
  line-height: 1.2;
}

.action-refresh-btn {
  transition: transform 0.2s ease;
  &:hover {
    transform: rotate(45deg);
  }
}

/* Segmented Tabs */
.segmented-tabs-wrapper {
  background: var(--bg-hover, #f1f5f9);
  padding: 4px;
  border-radius: 12px;
  border: 1px solid var(--border, #e2e8f0);
}

.segmented-tabs {
  border-radius: 8px;
}

.segmented-tab {
  border-radius: 8px;
  min-height: 38px;
  padding: 0 16px;
  transition: all 0.2s ease;
}

.tab-count-badge {
  font-size: 0.72rem;
  font-weight: 600;
  padding: 2px 7px;
}

/* KPI Cards */
.kpi-card {
  background: var(--bg-secondary);
  border-color: var(--border);
  border-radius: 10px;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
  cursor: pointer;

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
  }
}

.kpi-label {
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.kpi-value {
  font-size: 1.35rem;
  font-weight: 700;
  line-height: 1.2;
}

.kpi-icon {
  box-shadow: 0 3px 8px rgba(0, 0, 0, 0.08);
}
</style>
