<template>
  <q-page class="q-pa-md column q-gutter-md">
    <div class="row items-center justify-between q-gutter-sm">
      <div>
        <div class="text-h5 text-weight-bold">Backups systeme</div>
        <div class="text-caption text-grey-6">
          Base de donnees, photos clients, signatures, logos et dossiers storage sensibles.
        </div>
      </div>
      <div class="row q-gutter-sm">
        <q-btn outline color="primary" icon="refresh" label="Recharger" :loading="loading" @click="load" />
        <q-btn color="primary" icon="save" label="Enregistrer" :loading="saving" @click="save" />
      </div>
    </div>

    <q-banner rounded class="bg-blue-1 text-blue-10">
      Le backup automatique utilise l'heure ci-dessous. Pour que l'execution quotidienne parte toute seule, le scheduler Laravel doit tourner sur le serveur.
    </q-banner>

    <q-banner
      v-if="form.drive_enabled && form.drive_auth_type === 'service_account' && form.service_account_needs_shared_drive"
      rounded
      class="bg-orange-1 text-orange-10"
    >
      Le JSON service account ne peut pas uploader dans My Drive/root. Renseignez l'ID d'un dossier dans un Shared Drive ou passez en OAuth.
    </q-banner>

    <q-card
      v-if="form.drive_enabled && form.drive_auth_type === 'service_account'"
      flat
      bordered
      class="drive-help-card"
    >
      <q-card-section class="row items-start q-col-gutter-md">
        <div class="col-12 col-md-7">
          <div class="text-subtitle1 text-weight-bold">Erreur 403 storageQuotaExceeded : quoi faire ?</div>
          <div class="text-body2 text-grey-7 q-mt-xs">
            Un service account ne possede pas de quota Drive. Il doit ecrire dans un Drive partage, sinon Google refuse le fichier ZIP.
          </div>
          <ol class="drive-help-list">
            <li>Dans Google Drive, creez ou ouvrez un <strong>Drive partage</strong>.</li>
            <li>Ajoutez cet e-mail comme membre avec droit d'ecriture : <strong>{{ form.drive_account_email || 'client_email du JSON' }}</strong>.</li>
            <li>Dans ce Drive partage, creez/ouvrez le dossier backups, copiez son ID depuis l'URL, puis collez-le dans <strong>ID dossier Google Drive</strong>.</li>
            <li>Cliquez <strong>Enregistrer</strong>, puis <strong>Tester Google Drive</strong>.</li>
          </ol>
        </div>
        <div class="col-12 col-md-5">
          <div class="text-subtitle2 text-weight-bold">Solution plus simple</div>
          <div class="text-body2 text-grey-7 q-mt-xs">
            Choisissez <strong>OAuth refresh token</strong> pour uploader avec le quota du compte Drive utilisateur.
          </div>
          <div class="row q-gutter-sm q-mt-md">
            <q-btn
              outline
              dense
              color="primary"
              icon="open_in_new"
              label="Docs Shared Drive"
              href="https://developers.google.com/workspace/drive/api/guides/about-shareddrives"
              target="_blank"
            />
            <q-btn
              outline
              dense
              color="primary"
              icon="open_in_new"
              label="Delegation OAuth"
              href="http://support.google.com/a/answer/7281227"
              target="_blank"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <div class="row q-col-gutter-md">
      <div class="col-12 col-lg-8">
        <q-card flat bordered>
          <q-card-section class="row items-center justify-between">
            <div>
              <div class="text-h6">Configuration automatique</div>
              <div class="text-caption text-grey-6">Spatie Laravel Backup + upload Google Drive si configure.</div>
            </div>
            <q-toggle v-model="form.enabled" label="Backup auto actif" color="primary" />
          </q-card-section>
          <q-separator />
          <q-card-section>
            <q-skeleton v-if="loading" type="rect" height="360px" />
            <div v-else class="row q-col-gutter-md">
              <div class="col-12 col-sm-4">
                <q-input v-model="form.daily_time" type="time" label="Heure quotidienne" outlined dense />
              </div>
              <div class="col-12 col-sm-4">
                <q-input v-model.number="form.retention_days" type="number" min="1" max="365" label="Retention locale (jours)" outlined dense />
              </div>
              <div class="col-12 col-sm-4">
                <q-input v-model="form.filename_prefix" label="Prefixe fichier ZIP" outlined dense />
              </div>

              <div class="col-12">
                <q-separator />
              </div>

              <div class="col-12 col-sm-4">
                <q-toggle v-model="form.include_public_storage" label="Storage public" color="primary" />
              </div>
              <div class="col-12 col-sm-4">
                <q-toggle v-model="form.include_private_storage" label="Storage prive" color="primary" />
              </div>
              <div class="col-12 col-sm-4">
                <q-toggle v-model="form.include_public_symlink" label="Lien public/storage" color="primary" />
              </div>

              <div class="col-12">
                <q-separator />
              </div>

              <div class="col-12 col-md-4">
                <q-toggle v-model="form.local_enabled" label="Garder copie locale" color="primary" />
              </div>
              <div class="col-12 col-md-8">
                <q-input
                  v-model="form.local_path"
                  label="Dossier backup local"
                  hint="Vide = backend/storage/app/backups"
                  outlined
                  dense
                />
              </div>
              <div class="col-12">
                <div class="text-caption text-grey-6">Chemin resolu : {{ form.resolved_local_path || '-' }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-lg-4">
        <q-card flat bordered>
          <q-card-section>
            <div class="text-h6">Actions</div>
            <div class="text-caption text-grey-6">Backup manuel et controle rapide de Google Drive.</div>
          </q-card-section>
          <q-separator />
          <q-card-section class="column q-gutter-sm">
            <div class="row q-gutter-sm">
              <q-btn color="primary" icon="backup" label="Lancer backup" :loading="runningManual" @click="runManual" />
              <q-btn outline color="secondary" icon="backup" label="Local seulement" :loading="runningLocal" @click="runManualLocal" />
            </div>
            <q-btn outline color="primary" icon="cloud_done" label="Tester Google Drive" :loading="testingDrive" @click="testDrive" />
            <q-chip :color="form.drive_ready ? 'positive' : 'warning'" text-color="white" icon="cloud">
              Drive {{ form.drive_ready ? 'pret' : 'non pret' }}
            </q-chip>
            <q-chip color="grey-8" text-color="white" icon="storage">
              Disques : {{ (form.target_disks || []).join(', ') || 'backup_local' }}
            </q-chip>
            <div v-if="form.resolved_local_path" class="text-caption text-grey-6">
              Dossier local : {{ form.resolved_local_path }}
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <q-card flat bordered>
      <q-card-section class="row items-center justify-between">
        <div>
          <div class="text-h6">Google Drive</div>
          <div class="text-caption text-grey-6">
            Importez un JSON service account ou renseignez OAuth. Les champs OAuth vides ne remplacent pas les valeurs deja enregistrees.
          </div>
        </div>
        <q-toggle v-model="form.drive_enabled" label="Upload Drive actif" color="primary" />
      </q-card-section>
      <q-separator />
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-md-4">
            <q-select
              v-model="form.drive_auth_type"
              :options="driveAuthOptions"
              emit-value
              map-options
              label="Type d'authentification"
              outlined
              dense
            />
          </div>
          <div class="col-12 col-md-4">
            <q-input v-model="form.drive_account_email" label="E-mail Drive / service account" outlined dense />
          </div>
          <div class="col-12 col-md-4">
            <q-input v-model="form.drive_folder_id" label="ID dossier Google Drive" hint="root si vide" outlined dense />
          </div>

          <template v-if="form.drive_auth_type === 'service_account'">
            <div class="col-12 col-md-8">
              <q-file
                v-model="serviceAccountFile"
                label="JSON service account"
                accept=".json,.txt,application/json,text/plain"
                outlined
                dense
                clearable
              >
                <template #prepend>
                  <q-icon name="upload_file" />
                </template>
              </q-file>
            </div>
            <div class="col-12 col-md-4 flex items-center">
              <q-chip :color="form.drive_service_account_configured ? 'positive' : 'grey-7'" text-color="white" icon="verified">
                JSON {{ form.drive_service_account_configured ? 'enregistre' : 'non enregistre' }}
              </q-chip>
            </div>
          </template>

          <template v-else>
            <div class="col-12">
              <q-banner rounded class="bg-blue-1 text-blue-10">
                Ajoutez cette URL dans Google Cloud Console &gt; OAuth Client &gt; Authorized redirect URIs :
                <strong>{{ form.oauth_redirect_uri || '-' }}</strong>
              </q-banner>
            </div>
            <div class="col-12 col-md-4">
              <q-input v-model="form.google_client_id" label="Google client ID" outlined dense />
            </div>
            <div class="col-12 col-md-4">
              <q-input v-model="form.google_client_secret" label="Google client secret" type="password" outlined dense />
            </div>
            <div class="col-12 col-md-4">
              <q-input v-model="form.google_refresh_token" label="Refresh token" type="password" outlined dense />
            </div>
            <div class="col-12">
              <div class="row items-center q-gutter-sm">
                <q-chip :color="form.oauth_configured ? 'positive' : 'grey-7'" text-color="white" icon="verified">
                  OAuth {{ form.oauth_configured ? 'enregistre' : 'non enregistre' }}
                </q-chip>
                <q-btn
                  color="primary"
                  outline
                  icon="vpn_key"
                  label="Generer refresh token"
                  :loading="startingOauth"
                  @click="startOauth"
                />
              </div>
            </div>
          </template>

          <div class="col-12 col-md-6">
            <q-input v-model="form.notification_email" label="E-mail notifications backup" outlined dense />
          </div>
        </div>
      </q-card-section>
      <q-card-actions align="right">
        <q-btn color="primary" icon="save" label="Enregistrer configuration Drive" :loading="saving" @click="save" />
      </q-card-actions>
    </q-card>

    <q-card flat bordered>
      <q-card-section class="row items-center justify-between">
        <div>
          <div class="text-h6">Historique backup</div>
          <div class="text-caption text-grey-6">Dernieres executions automatiques et manuelles.</div>
        </div>
        <q-btn flat round icon="refresh" :loading="loadingRuns" @click="loadRuns">
          <q-tooltip>Recharger l'historique</q-tooltip>
        </q-btn>
      </q-card-section>
      <q-separator />
      <q-card-section>
        <q-table
          :rows="runs"
          :columns="columns"
          row-key="id"
          flat
          bordered
          dense
          :loading="loadingRuns"
          :pagination="{ rowsPerPage: 10 }"
          no-data-label="Aucun backup lance pour le moment."
        >
          <template #body-cell-status="props">
            <q-td :props="props">
              <q-chip dense :color="statusColor(props.row.status)" text-color="white">
                {{ props.row.status }}
              </q-chip>
            </q-td>
          </template>
          <template #body-cell-size_bytes="props">
            <q-td :props="props">{{ formatBytes(props.row.size_bytes) }}</q-td>
          </template>
          <template #body-cell-started_at="props">
            <q-td :props="props">{{ formatDate(props.row.started_at) }}</q-td>
          </template>
          <template #body-cell-requested_by="props">
            <q-td :props="props">{{ props.row.requested_by?.email || (props.row.trigger === 'auto' ? 'scheduler' : '-') }}</q-td>
          </template>
          <template #body-cell-actions="props">
            <q-td :props="props">
              <q-btn v-if="props.row.status === 'success' && props.row.filename" flat dense round icon="download" @click="downloadRun(props.row)">
                <q-tooltip>Telecharger le backup</q-tooltip>
              </q-btn>
              <q-btn flat dense round icon="visibility" @click="showRun(props.row)">
                <q-tooltip>Voir details</q-tooltip>
              </q-btn>
              <q-btn flat dense round icon="delete" color="negative" @click="confirmDeleteRun(props.row)">
                <q-tooltip>Supprimer</q-tooltip>
              </q-btn>
            </q-td>
          </template>
        </q-table>
      </q-card-section>
    </q-card>

    <q-dialog v-model="runDialogOpen">
      <q-card style="width: min(820px, 95vw); max-width: 95vw">
        <q-card-section class="row items-center justify-between">
          <div class="text-h6">Details backup #{{ selectedRun?.id }}</div>
          <q-btn flat round icon="close" v-close-popup />
        </q-card-section>
        <q-separator />
        <q-card-section v-if="selectedRun" class="column q-gutter-sm">
          <div><strong>Statut :</strong> {{ selectedRun.status }}</div>
          <div><strong>Message :</strong> {{ selectedRun.message || '-' }}</div>
          <div><strong>Fichier :</strong> {{ selectedRun.filename || '-' }}</div>
          <div><strong>Disques :</strong> {{ (selectedRun.target_disks || []).join(', ') || '-' }}</div>
          <div><strong>Debut :</strong> {{ formatDate(selectedRun.started_at) }}</div>
          <div><strong>Fin :</strong> {{ formatDate(selectedRun.finished_at) }}</div>
          <q-expansion-item v-if="selectedRun.metadata" icon="data_object" label="Metadonnees">
            <pre class="backup-pre">{{ JSON.stringify(selectedRun.metadata, null, 2) }}</pre>
          </q-expansion-item>
          <q-expansion-item v-if="selectedRun.output" icon="terminal" label="Sortie technique">
            <pre class="backup-pre">{{ selectedRun.output }}</pre>
          </q-expansion-item>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import http, { getApiErrorMessage } from '../api/http'

const $q = useQuasar()
const loading = ref(false)
const saving = ref(false)
const loadingRuns = ref(false)
const runningManual = ref(false)
const runningLocal = ref(false)
const testingDrive = ref(false)
const startingOauth = ref(false)
const serviceAccountFile = ref(null)
const runs = ref([])
const runDialogOpen = ref(false)
const selectedRun = ref(null)

const driveAuthOptions = [
  { label: 'Service account JSON', value: 'service_account' },
  { label: 'OAuth refresh token', value: 'oauth' },
]

const defaults = {
  enabled: false,
  daily_time: '02:00',
  retention_days: 30,
  filename_prefix: 'amh-backup',
  local_path: '',
  resolved_local_path: '',
  local_enabled: true,
  drive_enabled: false,
  drive_account_email: '',
  drive_folder_id: '',
  drive_auth_type: 'service_account',
  drive_service_account_configured: false,
  service_account_needs_shared_drive: true,
  oauth_configured: false,
  oauth_redirect_uri: '',
  drive_ready: false,
  google_client_id: '',
  google_client_secret: '',
  google_refresh_token: '',
  notification_email: 'a.elhaddad@uca.ac.ma',
  include_public_storage: true,
  include_private_storage: true,
  include_public_symlink: false,
  target_disks: ['backup_local'],
}

const form = reactive({ ...defaults })

const columns = [
  { name: 'status', label: 'Statut', align: 'left', field: 'status', sortable: true },
  { name: 'trigger', label: 'Type', align: 'left', field: 'trigger', sortable: true },
  { name: 'started_at', label: 'Date', align: 'left', field: 'started_at', sortable: true },
  { name: 'filename', label: 'Fichier', align: 'left', field: 'filename' },
  { name: 'size_bytes', label: 'Taille', align: 'right', field: 'size_bytes' },
  { name: 'requested_by', label: 'Lance par', align: 'left', field: 'requested_by' },
  { name: 'actions', label: 'Actions', align: 'right', field: 'id' },
]

function applySetting(data) {
  Object.assign(form, defaults, data || {})
  for (const key of Object.keys(defaults)) {
    if (form[key] === null || form[key] === undefined) {
      form[key] = typeof defaults[key] === 'boolean' ? false : ''
    }
  }
  form.google_client_id = ''
  form.google_client_secret = ''
  form.google_refresh_token = ''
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
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Impossible de charger l historique backup.') })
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
    'retention_days',
    'filename_prefix',
    'local_path',
    'drive_account_email',
    'drive_folder_id',
    'drive_auth_type',
    'google_client_id',
    'google_client_secret',
    'google_refresh_token',
    'notification_email',
  ]) {
    payload.append(key, String(form[key] ?? '').trim())
  }
  for (const key of [
    'enabled',
    'local_enabled',
    'drive_enabled',
    'include_public_storage',
    'include_private_storage',
    'include_public_symlink',
  ]) {
    appendBoolean(payload, key)
  }
  if (serviceAccountFile.value) {
    payload.append('service_account_json', serviceAccountFile.value)
  }

  return payload
}

