<template>
  <div class="cv-page">
    <div class="row items-center q-mb-md">
      <div class="text-h5 col cv-page__title">Clients &amp; Véhicules</div>
      <q-btn color="primary" icon="add" label="Nouveau client" @click="openClientModal(null)">
        <q-tooltip>Créer un client</q-tooltip>
      </q-btn>
    </div>

    <div class="row q-col-gutter-md items-end q-mb-md">
      <div class="col-12 col-md-6 col-lg-5">
        <q-input
          v-model="search"
          dense
          outlined
          clearable
          label="Rechercher (propriétaire, ICE, CIN, contact, immat., châssis…)"
          debounce="300"
          @update:model-value="onSearchChange"
        >
          <template #prepend>
            <q-icon name="search" aria-hidden="true" />
          </template>
        </q-input>
      </div>
    </div>

    <q-inner-loading :showing="loading && !rows.length" color="primary" />

    <div class="column q-gutter-lg">
      <q-card
        v-for="client in rows"
        :key="client.id"
        flat
        bordered
        class="cv-card"
      >
        <q-card-section class="cv-card__head row items-start q-col-gutter-sm">
          <div class="col">
            <div class="row items-center q-gutter-sm no-wrap">
              <q-icon name="assignment_ind" size="22px" color="primary" aria-hidden="true" />
              <div class="text-h6 text-weight-bold ellipsis cv-up">{{ proprietaireClientCardLabel(client) }}</div>
            </div>
            <div class="cv-card__meta q-mt-sm column q-gutter-xs">
              <div v-if="emailLine(client)" class="row items-center no-wrap q-gutter-xs">
                <q-icon name="email" size="18px" class="cv-card__ico" aria-hidden="true" />
                <span class="text-caption cv-up">{{ emailLine(client) }}</span>
              </div>
              <div v-if="(client.telephone || '').trim()" class="row items-center no-wrap q-gutter-xs">
                <q-icon name="phone" size="18px" class="cv-card__ico" aria-hidden="true" />
                <span class="text-caption cv-up">{{ client.telephone }}</span>
              </div>
              <div v-if="adresseLine(client)" class="row items-start no-wrap q-gutter-xs">
                <q-icon name="place" size="18px" class="cv-card__ico q-mt-xs" aria-hidden="true" />
                <span class="text-caption cv-up">{{ adresseLine(client) }}</span>
              </div>
              <div class="text-caption text-grey-7 q-mt-xs">
                {{ countLabel(client.vehicules_count, 'véhicule', 'véhicules') }}
                ·
                {{ countLabel(client.demandes_count, 'demande', 'demandes') }}
              </div>
            </div>
          </div>
          <div class="row no-wrap items-center q-gutter-xs">
            <q-btn dense flat round icon="edit" color="primary" aria-label="Modifier le client" @click="openClientModal(client)">
              <q-tooltip>Modifier ce client</q-tooltip>
            </q-btn>
            <q-btn dense flat round icon="delete" color="negative" aria-label="Supprimer le client" @click="confirmRemoveClient(client)">
              <q-tooltip>Supprimer ce client</q-tooltip>
            </q-btn>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-section class="q-pt-md">
          <q-markup-table
            v-if="(client.vehicules || []).length"
            flat
            dense
            bordered
            class="cv-veh-table bg-transparent"
            wrap-cells
          >
            <thead>
              <tr>
                <th class="text-left">Propriétaire</th>
                <th class="text-left">Marque</th>
                <th class="text-left">Immatriculation</th>
                <th class="text-left">N° châssis</th>
                <th class="text-left">Date MEC</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="v in client.vehicules" :key="v.id">
                <td class="cv-up">{{ (v.proprietaire || '').trim() || '—' }}</td>
                <td class="cv-up">{{ v.marque || '—' }}</td>
                <td class="cv-up">{{ v.immatriculation || '—' }}</td>
                <td class="text-caption cv-up">{{ v.numero_chassis || '—' }}</td>
                <td>{{ formatMec(v.date_mec) }}</td>
                <td class="text-right">
                  <q-btn dense flat color="primary" label="Voir" no-caps @click="openVehiculeModal(v, client.id)">
                    <q-tooltip>Ouvrir / modifier ce véhicule</q-tooltip>
                  </q-btn>
                  <q-btn dense flat round icon="delete" color="negative" @click="confirmRemoveVehicule(v, client)">
                    <q-tooltip>Supprimer ce véhicule</q-tooltip>
                  </q-btn>
                </td>
              </tr>
            </tbody>
          </q-markup-table>
          <div v-else class="text-caption text-grey-7 q-mb-md">Aucun véhicule pour ce client.</div>

          <q-btn
            outline
            color="primary"
            icon="add"
            label="Ajouter un véhicule"
            no-caps
            class="q-mt-sm"
            @click="openVehiculeModal(null, client.id)"
          />
        </q-card-section>
      </q-card>
    </div>

    <div v-if="!rows.length && !loading" class="text-center text-grey-7 q-pa-xl">
      Aucun client ne correspond à la recherche.
    </div>

    <div class="row items-center justify-end q-mt-md q-gutter-sm cv-pagination">
      <q-btn flat dense label="Précédent" icon="chevron_left" :disable="pagination.page <= 1" @click="goPage(pagination.page - 1)" />
      <span class="text-caption text-grey-7">Page {{ pagination.page }} sur {{ totalPages }}</span>
      <q-btn flat dense label="Suivant" icon-right="chevron_right" :disable="pagination.page >= totalPages" @click="goPage(pagination.page + 1)" />
    </div>

    <ModalForm
      v-model="clientModal"
      :title="clientEditId ? 'Modifier client' : 'Nouveau client'"
      @submit="saveClient"
      :loading="clientSaving"
    >
      <q-input v-model="clientForm.nom" outlined dense label="Nom *" class="q-mb-sm" />
      <q-input v-model="clientForm.ice" outlined dense label="ICE" class="q-mb-sm" />
      <q-input v-model="clientForm.cin" outlined dense label="CIN" class="q-mb-sm" />
      <q-input v-model="clientForm.adresse" outlined dense type="textarea" autogrow label="Adresse" class="q-mb-sm" />
      <q-input v-model="clientForm.telephone" outlined dense label="Téléphone" class="q-mb-sm" />
      <q-input v-model="clientForm.email" outlined dense label="Email" class="q-mb-sm" />
      <q-input v-model="clientForm.contact_personne" outlined dense label="Personne de contact" class="q-mb-sm" />

      <q-separator class="q-my-md" />
      <div class="text-subtitle2">Carte grise (dossier client)</div>
      <div class="text-caption text-grey-7 q-mb-sm">
        Optionnel — jusqu’à 2 photos partagées avec les véhicules de ce client. Envoyées à l’enregistrement.
      </div>
      <template v-if="clientEditId">
        <q-linear-progress v-if="clientCarteLoading" indeterminate color="primary" size="4px" class="q-mb-sm" />
        <div v-else-if="clientCarteDocs.length" class="row q-col-gutter-sm q-mb-md">
          <div v-for="doc in clientCarteDocs" :key="doc.id" class="col-6 col-sm-4">
            <PhotoDocumentPreviewCard
              :preview-url="clientCartePreviewUrl(doc.id)"
              :loading="clientCarteLoading"
              :error-message="clientCartePreviewError(doc.id)"
            >
              <template #actions>
                <q-btn flat dense color="negative" icon="delete" label="Retirer" no-caps @click="confirmDeleteClientCarte(doc)" />
              </template>
            </PhotoDocumentPreviewCard>
          </div>
        </div>
      </template>
      <PhotoPairUploader
        v-model="clientCarteGrisePair"
        optional
        label-prefix="Ajouter carte grise"
        caption="1 ou 2 images (20 Mo max chacune), avec « Enregistrer »."
      />
    </ModalForm>

    <ModalForm
      v-model="vehiculeModal"
      :title="vehiculeEditId ? 'Modifier véhicule' : 'Nouveau véhicule'"
      @submit="saveVehicule"
      :loading="vehiculeSaving"
    >
      <q-select
        v-model="vehiculeForm.client_id"
        :options="clientOptionsForSelect"
        option-value="id"
        option-label="nom"
        emit-value
        map-options
        outlined
        dense
        label="Client *"
        class="q-mb-sm"
        :disable="!!vehiculeClientIdLocked"
      />
      <q-input v-model="vehiculeForm.immatriculation" outlined dense label="Immatriculation" class="q-mb-sm" />
      <q-input v-model="vehiculeForm.numero_chassis" outlined dense label="N° châssis" class="q-mb-sm" />
      <q-input v-model="vehiculeForm.marque" outlined dense label="Marque" class="q-mb-sm" />
      <q-input v-model="vehiculeForm.type_vehicule" outlined dense label="Type" class="q-mb-sm" />
      <AppDateField v-model="vehiculeForm.date_mec" label="Date MEC" class="q-mb-sm" />
      <q-input v-model.number="vehiculeForm.kilometrage_actuel" type="number" outlined dense label="Kilométrage" class="q-mb-sm" />
      <q-input v-model="vehiculeForm.proprietaire" outlined dense label="Propriétaire" class="q-mb-sm" />

      <q-separator class="q-my-md" />
      <template v-if="vehiculeForm.client_id">
        <div class="text-subtitle2">Carte grise (dossier client)</div>
        <div class="text-caption text-grey-7 q-mb-sm">
          Jusqu’à 2 photos enregistrées pour ce client — partagées entre ses véhicules. Téléversement à l’enregistrement.
        </div>
        <q-linear-progress v-if="carteLoading" indeterminate color="primary" size="4px" class="q-mb-sm" />
        <div v-else-if="carteDocs.length" class="row q-col-gutter-sm q-mb-md">
          <div v-for="doc in carteDocs" :key="doc.id" class="col-6 col-sm-4">
            <PhotoDocumentPreviewCard
              :preview-url="vehiculeCartePreviewUrl(doc.id)"
              :loading="carteLoading"
              :error-message="vehiculeCartePreviewError(doc.id)"
            >
              <template #actions>
                <q-btn flat dense color="negative" icon="delete" label="Retirer" no-caps @click="confirmDeleteCarte(doc)" />
              </template>
            </PhotoDocumentPreviewCard>
          </div>
        </div>
        <PhotoPairUploader
          v-model="carteGrisePair"
          optional
          label-prefix="Ajouter carte grise"
          caption="Optionnel — 1 ou 2 images (20 Mo max chacune), envoyées avec « Enregistrer »."
        />
      </template>
      <q-banner v-else dense rounded class="bg-grey-3 text-grey-8">Choisissez un client pour associer la carte grise.</q-banner>
    </ModalForm>
  </div>
