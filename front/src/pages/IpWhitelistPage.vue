<template>
  <q-page class="monitoring-page q-pa-md q-pa-lg-lg">
    <!-- Hero Header -->
    <div class="monitoring-hero-card q-mb-lg">
      <div class="row items-center justify-between q-col-gutter-md">
        <div class="col-12 col-md-8">
          <div class="row items-center q-gutter-x-sm q-mb-xs">
            <q-badge color="primary" text-color="white" class="text-weight-bold q-px-sm q-py-xs text-uppercase hero-badge">
              <q-icon name="admin_panel_settings" size="14px" class="q-mr-xs" />
              Super Administration
            </q-badge>
            <q-badge outline color="positive" class="q-px-sm q-py-xs hero-badge">
              <span class="live-dot-pulse q-mr-xs"></span>
              Surveillance en Direct
            </q-badge>
          </div>
          <h1 class="monitoring-hero-title q-my-none">Supervision des Sessions & Adresses IP</h1>
          <p class="monitoring-hero-sub text-grey-4 q-my-xs">
            Surveillance en temps réel des accès utilisateurs, traçabilité des adresses IP clientes, gestion des appareils connectés et révocation des sessions.
          </p>

          <div class="row items-center q-gutter-x-md q-mt-sm flex-wrap text-caption text-grey-4">
            <div class="row items-center q-gutter-x-xs">
              <span class="live-dot-pulse q-mr-xs"></span>
              <span>En ligne :</span>
              <strong class="text-positive">{{ stats.online_count || 0 }}</strong>
            </div>
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="devices" size="15px" color="primary" />
              <span>Sessions actives :</span>
              <strong class="text-white">{{ stats.total_sessions || 0 }}</strong>
            </div>
            <div class="row items-center q-gutter-x-xs">
              <q-icon name="sync" size="15px" color="secondary" />
              <span>Fréquence :</span>
              <span class="text-grey-3">Auto (15s)</span>
            </div>
          </div>
        </div>

        <div class="col-12 col-md-4 text-right row items-center justify-end q-gutter-sm">
          <q-btn
            unelevated
            color="primary"
            icon="refresh"
            label="Actualiser"
            class="q-px-lg text-weight-bold hero-refresh-btn"
            :loading="loading"
            @click="loadUsers"
          >
            <q-tooltip>Interroger immédiatement les statuts des sessions</q-tooltip>
          </q-btn>
        </div>
      </div>
    </div>

    <!-- Top KPI Stats Cards -->
    <div class="row q-col-gutter-md q-mb-md">
      <!-- KPI 1 : Total Utilisateurs -->
      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Total Comptes</div>
              <div class="text-h5 text-weight-bold text-dark q-mt-xs">{{ stats.total_users || 0 }}</div>
              <div class="text-caption text-grey-7 q-mt-xs">Utilisateurs enregistrés</div>
            </div>
            <div class="kpi-icon-wrap bg-blue-1 text-primary">
              <q-icon name="groups" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- KPI 2 : En Direct (En ligne) -->
      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card kpi-card--online">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium row items-center q-gutter-xs">
                <span>En Ligne</span>
                <span class="live-dot-pulse"></span>
              </div>
              <div class="text-h5 text-weight-bold text-positive q-mt-xs">{{ stats.online_count || 0 }}</div>
              <div class="text-caption text-grey-7 q-mt-xs">Connectés actuellement</div>
            </div>
            <div class="kpi-icon-wrap bg-green-1 text-positive">
              <q-icon name="wifi" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- KPI 3 : Sessions Actives -->
      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Sessions Actives</div>
              <div class="text-h5 text-weight-bold text-indigo-7 q-mt-xs">{{ stats.total_sessions || 0 }}</div>
              <div class="text-caption text-grey-7 q-mt-xs">Appareils & Tokens</div>
            </div>
            <div class="kpi-icon-wrap bg-indigo-1 text-indigo-7">
              <q-icon name="devices" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- KPI 4 : Hors Ligne -->
      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-pa-md row items-center justify-between no-wrap">
            <div>
              <div class="text-caption text-grey-6 text-uppercase text-weight-medium">Hors Ligne</div>
              <div class="text-h5 text-weight-bold text-grey-7 q-mt-xs">{{ stats.inactive_users || 0 }}</div>
              <div class="text-caption text-grey-7 q-mt-xs">Inactifs ou déconnectés</div>
            </div>
            <div class="kpi-icon-wrap bg-grey-2 text-grey-6">
              <q-icon name="person_off" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Main Monitoring Card -->
    <q-card flat bordered class="monitoring-main-card">
      <!-- Toolbar Header -->
      <q-card-section class="q-py-md q-px-lg toolbar-header">
        <div class="row items-center justify-between flex-wrap q-gutter-y-sm">
          <div class="row items-center q-gutter-sm">
            <div class="header-icon-wrap bg-blue-1 text-primary">
              <q-icon name="cell_tower" size="20px" />
            </div>
            <div>
              <div class="text-subtitle1 text-weight-bold">Flux des Sessions & Adresses IP Enregistrées</div>
              <div class="text-caption text-grey-6">{{ filteredUsers.length }} compte(s) affiché(s)</div>
            </div>
          </div>

          <div class="row items-center q-gutter-sm flex-wrap">
            <!-- Filter segmented toggle -->
            <q-btn-toggle
              v-model="statusFilter"
              dense
              unelevated
              no-caps
              toggle-color="primary"
              toggle-text-color="white"
              color="grey-2"
              text-color="grey-8"
              :options="[
                { label: 'Tous (' + users.length + ')', value: 'all' },
                { label: 'En ligne (' + (stats.online_count || 0) + ')', value: 'online' },
                { label: 'Hors ligne (' + (stats.inactive_users || 0) + ')', value: 'offline' },
              ]"
              class="monitoring-filter-toggle"
            />

            <!-- Search box -->
            <q-input
              v-model="searchQuery"
              dense
              outlined
              placeholder="Rechercher nom, email, IP..."
              class="monitoring-search-input"
              clearable
            >
              <template #prepend>
                <q-icon name="search" size="16px" color="grey-6" />
              </template>
            </q-input>

            <!-- Refresh button -->
            <q-btn
              flat
              round
              dense
              color="primary"
              icon="refresh"
              :loading="loading"
              @click="loadUsers"
            >
              <q-tooltip>Actualiser les statuts (auto 15s)</q-tooltip>
            </q-btn>
          </div>
        </div>
      </q-card-section>

      <q-separator />

      <!-- Loading State -->
      <div v-if="loading && !users.length" class="q-pa-xl text-center">
        <q-spinner-dots color="primary" size="44px" />
        <div class="text-caption text-grey-6 q-mt-sm">Interrogation des sessions actives en cours...</div>
      </div>

      <!-- Empty State -->
      <div v-else-if="!filteredUsers.length" class="q-pa-xl column flex-center text-grey-6">
        <q-icon name="wifi_off" size="56px" color="grey-4" class="q-mb-md" />
        <div class="text-subtitle1 text-weight-bold text-grey-8">Aucun utilisateur correspondant</div>
        <div class="text-caption text-grey-6 q-mb-md text-center" style="max-width: 380px">
          Aucune session active ou utilisateur ne correspond aux critères de filtre ou de recherche appliqués.
        </div>
        <q-btn
          v-if="statusFilter !== 'all' || searchQuery"
          unelevated
          no-caps
          color="primary"
          icon="filter_alt_off"
          label="Réinitialiser les filtres"
          style="border-radius: 8px;"
          @click="resetMonitoringFilters"
        />
      </div>

      <!-- Users Monitoring Cards List -->
      <q-list v-else separator class="monitoring-users-list">
        <q-item
          v-for="user in filteredUsers"
          :key="user.id"
          class="monitoring-user-item"
          :class="user.is_online ? 'monitoring-user-item--online' : 'monitoring-user-item--offline'"
        >
          <!-- Online status dot & Avatar -->
          <q-item-section avatar class="avatar-col">
            <div class="avatar-indicator-wrap">
              <q-avatar
                :color="user.is_online ? 'positive' : 'grey-5'"
                text-color="white"
                size="44px"
                class="user-main-avatar"
              >
                {{ getUserInitials(user.nom) }}
              </q-avatar>
              <span
                class="status-beacon"
                :class="user.is_online ? 'status-beacon--online' : 'status-beacon--offline'"
              ></span>
            </div>
          </q-item-section>

          <!-- User Identity -->
          <q-item-section class="user-info-col">
            <div class="row items-center q-gutter-xs">
              <span class="user-display-name">{{ user.nom }}</span>
              <q-chip
                dense
                outline
                size="sm"
                :color="getRoleConfig(user.role).color"
                class="role-badge"
              >
                <q-icon :name="getRoleConfig(user.role).icon" size="12px" class="q-mr-xs" />
                {{ roleLabel(user.role) }}
              </q-chip>
            </div>
            <div class="text-caption user-contact">
              <span>{{ user.email }}</span>
              <span v-if="user.telephone" class="q-ml-sm text-grey-6">· {{ user.telephone }}</span>
            </div>
          </q-item-section>

          <!-- Connection Status Details -->
          <q-item-section class="status-info-col">
            <div class="row items-center q-gutter-sm flex-wrap">
              <!-- Online / Offline pill -->
              <div
                class="presence-badge"
                :class="user.is_online ? 'presence-badge--online' : 'presence-badge--offline'"
              >
                <span class="presence-dot"></span>
                <span>{{ user.is_online ? 'En ligne' : 'Hors ligne' }}</span>
              </div>

              <!-- Primary IP Address -->
              <div v-if="getPrimaryIp(user)" class="ip-chip">
                <q-icon name="language" size="14px" class="q-mr-xs" color="primary" />
                <span class="text-weight-bold">{{ getPrimaryIp(user) }}</span>
                <q-tooltip>Dernière adresse IP enregistrée</q-tooltip>
              </div>

              <!-- Session duration -->
              <div v-if="user.active_sessions > 0 && formatSessionDuration(user.sessions)" class="duration-chip">
                <q-icon name="schedule" size="14px" class="q-mr-xs text-grey-6" />
                <span>{{ formatSessionDuration(user.sessions) }}</span>
                <q-tooltip>Durée de la session active</q-tooltip>
              </div>

              <!-- Last activity relative time -->
              <div class="last-seen-chip text-caption text-grey-6">
                <span>{{ formatRelativeTime(user.last_activity) }}</span>
              </div>
            </div>
          </q-item-section>

          <!-- Sessions Details Dropdown / Expand -->
          <q-item-section side class="actions-col">
            <div class="row items-center q-gutter-xs">
              <!-- If sessions exist, show devices popup button -->
              <q-btn
                v-if="user.sessions && user.sessions.length > 0"
                flat
                dense
                round
                color="indigo-7"
                icon="devices"
                size="sm"
              >
                <q-badge floating color="indigo-7" rounded>{{ user.sessions.length }}</q-badge>
                <q-tooltip>Détails des appareils et sessions ({{ user.sessions.length }})</q-tooltip>
                <q-menu anchor="bottom right" self="top right" class="session-details-menu">
                  <div class="q-pa-sm text-weight-bold text-caption text-secondary row items-center justify-between">
                    <span>Sessions actives ({{ user.sessions.length }})</span>
                    <span class="text-primary">{{ user.nom }}</span>
                  </div>
                  <q-separator />
                  <q-list dense style="min-width: 280px; max-width: 360px">
                    <q-item v-for="session in user.sessions" :key="session.token_id" class="q-py-xs">
                      <q-item-section avatar style="min-width: 32px">
                        <q-icon name="dns" size="18px" color="primary" />
                      </q-item-section>
                      <q-item-section>
                        <q-item-label class="text-weight-bold text-caption">
                          {{ session.last_ip || 'IP LAN / Inconnue' }}
                        </q-item-label>
                        <q-item-label caption class="text-grey-6 text-ellipsis">
                          {{ truncateUA(session.last_user_agent) || 'Navigateur client' }}
                        </q-item-label>
                        <q-item-label caption class="text-caption text-grey-5">
                          {{ formatRelativeTime(session.last_used_at) }}
                        </q-item-label>
                      </q-item-section>
                    </q-item>
                  </q-list>
                </q-menu>
              </q-btn>

              <!-- Disconnect button -->
              <q-btn
                v-if="user.active_sessions > 0"
                flat
                round
                dense
                color="negative"
                icon="power_settings_new"
                size="sm"
                class="disconnect-btn"
                @click="confirmForceDisconnect(user)"
              >
                <q-tooltip>Forcer la déconnexion de l'utilisateur</q-tooltip>
              </q-btn>
            </div>
          </q-item-section>
        </q-item>
      </q-list>
    </q-card>

    <!-- Gestion des appareils autorisés (APK Android / Windows .exe) — super admin uniquement -->
    <DevicesManagement v-if="isSuperAdmin" class="q-mt-md" />
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { filterVisibleUsers, isSuperAdminOnlyUser } from '../utils/hiddenUsers'
import { useAuthStore } from '../stores/auth'
import DevicesManagement from '../components/admin/DevicesManagement.vue'

