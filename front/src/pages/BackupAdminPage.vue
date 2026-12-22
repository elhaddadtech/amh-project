<template>
  <q-page class="backup-admin-page q-pa-md q-pa-lg-lg">
    <!-- Hero Header -->
    <div class="backup-hero-card q-mb-lg">
      <div class="row items-center justify-between q-col-gutter-md">
        <div class="col-12 col-md-8">
          <div class="row items-center q-gutter-x-sm q-mb-xs">
            <q-badge color="primary" text-color="white" class="text-weight-bold q-px-sm q-py-xs text-uppercase hero-badge">
              <q-icon name="admin_panel_settings" size="14px" class="q-mr-xs" />
              Super Administration
            </q-badge>
            <q-badge outline color="positive" class="q-px-sm q-py-xs hero-badge">
              <q-icon name="shield" size="14px" class="q-mr-xs text-positive" />
              Sécurité & Continuité d'Activité
            </q-badge>
          </div>
          <h1 class="backup-hero-title q-my-none">Sauvegardes & Restauration Système</h1>
          <p class="backup-hero-sub text-grey-4 q-my-xs">
            Gestion centralisée des sauvegardes complètes (base de données MySQL, photos véhicules, signatures biométriques, logos officiels et stockage privé).
          </p>

          <div class="row items-center q-gutter-x-md q-mt-sm flex-wrap text-caption text-grey-4">
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="schedule" size="15px" color="primary" />
              <span>Auto :</span>
              <strong :class="form.enabled ? 'text-positive' : 'text-grey-5'">
                {{ form.enabled ? 'Actif' : 'Inactif' }}
              </strong>
            </div>
            <div v-if="nextBackupCountdown" class="row items-center q-gutter-x-xs">
              <q-icon name="hourglass_top" size="15px" color="warning" />
              <span>Prochain : <strong class="text-white">{{ nextBackupCountdown }}</strong></span>
            </div>
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="cloud_queue" size="15px" color="secondary" />
              <span>Google Drive :</span>
              <strong :class="form.drive_ready ? 'text-positive' : form.drive_enabled ? 'text-warning' : 'text-grey-5'">
                {{ form.drive_ready ? 'Prêt' : form.drive_enabled ? 'Config incomplète' : 'Désactivé' }}
              </strong>
            </div>
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="history" size="15px" color="info" />
              <span>Total sauvegardes : <strong class="text-white">{{ runs.length }}</strong></span>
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
            :loading="loading || loadingRuns"
            @click="refreshAll"
          >
            <q-tooltip>Recharger les paramètres et l'historique</q-tooltip>
          </q-btn>
          <q-btn
            unelevated
            color="primary"
            icon="save"
            label="Enregistrer"
            class="q-px-lg text-weight-bold hero-save-btn"
            :loading="saving"
            @click="save"
          >
            <q-tooltip>Sauvegarder l'ensemble des réglages de sauvegarde</q-tooltip>
          </q-btn>
        </div>
      </div>
    </div>

    <!-- KPI / Overview Cards Grid -->
    <div class="row q-col-gutter-md q-mb-md">
      <!-- KPI 1 : Planification -->
      <div class="col-12 col-sm-6 col-lg-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Planification Auto</div>
              <div class="text-subtitle1 text-weight-bold text-dark q-mt-xs">
                {{ formatFrequencyLabel(form.schedule_frequency) }}
              </div>
              <div class="text-caption text-grey-7 q-mt-xs ellipsis">
                <span v-if="form.enabled && nextBackupCountdown">Dans {{ nextBackupCountdown }}</span>
                <span v-else-if="form.enabled">Heure : {{ form.daily_time || '02:00' }}</span>
                <span v-else class="text-grey-5">Planificateur suspendu</span>
              </div>
            </div>
            <div class="kpi-icon-wrap" :class="form.enabled ? 'bg-blue-1 text-primary' : 'bg-grey-2 text-grey-6'">
              <q-icon name="alarm" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- KPI 2 : Google Drive -->
      <div class="col-12 col-sm-6 col-lg-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Cloud Google Drive</div>
              <div class="text-subtitle1 text-weight-bold q-mt-xs" :class="form.drive_ready ? 'text-positive' : 'text-dark'">
                {{ form.drive_ready ? 'Connecté & Prêt' : form.drive_enabled ? 'Incomplet' : 'Désactivé' }}
              </div>
              <div class="text-caption text-grey-7 q-mt-xs ellipsis">
                {{ form.notification_email || 'Pas d\'email configuré' }}
              </div>
            </div>
            <div class="kpi-icon-wrap" :class="form.drive_ready ? 'bg-green-1 text-positive' : 'bg-orange-1 text-warning'">
              <q-icon :name="form.drive_ready ? 'cloud_done' : 'cloud_off'" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- KPI 3 : Rétention Locale -->
      <div class="col-12 col-sm-6 col-lg-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Rétention Locale</div>
              <div class="text-subtitle1 text-weight-bold text-dark q-mt-xs">
                {{ form.retention_days || 30 }} jours
              </div>
              <div class="text-caption text-grey-7 q-mt-xs ellipsis">
                Préfixe : {{ form.filename_prefix || 'amh-backup' }}
              </div>
            </div>
            <div class="kpi-icon-wrap bg-purple-1 text-purple">
              <q-icon name="folder_zip" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- KPI 4 : Dernier Backup Réussi -->
      <div class="col-12 col-sm-6 col-lg-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Dernier Backup</div>
              <div class="text-subtitle1 text-weight-bold q-mt-xs" :class="lastSuccessRun ? 'text-positive' : 'text-grey-7'">
                {{ lastSuccessRun ? formatBytes(lastSuccessRun.size_bytes) : 'Aucun run' }}
              </div>
              <div class="text-caption text-grey-7 q-mt-xs ellipsis">
                {{ lastSuccessRun ? formatDateShort(lastSuccessRun.started_at) : 'En attente' }}
              </div>
            </div>
            <div class="kpi-icon-wrap" :class="lastSuccessRun ? 'bg-teal-1 text-teal' : 'bg-grey-2 text-grey-6'">
              <q-icon name="verified" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Alertes contextuelles -->
    <q-banner v-if="!form.enabled" rounded class="bg-amber-1 text-amber-10 q-mb-md">
      <template #avatar><q-icon name="warning" color="warning" size="22px" /></template>
      <strong>Le backup automatique est actuellement désactivé.</strong> Activez-le dans l'onglet « Planification » pour automatiser les sauvegardes nocturnes via le scheduler Laravel.
    </q-banner>

    <q-banner
      v-if="form.drive_enabled && !form.oauth_configured"
      rounded
      class="bg-orange-1 text-orange-10 q-mb-md"
    >
      <template #avatar><q-icon name="error_outline" color="orange-9" size="22px" /></template>
      <strong>Configuration Google Drive incomplète.</strong> Google Drive est activé mais les identifiants OAuth (Client ID, Client Secret, Refresh Token) doivent être renseignés dans l'onglet « Cloud Google Drive ».
    </q-banner>

    <!-- Navigation Tabs -->
    <div class="backup-tabs-wrapper q-mb-md">
      <q-tabs
        v-model="activeTab"
        dense
        no-caps
        align="left"
        active-color="primary"
        indicator-color="primary"
        class="backup-nav-tabs"
      >
        <q-tab name="schedule" icon="tune" label="Planification & Stockage" class="backup-tab" />
        <q-tab name="drive" icon="cloud" label="Cloud Google Drive" class="backup-tab">
          <q-badge
            :color="form.drive_ready ? 'positive' : form.drive_enabled ? 'warning' : 'grey-7'"
            floating
            rounded
          >
            {{ form.drive_ready ? 'Prêt' : form.drive_enabled ? 'Incomplet' : 'Off' }}
          </q-badge>
        </q-tab>
        <q-tab name="actions" icon="play_circle" label="Déclenchement Manuel" class="backup-tab" />
        <q-tab name="history" icon="history" label="Historique & Fichiers" class="backup-tab">
          <q-badge color="primary" floating rounded>{{ runs.length }}</q-badge>
        </q-tab>
      </q-tabs>
    </div>

    <!-- Tab Panels -->
    <q-tab-panels v-model="activeTab" animated keep-alive class="bg-transparent backup-panels">
      <!-- ========================================== -->
      <!-- ONGLET 1 : PLANIFICATION & STOCKAGE        -->
      <!-- ========================================== -->
      <q-tab-panel name="schedule" class="q-pa-none">
        <div class="column q-gutter-y-md">
          <!-- Section 1 : Automatisation & Fréquence -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-blue-1 text-primary">
                  <q-icon name="schedule" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Automatisation & Fréquence d'Exécution</div>
                  <div class="text-caption text-grey-6">Planification gérée par Spatie Laravel Backup et le scheduler</div>
                </div>
              </div>
              <q-toggle
                v-model="form.enabled"
                color="primary"
                dense
                label="Backup automatique actif"
                left-label
                class="text-weight-bold"
              />
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md">
              <q-skeleton v-if="loading" type="rect" height="180px" />
              <div v-else class="row q-col-gutter-md">
                <div class="col-12">
                  <div class="next-run-box row items-center justify-between q-col-gutter-sm">
                    <div class="row items-center q-gutter-x-sm">
                      <q-icon :name="form.enabled ? 'event_upcoming' : 'event_busy'" :color="form.enabled ? 'primary' : 'grey-6'" size="20px" />
                      <div>
                        <div class="text-caption text-grey-6">Prochain backup automatique</div>
                        <div class="text-body2 text-weight-medium" :class="form.enabled ? 'text-grey-9' : 'text-grey-6'">
                          {{ form.enabled ? (form.next_backup_at ? formatDate(form.next_backup_at) : 'En attente de planification') : 'Automatisation désactivée' }}
                        </div>
                      </div>
                    </div>
                    <div v-if="form.enabled && nextBackupCountdown" class="text-right">
                      <div class="text-caption text-grey-6">Temps restant</div>
                      <div class="text-subtitle2 text-primary text-weight-bold">{{ nextBackupCountdown }}</div>
                    </div>
                  </div>
                </div>
                <div class="col-12 col-md-4">
                  <q-select
                    v-model="form.schedule_frequency"
                    :options="frequencyOptions"
                    emit-value
                    map-options
                    label="Fréquence de répétition *"
                    outlined
                    dense
                  >
                    <template #prepend><q-icon name="repeat" color="primary" size="20px" /></template>
                  </q-select>
                </div>

                <div class="col-12 col-md-4" v-if="form.schedule_frequency === 'daily'">
                  <q-input v-model="form.daily_time" type="time" label="Heure d'exécution quotidienne *" outlined dense>
                    <template #prepend><q-icon name="access_time" color="primary" size="20px" /></template>
                    <template #hint>Recommandé : 02:00 ou 03:00 du matin (faible affluence)</template>
                  </q-input>
                </div>

                <div class="col-12 col-md-4" v-if="form.schedule_frequency === 'cron'">
                  <q-input v-model="form.schedule_cron" label="Expression Cron personnalisée *" placeholder="Ex: 0 */2 * * *" outlined dense>
                    <template #prepend><q-icon name="code" color="primary" size="20px" /></template>
                    <template #hint>Syntaxe standard cron à 5 champs (minute heure jour mois semaine)</template>
                  </q-input>
                </div>

                <div class="col-12 col-md-4">
                  <q-input v-model.number="form.retention_days" type="number" min="1" max="365" label="Durée de rétention locale (jours) *" outlined dense>
                    <template #prepend><q-icon name="date_range" color="primary" size="20px" /></template>
                    <template #hint>Informatif (alertes de santé) : la purge réelle suit la rotation mensuelle, pas les jours</template>
                  </q-input>
                </div>

                <div class="col-12 col-md-4">
                  <q-input v-model="form.filename_prefix" label="Préfixe du fichier archive ZIP *" outlined dense>
                    <template #prepend><q-icon name="label" color="primary" size="20px" /></template>
                    <template #hint>Ex. amh-backup -> amh-backup-2026-10-18-020000.zip</template>
                  </q-input>
                </div>
              </div>

              <!-- Rotation mensuelle (règle de conservation) -->
              <q-banner rounded class="bg-blue-1 text-blue-10 q-mt-md">
                <template #avatar><q-icon name="event_repeat" color="primary" size="22px" /></template>
                <strong>Rotation mensuelle :</strong> les
                <strong>2 dernières sauvegardes du mois en cours</strong> sont conservées — chaque nouvelle archive
                écrase la plus vieille <em>du même mois</em>. Au passage au mois suivant (ex. 01-11-2026),
                <strong>les archives du mois clôturé (10-2026) ne sont jamais écrasées</strong> et restent disponibles.
                <template #action>
                  <q-badge color="primary" class="q-pa-xs text-weight-bold">
                    {{ resumeRotation.moisCount }} mois conservé(s) · {{ resumeRotation.totalKeeper }} archive(s)
                  </q-badge>
                </template>
              </q-banner>
            </q-card-section>
          </q-card>

          <!-- Section 2 : Périmètre des Données Incluses -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-purple-1 text-purple">
                  <q-icon name="inventory_2" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Périmètre des Fichiers & Stockage Inclus</div>
                  <div class="text-caption text-grey-6">La base de données MySQL est systématiquement sauvegardée en intégralité</div>
                </div>
              </div>
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md">
              <q-skeleton v-if="loading" type="rect" height="120px" />
              <div v-else class="row q-col-gutter-md">
                <div class="col-12 col-md-4">
                  <div class="scope-box" :class="{ 'scope-box--active': form.include_public_storage }">
                    <div class="row items-center justify-between no-wrap">
                      <div class="row items-center q-gutter-x-sm">
                        <q-icon name="photo_library" size="22px" color="primary" />
                        <div>
                          <div class="text-subtitle2 text-weight-bold">Storage Public</div>
                          <div class="text-caption text-grey-6">Photos véhicules, cartes grises, carnets, signatures</div>
                        </div>
                      </div>
                      <q-toggle v-model="form.include_public_storage" color="primary" />
                    </div>
                  </div>
                </div>

                <div class="col-12 col-md-4">
                  <div class="scope-box" :class="{ 'scope-box--active': form.include_private_storage }">
                    <div class="row items-center justify-between no-wrap">
                      <div class="row items-center q-gutter-x-sm">
                        <q-icon name="lock" size="22px" color="purple" />
                        <div>
                          <div class="text-subtitle2 text-weight-bold">Storage Privé</div>
                          <div class="text-caption text-grey-6">Dossiers sécurisés, configurations et rapports PDF générés</div>
                        </div>
                      </div>
                      <q-toggle v-model="form.include_private_storage" color="purple" />
                    </div>
                  </div>
                </div>

                <div class="col-12 col-md-4">
                  <div class="scope-box" :class="{ 'scope-box--active': form.include_public_symlink }">
                    <div class="row items-center justify-between no-wrap">
                      <div class="row items-center q-gutter-x-sm">
                        <q-icon name="link" size="22px" color="teal" />
                        <div>
                          <div class="text-subtitle2 text-weight-bold">Lien Symbolique</div>
                          <div class="text-caption text-grey-6">Dossier miroir public/storage racine</div>
                        </div>
                      </div>
                      <q-toggle v-model="form.include_public_symlink" color="teal" />
                    </div>
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Section 2bis : Chiffrement des archives -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-red-1 text-negative">
                  <q-icon name="enhanced_encryption" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Sécurité & Chiffrement des Archives</div>
                  <div class="text-caption text-grey-6">Toutes les sauvegardes (ZIP complet et base seule) sont chiffrées avec AES-256</div>
                </div>
              </div>
              <q-badge :color="form.archive_password_configured ? 'positive' : 'warning'" text-color="white" class="q-px-sm q-py-xs text-weight-bold">
                <q-icon :name="form.archive_password_configured ? 'lock' : 'lock_open'" size="13px" class="q-mr-xs" />
                {{ form.archive_password_configured ? (form.archive_encryption || 'AES-256') + ' actif' : 'Mot de passe manquant' }}
              </q-badge>
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md column q-gutter-y-md">
              <q-banner rounded class="bg-blue-1 text-blue-10">
                <template #avatar><q-icon name="info" color="primary" size="22px" /></template>
                Chaque archive est créée avec le chiffrement <strong>AES-256</strong> (7-Zip). Le mot de passe est demandé à l'ouverture ou à la restauration : <strong>ne le perdez pas</strong>.
              </q-banner>
              <q-input
                v-model="form.archive_password"
                label="Mot de passe des archives"
                :type="showArchivePassword ? 'text' : 'password'"
                autocomplete="new-password"
                outlined
                dense
                hint="Laisser vide pour conserver le mot de passe déjà enregistré. Défaut serveur : BACKUP_ARCHIVE_PASSWORD (.env)."
              >
                <template #prepend><q-icon name="key" color="primary" size="20px" /></template>
                <template #append>
                  <q-btn flat dense round :icon="showArchivePassword ? 'visibility_off' : 'visibility'" size="sm" @click="showArchivePassword = !showArchivePassword" />
                </template>
              </q-input>
            </q-card-section>
          </q-card>

          <!-- Section 3 : Emplacement Disque Local -->
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-green-1 text-positive">
                  <q-icon name="folder_special" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Stockage Local & Emplacement sur le Disque</div>
                  <div class="text-caption text-grey-6">Emplacement physique où sont déposés les fichiers ZIP</div>
                </div>
              </div>
              <q-toggle
                v-model="form.local_enabled"
                color="positive"
                dense
                label="Conserver une copie locale"
                left-label
                class="text-weight-bold"
              />
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md">
              <q-skeleton v-if="loading" type="rect" height="120px" />
              <div v-else class="row q-col-gutter-md">
                <div class="col-12 col-md-7">
                  <q-input
                    v-model="form.local_path"
                    label="Chemin de dossier personnalisé"
                    hint="Laissez vide pour utiliser le répertoire standard : backend/storage/app/backups"
                    outlined
                    dense
                  >
                    <template #prepend><q-icon name="folder" color="positive" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-md-5">
                  <div class="resolved-path-box">
                    <div class="text-caption text-weight-bold text-grey-7 q-mb-xs">Chemin effectif résolu par le serveur :</div>
                    <code class="resolved-code ellipsis-2-lines">{{ form.resolved_local_path || 'backend/storage/app/backups' }}</code>
                  </div>
                </div>
                <div class="col-12" v-if="form.target_labels?.length">
                  <div class="row q-gutter-xs items-center">
                    <span class="text-caption text-weight-bold text-grey-7 q-mr-xs">Destinations actives :</span>
                    <q-chip v-for="label in form.target_labels" :key="label" dense outline size="sm" color="primary">
                      <q-icon name="done" size="14px" class="q-mr-xs" />
                      {{ label }}
                    </q-chip>
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Sauvegarde automatique DB (à chaque demande) -->
          <q-card flat bordered class="q-mb-md">
            <q-card-section class="row items-center justify-between q-pb-none">
              <div class="row items-center q-gutter-sm">
                <div class="header-icon-wrap bg-blue-1 text-primary">
                  <q-icon name="storage" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Sauvegarde automatique de la base (DB uniquement)</div>
                  <div class="text-caption text-grey-6">Fichier .sql créé à chaque nouvelle demande et à la validation/terminaison</div>
                </div>
              </div>
            </q-card-section>
            <q-separator />
            <q-card-section class="q-pa-md">
              <div class="row q-col-gutter-md">
                <div class="col-12 col-md-7">
                  <q-input
                    v-model="form.auto_db_backup_path"
                    label="Chemin de dossier personnalisé"
                    hint="Laissez vide pour utiliser : backend/storage/app/backups/db-auto"
                    outlined
                    dense
                  >
                    <template #prepend><q-icon name="folder" color="primary" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-md-5">
                  <div class="resolved-path-box">
                    <div class="text-caption text-weight-bold text-grey-7 q-mb-xs">Chemin effectif résolu par le serveur :</div>
                    <code class="resolved-code ellipsis-2-lines">{{ form.resolved_auto_db_backup_path || 'backend/storage/app/backups/db-auto' }}</code>
                    <q-btn
                      flat
                      dense
                      no-caps
                      icon="folder_open"
                      label="Tester le chemin"
                      color="primary"
                      size="sm"
                      class="q-mt-xs"
                      :loading="testingDbPath"
                      @click="testAutoDbPath"
                    />
                  </div>
                </div>
                <div class="col-12 col-md-4">
                  <q-input
                    v-model.number="form.auto_db_backup_retention_days"
                    type="number"
                    label="Conserver les sauvegardes (jours)"
                    hint="Sauvegardes plus anciennes supprimées automatiquement"
                    outlined
                    dense
                    :min="1"
                    :max="3650"
                  >
                    <template #prepend><q-icon name="history" size="20px" /></template>
                  </q-input>
                </div>
                <div class="col-12 col-md-4 flex items-center">
                  <q-toggle
                    v-model="form.auto_db_backup_compress"
                    color="primary"
                    dense
                    label="Compresser le fichier (.sql.gz)"
                  />
                </div>
                <div class="col-12" v-if="form.last_auto_db_backup">
                  <div class="row items-center q-gutter-xs text-caption text-grey-7">
                    <q-icon name="check_circle" color="positive" size="16px" />
                    <span>Dernière sauvegarde DB auto : <strong>{{ formatDate(form.last_auto_db_backup.started_at) }}</strong> — {{ form.last_auto_db_backup.filename || '-' }} ({{ formatBytes(form.last_auto_db_backup.size_bytes) }})</span>
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Bouton Enregistrer Section -->
          <div class="row justify-end q-mt-sm">
            <q-btn
              unelevated
              color="primary"
              icon="save"
              label="Enregistrer les paramètres de planification"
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
      <!-- ONGLET 2 : CLOUD GOOGLE DRIVE              -->
      <!-- ========================================== -->
      <q-tab-panel name="drive" class="q-pa-none">
        <div class="column q-gutter-y-md">
          <q-card flat bordered class="config-card">
            <q-card-section class="config-card-header row items-center justify-between">
              <div class="row items-center q-gutter-x-sm">
                <div class="header-icon-wrap bg-green-1 text-positive">
                  <q-icon name="add_to_drive" size="20px" />
                </div>
                <div>
                  <div class="text-subtitle1 text-weight-bold">Synchronisation Cloud Google Drive</div>
                  <div class="text-caption text-grey-6">Téléversement automatique et sécurisé des archives vers votre Google Drive</div>
                </div>
              </div>
              <q-toggle
                v-model="form.drive_enabled"
                color="positive"
                dense
                label="Téléversement Google Drive actif"
                left-label
                class="text-weight-bold"
              />
            </q-card-section>
            <q-separator />

            <q-card-section class="q-pa-md column q-gutter-y-md">
              <div class="row items-center justify-between bg-blue-1 text-primary q-pa-sm rounded-borders text-caption">
                <div class="row items-center q-gutter-x-sm">
                  <q-icon name="info" size="20px" />
                  <span>
                    Les champs vides ne remplacent pas les identifiants déjà enregistrés dans la base chiffrée. Utilisez les icônes de corbeille pour effacer une valeur spécifique.
                  </span>
                </div>
                <div class="row items-center q-gutter-sm">
                  <q-btn
                    unelevated
                    color="positive"
                    icon="cloud_done"
                    label="Tester la connexion"
                    size="sm"
                    class="text-weight-bold"
                    :loading="testingDrive"
                    :disable="!form.drive_ready && !form.oauth_configured"
                    @click="testDrive"
                  />
                  <q-btn
                    unelevated
                    color="indigo"
                    icon="mark_email_read"
                    label="Tester l'email"
                    size="sm"
                    class="text-weight-bold"
                    :loading="testingMail"
                    :disable="!form.notification_email"
                    @click="testMail"
                  >
                    <q-tooltip>Envoie un email de test à l'adresse de notification (aucune sauvegarde créée)</q-tooltip>
                  </q-btn>
                </div>
              </div>

              <div class="row q-col-gutter-md">
                <div class="col-12 col-md-6">
                  <q-input
                    v-model="form.google_client_id"
                    label="Google OAuth Client ID"
                    outlined
                    dense
                    :type="showClientId ? 'text' : 'password'"
                  >
                    <template #prepend><q-icon name="badge" color="primary" size="20px" /></template>
                    <template #append>
                      <q-btn flat dense round :icon="showClientId ? 'visibility_off' : 'visibility'" size="sm" @click="showClientId = !showClientId" />
                      <q-btn flat dense round icon="delete" color="negative" size="sm" @click="confirmClearField('google_client_id')">
                        <q-tooltip>Effacer définitivement</q-tooltip>
                      </q-btn>
                    </template>
                  </q-input>
                </div>

                <div class="col-12 col-md-6">
                  <q-input
                    v-model="form.google_client_secret"
                    label="Google OAuth Client Secret"
                    outlined
                    dense
                    :type="showClientSecret ? 'text' : 'password'"
                  >
                    <template #prepend><q-icon name="key" color="primary" size="20px" /></template>
                    <template #append>
                      <q-btn flat dense round :icon="showClientSecret ? 'visibility_off' : 'visibility'" size="sm" @click="showClientSecret = !showClientSecret" />
                      <q-btn flat dense round icon="delete" color="negative" size="sm" @click="confirmClearField('google_client_secret')">
                        <q-tooltip>Effacer définitivement</q-tooltip>
                      </q-btn>
                    </template>
                  </q-input>
                </div>

                <div class="col-12 col-md-6">
                  <q-input
                    v-model="form.google_refresh_token"
                    label="Google OAuth Refresh Token"
                    outlined
                    dense
                    :type="showRefreshToken ? 'text' : 'password'"
                  >
                    <template #prepend><q-icon name="vpn_key" color="primary" size="20px" /></template>
                    <template #append>
                      <q-btn flat dense round :icon="showRefreshToken ? 'visibility_off' : 'visibility'" size="sm" @click="showRefreshToken = !showRefreshToken" />
                      <q-btn flat dense round icon="delete" color="negative" size="sm" @click="confirmClearField('google_refresh_token')">
                        <q-tooltip>Effacer définitivement</q-tooltip>
                      </q-btn>
                    </template>
                  </q-input>
                </div>

                <div class="col-12 col-md-6">
                  <q-input
                    v-model="form.notification_email"
                    label="E-mail de notification des rapports"
                    outlined
                    dense
                  >
                    <template #prepend><q-icon name="email" color="primary" size="20px" /></template>
                    <template #hint>Reçoit un email uniquement si une sauvegarde échoue (intervention requise) — testable avec le bouton « Tester l'email »</template>
                  </q-input>
                </div>
              </div>
            </q-card-section>

            <q-separator />

            <q-card-actions align="right" class="q-pa-md">
              <q-btn
                unelevated
                color="primary"
                icon="save"
                label="Enregistrer la configuration Google Drive"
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
      <!-- ONGLET 3 : DÉCLENCHEMENT MANUEL           -->
      <!-- ========================================== -->
      <q-tab-panel name="actions" class="q-pa-none">
        <div class="row q-col-gutter-md">
          <!-- Action Carte 1 : Sauvegarde Complète -->
          <div class="col-12 col-md-6">
            <q-card flat bordered class="action-card full-height column justify-between">
              <q-card-section class="q-pa-lg">
                <div class="row items-center q-gutter-x-md q-mb-md">
                  <div class="action-icon-circle bg-blue-1 text-primary">
                    <q-icon name="cloud_sync" size="32px" />
                  </div>
                  <div>
                    <div class="text-h6 text-weight-bold">Sauvegarde Globale Complète</div>
                    <div class="text-caption text-grey-6">Exécution Spatie Backup standard</div>
                  </div>
                </div>
                <p class="text-body2 text-grey-8">
                  Crée une archive complète contenant la base de données MySQL et l'ensemble des dossiers multimédias. Téléverse automatiquement vers <strong>Google Drive</strong> si celui-ci est activé, et conserve la copie sur le disque local.
                </p>
                <div class="row items-center q-gutter-xs text-caption text-grey-6">
                  <q-icon name="info" size="16px" color="primary" />
                  <span>Disques cibles : {{ (form.target_disks || []).join(', ') || 'backup_local' }}</span>
                </div>
              </q-card-section>
              <q-card-actions class="q-pa-lg pt-none">
                <q-btn
                  unelevated
                  color="primary"
                  icon="backup"
                  label="Lancer la sauvegarde complète"
                  class="full-width text-weight-bold trigger-btn"
                  size="md"
                  :loading="runningManual"
                  @click="runManual"
                />
              </q-card-actions>
            </q-card>
          </div>

          <!-- Action Carte 2 : Sauvegarde Locale Exclusive -->
          <div class="col-12 col-md-6">
            <q-card flat bordered class="action-card full-height column justify-between">
              <q-card-section class="q-pa-lg">
                <div class="row items-center q-gutter-x-md q-mb-md">
                  <div class="action-icon-circle bg-teal-1 text-teal">
                    <q-icon name="save_alt" size="32px" />
                  </div>
                  <div>
                    <div class="text-h6 text-weight-bold">Sauvegarde Locale Exclusive</div>
                    <div class="text-caption text-grey-6">Moteur interne ultra-rapide sans upload</div>
                  </div>
                </div>
                <p class="text-body2 text-grey-8">
                  Génère instantanément le fichier ZIP dans le répertoire local du serveur, sans solliciter de connexion externe ni tenter de transfert cloud. Idéal pour une maintenance rapide ou une intervention hors-ligne.
                </p>
                <div class="row items-center q-gutter-xs text-caption text-grey-6">
                  <q-icon name="folder" size="16px" color="teal" />
                  <span class="ellipsis">Destination : {{ form.resolved_local_path || 'backend/storage/app/backups' }}</span>
                </div>
              </q-card-section>
              <q-card-actions class="q-pa-lg pt-none">
                <q-btn
                  unelevated
                  color="secondary"
                  icon="folder_zip"
                  label="Lancer en local seulement"
                  class="full-width text-weight-bold trigger-btn"
                  size="md"
                  :loading="runningLocal"
                  @click="runManualLocal"
                />
              </q-card-actions>
            </q-card>
          </div>

          <!-- Action Carte 3 : Sauvegarde Base de Données uniquement -->
          <div class="col-12">
            <q-card flat bordered class="action-card full-height column justify-between">
              <q-card-section class="q-pa-lg">
                <div class="row items-center q-gutter-x-md q-mb-md">
                  <div class="action-icon-circle bg-indigo-1 text-indigo">
                    <q-icon name="storage" size="32px" />
                  </div>
                  <div>
                    <div class="text-h6 text-weight-bold">Sauvegarde Base de Données uniquement (.sql)</div>
                    <div class="text-caption text-grey-6">Rapide, sans médias ni archive ZIP</div>
                  </div>
                </div>
                <p class="text-body2 text-grey-8">
                  Génère uniquement un dump de la base de données dans le dossier configuré ci-dessus. Utile avant une opération risquée, sans attendre la sauvegarde complète.
                </p>
                <div class="row items-center q-gutter-xs text-caption text-grey-6">
                  <q-icon name="folder" size="16px" color="indigo" />
                  <span class="ellipsis">Destination : {{ form.resolved_auto_db_backup_path || 'backend/storage/app/backups/db-auto' }}</span>
                </div>
              </q-card-section>
              <q-card-actions class="q-pa-lg pt-none">
                <q-btn
                  unelevated
                  color="indigo"
                  icon="save"
                  label="Lancer la sauvegarde DB uniquement"
                  class="full-width text-weight-bold trigger-btn"
                  size="md"
                  :loading="runningDb"
                  @click="runManualDb"
                />
              </q-card-actions>
            </q-card>
          </div>
        </div>
      </q-tab-panel>

      <!-- ========================================== -->
      <!-- ONGLET 4 : HISTORIQUE DES SAUVEGARDES     -->
      <!-- ========================================== -->
      <q-tab-panel name="history" class="q-pa-none">
        <q-card flat bordered class="config-card">
          <q-card-section class="config-card-header row items-center justify-between">
            <div class="row items-center q-gutter-x-sm">
              <div class="header-icon-wrap bg-blue-1 text-primary">
                <q-icon name="history" size="20px" />
              </div>
              <div>
                <div class="text-subtitle1 text-weight-bold">Historique & Journal des Sauvegardes</div>
                <div class="text-caption text-grey-6">Consultez, téléchargez ou supprimez les archives générées</div>
              </div>
            </div>
            <div class="row items-center q-gutter-sm">
              <!-- Filtre par statut -->
              <q-btn-toggle
                v-model="statusFilter"
                dense
                no-caps
                rounded
                unelevated
                toggle-color="primary"
                color="grey-3"
                text-color="grey-8"
                :options="[
                  { label: 'Tous', value: 'all' },
                  { label: 'Succès', value: 'success' },
                  { label: 'Échecs', value: 'failed' }
                ]"
              />
              <q-btn
                flat
                round
                dense
                icon="refresh"
                color="primary"
                :loading="loadingRuns"
                @click="loadRuns"
              >
                <q-tooltip>Actualiser la liste</q-tooltip>
              </q-btn>
            </div>
          </q-card-section>
          <q-separator />

          <!-- Groupes par mois-année : rotation courante vs mois clôturés -->
          <q-card-section v-if="runsParMois.length" class="q-pb-none">
            <div class="row q-gutter-sm">
              <q-chip
                v-for="groupe in runsParMois"
                :key="groupe.key"
                square
                :color="groupe.cloture ? 'blue-1' : 'primary'"
                :text-color="groupe.cloture ? 'blue-10' : 'white'"
                icon="archive"
              >
                {{ groupe.label }} — {{ groupe.total }} sauvegarde(s)
                <q-badge :color="groupe.cloture ? 'blue-10' : 'white'" :text-color="groupe.cloture ? 'white' : 'primary'" class="q-ml-sm">
                  {{ groupe.cloture ? 'mois clôturé' : 'rotation active' }}
                </q-badge>
              </q-chip>
            </div>
          </q-card-section>

          <q-table
            :rows="filteredRuns"
            :columns="columns"
            row-key="id"
            flat
            dense
            :loading="loadingRuns"
            :pagination="{ rowsPerPage: 10 }"
            class="backup-table"
            no-data-label="Aucun enregistrement de sauvegarde disponible."
          >
            <!-- Statut -->
            <template #body-cell-status="props">
              <q-td :props="props">
                <q-badge
                  :color="statusColor(props.row.status)"
                  text-color="white"
                  class="q-px-sm q-py-xs text-weight-bold"
                  style="border-radius: 6px;"
                >
                  <q-icon :name="statusIcon(props.row.status)" size="13px" class="q-mr-xs" />
                  {{ props.row.status }}
                </q-badge>
              </q-td>
            </template>

            <!-- Déclencheur (Trigger) -->
            <template #body-cell-trigger="props">
              <q-td :props="props">
                <q-badge
                  outline
                  :color="props.row.trigger === 'auto' ? 'primary' : (props.row.trigger === 'auto_db' ? 'indigo' : 'teal')"
                  class="q-px-xs text-weight-medium"
                >
                  <q-icon :name="props.row.trigger === 'auto' ? 'alarm' : (props.row.trigger === 'auto_db' ? 'storage' : 'person')" size="12px" class="q-mr-xs" />
                  {{ props.row.trigger === 'auto' ? 'Automatique' : (props.row.trigger === 'auto_db' ? 'Auto DB' : (props.row.trigger === 'manual_db' ? 'Manuel DB' : 'Manuel')) }}
                </q-badge>
              </q-td>
            </template>

            <!-- Date -->
            <template #body-cell-started_at="props">
              <q-td :props="props">
                <div class="text-weight-bold">{{ formatDate(props.row.started_at) }}</div>
                <div v-if="props.row.duration_seconds" class="text-caption text-grey-6">
                  Durée : {{ props.row.duration_seconds }}s
                </div>
              </q-td>
            </template>

            <!-- Nom Fichier -->
            <template #body-cell-filename="props">
              <q-td :props="props">
                <div class="row items-center q-gutter-x-xs no-wrap ellipsis" style="max-width: 240px;">
                  <q-icon name="folder_zip" size="18px" color="primary" />
                  <span class="ellipsis" :title="props.row.filename || '-'">{{ props.row.filename || '-' }}</span>
                </div>
              </q-td>
            </template>

            <!-- Taille -->
            <template #body-cell-size_bytes="props">
              <q-td :props="props">
                <q-badge color="grey-3" text-color="grey-9" class="text-weight-bold">
                  {{ formatBytes(props.row.size_bytes) }}
                </q-badge>
              </q-td>
            </template>

            <!-- Demandé par -->
            <template #body-cell-requested_by="props">
              <q-td :props="props">
                <div class="text-caption text-grey-8">
                  {{ props.row.requested_by?.email || (props.row.trigger === 'auto' ? 'Planificateur (Cron)' : '-') }}
                </div>
              </q-td>
            </template>

            <!-- Actions -->
            <template #body-cell-actions="props">
              <q-td :props="props" class="q-gutter-x-xs">
                <q-btn
                  v-if="props.row.status === 'success' && props.row.filename"
                  flat
                  dense
                  round
                  icon="download"
                  color="primary"
                  @click="downloadRun(props.row)"
                >
                  <q-tooltip>Télécharger le fichier</q-tooltip>
                </q-btn>
                <q-btn
                  v-if="props.row.status === 'success' && props.row.filename && /\.zip$/i.test(props.row.filename) && props.row.metadata?.engine !== 'db_only'"
                  flat
                  dense
                  round
                  icon="fact_check"
                  color="teal"
                  @click="testRestore(props.row)"
                >
                  <q-tooltip>Tester la restauration (vérifier l'archive)</q-tooltip>
                </q-btn>
                <q-btn
                  flat
                  dense
                  round
                  icon="visibility"
                  color="grey-8"
                  @click="showRun(props.row)"
                >
                  <q-tooltip>Voir les détails techniques</q-tooltip>
                </q-btn>
                <q-btn
                  flat
                  dense
                  round
                  icon="delete"
                  color="negative"
                  @click="confirmDeleteRun(props.row)"
                >
                  <q-tooltip>Supprimer</q-tooltip>
                </q-btn>
              </q-td>
            </template>
          </q-table>
        </q-card>
      </q-tab-panel>
    </q-tab-panels>

    <!-- Dialog de Détails d'un Backup -->
    <q-dialog v-model="runDialogOpen">
      <q-card style="width: min(850px, 95vw); max-width: 95vw; border-radius: 12px;">
        <q-card-section class="row items-center justify-between q-pa-md bg-grey-1">
          <div class="row items-center q-gutter-x-sm">
            <q-avatar size="34px" color="primary" text-color="white" icon="folder_zip" />
            <div>
              <div class="text-subtitle1 text-weight-bold">Détails de Sauvegarde #{{ selectedRun?.id }}</div>
              <div class="text-caption text-grey-6">{{ selectedRun?.filename || 'Sans fichier' }}</div>
            </div>
          </div>
          <q-btn flat round dense icon="close" v-close-popup />
        </q-card-section>
        <q-separator />

        <q-card-section v-if="selectedRun" class="q-pa-md column q-gutter-y-md">
          <!-- Mini recap cards -->
          <div class="row q-col-gutter-sm">
            <div class="col-6 col-sm-3">
              <div class="stat-mini-box">
                <div class="text-caption text-grey-6">Statut</div>
                <q-badge :color="statusColor(selectedRun.status)" text-color="white" class="text-weight-bold">
                  {{ selectedRun.status }}
                </q-badge>
              </div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="stat-mini-box">
                <div class="text-caption text-grey-6">Taille</div>
                <div class="text-weight-bold">{{ formatBytes(selectedRun.size_bytes) }}</div>
              </div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="stat-mini-box">
                <div class="text-caption text-grey-6">Durée</div>
                <div class="text-weight-bold">{{ selectedRun.duration_seconds ? `${selectedRun.duration_seconds} sec` : '-' }}</div>
              </div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="stat-mini-box">
                <div class="text-caption text-grey-6">Déclencheur</div>
                <div class="text-weight-bold">{{ selectedRun.trigger === 'auto' ? 'Automatique' : 'Manuel' }}</div>
              </div>
            </div>
          </div>

          <div class="column q-gutter-xs text-caption">
            <div><strong>Message du système :</strong> {{ selectedRun.message || 'Aucun message particulier.' }}</div>
            <div><strong>Disques cibles :</strong> {{ (selectedRun.target_disks || []).join(', ') || '-' }}</div>
            <div><strong>Date de début :</strong> {{ formatDate(selectedRun.started_at) }}</div>
            <div><strong>Date de fin :</strong> {{ formatDate(selectedRun.finished_at) }}</div>
          </div>

          <!-- Metadata expansion -->
          <q-expansion-item
            v-if="selectedRun.metadata"
            icon="data_object"
            label="Métadonnées d'exécution (JSON)"
            header-class="bg-grey-1 rounded-borders"
          >
            <pre class="backup-pre q-mt-sm">{{ JSON.stringify(selectedRun.metadata, null, 2) }}</pre>
          </q-expansion-item>

          <!-- Terminal output expansion -->
          <q-expansion-item
            v-if="selectedRun.output"
            icon="terminal"
            label="Sortie console / Terminal de commande"
            header-class="bg-grey-1 rounded-borders"
          >
            <pre class="backup-pre q-mt-sm">{{ selectedRun.output }}</pre>
          </q-expansion-item>
        </q-card-section>
        <q-separator />

        <q-card-actions align="right" class="q-pa-md bg-grey-1">
          <q-btn
            v-if="selectedRun?.status === 'success' && selectedRun?.filename"
            outline
            color="teal"
            icon="fact_check"
            label="Tester la restauration"
            :loading="restoreTestLoading"
            @click="testRestore(selectedRun)"
          />
          <q-btn
            v-if="selectedRun?.status === 'success' && selectedRun?.filename"
            unelevated
            color="primary"
            icon="download"
            label="Télécharger le fichier ZIP"
            @click="downloadRun(selectedRun)"
          />
          <q-btn flat label="Fermer" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="restoreTestOpen">
      <q-card style="width: min(620px, 95vw); border-radius: 12px;">
        <q-card-section class="row items-center q-gutter-sm">
          <q-icon :name="restoreTestResult?.ok ? 'verified' : 'report'" :color="restoreTestResult?.ok ? 'positive' : 'negative'" size="26px" />
          <div>
            <div class="text-subtitle1 text-weight-bold">Test de restauration guidé</div>
            <div class="text-caption text-grey-7">{{ restoreTestResult?.run?.filename || '' }}</div>
          </div>
        </q-card-section>
        <q-separator />
        <q-card-section>
          <div class="q-mb-sm" :class="restoreTestResult?.ok ? 'text-positive' : 'text-negative'">
            {{ restoreTestResult?.message || 'Analyse en cours…' }}
          </div>
          <q-list separator dense>
            <q-item v-for="(c, i) in restoreTestResult?.checks || []" :key="i">
              <q-item-section avatar>
                <q-icon :name="c.ok ? 'check_circle' : 'cancel'" :color="c.ok ? 'positive' : 'negative'" />
              </q-item-section>
              <q-item-section>
                <q-item-label>{{ c.label }}</q-item-label>
                <q-item-label caption>{{ c.detail }}</q-item-label>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Fermer" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import { useQuasar } from 'quasar'
import http, { getApiErrorMessage } from '../api/http'

const $q = useQuasar()
const activeTab = ref('schedule')
const statusFilter = ref('all')

const loading = ref(false)
const saving = ref(false)
const loadingRuns = ref(false)
const runningManual = ref(false)
const runningLocal = ref(false)
const runningDb = ref(false)
const testingDbPath = ref(false)
const testingDrive = ref(false)
const testingMail = ref(false)

const showArchivePassword = ref(false)
const showClientId = ref(false)
const showClientSecret = ref(false)
const showRefreshToken = ref(false)

const runs = ref([])
const runDialogOpen = ref(false)
const selectedRun = ref(null)
const restoreTestOpen = ref(false)
const restoreTestLoading = ref(false)
const restoreTestResult = ref(null)
const nextBackupCountdown = ref('')
let countdownTimer = null

const frequencyOptions = [
  { label: 'Toutes les heures', value: 'hourly' },
  { label: 'Toutes les 2 heures', value: 'every_2_hours' },
  { label: 'Toutes les 3 heures', value: 'every_3_hours' },
  { label: 'Toutes les 6 heures', value: 'every_6_hours' },
  { label: 'Toutes les 12 heures', value: 'every_12_hours' },
  { label: 'Tous les jours (heure fixe)', value: 'daily' },
  { label: 'Expression cron personnalisée', value: 'cron' },
]

function formatFrequencyLabel(value) {
  const opt = frequencyOptions.find((o) => o.value === value)
  return opt ? opt.label : 'Tous les jours'
}

const defaults = {
  enabled: false,
  daily_time: '02:00',
  schedule_frequency: 'daily',
  schedule_cron: '',
  retention_days: 30,
  filename_prefix: 'amh-backup',
  archive_password: '',
  archive_password_configured: false,
  archive_encryption: 'AES-256',
  local_path: '',
  auto_db_backup_path: '',
  auto_db_backup_retention_days: 30,
  auto_db_backup_compress: false,
  resolved_auto_db_backup_path: '',
  last_auto_db_backup: null,
  resolved_local_path: '',
  local_enabled: true,
  drive_enabled: false,
  oauth_configured: false,
  drive_ready: false,
  google_client_id: '',
  google_client_secret: '',
  google_refresh_token: '',
  notification_email: '',
  include_public_storage: true,
  include_private_storage: true,
  include_public_symlink: false,
  target_disks: ['backup_local'],
  target_labels: [],
  next_backup_at: null,
}

const form = reactive({ ...defaults })

const columns = [
  { name: 'status', label: 'Statut', align: 'left', field: 'status', sortable: true },
  { name: 'trigger', label: 'Type', align: 'left', field: 'trigger', sortable: true },
  { name: 'started_at', label: 'Date & Heure', align: 'left', field: 'started_at', sortable: true },
  { name: 'filename', label: 'Archive ZIP', align: 'left', field: 'filename' },
  { name: 'size_bytes', label: 'Taille', align: 'right', field: 'size_bytes', sortable: true },
  { name: 'requested_by', label: 'Initié par', align: 'left', field: 'requested_by' },
  { name: 'actions', label: 'Actions', align: 'right', field: 'id' },
]

const lastSuccessRun = computed(() => {
  return runs.value.find((r) => r.status === 'success') || null
})

const filteredRuns = computed(() => {
  if (statusFilter.value === 'all') return runs.value
  return runs.value.filter((r) => r.status === statusFilter.value)
})

// Groupes par mois-année (bucket = started_at) : même règle que la rotation
// backend — le mois en cours est en rotation (2 max), les mois précédents
// sont clôturés et conservés pour toujours.
const MOIS_LABELS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']

function cleMoisAnnee(valeur) {
  return new Date(valeur).toISOString().slice(0, 7) // ex. « 2026-10 »
}

const runsParMois = computed(() => {
  const groupes = new Map()
  for (const run of runs.value) {
    if (!run?.started_at) continue
    const key = cleMoisAnnee(run.started_at)
    const groupe = groupes.get(key) || { key, total: 0, success: 0 }
    groupe.total += 1
    if (run.status === 'success') groupe.success += 1
    groupes.set(key, groupe)
  }
  const moisCourant = cleMoisAnnee(new Date().toISOString())
  return [...groupes.values()]
    .sort((a, b) => (a.key < b.key ? 1 : -1))
    .map((groupe) => {
      const [annee, mois] = groupe.key.split('-')
      const numeroMois = Number(mois) - 1
      return {
        ...groupe,
        cloture: groupe.key !== moisCourant,
        label: `${MOIS_LABELS[numeroMois] ?? mois} ${annee}`,
      }
    })
})

const resumeRotation = computed(() => {
  const moisCourant = cleMoisAnnee(new Date().toISOString())
  const courant = runsParMois.value.find((g) => g.key === moisCourant)
  return {
    moisCount: runsParMois.value.length,
    totalKeeper: runsParMois.value.reduce((sum, g) => sum + (g.cloture ? g.total : Math.min(g.total, 2)), 0),
    rotationCourante: courant ? Math.min(courant.success, 2) : 0,
  }
})

let applyingSetting = false

function applySetting(data) {
  applyingSetting = true
  Object.assign(form, defaults, data || {})
  for (const key of Object.keys(defaults)) {
    if (form[key] === null || form[key] === undefined) {
      form[key] = typeof defaults[key] === 'boolean' ? false : ''
    }
  }
  startCountdown(true)
  Promise.resolve().then(() => {
    applyingSetting = false
  })
}

async function refreshAll() {
  await Promise.all([load(), loadRuns()])
  $q.notify({ type: 'info', message: 'Paramètres et historique actualisés avec succès.' })
}

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/super-admin/backup-settings')
    applySetting(data?.data)
    runs.value = Array.isArray(data?.runs) ? data.runs : []
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Impossible de charger la configuration backup.') })
  } finally {
    loading.value = false
  }
}