</template>

<script setup>
import { ref, watchEffect, computed, defineAsyncComponent, watch, onBeforeUnmount } from 'vue'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { useNotificationStore } from '../stores/notification'
import { useDataRefreshListener } from '../composables/useDataRefreshListener'
import { usePhotoDocumentPreviews } from '../composables/usePhotoDocumentPreviews'
import AppDateField from '../components/ui/AppDateField.vue'
import PhotoPairUploader from '../components/ui/PhotoPairUploader.vue'
import PhotoDocumentPreviewCard from '../components/ui/PhotoDocumentPreviewCard.vue'
import LazyModalLoader from '../components/ui/LazyModalLoader.vue'

const ModalForm = defineAsyncComponent({
  loader: () => import('../components/ui/ModalForm.vue'),
  delay: 0,
  timeout: 10000,
  loadingComponent: LazyModalLoader,
})

const notify = useNotificationStore()
const queryClient = useQueryClient()
const $q = useQuasar()

const rows = ref([])
const search = ref('')
const pagination = ref({
  page: 1,
  rowsPerPage: 15,
  rowsNumber: 0,
})

const clientModal = ref(false)
const clientSaving = ref(false)
const clientEditId = ref(null)
const clientForm = ref({})

const vehiculeModal = ref(false)
const vehiculeSaving = ref(false)
const vehiculeEditId = ref(null)
const vehiculeForm = ref({})
const vehiculeClientIdLocked = ref(null)

