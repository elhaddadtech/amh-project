<template>
  <div class="demandes-page">
  <q-banner v-if="demandeStore.offlineMode" class="bg-warning text-dark q-mb-md" rounded>
    <template #avatar><q-icon name="cloud_off" /></template>
    Mode hors-ligne : affichage des dernières demandes en cache. Les modifications seront synchronisées au retour du réseau.
  </q-banner>
  <q-banner
    v-if="licenseAlert && authStore.hasRole(['admin', 'dv'])"
    rounded
    class="license-alert-banner q-mb-md"
    :class="licenseAlert.is_expired || licenseAlert.critical ? 'license-alert-banner--danger' : 'license-alert-banner--warning'"
  >
    <template #avatar>
      <q-icon
        :name="licenseAlert.is_expired ? 'lock' : 'event_busy'"
        size="24px"
        :color="licenseAlert.is_expired || licenseAlert.critical ? 'negative' : 'warning'"
      />
    </template>
    <div class="text-weight-medium">{{ licenseAlert.message }}</div>
  </q-banner>
  <div class="row items-center q-mb-md">
    <div class="text-h5 col demandes-page__title">{{ pageTitle }}</div>
    <q-btn
      v-if="authStore.hasRole(['admin', 'dv'])"
      color="primary"
      icon="add"
      label="Nouvelle demande"
      @click="createOpen = true"
    >
      <q-tooltip>Créer une nouvelle demande (assistant étape par étape)</q-tooltip>
    </q-btn>
  </div>

  <CreateDemandeModal v-model="createOpen" @created="onDemandeCreated" />


  <q-tabs v-if="!isTechRole" v-model="tab" dense align="left" class="q-mb-md">
    <q-tab name="toutes" label="Toutes" />
    <q-tab name="installation_vai" label="Inst+VAI" />
    <q-tab name="vp" label="VP" />
    <q-tab v-if="canVoirSignaleesReaffectation && !isRtsRole" name="attente_action_dv">
      <div class="demandes-page__tab-with-badge row items-center no-wrap q-gutter-xs">
        <span>Suite ADV</span>
        <q-icon
          v-if="notifAttenteDvNew && attenteActionDvCount > 0"
          name="notifications_active"
          color="warning"
          size="18px"
          class="demandes-page__tab-notif-icon"
        >
          <q-tooltip>Nouvelles demandes terminées par un technicien — action ADV / administrateur (affectation ou envoi RTC)</q-tooltip>
        </q-icon>
        <q-badge v-if="attenteActionDvCount > 0" color="teal-8" text-color="white" rounded>{{
          attenteActionDvCount
        }}</q-badge>
      </div>
    </q-tab>
    <q-tab v-if="canVoirSignaleesReaffectation && !isRtsRole" name="signalees_reaffectation">
      <div class="demandes-page__tab-with-badge row items-center no-wrap q-gutter-xs">
        <span>Réaffectation (ADV)</span>
        <q-badge v-if="signaleesReaffectationCount > 0" color="amber-9" text-color="white" rounded>{{
          signaleesReaffectationCount
        }}</q-badge>
      </div>
    </q-tab>
    <q-tab name="non_conformes">
      <div class="demandes-page__tab-with-badge row items-center no-wrap q-gutter-xs">
        <span>Non conforme</span>
        <q-icon
          v-if="notifNokNew && nokCount > 0"
          name="notifications_active"
          color="warning"
          size="18px"
          class="demandes-page__tab-notif-icon"
        >
          <q-tooltip>Nouvelles demandes depuis votre dernière visite de cet onglet</q-tooltip>
        </q-icon>
      </div>
    </q-tab>
    <q-tab name="refus">
      <div class="demandes-page__tab-with-badge row items-center no-wrap q-gutter-xs">
        <span>Refus</span>
        <q-icon
          v-if="notifNcNew && nonConformesCount > 0"
          name="notifications_active"
          color="warning"
          size="18px"
          class="demandes-page__tab-notif-icon"
        >
          <q-tooltip>Nouvelles demandes depuis votre dernière visite de cet onglet</q-tooltip>
        </q-icon>
      </div>
    </q-tab>
    <q-tab v-if="!isTechRole" name="refus_client">
      <div class="demandes-page__tab-with-badge row items-center no-wrap q-gutter-xs">
        <span>Refus client</span>
        <q-icon
          v-if="notifRefusNew && rejeteesCount > 0"
          name="notifications_active"
          color="warning"
          size="18px"
          class="demandes-page__tab-notif-icon"
        >
          <q-tooltip>Nouvelles demandes depuis votre dernière visite de cet onglet</q-tooltip>
        </q-icon>
      </div>
    </q-tab>
  </q-tabs>

  <div class="demandes-filters-box q-mb-md">
    <div class="row q-col-gutter-md items-end">
      <q-select
        v-model="searchType"
        :class="searchTypeFieldClass"
        dense
        outlined
        clearable
        label="Critère"
        placeholder="Tous"
        emit-value
        map-options
        :options="searchTypeOptions"
        @update:model-value="onSearchTypeChange"
      />
      <q-input
        v-model="q"
        :class="searchFieldClass"
        dense
        outlined
        label="Recherche"
        placeholder="Propriétaire, certificat, ODS, immatriculation…"
        clearable
        :loading="demandeStore.loading"
        @update:model-value="onSearchInput"
        @keyup.enter="refresh"
      >
        <template #prepend>
          <q-icon name="search" color="grey-6" />
        </template>
      </q-input>
      <q-select
        v-if="!isTechRole"
        v-model="statut"
        class="col-12 col-md-2"
        dense
        outlined
        clearable
        label="Statut"
        emit-value
        map-options
        :options="statutOptions"
      />
      <AppDateField v-if="!isTechRole" v-model="dateRange" range class="col-12 col-md-2" label="Période" />
      <div :class="searchButtonWrapClass" class="demandes-page__btn-col">
        <q-btn
          color="primary"
          outline
          dense
          no-caps
          icon="search"
          label="Rechercher"
          class="demandes-page__filter-btn"
          @click="refresh"
        >
          <q-tooltip>Appliquer les filtres et lancer la recherche</q-tooltip>
        </q-btn>
      </div>
      <div :class="searchButtonWrapClass" class="demandes-page__btn-col">
        <q-btn
          v-if="canExportExcel"
          color="teal"
          outline
          dense
          no-caps
          icon="download"
          label="Export Excel"
          class="demandes-page__filter-btn"
          :loading="exportLoading"
          :disable="exportLoading"
          @click="exportDemandesExcel"
        >
          <q-tooltip>Exporter les demandes filtrées (fichier Excel)</q-tooltip>
        </q-btn>
      </div>
    </div>
  </div>

  <div v-if="(isTechRole || isRtsRole) && isMobile" class="tech-mobile-list q-mb-md">
    <div
      v-for="d in rows"
      :key="d.id"
      :class="['tech-mobile-card', mobileCardClass(d)]"
      @click="isRtsRole ? openPrimaryAction(d.id) : openTraitement(d.id)"
    >
      <div class="row items-center justify-between q-mb-xs">
        <span class="text-weight-bold">{{ demandeNumeroOrdreServiceAffiche(d) }}</span>
        <BadgeStatut :statut="d.statut" />
      </div>
      <div class="text-caption text-grey-7 q-mb-xs">{{ formatDateFr(d.date_demande) }}</div>
      <div class="row items-center q-gutter-x-xs q-mb-xs">
        <q-icon name="directions_car" size="16px" color="grey-6" />
        <span class="text-weight-medium">{{ displayUpperText(d.vehicule?.immatriculation) }}</span>
      </div>
      <div class="text-caption text-grey-7 q-mb-sm">{{ displayUpperText(proprietaireColonneListe(d)) }}</div>
      <div class="row items-center justify-between">
        <q-badge rounded outline color="primary" class="q-px-sm">{{ typeBadgeCode(d) }}</q-badge>
        <q-btn
          unelevated
          dense
          no-caps
          size="sm"
          color="primary"
          :icon="authStore.hasRole('installateur') ? 'build' : 'fact_check'"
          :label="authStore.hasRole('installateur') ? 'Installer' : 'Vérifier'"
          @click.stop="isRtsRole ? openPrimaryAction(d.id) : openTraitement(d.id)"
        />
      </div>
    </div>
    <div v-if="!rows.length" class="demandes-empty q-pa-xl text-center">
      {{ 'Aucune demande assignée' }}
    </div>
  </div>
  <div v-else class="demandes-table-wrap">
    <q-table
      flat
      bordered
      dense
      :class="['demandes-table', { 'demandes-table--full': !isTechRole && !isRtsRole && rows?.length > 0, 'demandes-table--empty': !rows?.length }]"
      table-header-class="demandes-table__head"
      :rows="rows"
      :columns="columns"
      row-key="id"
      :row-class="rowClassDemande"
      :loading="tableLoading"
      hide-pagination
      v-model:pagination="pagination"
      @request="onRequest"
      @row-click="onRowClick"
      @mouseover="onTableMouseOver"
    >
      <template #body-cell-ods="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          <div class="demandes-table__cell-inline">
            <q-icon
              v-if="isNonAffectee(props.row)"
              name="person_add"
              size="18px"
              class="demandes-table__ico-demandeur"
            >
              <q-tooltip>Affecter un technicien</q-tooltip>
            </q-icon>
            <q-icon
              v-if="isPendingRtsValidation(props.row)"
              name="notification_important"
              size="18px"
              color="deep-orange"
              class="demandes-table__ico-attente-rtc"
            >
              <q-tooltip>En attente de validation RTC — à traiter</q-tooltip>
            </q-icon>
            <span class="text-weight-medium">{{ demandeNumeroOrdreServiceAffiche(props.row) }}</span>
          </div>
        </q-td>
      </template>
      <template #body-cell-certificat="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          {{ certificatColonneListe(props.row) }}
        </q-td>
      </template>
      <template #body-cell-date="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          {{ formatDateFr(props.row.date_demande) }}
        </q-td>
      </template>
      <template #body-cell-immatr="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          <div class="demandes-table__cell-inline">
            <q-icon name="directions_car" size="18px" class="demandes-table__ico" aria-hidden="true" />
            <span class="demandes-table__cell-text">{{ displayUpperText(props.row.vehicule?.immatriculation) }}</span>
          </div>
        </q-td>
      </template>
      <template #body-cell-proprietaire="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          <div class="demandes-table__cell-inline">
            <q-icon name="assignment_ind" size="18px" class="demandes-table__ico" aria-hidden="true" />
            <div class="demandes-table__cell-text-block">
              <div class="text-weight-bold">{{ displayUpperText(proprietaireColonneListe(props.row)) }}</div>
            </div>
          </div>
        </q-td>
      </template>
      <template #body-cell-type="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          <q-badge
            rounded
            outline
            class="demandes-table__pill"
            :class="colonnePillClass(props.row, typeBadgeCode(props.row))"
          >
            {{ typeBadgeCode(props.row) }}
          </q-badge>
        </q-td>
      </template>
      <template #body-cell-installation="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          <q-badge
            rounded
            outline
            class="demandes-table__pill"
            :class="colonnePillClass(props.row, installationColonne(props.row))"
          >
            {{ installationColonne(props.row) }}
          </q-badge>
          <div v-if="assignePourRole(props.row, 'installateur')" class="demandes-table__assigne">
            {{ assignePourRole(props.row, 'installateur') }}
          </div>
        </q-td>
      </template>
      <template #body-cell-verification="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          <q-badge
            rounded
            outline
            class="demandes-table__pill"
            :class="colonnePillClass(props.row, verificationColonne(props.row))"
          >
            {{ verificationColonne(props.row) }}
          </q-badge>
          <div v-if="assignePourRole(props.row, 'verificateur')" class="demandes-table__assigne">
            {{ assignePourRole(props.row, 'verificateur') }}
          </div>
        </q-td>
      </template>
      <template #body-cell-decision_rts="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          <q-badge
            rounded
            outline
            class="demandes-table__pill"
            :class="colonnePillClass(props.row, decisionRtsColonne(props.row))"
          >
            {{ decisionRtsColonne(props.row) }}
          </q-badge>
          <div v-if="rtcTraitementNom(props.row)" class="demandes-table__assigne">
            {{ rtcTraitementNom(props.row) }}
          </div>
        </q-td>
      </template>
      <template #body-cell-motif_rejet="props">
        <q-td :props="props" :title="demandeRowHoverTitle(props.row)">
          <div class="demandes-table__motif-preview-wrap">
            <span class="demandes-table__motif-preview">{{ motifPreviewCourt(props.row.motif_rejet) }}</span>
            <q-icon name="info_outline" size="16px" class="demandes-table__motif-hint" aria-hidden="true">
              <q-tooltip anchor="top middle" self="bottom middle">Clic sur la ligne pour lire le motif en entier</q-tooltip>
            </q-icon>
          </div>
        </q-td>
      </template>
      <template #body-cell-actions="props">
        <q-td :props="props" class="demandes-table__actions-cell" :title="demandeRowHoverTitle(props.row)">
          <div class="row items-center no-wrap justify-end q-gutter-xs">
            <template v-if="isTechRole">
              <q-btn
                            unelevated
                dense
                no-caps
                size="sm"
                color="primary"
                :icon="authStore.hasRole('installateur') ? 'build' : 'fact_check'"
                :label="authStore.hasRole('installateur') ? 'Installer' : 'Vérifier'"
                class="demandes-table__action-btn q-px-sm"
                :aria-label="authStore.hasRole('installateur') ? 'Installer la demande' : 'Vérifier la demande'"
                @click.stop="openTraitement(props.row.id)"
              >
                <q-tooltip anchor="center left" self="center right">
                  {{ authStore.hasRole('installateur') ? 'Effectuer les travaux d\'installation' : 'Effectuer la vérification technique' }}
                </q-tooltip>
              </q-btn>
              <q-btn
                flat
                dense
                no-caps
                size="sm"
                color="grey-8"
                icon="visibility"
                label="Consulter"
                class="demandes-table__action-btn q-px-sm"
                aria-label="Consulter le dossier"
                @click.stop="openTraitement(props.row.id)"
              >
                <q-tooltip anchor="center left" self="center right">Consulter le dossier et documents</q-tooltip>
              </q-btn>
              <q-btn
                v-if="isAdminRole"
                dense
                flat
                round
                color="grey-7"
                icon="more_vert"
                class="demandes-table__action-btn"
                aria-label="Actions administrateur"
                @click.stop
              >
                <q-menu anchor="bottom right" self="top right">
                  <q-list dense style="min-width: 220px">
                    <q-item clickable v-close-popup class="text-negative" @click="confirmDeleteDemande(props.row)">
                      <q-item-section avatar>
                        <q-icon name="delete_outline" size="sm" color="negative" />
                      </q-item-section>
                      <q-item-section>
                        <q-item-label>Supprimer la demande</q-item-label>
                        <q-item-label caption>Suppression logique (admin)</q-item-label>
                      </q-item-section>
                    </q-item>
                  </q-list>
                </q-menu>
              </q-btn>
            </template>
            <template v-else-if="isRtsRole">
              <q-btn
                v-if="rtsRowCanAudit(props.row) && props.row?.statut !== 'validee'"
                :unelevated="isPendingRtsValidation(props.row)"
                :flat="!isPendingRtsValidation(props.row)"
                dense
                round
                :color="isPendingRtsValidation(props.row) ? 'deep-orange' : 'primary'"
                icon="fact_check"
                class="demandes-table__action-btn"
                :aria-label="isPendingRtsValidation(props.row) ? 'Valider la demande (en attente)' : 'Vérifier la demande'"
                @click.stop="openPrimaryAction(props.row.id)"
              >
                <q-tooltip anchor="center left" self="center right">
                  {{ isPendingRtsValidation(props.row) ? 'En attente de validation RTC — ouvrir l\'audit' : 'Vérifier la demande' }}
                </q-tooltip>
              </q-btn>
              <q-btn
                dense
                flat
                round
                color="grey-7"
                icon="visibility"
                class="demandes-table__action-btn"
                aria-label="Détails de la demande"
                @click.stop="openTraitement(props.row.id)"
              >
                <q-tooltip anchor="center left" self="center right">Détails de la demande</q-tooltip>
              </q-btn>
              <q-btn
                v-if="isAdminRole"
                dense
                flat
                round
                color="grey-7"
                icon="more_vert"
                class="demandes-table__action-btn"
                aria-label="Actions administrateur"
                @click.stop
              >
                <q-menu anchor="bottom right" self="top right">
                  <q-list dense style="min-width: 220px">
                    <q-item clickable v-close-popup class="text-negative" @click="confirmDeleteDemande(props.row)">
                      <q-item-section avatar>
                        <q-icon name="delete_outline" size="sm" color="negative" />
                      </q-item-section>
                      <q-item-section>
                        <q-item-label>Supprimer la demande</q-item-label>
                        <q-item-label caption>Suppression logique (admin)</q-item-label>
                      </q-item-section>
                    </q-item>
                  </q-list>
                </q-menu>
              </q-btn>
            </template>
            <template v-if="!isTechRole && !isRtsRole">
              <q-btn
                dense
                flat
                round
                color="primary"
                icon="visibility"
                class="demandes-table__action-btn"
                aria-label="Aperçu de la demande"
                @click.stop="openTraitement(props.row.id)"
              >
                <q-tooltip anchor="center left" self="center right">Détails de la demande</q-tooltip>
              </q-btn>
              <q-btn
                dense
                flat
                round
                color="grey-7"
                icon="more_vert"
                class="demandes-table__action-btn"
                aria-label="Actions de la demande"
                @click.stop
              >
              <q-menu anchor="bottom right" self="top right">
                <q-list dense style="min-width: 210px">
                <q-item v-if="canViewOrdreService" clickable v-close-popup @click="openOrdreService(props.row.id)">
                  <q-item-section avatar><q-icon name="description" size="sm" /></q-item-section>
                  <q-item-section>Ordre de service</q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeSupportsRapportDemandeRejetee(props.row)"
                  clickable
                  v-close-popup
                  @click="openRapportDemandeRejetee(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="assignment_late" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Rapport de demande rejetée</q-item-label>
                    <q-item-label caption>EN-VER-REJ (refus client, non-conformité, rejet RTC)</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeSupportsRapportVerification(props.row)"
                  :disable="!demandeRapportVerificationAccessible(props.row) || isDemandeNonConforme(props.row)"
                  clickable
                  v-close-popup
                  @click="openRapportVerification(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="assignment" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Rapport de vérification</q-item-label>
                    <q-item-label v-if="!demandeRapportVerificationAccessible(props.row)" caption>
                      Après validation finale (statut Validée)
                    </q-item-label>
                    <q-item-label v-else-if="isDemandeNonConforme(props.row)" caption>
                      Indisponible pour les demandes Non Conforme
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeSupportsFicheInstallation(props.row)"
                  :disable="!demandeFicheInstallationAccessible(props.row)"
                  clickable
                  v-close-popup
                  @click="openFicheInstallation(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="build" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Fiche d'installation</q-item-label>
                    <q-item-label v-if="!demandeFicheInstallationAccessible(props.row)" caption>
                      Après validation finale par le RTC (statut Validée)
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeSupportsFicheInterventionVai(props.row)"
                  :disable="!demandeFicheInterventionVaiAccessible(props.row)"
                  clickable
                  v-close-popup
                  @click="openFicheInterventionVai(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="fact_check" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Fiche d'intervention VAI</q-item-label>
                    <q-item-label v-if="!demandeFicheInterventionVaiAccessible(props.row)" caption>
                      Installation + VAI — après validation RTC ou en cas de refus / non-conformité
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeSupportsFicheInterventionVp(props.row)"
                  :disable="!demandeFicheInterventionVpAccessible(props.row)"
                  clickable
                  v-close-popup
                  @click="openFicheInterventionVp(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="fact_check" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Fiche d'intervention VP</q-item-label>
                    <q-item-label v-if="!demandeFicheInterventionVpAccessible(props.row)" caption>
                      VP seule — après validation RTC ou en cas de refus / non-conformité
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeSupportsPlaquetteInstallation(props.row)"
                  :disable="isDemandeNonConforme(props.row)"
                  clickable
                  v-close-popup
                  @click="openPlaquetteInstallation(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="label" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Plaquette d'installation</q-item-label>
                    <q-item-label caption>Installation / VAI — installation + VAI après phase VAI</q-item-label>
                    <q-item-label v-if="isDemandeNonConforme(props.row)" caption>
                      Indisponible pour les demandes Non Conforme
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeInstallationPrestationSeule(props.row)"
                  :disable="!demandeCertificatInstallationProvisoireAccessible(props.row)"
                  clickable
                  v-close-popup
                  @click="openCertificatInstallationProvisoire(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="verified" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Certificat provisoire d'installation</q-item-label>
                    <q-item-label v-if="!demandeCertificatInstallationProvisoireAccessible(props.row)" caption>
                      Installation seule, après validation RTC (statut Validée)
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeSupportsCertificatInstallation(props.row)"
                  :disable="!demandeCertificatInstallationAccessible(props.row)"
                  clickable
                  v-close-popup
                  @click="openCertificatInstallation(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="badge" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Certificat d'installation</q-item-label>
                    <q-item-label v-if="!demandeCertificatInstallationAccessible(props.row)" caption>
                      VAI (seule ou avec installation), après validation RTC (statut Validée)
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeVpPrestationSeule(props.row)"
                  :disable="!demandeCertificatVerificationPeriodiqueAccessible(props.row)"
                  clickable
                  v-close-popup
                  @click="openCertificatVerificationPeriodique(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="fact_check" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Certificat de vérification périodique</q-item-label>
                    <q-item-label v-if="!demandeCertificatVerificationPeriodiqueAccessible(props.row)" caption>
                      VP seule, après validation RTC (statut Validée)
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="canViewOrdreService && demandeVpPrestationSeule(props.row)"
                  clickable
                  v-close-popup
                  @click="openPlaquetteControleVp(props.row.id)"
                >
                  <q-item-section avatar><q-icon name="qr_code_2" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Plaquette de contrôle</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item
                  v-if="authStore.hasRole(['admin', 'dv']) && props.row.statut !== 'annulee' && props.row.can_resend_signature"
                  clickable
                  v-close-popup
                  @click="confirmResetSignature(props.row)"
                >
                  <q-item-section avatar><q-icon name="assignment_return" size="sm" /></q-item-section>
                  <q-item-section>
                    <q-item-label>Renvoyer pour signature</q-item-label>
                    <q-item-label caption>Signature manquante — la décision est conservée</q-item-label>
                  </q-item-section>
                </q-item>
                <q-separator v-if="isAdminRole" />
                <q-item
                  v-if="isAdminRole"
                  clickable
                  v-close-popup
                  class="text-negative"
                  @click="confirmDeleteDemande(props.row)"
                >
                  <q-item-section avatar>
                    <q-icon name="delete_outline" size="sm" color="negative" />
                  </q-item-section>
                  <q-item-section>
                    <q-item-label>Supprimer la demande</q-item-label>
                    <q-item-label caption>Suppression logique (admin)</q-item-label>
                  </q-item-section>
                </q-item>
              </q-list>
            </q-menu>
          </q-btn>
          </template>
          </div>
        </q-td>
      </template>

      <!-- Slot État vide (Empty State) adaptable et parfaitement centré -->
      <template #no-data>
        <!-- Cas 1 : Des filtres ou une recherche sont appliqués -->
        <div v-if="hasActiveFilters" class="full-width column flex-center q-pa-xl text-grey-7 empty-table-state">
          <q-icon name="search_off" size="56px" color="grey-4" class="q-mb-md" />
          <div class="text-subtitle1 text-weight-medium text-grey-8 text-center q-mb-xs">Aucune demande trouvée</div>
          <div class="text-caption text-grey-6 q-mb-md text-center" style="max-width: 420px; margin-left: auto; margin-right: auto;">
            Aucun résultat ne correspond aux filtres de recherche ou au statut sélectionné.
          </div>
          <q-btn
            unelevated
            no-caps
            color="primary"
            icon="filter_alt_off"
            label="Réinitialiser les filtres"
            @click="resetFilters"
          />
        </div>

        <!-- Cas 2 : Vue par défaut (journée en cours, aucun filtre, aucune demande créée) -->
        <div v-else class="full-width column flex-center q-pa-xl text-grey-7 empty-table-state">
          <q-icon name="event_available" size="56px" color="grey-4" class="q-mb-md" />
          <div class="text-subtitle1 text-weight-medium text-grey-8 text-center q-mb-xs">
            {{ isTechRole ? "Aucune demande assignée" : "Aucune demande pour aujourd'hui" }}
          </div>
          <div class="text-caption text-grey-6 q-mb-md text-center" style="max-width: 440px; margin-left: auto; margin-right: auto;">
            {{ isTechRole ? (authStore.hasRole('installateur') ? "Aucune demande d'installation ne vous est assignée pour le moment." : "Aucune demande de vérification ne vous est assignée pour le moment.") : "Aucune demande n'a encore été créée pour la journée en cours." }}
          </div>
          <q-btn
            v-if="authStore.hasRole(['admin', 'dv'])"
            unelevated
            no-caps
            color="primary"
            icon="add"
            label="Nouvelle demande"
            @click="createOpen = true"
          />
        </div>
      </template>
    </q-table>
  </div>

  <!-- Pagination -->
  <div v-if="rows.length" class="row items-center justify-between q-mt-lg q-px-sm demandes-pagination-wrapper">
    <div class="text-caption text-secondary">
      Affichage de <strong>{{ rows.length }}</strong> demande(s) sur un total de <strong>{{ pagination.rowsNumber || rows.length }}</strong>
    </div>
    <div class="row items-center q-gutter-sm">
      <q-btn
        flat
        dense
        icon="chevron_left"
        label="Précédent"
        no-caps
        :disable="pagination.page <= 1"
        @click="goPage(pagination.page - 1)"
      />
      <q-badge color="primary" text-color="white" class="q-py-xs q-px-sm text-weight-bold">
        Page {{ pagination.page }} / {{ totalPages }}
      </q-badge>
      <q-btn
        flat
        dense
        icon-right="chevron_right"
        label="Suivant"
        no-caps
        :disable="pagination.page >= totalPages"
        @click="goPage(pagination.page + 1)"
      />
    </div>
  </div>

  <OrdreServiceDemandeModal
    v-if="canViewOrdreService"
    :model-value="ordreModalOpen"
    :demande-id="ordreDemandeId"
    @update:model-value="onOrdreModalClose"
  />

  <RapportVerificationDemandeModal
    v-if="canViewOrdreService"
    :model-value="rapportModalOpen"
    :demande-id="rapportDemandeId"
    @update:model-value="onRapportModalClose"
  />

  <RapportDemandeRejeteeDemandeModal
    v-if="canViewOrdreService"
    :model-value="rapportRejetModalOpen"
    :demande-id="rapportRejetDemandeId"
    @update:model-value="onRapportRejetModalClose"
  />

  <FicheInstallationDemandeModal
    v-if="canViewOrdreService"
    :model-value="ficheInstallModalOpen"
    :demande-id="ficheInstallDemandeId"
    @update:model-value="onFicheInstallModalClose"
  />

  <FicheInterventionVaiDemandeModal
    v-if="canViewOrdreService"
    :model-value="ficheInterventionVaiModalOpen"
    :demande-id="ficheInterventionVaiDemandeId"
    @update:model-value="onFicheInterventionVaiModalClose"
  />

  <FicheInterventionVpDemandeModal
    v-if="canViewOrdreService"
    :model-value="ficheInterventionVpModalOpen"
    :demande-id="ficheInterventionVpDemandeId"
    @update:model-value="onFicheInterventionVpModalClose"
  />

  <CertificatInstallationProvisoireDemandeModal
    v-if="canViewOrdreService"
    :model-value="certProvModalOpen"
    :demande-id="certProvDemandeId"
    @update:model-value="onCertProvModalClose"
  />

  <CertificatInstallationDemandeModal
    v-if="canViewOrdreService"
    :model-value="certDefModalOpen"
    :demande-id="certDefDemandeId"
    @update:model-value="onCertDefModalClose"
  />

  <CertificatVerificationPeriodiqueDemandeModal
    v-if="canViewOrdreService"
    :model-value="cvpModalOpen"
    :demande-id="cvpDemandeId"
    @update:model-value="onCvpModalClose"
  />

  <PlaquetteControleVpDemandeModal
    v-if="canViewOrdreService"
    :model-value="plaquetteModalOpen"
    :demande-id="plaquetteDemandeId"
    @update:model-value="onPlaquetteModalClose"
  />

  <PlaquetteInstallationDemandeModal
    v-if="canViewOrdreService"
    :model-value="plaquetteInstallModalOpen"
    :demande-id="plaquetteInstallDemandeId"
    @update:model-value="onPlaquetteInstallationModalClose"
  />

  <DemandeApercuModal
    v-model="traitementOpen"
    :demande-id="traitementDemandeId"
    @updated="onDemandeUpdatedFromModal"
    @open-ordre-service="onOpenOrdreFromTraitement"
  />

  <RtsAuditDemandeModal
    v-model="rtsAuditOpen"
    :demande-id="rtsAuditDemandeId"
    @updated="onDemandeUpdatedFromModal"
  />

  </div>
