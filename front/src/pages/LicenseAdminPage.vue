<template>
  <q-page class="q-pa-md column q-gutter-md">
    <q-card flat bordered>
      <q-card-section class="row items-center justify-between">
        <div class="text-h6">Gestion licence MAC</div>
        <q-badge
          :color="activated ? 'positive' : 'negative'"
          :label="activated ? 'SYSTÈME ACTIF' : 'SYSTÈME DÉSACTIVÉ'"
        />
      </q-card-section>
      <q-separator />
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-md-6">
            <q-input v-model="form.mac_address" label="Adresse MAC du PC cible" outlined />
          </div>
          <div class="col-12 col-md-6">
            <q-input v-model="form.notes" label="Notes" outlined />
          </div>
        </div>

        <div class="row q-col-gutter-md items-end">
          <div class="col-12 col-md-6">
            <q-btn
              label="Générer le sérial"
              icon="vpn_key"
              color="secondary"
              :loading="generatingSerial"
              :disable="!form.mac_address.trim()"
              @click="generateSerial"
            />
            <div v-if="generatedSerial" class="q-mt-sm">
              <q-input
                v-model="generatedSerial"
                label="Sérial généré (à transmettre pour ce PC)"
                outlined
                readonly
                dense
              />
              <q-btn flat dense color="primary" icon="content_copy" size="sm" @click="copySerial" />
            </div>
          </div>
          <div class="col-12 col-md-6">
            <q-toggle
              v-model="form.is_activated"
              label="Système activé (toutes les APIs autorisées)"
              color="primary"
            />
          </div>
        </div>

        <div v-if="currentSerial" class="q-mt-sm text-caption text-grey-7">
          Sérial actuel enregistré : <code>{{ currentSerial }}</code>
          <q-badge
            :color="serialValid ? 'positive' : 'negative'"
            :label="serialValid ? 'valide pour cette MAC' : 'invalide pour cette MAC'"
            class="q-ml-xs"
          />
        </div>

        <div class="q-mt-md q-pa-md rounded-borders" :class="machineMacMatches ? 'bg-positive text-white' : 'bg-negative text-white'">
          <div class="text-weight-medium">
            <q-icon :name="machineMacMatches ? 'check_circle' : 'cancel'" class="q-mr-xs" size="20px" />
            {{ machineMacMatches ? 'Cette machine correspond à la licence enregistrée.' : 'Cette machine ne correspond PAS à la licence enregistrée.' }}
          </div>
          <div class="q-mt-xs" style="font-size: 13px">
            MAC de la licence : <code class="text-white">{{ form.mac_address || '—' }}</code> —
            MAC détectées sur cette machine : <code class="text-white">{{ detectedMachineMacs.join(', ') || 'aucune détectée' }}</code>
          </div>
          <div v-if="!machineMacMatches" class="q-mt-xs" style="font-size: 13px">
            Saisis la vraie MAC de ce PC ci-dessus, puis « Générer le sérial » et « Enregistrer » pour déverrouiller le système.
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
          <q-separator />
          <q-toggle
            v-model="autoRoutingEnabled"
            label="Routage automatique des demandes (workflow auto)"
            color="primary"
            :disable="savingTerrain"
            @update:model-value="saveTerrainSettings({ routing: $event })"
          />
          <div class="text-caption text-grey-7">
            Valeur stockée dans <code>app_settings.auto_routing_enabled</code>.
            Activé : les demandes sont routées automatiquement vers les techniciens connectés
            (préemption au clic sur « Traiter »). Désactivé : le système fonctionne avec
            l'affectation manuelle existante (ADV / administrateur).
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
const generatingSerial = ref(false)
const loadingTerrain = ref(false)
const savingTerrain = ref(false)
const terrainReverificationRequired = ref(true)
const autoRoutingEnabled = ref(false)
const activated = ref(false)
const currentSerial = ref('')
const serialValid = ref(false)
const generatedSerial = ref('')
const machineMacMatches = ref(false)
const detectedMachineMacs = ref([])
const form = reactive({
  mac_address: '',
  notes: '',
  is_activated: false,
})

async function load() {
  const { data } = await http.get('/super-admin/license')
  form.mac_address = data?.data?.mac_address ?? ''
  form.notes = data?.data?.notes ?? ''
  form.is_activated = !!data?.data?.is_activated
  activated.value = form.is_activated
  currentSerial.value = data?.data?.serial ?? ''
  serialValid.value = !!data?.data?.serial_valid
  machineMacMatches.value = !!data?.data?.machine_mac_matches
  detectedMachineMacs.value = data?.data?.detected_machine_macs ?? []
}

async function generateSerial() {
  generatingSerial.value = true
  try {
    const { data } = await http.post('/super-admin/license/generate-serial', {
      mac_address: form.mac_address,
    })
    generatedSerial.value = data?.serial ?? ''
    $q.notify({ type: 'positive', message: 'Sérial généré.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Génération impossible.' })
  } finally {
    generatingSerial.value = false
  }
}

function copySerial() {
  if (!generatedSerial.value) return
  navigator.clipboard?.writeText(generatedSerial.value).then(() => {
    $q.notify({ type: 'positive', message: 'Sérial copié.' })
  })
}

async function loadTerrainSettings() {
  loadingTerrain.value = true
  try {
    const { data } = await http.get('/super-admin/app-settings/terrain')
    terrainReverificationRequired.value = data?.reverification_fiche_terrain !== false
    autoRoutingEnabled.value = data?.auto_routing_enabled === true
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
    })
    terrainReverificationRequired.value = data?.reverification_fiche_terrain !== false
    autoRoutingEnabled.value = data?.auto_routing_enabled === true
    if (typeof val === 'object' && val?.routing !== undefined) {
      $q.notify({
        type: 'positive',
        message: val.routing
          ? 'Routage automatique des demandes activé.'
          : 'Affectation manuelle activée (routage auto désactivé).',
      })
    } else {
      $q.notify({
        type: 'positive',
        message: val
          ? 'Re-vérification véhicule/chrono activée pour toutes les demandes.'
          : 'Mode kilométrage seul activé pour toutes les demandes.',
      })
    }
  } catch (error) {
    if (typeof val === 'object' && val?.routing !== undefined) {
      autoRoutingEnabled.value = !val.routing
    } else {
      terrainReverificationRequired.value = !val
    }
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
      is_activated: !!form.is_activated,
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