const $q = useQuasar()
const auth = useAuthStore()

/** Le contrôle des appareils est réservé au super admin (endpoints /super-admin/*). */
const isSuperAdmin = computed(() => isSuperAdminOnlyUser(auth.user))

const users = ref([])
const stats = ref({
  total_users: 0,
  online_count: 0,
  total_sessions: 0,
  active_users: 0,
  inactive_users: 0,
})
const loading = ref(false)
const searchQuery = ref('')
const statusFilter = ref('all')
const pollInterval = ref(null)

const ROLE_META = {
  admin: { label: 'Admin', color: 'deep-purple', icon: 'admin_panel_settings' },
  dv: { label: 'ADV', color: 'primary', icon: 'support_agent' },
  installateur: { label: 'Installateur', color: 'teal-7', icon: 'build' },
  verificateur: { label: 'Vérificateur', color: 'amber-9', icon: 'fact_check' },
  rts: { label: 'RTC', color: 'red-8', icon: 'gavel' },
  sous_rts: { label: 'S-RTC', color: 'deep-orange-7', icon: 'assignment_turned_in' },
  rc: { label: 'RC', color: 'indigo-7', icon: 'verified_user' },
  dr: { label: 'DR', color: 'blue-8', icon: 'manage_accounts' },
  rq: { label: 'RQ', color: 'cyan-8', icon: 'policy' },
  signature_client: { label: 'Signature', color: 'blue-grey-6', icon: 'draw' },
}