</template>

<script setup>
import { ref, watch, onMounted, onActivated, onUnmounted, computed, defineAsyncComponent } from 'vue'
import { useRoute } from 'vue-router'
import { debounce, useQuasar } from 'quasar'
import { storeToRefs } from 'pinia'
import { useAuthStore } from '../stores/auth'
import { useDemandeStore } from '../stores/demande'
import http, { getApiErrorMessage } from '../api/http'
import { useDataRefreshListener } from '../composables/useDataRefreshListener'
import { prefetchDemandeTypes } from '../utils/demandeTypesCache'
import { prefetchDemandeDetail } from '../utils/demandeDetailCache'
import { formatCertificatNumeroAffichage, formatDocumentNumeroAnneeCourte } from '../utils/certificatNumeroDisplay'
import AppDateField from '../components/ui/AppDateField.vue'
import BadgeStatut from '../components/ui/BadgeStatut.vue'
import LazyModalLoader from '../components/ui/LazyModalLoader.vue'
import {
  formatDateFr,
  displayUpperText,
  proprietaireColonneListe,
  typeBadgeCode,
  installationColonne,
  verificationColonne,
  decisionRtsColonne,
  assignePourRole,
  rtcTraitementNom,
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
  demandeSupportsCertificatInstallation,
  demandeCertificatInstallationAccessible,
  demandeVpPrestationSeule,
  demandeCertificatVerificationPeriodiqueAccessible,
  demandeSupportsRapportDemandeRejetee,
  demandeRapportDemandeRejeteeAccessible,
  demandeSupportsPlaquetteInstallation,
  isDemandeNonConforme,
  isNonAffectee,
  demandeNumeroOrdreServiceAffiche,
} from '../utils/demandeListDisplay'
import { syncDemandesTabNewIndicators } from '../utils/demandeTabNewIndicators'
import { downloadDemandesExcel } from '../utils/demandeExportExcel'