async function loadRuns() {
  loadingRuns.value = true
  try {
    const { data } = await http.get('/super-admin/backup-runs')
    runs.value = Array.isArray(data?.data) ? data.data : []
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Impossible de charger l\'historique backup.') })
  } finally {
    loadingRuns.value = false
  }
}

function appendBoolean(payload, key) {
  payload.append(key, form[key] ? '1' : '0')
}

function buildPayload() {
  const payload = new FormData()
  for (const key of [
    'daily_time',
    'schedule_frequency',
    'schedule_cron',
    'retention_days',
    'filename_prefix',
    'archive_password',
    'local_path',
    'auto_db_backup_path',
    'auto_db_backup_retention_days',
    'google_client_id',
    'google_client_secret',
    'google_refresh_token',
    'notification_email',
  ]) {
    payload.append(key, String(form[key] ?? '').trim())
  }
  for (const key of [
    'enabled',
    'auto_db_backup_compress',
    'local_enabled',
    'drive_enabled',
    'include_public_storage',
    'include_private_storage',
    'include_public_symlink',
  ]) {
    appendBoolean(payload, key)
  }

  return payload
}

async function save() {
  saving.value = true
  try {
    const { data } = await http.post('/super-admin/backup-settings', buildPayload())
    applySetting(data?.data)
    runs.value = Array.isArray(data?.runs) ? data.runs : runs.value
    $q.notify({ type: 'positive', icon: 'check_circle', message: data?.message || 'Configuration de sauvegarde enregistrée avec succès.' })
    return true
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Enregistrement de la configuration impossible.') })
    return false
  } finally {
    saving.value = false
  }
}