const carteDocs = ref([])
const carteLoading = ref(false)
const carteGrisePair = ref([null, null])

const clientCarteDocs = ref([])
const clientCarteLoading = ref(false)
const clientCarteGrisePair = ref([null, null])

const clientOptionsForSelect = ref([])

const {
  hydrate: hydrateVehiculeCartePreviews,
  previewUrl: vehiculeCartePreviewUrl,
  previewError: vehiculeCartePreviewError,
  revokeAll: revokeVehiculeCartePreviews,
  dispose: disposeVehiculeCartePreviews,
} = usePhotoDocumentPreviews()

const {
  hydrate: hydrateClientCartePreviews,
  previewUrl: clientCartePreviewUrl,
  previewError: clientCartePreviewError,
  revokeAll: revokeClientCartePreviews,
  dispose: disposeClientCartePreviews,
} = usePhotoDocumentPreviews()

async function loadCarteGrise(clientId) {
  carteDocs.value = []
  revokeVehiculeCartePreviews()
  if (!clientId) return
  carteLoading.value = true
  try {
    const { data } = await http.get(`/clients/${clientId}/photos-documents`, { skipLoadingBar: true })
    const list = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
    carteDocs.value = list.filter((d) => d && String(d.type_document) === 'carte_grise_vehicule')
    await hydrateVehiculeCartePreviews(carteDocs.value)
  } catch {
    carteDocs.value = []
    revokeVehiculeCartePreviews()
  } finally {
    carteLoading.value = false
  }
}

