<template>
  <div>
    <!-- Stats Cards -->
    <div class="row q-col-gutter-md q-mb-md">
      <div class="col-12 col-sm-6 col-md-3">
        <q-card flat bordered class="monitoring-stat-card">
          <q-card-section class="row items-center no-wrap q-gutter-md">
            <q-avatar color="primary" text-color="white" size="48px">
              <q-icon name="people" size="24px" />
            </q-avatar>
            <div>
              <div class="text-caption" style="opacity: 0.7">Total utilisateurs</div>
              <div class="text-h5 text-weight-bold">{{ stats.total_users }}</div>
            </div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card flat bordered class="monitoring-stat-card">
          <q-card-section class="row items-center no-wrap q-gutter-md">
            <q-avatar color="positive" text-color="white" size="48px">
              <q-icon name="circle" size="24px" />
            </q-avatar>
            <div>
              <div class="text-caption" style="opacity: 0.7">En ligne</div>
              <div class="text-h5 text-weight-bold">{{ stats.online_count }}</div>
            </div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card flat bordered class="monitoring-stat-card">
          <q-card-section class="row items-center no-wrap q-gutter-md">
            <q-avatar color="secondary" text-color="white" size="48px">
              <q-icon name="devices" size="24px" />
            </q-avatar>
            <div>
              <div class="text-caption" style="opacity: 0.7">Sessions actives</div>
              <div class="text-h5 text-weight-bold">{{ stats.total_sessions }}</div>
            </div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card flat bordered class="monitoring-stat-card">
          <q-card-section class="row items-center no-wrap q-gutter-md">
            <q-avatar color="warning" text-color="white" size="48px">
              <q-icon name="person_off" size="24px" />
            </q-avatar>
            <div>
              <div class="text-caption" style="opacity: 0.7">Hors ligne</div>
              <div class="text-h5 text-weight-bold">{{ stats.inactive_users }}</div>
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Users Table -->
    <q-card flat bordered class="monitoring-card">
      <q-card-section class="row items-center justify-between">
        <div class="row items-center q-gutter-sm">
          <q-icon name="people" size="20px" color="primary" />
          <div class="text-subtitle1 text-weight-bold">Utilisateurs</div>
          <q-badge color="primary" outline>{{ filteredUsers.length }}</q-badge>
        </div>
        <div class="row q-gutter-sm items-center">
          <q-btn-toggle
            v-model="statusFilter"
            dense
            flat
            no-caps
            toggle-color="primary"
            :options="[
              { label: 'Tous', value: 'all' },
              { label: 'En ligne', value: 'online' },
              { label: 'Hors ligne', value: 'offline' },
            ]"
            class="monitoring-filter-toggle"
          />
          <q-input
            v-model="searchQuery"
            dense
            outlined
            placeholder="Rechercher..."
            class="monitoring-search"
          >
            <template #prepend>
              <q-icon name="search" size="18px" />
            </template>
          </q-input>
          <q-btn flat dense color="primary" icon="refresh" :loading="loading" @click="loadUsers" />
        </div>
      </q-card-section>
      <q-separator />

      <!-- User List -->
      <div v-if="loading && !users.length" class="q-pa-lg text-center">
        <q-spinner color="primary" size="24px" />
        <div class="text-caption text-grey-6 q-mt-sm">Chargement...</div>
      </div>

      <div v-else-if="!filteredUsers.length" class="q-pa-lg text-center text-grey-5">
        Aucun utilisateur trouvé
      </div>

      <q-list v-else separator>
        <q-item
          v-for="user in filteredUsers"
          :key="user.id"
          :class="user.is_online ? 'monitoring-user--online' : ''"
        >
          <q-item-section avatar>
            <q-avatar :color="user.is_online ? 'positive' : 'grey-5'" text-color="white" size="40px">
              <q-icon v-if="user.is_online" name="check" size="20px" />
              <q-icon v-else name="person" size="20px" />
            </q-avatar>
          </q-item-section>

          <q-item-section>
            <q-item-label class="text-weight-medium">
              {{ user.nom }}
              <q-badge :color="roleColor(user.role)" outline class="q-ml-sm monitoring-role-badge">
                {{ roleLabel(user.role) }}
              </q-badge>
            </q-item-label>
            <q-item-label caption>
              {{ user.email }}
              <span v-if="user.telephone" class="q-ml-sm">· {{ user.telephone }}</span>
            </q-item-label>
          </q-item-section>

          <q-item-section side>
            <div class="row items-center q-gutter-sm">
              <!-- Sessions count -->
              <div v-if="user.active_sessions > 0" class="column items-center">
                <q-icon name="devices" size="16px" color="grey-6" />
                <div class="text-caption text-grey-6">{{ user.active_sessions }}</div>
              </div>

              <!-- Session duration -->
              <div v-if="user.active_sessions > 0 && formatSessionDuration(user.sessions)" class="column items-center" style="min-width: 55px">
                <q-icon name="timer" size="14px" color="grey-6" />
                <div class="text-caption text-weight-medium">{{ formatSessionDuration(user.sessions) }}</div>
              </div>

              <!-- Last activity -->
              <div class="column items-center" style="min-width: 60px">
                <div v-if="user.last_activity" class="text-caption">
                  {{ formatRelativeTime(user.last_activity) }}
                </div>
                <div v-else class="text-caption text-grey-4">Jamais</div>
              </div>
            </div>
          </q-item-section>

          <!-- Expandable sessions with IPs + Disconnect -->
          <q-item-section v-if="user.sessions && user.sessions.length" side>
            <div class="row items-center q-gutter-xs">
              <q-expansion-item dense>
                <template #header>
                  <div class="row items-center q-gutter-xs">
                    <q-icon name="devices" size="16px" color="grey-7" />
                    <q-icon name="expand_more" size="14px" color="grey-5" />
                  </div>
                </template>
                <q-card flat class="session-expand-card">
                  <q-list dense>
                    <q-item v-for="session in user.sessions" :key="session.token_id">
                      <q-item-section avatar>
                        <q-icon name="language" size="16px" :color="session.last_ip ? 'orange' : 'grey-5'" />
                      </q-item-section>
                      <q-item-section>
                        <q-item-label caption class="text-weight-medium">
                          {{ session.last_ip || 'IP inconnue' }}
                        </q-item-label>
                        <q-item-label caption>
                          <span v-if="session.last_user_agent">
                            {{ truncateUA(session.last_user_agent) }}
                          </span>
                          <span v-if="session.last_used_at">
                            · {{ formatRelativeTime(session.last_used_at) }}
                          </span>
                        </q-item-label>
                      </q-item-section>
                    </q-item>
                  </q-list>
                </q-card>
              </q-expansion-item>
              <q-btn
                v-if="user.active_sessions > 0"
                flat
                dense
                round
                icon="block"
                color="negative"
                size="sm"
                @click="confirmForceDisconnect(user)"
              >
                <q-tooltip>Déconnecter</q-tooltip>
              </q-btn>
            </div>
          </q-item-section>
        </q-item>
      </q-list>
    </q-card>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { filterVisibleUsers } from '../utils/hiddenUsers'