async function runManual() {
  runningManual.value = true
  try {
    const { data } = await http.post('/super-admin/backup-runs/manual')
    if (data?.data) {
      selectedRun.value = data.data
    }
    runs.value = Array.isArray(data?.runs) ? data.runs : runs.value
    $q.notify({ type: 'positive', icon: 'check_circle', message: data?.message || 'Sauvegarde complète terminée avec succès.' })
  } catch (error) {
    const responseData = error?.response?.data
    if (Array.isArray(responseData?.runs)) runs.value = responseData.runs
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Échec de la sauvegarde manuelle.') })
  } finally {
    runningManual.value = false
  }
}

async function runManualLocal() {
  runningLocal.value = true
  try {
    const { data } = await http.post('/super-admin/backup-runs/manual-local')
    if (data?.data) {
      selectedRun.value = data.data
    }
    runs.value = Array.isArray(data?.runs) ? data.runs : runs.value
    $q.notify({ type: 'positive', icon: 'check_circle', message: data?.message || 'Sauvegarde locale exclusive terminée.' })
  } catch (error) {
    const responseData = error?.response?.data
    if (Array.isArray(responseData?.runs)) runs.value = responseData.runs
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Échec de la sauvegarde locale.') })
  } finally {
    runningLocal.value = false
  }
}

