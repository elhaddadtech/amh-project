<template>
  <q-page class="centre-config-page q-pa-md q-pa-lg-lg">
    <!-- Hero Header -->
    <div class="centre-hero-card q-mb-lg">
      <div class="row items-center justify-between q-col-gutter-md">
        <div class="col-12 col-md-8">
          <div class="row items-center q-gutter-x-sm q-mb-xs">
            <q-badge color="primary" text-color="white" class="text-weight-bold q-px-sm q-py-xs text-uppercase" style="border-radius: 6px; letter-spacing: 0.5px;">
              <q-icon name="admin_panel_settings" size="14px" class="q-mr-xs" />
              Super Administration
            </q-badge>
            <q-badge outline color="primary" class="q-px-sm q-py-xs" style="border-radius: 6px;">
              <q-icon name="verified" size="14px" class="q-mr-xs text-positive" />
              Centre Agréé Tanger
            </q-badge>
          </div>
          <h1 class="centre-hero-title q-my-none">Configuration du Centre</h1>
          <p class="centre-hero-sub text-grey-6 q-my-xs">
            Paramétrez l'identité légale de l'établissement, les agréments officiels, les logos de certification et les références documentaires réglementaires.
          </p>
          <div class="row items-center q-gutter-x-md q-mt-sm flex-wrap text-caption text-grey-5">
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="apartment" size="15px" color="primary" />
              <strong class="text-white">{{ form.centre_nom || 'AMH CONTRÔLE' }}</strong>
            </div>
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="pin" size="15px" color="primary" />
              <span>Agrément : <strong class="text-white">{{ form.agrement_numero || '—' }}</strong></span>
            </div>
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="location_on" size="15px" color="primary" />
              <span>Ville : <strong class="text-white">{{ form.ville || 'TANGER' }}</strong></span>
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
            :loading="loading || loadingAssets"
            @click="refreshAll"
          >
            <q-tooltip>Recharger les données depuis le serveur</q-tooltip>
          </q-btn>
          <q-btn
            unelevated
            color="primary"
            icon="save"
            label="Enregistrer tout"
            class="q-px-lg text-weight-bold hero-save-btn"
            :loading="saving"
            @click="save"
          >
            <q-tooltip>Sauvegarder l'ensemble de la configuration légale et documentaire</q-tooltip>
          </q-btn>
        </div>
      </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="config-tabs-wrapper q-mb-md">
      <q-tabs
        v-model="activeTab"
        dense
        no-caps
        align="left"
        active-color="primary"
        indicator-color="primary"
        class="config-nav-tabs"
      >
        <q-tab name="centre" icon="business" label="Centre & Agrément" class="config-tab" />
        <q-tab name="assets" icon="photo_library" label="Logos & Identité visuelle" class="config-tab">
          <q-badge v-if="visibleAssets.length" color="primary" floating rounded>{{ visibleAssets.length }}</q-badge>
        </q-tab>
        <q-tab name="semac" icon="workspace_premium" label="Accréditation SEMAC" class="config-tab">
          <q-badge :color="form.rapport_verification_semac_enabled ? 'positive' : 'grey-7'" floating rounded>
            {{ form.rapport_verification_semac_enabled ? 'Actif' : 'Inactif' }}
          </q-badge>
        </q-tab>
        <q-tab name="documents" icon="article" label="Références Réglementaires" class="config-tab">
          <q-badge color="grey-8" floating rounded>{{ documentFields.length }}</q-badge>
        </q-tab>
      </q-tabs>
    </div>

    <!-- Tab Panels -->
    <q-tab-panels v-model="activeTab" animated keep-alive class="bg-transparent config-panels">
      <!-- ========================================== -->
      <!-- ONGLET 1 : CENTRE & AGRÉMENT              -->
      <!-- ========================================== -->
      <q-tab-panel name="centre" class="q-pa-none">
<<<<<<< HEAD
        <div class="column q-gutter-y-md">
=======
        <div class="column q-gutter-md">