async function save() {
  saving.value = true
  try {
    const { data } = await http.post('/super-admin/backup-settings', buildPayload())
    applySetting(data?.data)
    runs.value = Array.isArray(data?.runs) ? data.runs : runs.value
    serviceAccountFile.value = null
    $q.notify({ type: 'positive', message: data?.message || 'Configuration backup enregistree.' })
    return true
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Enregistrement backup impossible.') })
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
    $q.notify({ type: 'positive', message: data?.message || 'Backup manuel termine.' })
  } catch (error) {
    const responseData = error?.response?.data
    if (Array.isArray(responseData?.runs)) runs.value = responseData.runs
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Backup manuel impossible.') })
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
    $q.notify({ type: 'positive', message: data?.message || 'Backup local termine.' })
  } catch (error) {
    const responseData = error?.response?.data
    if (Array.isArray(responseData?.runs)) runs.value = responseData.runs
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Backup local impossible.') })
  } finally {
    runningLocal.value = false
  }
}

async function downloadRun(row) {
  try {
    const response = await http.get(`/super-admin/backup-runs/${row.id}/download`, {
      responseType: 'blob',
    })
    const url = URL.createObjectURL(new Blob([response.data], { type: 'application/zip' }))
    const link = document.createElement('a')
    link.href = url
    link.download = row.filename || 'backup.zip'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    URL.revokeObjectURL(url)
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Telechargement impossible.') })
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
    $q.notify({ type: 'positive', message: data?.message || 'Backup supprime.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Suppression impossible.') })
  }
}

