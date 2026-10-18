<template>
  <div class="tachygraphes-page">
    <!-- En-tête de la page -->
    <div class="row items-center justify-between q-mb-md flex-wrap q-gutter-y-sm">
      <div class="row items-center q-gutter-sm">
        <q-avatar color="primary" text-color="white" icon="speed" size="42px" class="header-avatar" />
        <div>
          <div class="text-h6 text-weight-bold page-title">Chronotachygraphes</div>
          <div class="text-caption text-secondary">
            Référentiel des appareils chronotachygraphes, modèles, homologations et tensions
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
          :loading="loading"
          class="action-refresh-btn"
          @click="load"
        >
          <q-tooltip>Actualiser la liste</q-tooltip>
        </q-btn>
        <q-btn
          color="primary"
          icon="add"
          label="Nouveau"
          no-caps
          class="add-chrono-btn"
          @click="openModal(null)"
        >
          <q-tooltip>Enregistrer un nouveau chronotachygraphe</q-tooltip>
        </q-btn>
      </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="row q-col-gutter-sm q-mb-md">
      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Total Appareils</div>
              <div class="kpi-value text-primary">{{ rows.length }}</div>
            </div>
            <q-avatar color="primary" text-color="white" icon="av_timer" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Marques Référencées</div>
              <div class="kpi-value text-info">{{ uniqueMarquesCount }}</div>
            </div>
            <q-avatar color="info" text-color="white" icon="business" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Appareils 24V</div>
              <div class="kpi-value text-amber-9">{{ voltage24Count }}</div>
            </div>
            <q-avatar color="warning" text-color="white" icon="bolt" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Appareils 12V</div>
              <div class="kpi-value text-positive">{{ voltage12Count }}</div>
            </div>
            <q-avatar color="positive" text-color="white" icon="battery_charging_full" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Filter & Search Bar -->
    <q-card flat bordered class="chrono-filter-card q-mb-md">
      <q-card-section class="q-py-sm q-px-md">
        <div class="row items-center justify-between q-col-gutter-sm">
          <div class="col-12 col-md-8 row items-center q-col-gutter-sm">
            <div class="col-12 col-sm-7">
              <q-input
                v-model="search"
                dense
                outlined
                clearable
                placeholder="Rechercher marque, modèle, n° série, homologation..."
                class="filter-search-input"
              >
                <template #prepend>
                  <q-icon name="search" color="grey-6" />
                </template>
              </q-input>
            </div>

            <div class="col-12 col-sm-5">
              <q-select
                v-model="voltageFilter"
                :options="voltageFilterOptions"
                outlined
                dense
                emit-value
                map-options
                label="Filtrer par tension"
              >
                <template #prepend>
                  <q-icon name="bolt" color="grey-6" />
                </template>
              </q-select>
            </div>
          </div>

          <div class="col-auto row items-center q-gutter-sm">
            <q-badge color="grey-3" text-color="grey-9" class="q-pa-xs q-px-sm text-caption result-count-badge">
              {{ filteredRows.length }} appareil(s)
            </q-badge>
            <q-btn
              v-if="search || voltageFilter"
              flat
              dense
              color="negative"
              size="sm"
              icon="clear"
              label="Effacer"
              no-caps
              @click="clearFilters"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Tableau Moderne -->
    <q-card flat bordered class="chrono-table-card">
      <q-table
        flat
        :rows="filteredRows"
        :columns="cols"
        row-key="id"
        :loading="loading"
        :pagination="initialPagination"
        class="chrono-table"
      >
        <!-- Cellule Marque -->
        <template #body-cell-marque="p">
          <q-td :props="p">
            <div class="text-weight-bold cv-up text-primary">{{ p.row.marque || '—' }}</div>
          </q-td>
        </template>

        <!-- Cellule Modèle -->
        <template #body-cell-modele="p">
          <q-td :props="p">
            <div class="text-body2 text-weight-medium">{{ p.row.type_modele || '—' }}</div>
          </q-td>
        </template>

        <!-- Cellule N° Série -->
        <template #body-cell-serie="p">
          <q-td :props="p">
            <span class="serie-badge">{{ p.row.numero_serie || '—' }}</span>
          </q-td>
        </template>

        <!-- Cellule Homologation -->
        <template #body-cell-homo="p">
          <q-td :props="p">
            <q-badge v-if="p.row.numero_homologation" color="primary" outline class="homo-badge">
              {{ p.row.numero_homologation }}
            </q-badge>
            <span v-else class="text-grey-5">—</span>
          </q-td>
        </template>

        <!-- Cellule Année -->
        <template #body-cell-annee="p">
          <q-td :props="p">
            <span v-if="p.row.annee_fabrication" class="row items-center no-wrap q-gutter-xs text-caption">
              <q-icon name="calendar_today" size="13px" color="grey-6" />
              <span>{{ p.row.annee_fabrication }}</span>
            </span>
            <span v-else class="text-grey-5">—</span>
          </q-td>
        </template>

        <!-- Cellule Vmax -->
        <template #body-cell-vmax="p">
          <q-td :props="p">
            <q-badge v-if="p.row.v_max" color="grey-2" text-color="grey-9" class="q-py-xs q-px-sm text-weight-bold">
              <q-icon name="speed" size="13px" class="q-mr-xs text-primary" />
              {{ p.row.v_max }} km/h
            </q-badge>
            <span v-else class="text-grey-5">—</span>
          </q-td>
        </template>

        <!-- Cellule Tension -->
        <template #body-cell-volt="p">
          <q-td :props="p">
            <q-badge
              v-if="p.row.voltage"
              :color="p.row.voltage === '24V' ? 'amber-9' : 'info'"
              text-color="white"
              class="q-py-xs q-px-sm text-weight-bold"
            >
              <q-icon name="bolt" size="13px" class="q-mr-xs" />
              {{ p.row.voltage }}
            </q-badge>
            <span v-else class="text-grey-5">—</span>
          </q-td>
        </template>

        <!-- Cellule Actions -->
        <template #body-cell-actions="p">
          <q-td :props="p">
            <div class="row no-wrap items-center justify-end q-gutter-xs">
              <q-btn
                dense
                flat
                round
                icon="edit"
                color="primary"
                size="sm"
                @click="openModal(p.row)"
              >
                <q-tooltip>Modifier ce chronotachygraphe</q-tooltip>
              </q-btn>
              <q-btn
                dense
                flat
                round
                icon="delete_outline"
                color="negative"
                size="sm"
                @click="remove(p.row)"
              >
                <q-tooltip>Supprimer ce chronotachygraphe</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>

        <!-- État vide -->
        <template #no-data>
          <div class="full-width text-center q-pa-xl text-grey-7">
            <q-avatar size="48px" color="grey-3" text-color="grey-6" icon="speed" class="q-mb-sm" />
            <div class="text-subtitle1 text-weight-bold">Aucun chronotachygraphe trouvé</div>
            <div class="text-caption text-secondary q-mb-md">
              {{ search || voltageFilter ? 'Aucun résultat ne correspond à vos filtres.' : 'Aucun appareil enregistré dans la base.' }}
            </div>
            <q-btn
              v-if="search || voltageFilter"
              flat
              color="primary"
              label="Réinitialiser les filtres"
              no-caps
              @click="clearFilters"
            />
            <q-btn
              v-else
              color="primary"
              icon="add"
              label="Ajouter un chronotachygraphe"
              no-caps
              @click="openModal(null)"
            />
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Modal Formulaire -->
    <ModalForm
      v-model="modal"
      :title="editId ? 'Modifier chronotachygraphe' : 'Nouveau chronotachygraphe'"
      @submit="save"
      :loading="saving"
    >
      <div class="row q-col-gutter-sm">
        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.marque"
            outlined
            dense
            label="Marque *"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="business" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.type_modele"
            outlined
            dense
            label="Type / Modèle"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="devices" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.numero_serie"
            outlined
            dense
            label="N° de série"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="tag" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.numero_homologation"
            outlined
            dense
            label="N° d'homologation"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="verified" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model.number="form.annee_fabrication"
            type="number"
            outlined
            dense
            label="Année de fabrication"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="calendar_today" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model.number="form.v_max"
            type="number"
            outlined
            dense
            label="Vitesse maximale (Vmax km/h)"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="speed" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12">
          <q-select
            v-model="form.voltage"
            :options="['12V', '24V']"
            outlined
            dense
            label="Tension électrique"
            clearable
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="bolt" size="18px" color="grey-6" />
            </template>
          </q-select>
        </div>
      </div>
    </ModalForm>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, defineAsyncComponent } from 'vue'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { useNotificationStore } from '../stores/notification'