function lazyModal(loader) {
  return defineAsyncComponent({
    loader,
    delay: 0,
    timeout: 15000,
    loadingComponent: LazyModalLoader,
  })
}

const CreateDemandeModal = lazyModal(() => import('../components/demande/CreateDemandeModal.vue'))
const OrdreServiceDemandeModal = lazyModal(() => import('../components/demande/OrdreServiceDemandeModal.vue'))
const RapportVerificationDemandeModal = lazyModal(() => import('../components/demande/RapportVerificationDemandeModal.vue'))
const RapportDemandeRejeteeDemandeModal = lazyModal(() => import('../components/demande/RapportDemandeRejeteeDemandeModal.vue'))
const FicheInstallationDemandeModal = lazyModal(() => import('../components/demande/FicheInstallationDemandeModal.vue'))
const FicheInterventionVaiDemandeModal = lazyModal(() => import('../components/demande/FicheInterventionVaiDemandeModal.vue'))
const FicheInterventionVpDemandeModal = lazyModal(() => import('../components/demande/FicheInterventionVpDemandeModal.vue'))
const CertificatInstallationProvisoireDemandeModal = lazyModal(() => import('../components/demande/CertificatInstallationProvisoireDemandeModal.vue'))
const CertificatInstallationDemandeModal = lazyModal(() => import('../components/demande/CertificatInstallationDemandeModal.vue'))
const CertificatVerificationPeriodiqueDemandeModal = lazyModal(() => import('../components/demande/CertificatVerificationPeriodiqueDemandeModal.vue'))
const PlaquetteControleVpDemandeModal = lazyModal(() => import('../components/demande/PlaquetteControleVpDemandeModal.vue'))
const PlaquetteInstallationDemandeModal = lazyModal(() => import('../components/demande/PlaquetteInstallationDemandeModal.vue'))
const DemandeApercuModal = lazyModal(() => import('../components/demande/DemandeApercuModal.vue'))
const RtsAuditDemandeModal = lazyModal(() => import('../components/demande/RtsAuditDemandeModal.vue'))

