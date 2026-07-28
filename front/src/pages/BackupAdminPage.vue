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
      v-if="form.drive_enabled && !form.oauth_configured"
      rounded
      class="bg-orange-1 text-orange-10"
    >
      Google Drive est active mais la configuration OAuth est incomplete. Renseignez les 3 champs ci-dessous.
    </q-banner>

    <div class="row q-col-gutter-md">
      <div class="col-12 col-lg-8">
        <q-card flat bordered>
          <q-card-section class="row items-center justify-between">
            <div>
              <div class="text-h6">Configuration automatique</div>
              <div class="text-caption text-grey-6">Spatie Laravel Backup + upload Google Drive si configure.</div>
            </div>
            <div class="row items-center q-gutter-sm">
              <q-chip v-if="nextBackupCountdown" outline icon="schedule" color="primary" text-color="primary" size="sm">
                Prochain backup : {{ nextBackupCountdown }}
              </q-chip>
              <q-toggle v-model="form.enabled" label="Backup auto actif" color="primary" />
            </div>
          </q-card-section>
          <q-separator />
          <q-card-section>
            <q-skeleton v-if="loading" type="rect" height="360px" />
            <div v-else class="row q-col-gutter-md">
              <div class="col-12 col-sm-4">
                <q-select
                  v-model="form.schedule_frequency"
                  :options="frequencyOptions"
                  emit-value
                  map-options
                  label="Frequence"
                  outlined
                  dense
                />
              </div>
              <div class="col-12 col-sm-4" v-if="form.schedule_frequency === 'daily'">
                <q-input v-model="form.daily_time" type="time" label="Heure quotidienne" outlined dense />
              </div>
              <div class="col-12 col-sm-4" v-if="form.schedule_frequency === 'cron'">
                <q-input v-model="form.schedule_cron" label="Expression cron" placeholder="Ex: 0 */2 * * *" outlined dense />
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
              <div class="col-12" v-if="form.target_labels?.length">
                <div class="row q-gutter-xs items-center">
                  <span class="text-caption text-grey-7">Destinations :</span>
                  <q-chip v-for="label in form.target_labels" :key="label" dense outline size="sm" color="primary">
                    {{ label }}
                  </q-chip>
                </div>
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
              <q-input v-model="form.google_client_id" label="Google client ID" outlined dense>
                <template #append>
                  <q-btn flat dense round icon="delete" color="negative" @click="confirmClearField('google_client_id')" />
                </template>
              </q-input>
            </div>
            <div class="col-12 col-md-4">
              <q-input v-model="form.google_client_secret" label="Google client secret" type="password" outlined dense>
                <template #append>
                  <q-btn flat dense round icon="delete" color="negative" @click="confirmClearField('google_client_secret')" />
                </template>
              </q-input>
            </div>
            <div class="col-12 col-md-4">
              <q-input v-model="form.google_refresh_token" label="Refresh token" type="password" outlined dense>
                <template #append>
                  <q-btn flat dense round icon="delete" color="negative" @click="confirmClearField('google_refresh_token')" />
                </template>
              </q-input>
            </div>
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
import { onMounted, onUnmounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import http, { getApiErrorMessage } from '../api/http'

const $q = useQuasar()
const loading = ref(false)
const saving = ref(false)
const loadingRuns = ref(false)
const runningManual = ref(false)
const runningLocal = ref(false)
const testingDrive = ref(false)
const runs = ref([])
const runDialogOpen = ref(false)
const selectedRun = ref(null)
const nextBackupCountdown = ref('')
let countdownTimer = null

const frequencyOptions = [
  { label: 'Toutes les heures', value: 'hourly' },
  { label: 'Toutes les 2 heures', value: 'every_2_hours' },
  { label: 'Toutes les 3 heures', value: 'every_3_hours' },
  { label: 'Toutes les 6 heures', value: 'every_6_hours' },
  { label: 'Toutes les 12 heures', value: 'every_12_hours' },
  { label: 'Tous les jours a', value: 'daily' },
  { label: 'Expression cron', value: 'cron' },
]

const defaults = {
  enabled: false,
  daily_time: '02:00',
  schedule_frequency: 'daily',
  schedule_cron: '',
  retention_days: 30,
  filename_prefix: 'amh-backup',
  local_path: '',
  resolved_local_path: '',
  local_enabled: true,
  drive_enabled: false,
  oauth_configured: false,
  drive_ready: false,
  google_client_id: '',
  google_client_secret: '',
  google_refresh_token: '',
  notification_email: 'a.elhaddad@uca.ac.ma',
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
  startCountdown()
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
    'schedule_frequency',
    'schedule_cron',
    'retention_days',
    'filename_prefix',
    'local_path',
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

  return payload
}

async function save() {
  saving.value = true
  try {
    const { data } = await http.post('/super-admin/backup-settings', buildPayload())
    applySetting(data?.data)
    runs.value = Array.isArray(data?.runs) ? data.runs : runs.value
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

function confirmClearField(key) {
  const labels = { google_client_id: 'Client ID', google_client_secret: 'Client secret', google_refresh_token: 'Refresh token' }
  const label = labels[key] || key
  $q.dialog({
    title: `Effacer ${label} ?`,
    message: `Voulez-vous effacer definitivement le champ « ${label} » ? Cette action est irreversible.`,
    cancel: 'Annuler',
    ok: 'Effacer',
    persistent: true,
  }).onOk(() => clearField(key))
}

async function clearField(key) {
  try {
    const { data } = await http.post('/super-admin/backup-settings/clear-key', { key })
    form[key] = ''
    $q.notify({ type: 'positive', message: data?.message || `Champ efface.` })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Impossible d effacer le champ.') })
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

function startCountdown() {
  if (countdownTimer) clearInterval(countdownTimer)
  if (!form.daily_time && form.schedule_frequency !== 'cron') {
    nextBackupCountdown.value = ''
    return
  }
  function calcTarget() {
    const freq = form.schedule_frequency || 'daily'
    if (freq === 'cron') {
      nextBackupCountdown.value = 'Expression cron personnalisee'
      return null
    }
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
    const parts = form.daily_time.split(':')
    const h = parseInt(parts[0], 10)
    const m = parseInt(parts[1], 10)
    const target = new Date()
    target.setHours(h, m, 0, 0)
    if (target.getTime() <= Date.now()) {
      target.setDate(target.getDate() + 1)
    }
    return target
  }
  let target = calcTarget()
  if (!target) return
  function tick() {
    const diff = target.getTime() - Date.now()
    if (diff <= 0) {
      target = calcTarget()
      if (!target) return
      tick()
      return
    }
    const h = Math.floor(diff / 3600000)
    const mn = Math.floor((diff % 3600000) / 60000)
    const s = Math.floor((diff % 60000) / 1000)
    nextBackupCountdown.value = `${h}h ${mn}m ${s}s`
  }
  tick()
  countdownTimer = setInterval(tick, 1000)
}

onMounted(() => {
  load().catch(() => {})
})

onUnmounted(() => {
  if (countdownTimer) clearInterval(countdownTimer)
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
</style>