>>>>>>> 0cb62c2d1f91ebf604b72486a8dfe0f61a39391d
          <!-- Section 1 : Établissement & Agrément officiel -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-blue-1 text-primary">
                  <q-icon name="account_balance" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Établissement & Agrément Ministériel</div>
                  <div class="text-caption text-grey-6">Identification officielle délivrée par le Ministère compétent</div>
                </div>
              </div>
              <q-badge color="blue-1" text-color="primary" class="text-weight-medium">Obligatoire sur certificats</q-badge>
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md">
              <q-skeleton v-if="loading" type="rect" height="130px" />
              <div v-else class="row q-col-gutter-md">
                <div class="col-12 col-md-4">
                  <q-input v-model="form.centre_nom" label="Nom officiel du centre *" outlined dense>
                    <template #prepend><q-icon name="apartment" color="primary" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-md-4">
                  <q-input v-model="form.ville" label="Ville d'implantation *" outlined dense>
                    <template #prepend><q-icon name="location_city" color="primary" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-md-4">
                  <q-input v-model="form.marque_identification" label="Marque d'identification (poinçon) *" outlined dense>
                    <template #prepend><q-icon name="fingerprint" color="primary" size="20px" /></template>
                    <template #hint>Ex. A.M.H.C</template>
                  </q-input>
                </div>
                <div class="col-12 col-md-6">
                  <q-input v-model="form.agrement_numero" label="Numéro d'agrément ministériel *" outlined dense>
                    <template #prepend><q-icon name="verified" color="primary" size="20px" /></template>
                    <template #hint>Ex. M.01.36.34.22</template>
                  </q-input>
                </div>
                <div class="col-12 col-md-6">
                  <q-input v-model="form.agrement_date" label="Date d'agrément officielle affichée *" outlined dense>
                    <template #prepend><q-icon name="event" color="primary" size="20px" /></template>
                    <template #hint>Ex. 24/11/2025</template>
                  </q-input>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Section 2 : Coordonnées & Localisation -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-green-1 text-positive">
                  <q-icon name="contact_phone" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Coordonnées & Siège d'Exploitation</div>
                  <div class="text-caption text-grey-6">Adresse physique et canaux de communication avec les clients</div>
                </div>
              </div>
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md">
              <q-skeleton v-if="loading" type="rect" height="110px" />
              <div v-else class="row q-col-gutter-md">
                <div class="col-12 col-md-6">
                  <q-input v-model="form.adresse" label="Adresse complète du centre *" outlined dense>
                    <template #prepend><q-icon name="place" color="positive" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-md-3">
                  <q-input v-model="form.telephone" label="Téléphone principal *" outlined dense>
                    <template #prepend><q-icon name="call" color="positive" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-md-3">
                  <q-input v-model="form.email" label="E-mail de contact *" outlined dense>
                    <template #prepend><q-icon name="mail" color="positive" size="20px" /></template>
                  </q-input>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Section 3 : Données fiscales et légales -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-purple-1 text-purple">
                  <q-icon name="receipt_long" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Identifiants Juridiques & Fiscaux</div>
                  <div class="text-caption text-grey-6">Mentions légales obligatoires figurant au bas des documents officiels</div>
                </div>
              </div>
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md">
              <q-skeleton v-if="loading" type="rect" height="120px" />
              <div v-else class="row q-col-gutter-md">
                <div class="col-12 col-sm-6 col-md-4">
                  <q-input v-model="form.ice" label="ICE (Identifiant Commun de l'Entreprise)" outlined dense>
                    <template #prepend><q-icon name="badge" color="purple" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                  <q-input v-model="form.rc" label="RC (Registre de Commerce)" outlined dense>
                    <template #prepend><q-icon name="gavel" color="purple" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                  <q-input v-model="form.patente" label="N° de Patente" outlined dense>
                    <template #prepend><q-icon name="confirmation_number" color="purple" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-6 col-md-6">
                  <q-input v-model="form.if_fiscal" label="IF (Identifiant Fiscal)" outlined dense>
                    <template #prepend><q-icon name="numbers" color="purple" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-6 col-md-6">
                  <q-input v-model="form.cnss" label="N° Affiliation CNSS" outlined dense>
                    <template #prepend><q-icon name="shield" color="purple" size="20px" /></template>
                  </q-input>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Action bar footer -->
          <div class="row justify-end q-mt-sm">
            <q-btn
              unelevated
              color="primary"
              icon="save"
              label="Enregistrer les informations du centre"
              size="md"
              class="q-px-lg text-weight-bold"
              style="border-radius: 8px; min-height: 42px;"
              :loading="saving"
              @click="save"
            />
          </div>
        </div>
      </q-tab-panel>

      <!-- ========================================== -->
      <!-- ONGLET 2 : LOGOS & IDENTITÉ VISUELLE       -->
      <!-- ========================================== -->
      <q-tab-panel name="assets" class="q-pa-none">
<<<<<<< HEAD
        <div class="column q-gutter-y-md">
=======
        <div class="column q-gutter-md">
>>>>>>> 0cb62c2d1f91ebf604b72486a8dfe0f61a39391d
          <q-banner rounded class="bg-blue-1 text-primary text-caption q-pa-sm">
            <template #avatar><q-icon name="info" color="primary" size="20px" /></template>
            Les logos téléchargés sont automatiquement convertis et injectés dans l'interface, les documents d'impression et les rapports PDF.
          </q-banner>

          <q-skeleton v-if="loadingAssets" type="rect" height="300px" />
          <div v-else class="row q-col-gutter-md">
            <div v-for="asset in visibleAssets" :key="asset.asset_key" class="col-12 col-lg-6">
              <q-card flat bordered class="asset-card full-height column">
                <!-- Asset Card Header -->
                <div class="asset-card-top q-pa-md row items-center justify-between no-wrap">
                  <div class="row items-center q-gutter-x-sm no-wrap ellipsis">
                    <q-avatar size="34px" color="primary" text-color="white" icon="image" />
                    <div class="ellipsis">
                      <div class="text-subtitle2 text-weight-bold ellipsis">{{ asset.title || asset.asset_key }}</div>
                      <div class="text-caption text-grey-6 ellipsis">{{ asset.asset_key }}</div>
                    </div>
                  </div>
                  <q-badge
                    :color="asset.has_custom_file ? 'positive' : 'grey-7'"
                    text-color="white"
                    class="q-px-sm q-py-xs text-weight-medium"
                    style="border-radius: 6px;"
                  >
                    <q-icon :name="asset.has_custom_file ? 'check_circle' : 'tune'" size="13px" class="q-mr-xs" />
                    {{ asset.has_custom_file ? 'Personnalisé' : 'Par défaut' }}
                  </q-badge>
                </div>

                <q-separator />

                <!-- Asset Card Body -->
