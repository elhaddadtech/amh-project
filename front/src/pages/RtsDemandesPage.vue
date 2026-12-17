<template>
  <div class="rts-demandes-page">
    <div class="row items-center q-mb-md">
      <div class="col">
        <div class="text-h5">Demandes à valider</div>
        <div class="text-caption text-grey-7">
          Demandes affectées au RTC connecté, en attente de validation.
        </div>
      </div>
      <q-btn flat round dense icon="refresh" :loading="loading" @click="load()">
        <q-tooltip>Actualiser la liste</q-tooltip>
      </q-btn>
    </div>

    <div class="row q-col-gutter-md items-end q-mb-md">
      <q-input
        v-model="q"
        class="col-12 col-md-4"
        dense
        outlined
        clearable
        label="Recherche"
        placeholder="N° ODS, certificat, immatriculation, propriétaire…"
        @keyup.enter="onSearch"
      >
        <template #prepend>
          <q-icon name="search" />
        </template>
      </q-input>
      <div class="col-auto">
        <q-btn unelevated color="primary" label="Rechercher" @click="onSearch" />
      </div>
    </div>

    <q-table
      :rows="rows"
      :columns="columns"
      row-key="id"
      flat
      bordered
      :loading="loading"
      :pagination="pagination"
      :rows-per-page-options="[15, 30, 50]"
      @request="onRequest"
    >
      <template #body-cell-ods="props">
        <q-td :props="props">{{ props.row.ods }}</q-td>
      </template>

      <template #body-cell-affectation="props">
        <q-td :props="props">
          <q-badge v-if="rowAssignedToMe(props.row)" color="primary">Affectée à vous</q-badge>
          <q-badge v-else-if="!props.row.assigned_to" color="grey-6">Non affectée</q-badge>
          <q-badge v-else color="grey-8">{{ props.row.assigned_user?.nom || 'Autre RTC' }}</q-badge>
        </q-td>
      </template>

      <template #body-cell-actions="props">
        <q-td :props="props" class="text-right">
          <q-btn
            dense
            unelevated
            color="primary"
            icon="fact_check"
            label="Vérifier"
            no-caps
            @click.stop="openAudit(props.row)"
          />
        </q-td>
      </template>

      <template #no-data>
        <div class="full-width row flex-center q-pa-lg text-grey-7">
          Aucune demande en attente de validation.
        </div>
      </template>
    </q-table>

    <RtsAuditDemandeModal
      v-model="auditOpen"
      :demande-id="auditDemandeId"
      @updated="load()"
    />

    <DemandeApercuModal
      v-model="detailOpen"
      :demande-id="detailDemandeId"
      @updated="load()"
    />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useQuasar } from 'quasar'
import http, { getApiErrorMessage } from '../api/http'
import { useAuthStore } from '../stores/auth'
import { useDemandeStore } from '../stores/demande'
import RtsAuditDemandeModal from '../components/demande/RtsAuditDemandeModal.vue'
import DemandeApercuModal from '../components/demande/DemandeApercuModal.vue'
import {
  demandeNumeroOrdreServiceAffiche,
  displayUpperText,
  formatDateFr,
  proprietaireColonneListe,
} from '../utils/demandeListDisplay'

const $q = useQuasar()
const authStore = useAuthStore()
const demandeStore = useDemandeStore()

const rows = ref([])
const loading = ref(false)
const q = ref('')
const appliedQuery = ref('')
const pagination = ref({ page: 1, rowsPerPage: 15, rowsNumber: 0 })

const auditOpen = ref(false)
const auditDemandeId = ref(null)
const detailOpen = ref(false)
const detailDemandeId = ref(null)

const columns = [
  { name: 'ods', label: 'N° ODS', field: (r) => demandeNumeroOrdreServiceAffiche(r), align: 'left' },
  { name: 'date', label: 'Date', field: (r) => formatDateFr(r.date_demande), align: 'left' },
  { name: 'immatr', label: 'Immatr', field: (r) => displayUpperText(r.vehicule?.immatriculation), align: 'left' },
  { name: 'proprietaire', label: 'Propriétaire', field: (r) => proprietaireColonneListe(r), align: 'left' },
  { name: 'type', label: 'Type', field: (r) => r.demande_type?.code || '—', align: 'left' },
  { name: 'affectation', label: 'Affectation', field: () => '', align: 'left' },
  { name: 'actions', label: 'Actions', field: 'id', align: 'right' },
]

function rowAssignedToMe(row) {
  const me = authStore.user?.id
  const assignedId = row?.assigned_user?.id ?? row?.assigned_to
  return assignedId != null && Number(assignedId) === Number(me)
}

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/demandes', {
      params: {
        tab: 'toutes',
        scope: 'rtc_miennes',
        statut: 'en_attente_validation_rts',
        q: appliedQuery.value || undefined,
        page: pagination.value.page,
        per_page: pagination.value.rowsPerPage,
      },
    })
    rows.value = (data.data ?? []).map((row) => ({
      ...row,
      ods: demandeNumeroOrdreServiceAffiche(row),
    }))
    pagination.value.rowsNumber = data.meta?.total ?? rows.value.length
  } catch (e) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(e, 'Impossible de charger les demandes.') })
  } finally {
    loading.value = false
  }
}

function onSearch() {
  appliedQuery.value = String(q.value || '').trim()
  pagination.value.page = 1
  load()
}

function onRequest(requestProp) {
  pagination.value.page = requestProp.pagination.page
  pagination.value.rowsPerPage = requestProp.pagination.rowsPerPage
  load()
}

function isAutoRoutingDisabledError(e) {
  if (e?.response?.data?.code === 'AUTO_ROUTING_DISABLED') return true
  const message = String(e?.response?.data?.message || '')
  return message.includes('routage automatique est désactivé')
}

async function openAudit(row) {
  if (!row?.id) return
  if (!rowAssignedToMe(row)) {
    try {
      await demandeStore.prendre(row.id)
    } catch (e) {
      if (isAutoRoutingDisabledError(e)) {
        /* Routage auto désactivé : ouvrir le détail en consultation. */
        detailDemandeId.value = row.id
        detailOpen.value = true
        return
      }
      const status = e?.response?.status
      if (status === 422) {
        $q.notify({ type: 'warning', message: getApiErrorMessage(e, 'Cette demande vient d’être prise par un collègue.') })
      } else {
        $q.notify({ type: 'negative', message: getApiErrorMessage(e, 'Impossible de prendre cette demande.') })
      }
      await load()
      return
    }
  }
  auditDemandeId.value = row.id
  auditOpen.value = true
}

onMounted(load)
</script>

<style scoped>
.rts-demandes-page {
  color: var(--text-primary, #1f2937);
}
</style>
