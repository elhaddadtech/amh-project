<template>
  <q-page class="license-admin-page q-pa-md q-pa-lg-lg">
    <!-- Hero Header -->
    <div class="license-hero-card q-mb-lg">
      <div class="row items-center justify-between q-col-gutter-md">
        <div class="col-12 col-md-8">
          <div class="row items-center q-gutter-x-sm q-mb-xs">
            <q-badge color="primary" text-color="white" class="text-weight-bold q-px-sm q-py-xs text-uppercase hero-badge">
              <q-icon name="admin_panel_settings" size="14px" class="q-mr-xs" />
              Super Administration
            </q-badge>
            <q-badge outline :color="activated ? 'positive' : 'negative'" class="q-px-sm q-py-xs hero-badge">
              <q-icon :name="activated ? 'verified' : 'gpp_bad'" size="14px" class="q-mr-xs" />
              {{ activated ? 'SYSTÈME DÉVERROUILLÉ' : 'SYSTÈME VERROUILLÉ' }}
            </q-badge>
          </div>
          <h1 class="license-hero-title q-my-none">{{ showTab('mac') && !showTab('terrain') ? 'Licence MAC' : (showTab('terrain') && !showTab('mac') ? 'Paramètres application' : 'Licence MAC & Paramètres') }}</h1>
          <p class="license-hero-sub text-grey-4 q-my-xs">
            {{ showTab('mac') && !showTab('terrain')
              ? "Contrôle du verrouillage matériel par adresse MAC physique et génération du sérial d'activation."
              : (showTab('terrain') && !showTab('mac')
                ? "Configuration du comportement terrain de l'application : re-vérification, routage, rappels et alertes sonores."
                : "Contrôle du verrouillage matériel et configuration du comportement terrain de l'application.") }}
          </p>

          <div class="row items-center q-gutter-x-md q-mt-sm flex-wrap text-caption text-grey-4">
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="memory" size="15px" color="primary" />
              <span>MAC Cible :</span>
              <strong class="text-white">{{ form.mac_address || 'Non définie' }}</strong>
            </div>
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="desktop_windows" size="15px" :color="machineMacMatches ? 'positive' : 'negative'" />
              <span>Machine :</span>
              <strong :class="machineMacMatches ? 'text-positive' : 'text-negative'">
                {{ machineMacMatches ? 'Conforme' : 'Non correspondante' }}
              </strong>
            </div>
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="alt_route" size="15px" color="secondary" />
              <span>Routage auto :</span>
              <strong :class="autoRoutingEnabled ? 'text-positive' : 'text-grey-5'">
                {{ autoRoutingEnabled ? 'Actif' : 'Manuel' }}
              </strong>
            </div>
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="volume_up" size="15px" color="info" />
              <span>Sons alertes :</span>
              <strong :class="notificationSoundsEnabled ? 'text-positive' : 'text-grey-5'">
                {{ notificationSoundsEnabled ? 'Actifs' : 'Silencieux' }}
              </strong>
            </div>
          </div>
        </div>

        <div class="col-12 col-md-4 text-right row items-center justify-end q-gutter-sm">
          <q-btn
            flat
            round
            icon="refresh"
            color="grey-4"
            class="bg-grey-9"
            :loading="loading || loadingTerrain"
            @click="refreshAll"
          >
            <q-tooltip>Recharger tous les paramètres depuis le serveur</q-tooltip>
          </q-btn>
          <q-btn
            unelevated
            color="primary"
            icon="save"
            label="Enregistrer Licence"
            class="q-px-lg text-weight-bold hero-save-btn"
            :loading="saving"
            @click="save"
          >
            <q-tooltip>Sauvegarder l'adresse MAC et l'état d'activation</q-tooltip>
          </q-btn>
        </div>
      </div>
    </div>

    <!-- KPI / Overview Cards Grid -->
    <div v-if="showTab('mac')" class="row q-col-gutter-md q-mb-md">
      <!-- KPI 1 : Statut Licence -->
      <div class="col-12 col-sm-6 col-lg-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">État Licence</div>
              <div class="text-subtitle1 text-weight-bold q-mt-xs" :class="form.is_activated ? 'text-positive' : 'text-negative'">
                {{ form.is_activated ? 'Système Déverrouillé' : 'Système Restreint' }}
              </div>
              <div class="text-caption text-grey-7 q-mt-xs">
                Toutes les APIs : {{ form.is_activated ? 'Autorisées' : 'Bloquées' }}
              </div>
            </div>
            <div class="kpi-icon-wrap" :class="form.is_activated ? 'bg-green-1 text-positive' : 'bg-red-1 text-negative'">
              <q-icon :name="form.is_activated ? 'lock_open' : 'lock'" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- KPI 2 : Matériel Serveur -->
      <div class="col-12 col-sm-6 col-lg-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Matériel Serveur</div>
              <div class="text-subtitle1 text-weight-bold q-mt-xs" :class="machineMacMatches ? 'text-positive' : 'text-negative'">
                {{ machineMacMatches ? 'Machine Reconnue' : 'Attention : Mismatch' }}
              </div>
              <div class="text-caption text-grey-7 q-mt-xs ellipsis">
                {{ detectedMachineMacs.length }} interface(s) détectée(s)
              </div>
            </div>
            <div class="kpi-icon-wrap" :class="machineMacMatches ? 'bg-blue-1 text-primary' : 'bg-orange-1 text-warning'">
              <q-icon :name="machineMacMatches ? 'computer' : 'device_unknown'" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- KPI 3 : Clé d'Activation Sérial -->
      <div class="col-12 col-sm-6 col-lg-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Clé Sérial</div>
              <div class="text-subtitle1 text-weight-bold text-dark q-mt-xs">
                {{ serialValid ? 'Sérial Valide' : 'Non Validé' }}
              </div>
              <div class="text-caption text-grey-7 q-mt-xs ellipsis">
                {{ currentSerial ? `Clé : ${currentSerial.substring(0, 10)}...` : 'Pas de clé enregistrée' }}
              </div>
            </div>
            <div class="kpi-icon-wrap" :class="serialValid ? 'bg-teal-1 text-teal' : 'bg-grey-2 text-grey-6'">
              <q-icon :name="serialValid ? 'vpn_key' : 'key_off'" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- KPI 4 : Paramètre Terrain -->
      <div class="col-12 col-sm-6 col-lg-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Contrôle Terrain</div>
              <div class="text-subtitle1 text-weight-bold text-dark q-mt-xs">
                {{ terrainReverificationRequired ? 'Re-saisie requise' : 'Km seul' }}
              </div>
              <div class="text-caption text-grey-7 q-mt-xs">
                Rappels : toutes les {{ reminderIntervalMinutes }} min
              </div>
            </div>
            <div class="kpi-icon-wrap bg-purple-1 text-purple">
              <q-icon name="engineering" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Navigation Tabs -->
    <div v-if="props.showTabs.length > 1" class="license-tabs-wrapper q-mb-md">
      <q-tabs
        v-model="activeTab"
        dense
        no-caps
        align="left"
        active-color="primary"
        indicator-color="primary"
        class="license-nav-tabs"
      >
        <q-tab v-if="showTab('mac')" name="mac" icon="vpn_key" label="Licence MAC & Sérial" class="license-tab">
          <q-badge :color="machineMacMatches ? 'positive' : 'negative'" floating rounded>
            {{ machineMacMatches ? 'OK' : 'Mismatch' }}
          </q-badge>
        </q-tab>
        <q-tab v-if="showTab('terrain')" name="terrain" icon="tune" label="Paramètres Opérationnels & Terrain" class="license-tab" />
        <q-tab v-if="showTab('audio')" name="audio" icon="audiotrack" label="Alertes Sonores" class="license-tab" />
        <q-tab v-if="showTab('questions') && isSuperAdminQuestions" name="questions" icon="quiz" label="Questions" class="license-tab" />
      </q-tabs>
    </div>

    <!-- Tab Panels -->
    <q-tab-panels v-model="activeTab" animated keep-alive class="bg-transparent license-panels">
      <!-- ========================================== -->
      <!-- ONGLET 1 : LICENCE MAC & SÉRIAL           -->
      <!-- ========================================== -->
      <q-tab-panel v-if="showTab('mac')" name="mac" class="q-pa-none">
        <div class="column q-gutter-y-md">
          <!-- Alerte d'état matériel -->
          <div
            class="mac-banner row items-center justify-between q-pa-md"
            :class="machineMacMatches ? 'mac-banner--match' : 'mac-banner--mismatch'"
          >
            <div class="row items-center q-gutter-x-md">
              <div class="mac-banner-icon-wrap">
                <q-icon :name="machineMacMatches ? 'verified' : 'warning'" size="28px" />
              </div>
              <div>
                <div class="text-subtitle1 text-weight-bold">
                  {{ machineMacMatches ? 'Machine hôte conforme à la licence enregistrée' : 'Incohérence détectée entre la machine et la licence' }}
                </div>
                <div class="text-caption q-mt-xs">
                  <span>MAC autorisée : <strong>{{ form.mac_address || 'Non spécifiée' }}</strong></span>
                  <span class="q-mx-xs">·</span>
                  <span>MAC(s) matérielle(s) détectée(s) : <strong>{{ detectedMachineMacs.join(', ') || 'Aucune détectée' }}</strong></span>
                </div>
              </div>
            </div>

            <div v-if="!machineMacMatches && detectedMachineMacs.length" class="q-mt-sm-none q-mt-xs">
              <q-btn
                unelevated
                color="white"
                text-color="negative"
                icon="autorenew"
                label="Utiliser la MAC détectée"
                class="text-weight-bold"
                size="sm"
                @click="useDetectedMac(detectedMachineMacs[0])"
              >
                <q-tooltip>Copier {{ detectedMachineMacs[0] }} dans le champ cible</q-tooltip>
              </q-btn>
            </div>
          </div>

          <!-- Carte Formulaire Licence -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-blue-1 text-primary">
                  <q-icon name="fingerprint" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Identification de la Machine Cible</div>
                  <div class="text-caption text-grey-6">Adresse MAC physique de l'adaptateur réseau principal du serveur</div>
                </div>
              </div>
              <q-toggle
                v-model="form.is_activated"
                color="positive"
                dense
                label="Système activé (APIs autorisées)"
                left-label
                class="text-weight-bold"
              />
            </q-card-section>
            <q-separator />

            <q-card-section class="q-pa-md">
              <div class="row q-col-gutter-md">
                <div class="col-12 col-md-6">
                  <q-input
                    v-model="form.mac_address"
                    label="Adresse MAC de la machine cible *"
                    placeholder="Ex: 00:1A:2B:3C:4D:5E"
                    outlined
                    dense
                  >
                    <template #prepend><q-icon name="router" color="primary" size="20px" /></template>
                    <template #append v-if="detectedMachineMacs.length">
                      <q-btn
                        flat
                        dense
                        round
                        icon="content_paste"
                        color="primary"
                        size="sm"
                        @click="useDetectedMac(detectedMachineMacs[0])"
                      >
                        <q-tooltip>Insérer la MAC détectée ({{ detectedMachineMacs[0] }})</q-tooltip>
                      </q-btn>
                    </template>
                  </q-input>

                  <!-- Quick picks for detected MACs -->
                  <div v-if="detectedMachineMacs.length" class="row items-center q-gutter-xs q-mt-xs">
                    <span class="text-caption text-grey-6">Détectées sur ce PC :</span>
                    <q-chip
                      v-for="mac in detectedMachineMacs"
                      :key="mac"
                      clickable
                      dense
                      outline
                      size="sm"
                      color="primary"
                      @click="useDetectedMac(mac)"
                    >
                      <q-icon name="add" size="12px" class="q-mr-xs" />
                      {{ mac }}
                    </q-chip>
                  </div>
                </div>

                <div class="col-12 col-md-6">
                  <q-input
                    v-model="form.notes"
                    label="Notes / Nom de la machine / Emplacement"
                    placeholder="Ex: Serveur principal AMH Contrôle Tanger"
                    outlined
                    dense
                  >
                    <template #prepend><q-icon name="notes" color="primary" size="20px" /></template>
                  </q-input>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Carte Durée de Validité de la Licence -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-orange-1 text-orange">
                  <q-icon name="event_busy" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Durée de Validité de la Licence</div>
                  <div class="text-caption text-grey-6">
                    Période d'essai, 6 mois, 1 an, durée personnalisée ou illimitée. À l'expiration, le système se verrouille jusqu'à une nouvelle activation.
                  </div>
                </div>
              </div>
              <q-badge
                :color="licenseExpired ? 'negative' : (form.license_days === null ? 'positive' : 'primary')"
                text-color="white"
                class="q-px-sm q-py-xs text-weight-medium"
              >
                {{ licenseExpired ? 'Licence expirée' : (form.license_days === null ? 'Illimitée' : `Valide ${form.license_days} j`) }}
              </q-badge>
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md column q-gutter-y-md">
              <div class="row q-col-gutter-md">
                <div class="col-12 col-md-5">
                  <q-select
                    v-model="licenseMode"
                    :options="licenseModeOptions"
                    emit-value
                    map-options
                    outlined
                    dense
                    label="Type de licence / durée *"
                    :disable="saving"
                  >
                    <template #prepend><q-icon name="timer" color="orange" size="20px" /></template>
                  </q-select>
                </div>
                <div v-if="licenseMode === 'custom'" class="col-12 col-md-3">
                  <q-input
                    v-model.number="customLicenseDays"
                    type="number"
                    min="1"
                    max="3650"
                    outlined
                    dense
                    label="Nombre de jours *"
                    :disable="saving"
                  />
                </div>
                <div class="col-12 col-md-4">
                  <q-input :model-value="expiryLabel" label="Date d'expiration" outlined dense readonly>
                    <template #prepend><q-icon name="event" color="primary" size="20px" /></template>
                  </q-input>
                </div>
              </div>
              <div
                v-if="licenseAlertInfo"
                class="mac-banner row items-center justify-between q-pa-sm q-gutter-sm"
                :class="licenseAlertInfo.is_expired || licenseAlertInfo.critical ? 'mac-banner--mismatch' : 'mac-banner--match'"
              >
                <div class="row items-center q-gutter-x-sm col-12 col-md">
                  <q-icon :name="licenseAlertInfo.is_expired ? 'lock' : 'warning'" size="20px" />
                  <span class="text-caption text-weight-medium">{{ licenseAlertInfo.message }}</span>
                </div>
                <q-btn
                  v-if="form.license_days !== null"
                  dense
                  unelevated
                  color="primary"
                  icon="restart_alt"
                  label="Renouveler la période"
                  no-caps
                  :loading="saving"
                  @click="renewLicense"
                />
              </div>
            </q-card-section>
          </q-card>

          <!-- Carte Génération du Sérial -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-purple-1 text-purple">
                  <q-icon name="vpn_key" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Génération & Validation du Sérial d'Activation</div>
                  <div class="text-caption text-grey-6">Clé cryptographique unique calculée d'après l'adresse MAC</div>
                </div>
              </div>
              <q-badge
                :color="serialValid ? 'positive' : 'negative'"
                text-color="white"
                class="q-px-sm q-py-xs text-weight-medium"
              >
                {{ serialValid ? 'Sérial Actuel Conforme' : 'Sérial Invalide ou Manquant' }}
              </q-badge>
            </q-card-section>
            <q-separator />

            <q-card-section class="q-pa-md column q-gutter-y-md">
              <div class="row q-col-gutter-md items-center">
                <div class="col-12 col-md-4">
                  <q-btn
                    unelevated
                    color="primary"
                    icon="auto_fix_high"
                    label="Calculer le Sérial"
                    class="full-width text-weight-bold"
                    style="min-height: 42px; border-radius: 8px;"
                    :loading="generatingSerial"
                    :disable="!form.mac_address?.trim()"
                    @click="generateSerial"
                  >
                    <q-tooltip>Générer la clé d'activation basée sur la MAC renseignée</q-tooltip>
                  </q-btn>
                </div>

                <div class="col-12 col-md-8">
                  <q-input
                    v-model="generatedSerial"
                    label="Clé d'activation calculée"
                    outlined
                    dense
                    readonly
                    class="serial-key-input"
                  >
                    <template #prepend><q-icon name="key" color="purple" size="20px" /></template>
                    <template #append>
                      <q-btn
                        flat
                        dense
                        round
                        icon="content_copy"
                        color="purple"
                        :disable="!generatedSerial"
                        @click="copySerial"
                      >
                        <q-tooltip>Copier le sérial dans le presse-papier</q-tooltip>
                      </q-btn>
                    </template>
                  </q-input>
                </div>
              </div>

              <div v-if="currentSerial" class="current-serial-box row items-center justify-between q-pa-sm">
                <div class="row items-center q-gutter-x-sm">
                  <q-icon name="verified_user" size="18px" :color="serialValid ? 'positive' : 'negative'" />
                  <span class="text-caption text-grey-8">Sérial actuellement enregistré dans la base :</span>
                  <code class="text-weight-bold text-primary">{{ currentSerial }}</code>
                </div>
                <q-btn
                  flat
                  dense
                  round
                  icon="content_copy"
                  size="sm"
                  color="grey-7"
                  @click="copyCurrentSerial"
                >
                  <q-tooltip>Copier</q-tooltip>
                </q-btn>
              </div>
            </q-card-section>
            <q-separator />

            <q-card-actions align="right" class="q-pa-md">
              <q-btn
                unelevated
                color="primary"
                icon="save"
                label="Enregistrer la Licence"
                class="q-px-lg text-weight-bold"
                style="border-radius: 8px;"
                :loading="saving"
                @click="save"
              />
            </q-card-actions>
          </q-card>
        </div>
      </q-tab-panel>

      <!-- ========================================== -->
      <!-- ONGLET 2 : PARAMÈTRES TERRAIN & ROUTAGE   -->
      <!-- ========================================== -->
      <q-tab-panel v-if="showTab('terrain')" name="terrain" class="q-pa-none">
        <div class="column q-gutter-y-md">
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-blue-1 text-primary">
                  <q-icon name="handyman" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Paramètres Terrain & Exigences Techniques</div>
                  <div class="text-caption text-grey-6">Règles d'intervention pour les installateurs et vérificateurs</div>
                </div>
              </div>
              <q-spinner v-if="savingTerrain" color="primary" size="20px" />
            </q-card-section>
            <q-separator />

            <q-card-section class="q-pa-md column q-gutter-y-md">
              <!-- Re-vérification terrain switch -->
              <div class="control-box">
                <div class="row items-center justify-between no-wrap">
                  <div class="row items-center q-gutter-x-md">
                    <div class="control-icon-circle bg-blue-1 text-primary">
                      <q-icon name="fact_check" size="24px" />
                    </div>
                    <div>
                      <div class="text-subtitle2 text-weight-bold">Re-vérification complète véhicule / chrono sur fiche terrain</div>
                      <div class="text-caption text-grey-6">
                        <strong>Activé :</strong> l'installateur/vérificateur doit re-saisir et confirmer l'ensemble des données véhicule et chronotachygraphe.<br />
                        <strong>Désactivé :</strong> seul le kilométrage est modifiable sur le terrain (mode allégé).
                      </div>
                    </div>
                  </div>
                  <q-toggle
                    v-model="terrainReverificationRequired"
                    color="primary"
                    :disable="savingTerrain"
                    @update:model-value="saveTerrainSettings"
                  />
                </div>
              </div>

              <!-- Routage automatique switch -->
              <div class="control-box">
                <div class="row items-center justify-between no-wrap">
                  <div class="row items-center q-gutter-x-md">
                    <div class="control-icon-circle bg-teal-1 text-teal">
                      <q-icon name="alt_route" size="24px" />
                    </div>
                    <div>
                      <div class="text-subtitle2 text-weight-bold">Routage automatique des demandes (Workflow Auto)</div>
                      <div class="text-caption text-grey-6">
                        <strong>Activé :</strong> les demandes sont distribuées automatiquement aux techniciens connectés (préemption au clic sur « Traiter »).<br />
                        <strong>Désactivé :</strong> affectation manuelle centralisée assurée par le service ADV ou l'administrateur.
                      </div>
                    </div>
                  </div>
                  <q-toggle
                    v-model="autoRoutingEnabled"
                    color="teal"
                    :disable="savingTerrain"
                    @update:model-value="saveTerrainSettings({ routing: $event })"
                  />
                </div>
              </div>

              <!-- Intervalle de rappels -->
              <div class="control-box">
                <div class="row items-center justify-between flex-wrap q-col-gutter-md">
                  <div class="row items-center q-gutter-x-md col-12 col-md-8">
                    <div class="control-icon-circle bg-purple-1 text-purple">
                      <q-icon name="timer" size="24px" />
                    </div>
                    <div>
                      <div class="text-subtitle2 text-weight-bold">Intervalle des rappels d'affectation</div>
                      <div class="text-caption text-grey-6">
                        Fréquence à laquelle les notifications de relance sont générées pour les demandes en attente de traitement ou de validation.
                      </div>
                    </div>
                  </div>
                  <div class="col-12 col-md-4">
                    <q-input
                      v-model.number="reminderIntervalMinutes"
                      type="number"
                      min="1"
                      max="60"
                      label="Intervalle (minutes) *"
                      outlined
                      dense
                      :disable="savingTerrain"
                      @blur="saveTerrainSettings({ reminder: $event })"
                    >
                      <template #prepend><q-icon name="schedule" color="purple" size="20px" /></template>
                      <template #append>
                        <q-btn
                          flat
                          dense
                          round
                          icon="save"
                          color="purple"
                          size="sm"
                          @click="saveTerrainSettings({ reminder: reminderIntervalMinutes })"
                        >
                          <q-tooltip>Enregistrer l'intervalle</q-tooltip>
                        </q-btn>
                      </template>
                    </q-input>
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>
        </div>
      </q-tab-panel>

      <!-- ========================================== -->
      <!-- ONGLET 3 : ALERTES SONORES                -->
      <!-- ========================================== -->
      <q-tab-panel v-if="showTab('audio')" name="audio" class="q-pa-none">
        <div class="column q-gutter-y-md">
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-green-1 text-positive">
                  <q-icon name="volume_up" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Gestion des Alertes & Signaux Sonores</div>
                  <div class="text-caption text-grey-6">Son joué lors de la réception d'une nouvelle notification ou assignation</div>
                </div>
              </div>
              <q-toggle
                v-model="notificationSoundsEnabled"
                color="positive"
                dense
                label="Sons de notification activés"
                left-label
                class="text-weight-bold"
                :disable="savingTerrain"
                @update:model-value="saveTerrainSettings({ sound: $event })"
              />
            </q-card-section>
            <q-separator />

            <q-card-section class="q-pa-md column q-gutter-y-md">
              <!-- Player box -->
              <div class="audio-player-box row items-center justify-between q-pa-md">
                <div class="row items-center q-gutter-x-md">
                  <div class="audio-icon-wrap bg-green-1 text-positive">
                    <q-icon name="audiotrack" size="28px" />
                  </div>
                  <div>
                    <div class="text-subtitle2 text-weight-bold">
                      {{ soundInfo.exists ? soundInfo.filename : 'Son par défaut système' }}
                    </div>
                    <div class="text-caption text-grey-6">
                      {{ soundInfo.exists ? formatFileSize(soundInfo.size_bytes) : 'notification.mp3 par défaut' }}
                    </div>
                  </div>
                </div>

                <q-btn
                  unelevated
                  color="positive"
                  icon="play_arrow"
                  label="Écouter le son"
                  class="text-weight-bold"
                  size="md"
                  @click="previewSound"
                />
              </div>

              <!-- Upload file box -->
              <div>
                <div class="text-subtitle2 text-weight-bold q-mb-xs">Remplacer le fichier sonore</div>
                <div class="text-caption text-grey-6 q-mb-sm">Format accepté : MP3 (taille maximale recommandée : 2 Mo)</div>

                <div class="row q-col-gutter-sm items-center">
                  <div class="col-12 col-sm-8">
                    <q-file
                      v-model="soundFile"
                      label="Sélectionner un fichier audio (.mp3)"
                      accept=".mp3,audio/mpeg"
                      outlined
                      dense
                      clearable
                      :disable="uploadingSound"
                    >
                      <template #prepend><q-icon name="audio_file" color="positive" /></template>
                    </q-file>
                  </div>
                  <div class="col-12 col-sm-4">
                    <q-btn
                      unelevated
                      color="primary"
                      icon="upload"
                      label="Téléverser le son"
                      class="full-width text-weight-bold"
                      style="min-height: 40px; border-radius: 8px;"
                      :loading="uploadingSound"
                      :disable="!soundFile"
                      @click="uploadSound"
                    />
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>
        </div>
      </q-tab-panel>

      <!-- ========================================== -->
      <!-- ONGLET 4 : QUESTIONS (superadmin)          -->
      <!-- ========================================== -->
      <q-tab-panel v-if="showTab('questions') && isSuperAdminQuestions" name="questions" class="q-pa-none">
        <div class="column q-gutter-y-md">
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-blue-1 text-primary">
                  <q-icon name="quiz" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Questions de controle</div>
                  <div class="text-caption text-grey-6">
                    Modifier le type de classement des questions (Refus / NOK). Visible uniquement pour le superadmin.
                  </div>
                </div>
              </div>
              <q-btn flat round icon="refresh" color="primary" :loading="loadingQuestions" @click="loadQuestions">
                <q-tooltip>Recharger les questions</q-tooltip>
              </q-btn>
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md">
              <div v-if="loadingQuestions" class="row justify-center q-py-lg">
                <q-spinner color="primary" size="32px" />
              </div>
              <div v-else class="column q-gutter-y-md">
                <div v-for="group in questionsGrouped" :key="group.key" class="question-group-block">
                  <div class="row items-center q-gutter-sm q-mb-sm">
                    <q-badge color="primary" outline class="q-px-sm q-py-xs text-weight-bold">{{ group.label }}</q-badge>
                    <span class="text-caption text-grey-7">{{ group.items.length }} question(s)</span>
                  </div>
                  <q-markup-table flat bordered dense separator="horizontal">
                    <thead>
                      <tr>
                        <th class="text-left" style="width: 72px;">Ordre</th>
                        <th class="text-left">Question</th>
                        <th class="text-left" style="width: 110px;">Reponse</th>
                        <th class="text-left" style="min-width: 220px;">Type</th>
                        <th class="text-right" style="width: 130px;">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="q in group.items" :key="q.id">
                        <td class="text-left text-grey-8">{{ q.ordre ?? '-' }}</td>
                        <td class="text-left" style="max-width: 560px; white-space: normal;">{{ q.question_text || '-' }}</td>
                        <td class="text-left">{{ q.type_reponse || '-' }}</td>
                        <td class="text-left" style="min-width: 220px;">
                          <q-select
                            v-model="q.type"
                            :options="questionTypeOptions"
                            emit-value
                            map-options
                            dense
                            outlined
                            :disable="savingQuestionId === q.id"
                          />
                        </td>
                        <td class="text-right">
                          <q-btn
                            dense
                            unelevated
                            color="primary"
                            no-caps
                            label="Enregistrer"
                            :loading="savingQuestionId === q.id"
                            @click="saveQuestionType(q)"
                          />
                        </td>
                      </tr>
                    </tbody>
                  </q-markup-table>
                </div>
                <div v-if="!questions.length" class="text-center text-grey-7 q-pa-md">Aucune question trouvee.</div>
              </div>
            </q-card-section>
          </q-card>
        </div>
      </q-tab-panel>
    </q-tab-panels>
  </q-page>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { useAuthStore } from '../stores/auth'