<<<<<<< HEAD
                <div class="q-pa-md column q-gutter-y-sm col">
=======
                <div class="q-pa-md column q-gutter-sm col">
>>>>>>> 0cb62c2d1f91ebf604b72486a8dfe0f61a39391d
                  <!-- Visual Preview Box -->
                  <div class="asset-preview-container" @click="openViewer(assetPreviewUrl(asset), asset.title)">
                    <img :src="assetPreviewUrl(asset)" :alt="asset.title || asset.asset_key" class="asset-img" />
                    <div class="asset-preview-overlay">
                      <q-icon name="zoom_in" size="28px" color="white" />
                      <span class="text-caption text-white q-mt-xs">Agrandir</span>
                    </div>
                  </div>

                  <div class="text-caption text-grey-6 q-mb-xs">
                    <q-icon name="visibility" size="14px" class="q-mr-xs" />
                    <strong>Emplacement :</strong> {{ asset.display_context || 'Interface et documents' }}
                  </div>

                  <div class="row q-col-gutter-sm">
                    <div class="col-12">
                      <q-input v-model="asset.title" label="Nom descriptif" outlined dense />
                    </div>
                    <div class="col-12">
                      <q-input v-model="asset.description" label="Notes / Description" type="textarea" autogrow :rows="2" outlined dense />
                    </div>
                  </div>

                  <!-- File Picker Zone -->
                  <div class="file-drop-zone q-mt-xs">
                    <q-file
                      v-model="assetFiles[asset.asset_key]"
                      label="Choisir un nouveau logo (PNG, JPG, SVG, WebP)"
                      accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml"
                      outlined
                      dense
                      clearable
                      class="full-width"
                    >
                      <template #prepend>
                        <q-icon name="cloud_upload" color="primary" />
                      </template>
                    </q-file>
                  </div>
                </div>

                <q-separator />

                <!-- Actions Footer -->
                <div class="q-pa-sm bg-grey-1 row items-center justify-between">
                  <div class="text-caption text-grey-6 ellipsis q-pl-xs" style="max-width: 50%;">
                    <span v-if="asset.original_filename" class="ellipsis">
                      <q-icon name="attach_file" size="13px" />
                      {{ asset.original_filename }}
                    </span>
                  </div>
                  <div class="row items-center q-gutter-xs">
                    <q-btn
                      flat
                      dense
                      color="grey-8"
                      icon="download"
                      label="Backup"
                      no-caps
                      class="q-px-sm"
                      :loading="downloadingAssetKey === asset.asset_key"
                      @click="downloadAsset(asset)"
                    >
                      <q-tooltip>Télécharger le fichier image original</q-tooltip>
                    </q-btn>
                    <q-btn
                      unelevated
                      color="primary"
                      icon="save"
                      label="Enregistrer"
                      no-caps
                      class="q-px-md text-weight-bold"
                      style="border-radius: 6px;"
                      :loading="savingAssetKey === asset.asset_key"
                      @click="saveAsset(asset)"
                    >
                      <q-tooltip>Valider le nouveau fichier ou les métadonnées</q-tooltip>
                    </q-btn>
                  </div>
                </div>
              </q-card>
            </div>
          </div>
        </div>
      </q-tab-panel>

      <!-- ========================================== -->
      <!-- ONGLET 3 : ACCRÉDITATION SEMAC             -->
      <!-- ========================================== -->
      <q-tab-panel name="semac" class="q-pa-none">
        <div class="row q-col-gutter-md">
          <!-- Colonne Gauche : Paramètres & Upload -->
<<<<<<< HEAD
          <div class="col-12 col-lg-7 column q-gutter-y-md">
=======
          <div class="col-12 col-lg-7 column q-gutter-md">
>>>>>>> 0cb62c2d1f91ebf604b72486a8dfe0f61a39391d
            <q-card flat bordered class="config-card">
              <q-card-section class="config-card-header row items-center justify-between">
                <div class="row items-center q-gutter-x-sm">
                  <div class="header-icon-wrap bg-green-1 text-positive">
                    <q-icon name="verified_user" size="20px" />
                  </div>
                  <div>
                    <div class="text-subtitle1 text-weight-bold">Paramètres SEMAC (Rapport EN-VER-01)</div>
                    <div class="text-caption text-grey-6">Affichage réglementaire de l'organisme marocain d'accréditation</div>
                  </div>
                </div>
                <q-toggle
                  v-model="form.rapport_verification_semac_enabled"
                  color="positive"
                  dense
                  label="Activé"
                  left-label
                  class="text-weight-bold"
                />
              </q-card-section>
              <q-separator />

