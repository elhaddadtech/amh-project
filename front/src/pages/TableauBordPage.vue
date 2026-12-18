<template>
  <div class="dashboard-page" :class="{ 'dashboard-page--dark': isDarkMode }">
    <div class="text-h5 q-mb-md">Tableau de bord</div>


    <!-- Chargement -->
    <div v-if="loading" class="loading-container">
      <q-spinner color="primary" size="48px" />
    </div>

    <!-- Contenu principal -->
    <template v-else>
      <!-- ========== SECTION ADV / ADMIN ========== -->
      <div v-if="authStore.hasRole(['admin', 'dv', 'rts', 'sous_rts']) && dvData" class="dashboard-content">
        <section class="dashboard-hero">
          <div class="dashboard-hero__title">Bonjour, {{ currentUserName }} 👋</div>
          <div class="dashboard-hero__subtitle">Aujourd'hui: {{ todayFr }}</div>
        </section>

        <section v-if="alertsData" class="dashboard-section">
          <div class="demandes-card q-pa-md">
            <div class="row items-center q-gutter-sm q-mb-sm">
              <q-icon name="notifications_active" color="warning" size="20px" />
              <div class="text-subtitle1 text-weight-bold">Alertes</div>
            </div>
            <div class="row q-col-gutter-sm">
              <div class="col-6 col-md-3">
                <div class="q-pa-sm rounded-borders" style="border: 1px solid var(--border)">
                  <div class="text-caption text-grey-7">Demandes bloquées (>{{ alertsData.seuil_jours }} j)</div>
                  <div class="text-h6" :class="alertsData.demandes_bloquees > 0 ? 'text-negative' : 'text-positive'">
                    {{ alertsData.demandes_bloquees }}
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-3">
                <div class="q-pa-sm rounded-borders" style="border: 1px solid var(--border)">
                  <div class="text-caption text-grey-7">ODS en attente d'affectation</div>
                  <div class="text-h6" :class="alertsData.ods_en_attente > 0 ? 'text-warning' : 'text-positive'">
                    {{ alertsData.ods_en_attente }}
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-3">
                <div class="q-pa-sm rounded-borders" style="border: 1px solid var(--border)">
                  <div class="text-caption text-grey-7">Signatures client manquantes</div>
                  <div class="text-h6" :class="alertsData.signatures_manquantes > 0 ? 'text-warning' : 'text-positive'">
                    {{ alertsData.signatures_manquantes }}
                  </div>
                </div>
              </div>
              <div v-if="alertsData.sauvegarde" class="col-6 col-md-3">
                <div class="q-pa-sm rounded-borders" style="border: 1px solid var(--border)">
                  <div class="text-caption text-grey-7">Sauvegarde système</div>
                  <div class="text-h6" :class="alertsData.sauvegarde.alerte ? 'text-negative' : 'text-positive'">
                    {{ alertsData.sauvegarde.alerte ? 'Alerte' : 'OK' }}
                  </div>
                  <div class="text-caption text-grey-7">
                    {{ alertsData.sauvegarde.dernier_succes_at ? formatDateFr(alertsData.sauvegarde.dernier_succes_at) : 'Aucune sauvegarde' }}
                  </div>
                </div>
              </div>
            </div>
            <div
              v-if="!alertsData.demandes_bloquees && !alertsData.ods_en_attente && !alertsData.signatures_manquantes && !(alertsData.sauvegarde?.alerte)"
              class="text-caption text-positive q-mt-sm"
            >
              Aucune alerte active.
            </div>
          </div>
        </section>

        <section class="kpi-grid">
          <div class="stat-card">
            <div class="stat-card__label">Demandes</div>
            <div class="stat-card__value">{{ dvTotalCount }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Validées</div>
            <div class="stat-card__value">{{ dvData.totaux?.validees ?? dvData.par_statut?.validee ?? 0 }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Créées ce mois</div>
            <div class="stat-card__value">{{ dvData.activite?.demandes_mois_courant ?? 0 }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Refus</div>
            <div class="stat-card__value">{{ dvData.rejets?.refus ?? dvData.rejets?.non_conforme ?? 0 }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Non conforme</div>
            <div class="stat-card__value">{{ dvData.rejets?.nok ?? 0 }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Refus client</div>
            <div class="stat-card__value">{{ dvData.rejets?.refus_client ?? 0 }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Satisfaction</div>
            <div class="stat-card__value">{{ formatSatisfactionPct(dvData.indicateurs?.taux_satisfaction_client_estime_pct) }}</div>
          </div>
        </section>

        <section v-if="delaisData" class="dashboard-section">
          <div class="demandes-card q-pa-md">
            <div class="row items-center q-gutter-sm q-mb-sm">
              <q-icon name="timer" color="primary" size="20px" />
              <div class="text-subtitle1 text-weight-bold">Délais et performances</div>
            </div>
            <div class="row q-col-gutter-sm q-mb-md">
              <div class="col-12 col-sm-4">
                <div class="q-pa-sm rounded-borders" style="border: 1px solid var(--border)">
                  <div class="text-caption text-grey-7">Création → affectation</div>
                  <div class="text-h6">{{ formatHeures(delaisData.etapes?.creation_affectation_h) }}</div>
                </div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="q-pa-sm rounded-borders" style="border: 1px solid var(--border)">
                  <div class="text-caption text-grey-7">Affectation → validation</div>
                  <div class="text-h6">{{ formatHeures(delaisData.etapes?.traitement_h) }}</div>
                </div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="q-pa-sm rounded-borders" style="border: 1px solid var(--border)">
                  <div class="text-caption text-grey-7">Délai total moyen</div>
                  <div class="text-h6">{{ formatHeures(delaisData.etapes?.total_h) }}</div>
                </div>
              </div>
            </div>
            <div class="row q-col-gutter-md">
              <div class="col-12 col-md-5">
                <div class="text-subtitle2 q-mb-xs">Rejets par cause</div>
                <div v-if="delaisData.rejets_par_cause?.length">
                  <div
                    v-for="r in delaisData.rejets_par_cause"
                    :key="r.cause"
                    class="row items-center justify-between q-py-xs"
                    style="border-bottom: 1px solid var(--border)"
                  >
                    <span class="text-caption">{{ r.cause }}</span>
                    <q-badge color="negative" outline>{{ r.total }}</q-badge>
                  </div>
                </div>
                <div v-else class="text-caption text-grey-6">Aucun rejet enregistré.</div>
              </div>
              <div class="col-12 col-md-7">
                <div class="text-subtitle2 q-mb-xs">Classement des techniciens</div>
                <div v-if="delaisData.techniciens?.length">
                  <div
                    v-for="t in delaisData.techniciens.slice(0, 8)"
                    :key="t.id"
                    class="row items-center justify-between q-py-xs"
                    style="border-bottom: 1px solid var(--border)"
                  >
                    <span class="text-caption">{{ t.nom }} <span class="text-grey-6">({{ t.role }})</span></span>
                    <span class="text-caption">
                      {{ t.validees }} validées · {{ t.rejets }} rejets · {{ formatHeures(t.duree_moyenne_h) }}
                    </span>
                  </div>
                </div>
                <div v-else class="text-caption text-grey-6">Aucun technicien.</div>
              </div>
            </div>
          </div>
        </section>

        <!-- Section Graphique Évolution en grand format avec filtre Mois / Année -->
        <section class="dashboard-section chart-evolution-section">
          <div class="demandes-card evolution-card">
            <div class="demandes-card__header evolution-card__header">
              <div class="evolution-card__header-left">
                <div class="evolution-card__title-row">
                  <div class="evolution-card__icon-badge">
                    <q-icon name="trending_up" size="20px" />
                  </div>
                  <div>
                    <h3 class="demandes-card__title">Évolution des demandes</h3>
                    <p class="demandes-card__subtitle">{{ evolutionPeriodLabel }}</p>
                  </div>
                </div>
              </div>

              <!-- Filtre Mois / Année + Mode 30 jours -->
              <div class="evolution-card__controls">
                <q-btn-toggle
                  v-model="evolutionFilterMode"
                  dense
                  no-caps
                  unelevated
                  class="evolution-mode-toggle"
                  :options="[
                    { label: '30 derniers jours', value: '30j' },
                    { label: 'Par mois', value: 'month' }
                  ]"
                  @update:model-value="onFilterModeChange"
                />

                <div v-if="evolutionFilterMode === 'month'" class="evolution-month-selector row items-center q-gutter-x-xs">
                  <q-select
                    v-model="selectedMonth"
                    dense
                    outlined
                    emit-value
                    map-options
                    :options="monthOptions"
                    class="month-select"
                    @update:model-value="fetchEvolutionData"
                  />
                  <q-select
                    v-model="selectedYear"
                    dense
                    outlined
                    emit-value
                    map-options
                    :options="yearOptions"
                    class="year-select"
                    @update:model-value="onYearChange"
                  />
                </div>

                <q-btn
                  round
                  flat
                  dense
                  icon="refresh"
                  :loading="evolutionLoading"
                  class="evolution-refresh-btn"
                  @click="fetchEvolutionData"
                >
                  <q-tooltip>Actualiser l'évolution</q-tooltip>
                </q-btn>
              </div>
            </div>

            <!-- Badges récapitulatifs pour la période sélectionnée -->
            <div class="evolution-summary-bar">
              <div class="evolution-summary-item">
                <span class="evolution-summary-label">Total période</span>
                <span class="evolution-summary-value text-primary">{{ evolutionStats.total }}</span>
              </div>
              <div class="evolution-summary-divider" />
              <div class="evolution-summary-item">
                <span class="evolution-summary-label">Moyenne journalière</span>
                <span class="evolution-summary-value">{{ evolutionStats.average }}</span>
              </div>
              <div class="evolution-summary-divider" />
              <div class="evolution-summary-item">
                <span class="evolution-summary-label">Pic d'activité</span>
                <span class="evolution-summary-value text-positive">
                  {{ evolutionStats.peak.val }} <small class="text-caption" v-if="evolutionStats.peak.val > 0">({{ evolutionStats.peak.date }})</small>
                </span>
              </div>
            </div>

            <!-- Canvas Graphique Grand Format -->
            <div class="chart-evolution__canvas-wrap chart-evolution__canvas-wrap--large q-pa-md">
              <div v-if="evolutionLoading" class="chart-overlay-loader">
                <q-spinner-dots color="primary" size="40px" />
              </div>
              <canvas ref="chartRef" />
            </div>
          </div>
        </section>

        <!-- Section unifiée : Demandes par prestation (Stats + Graphique combinés) -->
        <section class="dashboard-section">
          <div class="demandes-card prestations-unified-card">
            <div class="demandes-card__header prestations-card__header">
              <div class="row items-center justify-between full-width no-wrap">
                <div class="row items-center q-gutter-x-sm">
                  <div class="evolution-card__icon-badge" style="background: rgba(99, 102, 241, 0.12); color: #6366f1;">
                    <q-icon name="category" size="20px" />
                  </div>
                  <div>
                    <h3 class="demandes-card__title">Répartition des prestations</h3>
                    <p class="demandes-card__subtitle">Comparaison volume et ratio (VP vs INST+VAI)</p>
                  </div>
                </div>
                <div class="text-caption text-weight-medium text-grey-7">
                  Total : {{ prestationTotal }} demandes
                </div>
              </div>
            </div>

            <div class="prestations-unified-body q-pa-md">
              <!-- Cartes métriques côte à côte avec barres de progression proportionnelles -->
              <div class="prestation-metrics-grid">
                <div
                  v-for="p in prestationMetrics"
                  :key="p.label"
                  class="prestation-metric-card"
                  :style="{ '--accent-color': p.color }"
                >
                  <div class="row items-center justify-between q-mb-xs">
                    <span class="prestation-metric-label">{{ p.label }}</span>
                    <q-badge :style="{ backgroundColor: p.color }" class="text-white text-weight-bold">
                      {{ p.pct }}%
                    </q-badge>
                  </div>
                  <div class="row items-baseline justify-between q-mb-sm">
                    <span class="prestation-metric-value">{{ p.value }}</span>
                    <span class="text-caption text-grey-6">sur {{ prestationTotal }}</span>
                  </div>
                  <q-linear-progress
                    :value="p.ratio"
                    rounded
                    size="8px"
                    :style="{ color: p.color }"
                    track-color="grey-3"
                    class="prestation-progress"
                  />
                </div>
              </div>

              <!-- Graphique à barres intégré en grand format et équilibré -->
              <div class="prestations-chart-wrap q-mt-md">
                <canvas ref="barRef" />
              </div>
            </div>
          </div>
        </section>

        <section class="dashboard-section">
          <div class="demandes-card classement-card chart-card">
            <div class="demandes-card__header classement-card__header">
              <div class="row items-center justify-between full-width no-wrap">
                <div>
                  <h3 class="demandes-card__title">Classement et répartition des demandes</h3>
                  <p class="demandes-card__subtitle">Répartition par statut de validation et conformité</p>
                </div>
                <div class="row items-center q-gutter-x-sm">
                  <q-btn-toggle
                    v-model="pieViewType"
                    dense
                    no-caps
                    unelevated
                    class="evolution-mode-toggle"
                    :options="[
                      { icon: 'donut_large', value: 'doughnut', slot: 'donut' },
                      { icon: 'bar_chart', value: 'bar', slot: 'bars' }
                    ]"
                    @update:model-value="onPieViewTypeChange"
                  >
                    <template #donut>
                      <q-tooltip>Vue circulaire (Donut)</q-tooltip>
                    </template>
                    <template #bars>
                      <q-tooltip>Vue en barres horizontales</q-tooltip>
                    </template>
                  </q-btn-toggle>
                </div>
              </div>
            </div>

            <!-- Contenu adaptable en grille responsive (graphique + liste détaillée de répartition) -->
            <div class="classement-body q-pa-md">
              <div class="classement-chart-box">
                <div class="pie-chart-container">
                  <canvas ref="pieRef" class="pie-chart" />
                </div>
              </div>

              <!-- Cartes détaillées avec pourcentages et indicateurs visuels -->
              <div class="classement-legend-list">
                <div
                  v-for="(item, idx) in pieClassementDetails"
                  :key="item.label"
                  class="classement-legend-item"
                  :style="{ '--item-color': item.color }"
                >
                  <div class="classement-legend-left">
                    <span class="classement-legend-dot" :style="{ backgroundColor: item.color }" />
                    <div class="classement-legend-texts">
                      <span class="classement-legend-title">{{ item.label }}</span>
                      <span class="classement-legend-desc">{{ item.desc }}</span>
                    </div>
                  </div>
                  <div class="classement-legend-right text-right">
                    <div class="classement-legend-val">{{ item.value }}</div>
                    <div class="classement-legend-pct">{{ item.pct }}%</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <section class="dashboard-section">
          <div class="demandes-card">
            <div class="demandes-card__header">
              <h3 class="demandes-card__title">Dernières demandes</h3>
            </div>
            <div class="demandes-list">
              <div v-for="d in dvData.dernieres?.data || dvData.dernieres || []" :key="d.id" class="demande-item">
                <div class="demande-info">
                  <span class="demande-numero">{{ formatDocumentNumeroAnneeCourte(d.numero_demande) }}</span>
                  <span class="demande-client">{{ formatDemandePrestationLabel(d) }}</span>
                  <span class="demande-client">{{ d.client?.nom || '—' }}</span>
                  <span class="demande-client">{{ formatDateFr(d.date_demande) }}</span>
                  <BadgeStatut :statut="d.statut" />
                </div>
              </div>
              <div v-if="!dvData.dernieres?.length && !dvData.dernieres?.data?.length" class="demandes-empty">
                Aucune demande récente
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- ========== SECTION ADMIN (référentiel) ========== -->
      <div v-if="authStore.hasRole('admin') && adminData" class="dashboard-section">
        <div class="section-header">
          <h2 class="section-title">Référentiel système</h2>
          <p class="section-subtitle">Données de base du système</p>
        </div>
        <div class="metrics-grid metrics-grid--small">
          <div class="stat-card stat-card--compact">
            <div class="stat-card__icon-wrapper stat-card__icon-wrapper--blue">
              <q-icon name="people" class="stat-card__icon" />
            </div>
            <div class="stat-card__content">
              <div class="stat-card__label">Utilisateurs</div>
              <div class="stat-card__value">{{ adminData.utilisateurs }}</div>
            </div>
          </div>
          <div class="stat-card stat-card--compact">
            <div class="stat-card__icon-wrapper stat-card__icon-wrapper--green">
              <q-icon name="business" class="stat-card__icon" />
            </div>
            <div class="stat-card__content">
              <div class="stat-card__label">Clients</div>
              <div class="stat-card__value">{{ adminData.clients }}</div>
            </div>
          </div>
          <div class="stat-card stat-card--compact">
            <div class="stat-card__icon-wrapper stat-card__icon-wrapper--orange">
              <q-icon name="directions_car" class="stat-card__icon" />
            </div>
            <div class="stat-card__content">
              <div class="stat-card__label">Véhicules</div>
              <div class="stat-card__value">{{ adminData.vehicules }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- ========== SECTION TECHNICIEN / VÉRIFICATEUR ========== -->
      <div v-if="authStore.hasRole(['installateur', 'verificateur'])" class="dashboard-content">
        <!-- Hero Banner Technicien / Vérificateur -->
        <section class="dashboard-hero q-mb-lg">
          <div class="row items-center justify-between q-col-gutter-md">
            <div class="col-12 col-md-8">
              <div class="dashboard-hero__title">
                Bonjour, {{ currentUserName }} 👋
              </div>
              <div class="dashboard-hero__subtitle row items-center q-gutter-x-sm q-mt-xs">
                <q-badge color="primary" class="q-px-sm q-py-xs text-weight-medium">
                  {{ authStore.hasRole('verificateur') ? 'Vérificateur technique' : 'Installateur technique' }}
                </q-badge>
                <span>·</span>
                <span>Aujourd'hui : {{ todayFr }}</span>
              </div>
            </div>
            <div class="col-12 col-md-4 row justify-end q-gutter-sm">
              <q-btn
                unelevated
                color="primary"
                icon="pending_actions"
                label="Demandes à traiter"
                no-caps
                to="/demandes"
              >
                <q-badge v-if="techDemandesList.length" color="white" text-color="primary" floating rounded>
                  {{ techDemandesList.length }}
                </q-badge>
              </q-btn>
              <q-btn
                outline
                color="grey-8"
                icon="task_alt"
                label="Demandes traitées"
                no-caps
                to="/demandes-traitees"
              />
            </div>
          </div>
        </section>

        <!-- KPIs Technicien / Installateur / Vérificateur -->
        <section class="kpi-grid q-mb-lg">
          <div class="stat-card" style="border-left: 4px solid var(--primary, #1976d2)">
            <div class="stat-card__label">Demandes à traiter</div>
            <div class="stat-card__value text-primary">{{ techDemandesList.length }}</div>
          </div>
          <div class="stat-card" style="border-left: 4px solid #f59e0b">
            <div class="stat-card__label">{{ authStore.hasRole('installateur') ? "En cours d'installation" : "En cours d'intervention" }}</div>
            <div class="stat-card__value text-warning">{{ techEnCoursCount }}</div>
          </div>
          <div class="stat-card" style="border-left: 4px solid #0284c7">
            <div class="stat-card__label">En attente de démarrage</div>
            <div class="stat-card__value text-info">{{ techEnAttenteCount }}</div>
          </div>
          <div class="stat-card" style="border-left: 4px solid #10b981">
            <div class="stat-card__label">{{ authStore.hasRole('installateur') ? "Installations traitées" : "Historique traitées" }}</div>
            <div class="stat-card__value text-positive">{{ techTreatedCount }}</div>
          </div>
        </section>

        <!-- File active Technicien -->
        <section class="dashboard-section">
          <div class="section-header row items-center justify-between q-mb-md">
            <div>
              <h2 class="section-title">{{ authStore.hasRole('installateur') ? "File d'installation active" : "File de vérification active" }}</h2>
              <p class="section-subtitle">{{ authStore.hasRole('installateur') ? "Demandes assignées prêtes pour travaux d'installation" : "Demandes assignées prêtes pour contrôle technique" }}</p>
            </div>
            <q-btn
              flat
              dense
              no-caps
              color="primary"
              icon-right="arrow_forward"
              label="Voir toute la file"
              to="/demandes"
            />
          </div>

          <div class="demandes-card">
            <div v-if="techDemandesList.length" class="tech-demandes-grid q-pa-md">
              <div
                v-for="d in techDemandesList"
                :key="d.id"
                class="tech-demande-card"
                @click="$router.push('/demandes?demande_id=' + d.id)"
              >
                <div class="row items-center justify-between q-mb-xs">
                  <span class="tech-demande-card__ods">
                    {{ formatDocumentNumeroAnneeCourte(d.numero_demande) }}
                  </span>
                  <q-badge
                    rounded
                    outline
                    color="primary"
                    class="q-px-xs"
                  >
                    {{ d.demande_type?.code || 'VP' }}
                  </q-badge>
                </div>

                <div class="row items-center q-gutter-x-xs q-mb-xs">
                  <q-icon name="directions_car" size="16px" color="grey-6" />
                  <span class="text-weight-bold text-dark">
                    {{ d.vehicule?.immatriculation || '—' }}
                  </span>
                  <span v-if="d.vehicule?.marque" class="text-grey-6 text-caption">
                    · {{ d.vehicule.marque }}
                  </span>
                </div>

                <div class="text-caption text-grey-7 q-mb-md">
                  <q-icon name="person" size="14px" color="grey-5" class="q-mr-xs" />
                  {{ d.client?.nom || 'Client non renseigné' }}
                </div>

                <div class="row items-center justify-between q-pt-sm tech-demande-card__footer">
                  <BadgeStatut :statut="d.statut" />
                  <q-btn
                    unelevated
                    dense
                    no-caps
                    size="sm"
                    color="primary"
                    :icon="authStore.hasRole('installateur') ? 'build' : 'fact_check'"
                    :label="authStore.hasRole('installateur') ? 'Installer' : 'Vérifier'"
                    class="q-px-sm"
                    :to="'/demandes?demande_id=' + d.id"
                    @click.stop
                  />
                </div>
              </div>
            </div>
            <div v-else class="demandes-empty q-pa-xl text-center column flex-center">
              <q-icon name="check_circle" size="48px" color="positive" class="q-mb-sm" />
              <div class="text-subtitle1 text-weight-medium">Toutes vos demandes sont traitées !</div>
              <div class="text-caption text-grey-6">{{ authStore.hasRole('installateur') ? "Aucune demande en attente d'installation pour le moment." : "Aucune demande en attente de vérification pour le moment." }}</div>
            </div>
          </div>
        </section>
      </div>

      <!-- ========== SECTION RTS ========== -->
      <div v-if="authStore.hasRole(['rts', 'sous_rts']) && rtsData" class="dashboard-section">
        <div class="section-header">
          <h2 class="section-title">En attente de validation RTC</h2>
          <p class="section-subtitle">Demandes à vérifier avant validation finale</p>
        </div>
        <div class="demandes-card">
          <div class="demandes-list">
            <div v-for="d in rtsData.demandes?.data || rtsData.demandes || []" :key="d.id" class="demande-item demande-item--action">
              <div class="demande-info">
                <span class="demande-numero">{{ formatDocumentNumeroAnneeCourte(d.numero_demande) }}</span>
                <span class="demande-client">{{ d.client?.nom }}</span>
              </div>
              <q-btn dense flat color="primary" label="Voir" :to="'/demandes'" />
            </div>
            <div v-if="!rtsData.demandes?.length && !rtsData.demandes?.data?.length" class="demandes-empty">
              Aucune demande en attente de validation
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { fetchDashboardData } from '../utils/dashboardDataCache'
import { useAuthStore } from '../stores/auth'
import { useDataRefreshListener } from '../composables/useDataRefreshListener'
import BadgeStatut from '../components/ui/BadgeStatut.vue'
import { formatDemandePrestationLabel } from '../utils/demandeListDisplay'
import { formatDocumentNumeroAnneeCourte } from '../utils/documentNumeroDisplay'

/**
 * Chart.js (~200 Ko) est chargé à la demande : le tableau de bord s'affiche
 * immédiatement, les graphiques arrivent juste après (et sont mis en cache
 * par le navigateur pour les ouvertures suivantes).
 */
let chartJsPromise = null
function loadChartJs() {
  if (!chartJsPromise) {
    chartJsPromise = import('chart.js').then((mod) => {
      const { Chart, registerables } = mod
      Chart.register(...registerables)
      return Chart
    })
  }
  return chartJsPromise
}

const $q = useQuasar()
const authStore = useAuthStore()
const isDarkMode = computed(() => $q.dark.isActive)
const loading = ref(true)
const dvData = ref(null)
const alertsData = ref(null)
const delaisData = ref(null)
const adminData = ref(null)
const techData = ref(null)
const rtsData = ref(null)
const chartRef = ref(null)
const barRef = ref(null)
const pieRef = ref(null)
let chartInstance = null
let barInstance = null
let pieInstance = null

const doughnutCenterTextPlugin = {
  id: 'doughnutCenterTextPlugin',
  afterDraw(chart) {
    const value = chart?.options?.plugins?.centerText?.value
    const label = chart?.options?.plugins?.centerText?.label
    if (value == null || !chart?.ctx) return
    const { ctx, chartArea } = chart
    const x = (chartArea.left + chartArea.right) / 2
    const y = (chartArea.top + chartArea.bottom) / 2
    const color = $q.dark.isActive ? '#f8fafc' : '#0f172a'
    const muted = $q.dark.isActive ? '#94a3b8' : '#6b7280'

    ctx.save()
    ctx.textAlign = 'center'
    ctx.fillStyle = color
    ctx.font = '700 42px Inter, "Segoe UI", sans-serif'
    ctx.fillText(String(value), x, y + 8)
    ctx.fillStyle = muted
    ctx.font = '500 15px Inter, "Segoe UI", sans-serif'
    ctx.fillText(String(label || ''), x, y + 34)
    ctx.restore()
  },
}

const dvTotalCount = computed(() => {
  const t = dvData.value?.totaux?.demandes
  if (t != null) return Number(t) || 0
  const m = dvData.value?.par_statut
  if (!m) return 0
  return Object.values(m).reduce((sum, n) => sum + (Number(n) || 0), 0)
})

const currentUserName = computed(() => {
  const u = authStore.user || {}
  return u.name || u.nom || u.username || 'Utilisateur'
})

const techTreatedCount = ref(0)

const techDemandesList = computed(() => {
  return techData.value?.demandes?.data || techData.value?.demandes || []
})

const techEnCoursCount = computed(() => {
  return techDemandesList.value.filter((d) => d.statut === 'en_cours').length
})

const techEnAttenteCount = computed(() => {
  return techDemandesList.value.filter((d) => d.statut !== 'en_cours' && d.statut !== 'terminee_technicien').length
})

const todayFr = computed(() =>
  new Date().toLocaleDateString('fr-FR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  }),
)

const typeStatsRows = computed(() => {
  const prestations = dvData.value?.prestations || {}
  return [
    { label: 'VP', value: Number(prestations.vp ?? prestations.vp_seul ?? 0) },
    {
      label: 'INST+VAI',
      value: Number(prestations.installation_vai ?? prestations.vai_et_installation ?? 0),
    },
  ]
})

const barTypeRows = computed(() => typeStatsRows.value)

const prestationTotal = computed(() => {
  return typeStatsRows.value.reduce((acc, curr) => acc + curr.value, 0)
})

const prestationMetrics = computed(() => {
  const total = prestationTotal.value
  const colors = ['#3b82f6', '#10b981']
  return typeStatsRows.value.map((r, i) => {
    const val = r.value
    const pct = total > 0 ? Math.round((val / total) * 100) : 0
    const ratio = total > 0 ? val / total : 0
    return {
      ...r,
      pct,
      ratio,
      color: colors[i] || '#6366f1',
    }
  })
})

const pieViewType = ref('doughnut') // 'doughnut' | 'bar'

const pieClassementColors = [
  { border: '#10b981', bg: '#34d399', desc: 'Demandes certifiées et validées avec succès' },
  { border: '#3b82f6', bg: '#60a5fa', desc: 'En cours de saisie, assignation ou traitement' },
  { border: '#f59e0b', bg: '#fbbf24', desc: 'Refus (non-conformité / refus constaté, hors refus client)' },
  { border: '#f97316', bg: '#fb923c', desc: 'Non conforme (NOK) selon le type de question' },
  { border: '#ef4444', bg: '#f87171', desc: 'Refusée après constat ou désaccord client' },
]

const pieClassementRows = computed(() => {
  const validees = Number(dvData.value?.totaux?.validees ?? dvData.value?.par_statut?.validee ?? 0)
  const enCours = Number(dvData.value?.totaux?.en_traitement ?? 0)
  const refus = Number(dvData.value?.rejets?.refus ?? dvData.value?.rejets?.non_conforme ?? 0)
  const nonConforme = Number(dvData.value?.rejets?.nok ?? 0)
  const refusClient = Number(dvData.value?.rejets?.refus_client ?? 0)
  return [
    { label: 'Validées', value: validees },
    { label: 'En cours', value: enCours },
    { label: 'Refus', value: refus },
    { label: 'Non conforme', value: nonConforme },
    { label: 'Refus client', value: refusClient },
  ]
})

const pieClassementDetails = computed(() => {
  const rows = pieClassementRows.value
  const total = rows.reduce((acc, r) => acc + (Number(r.value) || 0), 0)
  return rows.map((r, i) => {
    const val = Number(r.value) || 0
    const pct = total > 0 ? Math.round((val / total) * 100) : 0
    const colorInfo = pieClassementColors[i] || { bg: '#94a3b8', border: '#64748b', desc: '' }
    return {
      ...r,
      pct,
      color: colorInfo.bg,
      borderColor: colorInfo.border,
      desc: colorInfo.desc,
    }
  })
})

function onPieViewTypeChange() {
  nextTick(() => {
    drawPieChart()
  })
}

function formatDateFr(v) {
  if (!v) return '—'
  const d = new Date(v)
  if (Number.isNaN(d.getTime())) return v
  return d.toLocaleDateString('fr-FR')
}

function pctOfTotal(n) {
  const total = dvTotalCount.value
  const v = Number(n) || 0
  if (!total) return '—'
  return `${Math.round((v / total) * 100)}%`
}

function formatSatisfactionPct(v) {
  if (v == null || Number.isNaN(Number(v))) return '—'
  return `${Number(v)}%`
}

function formatHeures(v) {
  if (v == null || Number.isNaN(Number(v))) return '—'
  const n = Number(v)
  if (n < 1) return `${Math.round(n * 60)} min`
  if (n < 24) return `${n.toFixed(1)} h`
  return `${(n / 24).toFixed(1)} j`
}

const evolutionFilterMode = ref('30j') // '30j' | 'month'
const selectedMonth = ref(String(new Date().getMonth() + 1).padStart(2, '0'))
const selectedYear = ref(new Date().getFullYear())
const evolutionLoading = ref(false)

const allMonths = [
  { label: 'Janvier', value: '01' },
  { label: 'Février', value: '02' },
  { label: 'Mars', value: '03' },
  { label: 'Avril', value: '04' },
  { label: 'Mai', value: '05' },
  { label: 'Juin', value: '06' },
  { label: 'Juillet', value: '07' },
  { label: 'Août', value: '08' },
  { label: 'Septembre', value: '09' },
  { label: 'Octobre', value: '10' },
  { label: 'Novembre', value: '11' },
  { label: 'Décembre', value: '12' },
]

// Date de départ : première demande enregistrée (ex: '2025-01') ou repli sur l'année courante
const startAppDate = computed(() => {
  const d = dvData.value?.premiere_demande_date
  if (d && /^\d{4}-\d{2}$/.test(d)) {
    const [y, m] = d.split('-')
    return { year: parseInt(y, 10), month: parseInt(m, 10) }
  }
  return { year: new Date().getFullYear(), month: 1 }
})

const yearOptions = computed(() => {
  const currentY = new Date().getFullYear()
  const startY = Math.min(startAppDate.value.year, currentY)
  const years = []
  for (let y = currentY; y >= startY; y--) {
    years.push({ label: String(y), value: y })
  }
  return years
})

// Mois autorisés pour l'année sélectionnée (pas avant le mois de démarrage si première année, et pas dans le futur si année courante)
const monthOptions = computed(() => {
  const now = new Date()
  const currentY = now.getFullYear()
  const currentM = now.getMonth() + 1
  const selY = Number(selectedYear.value)
  const startY = startAppDate.value.year
  const startM = startAppDate.value.month

  return allMonths.filter((m) => {
    const mNum = parseInt(m.value, 10)
    // Si c'est l'année de démarrage, ne pas proposer les mois antérieurs
    if (selY === startY && mNum < startM) {
      return false
    }
    // Si c'est l'année courante, ne pas proposer les mois futurs
    if (selY === currentY && mNum > currentM) {
      return false
    }
    return true
  })
})

function onYearChange() {
  // Si le mois sélectionné n'est pas dans la liste des mois disponibles pour cette année, replier sur le dernier disponible
  const available = monthOptions.value
  if (available.length && !available.some((m) => m.value === selectedMonth.value)) {
    selectedMonth.value = available[available.length - 1].value
  }
  fetchEvolutionData()
}

const evolutionPeriodLabel = computed(() => {
  if (evolutionFilterMode.value === '30j') {
    return 'Activité journalière des 30 derniers jours'
  }
  const m = allMonths.find((o) => o.value === selectedMonth.value)?.label || selectedMonth.value
  return `Activité détaillée pour ${m} ${selectedYear.value}`
})

const evolutionStats = computed(() => {
  const data = dvData.value?.evolution_30j || []
  if (!data.length) {
    return { total: 0, average: '0', peak: { val: 0, date: '—' } }
  }
  const total = data.reduce((acc, curr) => acc + (Number(curr.total) || 0), 0)
  const average = (total / data.length).toFixed(1)
  let peakVal = 0
  let peakDate = '—'
  for (const item of data) {
    const val = Number(item.total) || 0
    if (val >= peakVal) {
      peakVal = val
      peakDate = item.date
    }
  }
  return {
    total,
    average,
    peak: { val: peakVal, date: peakDate !== '—' ? formatDateFr(peakDate) : '—' },
  }
})

function onFilterModeChange() {
  fetchEvolutionData()
}

async function fetchEvolutionData() {
  if (!authStore.hasRole(['admin', 'dv', 'rts', 'sous_rts'])) return
  evolutionLoading.value = true
  try {
    const params = {}
    if (evolutionFilterMode.value === 'month') {
      params.mois = `${selectedYear.value}-${selectedMonth.value}`
    }
    const { data } = await http.get('/statistiques/dv', { params })
    if (dvData.value) {
      dvData.value.evolution_30j = data.evolution_30j
    } else {
      dvData.value = data
    }
    await nextTick()
    drawChart()
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: 'Erreur lors du chargement des statistiques dévolution.',
      position: 'bottom-right',
    })
  } finally {
    evolutionLoading.value = false
  }
}

async function load(opts = {}) {
  const silent = opts.background === true
  // Chart.js est téléchargé EN PARALLÈLE des données (sans bloquer l'affichage)
  void loadChartJs()
  if (!silent) loading.value = true
  try {
    const promises = []

    if (authStore.hasRole(['admin', 'dv', 'rts', 'sous_rts'])) {
      const params = {}
      if (evolutionFilterMode.value === 'month') {
        params.mois = `${selectedYear.value}-${selectedMonth.value}`
      }
      promises.push(fetchDashboardData('/statistiques/dv', params).then((data) => { dvData.value = data }))
      promises.push(
        fetchDashboardData('/dashboard/alerts')
          .then((data) => { alertsData.value = data })
          .catch(() => { alertsData.value = null }),
      )
      promises.push(
        fetchDashboardData('/statistiques/delais')
          .then((data) => { delaisData.value = data })
          .catch(() => { delaisData.value = null }),
      )
    }
    if (authStore.hasRole('admin')) {
      promises.push(fetchDashboardData('/statistiques/admin').then((data) => { adminData.value = data }))
    }
    if (authStore.hasRole(['installateur', 'verificateur'])) {
      promises.push(fetchDashboardData('/statistiques/technicien').then((data) => { techData.value = data }))
      promises.push(
        fetchDashboardData('/demandes', { scope: 'technicien_traitees', per_page: 1 })
          .then((data) => {
            techTreatedCount.value = data?.meta?.total ?? 0
          })
          .catch(() => {
            techTreatedCount.value = 0
          }),
      )
    }
    if (authStore.hasRole(['rts', 'sous_rts'])) {
      promises.push(fetchDashboardData('/statistiques/rts').then((data) => { rtsData.value = data }))
    }

    await Promise.all(promises)
  } finally {
    if (!silent) loading.value = false
    await nextTick()
    // Graphiques chargés à la demande (chart.js n'est pas dans le bundle de départ)
    void Promise.all([drawChart(), drawBarChart(), drawPieChart()])
  }
}

function chartThemeColors() {
  const dark = $q.dark.isActive
  if (dark) {
    return {
      line: '#38bdf8',
      fillStart: 'rgba(56, 189, 248, 0.35)',
      fillEnd: 'rgba(56, 189, 248, 0.01)',
      point: '#38bdf8',
      pointBorder: '#0f172a',
      grid: 'rgba(148, 163, 184, 0.12)',
      ticks: '#94a3b8',
      tooltipBg: '#0f172a',
      tooltipBorder: 'rgba(255, 255, 255, 0.15)',
      tooltipText: '#f8fafc',
    }
  }
  return {
    line: '#0284c7',
    fillStart: 'rgba(2, 132, 199, 0.28)',
    fillEnd: 'rgba(2, 132, 199, 0.01)',
    point: '#0284c7',
    pointBorder: '#ffffff',
    grid: 'rgba(15, 23, 42, 0.06)',
    ticks: '#64748b',
    tooltipBg: '#1e293b',
    tooltipBorder: 'rgba(255, 255, 255, 0.1)',
    tooltipText: '#ffffff',
  }
}

async function drawChart() {
  if (!chartRef.value || !dvData.value?.evolution_30j?.length) {
    if (chartInstance) {
      chartInstance.destroy()
      chartInstance = null
    }
    return
  }
  const Chart = await loadChartJs()
  if (!chartRef.value) return
  const items = dvData.value.evolution_30j
  // Formatage des dates sur l'axe X : JJ/MM
  const labels = items.map((x) => {
    if (!x.date) return ''
    const parts = x.date.split('-')
    if (parts.length === 3) {
      return `${parts[2]}/${parts[1]}`
    }
    return x.date
  })
  const values = items.map((x) => x.total)
  const c = chartThemeColors()

  if (chartInstance) chartInstance.destroy()

  const ctx = chartRef.value.getContext('2d')
  let gradient = null
  if (ctx) {
    gradient = ctx.createLinearGradient(0, 0, 0, 340)
    gradient.addColorStop(0, c.fillStart)
    gradient.addColorStop(1, c.fillEnd)
  }

  chartInstance = new Chart(chartRef.value, {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'Demandes créées',
          data: values,
          borderColor: c.line,
          borderWidth: 2.5,
          backgroundColor: gradient || c.fillStart,
          pointBackgroundColor: c.point,
          pointBorderColor: c.pointBorder,
          pointBorderWidth: 2,
          pointRadius: values.length > 20 ? 3 : 4,
          pointHoverRadius: 6,
          pointHoverBackgroundColor: c.point,
          pointHoverBorderColor: '#ffffff',
          pointHoverBorderWidth: 2.5,
          tension: 0.35,
          fill: true,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: {
        mode: 'index',
        intersect: false,
      },
      layout: {
        padding: { top: 16, right: 16, bottom: 8, left: 8 },
      },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: c.tooltipBg,
          borderColor: c.tooltipBorder,
          borderWidth: 1,
          titleColor: c.tooltipText,
          bodyColor: c.tooltipText,
          titleFont: { size: 13, weight: '600' },
          bodyFont: { size: 12 },
          padding: 10,
          boxPadding: 4,
          usePointStyle: true,
          callbacks: {
            title(tooltipItems) {
              const idx = tooltipItems[0]?.dataIndex
              const rawDate = items[idx]?.date
              if (rawDate) {
                return formatDateFr(rawDate)
              }
              return tooltipItems[0]?.label || ''
            },
            label(context) {
              const val = context.parsed.y
              return ` ${val} ${val > 1 ? 'demandes enregistrées' : 'demande enregistrée'}`
            },
          },
        },
      },
      scales: {
        x: {
          ticks: {
            maxRotation: 0,
            autoSkip: true,
            maxTicksLimit: 14,
            color: c.ticks,
            font: { size: 11, weight: '500' },
          },
          grid: { color: c.grid, drawBorder: false },
        },
        y: {
          beginAtZero: true,
          ticks: {
            color: c.ticks,
            precision: 0,
            font: { size: 11, weight: '500' },
            padding: 8,
          },
          grid: { color: c.grid, drawBorder: false },
        },
      },
    },
  })
}

async function drawPieChart() {
  if (!pieRef.value) {
    if (pieInstance) {
      pieInstance.destroy()
      pieInstance = null
    }
    return
  }
  const Chart = await loadChartJs()
  if (!pieRef.value) return

  const details = pieClassementDetails.value
  const labels = details.map((r) => r.label)
  const data = details.map((r) => Number(r.value) || 0)

  if (data.every((x) => x === 0)) {
    if (pieInstance) {
      pieInstance.destroy()
      pieInstance = null
    }
    return
  }

  const dark = $q.dark.isActive
  const borderCol = dark ? '#1e293b' : '#ffffff'
  const textColor = dark ? '#94a3b8' : '#64748b'
  const total = data.reduce((sum, n) => sum + (Number(n) || 0), 0)
  const bgColors = details.map((d) => d.color)
  const hoverColors = details.map((d) => d.borderColor)

  if (pieInstance) pieInstance.destroy()

  if (pieViewType.value === 'bar') {
    pieInstance = new Chart(pieRef.value, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          data,
          backgroundColor: bgColors,
          hoverBackgroundColor: hoverColors,
          borderRadius: 8,
          borderWidth: 0,
          barPercentage: 0.65,
        }],
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label(ctx) {
                const v = Number(ctx.raw) || 0
                const pct = total ? Math.round((v / total) * 100) : 0
                return ` ${v} demandes (${pct}%)`
              },
            },
          },
        },
        scales: {
          x: {
            beginAtZero: true,
            ticks: { color: textColor, precision: 0 },
            grid: { color: dark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.06)' },
          },
          y: {
            ticks: { color: textColor, font: { weight: 600 } },
            grid: { display: false },
          },
        },
      },
    })
    return
  }

  // Vue Donut moderne avec anneau fin et légendes déportées dans les cartes
  pieInstance = new Chart(pieRef.value, {
    type: 'doughnut',
    plugins: [doughnutCenterTextPlugin],
    data: {
      labels,
      datasets: [{
        data,
        backgroundColor: bgColors,
        hoverBackgroundColor: hoverColors,
        borderColor: borderCol,
        borderWidth: 3,
        hoverOffset: 8,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      animation: {
        animateScale: true,
        animateRotate: true,
      },
      layout: { padding: 12 },
      plugins: {
        centerText: {
          value: total,
          label: 'Total',
        },
        legend: {
          display: false, // Affiché dans les cartes interactives sur le côté
        },
        tooltip: {
          callbacks: {
            label(ctx) {
              const v = Number(ctx.raw) || 0
              const pct = total ? Math.round((v / total) * 100) : 0
              return ` ${ctx.label}: ${v} (${pct}%)`
            },
          },
        },
      },
    },
  })
}

async function drawBarChart() {
  if (!barRef.value) {
    if (barInstance) {
      barInstance.destroy()
      barInstance = null
    }
    return
  }
  const Chart = await loadChartJs()
  if (!barRef.value) return

  const rows = barTypeRows.value
  const labels = rows.map((r) => r.label)
  const data = rows.map((r) => Number(r.value) || 0)
  const dark = $q.dark.isActive
  const gridColor = dark ? 'rgba(148, 163, 184, 0.18)' : 'rgba(15, 23, 42, 0.06)'
  const tickColor = dark ? '#94a3b8' : '#64748b'
  const dataLabelColor = dark ? '#f8fafc' : '#0f172a'

  if (barInstance) barInstance.destroy()
  barInstance = new Chart(barRef.value, {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label: 'Demandes',
          data,
          backgroundColor: ['#60a5fa', '#34d399'],
          hoverBackgroundColor: ['#3b82f6', '#10b981'],
          borderRadius: 14,
          borderWidth: 0,
          borderSkipped: false,
          barPercentage: 0.78,
          categoryPercentage: 0.8,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        duration: 650,
      },
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label(ctx) {
              return `Demandes: ${Number(ctx.raw) || 0}`
            },
          },
        },
      },
      scales: {
        x: {
          ticks: { color: tickColor, font: { size: 12, weight: 600 } },
          grid: { display: false },
          border: { display: false },
        },
        y: {
          beginAtZero: true,
          ticks: {
            color: tickColor,
            precision: 0,
            font: { size: 11, weight: 500 },
          },
          grid: { color: gridColor },
          border: { display: false },
        },
      },
      onHover(_, activeElements) {
        if (!barRef.value) return
        barRef.value.style.cursor = activeElements?.length ? 'pointer' : 'default'
      },
    },
    plugins: [{
      id: 'barValueLabelPlugin',
      afterDatasetsDraw(chart) {
        const { ctx } = chart
        const meta = chart.getDatasetMeta(0)
        ctx.save()
        ctx.fillStyle = dataLabelColor
        ctx.font = '600 12px Inter, "Segoe UI", sans-serif'
        ctx.textAlign = 'center'
        meta.data.forEach((bar, idx) => {
          const val = data[idx] ?? 0
          ctx.fillText(String(val), bar.x, bar.y - 8)
        })
        ctx.restore()
      },
    }],
  })
}

