<template>
  <q-page class="q-pa-md column q-gutter-md">
    <q-card flat bordered>
      <q-card-section class="text-h6">Gestion licence MAC</q-card-section>
      <q-separator />
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-md-6">
            <q-input v-model="form.mac_address" label="Adresse MAC" outlined />
          </div>
          <div class="col-12 col-md-6">
            <q-input v-model="form.notes" label="Notes" outlined />
          </div>
        </div>
      </q-card-section>
      <q-card-actions align="right">
        <q-btn color="primary" :loading="saving" label="Enregistrer" @click="save" />
      </q-card-actions>
    </q-card>

    <q-card flat bordered>
      <q-card-section class="text-h6">Paramètre terrain (app_settings)</q-card-section>
      <q-separator />
      <q-card-section>
        <q-skeleton v-if="loadingTerrain" type="rect" height="72px" />
        <div v-else class="column q-gutter-y-sm">
          <q-toggle
            v-model="terrainReverificationRequired"
            label="Re-vérification véhicule/chrono requise (installateur / vérificateur)"
            color="primary"
            :disable="savingTerrain"
            @update:model-value="saveTerrainSettings"
          />
          <div class="text-caption text-grey-7">
            Valeur stockée dans <code>app_settings.reverification_fiche_terrain_required</code>.
            Activé : re-saisie complète véhicule/chrono. Désactivé : seul le kilométrage est modifiable.
          </div>
          <q-spinner v-if="savingTerrain" color="primary" size="24px" />
        </div>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import http from '../api/http'

const $q = useQuasar()
const saving = ref(false)
const loadingTerrain = ref(false)
const savingTerrain = ref(false)
const terrainReverificationRequired = ref(true)
const form = reactive({
  mac_address: '',
  notes: '',
})

async function load() {
  const { data } = await http.get('/super-admin/license')
  form.mac_address = data?.data?.mac_address ?? ''
  form.notes = data?.data?.notes ?? ''
}

async function loadTerrainSettings() {
  loadingTerrain.value = true
  try {
    const { data } = await http.get('/super-admin/app-settings/terrain')
    terrainReverificationRequired.value = data?.reverification_fiche_terrain !== false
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
      reverification_fiche_terrain: !!val,
    })
    terrainReverificationRequired.value = data?.reverification_fiche_terrain !== false
    $q.notify({
      type: 'positive',
      message: val
        ? 'Re-vérification véhicule/chrono activée pour toutes les demandes.'
        : 'Mode kilométrage seul activé pour toutes les demandes.',
    })
  } catch (error) {
    terrainReverificationRequired.value = !val
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Enregistrement impossible.' })
  } finally {
    savingTerrain.value = false
  }
}

async function save() {
  saving.value = true
  try {
    await http.put('/super-admin/license', {
      mac_address: form.mac_address,
      notes: form.notes || null,
    })
    $q.notify({ type: 'positive', message: 'Licence MAC enregistrée.' })
    await load()
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Enregistrement impossible.' })
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  load().catch(() => {})
  loadTerrainSettings().catch(() => {})
})
</script>