const $q = useQuasar()
const authStore = useAuthStore()
const props = defineProps({
  showTabs: { type: Array, default: () => ['mac', 'terrain', 'audio', 'questions'] },
})
const showTab = (name) => Array.isArray(props.showTabs) && props.showTabs.includes(name)
const activeTab = ref((props.showTabs && props.showTabs[0]) || 'mac')

const isSuperAdminQuestions = computed(() => {
  const email = String(authStore.user?.email || '').trim().toLowerCase()
  const role = String(authStore.user?.role || '').trim().toLowerCase()
  return role === 'super_admin' || email === 'a.elhaddad@uca.ac.ma'
})

const questions = ref([])
const loadingQuestions = ref(false)
const savingQuestionId = ref(null)
const questionTypeOptions = [
  { label: 'Refus (classement Refus)', value: 'refus' },
  { label: 'NOK (classement Non conforme)', value: 'nok' },
]

const QUESTION_CATEGORY_ORDER = ['INSTALLATION', 'VAI', 'VP', 'RTC']
function questionCategoryLabel(slug) {
  const key = String(slug || '').trim().toUpperCase()
  const labels = { INSTALLATION: 'Installation', VAI: 'VAI', VP: 'VP', RTC: 'RTC' }
  return labels[key] || key || 'Autre'
}
const questionsGrouped = computed(() => {
  const map = new Map()
  for (const q of questions.value) {
    const key = String(q?.categorie || '').trim().toUpperCase() || 'AUTRE'
    if (!map.has(key)) map.set(key, [])
    map.get(key).push(q)
  }
  const keys = [...map.keys()].sort((a, b) => {
    const ia = QUESTION_CATEGORY_ORDER.indexOf(a)
    const ib = QUESTION_CATEGORY_ORDER.indexOf(b)
    if (ia !== -1 || ib !== -1) return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib)
    return a.localeCompare(b)
  })
  return keys.map((key) => ({
    key,
    label: questionCategoryLabel(key),
    items: [...map.get(key)].sort((a, b) => (Number(a?.ordre) || 0) - (Number(b?.ordre) || 0) || (Number(a?.id) || 0) - (Number(b?.id) || 0)),
  }))
})
const loading = ref(false)
const saving = ref(false)
const generatingSerial = ref(false)
const loadingTerrain = ref(false)
const savingTerrain = ref(false)