function getRoleConfig(role) {
  const k = String(role || '').toLowerCase()
  return ROLE_META[k] || { label: role || 'Utilisateur', color: 'grey-7', icon: 'person' }
}

function roleLabel(role) {
  return getRoleConfig(role).label
}

function getUserInitials(name) {
  if (!name) return '?'
  const parts = name.trim().split(/\s+/)
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase()
  }
  return name.slice(0, 2).toUpperCase()
}

function getPrimaryIp(user) {
  if (user.sessions && user.sessions.length > 0) {
    return user.sessions[0].last_ip || null
  }
  return null
}

const filteredUsers = computed(() => {
  let result = users.value

  if (statusFilter.value === 'online') {
    result = result.filter((u) => u.is_online)
  } else if (statusFilter.value === 'offline') {
    result = result.filter((u) => !u.is_online)
  }

  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase().trim()
    result = result.filter(
      (u) =>
        (u.nom && u.nom.toLowerCase().includes(q)) ||
        (u.email && u.email.toLowerCase().includes(q)) ||
        (u.role && u.role.toLowerCase().includes(q)) ||
        (u.telephone && u.telephone.toLowerCase().includes(q)) ||
        (u.sessions && u.sessions.some((s) => s.last_ip && s.last_ip.includes(q))),
    )
  }

  return [...result].sort((a, b) => {
    if (a.is_online && !b.is_online) return -1
    if (!a.is_online && b.is_online) return 1
    return 0
  })
})