function confirmDeleteRun(row) {
  $q.dialog({
    title: 'Supprimer le backup ?',
    message: `Supprimer definitivement «${row.filename || '?'}» ?<br>Le fichier ZIP sera aussi efface du disque.`,
    html: true,
    cancel: 'Annuler',
    ok: 'Supprimer',
    persistent: true,
  }).onOk(() => deleteRun(row))
}

async function testDrive() {
  testingDrive.value = true
  try {
    await http.post('/super-admin/backup-settings/test-drive')
    $q.notify({ type: 'positive', message: 'Connexion Google Drive validee.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Test Google Drive impossible.') })
  } finally {
    testingDrive.value = false
  }
}

async function startOauth() {
  startingOauth.value = true
  try {
    const saved = await save()
    if (!saved) return
    const { data } = await http.post('/super-admin/backup-settings/oauth/start')
    if (data?.authorization_url) {
      window.open(data.authorization_url, '_blank', 'noopener,noreferrer')
      $q.notify({
        type: 'info',
        message: 'Autorisation Google ouverte. Apres validation, revenez ici puis cliquez Recharger.',
        timeout: 7000,
      })
    }
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Generation OAuth impossible.') })
  } finally {
    startingOauth.value = false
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
    dateStyle: 'short',
    timeStyle: 'medium',
  }).format(new Date(value))
}

onMounted(() => {
  load().catch(() => {})
})
</script>

<style scoped>
.backup-pre {
  max-height: 360px;
  overflow: auto;
  margin: 0;
  padding: 12px;
  border-radius: 6px;
  background: rgba(15, 23, 42, 0.08);
  white-space: pre-wrap;
  word-break: break-word;
}

.body--dark .backup-pre {
  background: rgba(15, 23, 42, 0.6);
}

.drive-help-card {
  border-color: rgba(249, 115, 22, 0.55);
}

.drive-help-list {
  margin: 10px 0 0;
  padding-left: 20px;
}

.drive-help-list li + li {
  margin-top: 6px;
}
</style>