const $q = useQuasar()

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

const filteredUsers = computed(() => {
  let result = users.value

  if (statusFilter.value === 'online') {
    result = result.filter((u) => u.is_online)
  } else if (statusFilter.value === 'offline') {
    result = result.filter((u) => !u.is_online)
  }

  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase()
    result = result.filter(
      (u) =>
        u.nom?.toLowerCase().includes(q) ||
        u.email?.toLowerCase().includes(q) ||
        u.role?.toLowerCase().includes(q) ||
        u.telephone?.toLowerCase().includes(q) ||
        u.sessions?.some(s => s.last_ip?.includes(q)),
    )
  }

  return [...result].sort((a, b) => {
    if (a.is_online && !b.is_online) return -1
    if (!a.is_online && b.is_online) return 1
    return 0
  })
})

function roleLabel(role) {
  const map = {
    admin: 'Admin',
    dv: 'DV',
    installateur: 'Installateur',
    verificateur: 'Vérificateur',
    rts: 'RTS',
    sous_rts: 'S-RTS',
    super_admin: 'Super Admin',
    signature_client: 'Signature',
  }
  return map[role] || role
}

function roleColor(role) {
  const map = {
    admin: 'primary',
    dv: 'secondary',
    installateur: 'teal',
    verificateur: 'orange',
    rts: 'purple',
    sous_rts: 'deep-purple',
    super_admin: 'negative',
    signature_client: 'grey',
  }
  return map[role] || 'grey'
}

