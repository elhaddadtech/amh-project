<template>
  <div class="utilisateurs-page">
    <!-- Page Header & Navigation Tabs -->
    <div class="row items-center justify-between q-mb-md flex-wrap q-gutter-y-sm">
      <div class="row items-center q-gutter-sm">
        <q-avatar color="primary" text-color="white" icon="manage_accounts" size="42px" class="header-avatar" />
        <div>
          <div class="text-h6 text-weight-bold page-title">Gestion des utilisateurs</div>
          <div class="text-caption text-secondary">
            Comptes d'accès, permissions, signatures numériques et suivi des connexions actives
          </div>
        </div>
      </div>

      <!-- Segmented Tabs Navigation -->
      <div class="segmented-tabs-wrapper">
        <q-tabs
          v-model="activeTab"
          dense
          no-caps
          inline-label
          class="segmented-tabs"
          active-color="white"
          active-bg-color="primary"
          indicator-color="transparent"
        >
          <q-tab name="gestion" class="segmented-tab">
            <template #default>
              <div class="row items-center no-wrap q-gutter-xs">
                <q-icon name="people" size="18px" />
                <span class="text-weight-medium">Comptes utilisateurs</span>
                <q-badge v-if="filteredRows.length > 0" color="primary-soft" text-color="primary" rounded class="q-ml-xs">
                  {{ filteredRows.length }}
                </q-badge>
              </div>
            </template>
          </q-tab>
          <q-tab name="monitoring" class="segmented-tab">
            <template #default>
              <div class="row items-center no-wrap q-gutter-xs">
                <span class="live-pulse-wrapper">
                  <q-icon name="wifi_tethering" size="18px" />
                  <span v-if="onlineCount > 0" class="live-dot-pulse"></span>
                </span>
                <span class="text-weight-medium">Suivi en ligne</span>
                <q-badge v-if="onlineCount > 0" color="positive" rounded class="q-ml-xs live-badge">
                  {{ onlineCount }} en direct
                </q-badge>
              </div>
            </template>
          </q-tab>
        </q-tabs>
      </div>
    </div>

    <q-tab-panels v-model="activeTab" animated class="bg-transparent">
      <!-- ==================== TAB 1 : GESTION UTILISATEURS ==================== -->
      <q-tab-panel name="gestion" class="q-pa-none">
        <!-- KPI Summary Cards -->
        <div class="row q-col-gutter-sm q-mb-md">
          <div class="col-6 col-md-3">
            <q-card flat bordered class="kpi-card">
              <q-card-section class="q-py-sm q-px-md row items-center justify-between">
                <div>
                  <div class="kpi-label">Total comptes</div>
                  <div class="kpi-value">{{ rows.length }}</div>
                </div>
                <q-avatar color="primary" text-color="white" icon="groups" size="36px" class="kpi-icon" />
              </q-card-section>
            </q-card>
          </div>
          <div class="col-6 col-md-3">
            <q-card flat bordered class="kpi-card">
              <q-card-section class="q-py-sm q-px-md row items-center justify-between">
                <div>
                  <div class="kpi-label">Comptes actifs</div>
                  <div class="kpi-value text-positive">{{ activeCount }}</div>
                </div>
                <q-avatar color="positive" text-color="white" icon="check_circle" size="36px" class="kpi-icon" />
              </q-card-section>
            </q-card>
          </div>
          <div class="col-6 col-md-3">
            <q-card flat bordered class="kpi-card">
              <q-card-section class="q-py-sm q-px-md row items-center justify-between">
                <div>
                  <div class="kpi-label">Comptes inactifs</div>
                  <div class="kpi-value text-grey-6">{{ inactiveCount }}</div>
                </div>
                <q-avatar color="grey-6" text-color="white" icon="block" size="36px" class="kpi-icon" />
              </q-card-section>
            </q-card>
          </div>
          <div class="col-6 col-md-3">
            <q-card flat bordered class="kpi-card">
              <q-card-section class="q-py-sm q-px-md row items-center justify-between">
                <div>
                  <div class="kpi-label">Avec signature</div>
                  <div class="kpi-value text-info">{{ signedCount }}</div>
                </div>
                <q-avatar color="info" text-color="white" icon="draw" size="36px" class="kpi-icon" />
              </q-card-section>
            </q-card>
          </div>
        </div>

        <!-- Filter & Actions Bar -->
        <q-card flat bordered class="users-filter-card q-mb-md">
          <q-card-section class="q-py-sm q-px-md">
            <div class="row items-center justify-between q-col-gutter-sm">
              <!-- Search & Filters -->
              <div class="col-12 col-md-8 row items-center q-col-gutter-sm">
                <!-- Search bar -->
                <div class="col-12 col-sm-5">
                  <q-input
                    v-model="searchQuery"
                    dense
                    outlined
                    placeholder="Rechercher nom, email..."
                    class="filter-input"
                    clearable
                  >
                    <template #prepend>
                      <q-icon name="search" size="18px" color="grey-6" />
                    </template>
                  </q-input>
                </div>

                <!-- Role Filter -->
                <div class="col-6 col-sm-4">
                  <q-select
                    v-model="roleFilter"
                    :options="filterRoleOptions"
                    option-value="value"
                    option-label="label"
                    emit-value
                    map-options
                    outlined
                    dense
                    label="Filtrer par rôle"
                    class="filter-input"
                  />
                </div>

                <!-- Status Filter -->
                <div class="col-6 col-sm-3">
                  <q-select
                    v-model="statusFilter"
                    :options="statusFilterOptions"
                    option-value="value"
                    option-label="label"
                    emit-value
                    map-options
                    outlined
                    dense
                    label="Statut"
                    class="filter-input"
                    @update:model-value="load"
                  />
                </div>
              </div>

              <!-- Action button -->
              <div class="col-12 col-md-auto row items-center justify-end q-gutter-sm">
                <q-btn
                  flat
                  round
                  dense
                  color="grey-7"
                  icon="refresh"
                  :loading="loading"
                  @click="load"
                >
                  <q-tooltip>Actualiser la liste</q-tooltip>
                </q-btn>
                <q-btn
                  unelevated
                  color="primary"
                  icon="person_add"
                  label="Nouvel utilisateur"
                  class="add-user-btn"
                  @click="openModal(null)"
                >
                  <q-tooltip>Créer un compte utilisateur</q-tooltip>
                </q-btn>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Users Table -->
        <q-card flat bordered class="users-table-card">
          <q-table
            flat
            :rows="filteredRows"
            :columns="cols"
            row-key="id"
            :loading="loading"
            :pagination="pagination"
            class="users-table"
          >
            <!-- User Info (Avatar + Name + Email) -->
            <template #body-cell-nom="p">
              <q-td :props="p">
                <div class="row items-center no-wrap q-gutter-sm">
                  <q-avatar :color="getRoleConfig(p.row.role).color" text-color="white" size="36px" class="user-avatar-badge">
                    {{ getUserInitials(p.row.nom) }}
                  </q-avatar>
                  <div class="user-details">
                    <div class="row items-center q-gutter-xs">
                      <span class="user-name">{{ p.row.nom }}</span>
                      <q-icon
                        v-if="p.row.signature_image_path || p.row.signature_data"
                        name="draw"
                        size="14px"
                        color="positive"
                      >
                        <q-tooltip>Signature numérique configurée</q-tooltip>
                      </q-icon>
                    </div>
                    <div class="user-email text-caption">
                      {{ p.row.email }}
                      <span v-if="p.row.telephone" class="q-ml-xs text-grey-6">· {{ p.row.telephone }}</span>
                    </div>
                  </div>
                </div>
              </q-td>
            </template>

            <!-- Role Badge -->
            <template #body-cell-role="p">
              <q-td :props="p">
                <q-chip
                  dense
                  outline
                  :color="getRoleConfig(p.row.role).color"
                  class="role-chip"
                >
                  <q-icon :name="getRoleConfig(p.row.role).icon" size="14px" class="q-mr-xs" />
                  {{ roleLabelFr(p.row.role) }}
                </q-chip>
              </q-td>
            </template>

            <!-- Status Indicator -->
            <template #body-cell-actif="p">
              <q-td :props="p">
                <div class="status-pill" :class="p.row.active ? 'status-pill--active' : 'status-pill--inactive'">
                  <span class="status-dot"></span>
                  <span>{{ p.row.active ? 'Actif' : 'Inactif' }}</span>
                </div>
              </q-td>
            </template>

            <!-- Signature Indicator -->
            <template #body-cell-signature="p">
              <q-td :props="p">
                <div v-if="p.row.signature_image_path || p.row.signature_data" class="signature-tag signature-tag--yes">
                  <q-icon name="check_circle" size="14px" class="q-mr-xs" />
                  <span>Enregistrée</span>
                </div>
                <div v-else class="signature-tag signature-tag--no">
                  <q-icon name="remove_circle_outline" size="14px" class="q-mr-xs" />
                  <span>Non définie</span>
                </div>
              </q-td>
            </template>

            <!-- Action Buttons -->
            <template #body-cell-actions="p">
              <q-td :props="p">
                <div class="row items-center justify-end q-gutter-xs">
                  <q-btn
                    dense
                    flat
                    round
                    color="primary"
                    icon="edit"
                    size="sm"
                    class="action-btn"
                    @click="openModal(p.row)"
                  >
                    <q-tooltip>Modifier le profil et la signature</q-tooltip>
                  </q-btn>
                  <q-btn
                    dense
                    flat
                    round
                    color="amber-9"
                    icon="vpn_key"
                    size="sm"
                    class="action-btn"
                    @click="openPwd(p.row)"
                  >
                    <q-tooltip>Définir un nouveau mot de passe</q-tooltip>
                  </q-btn>
                  <q-btn
                    dense
                    flat
                    round
                    color="negative"
                    icon="delete_outline"
                    size="sm"
                    class="action-btn"
                    @click="confirmRemoveUser(p.row)"
                  >
                    <q-tooltip>Supprimer cet utilisateur</q-tooltip>
                  </q-btn>
                </div>
              </q-td>
            </template>

            <!-- Empty State -->
            <template #no-data>
              <div class="full-width column flex-center q-pa-xl text-grey-7">
                <q-icon name="person_search" size="52px" color="grey-4" class="q-mb-md" />
                <div class="text-subtitle1 text-weight-medium text-grey-8">Aucun utilisateur trouvé</div>
                <div class="text-caption text-grey-6 q-mb-md text-center" style="max-width: 360px">
                  Aucun compte ne correspond à vos critères de recherche actuels.
                </div>
                <q-btn
                  v-if="searchQuery || (statusFilter && statusFilter !== 'all') || (roleFilter && roleFilter !== 'all')"
                  unelevated
                  no-caps
                  color="primary"
                  icon="filter_alt_off"
                  label="Réinitialiser les filtres"
                  @click="resetFilters"
                />
              </div>
            </template>
          </q-table>
        </q-card>

        <!-- Create / Edit User Modal -->
        <ModalForm
          v-model="modal"
          :title="editId ? 'Modifier l\'utilisateur' : 'Créer un nouvel utilisateur'"
          :submit-label="editId ? 'Mettre à jour' : 'Enregistrer'"
          @submit="save"
          :loading="saving"
        >
          <div class="q-gutter-y-sm">
            <q-input
              v-model="form.nom"
              outlined
              dense
              label="Nom complet *"
              placeholder="Ex: Mohammed Alami"
            >
              <template #prepend>
                <q-icon name="person" size="18px" />
              </template>
            </q-input>

            <q-input
              v-model="form.email"
              outlined
              dense
              type="email"
              label="Adresse email *"
              placeholder="Ex: m.alami@amh.ma"
            >
              <template #prepend>
                <q-icon name="email" size="18px" />
              </template>
            </q-input>

            <div class="row q-col-gutter-sm">
              <div class="col-12 col-sm-6">
                <q-select
                  v-model="form.role"
                  :options="roleOptions"
                  option-value="value"
                  option-label="label"
                  emit-value
                  map-options
                  outlined
                  dense
                  label="Rôle attribué *"
                >
                  <template #prepend>
                    <q-icon :name="getRoleConfig(form.role).icon" size="18px" :color="getRoleConfig(form.role).color" />
                  </template>
                </q-select>
              </div>
              <div class="col-12 col-sm-6">
                <q-input
                  v-model="form.telephone"
                  outlined
                  dense
                  label="Téléphone"
                  placeholder="06XX XX XX XX"
                >
                  <template #prepend>
                    <q-icon name="phone" size="18px" />
                  </template>
                </q-input>
              </div>
            </div>

            <div class="status-toggle-box q-pa-sm rounded-borders">
              <q-toggle
                v-model="form.active"
                color="positive"
                label="Compte actif (autoriser la connexion)"
              />
            </div>

            <q-input
              v-if="!editId"
              v-model="form.password"
              type="password"
              outlined
              dense
              label="Mot de passe initial *"
              placeholder="Minimum 8 caractères"
            >
              <template #prepend>
                <q-icon name="lock" size="18px" />
              </template>
            </q-input>

            <!-- Signature Pad Box -->
            <div class="signature-section q-mt-sm">
              <div class="row items-center justify-between q-mb-xs">
                <div class="text-subtitle2 text-weight-bold row items-center q-gutter-xs">
                  <q-icon name="draw" color="primary" />
                  <span>Signature numérique</span>
                </div>
                <span class="text-caption text-grey-6">Optionnelle pour la création</span>
              </div>
              <div class="signature-canvas-container">
                <SignaturePad
                  :key="signaturePadKey"
                  v-model="form.signature_data"
                  :initial-data-url="signatureInitialUrl"
                  :width="signatureCanvasW"
                />
              </div>
            </div>
          </div>
        </ModalForm>

        <!-- Password Reset Modal -->
        <ModalForm
          v-model="pwdModal"
          title="Réinitialiser le mot de passe"
          submit-label="Enregistrer le mot de passe"
          @submit="savePwd"
          :loading="pwdLoading"
        >
          <div class="q-gutter-y-sm">
            <div class="text-caption text-grey-7 q-mb-xs">
              Saisissez un nouveau mot de passe sécurisé pour l'utilisateur sélectionné.
            </div>
            <q-input
              v-model="pwdForm.password"
              type="password"
              outlined
              dense
              label="Nouveau mot de passe *"
              placeholder="Minimum 8 caractères"
            >
              <template #prepend>
                <q-icon name="lock_reset" size="18px" />
              </template>
            </q-input>
            <q-input
              v-model="pwdForm.password_confirmation"
              type="password"
              outlined
              dense
              label="Confirmer le nouveau mot de passe *"
            >
              <template #prepend>
                <q-icon name="lock_clock" size="18px" />
              </template>
            </q-input>
          </div>
        </ModalForm>
      </q-tab-panel>

      <!-- ==================== TAB 2 : SUIVI EN LIGNE ==================== -->
      <q-tab-panel name="monitoring" class="q-pa-none">
        <IpWhitelistPage />
      </q-tab-panel>
    </q-tab-panels>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, defineAsyncComponent } from 'vue'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { useNotificationStore } from '../stores/notification'