async function postClientCarte(clientId, file) {
  const fd = new FormData()
  fd.append('type_document', 'carte_grise_vehicule')
  fd.append('file', file)
  fd.append('description', 'Carte grise — fiche véhicule')
  return http.post(`/clients/${clientId}/photos-documents`, fd, {
    skipLoadingBar: true,
    transformRequest: [(data, headers) => {
      if (data instanceof FormData) delete headers['Content-Type']
      return data
    }],
  })
}

async function loadClientModalCartes(clientId) {
  clientCarteDocs.value = []
  revokeClientCartePreviews()
  if (!clientId) return
  clientCarteLoading.value = true
  try {
    const { data } = await http.get(`/clients/${clientId}/photos-documents`, { skipLoadingBar: true })
    const list = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
    clientCarteDocs.value = list.filter((d) => d && String(d.type_document) === 'carte_grise_vehicule')
    await hydrateClientCartePreviews(clientCarteDocs.value)
  } catch {
    clientCarteDocs.value = []
    revokeClientCartePreviews()
  } finally {
    clientCarteLoading.value = false
  }
}

function confirmDeleteCarte(doc) {
  if (!doc?.id || !vehiculeForm.value?.client_id) return
  $q.dialog({
    title: 'Retirer cette photo ?',
    message: 'La carte grise sera supprimée du dossier client. Vous pourrez en téléverser d’autres ensuite.',
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/photos-documents/${doc.id}`, { skipLoadingBar: true })
      notify.success('Photo supprimée.')
      await loadCarteGrise(vehiculeForm.value.client_id)
      await queryClient.invalidateQueries({ queryKey: ['clients'] })
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Suppression impossible.')
    }
  })
}

function confirmDeleteClientCarte(doc) {
  const cid = clientEditId.value
  if (!doc?.id || !cid) return
  $q.dialog({
    title: 'Retirer cette photo ?',
    message: 'La carte grise sera supprimée du dossier client. Vous pourrez en téléverser d’autres ensuite.',
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/photos-documents/${doc.id}`, { skipLoadingBar: true })
      notify.success('Photo supprimée.')
      await loadClientModalCartes(cid)
      await queryClient.invalidateQueries({ queryKey: ['clients'] })
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Suppression impossible.')
    }
  })
}

function confirmRemoveClient(row) {
  const nom = (row?.nom || '').trim() || `ID ${row?.id}`
  $q.dialog({
    title: 'Supprimer le client ?',
    message: `Confirmer la suppression définitive de « ${nom} » ? Cette action est irréversible (véhicules et liaisons selon les règles serveur).`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/clients/${row.id}`)
      notify.success('Supprimé')
      await queryClient.invalidateQueries({ queryKey: ['clients'] })
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Erreur')
    }
  })
}

function confirmRemoveVehicule(v, client) {
  const im = (v?.immatriculation || '').trim() || `ID ${v?.id}`
  const cli = (client?.nom || '').trim() ? ` (${client.nom})` : ''
  $q.dialog({
    title: 'Supprimer le véhicule ?',
    message: `Confirmer la suppression du véhicule ${im}${cli} ?`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/vehicules/${v.id}`)
      notify.success('Supprimé')
      await queryClient.invalidateQueries({ queryKey: ['clients'] })
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Erreur')
    }
  })
}

