<template>
  <div class="row items-center q-mb-md">
    <div class="text-h5 col">Chronotachygraphes</div>
    <q-btn color="primary" icon="add" label="Nouveau" @click="openModal(null)">
      <q-tooltip>Enregistrer un nouveau chronotachygraphe</q-tooltip>
    </q-btn>
  </div>
  <q-table flat bordered :rows="rows" :columns="cols" row-key="id" :loading="loading">
    <template #body-cell-actions="p">
      <q-td :props="p">
        <q-btn dense flat icon="edit" @click="openModal(p.row)">
          <q-tooltip>Modifier ce chronotachygraphe</q-tooltip>
        </q-btn>
        <q-btn dense flat icon="delete" color="negative" @click="remove(p.row)">
          <q-tooltip>Supprimer ce chronotachygraphe</q-tooltip>
        </q-btn>
      </q-td>
    </template>
  </q-table>

  <ModalForm v-model="modal" title="Chronotachygraphe" @submit="save" :loading="saving">
    <q-input v-model="form.marque" outlined dense label="Marque" class="q-mb-sm" />
    <q-input v-model="form.type_modele" outlined dense label="Modèle" class="q-mb-sm" />
    <q-input v-model="form.numero_serie" outlined dense label="N° série" class="q-mb-sm" />
    <q-input v-model.number="form.annee_fabrication" type="number" outlined dense label="Année" class="q-mb-sm" />
    <q-input v-model="form.numero_homologation" outlined dense label="N° homologation" class="q-mb-sm" />
    <q-input v-model.number="form.v_max" type="number" outlined dense label="Vmax" class="q-mb-sm" />
    <q-select v-model="form.voltage" :options="['12V', '24V']" outlined dense label="Tension" clearable class="q-mb-sm" />
  </ModalForm>
</template>

<script setup>
import { ref, onMounted, defineAsyncComponent } from 'vue'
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

const notify = useNotificationStore()
const rows = ref([])
const loading = ref(false)
const modal = ref(false)
const saving = ref(false)
const editId = ref(null)
const form = ref({})

const cols = [
  { name: 'marque', label: 'Marque', field: 'marque', align: 'left' },
  { name: 'modele', label: 'Modèle', field: 'type_modele', align: 'left' },
  { name: 'serie', label: 'N° série', field: 'numero_serie', align: 'left' },
  { name: 'annee', label: 'Année', field: 'annee_fabrication', align: 'left' },
  { name: 'homo', label: 'Homologation', field: 'numero_homologation', align: 'left' },
  { name: 'vmax', label: 'Vmax', field: 'v_max', align: 'left' },
  { name: 'volt', label: 'Tension', field: 'voltage', align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/chronotachygraphes', { params: { per_page: 200 } })
    rows.value = data.data || []
  } finally {
    loading.value = false
  }
}

function openModal(row) {
  editId.value = row?.id || null
  form.value = row ? { ...row } : { marque: '', type_modele: '', numero_serie: '', annee_fabrication: null, numero_homologation: '', v_max: null, voltage: null }
  modal.value = true
}

async function save() {
  saving.value = true
  try {
    if (editId.value) await http.put(`/chronotachygraphes/${editId.value}`, form.value)
    else await http.post('/chronotachygraphes', form.value)
    notify.success('Enregistré')
    modal.value = false
    await load()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    saving.value = false
  }
}

async function remove(row) {
  if (!confirm('Supprimer ?')) return
  try {
    await http.delete(`/chronotachygraphes/${row.id}`)
    notify.success('Supprimé')
    await load()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  }
}

onMounted(load)
useDataRefreshListener(load)
</script>