async function testAutoDbPath() {
  testingDbPath.value = true
  try {
    const { data } = await http.post('/super-admin/backup-settings/test-db-path')
    $q.notify({ type: 'positive', icon: 'folder_open', message: data?.message || 'Dossier accessible.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Test du chemin impossible.') })
  } finally {
    testingDbPath.value = false
  }
}

async function runManualDb() {
  runningDb.value = true
  try {
    const { data } = await http.post('/super-admin/backup-runs/manual-db')
    if (data?.data) {
      selectedRun.value = data.data
    }
    runs.value = Array.isArray(data?.runs) ? data.runs : runs.value
    $q.notify({ type: 'positive', icon: 'check_circle', message: data?.message || 'Sauvegarde de la base terminée.' })
  } catch (error) {
    const responseData = error?.response?.data
    if (Array.isArray(responseData?.runs)) runs.value = responseData.runs
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Échec de la sauvegarde de la base.') })
  } finally {
    runningDb.value = false
  }
}

async function downloadRun(row) {
  try {
    const response = await http.get(`/super-admin/backup-runs/${row.id}/download`, {
      responseType: 'blob',
    })
    const url = URL.createObjectURL(new Blob([response.data], { type: 'application/octet-stream' }))
    const link = document.createElement('a')
    link.href = url
    link.download = row.filename || 'backup.zip'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    URL.revokeObjectURL(url)
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Téléchargement de l\'archive impossible.') })
  }
}