watch(
  () => [vehiculeModal.value, vehiculeForm.value?.client_id],
  async ([open, cid]) => {
    if (!open) return
    if (cid) await loadCarteGrise(cid)
    else {
      carteDocs.value = []
    }
  },
)

watch(vehiculeModal, (open) => {
  if (!open) {
    carteDocs.value = []
    carteGrisePair.value = [null, null]
    revokeVehiculeCartePreviews()
  }
})

watch(clientModal, (open) => {
  if (!open) {
    clientCarteDocs.value = []
    clientCarteGrisePair.value = [null, null]
    revokeClientCartePreviews()
  }
})

onBeforeUnmount(() => {
  disposeVehiculeCartePreviews()
  disposeClientCartePreviews()
})

const clientsQuery = useQuery({
  queryKey: () => [
    'clients',
    'with-vehicules',
    String(search.value ?? '').trim(),
    pagination.value.page,
    pagination.value.rowsPerPage,
  ],
  queryFn: async () => {
    const { data } = await http.get('/clients', {
      params: {
        search: String(search.value ?? '').trim() || undefined,
        page: pagination.value.page,
        per_page: pagination.value.rowsPerPage,
        with_vehicules: 1,
      },
    })
    return data
  },
  staleTime: 30_000,
})

const loading = computed(() => clientsQuery.isFetching.value)

const totalPages = computed(() => {
  const n = Number(pagination.value.rowsNumber) || 0
  const per = Number(pagination.value.rowsPerPage) || 15
  return Math.max(1, Math.ceil(n / per))
})

watchEffect(() => {
  const d = clientsQuery.data.value
  if (!d) return
  rows.value = d.data || []
  const meta = d.meta
  if (meta?.total != null) pagination.value.rowsNumber = meta.total
  if (meta?.current_page != null) pagination.value.page = meta.current_page
  if (meta?.per_page != null) pagination.value.rowsPerPage = meta.per_page
})

function goPage(p) {
  if (p < 1 || p > totalPages.value) return
  pagination.value = { ...pagination.value, page: p }
}

function onSearchChange() {
  pagination.value.page = 1
}

function proprietaireClientCardLabel(client) {
  const vehicules = Array.isArray(client?.vehicules) ? client.vehicules : []
  const names = []
  const seen = new Set()
  for (const v of vehicules) {
    const p = (v?.proprietaire ?? '').toString().trim()
    if (!p) continue
    const key = p.toLowerCase()
    if (seen.has(key)) continue
    seen.add(key)
    names.push(p)
  }
  if (names.length === 1) return names[0]
  if (names.length > 1) return names.join(' · ')
  return '—'
}

function emailLine(row) {
  const e = (row.email ?? '').toString().trim()
  return e || ''
}

function adresseLine(row) {
  const t = (row.adresse ?? '').toString().trim()
  if (!t) return ''
  return t.split(/\n|,;/)[0].trim() || t
}

function countLabel(n, one, many) {
  const x = Number(n) || 0
  return x <= 1 ? `${x} ${one}` : `${x} ${many}`
}

function formatMec(d) {
  if (d == null || d === '') return '—'
  const s = String(d)
  const day = s.includes('T') ? s.slice(0, 10) : s.slice(0, 10)
  const [y, m, dd] = day.split('-')
  if (!y || !m || !dd) return s
  return `${dd}/${m}/${y}`
}

async function loadClientOptions() {
  try {
    const { data } = await http.get('/clients', { params: { per_page: 500 } })
    clientOptionsForSelect.value = data.data || []
  } catch {
    clientOptionsForSelect.value = []
  }
}

function openClientModal(row) {
  clientEditId.value = row?.id || null
  clientCarteGrisePair.value = [null, null]
  clientForm.value = row
    ? { ...row }
    : { nom: '', ice: '', cin: '', adresse: '', telephone: '', email: '', contact_personne: '' }
  delete clientForm.value.vehicules
  delete clientForm.value.vehicules_count
  delete clientForm.value.demandes_count
  if (row?.id) loadClientModalCartes(row.id)
  else clientCarteDocs.value = []
  clientModal.value = true
}