function resetMonitoringFilters() {
  statusFilter.value = 'all'
  searchQuery.value = ''
}

function formatRelativeTime(dateStr) {
  if (!dateStr) return 'Jamais connecté'
  const date = new Date(dateStr)
  const now = new Date()
  const diffMs = now - date
  const diffSec = Math.floor(diffMs / 1000)
  const diffMin = Math.floor(diffSec / 60)
  const diffH = Math.floor(diffMin / 60)
  const diffD = Math.floor(diffH / 24)

  if (diffMin < 1) return "Actif à l'instant"
  if (diffMin < 60) return `Vu il y a ${diffMin} min`
  if (diffH < 24) return `Vu il y a ${diffH}h`
  return `Vu il y a ${diffD}j`
}

function formatSessionDuration(sessions) {
  if (!sessions || !sessions.length) return null
  const now = new Date()
  let totalMs = 0

  for (const s of sessions) {
    const login = s.created_at ? new Date(s.created_at) : null
    if (!login) continue

    const isActive = !s.expires_at || new Date(s.expires_at) > now
    const end = isActive ? now : (s.last_used_at ? new Date(s.last_used_at) : login)
    totalMs += Math.max(0, end - login)
  }

  if (totalMs <= 0) return '0s'
  const totalSec = Math.floor(totalMs / 1000)
  const totalMin = Math.floor(totalSec / 60)
  const h = Math.floor(totalMin / 60)
  const m = totalMin % 60

  if (h > 0) return `${h}h${m > 0 ? ` ${m}m` : ''}`
  if (m > 0) return `${m} min`
  return `${totalSec}s`
}