const terrainReverificationRequired = ref(true)
const autoRoutingEnabled = ref(false)
const notificationSoundsEnabled = ref(true)
const reminderIntervalMinutes = ref(5)

const activated = ref(false)
const currentSerial = ref('')
const serialValid = ref(false)
const generatedSerial = ref('')
const machineMacMatches = ref(false)
const detectedMachineMacs = ref([])

const soundFile = ref(null)
const uploadingSound = ref(false)
const soundInfo = ref({ exists: false, filename: 'notification.mp3', size_bytes: 0, url: '' })

const licenseMode = ref('unlimited')
const customLicenseDays = ref(7)
const licenseExpired = ref(false)
const licenseExpiresAt = ref('')
const licenseDaysRemaining = ref(null)
const licenseModeOptions = [
  { label: 'Illimitée (aucune expiration)', value: 'unlimited' },
  { label: "Période d'essai — 7 jours", value: '7' },
  { label: '6 mois (180 jours)', value: '180' },
  { label: '1 an (365 jours)', value: '365' },
  { label: 'Durée personnalisée (jours)', value: 'custom' },
]

const form = reactive({
  mac_address: '',
  notes: '',
  is_activated: false,
  license_days: null,
})

const selectedLicenseDays = computed(() => {
  if (licenseMode.value === 'unlimited') return null
  if (licenseMode.value === 'custom') {
    const n = parseInt(customLicenseDays.value, 10)
    return Number.isFinite(n) && n > 0 ? n : 7
  }
  return parseInt(licenseMode.value, 10) || null
})