const props = defineProps({
  viewMode: { type: String, default: 'default' },
})

const authStore = useAuthStore()
const $q = useQuasar()
const route = useRoute()
const canViewOrdreService = computed(() => !authStore.hasRole(['installateur', 'verificateur']))
const isTechRole = computed(() => authStore.hasRole(['installateur', 'verificateur']))
const isMobile = computed(() => $q.screen.lt.md)
const isRtsRole = computed(() => authStore.hasRole(['rts', 'sous_rts']))
const isAdminRole = computed(() => authStore.hasRole('admin'))
const isTreatedView = computed(() => String(props.viewMode || '').toLowerCase().startsWith('treated'))
const canExportExcel = computed(() => authStore.hasRole(['admin', 'dv', 'rts', 'sous_rts']))
const canVoirSignaleesReaffectation = computed(() => authStore.hasRole(['admin', 'dv']))
const pageTitle = computed(() => (isTreatedView.value ? 'Demandes traitées' : 'Demandes'))
const searchTypeFieldClass = 'col-12 col-md-2'
const searchFieldClass = computed(() => {
  if (isTechRole.value) return 'col-12 col-md-6'
  if (isRtsRole.value) return 'col-12 col-md-3'
  return 'col-12 col-md-2'
})
const searchButtonWrapClass = computed(() => (isTechRole.value ? 'col-12 col-md-3' : 'col-12 col-md-2'))
const createOpen = ref(false)
const exportLoading = ref(false)
const ordreModalOpen = ref(false)
const ordreDemandeId = ref(null)
const rapportModalOpen = ref(false)
const rapportDemandeId = ref(null)
const rapportRejetModalOpen = ref(false)
const rapportRejetDemandeId = ref(null)
const ficheInstallModalOpen = ref(false)
const ficheInstallDemandeId = ref(null)
const ficheInterventionVaiModalOpen = ref(false)
const ficheInterventionVaiDemandeId = ref(null)
const ficheInterventionVpModalOpen = ref(false)
const ficheInterventionVpDemandeId = ref(null)
const certProvModalOpen = ref(false)
const certProvDemandeId = ref(null)
const certDefModalOpen = ref(false)
const certDefDemandeId = ref(null)
const cvpModalOpen = ref(false)
const cvpDemandeId = ref(null)
const plaquetteModalOpen = ref(false)
const plaquetteDemandeId = ref(null)
const plaquetteInstallModalOpen = ref(false)
const plaquetteInstallDemandeId = ref(null)
const traitementOpen = ref(false)
const traitementDemandeId = ref(null)
const rtsAuditOpen = ref(false)
const rtsAuditDemandeId = ref(null)
const demandeStore = useDemandeStore()
const { rejeteesCount, nonConformesCount, signaleesReaffectationCount, attenteActionDvCount } =
  storeToRefs(demandeStore)

const notifRefusNew = ref(false)
const notifNcNew = ref(false)
const notifNokNew = ref(false)
const notifAttenteDvNew = ref(false)

function normalizeDemandeTab(tabName) {
  if (tabName === 'installation' || tabName === 'vai') return 'installation_vai'
  return tabName
}

const tab = ref('toutes')
const q = ref('')
const searchType = ref('proprietaire')
const statut = ref(null)
const dateRange = ref(null)

const defaultTabName = computed(() => 'toutes')