<<<<<<< HEAD
              <q-card-section class="q-pa-md column q-gutter-y-md">
=======
              <q-card-section class="q-pa-md column q-gutter-md">
>>>>>>> 0cb62c2d1f91ebf604b72486a8dfe0f61a39391d
                <q-banner
                  rounded
                  dense
                  :class="form.rapport_verification_semac_enabled ? 'bg-green-1 text-positive' : 'bg-grey-2 text-grey-8'"
                  class="text-caption"
                >
                  <template #avatar>
                    <q-icon :name="form.rapport_verification_semac_enabled ? 'check_circle' : 'do_not_disturb_on'" size="18px" />
                  </template>
                  {{ form.rapport_verification_semac_enabled
                    ? 'Le bloc SEMAC (logo + référence accréditation) sera imprimé sur tous les rapports de vérification (VAI / VP).'
                    : 'Le bloc SEMAC est désactivé. Les rapports de vérification seront édités sans logo ni référence SEMAC.' }}
                </q-banner>

                <div class="row q-col-gutter-md">
                  <div class="col-12 col-md-8">
                    <q-input
                      v-model="form.rapport_verification_semac_text"
                      label="Référence et norme d'accréditation affichées *"
                      outlined
                      dense
                      type="textarea"
                      autogrow
                      :rows="2"
                      :placeholder="DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT"
                      :disable="!form.rapport_verification_semac_enabled"
                    >
                      <template #hint>Ligne 1 : N° agrément SEMAC · Ligne 2 : Norme ISO (ex. NM ISO/CEI 17020)</template>
                    </q-input>
                  </div>
                  <div class="col-12 col-md-4">
                    <div class="text-caption text-grey-6 q-mb-xs">Couleur du texte :</div>
                    <div class="row items-center q-gutter-x-sm">
                      <input
                        type="color"
                        v-model="form.rapport_verification_semac_text_color"
                        :disabled="!form.rapport_verification_semac_enabled"
                        class="color-picker-native"
                      />
                      <q-input
                        v-model="form.rapport_verification_semac_text_color"
                        outlined
                        dense
                        style="max-width: 110px;"
                        :disable="!form.rapport_verification_semac_enabled"
                      />
                    </div>
                  </div>
                </div>

                <q-separator class="q-my-sm" />

                <!-- Logo SEMAC Upload -->
                <div>
                  <div class="text-subtitle2 text-weight-bold q-mb-xs">Logo officiel SEMAC</div>
                  <div class="text-caption text-grey-6 q-mb-sm">Format recommandé : PNG fond transparent (hauteur ~120px)</div>

                  <div class="row q-col-gutter-sm items-center">
                    <div class="col-12 col-sm-8">
                      <q-file
                        v-model="assetFiles[CENTRE_ASSET_KEYS.semacLogo]"
                        label="Remplacer le logo SEMAC (PNG, JPG, SVG)"
                        accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml"
                        outlined
                        dense
                        clearable
                        :disable="!form.rapport_verification_semac_enabled"
                      >
                        <template #prepend><q-icon name="image" color="positive" /></template>
                      </q-file>
                    </div>
                    <div class="col-12 col-sm-4 row items-center justify-end q-gutter-xs">
                      <q-btn
                        flat
                        dense
                        color="grey-8"
                        icon="download"
                        label="Backup"
                        no-caps
                        class="q-px-sm"
                        :loading="downloadingAssetKey === CENTRE_ASSET_KEYS.semacLogo"
                        :disable="!semacLogoAsset"
                        @click="downloadAsset(semacLogoAsset)"
                      />
                      <q-btn
                        unelevated
                        color="positive"
                        icon="save"
                        label="Sauvegarder"
                        no-caps
                        class="q-px-sm text-weight-bold"
                        style="border-radius: 6px;"
                        :loading="savingAssetKey === CENTRE_ASSET_KEYS.semacLogo"
                        :disable="!form.rapport_verification_semac_enabled"
                        @click="saveSemacLogo"
                      />
                    </div>
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>

          <!-- Colonne Droite : Prévisualisation en Direct (Live Mockup) -->
          <div class="col-12 col-lg-5">
            <q-card flat bordered class="config-card full-height">
              <q-card-section class="config-card-header row items-center justify-between">
                <div class="row items-center q-gutter-x-sm">
                  <div class="header-icon-wrap bg-purple-1 text-purple">
                    <q-icon name="preview" size="20px" />
                  </div>
                  <div>
                    <div class="text-subtitle1 text-weight-bold">Aperçu en Direct sur le Rapport</div>
                    <div class="text-caption text-grey-6">Rendu instantané tel qu'il apparaîtra sur les impressions</div>
                  </div>
                </div>
              </q-card-section>
              <q-separator />

              <q-card-section class="q-pa-md flex flex-center">
                <div class="semac-report-mockup" :class="{ 'semac-report-mockup--disabled': !form.rapport_verification_semac_enabled }">
                  <div class="mockup-header-title text-center text-weight-bold text-caption text-grey-8 q-mb-sm">
                    RÉPUBLIQUE DU MAROC · RAPPORT D'INSPECTION MÉDH
                  </div>
                  <div class="mockup-header-divider q-mb-md"></div>

                  <!-- Simulated SEMAC block -->
                  <div v-if="form.rapport_verification_semac_enabled" class="mockup-semac-block row items-center justify-center q-gutter-x-md q-py-sm q-px-md">
                    <div class="mockup-semac-logo-wrap">
                      <img v-if="semacLogoAsset" :src="assetPreviewUrl(semacLogoAsset)" alt="Logo SEMAC" class="mockup-semac-img" />
                      <div v-else class="text-caption text-grey-5">Logo SEMAC</div>
                    </div>
                    <div
                      class="mockup-semac-text text-weight-bold text-center"
                      :style="{ color: form.rapport_verification_semac_text_color || '#00843D' }"
                    >
                      <div v-for="(line, idx) in semacLines" :key="idx" class="mockup-semac-line">
                        {{ line }}
                      </div>
                    </div>
                  </div>
                  <div v-else class="text-center text-grey-5 q-pa-lg">
                    <q-icon name="visibility_off" size="36px" color="grey-4" class="q-mb-xs" />
                    <div>Bloc SEMAC masqué sur le rapport</div>
                  </div>

                  <div class="mockup-body-lines q-mt-md">
                    <div class="mockup-line-placeholder full-width"></div>
                    <div class="mockup-line-placeholder" style="width: 80%;"></div>
                    <div class="mockup-line-placeholder" style="width: 65%;"></div>
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>
        </div>
      </q-tab-panel>

      <!-- ========================================== -->
      <!-- ONGLET 4 : RÉFÉRENCES RÉGLEMENTAIRES       -->
      <!-- ========================================== -->
      <q-tab-panel name="documents" class="q-pa-none">