const expiryLabel = computed(() => {
  if (selectedLicenseDays.value === null) return 'Illimitée (aucune expiration)'
  if (!licenseExpiresAt.value) return "Calculée à l'enregistrement"
  const dateFr = new Date(licenseExpiresAt.value).toLocaleDateString('fr-FR')
  if (licenseExpired.value) return `Expirée le ${dateFr}`
  const days = licenseDaysRemaining.value
  return days !== null ? `${dateFr} (${days} jour(s) restant(s))` : dateFr
})

const licenseAlertInfo = computed(() => {
  if (form.license_days === null || !licenseExpiresAt.value) return null
  const dateFr = new Date(licenseExpiresAt.value).toLocaleDateString('fr-FR')
  if (licenseExpired.value) {
    return {
      is_expired: true,
      critical: true,
      message: `La licence a expiré le ${dateFr}. Le système est verrouillé. Veuillez contacter l'équipe d'application pour l'activer de nouveau.`,
    }
  }
  const days = licenseDaysRemaining.value
  if (days === null || days > 15) return null
  return {
    is_expired: false,
    critical: days <= 7,
    message: `La licence sera terminée le ${dateFr} (dans ${days} jour(s)). Veuillez contacter l'équipe d'application pour l'activer de nouveau.`,
  }
})