import { useDataRefreshListener } from '../composables/useDataRefreshListener'
import LazyModalLoader from '../components/ui/LazyModalLoader.vue'

const ModalForm = defineAsyncComponent({
  loader: () => import('../components/ui/ModalForm.vue'),
  delay: 0,
  timeout: 10000,
  loadingComponent: LazyModalLoader,
})

const $q = useQuasar()
const notify = useNotificationStore()

const rows = ref([])
const loading = ref(false)
const modal = ref(false)
const saving = ref(false)
const editId = ref(null)
const form = ref({})

const search = ref('')
const voltageFilter = ref('')

const voltageFilterOptions = [
  { label: 'Toutes les tensions', value: '' },
  { label: '12V', value: '12V' },
  { label: '24V', value: '24V' },
]

const initialPagination = {
  sortBy: 'marque',
  descending: false,
  page: 1,
  rowsPerPage: 15,
}

const cols = [
  { name: 'marque', label: 'Marque', field: 'marque', align: 'left', sortable: true },
  { name: 'modele', label: 'Modèle', field: 'type_modele', align: 'left', sortable: true },
  { name: 'serie', label: 'N° série', field: 'numero_serie', align: 'left', sortable: true },
  { name: 'annee', label: 'Année', field: 'annee_fabrication', align: 'left', sortable: true },
  { name: 'homo', label: 'Homologation', field: 'numero_homologation', align: 'left' },
  { name: 'vmax', label: 'Vmax', field: 'v_max', align: 'left', sortable: true },
  { name: 'volt', label: 'Tension', field: 'voltage', align: 'left', sortable: true },
  { name: 'actions', label: 'Actions', field: 'id', align: 'right' },
]