<<<<<<< HEAD
        <div class="column q-gutter-y-md">
=======
        <div class="column q-gutter-md">
>>>>>>> 0cb62c2d1f91ebf604b72486a8dfe0f61a39391d
          <q-banner rounded class="bg-blue-1 text-primary text-caption q-pa-sm">
            <template #avatar><q-icon name="menu_book" color="primary" size="20px" /></template>
            Ces références et numéros de version sont légalement exigés par la norme NM ISO/CEI 17020 et figurent dans l'en-tête de chaque document d'intervention.
          </q-banner>

          <div class="row q-col-gutter-md">
            <div v-for="doc in documentFields" :key="doc.reference" class="col-12 col-md-6">
              <q-card flat bordered class="doc-card">
                <div class="q-pa-sm doc-card-header row items-center justify-between no-wrap">
                  <div class="row items-center q-gutter-x-sm no-wrap ellipsis">
                    <q-icon :name="getDocumentIcon(doc.label)" size="20px" :color="getDocumentColor(doc.label)" />
                    <span class="text-subtitle2 text-weight-bold ellipsis">{{ doc.label }}</span>
                  </div>
                  <q-badge color="grey-3" text-color="grey-9" class="text-weight-bold" style="border-radius: 4px;">
                    {{ form[doc.reference] || '—' }} (v{{ form[doc.version] || '—' }})
                  </q-badge>
                </div>
                <q-separator />
<<<<<<< HEAD
                <q-card-section class="q-pa-md">
                  <div class="row q-col-gutter-sm items-center">
                    <div class="col-12 col-sm-7">
=======
                <div class="q-pa-md column q-gutter-sm">
                  <div class="row q-col-gutter-sm">
                    <div class="col-7">
>>>>>>> 0cb62c2d1f91ebf604b72486a8dfe0f61a39391d
                      <q-input v-model="form[doc.reference]" label="Référence officielle *" outlined dense>
                        <template #prepend><q-icon name="pin" size="18px" color="primary" /></template>
                      </q-input>
                    </div>
<<<<<<< HEAD
                    <div class="col-12 col-sm-5">
=======
                    <div class="col-5">
>>>>>>> 0cb62c2d1f91ebf604b72486a8dfe0f61a39391d
                      <q-input v-model="form[doc.version]" label="Version *" outlined dense>
                        <template #prepend><q-icon name="tag" size="18px" color="primary" /></template>
                      </q-input>
                    </div>
<<<<<<< HEAD
                    <div v-if="doc.title" class="col-12 q-mt-xs">
                      <q-input v-model="form[doc.title]" label="Titre officiel affiché sur l'en-tête" outlined dense>
                        <template #prepend><q-icon name="title" size="18px" color="primary" /></template>
                      </q-input>
                    </div>
                  </div>
                </q-card-section>