function syncLicenseMode(days) {
  const d = days === null || days === undefined ? null : Number(days)
  if (d === null) {
    licenseMode.value = 'unlimited'
  } else if ([7, 180, 365].includes(d)) {
    licenseMode.value = String(d)
  } else {
    licenseMode.value = 'custom'
    customLicenseDays.value = d
  }
}

function useDetectedMac(mac) {
  if (!mac) return
  form.mac_address = mac
  $q.notify({ type: 'info', message: `Adresse MAC « ${mac} » renseignée.` })
}

async function refreshAll() {
  const tasks = [load(), loadTerrainSettings(), loadSoundInfo()]
  if (isSuperAdminQuestions.value) tasks.push(loadQuestions())
  await Promise.all(tasks)
  $q.notify({ type: 'info', message: 'Paramètres rechargés avec succès.' })
}

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/super-admin/license')
    form.mac_address = data?.data?.mac_address ?? ''
    form.notes = data?.data?.notes ?? ''
    form.is_activated = !!data?.data?.is_activated
    form.license_days = data?.data?.license_days ?? null
    syncLicenseMode(form.license_days)
    licenseExpired.value = !!data?.data?.is_expired
    licenseExpiresAt.value = data?.data?.expires_at ?? ''
    licenseDaysRemaining.value = data?.data?.days_remaining ?? null
    activated.value = form.is_activated && !licenseExpired.value
    currentSerial.value = data?.data?.serial ?? ''
    serialValid.value = !!data?.data?.serial_valid
    machineMacMatches.value = !!data?.data?.machine_mac_matches
    detectedMachineMacs.value = data?.data?.detected_machine_macs ?? []
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Chargement de la licence impossible.' })
  } finally {
    loading.value = false
  }
}