import SignaturePad from '../components/ui/SignaturePad.vue'
import { useDataRefreshListener } from '../composables/useDataRefreshListener'
import { roleLabelFr } from '../utils/demandeListDisplay'
import { filterVisibleUsers } from '../utils/hiddenUsers'
import LazyModalLoader from '../components/ui/LazyModalLoader.vue'
import IpWhitelistPage from './IpWhitelistPage.vue'

const ModalForm = defineAsyncComponent({
  loader: () => import('../components/ui/ModalForm.vue'),
  delay: 0,
  timeout: 10000,
  loadingComponent: LazyModalLoader,
})

const notify = useNotificationStore()
const $q = useQuasar()
const rows = ref([])
const loading = ref(false)
const activeTab = ref('gestion')
const onlineCount = ref(0)
const searchQuery = ref('')
const roleFilter = ref('all')
const statusFilter = ref('all')

const statusFilterOptions = [
  { label: 'Tous les statuts', value: 'all' },
  { label: 'Actifs uniquement', value: '1' },
  { label: 'Inactifs uniquement', value: '0' },
]

const filterRoleOptions = [
  { label: 'Tous les rôles', value: 'all' },
  { label: 'Administrateur', value: 'admin' },
  { label: 'ADV', value: 'dv' },
  { label: 'Vérificateur', value: 'verificateur' },
  { label: 'Installateur', value: 'installateur' },
  { label: 'RTC', value: 'rts' },
  { label: 'S-RTC', value: 'sous_rts' },
  { label: 'RC', value: 'rc' },
  { label: 'DR', value: 'dr' },
  { label: 'RQ', value: 'rq' },
  { label: 'Signature client', value: 'signature_client' },
]