function formatRelativeTime(dateStr) {
  if (!dateStr) return '—'
  const date = new Date(dateStr)
  const now = new Date()
  const diffMs = now - date
  const diffSec = Math.floor(diffMs / 1000)
  const diffMin = Math.floor(diffSec / 60)
  const diffH = Math.floor(diffMin / 60)
  const diffD = Math.floor(diffH / 24)

  if (diffMin < 1) return "À l'instant"
  if (diffMin < 60) return `il y a ${diffMin} min`
  if (diffH < 24) return `il y a ${diffH}h`
  return `il y a ${diffD}j`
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
  if (ua.length <= 50) return ua
  return ua.substring(0, 50) + '…'
}

async function loadUsers() {
  loading.value = true
  try {
    const { data } = await http.get('/monitoring/users')
    users.value = filterVisibleUsers(data?.users || [])
    stats.value = data?.stats || {}
  } catch (e) {
    $q.notify({ type: 'negative', message: e?.response?.data?.message || 'Erreur chargement' })
  } finally {
    loading.value = false
  }
}

function confirmForceDisconnect(user) {
  $q.dialog({
    title: 'Déconnecter',
    message: `Voulez-vous déconnecter ${user.nom} (${user.email}) ?`,
    cancel: 'Annuler',
    ok: 'Déconnecter',
    color: 'negative',
  }).onOk(() => forceDisconnect(user.id))
}

async function forceDisconnect(userId) {
  try {
    await http.post(`/monitoring/force-disconnect/${userId}`)
    $q.notify({ type: 'positive', message: 'Utilisateur déconnecté.' })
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
.monitoring-stat-card {
  border-radius: 10px;
  border: 1px solid rgba(25, 118, 210, 0.15) !important;
}

.monitoring-card {
  border-radius: 10px;
}

.monitoring-search {
  max-width: 200px;
}

.monitoring-filter-toggle :deep(.q-btn) {
  padding: 2px 10px;
  font-size: 0.75rem;
  border: 1px solid rgba(0, 0, 0, 0.12);
  border-radius: 4px;
}

.monitoring-filter-toggle :deep(.q-btn--active) {
  border-color: var(--q-primary);
  background: rgba(25, 118, 210, 0.08);
}

.monitoring-role-badge {
  font-size: 0.65rem;
  padding: 1px 6px;
}

.monitoring-user--online {
  background: rgba(46, 125, 50, 0.04);
}

.monitoring-user--online:hover {
  background: rgba(46, 125, 50, 0.08);
}

.session-expand-card {
  background: rgba(230, 126, 34, 0.08) !important;
  border-left: 3px solid #e67e22;
  margin: 2px 0;
  border-radius: 0 6px 6px 0;
}

.session-expand-card :deep(.q-item__label--caption) {
  color: #d35400 !important;
  font-size: 0.78rem;
}

.session-expand-card :deep(.q-item) {
  min-height: 36px;
  padding: 4px 8px;
}
</style>