async function generateSerial() {
  generatingSerial.value = true
  try {
    const { data } = await http.post('/super-admin/license/generate-serial', {
      mac_address: form.mac_address,
    })
    generatedSerial.value = data?.serial ?? ''
    $q.notify({ type: 'positive', icon: 'check_circle', message: 'Sérial calculé avec succès.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Génération du sérial impossible.' })
  } finally {
    generatingSerial.value = false
  }
}

function copySerial() {
  if (!generatedSerial.value) return
  navigator.clipboard?.writeText(generatedSerial.value).then(() => {
    $q.notify({ type: 'positive', icon: 'check_circle', message: 'Sérial copié dans le presse-papier.' })
  })
}

function copyCurrentSerial() {
  if (!currentSerial.value) return
  navigator.clipboard?.writeText(currentSerial.value).then(() => {
    $q.notify({ type: 'positive', icon: 'check_circle', message: 'Sérial actif copié.' })
  })
}

async function loadTerrainSettings() {
  loadingTerrain.value = true
  try {
    const { data } = await http.get('/super-admin/app-settings/terrain')
    terrainReverificationRequired.value = data?.reverification_fiche_terrain !== false
    autoRoutingEnabled.value = data?.auto_routing_enabled === true
    notificationSoundsEnabled.value = data?.notification_sounds_enabled !== false
    reminderIntervalMinutes.value = data?.reminder_interval_minutes ?? 5
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Impossible de charger le paramètre terrain.' })
  } finally {
    loadingTerrain.value = false
  }
}

