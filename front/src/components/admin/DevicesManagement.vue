<template>
  <q-card flat bordered class="devices-card">
    <q-item class="devices-card-head">
      <q-item-section avatar>
        <q-avatar rounded color="primary" text-color="white" icon="devices_other" />
      </q-item-section>
      <q-item-section>
        <q-item-label class="text-subtitle1 text-weight-medium">Contrôle d'accès par appareil</q-item-label>
        <q-item-label caption class="text-grey-7">
          Seuls les appareils explicitement autorisés (APK Android ou application Windows) peuvent accéder au système.
          Un appareil qui installe l'application apparaît en « En attente » jusqu'à son approbation.
        </q-item-label>
      </q-item-section>
      <q-item-section side>
        <q-btn flat dense round icon="refresh" color="primary" :loading="loading" @click="load">
          <q-tooltip>Rafraîchir la liste</q-tooltip>
        </q-btn>
      </q-item-section>
    </q-item>
    <q-separator />

    <q-card-section class="row items-center q-col-gutter-md">
      <div class="col-12 col-md-auto">
        <q-toggle
          :model-value="filteringEnabled"
          :label="filteringEnabled ? 'Filtrage par appareil ACTIVÉ' : 'Filtrage par appareil désactivé'"
          color="positive"
          :loading="toggling"
          @update:model-value="toggleFiltering"
        />
      </div>
      <q-banner v-if="!filteringEnabled" rounded dense class="col-12 col-md bg-warning text-dark">
        <template #avatar>
          <q-icon name="warning" color="dark" />
        </template>
        Filtrage désactivé : tout appareil qui connaît un compte valide peut se connecter.
      </q-banner>
    </q-card-section>

    <q-separator />
    <q-card-section class="q-py-sm">
      <div class="row items-center q-gutter-x-sm flex-wrap">
        <div class="text-caption text-grey-7">
          <q-icon name="smartphone" size="14px" class="q-mr-xs" />
          Appareil courant :
        </div>
        <q-chip dense outline color="primary" :icon="platformIcon(myPlatform)" :label="platformLabel(myPlatform)" />
        <span class="text-caption text-weight-medium text-grey-9 uuid-text">{{ myUuid || 'Non détecté' }}</span>
        <q-btn v-if="myUuid" flat dense no-caps size="sm" color="primary" icon="content_copy" label="Copier" @click="copyUuid">
          <q-tooltip>Copier l'UUID de cet appareil</q-tooltip>
        </q-btn>
      </div>
      <div class="text-caption text-grey-6 q-mt-xs">
        Utilisez cet identifiant pour autoriser manuellement ce poste (utile si l'appareil ne s'est pas encore connecté).
      </div>
    </q-card-section>
    <q-separator />

    <!-- Dernière version -->
    <q-card-section>
      <div class="text-subtitle2 text-weight-medium q-mb-xs">
        <q-icon name="new_releases" size="16px" class="q-mr-xs" />
        Dernière version de l'application
      </div>
      <div class="row items-end q-col-gutter-sm">
        <div class="col-12 col-md-4">
          <q-input
            v-model="latestVersion"
            dense
            outlined
            label="Version (ex. 2.0.8)"
            :hint="latestVersionSaved ? `Enregistrée : ${latestVersionSaved}` : 'Non définie'"
          />
        </div>
        <div class="col-12 col-md-auto">
          <q-btn color="primary" unelevated no-caps icon="save" label="Enregistrer" :loading="savingVersion" @click="saveLatestVersion" />
        </div>
      </div>
      <div class="text-caption text-grey-6 q-mt-xs">
        Comparez cette version avec celle affichée pour chaque appareil connecté.
      </div>
    </q-card-section>
    <q-separator />

    <!-- En attente -->
    <q-expansion-item
      icon="hourglass_top"
      label="Appareils en attente d'approbation"
      :caption="`${pending.length} appareil(s)`"
      default-opened
      header-class="text-weight-medium"
    >
      <q-list separator>
        <q-item v-for="d in pending" :key="d.id" class="q-py-sm">
          <q-item-section avatar>
            <q-avatar rounded color="warning" text-color="white" :icon="platformIcon(d.platform)" />
          </q-item-section>
          <q-item-section>
            <q-item-label class="text-weight-medium row items-center q-gutter-xs">
              {{ d.device_name || 'Appareil sans nom' }}
              <q-badge v-if="d.platform_label" color="warning" text-color="dark">{{ d.platform_label }}</q-badge>
              <q-badge v-if="isOutdated(d)" color="negative">À mettre à jour</q-badge>
            </q-item-label>
            <q-item-label caption class="uuid-text">{{ d.device_uuid }}</q-item-label>
            <q-item-label caption>
              IP : {{ d.ip_address || '—' }} · Vu le {{ formatDateFr(d.last_seen_at || d.created_at) }} · Version : {{ d.app_version || '—' }}
            </q-item-label>
          </q-item-section>
          <q-item-section side>
            <div class="row q-gutter-xs">
              <q-btn dense unelevated color="positive" icon="check" label="Autoriser" no-caps @click="action(d, 'authorize')" />
              <q-btn dense flat color="negative" icon="block" @click="action(d, 'block')">
                <q-tooltip>Bloquer</q-tooltip>
              </q-btn>
            </div>
          </q-item-section>
        </q-item>
        <q-item v-if="!pending.length">
          <q-item-section class="text-grey-6 text-caption">Aucun appareil en attente.</q-item-section>
        </q-item>
      </q-list>
    </q-expansion-item>
    <q-separator />

    <!-- Autorisés -->
    <q-expansion-item
      icon="check_circle"
      label="Appareils autorisés"
      :caption="`${authorized.length} appareil(s)`"
      header-class="text-weight-medium"
    >
      <q-list separator>
        <q-item v-for="d in authorized" :key="d.id" class="q-py-sm">
          <q-item-section avatar>
            <q-avatar rounded color="positive" text-color="white" :icon="platformIcon(d.platform)" />
          </q-item-section>
          <q-item-section>
            <q-item-label class="text-weight-medium row items-center q-gutter-xs">
              {{ d.device_name || 'Appareil sans nom' }}
              <q-badge v-if="d.platform_label" color="positive">{{ d.platform_label }}</q-badge>
              <q-badge v-if="isOutdated(d)" color="negative">À mettre à jour</q-badge>
            </q-item-label>
            <q-item-label caption class="uuid-text">{{ d.device_uuid }}</q-item-label>
            <q-item-label caption>
              IP : {{ d.ip_address || '—' }} · Vu le {{ formatDateFr(d.last_seen_at) }} · Version : {{ d.app_version || '—' }}
              <template v-if="d.authorized_at"> · Autorisé le {{ formatDateFr(d.authorized_at) }}</template>
              <template v-if="d.authorizer"> par {{ d.authorizer.name }}</template>
            </q-item-label>
          </q-item-section>
          <q-item-section side>
            <div class="row q-gutter-xs">
              <q-btn dense flat color="negative" icon="block" @click="action(d, 'block')">
                <q-tooltip>Bloquer</q-tooltip>
              </q-btn>
              <q-btn dense flat color="grey-8" icon="delete" @click="remove(d)">
                <q-tooltip>Supprimer</q-tooltip>
              </q-btn>
            </div>
          </q-item-section>
        </q-item>
        <q-item v-if="!authorized.length">
          <q-item-section class="text-grey-6 text-caption">Aucun appareil autorisé pour le moment.</q-item-section>
        </q-item>
      </q-list>
    </q-expansion-item>
    <q-separator />

    <!-- Bloqués -->
    <q-expansion-item
      icon="block"
      label="Appareils bloqués"
      :caption="`${blocked.length} appareil(s)`"
      header-class="text-weight-medium"
    >
      <q-list separator>
        <q-item v-for="d in blocked" :key="d.id" class="q-py-sm">
          <q-item-section avatar>
            <q-avatar rounded color="negative" text-color="white" :icon="platformIcon(d.platform)" />
          </q-item-section>
          <q-item-section>
            <q-item-label class="text-weight-medium row items-center q-gutter-xs">
              {{ d.device_name || 'Appareil sans nom' }}
              <q-badge v-if="d.platform_label" color="negative">{{ d.platform_label }}</q-badge>
            </q-item-label>
            <q-item-label caption class="uuid-text">{{ d.device_uuid }}</q-item-label>
            <q-item-label caption>IP : {{ d.ip_address || '—' }} · Version : {{ d.app_version || '—' }}</q-item-label>
          </q-item-section>
          <q-item-section side>
            <div class="row q-gutter-xs">
              <q-btn dense unelevated color="positive" icon="check" label="Réautoriser" no-caps @click="action(d, 'authorize')" />
              <q-btn dense flat color="grey-8" icon="delete" @click="remove(d)">
                <q-tooltip>Supprimer</q-tooltip>
              </q-btn>
            </div>
          </q-item-section>
        </q-item>
        <q-item v-if="!blocked.length">
          <q-item-section class="text-grey-6 text-caption">Aucun appareil bloqué.</q-item-section>
        </q-item>
      </q-list>
    </q-expansion-item>

    <!-- Autorisation manuelle par UUID -->
    <q-separator />
    <q-card-section>
      <div class="text-subtitle2 text-weight-medium q-mb-xs">
        <q-icon name="key" size="16px" class="q-mr-xs" />
        Autoriser manuellement un appareil par son identifiant
      </div>
      <div class="row items-end q-col-gutter-sm">
        <div class="col-12 col-md-7">
          <q-input v-model="manualUuid" dense outlined label="UUID de l'appareil (X-Device-UUID)" placeholder="Ex. : 8f3c... ou web-xxxx" />
        </div>
        <div class="col-12 col-md-4">
          <q-input v-model="manualName" dense outlined label="Nom (facultatif)" placeholder="Ex. : Tablette atelier 1" />
        </div>
        <div class="col-12 col-md-auto">
          <q-btn color="primary" unelevated no-caps icon="add" label="Autoriser" :loading="manualLoading" @click="authorizeManual" />
        </div>
      </div>
    </q-card-section>
  </q-card>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { useAuthStore, detectDevicePlatform } from '../../stores/auth'