const roleOptions = [
  { label: 'Administrateur', value: 'admin' },
  { label: 'ADV', value: 'dv' },
  { label: 'Vérificateur', value: 'verificateur' },
  { label: 'Installateur', value: 'installateur' },
  { label: 'RTC', value: 'rts' },
  { label: 'S-RTC', value: 'sous_rts' },
  { label: 'RC', value: 'rc' },
  { label: 'DR', value: 'dr' },
  { label: 'RQ', value: 'rq' },
  { label: 'Signature client', value: 'signature_client' },
]

const pagination = ref({
  rowsPerPage: 20,
})

const ROLE_META = {
  admin: { color: 'deep-purple', icon: 'admin_panel_settings' },
  dv: { color: 'primary', icon: 'support_agent' },
  installateur: { color: 'teal-7', icon: 'build' },
  verificateur: { color: 'amber-9', icon: 'fact_check' },
  rts: { color: 'red-8', icon: 'gavel' },
  sous_rts: { color: 'deep-orange-7', icon: 'assignment_turned_in' },
  rc: { color: 'indigo-7', icon: 'verified_user' },
  dr: { color: 'blue-8', icon: 'manage_accounts' },
  rq: { color: 'cyan-8', icon: 'policy' },
  signature_client: { color: 'blue-grey-6', icon: 'draw' },
}