async function saveTerrainSettings(val) {
  savingTerrain.value = true
  try {
    const { data } = await http.put('/super-admin/app-settings/terrain', {
      reverification_fiche_terrain: !!terrainReverificationRequired.value,
      auto_routing_enabled: !!autoRoutingEnabled.value,
      notification_sounds_enabled: !!notificationSoundsEnabled.value,
      reminder_interval_minutes: reminderIntervalMinutes.value,
    })
    terrainReverificationRequired.value = data?.reverification_fiche_terrain !== false
    autoRoutingEnabled.value = data?.auto_routing_enabled === true
    notificationSoundsEnabled.value = data?.notification_sounds_enabled !== false
    reminderIntervalMinutes.value = data?.reminder_interval_minutes ?? 5

    if (typeof val === 'object' && val?.routing !== undefined) {
      $q.notify({
        type: 'positive',
        icon: 'check_circle',
        message: val.routing
          ? 'Routage automatique des demandes activé.'
          : 'Affectation manuelle activée (routage auto désactivé).',
      })
    } else if (typeof val === 'object' && val?.sound !== undefined) {
      $q.notify({
        type: 'positive',
        icon: 'check_circle',
        message: val.sound
          ? 'Sons de notification activés.'
          : 'Sons de notification désactivés.',
      })
    } else if (typeof val === 'object' && val?.reminder !== undefined) {
      $q.notify({
        type: 'positive',
        icon: 'check_circle',
        message: `Intervalle de rappels défini à ${reminderIntervalMinutes.value} minutes.`,
      })
    } else {
      $q.notify({
        type: 'positive',
        icon: 'check_circle',
        message: val
          ? 'Re-vérification véhicule/chrono activée pour toutes les demandes.'
          : 'Mode kilométrage seul activé pour toutes les demandes.',
      })
    }
  } catch (error) {
    if (typeof val === 'object' && val?.routing !== undefined) {
      autoRoutingEnabled.value = !val.routing
    } else if (typeof val === 'object' && val?.sound !== undefined) {
      notificationSoundsEnabled.value = !val.sound
    } else if (typeof val === 'object' && val?.reminder !== undefined) {
      // restore
    } else {
      terrainReverificationRequired.value = !val
    }
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Enregistrement impossible.' })
  } finally {
    savingTerrain.value = false
  }
}

async function save(opts = {}) {
  saving.value = true
  try {
    const licenseDays = selectedLicenseDays.value
    const payload = {
      mac_address: form.mac_address,
      notes: form.notes || null,
      is_activated: opts.renew ? true : !!form.is_activated,
      license_days: licenseDays,
    }
    if (opts.renew) payload.renew = true
    await http.put('/super-admin/license', payload)
    $q.notify({
      type: 'positive',
      icon: 'check_circle',
      message: opts.renew ? 'Licence renouvelée avec succès.' : 'Licence MAC enregistrée avec succès.',
    })
    await load()
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Enregistrement impossible.' })
  } finally {
    saving.value = false
  }
}

async function renewLicense() {
  await save({ renew: true })
}

async function loadSoundInfo() {
  try {
    const { data } = await http.get('/super-admin/notification-sound')
    soundInfo.value = data
  } catch {
    // silent
  }
}

async function loadQuestions() {
  if (!isSuperAdminQuestions.value) return
  loadingQuestions.value = true
  try {
    const { data } = await http.get('/super-admin/questions')
    questions.value = (Array.isArray(data) ? data : []).map((q) => ({
      ...q,
      type: q?.type === 'nok' ? 'nok' : 'refus',
    }))
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Chargement des questions impossible.' })
  } finally {
    loadingQuestions.value = false
  }
}