async function saveClient() {
  clientSaving.value = true
  try {
    const payload = { ...clientForm.value }
    delete payload.id
    delete payload.vehicules_count
    delete payload.demandes_count
    delete payload.created_at
    delete payload.updated_at
    delete payload.immatriculations
    delete payload.vehicules
    delete payload.default_chronotachygraphe

    let targetClientId = clientEditId.value
    if (clientEditId.value) await http.put(`/clients/${clientEditId.value}`, payload)
    else {
      const { data: created } = await http.post('/clients', payload)
      targetClientId = created?.data?.id ?? created?.id ?? null
    }
    notify.success('Enregistré')

    const pending = (Array.isArray(clientCarteGrisePair.value) ? clientCarteGrisePair.value : []).filter(
      (f) => f instanceof File,
    )
    if (pending.length) {
      if (!targetClientId) {
        notify.warning('Carte grise non envoyée : identifiant client introuvable. Réessayez depuis « Modifier client ».')
      } else {
        const fails = []
        for (let i = 0; i < pending.length; i++) {
          try {
            await postClientCarte(targetClientId, pending[i])
          } catch {
            fails.push(i + 1)
          }
        }
        if (fails.length) {
          notify.warning(`Carte grise : échec du téléversement pour ${fails.length} fichier(s). Réessayez depuis la fiche.`)
        } else {
          notify.success('Carte grise mise à jour.')
        }
      }
    }

    clientCarteGrisePair.value = [null, null]
    clientModal.value = false
    await queryClient.invalidateQueries({ queryKey: ['clients'] })
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    clientSaving.value = false
  }
}

function openVehiculeModal(row, clientId) {
  vehiculeClientIdLocked.value = clientId || null
  vehiculeEditId.value = row?.id || null
  carteGrisePair.value = [null, null]
  vehiculeForm.value = row
    ? { ...row, client_id: row.client_id ?? clientId }
    : {
        client_id: clientId || null,
        immatriculation: '',
        numero_chassis: '',
        marque: '',
        type_vehicule: '',
        date_mec: '',
        kilometrage_actuel: null,
        proprietaire: '',
      }
  loadClientOptions()
  vehiculeModal.value = true
}

async function saveVehicule() {
  vehiculeSaving.value = true
  try {
    const payload = { ...vehiculeForm.value }
    if (vehiculeEditId.value) await http.put(`/vehicules/${vehiculeEditId.value}`, payload)
    else await http.post('/vehicules', payload)
    notify.success('Véhicule enregistré')

    const cid = vehiculeForm.value.client_id
    const pending = (Array.isArray(carteGrisePair.value) ? carteGrisePair.value : []).filter((f) => f instanceof File)
    if (cid && pending.length) {
      const fails = []
      for (let i = 0; i < pending.length; i++) {
        try {
          await postClientCarte(cid, pending[i])
        } catch {
          fails.push(i + 1)
        }
      }
      if (fails.length) {
        notify.warning(`Carte grise : échec du téléversement pour ${fails.length} fichier(s). Réessayez depuis la fiche.`)
      } else if (pending.length) {
        notify.success('Carte grise mise à jour.')
      }
    }

    carteGrisePair.value = [null, null]
    vehiculeModal.value = false
    vehiculeClientIdLocked.value = null
    await queryClient.invalidateQueries({ queryKey: ['clients'] })
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    vehiculeSaving.value = false
  }
}

useDataRefreshListener(() => queryClient.invalidateQueries({ queryKey: ['clients'] }))
</script>

<style scoped lang="scss">
.cv-page {
  color: var(--text-primary);
}

.cv-page__title {
  color: var(--text-primary);
}

.cv-up {
  text-transform: uppercase;
}

.cv-card {
  background: var(--bg-secondary);
  border-color: var(--border) !important;
}

.cv-card__head {
  padding-bottom: 8px;
}

.cv-card__ico {
  color: var(--text-secondary);
  flex-shrink: 0;
}

.cv-card__meta {
  color: var(--text-secondary);
}

.cv-veh-table {
  :deep(th),
  :deep(td) {
    color: var(--text-primary);
    border-color: var(--border);
    font-size: 0.8125rem;
  }

  :deep(thead tr) {
    background: var(--bg-hover);
  }
}

.cv-pagination {
  color: var(--text-secondary);
}
</style>