function getRoleConfig(role) {
  const k = String(role || '').toLowerCase()
  return ROLE_META[k] || { color: 'grey-7', icon: 'person' }
}

function getUserInitials(name) {
  if (!name) return '?'
  const parts = name.trim().split(/\s+/)
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase()
  }
  return name.slice(0, 2).toUpperCase()
}

const activeCount = computed(() => rows.value.filter((r) => r.active).length)
const inactiveCount = computed(() => rows.value.filter((r) => !r.active).length)
const signedCount = computed(() => rows.value.filter((r) => r.signature_image_path || r.signature_data).length)

const filteredRows = computed(() => {
  let list = rows.value || []

  if (roleFilter.value && roleFilter.value !== 'all') {
    list = list.filter((r) => r.role === roleFilter.value)
  }

  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase().trim()
    list = list.filter(
      (r) =>
        (r.nom && r.nom.toLowerCase().includes(q)) ||
        (r.email && r.email.toLowerCase().includes(q)) ||
        (r.telephone && r.telephone.toLowerCase().includes(q)),
    )
  }

  return list
})

function resetFilters() {
  searchQuery.value = ''
  roleFilter.value = 'all'
  statusFilter.value = 'all'
  load()
}

const modal = ref(false)
const saving = ref(false)
const editId = ref(null)
const form = ref({ active: true, role: 'dv' })
const signaturePadKey = ref(0)
const signatureInitialUrl = ref(null)
const signatureCanvasW = ref(400)

