<template>
  <q-page>
    <q-card flat bordered class="q-mb-md">
      <q-card-section class="row items-center justify-between">
        <div class="text-h6">IP détectée (temps réel)</div>
        <q-btn color="secondary" :loading="detectingIp" label="Détecter mon IP" @click="detectMyIp" />
      </q-card-section>
      <q-separator />
      <q-card-section>
        <div class="text-body1 q-mb-xs">
          <strong>IP principale:</strong> {{ detectedIp?.detected_ip || '—' }}
        </div>
        <div class="text-caption q-mb-sm">
          Chaîne Laravel: {{ detectedIp?.detected_ips_chain?.join(' -> ') || '—' }}
        </div>
        <div class="text-caption q-mb-xs">
          X-Forwarded-For: {{ detectedIp?.headers?.['x-forwarded-for'] || '—' }}
        </div>
        <div class="text-caption q-mb-xs">
          X-Real-IP: {{ detectedIp?.headers?.['x-real-ip'] || '—' }}
        </div>
        <div class="text-caption q-mb-xs">
          CF-Connecting-IP: {{ detectedIp?.headers?.['cf-connecting-ip'] || '—' }}
        </div>
        <div class="text-caption">
          REMOTE_ADDR: {{ detectedIp?.server?.remote_addr || '—' }}
        </div>
      </q-card-section>
    </q-card>

    <q-card flat bordered class="q-mb-md">
      <q-card-section class="text-h6">Ajouter une IP autorisée</q-card-section>
      <q-separator />
      <q-card-section class="row q-col-gutter-md">
        <div class="col-12 col-md-4">
          <q-input v-model="newEntry.ip_address" label="Adresse IP" outlined />
        </div>
        <div class="col-12 col-md-4">
          <q-input v-model="newEntry.label" label="Libellé" outlined />
        </div>
        <div class="col-12 col-md-2 flex flex-center">
          <q-checkbox v-model="newEntry.is_active" label="Active" />
        </div>
        <div class="col-12 col-md-2 flex flex-center">
          <q-btn color="primary" :loading="adding" label="Ajouter" @click="addEntry" />
        </div>
      </q-card-section>
    </q-card>

    <q-card flat bordered class="q-mb-md">
      <q-card-section class="row items-center justify-between">
        <div class="text-h6">Scan IP réseau</div>
        <div class="row q-gutter-sm">
          <q-btn color="secondary" :loading="scanning" label="Scanner" @click="scanNetworkIps" />
          <q-btn
            color="primary"
            :disable="selectedScannedIps.length === 0"
            :loading="addingMany"
            label="Ajouter la sélection"
            @click="addScannedSelection"
          />
        </div>
      </q-card-section>
      <q-separator />
      <q-card-section>
        <q-list separator v-if="scannedIps.length">
          <q-item v-for="item in scannedIps" :key="item.ip_address">
            <q-item-section side>
              <q-checkbox
                :model-value="selectedScannedIps.includes(item.ip_address)"
                :disable="item.already_whitelisted"
                @update:model-value="toggleScannedSelection(item.ip_address, $event)"
              />
            </q-item-section>
            <q-item-section>
              <q-item-label>{{ item.ip_address }}</q-item-label>
            </q-item-section>
            <q-item-section side>
              <q-badge :color="item.already_whitelisted ? 'positive' : 'grey-7'">
                {{ item.already_whitelisted ? 'Déjà autorisée' : 'Nouvelle' }}
              </q-badge>
            </q-item-section>
          </q-item>
        </q-list>
        <div v-else class="text-caption text-grey-7">Aucune IP détectée. Lancez un scan.</div>
      </q-card-section>
    </q-card>

    <q-card flat bordered>
      <q-card-section class="text-h6">Liste des IP autorisées</q-card-section>
      <q-separator />
      <q-list separator>
        <q-item v-for="entry in entries" :key="entry.id">
          <q-item-section>
            <q-item-label>{{ entry.ip_address }}</q-item-label>
            <q-item-label caption>{{ entry.label || 'Sans libellé' }}</q-item-label>
          </q-item-section>
          <q-item-section side>
            <q-toggle :model-value="entry.is_active" @update:model-value="toggleActive(entry, $event)" />
          </q-item-section>
          <q-item-section side>
            <q-btn flat dense color="negative" icon="delete" @click="removeEntry(entry.id)" />
          </q-item-section>
        </q-item>
      </q-list>
    </q-card>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import http from '../api/http'

const $q = useQuasar()
const entries = ref([])
const adding = ref(false)
const detectingIp = ref(false)
const detectedIp = ref(null)
const scanning = ref(false)
const addingMany = ref(false)
const scannedIps = ref([])
const selectedScannedIps = ref([])
const newEntry = reactive({
  ip_address: '',
  label: '',
  is_active: true,
})

async function loadEntries() {
  const { data } = await http.get('/super-admin/ip-whitelist')
  entries.value = data?.data || []
}

async function detectMyIp() {
  detectingIp.value = true
  try {
    const { data } = await http.get('/super-admin/detected-ip')
    detectedIp.value = data?.data || null
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Détection IP impossible.' })
  } finally {
    detectingIp.value = false
  }
}

async function addEntry() {
  adding.value = true
  try {
    await http.post('/super-admin/ip-whitelist', {
      ip_address: newEntry.ip_address,
      label: newEntry.label || null,
      is_active: newEntry.is_active,
    })
    newEntry.ip_address = ''
    newEntry.label = ''
    newEntry.is_active = true
    await loadEntries()
    $q.notify({ type: 'positive', message: 'IP ajoutée.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Ajout impossible.' })
  } finally {
    adding.value = false
  }
}

async function scanNetworkIps() {
  scanning.value = true
  try {
    const { data } = await http.get('/super-admin/ip-whitelist/discover')
    scannedIps.value = data?.data || []
    selectedScannedIps.value = []
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Scan réseau impossible.' })
  } finally {
    scanning.value = false
  }
}

function toggleScannedSelection(ip, checked) {
  if (checked) {
    if (!selectedScannedIps.value.includes(ip)) selectedScannedIps.value.push(ip)
    return
  }
  selectedScannedIps.value = selectedScannedIps.value.filter((x) => x !== ip)
}

async function addScannedSelection() {
  addingMany.value = true
  try {
    await http.post('/super-admin/ip-whitelist/bulk-store', {
      ips: selectedScannedIps.value,
      label: 'Scan réseau',
      is_active: true,
    })
    $q.notify({ type: 'positive', message: 'IP sélectionnées ajoutées.' })
    await loadEntries()
    await scanNetworkIps()
  } catch (error) {
    $q.notify({ type: 'negative', message: error?.response?.data?.message || 'Ajout multiple impossible.' })
  } finally {
    addingMany.value = false
  }
}

async function toggleActive(entry, isActive) {
  try {
    await http.put(`/super-admin/ip-whitelist/${entry.id}`, {
      is_active: isActive,
    })
    await loadEntries()
  } catch {
    $q.notify({ type: 'negative', message: 'Mise à jour impossible.' })
  }
}

async function removeEntry(id) {
  try {
    await http.delete(`/super-admin/ip-whitelist/${id}`)
    await loadEntries()
    $q.notify({ type: 'positive', message: 'IP supprimée.' })
  } catch {
    $q.notify({ type: 'negative', message: 'Suppression impossible.' })
  }
}

onMounted(() => {
  loadEntries().catch(() => {})
  detectMyIp().catch(() => {})
  scanNetworkIps().catch(() => {})
})
</script>
