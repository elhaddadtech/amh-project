<template>
  <q-tabs v-model="activeTab" class="text-primary q-mb-md" active-color="primary" indicator-color="primary" align="left" narrow-indicator>
    <q-tab name="gestion" no-caps>
      <template #default>
        <div class="row items-center q-gutter-xs">
          <q-icon name="manage_accounts" size="20px" />
          <span class="text-weight-medium">Gestion utilisateurs</span>
        </div>
      </template>
    </q-tab>
    <q-tab name="monitoring" no-caps>
      <template #default>
        <div class="row items-center q-gutter-xs">
          <q-icon name="cell_tower" size="20px" />
          <span class="text-weight-medium">Suivi en ligne</span>
          <q-badge v-if="onlineCount > 0" color="positive" rounded class="q-ml-xs" style="padding: 2px 5px;">
            {{ onlineCount }}
          </q-badge>
        </div>
      </template>
    </q-tab>
  </q-tabs>

  <q-tab-panels v-model="activeTab" animated>
    <!-- Tab Gestion -->
    <q-tab-panel name="gestion" class="q-pa-none">
      <div class="row items-center q-mb-md q-col-gutter-sm">
        <div class="col-12 col-sm-auto">
          <q-select
            v-model="statusFilter"
            :options="statusFilterOptions"
            option-value="value"
            option-label="label"
            emit-value
            map-options
            outlined
            dense
            label="Statut du compte"
            style="min-width: 200px"
            @update:model-value="load"
          />
        </div>
        <div class="col-auto">
          <q-btn color="primary" icon="add" label="Nouvel utilisateur" @click="openModal(null)">
            <q-tooltip>Créer un compte utilisateur</q-tooltip>
          </q-btn>
        </div>
      </div>
      <q-table flat bordered :rows="rows" :columns="cols" row-key="id" :loading="loading">
        <template #body-cell-role="p">
          <q-td :props="p">{{ roleLabelFr(p.row.role) }}</q-td>
        </template>
        <template #body-cell-actions="p">
          <q-td :props="p">
            <q-btn dense flat icon="edit" @click="openModal(p.row)">
              <q-tooltip>Modifier le profil et la signature</q-tooltip>
            </q-btn>
            <q-btn dense flat icon="vpn_key" @click="openPwd(p.row)">
              <q-tooltip>Définir un nouveau mot de passe</q-tooltip>
            </q-btn>
            <q-btn dense flat icon="delete" color="negative" @click="confirmRemoveUser(p.row)">
              <q-tooltip>Supprimer cet utilisateur</q-tooltip>
            </q-btn>
          </q-td>
        </template>
      </q-table>

      <ModalForm v-model="modal" :title="editId ? 'Modifier utilisateur' : 'Nouvel utilisateur'" @submit="save" :loading="saving">
        <q-input v-model="form.nom" outlined dense label="Nom" class="q-mb-sm" />
        <q-input v-model="form.email" outlined dense label="Email" class="q-mb-sm" />
        <q-select
          v-model="form.role"
          :options="roleOptions"
          option-value="value"
          option-label="label"
          emit-value
          map-options
          outlined
          dense
          label="Rôle"
          class="q-mb-sm"
        />
        <q-toggle v-model="form.active" label="Actif" class="q-mb-sm" />
        <q-input v-if="!editId" v-model="form.password" type="password" outlined dense label="Mot de passe" class="q-mb-sm" />
        <div class="q-mt-md">
          <div class="text-subtitle2 q-mb-xs">Signature</div>
          <div class="text-caption text-grey q-mb-sm">Signez dans le cadre ci-dessous (optionnel pour la création)</div>
          <SignaturePad
            :key="signaturePadKey"
            v-model="form.signature_data"
            :initial-data-url="signatureInitialUrl"
            :width="signatureCanvasW"
          />
        </div>
      </ModalForm>

      <ModalForm v-model="pwdModal" title="Réinitialiser mot de passe" submit-label="OK" @submit="savePwd" :loading="pwdLoading">
        <q-input v-model="pwdForm.password" type="password" outlined dense label="Nouveau mot de passe" class="q-mb-sm" />
        <q-input v-model="pwdForm.password_confirmation" type="password" outlined dense label="Confirmation" />
      </ModalForm>
    </q-tab-panel>

    <!-- Tab Monitoring -->
    <q-tab-panel name="monitoring" class="q-pa-none">
      <IpWhitelistPage />
    </q-tab-panel>
  </q-tab-panels>
</template>

<script setup>
import { ref, onMounted, defineAsyncComponent } from 'vue'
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
const statusFilter = ref('all')
const statusFilterOptions = [
  { label: 'Tous', value: 'all' },
  { label: 'Actifs uniquement', value: '1' },
  { label: 'Inactifs uniquement', value: '0' },
]
const modal = ref(false)
const saving = ref(false)
const editId = ref(null)
const form = ref({ active: true })
const signaturePadKey = ref(0)
const signatureInitialUrl = ref(null)
const signatureCanvasW = ref(400)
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

const pwdModal = ref(false)
const pwdLoading = ref(false)
const pwdUserId = ref(null)
const pwdForm = ref({ password: '', password_confirmation: '' })

const cols = [
  { name: 'nom', label: 'Nom', field: 'nom', align: 'left' },
  { name: 'email', label: 'Email', field: 'email', align: 'left' },
  { name: 'role', label: 'Rôle', field: 'role', align: 'left' },
  { name: 'actif', label: 'Actif', field: (r) => (r.active ? 'Oui' : 'Non'), align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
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
        active: u.active !== false,
        signature_data: sig,
      }
    } catch {
      signatureInitialUrl.value = null
      form.value = {
        nom: row.nom,
        email: row.email,
        role: row.role,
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
    notify.success('Enregistré')
    modal.value = false
    await load()
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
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
    notify.success('Mot de passe mis à jour')
    pwdModal.value = false
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    pwdLoading.value = false
  }
}

function confirmRemoveUser(row) {
  const nom = (row?.nom || '').trim() || `ID ${row?.id}`
  const email = (row?.email || '').trim()
  const details = email ? ` (${email})` : ''
  $q.dialog({
    title: 'Supprimer le compte ?',
    message: `Confirmer la suppression définitive de l'utilisateur « ${nom} »${details} ? Cette action est irréversible.`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/utilisateurs/${row.id}`)
      notify.success('Supprimé')
      await load()
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Erreur')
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