=======
                  </div>
                  <div v-if="doc.title" class="q-mt-xs">
                    <q-input v-model="form[doc.title]" label="Titre officiel affiché sur l'en-tête" outlined dense>
                      <template #prepend><q-icon name="title" size="18px" color="primary" /></template>
                    </q-input>
                  </div>
                </div>
>>>>>>> 0cb62c2d1f91ebf604b72486a8dfe0f61a39391d
              </q-card>
            </div>
          </div>

          <div class="row justify-end q-mt-md">
            <q-btn
              unelevated
              color="primary"
              icon="save"
              label="Enregistrer les références documentaires"
              size="md"
              class="q-px-lg text-weight-bold"
              style="border-radius: 8px; min-height: 42px;"
              :loading="saving"
              @click="save"
            />
          </div>
        </div>
      </q-tab-panel>
    </q-tab-panels>

    <!-- Modal d'agrandissement d'image -->
    <PhotoFullscreenViewer v-model="viewerOpen" :src="viewerUrl" :title="viewerTitle" />
  </q-page>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import http, { getApiErrorMessage } from '../api/http'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../utils/centreAssets'
import {
  DEFAULT_RAPPORT_VERIFICATION_SEMAC_COLOR,
  DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT,
  normalizeRapportVerificationSemacColor,
  normalizeRapportVerificationSemacText,
} from '../utils/rapportSemacText'
import PhotoFullscreenViewer from '../components/ui/PhotoFullscreenViewer.vue'

const $q = useQuasar()
const activeTab = ref('centre')
const loading = ref(false)
const saving = ref(false)
const loadingAssets = ref(false)
const savingAssetKey = ref('')
const downloadingAssetKey = ref('')
const assets = ref([])
const assetFiles = reactive({})

const viewerOpen = ref(false)
const viewerUrl = ref('')
const viewerTitle = ref('')

function openViewer(url, title) {
  if (!url) return
  viewerUrl.value = url
  viewerTitle.value = title || 'Aperçu du média'
  viewerOpen.value = true
}

const defaults = {
  centre_nom: 'AMH CONTRÔLE',
  agrement_numero: 'M.01.36.34.22',
  agrement_date: '24/11/2025',
  marque_identification: 'A.M.H.C',
  ville: 'TANGER',
  adresse: 'Z.I GENAYA LOT 435 RDC GZENAYA',
  telephone: '08647402',
  email: 'amhcontroltanger@gmail.com',
  ice: '002616887000015',
  rc: '108613',
  patente: '52901877',
  if_fiscal: '45993444',
  cnss: '2806237',
  doc_ordre_service_reference: 'EN-VER -02',
  doc_ordre_service_version: '06',
  doc_rapport_verification_reference: 'EN-VER-01',
  doc_rapport_verification_version: '02',
  doc_rapport_rejet_reference: 'EN-VER-REJ',
  doc_rapport_rejet_version: '01',
  doc_fiche_installation_reference: 'EN-VER-14',
  doc_fiche_installation_version: '02',
  doc_fiche_intervention_vai_reference: 'EN-VER -03',
  doc_fiche_intervention_vai_version: '05',
  doc_fiche_intervention_vp_reference: 'EN-VER-12',
  doc_fiche_intervention_vp_version: '01',
  doc_certificat_installation_reference: 'EN-VER-04',
  doc_certificat_installation_version: 'V 01',
  doc_certificat_installation_titre: "CERTIFICAT D'INSTALLATION DU CHRONOTACHYGRAPHE",
  doc_certificat_vp_reference: 'EN-VER-10',
  doc_certificat_vp_version: 'V 01',
  doc_certificat_vp_titre: 'Vérification périodique des chronotachygraphe',
  rapport_verification_semac_enabled: false,
  rapport_verification_semac_text: DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT,
  rapport_verification_semac_text_color: DEFAULT_RAPPORT_VERIFICATION_SEMAC_COLOR,
}

const form = reactive({ ...defaults })

const documentFields = [
  { label: 'Ordre de service', reference: 'doc_ordre_service_reference', version: 'doc_ordre_service_version' },
  { label: 'Rapport de vérification', reference: 'doc_rapport_verification_reference', version: 'doc_rapport_verification_version' },
  { label: 'Rapport demande rejetée', reference: 'doc_rapport_rejet_reference', version: 'doc_rapport_rejet_version' },
  { label: 'Fiche installation', reference: 'doc_fiche_installation_reference', version: 'doc_fiche_installation_version' },
  { label: 'Fiche intervention VAI', reference: 'doc_fiche_intervention_vai_reference', version: 'doc_fiche_intervention_vai_version' },
  { label: 'Fiche intervention VP', reference: 'doc_fiche_intervention_vp_reference', version: 'doc_fiche_intervention_vp_version' },
  {
    label: 'Certificat installation',
    reference: 'doc_certificat_installation_reference',
    version: 'doc_certificat_installation_version',
    title: 'doc_certificat_installation_titre',
  },
  {
    label: 'Certificat VP',
    reference: 'doc_certificat_vp_reference',
    version: 'doc_certificat_vp_version',
    title: 'doc_certificat_vp_titre',
  },
]