import { useNotificationStore } from '../../stores/notification'

const $q = useQuasar()
const notify = useNotificationStore()
const auth = useAuthStore()

const loading = ref(false)
const toggling = ref(false)
const filteringEnabled = ref(false)
const devices = ref([])
const manualUuid = ref('')
const manualName = ref('')
const manualLoading = ref(false)
const latestVersion = ref('')
const latestVersionSaved = ref(null)
const savingVersion = ref(false)

const myUuid = computed(() => auth.deviceUuid || '')
const myPlatform = computed(() => detectDevicePlatform())

const pending = computed(() => devices.value.filter((d) => d.status === 'pending'))
const authorized = computed(() => devices.value.filter((d) => d.status === 'authorized'))
const blocked = computed(() => devices.value.filter((d) => d.status === 'blocked'))

function isOutdated(device) {
  if (!latestVersionSaved.value || !device?.app_version) return false
  return String(device.app_version).trim() !== String(latestVersionSaved.value).trim()
}

async function saveLatestVersion() {
  const version = latestVersion.value.trim()
  if (!version) {
    notify.error('Renseignez une version.')
    return
  }
  savingVersion.value = true
  try {
    const { data } = await http.post('/super-admin/authorized-devices/latest-version', { version })
    latestVersionSaved.value = data?.latest_app_version || version
    latestVersion.value = latestVersionSaved.value
    notify.success(data?.message || 'Dernière version enregistrée.')
    await load()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Enregistrement impossible.')
  } finally {
    savingVersion.value = false
  }
}