async function testRestore(row) {
  if (!row?.id) return
  restoreTestLoading.value = true
  restoreTestResult.value = null
  try {
    const { data } = await http.post(`/super-admin/backup-runs/${row.id}/test-restore`)
    restoreTestResult.value = data
    restoreTestOpen.value = true
  } catch (error) {
    restoreTestResult.value = error?.response?.data || {
      ok: false,
      message: getApiErrorMessage(error, 'Test de restauration impossible.'),
      checks: [],
      run: row,
    }
    restoreTestOpen.value = true
  } finally {
    restoreTestLoading.value = false
  }
}

async function deleteRun(row) {
  try {
    const { data } = await http.delete(`/super-admin/backup-runs/${row.id}`)
    runs.value = Array.isArray(data?.runs) ? data.runs : runs.value
    if (selectedRun.value?.id === row.id) {
      selectedRun.value = null
      runDialogOpen.value = false
    }
    $q.notify({ type: 'positive', icon: 'check_circle', message: data?.message || 'Archive supprimée avec succès.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Suppression impossible.') })
  }
}

function confirmDeleteRun(row) {
  $q.dialog({
    title: 'Supprimer cette sauvegarde ?',
    message: `Voulez-vous supprimer définitivement le fichier « <strong>${row.filename || '?'}</strong> » ?<br><span class="text-negative text-caption">Le fichier ZIP sera également effacé du stockage serveur.</span>`,
    html: true,
    cancel: { label: 'Annuler', flat: true },
    ok: { label: 'Supprimer', color: 'negative', unelevated: true },
    persistent: true,
  }).onOk(() => deleteRun(row))
}