function getDocumentIcon(label) {
  const l = (label || '').toLowerCase()
  if (l.includes('certificat')) return 'workspace_premium'
  if (l.includes('rapport')) return 'assessment'
  if (l.includes('ordre')) return 'receipt'
  return 'assignment'
}

function getDocumentColor(label) {
  const l = (label || '').toLowerCase()
  if (l.includes('certificat')) return 'purple'
  if (l.includes('rejet')) return 'negative'
  if (l.includes('rapport')) return 'positive'
  return 'primary'
}

const semacLines = computed(() => {
  const txt = String(form.rapport_verification_semac_text || DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT).trim()
  return txt.split('\n').map((l) => l.trim()).filter(Boolean)
})

function applyData(data) {
  Object.assign(form, defaults, data || {})
  for (const key of Object.keys(form)) {
    if (form[key] === null || form[key] === undefined) {
      form[key] = ''
    }
  }
  form.rapport_verification_semac_enabled = Boolean(form.rapport_verification_semac_enabled)
  form.rapport_verification_semac_text = normalizeRapportVerificationSemacText(form.rapport_verification_semac_text)
  form.rapport_verification_semac_text_color = normalizeRapportVerificationSemacColor(form.rapport_verification_semac_text_color)
}

function assetPreviewUrl(asset) {
  const version = asset?.updated_at ? `?v=${encodeURIComponent(asset.updated_at)}` : ''
  return `${centreAssetUrl(asset?.asset_key)}${version}`
}

const semacLogoAsset = computed(() => assets.value.find((a) => a.asset_key === CENTRE_ASSET_KEYS.semacLogo) || null)

const visibleAssets = computed(() => assets.value.filter((a) => a.asset_key !== CENTRE_ASSET_KEYS.semacLogo))

async function saveSemacLogo() {
  if (!semacLogoAsset.value) return
  await saveAsset(semacLogoAsset.value)
}

async function refreshAll() {
  await Promise.all([load(), loadAssets()])
  $q.notify({ type: 'info', message: 'Données rechargées avec succès.' })
}

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/super-admin/centre-configuration')
    applyData(data?.data)
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Impossible de charger la configuration centre.') })
  } finally {
    loading.value = false
  }
}

async function loadAssets() {
  loadingAssets.value = true
  try {
    const { data } = await http.get('/super-admin/centre-assets')
    assets.value = Array.isArray(data?.data) ? data.data : []
    for (const asset of assets.value) {
      assetFiles[asset.asset_key] = null
    }
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Impossible de charger les logos/photos.') })
  } finally {
    loadingAssets.value = false
  }
}

async function save() {
  saving.value = true
  try {
    const payload = Object.fromEntries(
      Object.entries(form).map(([key, value]) => {
        if (typeof value === 'boolean') return [key, value]
        const normalizedValue =
          key === 'rapport_verification_semac_text'
            ? normalizeRapportVerificationSemacText(value)
            : key === 'rapport_verification_semac_text_color'
              ? normalizeRapportVerificationSemacColor(value)
            : String(value ?? '').trim()
        return [key, normalizedValue]
      }),
    )
    const { data } = await http.put('/super-admin/centre-configuration', payload)
    applyData(data?.data)
    $q.notify({
      type: 'positive',
      icon: 'check_circle',
      message: data?.message || 'Configuration du centre enregistrée avec succès.',
    })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Enregistrement impossible.') })
  } finally {
    saving.value = false
  }
}

async function saveAsset(asset) {
  if (!asset?.asset_key) return
  savingAssetKey.value = asset.asset_key
  try {
    const payload = new FormData()
    payload.append('title', String(asset.title || '').trim())
    payload.append('description', String(asset.description || '').trim())
    payload.append('display_context', String(asset.display_context || '').trim())
    const file = assetFiles[asset.asset_key]
    if (file) {
      payload.append('file', file)
    }
    const { data } = await http.post(`/super-admin/centre-assets/${encodeURIComponent(asset.asset_key)}`, payload, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    const updated = data?.data
    if (updated?.asset_key) {
      const index = assets.value.findIndex((item) => item.asset_key === updated.asset_key)
      if (index >= 0) {
        assets.value[index] = updated
      }
      assetFiles[updated.asset_key] = null
    }
    $q.notify({ type: 'positive', icon: 'check_circle', message: data?.message || 'Média enregistré et appliqué.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Enregistrement du média impossible.') })
  } finally {
    savingAssetKey.value = ''
  }
}