const hasActiveFilters = computed(() => {
  const isCustomTab = !isTechRole.value && tab.value !== defaultTabName.value
  return Boolean(
    isCustomTab ||
    (q.value && q.value.trim() !== '') ||
    statut.value !== null ||
    dateRange.value !== null ||
    searchType.value !== 'proprietaire'
  )
})

function resetFilters() {
  q.value = ''
  statut.value = null
  dateRange.value = null
  searchType.value = 'proprietaire'
  if (!isTechRole.value) {
    tab.value = defaultTabName.value
  }
  pagination.value.page = 1
  invalidateTabViewCache()
  refresh()
}

watch(
  isTechRole,
  (tech) => {
    if (tech) {
      tab.value = 'toutes'
      statut.value = null
      dateRange.value = null
    }
  },
  { immediate: true },
)

watch(
  isTreatedView,
  (treated) => {
    if (treated && isRtsRole.value) {
      tab.value = 'toutes'
      statut.value = 'validee'
      dateRange.value = null
    }
  },
  { immediate: true },
)
const rows = ref([])
const pagination = ref({ page: 1, rowsPerPage: 15, rowsNumber: 0 })
const totalPages = computed(() => {
  const n = Number(pagination.value.rowsNumber) || 0
  const per = Number(pagination.value.rowsPerPage) || 15
  return Math.max(1, Math.ceil(n / per))
})
/** Cache Pinia (store demande) : liste + pagination par onglet / filtres / recherche, pour un affichage immédiat au clic. */
const tableLoading = computed(() => demandeStore.loading)
const debouncedRefresh = debounce(() => {
  refresh()
}, 180)
let autoRefreshTimer = null

function rejetCategorieRow(row) {
  if (!row) return null
  const c = String(row.rejet_categorie || '').trim().toLowerCase()
  if (c === 'refus_client' || c === 'non_conforme' || c === 'nok') return c
  return row.statut === 'rejetee' ? 'non_conforme' : null
}

function rejetHoverMessage(row) {
  const c = rejetCategorieRow(row)
  if (c === 'refus_client') return 'Demande refusée par le client'
  if (c === 'nok') return 'Demande non conforme'
  if (c === 'non_conforme') return 'Demande refusée'
  return ''
}

function demandeRowHoverTitle(row) {
  const ods = formatDocumentNumeroAnneeCourte(row?.numero_demande)
  const msg = rejetHoverMessage(row)
  return msg ? `Demande ${ods} — ${msg}` : `Demande ${ods}`
}

function certificatColonneListe(r) {
  const raw = r?.numero_certificat || r?.numero_certificat_provisoire || null
  return formatCertificatNumeroAffichage(raw)
}

function motifPreviewCourt(text, maxLen = 72) {
  const s = (text ?? '').toString().trim()
  if (!s) return '—'
  if (s.length <= maxLen) return s
  return `${s.slice(0, maxLen)}…`
}

function statusPillClass(value) {
  const s = String(value || '').trim().toLowerCase()
  if (!s || s === 'n/a' || s === '—') return 'demandes-table__pill--neutral'
  if (s.includes('rejet')) return 'demandes-table__pill--error'
  if (s.includes('valid') || s.includes('termin')) return 'demandes-table__pill--success'
  if (s.includes('cours') || s.includes('attente')) return 'demandes-table__pill--warning'
  return 'demandes-table__pill--neutral'
}

/** Pastille rouge pour toutes les colonnes d’une demande refusée / non conforme / refus client. */
function colonnePillClass(row, value) {
  if (rejetCategorieRow(row)) return 'demandes-table__pill--error'
  return statusPillClass(value)
}

const statutOptions = [
  { label: 'En attente affectation', value: 'en_attente_affectation' },
  { label: 'En cours', value: 'en_cours' },
  { label: 'En attente validation RTC', value: 'en_attente_validation_rts' },
  { label: 'Validée', value: 'validee' },
  { label: 'Refus', value: 'non_conforme' },
  { label: 'Non conforme', value: 'nok' },
  { label: 'Refus client', value: 'refus_client' },
]

const searchTypeOptions = [
  { label: 'Propriétaire', value: 'proprietaire' },
  { label: 'N° Certificat', value: 'numero_certificat' },
  { label: 'N° ODS', value: 'numero_ordre_service' },
  { label: 'Immatriculation', value: 'immatriculation' },
  { label: 'N° Rapport vérification', value: 'numero_rapport_verification' },
  { label: 'N° Rapport rejet', value: 'rapport_rejet' },
  { label: 'N° Demande', value: 'numero_demande' },
]

const fullColumns = [
  { name: 'ods', label: 'N° ODS', field: (r) => demandeNumeroOrdreServiceAffiche(r), align: 'left' },
  { name: 'certificat', label: 'N° Certificat', field: (r) => certificatColonneListe(r), align: 'left' },
  { name: 'date', label: 'Date', field: 'date_demande', align: 'left' },
  { name: 'immatr', label: 'Immatr', field: (r) => displayUpperText(r.vehicule?.immatriculation), align: 'left' },
  { name: 'proprietaire', label: 'Propriétaire', field: (r) => displayUpperText(proprietaireColonneListe(r)), align: 'left' },
  { name: 'type', label: 'Type', field: (r) => r.demande_type?.code, align: 'left' },
  { name: 'installation', label: 'Installation', field: (r) => installationColonne(r), align: 'left' },
  { name: 'verification', label: 'Vérification', field: (r) => verificationColonne(r), align: 'left' },
  { name: 'decision_rts', label: 'Décision RTC', field: (r) => decisionRtsColonne(r), align: 'left' },
  { name: 'actions', label: 'Actions', field: 'id', align: 'right' },
]

const techColumns = computed(() => [
  { name: 'ods', label: 'N° ODS', field: (r) => demandeNumeroOrdreServiceAffiche(r), align: 'left' },
  { name: 'certificat', label: 'N° Certificat', field: (r) => certificatColonneListe(r), align: 'left' },
  { name: 'date', label: 'Date', field: 'date_demande', align: 'left' },
  { name: 'immatr', label: 'Immatr', field: (r) => displayUpperText(r.vehicule?.immatriculation), align: 'left' },
  { name: 'proprietaire', label: 'Propriétaire', field: (r) => displayUpperText(proprietaireColonneListe(r)), align: 'left' },
  { name: 'type', label: 'Prestation', field: (r) => r.demande_type?.code, align: 'left' },
  {
    name: 'decision_rts',
    label: 'Statut',
    field: (r) => decisionRtsColonne(r),
    align: 'left',
  },
  { name: 'actions', label: 'Actions', field: 'id', align: 'right' },
])

const columns = computed(() => {
  const base = isTechRole.value ? techColumns.value : fullColumns
  return base
})

function cacheKeyForView(tabName) {
  const dr = dateRange.value
  const df = dr && typeof dr === 'object' ? (dr.from ?? '') : ''
  const dt = dr && typeof dr === 'object' ? (dr.to ?? '') : (typeof dr === 'string' ? dr : '')
  return JSON.stringify({
    t: normalizeDemandeTab(tabName),
    st: statut.value ?? '',
    df,
    dt,
    sc: currentScope() ?? '',
    q: String(q.value || '').trim(),
  })
}

function snapshotView() {
  return {
    rows: rows.value.slice(),
    pagination: { ...pagination.value },
  }
}

function restoreView(snap) {
  rows.value = snap.rows
  pagination.value = { ...snap.pagination }
}

function invalidateTabViewCache() {
  demandeStore.clearListSnapshots()
}

function getViewCache(key) {
  return demandeStore.getListSnapshot(key)
}

function setViewCache(key, snap) {
  demandeStore.setListSnapshot(key, snap)
}

function currentScope() {
  if (!isTechRole.value) return null
  if (isTreatedView.value) {
    if (authStore.hasRole('verificateur')) return 'verificateur_traitees'
    if (authStore.hasRole('installateur')) return 'technicien_traitees'
  }
  if (authStore.hasRole('verificateur')) return 'verificateur_non_traitees'
  if (authStore.hasRole('installateur')) return 'technicien_non_traitees'
  return null
}

function onSearchInput(value) {
  const s = String(value || '').trim()
  if (s.length >= 2 || s.length === 0) {
    pagination.value.page = 1
    debouncedRefresh()
  }
}

function onSearchTypeChange() {
  pagination.value.page = 1
  debouncedRefresh()
}

function applyTabNotifSync() {
  const voirDv = canVoirSignaleesReaffectation.value
  // Map current UI tab names to the indicator buckets:
  // - refus_client tab uses backend "rejetees" count bucket (refus client)
  // - refus tab uses backend "non_conformes" count bucket (dashboard "Refus")
  const indicatorTab = tab.value === 'refus_client'
    ? 'rejetees'
    : (tab.value === 'refus' ? 'non_conformes' : (tab.value === 'non_conformes' ? 'nok' : tab.value))
  const { notifRefus, notifNc, notifNok, notifAttenteDv } = syncDemandesTabNewIndicators({
    userId: authStore.user?.id ?? null,
    activeTab: indicatorTab,
    isTechOnly: isTechRole.value,
    voirAttenteActionDv: voirDv,
    rejeteesCount: demandeStore.rejeteesCount,
    nonConformesCount: demandeStore.nonConformesCount,
    nokCount: demandeStore.nokCount,
    attenteActionDvCount: demandeStore.attenteActionDvCount,
  })
  notifRefusNew.value = notifRefus
  notifNcNew.value = notifNc
  notifNokNew.value = notifNok
  notifAttenteDvNew.value = notifAttenteDv
}