// KPI Computations
const uniqueMarquesCount = computed(() => {
  const set = new Set()
  for (const r of rows.value) {
    const m = (r.marque || '').trim().toLowerCase()
    if (m) set.add(m)
  }
  return set.size
})

const voltage24Count = computed(() => {
  return rows.value.filter((r) => String(r.voltage || '').toUpperCase() === '24V').length
})

const voltage12Count = computed(() => {
  return rows.value.filter((r) => String(r.voltage || '').toUpperCase() === '12V').length
})

// Filtrage
const filteredRows = computed(() => {
  let list = rows.value
  const q = search.value.trim().toLowerCase()
  if (q) {
    list = list.filter((r) => {
      const marque = (r.marque || '').toLowerCase()
      const modele = (r.type_modele || '').toLowerCase()
      const serie = (r.numero_serie || '').toLowerCase()
      const homo = (r.numero_homologation || '').toLowerCase()
      const annee = String(r.annee_fabrication || '')
      return marque.includes(q) || modele.includes(q) || serie.includes(q) || homo.includes(q) || annee.includes(q)
    })
  }

  if (voltageFilter.value) {
    list = list.filter((r) => String(r.voltage || '').toUpperCase() === voltageFilter.value.toUpperCase())
  }

  return list
})

function clearFilters() {
  search.value = ''
  voltageFilter.value = ''
}

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/chronotachygraphes', { params: { per_page: 500 } })
    rows.value = data.data || []
  } finally {
    loading.value = false
  }
}

function openModal(row) {
  editId.value = row?.id || null
  form.value = row
    ? { ...row }
    : {
        marque: '',
        type_modele: '',
        numero_serie: '',
        annee_fabrication: null,
        numero_homologation: '',
        v_max: null,
        voltage: null,
      }
  modal.value = true
}

async function save() {
  saving.value = true
  try {
    if (editId.value) {
      await http.put(`/chronotachygraphes/${editId.value}`, form.value)
      notify.success('Chronotachygraphe mis à jour avec succès.')
    } else {
      await http.post('/chronotachygraphes', form.value)
      notify.success('Chronotachygraphe enregistré avec succès.')
    }
    modal.value = false
    await load()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur lors de l\'enregistrement.')
  } finally {
    saving.value = false
  }
}

function remove(row) {
  const nom = [row.marque, row.type_modele].filter(Boolean).join(' ') || `ID ${row.id}`
  $q.dialog({
    title: 'Supprimer ce chronotachygraphe ?',
    message: `Confirmer la suppression définitive de « ${nom} » ? Cette action est irréversible.`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/chronotachygraphes/${row.id}`)
      notify.success('Chronotachygraphe supprimé avec succès.')
      await load()
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Erreur lors de la suppression.')
    }
  })
}

onMounted(load)
useDataRefreshListener(load)
</script>

<style scoped lang="scss">
.tachygraphes-page {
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

.add-chrono-btn {
  font-weight: 600;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(249, 115, 22, 0.25);
}

.action-refresh-btn {
  transition: transform 0.2s ease;
  &:hover {
    transform: rotate(45deg);
  }
}

/* KPI Cards */
.kpi-card {
  background: var(--bg-secondary);
  border-color: var(--border);
  border-radius: 10px;
  transition: transform 0.15s ease, box-shadow 0.15s ease;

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

/* Filter Card */
.chrono-filter-card {
  background: var(--bg-secondary);
  border-color: var(--border);
  border-radius: 10px;
}

.result-count-badge {
  border-radius: 6px;
  font-weight: 600;
}

/* Table Card */
.chrono-table-card {
  background: var(--bg-secondary);
  border-color: var(--border);
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
}

.chrono-table {
  background: transparent;

  :deep(thead tr) {
    background: var(--bg-hover, #f8fafc);
  }

  :deep(thead th) {
    font-size: 0.76rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--text-secondary);
    padding: 12px 16px;
    border-bottom: 1px solid var(--border);
  }

  :deep(tbody td) {
    padding: 10px 16px;
    font-size: 0.86rem;
    color: var(--text-primary);
    border-bottom: 1px solid var(--border);
  }

  :deep(tbody tr:hover) {
    background: var(--bg-hover, #f1f5f9) !important;
  }
}

.serie-badge {
  display: inline-flex;
  align-items: center;
  padding: 2px 7px;
  background: var(--bg-hover, #f8fafc);
  border: 1px solid var(--border, #cbd5e1);
  border-radius: 5px;
  font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
  font-weight: 600;
  font-size: 0.8rem;
  letter-spacing: 0.03em;
  color: var(--text-primary);
}

.homo-badge {
  font-size: 0.75rem;
  font-weight: 600;
  border-radius: 6px;
}

.cv-up {
  text-transform: uppercase;
}
</style>