async function testDrive() {
  testingDrive.value = true
  try {
    await http.post('/super-admin/backup-settings/test-drive')
    $q.notify({ type: 'positive', icon: 'cloud_done', message: 'Connexion Google Drive validée avec succès !' })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Échec du test de connexion Google Drive.') })
  } finally {
    testingDrive.value = false
  }
}

async function testMail() {
  testingMail.value = true
  try {
    const { data } = await http.post('/super-admin/backup-settings/test-mail')
    $q.notify({ type: 'positive', icon: 'mark_email_read', message: data?.message || 'Email de test envoyé : la notification d\'échec est opérationnelle.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, "Échec du test d'email de notification.") })
  } finally {
    testingMail.value = false
  }
}

function confirmClearField(key) {
  const labels = { google_client_id: 'Client ID', google_client_secret: 'Client Secret', google_refresh_token: 'Refresh Token' }
  const label = labels[key] || key
  $q.dialog({
    title: `Effacer ${label} ?`,
    message: `Voulez-vous supprimer définitivement la valeur enregistrée pour « <strong>${label}</strong> » ? Cette action est irréversible.`,
    html: true,
    cancel: { label: 'Annuler', flat: true },
    ok: { label: 'Effacer', color: 'negative', unelevated: true },
    persistent: true,
  }).onOk(() => clearField(key))
}

async function clearField(key) {
  try {
    const { data } = await http.post('/super-admin/backup-settings/clear-key', { key })
    form[key] = ''
    $q.notify({ type: 'positive', icon: 'check_circle', message: data?.message || `Identifiant effacé avec succès.` })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Impossible d\'effacer cet identifiant.') })
  }
}