function truncateUA(ua) {
  if (!ua) return ''
  if (ua.length <= 45) return ua
  return ua.substring(0, 45) + '…'
}

async function loadUsers() {
  loading.value = true
  try {
    const { data } = await http.get('/monitoring/users')
    users.value = filterVisibleUsers(data?.users || [])
    stats.value = data?.stats || {}
  } catch (e) {
    $q.notify({ type: 'negative', message: e?.response?.data?.message || 'Erreur lors du chargement des sessions' })
  } finally {
    loading.value = false
  }
}

function confirmForceDisconnect(user) {
  $q.dialog({
    title: 'Forcer la déconnexion ?',
    message: `Voulez-vous révoquer immédiatement la session active de <strong>${user.nom}</strong> (${user.email}) ? L'utilisateur sera déconnecté.`,
    html: true,
    cancel: { label: 'Annuler', flat: true, color: 'grey-7' },
    ok: { label: 'Déconnecter', color: 'negative', unelevated: true },
    persistent: true,
  }).onOk(() => forceDisconnect(user.id))
}

async function forceDisconnect(userId) {
  try {
    await http.post(`/monitoring/force-disconnect/${userId}`)
    $q.notify({ type: 'positive', icon: 'check_circle', message: 'Session révoquée avec succès.' })
    await loadUsers()
  } catch (e) {
    $q.notify({ type: 'negative', message: e?.response?.data?.message || 'Déconnexion impossible' })
  }
}

function startPolling() {
  pollInterval.value = setInterval(() => {
    loadUsers()
  }, 15000)
}

onMounted(() => {
  loadUsers()
  startPolling()
})

onUnmounted(() => {
  if (pollInterval.value) clearInterval(pollInterval.value)
})
</script>

<style scoped>
.monitoring-page {
  max-width: 1360px;
  margin: 0 auto;
}

/* Hero Card */
.monitoring-hero-card {
  background: linear-gradient(135deg, rgba(30, 41, 59, 0.95) 0%, rgba(15, 23, 42, 0.98) 100%);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 16px;
  padding: 24px 28px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25), 0 8px 10px -6px rgba(0, 0, 0, 0.2);
}

.hero-badge {
  border-radius: 6px;
  letter-spacing: 0.5px;
}

.monitoring-hero-title {
  font-size: 1.75rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
}

.monitoring-hero-sub {
  font-size: 0.92rem;
  max-width: 720px;
  line-height: 1.45;
}

.hero-refresh-btn {
  border-radius: 10px;
  min-height: 44px;
  box-shadow: 0 4px 14px rgba(25, 118, 210, 0.35);
  transition: all 0.2s ease;
}

.hero-refresh-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(25, 118, 210, 0.45);
}

/* Stat KPI Cards */
.kpi-card {
  border-radius: 14px;
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  background: #ffffff;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.body--dark .kpi-card {
  background: rgba(30, 41, 59, 0.7);
  border-color: rgba(255, 255, 255, 0.08);
}

.kpi-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
}