const PLATFORM_META = {
  android: { label: 'Android (APK)', icon: 'smartphone' },
  windows: { label: 'Windows (.exe)', icon: 'desktop_windows' },
  web: { label: 'Navigateur web', icon: 'language' },
}

function platformIcon(platform) {
  return PLATFORM_META[platform]?.icon || 'device_unknown'
}

function platformLabel(platform) {
  return PLATFORM_META[platform]?.label || 'Inconnue'
}

function formatDateFr(value) {
  if (!value) return '—'
  try {
    return new Date(value).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' })
  } catch {
    return String(value)
  }
}

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/super-admin/authorized-devices')
    filteringEnabled.value = !!data?.device_filtering_enabled
    latestVersionSaved.value = data?.latest_app_version || null
    latestVersion.value = latestVersionSaved.value || ''
    devices.value = Array.isArray(data?.devices) ? data.devices : []
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Impossible de charger la liste des appareils.')
  } finally {
    loading.value = false
  }
}

async function toggleFiltering() {
  toggling.value = true
  try {
    const { data } = await http.post('/super-admin/authorized-devices/toggle', {
      enabled: !filteringEnabled.value,
    })
    filteringEnabled.value = !!data?.device_filtering_enabled
    notify.success(data?.message || 'Filtrage mis à jour.')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Impossible de modifier le filtrage.')
  } finally {
    toggling.value = false
  }
}

async function action(device, verb) {
  try {
    const { data } = await http.post(`/super-admin/authorized-devices/${device.id}/${verb}`)
    notify.success(data?.message || 'Appareil mis à jour.')
    await load()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Action impossible.')
  }
}

async function remove(device) {
  $q.dialog({
    title: 'Supprimer cet appareil ?',
    message: `L'appareil <strong>${device.device_name || device.device_uuid}</strong> sera retiré de la liste. S'il se reconnecte, il repassera en attente.`,
    html: true,
    cancel: { label: 'Annuler', flat: true, color: 'grey-7' },
    ok: { label: 'Supprimer', color: 'negative', unelevated: true },
  }).onOk(async () => {
    try {
      const { data } = await http.delete(`/super-admin/authorized-devices/${device.id}`)
      notify.success(data?.message || 'Appareil supprimé.')
      await load()
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Suppression impossible.')
    }
  })
}

async function authorizeManual() {
  const uuid = manualUuid.value.trim()
  if (!uuid) {
    notify.error('Renseignez l\u2019identifiant de l\u2019appareil.')
    return
  }
  manualLoading.value = true
  try {
    // Création directe via la liste existante : POST authorize sur un enregistrement existant,
    // sinon on crée l'entrée via le middleware (l'appareil se déclarera) — ici création manuelle.
    const { data } = await http.post('/super-admin/authorized-devices/authorize-uuid', {
      device_uuid: uuid,
      device_name: manualName.value.trim() || null,
    })
    notify.success(data?.message || 'Appareil autorisé.')
    manualUuid.value = ''
    manualName.value = ''
    await load()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Autorisation impossible.')
  } finally {
    manualLoading.value = false
  }
}

async function copyUuid() {
  try {
    await navigator.clipboard.writeText(myUuid.value)
    notify.success('Identifiant copié.')
  } catch {
    notify.error('Copie impossible.')
  }
}

load()
</script>

<style scoped>
.devices-card {
  border-radius: 14px;
}
.devices-card-head {
  padding: 16px 20px;
}
.uuid-text {
  font-family: monospace;
  word-break: break-all;
}
</style>