function showRun(row) {
  selectedRun.value = row
  runDialogOpen.value = true
}

function statusColor(status) {
  if (status === 'success') return 'positive'
  if (status === 'failed') return 'negative'
  if (status === 'running') return 'warning'
  return 'grey-7'
}

function statusIcon(status) {
  if (status === 'success') return 'check_circle'
  if (status === 'failed') return 'cancel'
  if (status === 'running') return 'hourglass_empty'
  return 'help_outline'
}

function formatBytes(bytes) {
  const value = Number(bytes || 0)
  if (!value) return '-'
  if (value < 1024) return `${value} o`
  if (value < 1024 * 1024) return `${(value / 1024).toFixed(1)} Ko`
  if (value < 1024 * 1024 * 1024) return `${(value / (1024 * 1024)).toFixed(1)} Mo`
  return `${(value / (1024 * 1024 * 1024)).toFixed(2)} Go`
}

function formatDate(value) {
  if (!value) return '-'
  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'medium',
    timeStyle: 'medium',
  }).format(new Date(value))
}

function formatDateShort(value) {
  if (!value) return '-'
  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'short',
    timeStyle: 'short',
  }).format(new Date(value))
}

function startCountdown(useServerNext = true) {
  if (countdownTimer) clearInterval(countdownTimer)

  const freq = form.schedule_frequency || 'daily'
  const enabled = !!form.enabled
  if (!enabled) {
    nextBackupCountdown.value = ''
    return
  }

  function calcTarget() {
    // Préférer la date calculée par le serveur (source cohérente) après chargement/sauvegarde
    if (useServerNext && form.next_backup_at) {
      const serverTarget = new Date(form.next_backup_at)
      if (!Number.isNaN(serverTarget.getTime()) && serverTarget.getTime() > Date.now()) {
        return serverTarget
      }
    }

    if (freq === 'cron') return null

    const intervals = { hourly: 1, every_2_hours: 2, every_3_hours: 3, every_6_hours: 6, every_12_hours: 12 }
    if (intervals[freq]) {
      const interval = intervals[freq]
      const next = new Date()
      next.setMinutes(0, 0, 0)
      next.setHours(next.getHours() + interval)
      while (next.getTime() <= Date.now()) {
        next.setHours(next.getHours() + interval)
      }
      return next
    }

    const parts = String(form.daily_time || '02:00').split(':')
    const h = parseInt(parts[0], 10) || 0
    const m = parseInt(parts[1], 10) || 0
    const target = new Date()
    target.setHours(h, m, 0, 0)
    if (target.getTime() <= Date.now()) {
      target.setDate(target.getDate() + 1)
    }
    return target
  }

  let target = calcTarget()
  if (!target) {
    nextBackupCountdown.value = freq === 'cron' ? 'Cron personnalisé' : ''
    return
  }

  function tick() {
    const diff = target.getTime() - Date.now()
    if (diff <= 0) {
      target = calcTarget()
      if (!target) {
        nextBackupCountdown.value = freq === 'cron' ? 'Cron personnalisé' : ''
        return
      }
    }
    const safeDiff = Math.max(0, target.getTime() - Date.now())
    const h = Math.floor(safeDiff / 3600000)
    const mn = Math.floor((safeDiff % 3600000) / 60000)
    const s = Math.floor((safeDiff % 60000) / 1000)
    nextBackupCountdown.value = `${h}h ${mn}m ${s}s`
  }
  tick()
  countdownTimer = setInterval(tick, 1000)
}