const pwdModal = ref(false)
const pwdLoading = ref(false)
const pwdUserId = ref(null)
const pwdForm = ref({ password: '', password_confirmation: '' })

const cols = [
  { name: 'nom', label: 'Utilisateur', field: 'nom', align: 'left', sortable: true },
  { name: 'role', label: 'Rôle', field: 'role', align: 'left', sortable: true },
  { name: 'actif', label: 'Statut', field: 'active', align: 'center', sortable: true },
  { name: 'signature', label: 'Signature', field: 'signature_image_path', align: 'center' },
  { name: 'actions', label: 'Actions', field: 'id', align: 'right' },
]

async function load() {
  loading.value = true
  try {
    const params = { per_page: 200 }
    if (statusFilter.value && statusFilter.value !== 'all') {
      params.active = statusFilter.value
    }
    const { data } = await http.get('/utilisateurs', { params })
    rows.value = filterVisibleUsers(data.data || [])
  } finally {
    loading.value = false
  }
}

async function openModal(row) {
  editId.value = row?.id || null
  signaturePadKey.value += 1
  signatureCanvasW.value = typeof window !== 'undefined' ? Math.min(420, Math.max(280, window.innerWidth - 96)) : 400
  if (row) {
    try {
      const { data } = await http.get(`/utilisateurs/${row.id}`)
      const u = data.data ?? data
      const sigRaw = u.signature_data && String(u.signature_data).startsWith('data:image') ? String(u.signature_data) : null
      const sig = isValidDataImage(sigRaw) ? sigRaw : (u.signature_image_path ? String(u.signature_image_path) : null)
      signatureInitialUrl.value = sig
      form.value = {
        nom: u.nom,
        email: u.email,
        role: u.role,
        telephone: u.telephone || '',
        active: u.active !== false,
        signature_data: sig,
      }
    } catch {
      signatureInitialUrl.value = null
      form.value = {
        nom: row.nom,
        email: row.email,
        role: row.role,
        telephone: row.telephone || '',
        active: row.active !== false,
        signature_data: null,
      }
    }
  } else {
    signatureInitialUrl.value = null
    form.value = {
      nom: '',
      email: '',
      role: 'dv',
      telephone: '',
      password: '',
      active: true,
      signature_data: null,
    }
  }
  modal.value = true
}