onMounted(load)
watch(() => authStore.user, load)
watch(() => $q.dark.isActive, () => {
  nextTick(() => {
    drawChart()
    drawBarChart()
    drawPieChart()
  })
})
useDataRefreshListener(load)
</script>

<style scoped>
/* ========== Layout ========== */
.dashboard-page {
  padding: 1.5rem;
  max-width: 1400px;
  margin: 0 auto;
}

.dashboard-header {
  margin-top: 0;
  margin-bottom: 0.75rem;
}

.dashboard-content {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.dashboard-hero {
  padding: 1rem 1.25rem;
  border-radius: 0.75rem;
  border: 1px solid var(--border, #e5e7eb);
  background: var(--bg-secondary, #ffffff);
}

.dashboard-hero__title {
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--text-primary, #111827);
}

.dashboard-hero__subtitle {
  margin-top: 0.25rem;
  color: var(--text-secondary, #6b7280);
  font-size: 0.82rem;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
  gap: 0.75rem;
}

.kpi-grid .stat-card {
  display: block;
  padding: 1rem;
}

.split-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 0.75rem;
}

/* ========== Section Unifiée Prestations UI/UX ========== */
.prestations-unified-card {
  width: 100%;
}

.prestations-card__header {
  padding: 1.1rem 1.4rem;
  background: var(--bg-card-header, rgba(0, 0, 0, 0.015));
}

.prestations-unified-body {
  display: flex;
  flex-direction: column;
}

.prestation-metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 1rem;
}

.prestation-metric-card {
  padding: 1rem 1.1rem;
  border-radius: 0.75rem;
  background: var(--bg-hover, #f8fafc);
  border: 1px solid var(--border, #e2e8f0);
  border-top: 3px solid var(--accent-color, #3b82f6);
  transition: all 0.2s ease;
}

.prestation-metric-card:hover {
  transform: translateY(-2px);
  background: var(--bg-secondary, #ffffff);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
}

.dashboard-page--dark .prestation-metric-card {
  background: #1e293b;
  border-color: #334155;
  border-top-color: var(--accent-color, #60a5fa);
}

.dashboard-page--dark .prestation-metric-card:hover {
  background: #253349;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
}

.prestation-metric-label {
  font-size: 0.85rem;
  font-weight: 700;
  color: var(--text-primary, #0f172a);
}

.dashboard-page--dark .prestation-metric-label {
  color: #f1f5f9;
}

.prestation-metric-value {
  font-size: 1.6rem;
  font-weight: 800;
  line-height: 1;
  color: var(--text-primary, #0f172a);
}

.dashboard-page--dark .prestation-metric-value {
  color: #f8fafc;
}

.prestation-progress {
  border-radius: 4px;
}

.prestations-chart-wrap {
  height: 220px;
  position: relative;
  width: 100%;
}

.prestations-chart-wrap canvas {
  width: 100% !important;
  height: 100% !important;
}

.chart-card {
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.chart-card:hover {
  transform: translateY(-2px);
  border-color: rgba(96, 165, 250, 0.45);
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.12);
}

.dashboard-page--dark .chart-card:hover {
  border-color: rgba(96, 165, 250, 0.55);
  box-shadow: 0 12px 24px rgba(0, 0, 0, 0.35);
}

.type-stats {
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}

.type-stats__row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.55rem 0.65rem;
  border-radius: 0.5rem;
  background: var(--bg-hover, #f9fafb);
}

.dashboard-title {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
  line-height: 1.25;
  color: var(--text-primary, #111827);
}

.loading-container {
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 3rem;
}

/* ========== Sections ========== */
.dashboard-section {
  margin-bottom: 1.25rem;
}

.dashboard-section--metrics {
  margin-bottom: 1rem;
}

.section-header {
  margin-bottom: 0.75rem;
}

.section-title {
  font-size: 1rem;
  font-weight: 600;
  margin: 0 0 0.25rem 0;
  color: var(--text-primary, #111827);
}

.section-subtitle {
  font-size: 0.75rem;
  color: var(--text-secondary, #6b7280);
  margin: 0;
}

/* ========== Grille unique : KPI + qualité + graphiques côte à côte ========== */
.metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 0.65rem;
  align-items: start;
}

.metrics-grid--small {
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
}

.stat-card--full-width {
  grid-column: 1 / -1;
}

/* Cartes avec graphique : même ligne icône + contenu que les autres stat-card */
.stat-card--chart-block .stat-card__content {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.stat-card--chart-block .stat-card__footer--tight {
  margin-top: 0.125rem;
  line-height: 1.35;
}

/* ========== Section Évolution Grandes Dimensions ========== */
.chart-evolution-section {
  width: 100%;
}

.evolution-card {
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}

.evolution-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1rem;
  padding: 1.1rem 1.4rem;
  background: var(--bg-card-header, rgba(0, 0, 0, 0.015));
}

.evolution-card__header-left {
  display: flex;
  align-items: center;
}

.evolution-card__title-row {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.evolution-card__icon-badge {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 10px;
  background: rgba(2, 132, 199, 0.12);
  color: #0284c7;
}

.dashboard-page--dark .evolution-card__icon-badge {
  background: rgba(56, 189, 248, 0.16);
  color: #38bdf8;
}

.evolution-card__controls {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.evolution-mode-toggle {
  background: var(--bg-hover, #f1f5f9);
  border: 1px solid var(--border, #e2e8f0);
  border-radius: 8px;
  font-size: 0.82rem;
  font-weight: 500;
}

.dashboard-page--dark .evolution-mode-toggle {
  background: #1e293b;
  border-color: #334155;
}

.evolution-month-selector {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.month-select {
  width: 135px;
}

.year-select {
  width: 95px;
}

.evolution-refresh-btn {
  color: var(--text-secondary, #64748b);
  transition: transform 0.2s ease;
}

.evolution-refresh-btn:hover {
  transform: rotate(45deg);
}

.evolution-summary-bar {
  display: flex;
  align-items: center;
  gap: 1.75rem;
  padding: 0.85rem 1.4rem;
  background: var(--bg-hover, #f8fafc);
  border-bottom: 1px solid var(--border, #e5e7eb);
  overflow-x: auto;
}

.dashboard-page--dark .evolution-summary-bar {
  background: #131c2e;
  border-color: #1e293b;
}

.evolution-summary-item {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.evolution-summary-label {
  font-size: 0.72rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-secondary, #64748b);
}

.evolution-summary-value {
  font-size: 1.25rem;
  font-weight: 700;
  color: var(--text-primary, #0f172a);
}

.dashboard-page--dark .evolution-summary-value {
  color: #f1f5f9;
}

.evolution-summary-divider {
  width: 1px;
  height: 28px;
  background: var(--border, #cbd5e1);
}

.dashboard-page--dark .evolution-summary-divider {
  background: #334155;
}

.chart-evolution__canvas-wrap {
  height: 260px;
  max-height: 260px;
  width: 100%;
  position: relative;
  overflow: hidden;
}

.chart-evolution__canvas-wrap--large {
  height: 360px;
  max-height: 380px;
}

.chart-overlay-loader {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(255, 255, 255, 0.65);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 5;
  backdrop-filter: blur(2px);
}

.dashboard-page--dark .chart-overlay-loader {
  background: rgba(15, 23, 42, 0.65);
}

.chart-evolution__canvas-wrap canvas {
  display: block;
  width: 100% !important;
  height: 100% !important;
}

/* ========== Carte statistique ========== */
.stat-card {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
  padding: 1rem 1.1rem;
  border-radius: 0.75rem;
  background: var(--bg-secondary, #ffffff);
  border: 1px solid var(--border, #e5e7eb);
  transition: all 0.2s ease;
}

.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.dashboard-page--dark .stat-card:hover {
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.35);
}

.stat-card--compact {
  padding: 1rem;
}

.stat-card__icon-wrapper {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 0.5rem;
  flex-shrink: 0;
}

.stat-card__icon-wrapper--blue {
  background: #eff6ff;
  color: #3b82f6;
}

.stat-card__icon-wrapper--green {
  background: #ecfdf5;
  color: #10b981;
}

.stat-card__icon-wrapper--orange {
  background: #fff7ed;
  color: #f97316;
}

.stat-card__icon-wrapper--purple {
  background: #f5f3ff;
  color: #8b5cf6;
}

.stat-card__icon-wrapper--red {
  background: #fef2f2;
  color: #ef4444;
}

.stat-card__icon-wrapper--teal {
  background: #f0fdfa;
  color: #14b8a6;
}

.stat-card__icon {
  font-size: 22px;
}

.stat-card__content {
  flex: 1;
}

.stat-card__label {
  font-size: 0.6875rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-secondary, #6b7280);
  margin-bottom: 0.25rem;
}

.stat-card__value {
  font-size: 1.75rem;
  font-weight: 700;
  line-height: 1.2;
  color: var(--text-primary, #111827);
}

.stat-card__footer {
  font-size: 0.75rem;
  margin-top: 0.5rem;
  color: var(--text-secondary, #6b7280);
}

.stat-card__trend {
  font-weight: 600;
  margin-right: 0.25rem;
}

.stat-card__trend--up {
  color: #10b981;
}

.stat-card__trend--down {
  color: #ef4444;
}

/* ========== Section Classement Adaptable UI/UX ========== */
.classement-card {
  width: 100%;
}

.classement-card__header {
  padding: 1.1rem 1.4rem;
  background: var(--bg-card-header, rgba(0, 0, 0, 0.015));
}

.classement-body {
  display: grid;
  grid-template-columns: minmax(280px, 1.2fr) minmax(280px, 1.8fr);
  gap: 1.5rem;
  align-items: center;
}

@media (max-width: 900px) {
  .classement-body {
    grid-template-columns: 1fr;
  }
}

.classement-chart-box {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 280px;
}

.pie-chart-container {
  position: relative;
  height: 280px;
  width: 100%;
  max-width: 320px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.pie-chart {
  display: block;
  width: 100% !important;
  height: 100% !important;
}

.classement-legend-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.classement-legend-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.85rem 1rem;
  border-radius: 0.65rem;
  background: var(--bg-hover, #f8fafc);
  border: 1px solid var(--border, #e2e8f0);
  border-left: 4px solid var(--item-color, #3b82f6);
  transition: all 0.2s ease;
}

.classement-legend-item:hover {
  transform: translateX(4px);
  background: var(--bg-secondary, #ffffff);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.dashboard-page--dark .classement-legend-item {
  background: #1e293b;
  border-color: #334155;
  border-left-color: var(--item-color, #38bdf8);
}

.dashboard-page--dark .classement-legend-item:hover {
  background: #253349;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
}

.classement-legend-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 0;
}

.classement-legend-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}

.classement-legend-texts {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.classement-legend-title {
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--text-primary, #0f172a);
}

.dashboard-page--dark .classement-legend-title {
  color: #f1f5f9;
}

.classement-legend-desc {
  font-size: 0.76rem;
  color: var(--text-secondary, #64748b);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-top: 0.1rem;
}

.classement-legend-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  flex-shrink: 0;
  padding-left: 0.75rem;
}

.classement-legend-val {
  font-size: 1.15rem;
  font-weight: 700;
  color: var(--text-primary, #0f172a);
}

.dashboard-page--dark .classement-legend-val {
  color: #f8fafc;
}

.classement-legend-pct {
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--text-secondary, #64748b);
}

/* ========== Liste des demandes ========== */
.demandes-card {
  background: var(--bg-secondary, #ffffff);
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 0.75rem;
  overflow: hidden;
}

.demandes-card__header {
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--border, #e5e7eb);
}

.demandes-card__title {
  font-size: 0.95rem;
  font-weight: 700;
  margin: 0 0 0.2rem;
  color: var(--text-primary, #111827);
}

.demandes-card__subtitle {
  margin: 0;
  color: var(--text-secondary, #94a3b8);
  font-size: 0.8rem;
  font-weight: 500;
}

.demandes-list {
  padding: 0.5rem 0;
}

.demande-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem 1.25rem;
  border-bottom: 1px solid var(--border, #f3f4f6);
  transition: background 0.2s;
}

.demande-item:hover {
  background: var(--bg-hover, #f9fafb);
}

.demande-item--action {
  cursor: pointer;
}

.demande-info {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}

.demande-numero {
  font-weight: 600;
  font-size: 0.875rem;
  color: var(--text-primary, #111827);
}

.demande-client {
  font-size: 0.75rem;
  color: var(--text-secondary, #6b7280);
}

.demandes-empty {
  text-align: center;
  padding: 2rem;
  color: var(--text-secondary, #9ca3af);
  font-size: 0.875rem;
}

.stat-card__footer-muted {
  opacity: 0.92;
}

/* Pastilles d’icônes : fonds clairs par défaut, tons compatibles sombre */
.dashboard-page--dark .stat-card__icon-wrapper--blue {
  background: #1e3a5f;
  color: #60a5fa;
}

.dashboard-page--dark .stat-card__icon-wrapper--green {
  background: #1c4532;
  color: #34d399;
}

.dashboard-page--dark .stat-card__icon-wrapper--orange {
  background: #422006;
  color: #fb923c;
}

.dashboard-page--dark .stat-card__icon-wrapper--purple {
  background: #2e1065;
  color: #a78bfa;
}

.dashboard-page--dark .stat-card__icon-wrapper--red {
  background: #4a1c1c;
  color: #f87171;
}

.dashboard-page--dark .stat-card__icon-wrapper--teal {
  background: #134e4a;
  color: #2dd4bf;
}

.dashboard-page--dark .section-title {
  color: var(--text-primary, #f1f5f9);
}

@media (max-width: 1200px) {
  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .split-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 700px) {
  .kpi-grid {
    grid-template-columns: 1fr;
  }
}

.tech-demandes-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 16px;
}

.tech-demande-card {
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 14px 16px;
  background: var(--bg-secondary);
  cursor: pointer;
  transition: all 0.2s cubic-bezier(0.2, 0, 0, 1);
  display: flex;
  flex-direction: column;
}

.tech-demande-card:hover {
  border-color: rgba(25, 118, 210, 0.45);
  background: var(--bg-hover);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.tech-demande-card__ods {
  font-weight: 700;
  font-size: 0.9375rem;
  color: var(--primary, #1976d2);
}

.tech-demande-card__footer {
  border-top: 1px solid var(--border);
  margin-top: auto;
}
</style>