watch(
  () => [form.enabled, form.schedule_frequency, form.daily_time, form.schedule_cron],
  () => {
    if (applyingSetting) return
    // recalcul local quand l'utilisateur modifie la planification
    startCountdown(false)
  },
)

onMounted(() => {
  load().catch(() => {})
})

onUnmounted(() => {
  if (countdownTimer) clearInterval(countdownTimer)
})
</script>

<style scoped>
.backup-admin-page {
  max-width: 1360px;
  margin: 0 auto;
}

/* Hero Card */
.backup-hero-card {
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

.backup-hero-title {
  font-size: 1.75rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
}

.backup-hero-sub {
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
.backup-tabs-wrapper {
  background: var(--bg-secondary, #f8fafc);
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  border-radius: 12px;
  padding: 4px;
}

.body--dark .backup-tabs-wrapper {
  background: rgba(30, 41, 59, 0.6);
  border-color: rgba(255, 255, 255, 0.08);
}

.backup-tab {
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

/* Scope Box */
.scope-box {
  padding: 14px 16px;
  border-radius: 10px;
  border: 1px solid rgba(0, 0, 0, 0.08);
  background: #f8fafc;
  transition: all 0.2s ease;
}

.body--dark .scope-box {
  background: rgba(15, 23, 42, 0.5);
  border-color: rgba(255, 255, 255, 0.08);
}

.scope-box--active {
  border-color: var(--q-primary);
  background: rgba(25, 118, 210, 0.03);
}

/* Resolved Path Box */
.resolved-path-box {
  padding: 12px 14px;
  border-radius: 8px;
  background: #f1f5f9;
  border: 1px dashed #cbd5e1;
}

.body--dark .resolved-path-box {
  background: #1e293b;
  border-color: rgba(255, 255, 255, 0.15);
}

.resolved-code {
  font-family: monospace;
  font-size: 0.85rem;
  color: var(--q-primary);
  background: transparent;
  word-break: break-all;
}

.next-run-box {
  border: 1px solid rgba(25, 118, 210, 0.16);
  background: rgba(25, 118, 210, 0.05);
  border-radius: 10px;
  padding: 10px 14px;
}

/* Action Cards */
.action-card {
  border-radius: 14px;
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  background: #ffffff;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.body--dark .action-card {
  background: rgba(30, 41, 59, 0.7);
  border-color: rgba(255, 255, 255, 0.08);
}

.action-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
}

.action-icon-circle {
  width: 56px;
  height: 56px;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.trigger-btn {
  border-radius: 8px;
  min-height: 44px;
}

/* Table */
.backup-table {
  border-radius: 0 0 14px 14px;
}

/* Detail dialog pre */
.backup-pre {
  max-height: 340px;
  overflow: auto;
  margin: 0;
  padding: 14px;
  border-radius: 8px;
  background: #0f172a;
  color: #38bdf8;
  font-family: monospace;
  font-size: 0.82rem;
  white-space: pre-wrap;
  word-break: break-word;
}

.stat-mini-box {
  padding: 10px 12px;
  border-radius: 8px;
  background: #f8fafc;
  border: 1px solid rgba(0, 0, 0, 0.06);
}

.body--dark .stat-mini-box {
  background: #1e293b;
  border-color: rgba(255, 255, 255, 0.08);
}
</style>