function buildListFilterParams(tabName = tab.value) {
  const scope = currentScope()
  const search = String(q.value || '').trim()
  const qApi = search.length >= 2 ? search : null
  const isTech = isTechRole.value
  const normalizedTab = normalizeDemandeTab(tabName)
  const isRefusClientTab = !isTech && normalizedTab === 'refus_client'
  const isRefusTab = !isTech && normalizedTab === 'refus'
  const isNonConformeTab = !isTech && normalizedTab === 'non_conformes'
  const isNonConformeFilter = !isTech && statut.value === 'non_conforme'
  const isNokFilter = !isTech && statut.value === 'nok'
  const isRefusClientFilter = !isTech && statut.value === 'refus_client'
  const isRtsAttenteValidationTab = isRtsRole.value && normalizedTab === 'attente_validation'
  const isRtsValideesTab = isRtsRole.value && normalizedTab === 'validees'

  // Dashboard/Demandes sync:
  // - "Refus client" => backend refus client bucket (tab=rejetees / rejet_categorie=refus_client)
  // - "Refus"        => backend refus bucket (tab=non_conformes / rejet_categorie=non_conforme)
  // - "Non conforme" => backend NOK bucket (tab=nok / rejet_categorie=nok), driven by question type "nok"
  // Statut dropdown keeps legacy filtering behavior for non_conforme/refus_client and adds nok.
  const apiTab = isRefusTab || isNonConformeFilter
    ? 'non_conformes'
    : (isRefusClientTab || isRefusClientFilter
        ? 'rejetees'
        : ((isNonConformeTab || isNokFilter)
            ? 'nok'
            : (isRtsAttenteValidationTab || isRtsValideesTab ? 'toutes' : normalizedTab)))

  const apiStatut = isTech
    ? null
    : (isRtsAttenteValidationTab
        ? 'en_attente_validation_rts'
        : (isRtsValideesTab
            ? 'validee'
            : ((isRefusTab || isRefusClientTab || isNonConformeTab || isNonConformeFilter || isNokFilter || isRefusClientFilter) ? 'rejetee' : (statut.value || null))))

  const dr = dateRange.value
  const dateFrom = dr && typeof dr === 'object' ? (dr.from || undefined) : (typeof dr === 'string' && dr ? dr : undefined)
  const dateTo = dr && typeof dr === 'object' ? (dr.to || undefined) : (typeof dr === 'string' && dr ? dr : undefined)

  return {
    tab: apiTab,
    statut: apiStatut || undefined,
    date_from: isTech ? undefined : dateFrom,
    date_to: isTech ? undefined : dateTo,
    scope: scope || undefined,
    q: qApi || undefined,
    search_type: searchType.value || undefined,
    
  }
}

async function refresh(_opts = {}) {
  const requestedKey = cacheKeyForView(tab.value)
  const requestedPage = pagination.value.page
  const requestedPerPage = pagination.value.rowsPerPage
  demandeStore.setFilters(buildListFilterParams())
  const data = await demandeStore.fetchList({ page: requestedPage, per_page: requestedPerPage })
  const nextRows = data.data || []
  const nextPagination = {
    page: requestedPage,
    rowsPerPage: requestedPerPage,
    rowsNumber: data.meta?.total ?? nextRows.length,
  }
  setViewCache(requestedKey, { rows: nextRows, pagination: nextPagination })
  // Si l’utilisateur a changé d’onglet / filtre pendant l’appel, ne pas écraser la vue courante.
  if (cacheKeyForView(tab.value) !== requestedKey) return
  rows.value = nextRows
  pagination.value = { ...pagination.value, rowsNumber: nextPagination.rowsNumber }

  // Préchauffage global désactivé : générer le PDF de chaque ligne visible saturait le serveur
  // (file d’attente) et ralentissait le clic réel. Le préchauffage se fait au survol d’une ligne.
  applyTabNotifSync()
}

async function exportDemandesExcel() {
  exportLoading.value = true
  try {
    const saved = await downloadDemandesExcel(buildListFilterParams())
    if (saved?.cancelled) {
      $q.notify({ type: 'info', message: 'Enregistrement annulé.' })
      return
    }
    $q.notify({ type: 'positive', message: 'Export Excel enregistré.' })
  } catch (e) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(e, 'Export Excel impossible.') })
  } finally {
    exportLoading.value = false
  }
}

function onRequest(props) {
  pagination.value = props.pagination
  refresh()
}

function goPage(p) {
  if (p < 1 || p > totalPages.value) return
  pagination.value = { ...pagination.value, page: p }
  refresh()
}

function onDemandeCreated() {
  invalidateTabViewCache()
  refresh()
}

function onDemandeUpdatedFromModal() {
  invalidateTabViewCache()
  pagination.value.page = 1
  refresh()
}

function confirmDeleteDemande(row) {
  if (!row?.id || !isAdminRole.value) return
  const label = formatDocumentNumeroAnneeCourte(row.numero_demande) !== '—'
    ? formatDocumentNumeroAnneeCourte(row.numero_demande)
    : `#${row.id}`
  $q.dialog({
    title: 'Supprimer la demande ?',
    message: `La demande ${label} sera retirée de la liste (suppression logique). Les données restent en base pour audit.`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await demandeStore.remove(row.id)
      $q.notify({ type: 'positive', message: 'Demande supprimée.' })
      invalidateTabViewCache()
      await refresh()
    } catch (e) {
      $q.notify({ type: 'negative', message: getApiErrorMessage(e, 'Suppression impossible.') })
    }
  })
}

function confirmResetSignature(row) {
  if (!row?.id || !authStore.hasRole(['admin', 'dv'])) return
  const label = formatDocumentNumeroAnneeCourte(row.numero_demande) !== '—'
    ? formatDocumentNumeroAnneeCourte(row.numero_demande)
    : `#${row.id}`
  $q.dialog({
    title: 'Renvoyer pour signature client ?',
    message: `La demande ${label} sera renvoyée au compte signature. La décision (acceptation/refus) est conservée, le client n'aura qu'à signer.`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Renvoyer', color: 'primary', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.post(`/demandes/${row.id}/signature-client/reset-signature-only`)
      $q.notify({ type: 'positive', message: 'Demande renvoyée pour signature client.' })
      invalidateTabViewCache()
      await refresh()
    } catch (e) {
      $q.notify({ type: 'negative', message: getApiErrorMessage(e, 'Erreur lors du renvoi pour signature.') })
    }
  })
}

function rowClassDemande(row) {
  if (isPendingRtsValidation(row)) return 'demandes-table__row--rtc-attente'
  if (row?.statut === 'rejetee') return 'demandes-table__row--rejetee'
  if (isNonAffectee(row)) return 'demandes-table__row--non-affectee'
  return ''
}

/** RTC / S-RTC : demande en attente de validation — mise en tête et signalée visuellement. */
function isPendingRtsValidation(row) {
  if (!isRtsRole.value || !row) return false
  return String(row.statut || '') === 'en_attente_validation_rts'
}

/** RTC / S-RTC : demande en attente et assignée au compte connecté (vert) / non affectée (orange). */
function mobileCardClass(row) {
  if (!isPendingRtsValidation(row)) return ''
  return rowAssignedToMe(row) ? 'tech-mobile-card--rtc-mine' : 'tech-mobile-card--rtc-free'
}

function onRowClick(_evt, row) {
  if (!row?.id) return
  if (isTechRole.value) {
    openTraitement(row.id)
    return
  }
  openPrimaryAction(row.id)
}

/**
 * Préchauffage du détail au survol d'une ligne (petit délai = signal d'intention) :
 * le clic qui suit ouvre le modal instantanément, la donnée est déjà en cache.
 * QTable n'émettant pas d'événement de survol de ligne, on délègue via la table.
 */
let rowHoverTimer = null
function onTableMouseOver(evt) {
  const tr = evt?.target?.closest?.('tr')
  if (!tr) return
  const tbody = tr.parentElement
  if (!tbody) return
  const idx = Array.prototype.indexOf.call(tbody.children, tr)
  const row = rows.value?.[idx]
  if (!row?.id) return
  if (rowHoverTimer) clearTimeout(rowHoverTimer)
  rowHoverTimer = setTimeout(() => {
    rowHoverTimer = null
    prefetchDemandeDetail(http, row.id)
  }, 350)
}

function openTraitement(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row) return

  /* Routage auto : une demande de la file partagée n'est PAS verrouillée à l'ouverture.
     Elle est prise par le premier technicien qui enregistre le kilométrage (backend). */
  traitementDemandeId.value = id
  traitementOpen.value = true
}