function resolveDownloadFilename(asset, response) {
  const disposition = String(response?.headers?.['content-disposition'] || '')
  const match = disposition.match(/filename\*?=(?:UTF-8''|")?([^";]+)/i)
  if (match?.[1]) {
    return decodeURIComponent(match[1].replace(/"/g, ''))
  }
  return asset?.original_filename || `${asset?.asset_key || 'centre-asset'}.png`
}

async function downloadAsset(asset) {
  if (!asset?.asset_key) return
  downloadingAssetKey.value = asset.asset_key
  try {
    const response = await http.get(`/super-admin/centre-assets/${encodeURIComponent(asset.asset_key)}/download`, {
      responseType: 'blob',
    })
    const url = URL.createObjectURL(response.data)
    const link = document.createElement('a')
    link.href = url
    link.download = resolveDownloadFilename(asset, response)
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Téléchargement du backup impossible.') })
  } finally {
    downloadingAssetKey.value = ''
  }
}

onMounted(() => {
  load().catch(() => {})
  loadAssets().catch(() => {})
})
</script>

<style scoped>
.centre-config-page {
  max-width: 1360px;
  margin: 0 auto;
}

/* Hero Card */
.centre-hero-card {
  background: linear-gradient(135deg, rgba(30, 41, 59, 0.95) 0%, rgba(15, 23, 42, 0.98) 100%);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 16px;
  padding: 24px 28px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25), 0 8px 10px -6px rgba(0, 0, 0, 0.2);
}

.centre-hero-title {
  font-size: 1.75rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
}

.centre-hero-sub {
  font-size: 0.92rem;
  max-width: 700px;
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

/* Tabs Bar */
.config-tabs-wrapper {
  background: var(--bg-secondary, #f8fafc);
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  border-radius: 12px;
  padding: 4px;
}

.body--dark .config-tabs-wrapper {
  background: rgba(30, 41, 59, 0.6);
  border-color: rgba(255, 255, 255, 0.08);
}

.config-tab {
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

/* Asset Cards */
.asset-card {
  border-radius: 14px;
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  background: #ffffff;
  transition: box-shadow 0.2s ease, border-color 0.2s ease;
  overflow: hidden;
}

.body--dark .asset-card {
  background: rgba(30, 41, 59, 0.7);
  border-color: rgba(255, 255, 255, 0.08);
}

.asset-card:hover {
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.07);
  border-color: rgba(25, 118, 210, 0.3);
}

.asset-card-top {
  background: rgba(0, 0, 0, 0.015);
}

.body--dark .asset-card-top {
  background: rgba(255, 255, 255, 0.02);
}

.asset-preview-container {
  position: relative;
  height: 140px;
  background: repeating-conic-gradient(#f1f5f9 0% 25%, #ffffff 0% 50%) 50% / 16px 16px;
  border: 1px dashed rgba(148, 163, 184, 0.45);
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  overflow: hidden;
  transition: border-color 0.2s ease;
}

.body--dark .asset-preview-container {
  background: repeating-conic-gradient(#1e293b 0% 25%, #0f172a 0% 50%) 50% / 16px 16px;
  border-color: rgba(255, 255, 255, 0.15);
}

.asset-preview-container:hover {
  border-color: var(--q-primary);
}

.asset-img {
  max-width: 85%;
  max-height: 110px;
  object-fit: contain;
  transition: transform 0.2s ease;
}

.asset-preview-container:hover .asset-img {
  transform: scale(1.04);
}

.asset-preview-overlay {
  position: absolute;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.2s ease;
}

.asset-preview-container:hover .asset-preview-overlay {
  opacity: 1;
}

/* Document Cards */
.doc-card {
  border-radius: 12px;
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  background: #ffffff;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.body--dark .doc-card {
  background: rgba(30, 41, 59, 0.7);
  border-color: rgba(255, 255, 255, 0.08);
}

.doc-card:hover {
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
}

.doc-card-header {
  background: rgba(0, 0, 0, 0.015);
}

.body--dark .doc-card-header {
  background: rgba(255, 255, 255, 0.02);
}

/* SEMAC Mockup */
.semac-report-mockup {
  width: 100%;
  max-width: 440px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  padding: 24px 20px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
  transition: opacity 0.3s ease;
}

.body--dark .semac-report-mockup {
  background: #0f172a;
  border-color: rgba(255, 255, 255, 0.15);
}

.semac-report-mockup--disabled {
  opacity: 0.5;
  filter: grayscale(0.8);
}

.mockup-header-divider {
  height: 2px;
  background: #000;
  width: 100%;
}

.body--dark .mockup-header-divider {
  background: #fff;
}

.mockup-semac-block {
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #f8fafc;
}

.body--dark .mockup-semac-block {
  background: #1e293b;
  border-color: rgba(255, 255, 255, 0.1);
}

.mockup-semac-logo-wrap {
  width: 70px;
  height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.mockup-semac-img {
  max-width: 65px;
  max-height: 44px;
  object-fit: contain;
}

.mockup-semac-line {
  font-size: 0.82rem;
  letter-spacing: 0.3px;
  line-height: 1.25;
}

.mockup-body-lines {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.mockup-line-placeholder {
  height: 8px;
  background: #e2e8f0;
  border-radius: 4px;
}

.body--dark .mockup-line-placeholder {
  background: #334155;
}

.color-picker-native {
  width: 42px;
  height: 40px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  background: none;
}
</style>
