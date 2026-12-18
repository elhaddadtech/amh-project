<template>
  <q-page class="q-pa-md">
    <div class="row items-center justify-between q-mb-md">
      <div>
        <div class="text-h5">Journal d'audit</div>
        <div class="text-caption text-grey-7">Qui a modifié quoi et quand (créations, modifications, suppressions, connexions).</div>
      </div>
      <q-btn flat round icon="refresh" color="primary" :loading="loading" @click="load">
        <q-tooltip>Recharger</q-tooltip>
      </q-btn>
    </div>

    <div class="row q-col-gutter-sm q-mb-md">
      <q-input
        v-model="filters.q"
        class="col-12 col-sm-4"
        dense
        outlined
        clearable
        label="Recherche (utilisateur, description…)"
        @update:model-value="debouncedLoad"
      >
        <template #prepend><q-icon name="search" /></template>
      </q-input>
      <q-select
        v-model="filters.action"
        class="col-6 col-sm-2"
        dense
        outlined
        clearable
        emit-value
        map-options
        label="Action"
        :options="actionOptions"
        @update:model-value="load"
      />
      <q-select
        v-model="filters.model_type"
        class="col-6 col-sm-2"
        dense
        outlined
        clearable
        emit-value
        map-options
        label="Objet"
        :options="modelOptions"
        @update:model-value="load"
      />
      <AppDateField v-model="dateRange" class="col-12 col-sm-4" range label="Période" @update:model-value="load" />
    </div>

    <q-table
      flat
      bordered
      dense
      :rows="rows"
      :columns="columns"
      row-key="id"
      :loading="loading"
      :pagination="pagination"
      @request="onRequest"
    >
      <template #body-cell-created_at="props">
        <q-td :props="props">{{ formatDate(props.row.created_at) }}</q-td>
      </template>
      <template #body-cell-user="props">
        <q-td :props="props">
          <div>{{ props.row.user_nom || 'Système' }}</div>
          <div class="text-caption text-grey-7">{{ props.row.user_role || '—' }}</div>
        </q-td>
      </template>
      <template #body-cell-action="props">
        <q-td :props="props">
          <q-badge :color="actionColor(props.row.action)" text-color="white">{{ actionLabel(props.row.action) }}</q-badge>
        </q-td>
      </template>
      <template #body-cell-objet="props">
        <q-td :props="props">
          <span v-if="props.row.model_type">{{ props.row.model_type }} #{{ props.row.model_id }}</span>
          <span v-else class="text-grey-6">—</span>
        </q-td>
      </template>
      <template #body-cell-details="props">
        <q-td :props="props">
          <div>{{ props.row.description || '—' }}</div>
          <q-btn
            v-if="props.row.changes && Object.keys(props.row.changes).length"
            flat
            dense
            no-caps
            size="sm"
            color="primary"
            label="Détails"
            @click="showChanges(props.row)"
          />
        </q-td>
      </template>
    </q-table>

    <q-dialog v-model="changesDialog">
      <q-card style="min-width: 360px; max-width: 720px">
        <q-card-section class="text-subtitle1">Détails du changement</q-card-section>
        <q-separator />
        <q-card-section>
          <pre class="audit-pre">{{ JSON.stringify(selectedChanges, null, 2) }}</pre>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Fermer" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { debounce } from 'quasar'
import http from '../api/http'
import AppDateField from '../components/ui/AppDateField.vue'

const loading = ref(false)
const rows = ref([])
const pagination = ref({ page: 1, rowsPerPage: 25, rowsNumber: 0 })
const dateRange = ref(null)
const changesDialog = ref(false)
const selectedChanges = ref({})

const filters = reactive({ q: '', action: null, model_type: null })

const actionOptions = [
  { label: 'Création', value: 'created' },
  { label: 'Modification', value: 'updated' },
  { label: 'Suppression', value: 'deleted' },
  { label: 'Connexion', value: 'login' },
  { label: 'Déconnexion', value: 'logout' },
]
const modelOptions = [
  { label: 'Demande', value: 'Demande' },
  { label: 'Client', value: 'Client' },
  { label: 'Véhicule', value: 'Vehicule' },
  { label: 'Utilisateur', value: 'User' },
  { label: 'Intervention', value: 'Intervention' },
  { label: 'Sauvegarde', value: 'BackupSetting' },
]

const columns = [
  { name: 'created_at', label: 'Date', field: 'created_at', align: 'left' },
  { name: 'user', label: 'Utilisateur', field: 'user_nom', align: 'left' },
  { name: 'action', label: 'Action', field: 'action', align: 'left' },
  { name: 'objet', label: 'Objet', field: 'model_type', align: 'left' },
  { name: 'details', label: 'Description', field: 'description', align: 'left' },
]

function actionLabel(a) {
  const map = { created: 'Création', updated: 'Modification', deleted: 'Suppression', login: 'Connexion', logout: 'Déconnexion' }
  return map[a] || a
}
function actionColor(a) {
  const map = { created: 'positive', updated: 'primary', deleted: 'negative', login: 'teal', logout: 'grey-7' }
  return map[a] || 'grey-7'
}
function formatDate(v) {
  if (!v) return '—'
  const d = new Date(v)
  return Number.isNaN(d.getTime()) ? v : d.toLocaleString('fr-FR')
}
function showChanges(row) {
  selectedChanges.value = { objet: row.model_type ? `${row.model_type} #${row.model_id}` : null, ...row.changes }
  changesDialog.value = true
}

async function load() {
  loading.value = true
  try {
    const params = {
      q: filters.q || undefined,
      action: filters.action || undefined,
      model_type: filters.model_type || undefined,
      date_from: dateRange.value?.[0] || undefined,
      date_to: dateRange.value?.[1] || undefined,
      page: pagination.value.page,
      per_page: pagination.value.rowsPerPage,
    }
    const { data } = await http.get('/audit-logs', { params })
    rows.value = Array.isArray(data?.data) ? data.data : []
    pagination.value.rowsNumber = Number(data?.meta?.total ?? rows.value.length)
  } catch {
    rows.value = []
  } finally {
    loading.value = false
  }
}
const debouncedLoad = debounce(() => {
  pagination.value.page = 1
  load()
}, 300)

function onRequest(req) {
  pagination.value.page = req.pagination.page
  pagination.value.rowsPerPage = req.pagination.rowsPerPage
  load()
}

onMounted(load)
</script>

<style scoped>
.audit-pre {
  max-height: 50vh;
  overflow: auto;
  font-size: 12px;
  white-space: pre-wrap;
  word-break: break-word;
}
</style>