function openPrimaryAction(id) {
  if (!id) return
  if (isRtsRole.value) {
    const row = rows.value.find((r) => String(r.id) === String(id))
    if (row && rtsRowCanAudit(row)) {
      if (!rowAssignedToMe(row)) {
        /* Routage auto : préempter une demande en attente de validation RTC avant l'audit. */
        claimDemandeBeforeOpen(id, () => {
          rtsAuditDemandeId.value = id
          rtsAuditOpen.value = true
        })
        return
      }
      rtsAuditDemandeId.value = id
      rtsAuditOpen.value = true
      return
    }
    /* Hors file RTC (demande d'un autre RTC ou statut hors validation) : consultation seule. */
    openTraitement(id)
    return
  }
  openTraitement(id)
}

/**
 * Le RTC peut ouvrir l'audit de validation (et non la simple consultation) quand la
 * demande est dans sa file : en attente de validation et libre, ou déjà affectée à lui.
 */
function rtsRowCanAudit(row) {
  if (!row) return false
  if (rowAssignedToMe(row)) return true
  return String(row?.statut || '') === 'en_attente_validation_rts' && row?.assigned_to == null
}

function rowAssignedToMe(row) {
  if (!row) return false
  const me = authStore.user?.id
  const assignedId = row?.assigned_user?.id ?? row?.assigned_to
  return Number(assignedId) === Number(me)
}

function isAutoRoutingDisabledError(e) {
  if (e?.response?.data?.code === 'AUTO_ROUTING_DISABLED') return true
  const message = String(e?.response?.data?.message || '')
  return message.includes('routage automatique est désactivé')
}

async function claimDemandeBeforeOpen(id, openFn) {
  try {
    await demandeStore.prendre(id)
    openFn()
  } catch (e) {
    const status = e?.response?.status
    if (isAutoRoutingDisabledError(e)) {
      /* Routage auto désactivé : pas de préemption possible, ouvrir le détail en consultation. */
      openTraitement(id)
      return
    }
    if (status === 422) {
      $q.notify({ type: 'warning', message: getApiErrorMessage(e, 'Cette demande vient d\'être prise par un collègue.') })
      await refresh({ background: true })
    } else {
      $q.notify({ type: 'negative', message: getApiErrorMessage(e, 'Impossible de prendre cette demande.') })
    }
  }
}

function openOrdreService(id) {
  ordreDemandeId.value = id
  ordreModalOpen.value = true
}

function openRapportVerification(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row || !demandeRapportVerificationAccessible(row) || isDemandeNonConforme(row)) return
  rapportDemandeId.value = id
  rapportModalOpen.value = true
}

function onOpenOrdreFromTraitement(id) {
  ordreDemandeId.value = id
  ordreModalOpen.value = true
}

function onOrdreModalClose(open) {
  ordreModalOpen.value = open
  if (!open) ordreDemandeId.value = null
}

function onRapportModalClose(open) {
  rapportModalOpen.value = open
  if (!open) rapportDemandeId.value = null
}

function openRapportDemandeRejetee(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row || !demandeRapportDemandeRejeteeAccessible(row)) return
  rapportRejetDemandeId.value = id
  rapportRejetModalOpen.value = true
}

function onRapportRejetModalClose(open) {
  rapportRejetModalOpen.value = open
  if (!open) rapportRejetDemandeId.value = null
}

function openFicheInstallation(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row || !demandeFicheInstallationAccessible(row)) return
  ficheInstallDemandeId.value = id
  ficheInstallModalOpen.value = true
}

function onFicheInstallModalClose(open) {
  ficheInstallModalOpen.value = open
  if (!open) ficheInstallDemandeId.value = null
}

function openFicheInterventionVai(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row || !demandeFicheInterventionVaiAccessible(row)) return
  ficheInterventionVaiDemandeId.value = id
  ficheInterventionVaiModalOpen.value = true
}

function onFicheInterventionVaiModalClose(open) {
  ficheInterventionVaiModalOpen.value = open
  if (!open) ficheInterventionVaiDemandeId.value = null
}

function openFicheInterventionVp(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row || !demandeFicheInterventionVpAccessible(row)) return
  ficheInterventionVpDemandeId.value = id
  ficheInterventionVpModalOpen.value = true
}

function onFicheInterventionVpModalClose(open) {
  ficheInterventionVpModalOpen.value = open
  if (!open) ficheInterventionVpDemandeId.value = null
}

function openCertificatInstallationProvisoire(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row || !demandeCertificatInstallationProvisoireAccessible(row)) return
  certProvDemandeId.value = id
  certProvModalOpen.value = true
}

function onCertProvModalClose(open) {
  certProvModalOpen.value = open
  if (!open) certProvDemandeId.value = null
}

function openCertificatInstallation(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row || !demandeCertificatInstallationAccessible(row)) return
  certDefDemandeId.value = id
  certDefModalOpen.value = true
}

function onCertDefModalClose(open) {
  certDefModalOpen.value = open
  if (!open) certDefDemandeId.value = null
}

function openCertificatVerificationPeriodique(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row || !demandeCertificatVerificationPeriodiqueAccessible(row)) return
  cvpDemandeId.value = id
  cvpModalOpen.value = true
}

function onCvpModalClose(open) {
  cvpModalOpen.value = open
  if (!open) cvpDemandeId.value = null
}

function openPlaquetteControleVp(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (!row || !demandeVpPrestationSeule(row)) return
  plaquetteDemandeId.value = id
  plaquetteModalOpen.value = true
}

function onPlaquetteModalClose(open) {
  plaquetteModalOpen.value = open
  if (!open) plaquetteDemandeId.value = null
}

function openPlaquetteInstallation(id) {
  const row = rows.value.find((r) => String(r.id) === String(id))
  if (
    !row
    || !demandeSupportsPlaquetteInstallation(row)
    || isDemandeNonConforme(row)
    || !test1000mEstConforme(row)
  )
    return
  plaquetteInstallDemandeId.value = id
  plaquetteInstallModalOpen.value = true
}

function onPlaquetteInstallationModalClose(open) {
  plaquetteInstallModalOpen.value = open
  if (!open) plaquetteInstallDemandeId.value = null
}

watch(tab, async (newTab, oldTab) => {
  if (oldTab === undefined) return
  const normalizedNewTab = normalizeDemandeTab(newTab)
  if (normalizedNewTab !== newTab) {
    tab.value = normalizedNewTab
    return
  }
  setViewCache(cacheKeyForView(oldTab), snapshotView())
  pagination.value.page = 1
  demandeStore.setFilters({ tab: newTab })
  /* Refus / Refus client / Non conforme / onglets RTC-DV : afficher le cache Pinia s’il existe, puis recharger en arrière-plan. */
  const tabNeedsFreshList =
    newTab === 'rejetees' ||
    newTab === 'refus' ||
    newTab === 'refus_client' ||
    newTab === 'non_conformes' ||
    newTab === 'attente_validation' ||
    newTab === 'validees' ||
    newTab === 'attente_action_dv' ||
    newTab === 'signalees_reaffectation'
  const hit = getViewCache(cacheKeyForView(newTab))
  if (hit) {
    restoreView(hit)
    applyTabNotifSync()
    if (tabNeedsFreshList) refresh()
    return
  }
  await refresh()
})

watch([statut, dateRange], () => {
  if (isTechRole.value) return
  invalidateTabViewCache()
  pagination.value.page = 1
  refresh()
})

watch(traitementOpen, (open, wasOpen) => {
  if (wasOpen && !open) {
    invalidateTabViewCache()
    pagination.value.page = 1
    refresh()
  }
})

/** Ouvre l'aperçu de la demande ciblée par ?demande_id=... (arrivée depuis une notification). */
function openDemandeFromQueryParam() {
  const raw = route.query.demande_id
  if (raw == null || raw === '') return
  const id = String(raw).trim()
  if (!id) return
  traitementDemandeId.value = id
  traitementOpen.value = true
}

watch(
  () => route.query.demande_id,
  () => openDemandeFromQueryParam(),
  { immediate: true },
)

watch(rtsAuditOpen, (open, wasOpen) => {
  if (wasOpen && !open) {
    invalidateTabViewCache()
    pagination.value.page = 1
    refresh()
  }
})

/**
 * Précharge en arrière-plan uniquement Inst+VAI puis VP, une liste à la fois,
 * pour ne pas charger le serveur. Les autres onglets se chargent au clic.
 */
async function prefetchTabSnapshots() {
  if (isTechRole.value) return
  if (String(q.value || '').trim() || statut.value !== null || dateRange.value !== null) return
  const tabs = ['installation_vai', 'vp']
  for (const t of tabs) {
    if (t === normalizeDemandeTab(tab.value)) continue
    if (demandeStore.loading) return
    const key = cacheKeyForView(t)
    if (getViewCache(key)) continue
    try {
      await demandeStore.prefetchListSnapshot(key, buildListFilterParams(t), {
        page: 1,
        per_page: pagination.value.rowsPerPage,
      })
    } catch {
      /* ignore */
    }
  }
}

const licenseAlert = ref(null)

async function loadLicenseAlert() {
  if (!authStore.hasRole(['admin', 'dv'])) return
  try {
    const { data } = await http.get('/dashboard/alerts', { skipLoadingBar: true })
    licenseAlert.value = data?.licence || null
  } catch {
    // silencieux : l'alerte de licence ne bloque pas la page
  }
}

onActivated(() => {
  loadLicenseAlert()
})