function openPwd(row) {
  pwdUserId.value = row.id
  pwdForm.value = { password: '', password_confirmation: '' }
  pwdModal.value = true
}

async function save() {
  saving.value = true
  try {
    const payload = { ...form.value }
    const inlineSig = payload.signature_data && String(payload.signature_data).startsWith('data:image') ? String(payload.signature_data) : null
    const signatureFile = isValidDataImage(inlineSig) ? dataUrlToFile(inlineSig, `signature-user-${editId.value || 'new'}.png`) : null
    if (editId.value) {
      delete payload.password
      if (signatureFile) {
        const fd = new FormData()
        fd.append('nom', payload.nom)
        fd.append('email', payload.email)
        fd.append('role', payload.role)
        if (payload.telephone) fd.append('telephone', payload.telephone)
        fd.append('active', payload.active ? '1' : '0')
        fd.append('signature_image', signatureFile)
        fd.append('_method', 'PUT')
        if (Object.prototype.hasOwnProperty.call(payload, 'signature_active')) {
          fd.append('signature_active', payload.signature_active ? '1' : '0')
        }
        await http.post(`/utilisateurs/${editId.value}`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
      } else {
        delete payload.signature_data
        await http.put(`/utilisateurs/${editId.value}`, payload)
      }
    } else {
      if (signatureFile) {
        const fd = new FormData()
        fd.append('nom', payload.nom)
        fd.append('email', payload.email)
        fd.append('role', payload.role)
        if (payload.telephone) fd.append('telephone', payload.telephone)
        fd.append('password', payload.password || '')
        fd.append('active', payload.active ? '1' : '0')
        fd.append('signature_image', signatureFile)
        if (Object.prototype.hasOwnProperty.call(payload, 'signature_active')) {
          fd.append('signature_active', payload.signature_active ? '1' : '0')
        }
        await http.post('/utilisateurs', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
      } else {
        payload.signature_data = null
        await http.post('/utilisateurs', payload)
      }
    }
    notify.success('Utilisateur enregistré avec succès')
    modal.value = false
    await load()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur lors de l\'enregistrement')
  } finally {
    saving.value = false
  }
}

function dataUrlToFile(dataUrl, fileName = 'signature.png') {
  if (!dataUrl || !dataUrl.startsWith('data:')) return null
  const commaIdx = dataUrl.indexOf(',')
  if (commaIdx === -1) return null
  const meta = dataUrl.slice(5, commaIdx)
  const b64 = dataUrl.slice(commaIdx + 1)
  const mime = meta.split(';')[0] || 'image/png'
  try {
    const binary = atob(b64)
    const bytes = new Uint8Array(binary.length)
    for (let i = 0; i < binary.length; i += 1) {
      bytes[i] = binary.charCodeAt(i)
    }
    return new File([bytes], fileName, { type: mime })
  } catch {
    return null
  }
}

function isValidDataImage(value) {
  if (!value || typeof value !== 'string') return false
  const s = value.trim()
  if (!s.startsWith('data:image/') || !s.includes(';base64,')) return false
  const commaIdx = s.indexOf(',')
  if (commaIdx === -1) return false
  const b64 = s.slice(commaIdx + 1).replace(/\s+/g, '')
  if (!b64) return false
  try {
    atob(b64)
    return true
  } catch {
    return false
  }
}

async function savePwd() {
  pwdLoading.value = true
  try {
    await http.post(`/utilisateurs/${pwdUserId.value}/reinitialiser-mot-de-passe`, pwdForm.value)
    notify.success('Mot de passe mis à jour avec succès')
    pwdModal.value = false
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur lors du changement de mot de passe')
  } finally {
    pwdLoading.value = false
  }
}

function confirmRemoveUser(row) {
  const nom = (row?.nom || '').trim() || `ID ${row?.id}`
  const email = (row?.email || '').trim()
  const details = email ? ` (${email})` : ''
  $q.dialog({
    title: 'Supprimer le compte utilisateur ?',
    message: `Confirmer la suppression définitive de l'utilisateur « ${nom} »${details} ? Cette action est irréversible.`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/utilisateurs/${row.id}`)
      notify.success('Utilisateur supprimé')
      await load()
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Erreur lors de la suppression')
    }
  })
}

onMounted(() => {
  load()
  fetchOnlineCount()
})
useDataRefreshListener(load)

async function fetchOnlineCount() {
  try {
    const { data } = await http.get('/monitoring/users')
    onlineCount.value = data?.stats?.online_count || 0
  } catch {
    // silently fail
  }
}
</script>

<style scoped>
.utilisateurs-page {
  width: 100%;
}

.header-avatar {
  box-shadow: 0 4px 12px rgba(249, 115, 22, 0.25);
}

.page-title {
  color: var(--text-primary);
  line-height: 1.2;
}

/* Segmented Tabs */
.segmented-tabs-wrapper {
  background: var(--bg-hover, #f1f5f9);
  padding: 4px;
  border-radius: 12px;
  border: 1px solid var(--border, #e2e8f0);
}

.segmented-tabs {
  border-radius: 8px;
}

.segmented-tab {
  border-radius: 8px;
  min-height: 38px;
  padding: 0 16px;
  transition: all 0.2s ease;
}

.live-pulse-wrapper {
  position: relative;
  display: inline-flex;
  align-items: center;
}

.live-dot-pulse {
  position: absolute;
  top: -2px;
  right: -2px;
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

.live-badge {
  font-size: 0.72rem;
  font-weight: 600;
  padding: 2px 7px;
}

/* KPI Cards */
.kpi-card {
  background: var(--bg-secondary);
  border-color: var(--border);
  border-radius: 10px;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.kpi-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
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
  color: var(--text-primary);
  line-height: 1.2;
}

.kpi-icon {
  box-shadow: 0 3px 8px rgba(0, 0, 0, 0.08);
}

/* Filter Card */
.users-filter-card {
  background: var(--bg-secondary);
  border-color: var(--border);
  border-radius: 10px;
}

.filter-input {
  min-width: 140px;
}

.add-user-btn {
  font-weight: 600;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(249, 115, 22, 0.25);
}

/* Table Card */
.users-table-card {
  background: var(--bg-secondary);
  border-color: var(--border);
  border-radius: 10px;
  overflow: hidden;
}

.users-table :deep(thead th) {
  font-size: 0.78rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--text-secondary);
  background: var(--bg-hover, #f8fafc);
  padding: 12px 16px;
}

.users-table :deep(tbody td) {
  padding: 10px 16px;
  font-size: 0.88rem;
  border-bottom: 1px solid var(--border);
}

.users-table :deep(tbody tr:hover) {
  background: var(--bg-hover) !important;
}

.user-avatar-badge {
  font-size: 13px;
  font-weight: 700;
  flex-shrink: 0;
}

.user-name {
  font-weight: 600;
  color: var(--text-primary);
}

.user-email {
  color: var(--text-secondary);
  font-size: 0.78rem;
}

.role-chip {
  font-size: 0.76rem;
  font-weight: 600;
  border-radius: 6px;
}

/* Status Pill */
.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 9999px;
  font-size: 0.76rem;
  font-weight: 600;
}

.status-pill--active {
  background: rgba(16, 185, 129, 0.12);
  color: #10b981;
}

.status-pill--active .status-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #10b981;
  box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.3);
}

.status-pill--inactive {
  background: rgba(156, 163, 175, 0.15);
  color: #6b7280;
}

.status-pill--inactive .status-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #9ca3af;
}

/* Signature Tag */
.signature-tag {
  display: inline-flex;
  align-items: center;
  font-size: 0.76rem;
  font-weight: 500;
}

.signature-tag--yes {
  color: #10b981;
}

.signature-tag--no {
  color: #9ca3af;
}

.action-btn {
  transition: transform 0.15s ease;
}

.action-btn:hover {
  transform: scale(1.1);
}

/* Form Styles */
.status-toggle-box {
  background: var(--bg-hover, #f8fafc);
  border: 1px solid var(--border);
}

.signature-section {
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 10px;
  background: var(--bg-hover, #f8fafc);
}

.signature-canvas-container {
  display: flex;
  justify-content: center;
}
</style>