.kpi-card--online {
  border-left: 4px solid #10b981;
}

.kpi-icon-wrap {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Header icon wrap */
.header-icon-wrap {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Pulsing dot */
.live-dot-pulse {
  display: inline-block;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #10b981;
  box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
  animation: livePulse 1.8s infinite;
}

@keyframes livePulse {
  0% {
    transform: scale(0.95);
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
  }
  70% {
    transform: scale(1);
    box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
  }
  100% {
    transform: scale(0.95);
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
  }
}

/* Main Card */
.monitoring-main-card {
  border-radius: 14px;
  border: 1px solid var(--border, rgba(0, 0, 0, 0.08));
  background: #ffffff;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
  overflow: hidden;
}

.body--dark .monitoring-main-card {
  background: rgba(30, 41, 59, 0.7);
  border-color: rgba(255, 255, 255, 0.08);
}

.toolbar-header {
  background: rgba(0, 0, 0, 0.015);
}

.body--dark .toolbar-header {
  background: rgba(255, 255, 255, 0.02);
}

.monitoring-filter-toggle {
  border: 1px solid var(--border, #e2e8f0);
  border-radius: 8px;
  padding: 2px;
}

.monitoring-filter-toggle :deep(.q-btn) {
  font-size: 0.78rem;
  font-weight: 600;
  border-radius: 6px;
  padding: 4px 10px;
}

.monitoring-search-input {
  min-width: 200px;
}

/* List Items */
.monitoring-users-list {
  background: transparent;
}

.monitoring-user-item {
  padding: 14px 18px;
  transition: background 0.15s ease;
  border-bottom: 1px solid var(--border, rgba(0, 0, 0, 0.05));
}

.monitoring-user-item:hover {
  background: rgba(0, 0, 0, 0.02) !important;
}

.body--dark .monitoring-user-item:hover {
  background: rgba(255, 255, 255, 0.03) !important;
}

.monitoring-user-item--online {
  border-left: 3px solid #10b981;
}

.monitoring-user-item--offline {
  border-left: 3px solid transparent;
}

.avatar-col {
  min-width: 54px;
}

.avatar-indicator-wrap {
  position: relative;
  display: inline-block;
}

.user-main-avatar {
  font-size: 14px;
  font-weight: 700;
}

.status-beacon {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 13px;
  height: 13px;
  border-radius: 50%;
  border: 2px solid #ffffff;
}

.body--dark .status-beacon {
  border-color: #1e293b;
}

.status-beacon--online {
  background: #10b981;
  box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.4);
}

.status-beacon--offline {
  background: #9ca3af;
}

.user-info-col {
  min-width: 200px;
}

.user-display-name {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--text-primary);
}

.role-badge {
  font-size: 0.72rem;
  font-weight: 600;
  border-radius: 6px;
}

.user-contact {
  color: var(--text-secondary);
}

.status-info-col {
  min-width: 240px;
}

/* Presence Pill */
.presence-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 9999px;
  font-size: 0.74rem;
  font-weight: 600;
}

.presence-badge--online {
  background: rgba(16, 185, 129, 0.12);
  color: #10b981;
}

.presence-badge--online .presence-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #10b981;
  box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.3);
}

.presence-badge--offline {
  background: rgba(156, 163, 175, 0.15);
  color: #6b7280;
}

.presence-badge--offline .presence-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #9ca3af;
}

.ip-chip {
  display: inline-flex;
  align-items: center;
  font-family: monospace;
  font-size: 0.8rem;
  background: #f1f5f9;
  padding: 3px 8px;
  border-radius: 6px;
  border: 1px solid #e2e8f0;
  color: var(--text-primary);
}

.body--dark .ip-chip {
  background: #1e293b;
  border-color: rgba(255, 255, 255, 0.1);
}

.duration-chip {
  display: inline-flex;
  align-items: center;
  font-size: 0.76rem;
  color: var(--text-secondary);
}

.last-seen-chip {
  font-size: 0.76rem;
}

.actions-col {
  min-width: 70px;
}

.disconnect-btn {
  transition: transform 0.15s ease;
}

.disconnect-btn:hover {
  transform: scale(1.1);
}

.text-ellipsis {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>