onMounted(() => {
  loadLicenseAlert()
  demandeStore.setFilters({ tab: tab.value })
  refresh()
    .then(() => {
      setTimeout(() => {
        if (!demandeStore.loading) prefetchTabSnapshots()
      }, 1500)
    })
    .catch(() => {})
  if (authStore.hasRole(['admin', 'dv'])) {
    prefetchDemandeTypes()
  }
  // Précharge les composants de documents (chunks) pour éviter le délai au premier clic.
  const preloadChunks = () => {
    import('../components/demande/OrdreServiceDemandeModal.vue').catch(() => {})
    import('../components/demande/RapportVerificationDemandeModal.vue').catch(() => {})
    import('../components/demande/RapportDemandeRejeteeDemandeModal.vue').catch(() => {})
    import('../components/demande/FicheInstallationDemandeModal.vue').catch(() => {})
    import('../components/demande/FicheInterventionVaiDemandeModal.vue').catch(() => {})
    import('../components/demande/FicheInterventionVpDemandeModal.vue').catch(() => {})
    import('../components/demande/CertificatInstallationDemandeModal.vue').catch(() => {})
    import('../components/demande/CertificatInstallationProvisoireDemandeModal.vue').catch(() => {})
    import('../components/demande/CertificatVerificationPeriodiqueDemandeModal.vue').catch(() => {})
    import('../components/demande/PlaquetteControleVpDemandeModal.vue').catch(() => {})
    import('../components/demande/PlaquetteInstallationDemandeModal.vue').catch(() => {})
  }
  if (typeof requestIdleCallback === 'function') {
    requestIdleCallback(preloadChunks, { timeout: 4000 })
  } else {
    setTimeout(preloadChunks, 1000)
  }
  autoRefreshTimer = setInterval(() => {
    // Auto-refresh périodique pour garder la liste à jour sans action utilisateur.
    if (!demandeStore.loading) refresh({ background: true })
  }, 10000)
})
onUnmounted(() => {
  if (autoRefreshTimer) {
    clearInterval(autoRefreshTimer)
    autoRefreshTimer = null
  }
})
useDataRefreshListener(refresh)
</script>

<style scoped lang="scss">
.demandes-page {
  color: var(--text-primary);
}

.demandes-page__title {
  color: var(--text-primary);
}

.license-alert-banner {
  border: 1px solid transparent;
}

.license-alert-banner--warning {
  background: #fff7ed;
  border-color: #fdba74;
  color: #9a3412;
}

.license-alert-banner--danger {
  background: #fef2f2;
  border-color: #fca5a5;
  color: #991b1b;
}

:global(.body--dark) .license-alert-banner--warning {
  background: rgba(154, 52, 18, 0.25);
  border-color: rgba(251, 146, 60, 0.4);
  color: #fdba74;
}

:global(.body--dark) .license-alert-banner--danger {
  background: rgba(153, 27, 27, 0.25);
  border-color: rgba(248, 113, 113, 0.4);
  color: #fca5a5;
}

.demandes-page__tab-with-badge {
  color: inherit;
}

.demandes-page__tab-notif-icon {
  flex-shrink: 0;
}

.demandes-page__filter-btn {
  height: 40px;
  width: 100%;
}

.demandes-page__btn-col {
  display: flex;
  align-items: center;
  height: 100%;
}

.demandes-filters-box {
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--bg-secondary);
  padding: 12px;
}

.demandes-table-wrap {
  width: 100%;
  overflow-x: auto;
  border-radius: 8px;
  border: 1px solid var(--border);
  background: var(--bg-secondary);
}

.demandes-table {
  min-width: 920px;
  background: var(--bg-secondary);
  color: var(--text-primary);

  :deep(.demandes-table__head) {
    background: var(--bg-hover);
    color: var(--text-primary);
    font-weight: 700;
    font-size: 0.8125rem;
  }

  :deep(thead tr th) {
    border-color: var(--border);
  }

  :deep(tbody tr) {
    background: var(--bg-secondary);
    cursor: pointer;
    transition: background 0.15s ease, transform 0.1s ease;
  }

  :deep(tbody td) {
    font-size: 0.8125rem;
    vertical-align: top;
    color: var(--text-primary);
    border-color: var(--border);
  }

  :deep(tbody tr:hover) {
    background: var(--bg-hover) !important;
  }

  :deep(tr.demandes-table__row--rejetee) {
    background: rgba(239, 68, 68, 0.09) !important;
    box-shadow: inset 3px 0 0 0 rgba(220, 38, 38, 0.65);
  }

  :deep(tr.demandes-table__row--rejetee:hover) {
    background: rgba(239, 68, 68, 0.14) !important;
  }

  :deep(tr.demandes-table__row--non-affectee) {
    background: rgba(245, 158, 11, 0.06) !important;
    box-shadow: inset 3px 0 0 0 rgba(245, 158, 11, 0.6);
  }

  :deep(tr.demandes-table__row--non-affectee:hover) {
    background: rgba(245, 158, 11, 0.10) !important;
  }

  :deep(tr.demandes-table__row--rtc-attente) {
    background: rgba(249, 115, 22, 0.10) !important;
    box-shadow: inset 3px 0 0 0 rgba(234, 88, 12, 0.75);
  }

  :deep(tr.demandes-table__row--rtc-attente:hover) {
    background: rgba(249, 115, 22, 0.16) !important;
  }

  :deep(tbody tr.q-tr--no-hover td) {
    vertical-align: middle !important;
    text-align: center !important;
  }

  :deep(.q-table__bottom) {
    background: var(--bg-secondary);
    color: var(--text-secondary);
    border-color: var(--border);
  }
}

.demandes-table--full {
  min-width: 1520px;
}

.demandes-table.demandes-table--empty {
  min-width: 0 !important;
  width: 100% !important;
}

.empty-table-state {
  display: flex !important;
  flex-direction: column !important;
  align-items: center !important;
  justify-content: center !important;
  text-align: center !important;
  width: 100% !important;
  margin: 0 auto !important;
  min-height: 280px;
  padding: 48px 16px !important;
  box-sizing: border-box;
}

.demandes-table__pill {
  font-weight: 500;
  padding: 4px 10px;
  border: 1px solid var(--status-neutral-border) !important;
  color: var(--status-neutral) !important;
  background: var(--status-neutral-soft) !important;
}

.demandes-table__pill--success {
  border-color: var(--status-success-border) !important;
  color: var(--status-success) !important;
  background: var(--status-success-soft) !important;
}

.demandes-table__pill--warning {
  border-color: var(--status-warning-border) !important;
  color: var(--status-warning) !important;
  background: var(--status-warning-soft) !important;
}

.demandes-table__pill--error {
  border-color: var(--status-error-border) !important;
  color: var(--status-error) !important;
  background: var(--status-error-soft) !important;
}

.demandes-table__pill--neutral {
  border-color: var(--status-neutral-border) !important;
  color: var(--status-neutral) !important;
  background: var(--status-neutral-soft) !important;
}

.demandes-table__assigne {
  margin-top: 2px;
  font-size: 0.72rem;
  line-height: 1.2;
  color: var(--text-secondary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 130px;
}

.demandes-table__cell-inline {
  display: flex;
  align-items: center;
  flex-wrap: nowrap;
  gap: 8px;
  min-height: 1.35em;
  line-height: 1.35;
}

.demandes-table__cell-text {
  line-height: 1.35;
}

.demandes-table__cell-text-block {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 2px;
  line-height: 1.25;
  min-height: 1.25em;
}

.demandes-table__ico {
  flex-shrink: 0;
  align-self: center;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  color: var(--text-secondary);
  opacity: 0.95;
}

.demandes-table__ico-demandeur {
  flex-shrink: 0;
  align-self: center;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  color: var(--status-warning);
  animation: pulse-warning 2s ease-in-out infinite;
}

@keyframes pulse-warning {
  0%, 100% { opacity: 0.7; }
  50% { opacity: 1; }
}

.demandes-table__muted {
  color: var(--text-secondary);
}

.demandes-table__action-btn {
  color: var(--text-secondary) !important;
}

.demandes-table__action-btn:hover {
  color: var(--accent) !important;
  background: var(--bg-hover) !important;
}

.demandes-table__motif-preview-wrap {
  position: relative;
  display: flex;
  align-items: flex-start;
  gap: 6px;
  max-width: 280px;
}

.demandes-table__motif-preview {
  flex: 1;
  min-width: 0;
  line-height: 1.35;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  word-break: break-word;
}

.demandes-table__motif-hint {
  flex-shrink: 0;
  margin-top: 1px;
  color: var(--text-secondary);
  opacity: 0.85;
}

.demandes-pagination-wrapper {
  color: var(--text-secondary);
}

.tech-mobile-list {
  display: grid;
  gap: 12px;
}
.tech-mobile-card {
  background: var(--bg-secondary, #fff);
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 12px;
  padding: 14px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}
.tech-mobile-card--rtc-mine {
  background: rgba(34, 197, 94, 0.10);
  border-color: rgba(34, 197, 94, 0.55);
  border-left: 4px solid rgba(22, 163, 74, 0.9);
}
.tech-mobile-card--rtc-free {
  background: rgba(249, 115, 22, 0.08);
  border-color: rgba(249, 115, 22, 0.45);
  border-left: 4px solid rgba(234, 88, 12, 0.8);
}
</style>