async function saveQuestionType(question) {
  if (!question?.id || !isSuperAdminQuestions.value) return
  savingQuestionId.value = question.id
  try {
    const payload = { type: question.type === 'nok' ? 'nok' : 'refus' }
    const { data } = await http.put(`/super-admin/questions/${question.id}`, payload)
    const updated = data && typeof data === 'object' ? data : payload
    questions.value = questions.value.map((q) =>
      q.id === question.id ? { ...q, ...updated, type: updated.type === 'nok' ? 'nok' : 'refus' } : q,
    )
    $q.notify({ type: 'positive', message: 'Type de question mis a jour.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Mise a jour impossible.' })
  } finally {
    savingQuestionId.value = null
  }
}

watch(
  () => activeTab.value,
  (tab) => {
    if (tab === 'questions' && isSuperAdminQuestions.value && !questions.value.length && !loadingQuestions.value) {
      loadQuestions().catch(() => {})
    }
  },
)

watch(
  () => isSuperAdminQuestions.value,
  (ok) => {
    if (ok && activeTab.value === 'questions' && !questions.value.length && !loadingQuestions.value) {
      loadQuestions().catch(() => {})
    }
  },
)

async function uploadSound() {
  if (!soundFile.value) return
  uploadingSound.value = true
  try {
    const payload = new FormData()
    payload.append('file', soundFile.value)
    const { data } = await http.post('/super-admin/notification-sound', payload, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    soundInfo.value = data
    soundFile.value = null
    $q.notify({ type: 'positive', icon: 'check_circle', message: 'Son de notification mis à jour avec succès.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Téléversement impossible.' })
  } finally {
    uploadingSound.value = false
  }
}

function previewSound() {
  if (!soundInfo.value.url) return
  const audio = new Audio(soundInfo.value.url)
  audio.volume = 0.8
  audio.play().catch(() => {
    $q.notify({ type: 'warning', message: 'Impossible de lire le fichier sonore.' })
  })
}

function formatFileSize(bytes) {
  if (!bytes) return '0 o'
  if (bytes < 1024) return bytes + ' o'
  if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' Ko'
  return (bytes / 1048576).toFixed(1) + ' Mo'
}

onMounted(() => {
  load().catch(() => {})
  loadTerrainSettings().catch(() => {})
  loadSoundInfo().catch(() => {})
  if (isSuperAdminQuestions.value) {
    loadQuestions().catch(() => {})
  }
})
</script>

<style scoped>
.license-admin-page {
  max-width: 1360px;
  margin: 0 auto;
}

/* Hero Card */
.license-hero-card {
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

.license-hero-title {
  font-size: 1.75rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
}

.license-hero-sub {
  font-size: 0.92rem;
  max-width: 720px;
  line-height: 1.45;
}

.hero-save-btn {
  border-radius: 10px;
  min-height: 44px;
  box-shadow: 0 4px 14px rgba(25, 118, 210, 0.35);
  transition: all 0.2s ease;
}

.hero-save-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(25, 118, 210, 0.45);
}

/* KPI Cards */
.kpi-card {
  border-radius: 14px;
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  background: #ffffff;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.body--dark .kpi-card {
  background: rgba(30, 41, 59, 0.7);
  border-color: rgba(255, 255, 255, 0.08);
}

.kpi-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
}

.kpi-icon-wrap {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Tabs Bar */
.license-tabs-wrapper {
  background: var(--bg-secondary, #f8fafc);
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  border-radius: 12px;
  padding: 4px;
}

.body--dark .license-tabs-wrapper {
  background: rgba(30, 41, 59, 0.6);
  border-color: rgba(255, 255, 255, 0.08);
}

.license-tab {
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.92rem;
  min-height: 42px;
  transition: all 0.2s ease;
}

/* Generic Config Cards */
.config-card {
  border-radius: 14px;
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  background: #ffffff;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
  overflow: hidden;
}

.body--dark .config-card {
  background: rgba(30, 41, 59, 0.7);
  border-color: rgba(255, 255, 255, 0.08);
}

.config-card-header {
  padding: 14px 18px;
  background: rgba(0, 0, 0, 0.015);
}

.body--dark .config-card-header {
  background: rgba(255, 255, 255, 0.02);
}

.header-icon-wrap {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* MAC Banner */
.mac-banner {
  border-radius: 12px;
  transition: all 0.2s ease;
}

.mac-banner--match {
  background: #ecfdf5;
  border: 1px solid #a7f3d0;
  color: #065f46;
}

.body--dark .mac-banner--match {
  background: rgba(6, 95, 70, 0.2);
  border-color: rgba(16, 185, 129, 0.3);
  color: #6ee7b7;
}

.mac-banner--mismatch {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}

.body--dark .mac-banner--mismatch {
  background: rgba(153, 27, 27, 0.2);
  border-color: rgba(239, 68, 68, 0.3);
  color: #fca5a5;
}

.mac-banner-icon-wrap {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.mac-banner--match .mac-banner-icon-wrap {
  background: #d1fae5;
  color: #059669;
}

.mac-banner--mismatch .mac-banner-icon-wrap {
  background: #fee2e2;
  color: #dc2626;
}

/* Current serial box */
.current-serial-box {
  background: #f8fafc;
  border: 1px dashed #cbd5e1;
  border-radius: 8px;
}

.body--dark .current-serial-box {
  background: #1e293b;
  border-color: rgba(255, 255, 255, 0.15);
}

/* Control box */
.control-box {
  padding: 16px;
  border-radius: 10px;
  border: 1px solid rgba(0, 0, 0, 0.08);
  background: #f8fafc;
  transition: all 0.2s ease;
}

.body--dark .control-box {
  background: rgba(15, 23, 42, 0.5);
  border-color: rgba(255, 255, 255, 0.08);
}

.control-icon-circle {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Audio box */
.audio-player-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
}

.body--dark .audio-player-box {
  background: #1e293b;
  border-color: rgba(255, 255, 255, 0.1);
}

.audio-icon-wrap {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}
</style>
