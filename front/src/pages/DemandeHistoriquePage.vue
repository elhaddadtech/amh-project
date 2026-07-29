<template>
  <div class="demande-history-page">
    <div class="row items-center q-mb-md">
      <div class="col">
        <div class="text-h5 text-weight-medium">Historique demandes</div>
        <div class="text-body2 text-grey-6">
          Recherche audit par N° demande, N° ODS, N° rapport, N° certificat ou ID.
        </div>
      </div>
    </div>

    <q-banner v-if="!canAccess" rounded class="bg-negative text-white q-mb-md">
      Acces reserve au compte {{ allowedEmail }}.
    </q-banner>

    <q-card flat bordered class="history-search q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-sm items-end">
          <div class="col-12 col-md">
            <q-input
              v-model.trim="search"
              outlined
              dense
              clearable
              label="N° demande / N° ODS"
              placeholder="Ex: 0013/26, 0013/2026, 1328/2026"
              :disable="!canAccess || loading"
              @keyup.enter="searchHistory"
            >
              <template #prepend>
                <q-icon name="manage_search" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-md-auto">
            <q-btn
              color="primary"
              unelevated
              no-caps
              icon="search"
              label="Rechercher"
              class="full-width"
              :disable="!canAccess || !search"
              :loading="loading"
              @click="searchHistory"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <q-banner v-if="error" rounded class="bg-negative text-white q-mb-md">
      {{ error }}
    </q-banner>

    <q-card v-if="demande" flat bordered class="q-mb-md">
      <q-card-section class="history-head">
        <div>
          <div class="text-h6">Demande {{ demande.numero_demande }}</div>
          <div class="text-body2 text-grey-7">
            ODS {{ valueOrDash(demande.numero_ordre_service) }} ·
            {{ demande.demande_type?.libelle || demande.demande_type?.code || 'Type non defini' }}
          </div>
        </div>
        <q-chip square color="blue-grey-8" text-color="white" :label="demande.statut || '—'" />
      </q-card-section>

      <q-separator />

      <q-card-section>
        <div class="history-grid">
          <section v-for="section in summarySections" :key="section.title" class="history-section">
            <div class="history-section__title">{{ section.title }}</div>
            <div class="history-kv" v-for="row in section.rows" :key="row.label">
              <span>{{ row.label }}</span>
              <strong>{{ valueOrDash(row.value) }}</strong>
            </div>
          </section>
        </div>
      </q-card-section>
    </q-card>

    <q-card v-if="demande && photosDocuments.length" flat bordered class="q-mb-md">
      <q-card-section>
        <div class="text-subtitle1 text-weight-medium">Photos et documents</div>
        <div class="text-caption text-grey-6">{{ photosDocuments.length }} fichier(s)</div>
      </q-card-section>
      <q-separator />
      <q-card-section>
        <div class="history-photos-grid">
          <a
            v-for="ph in photosDocuments"
            :key="ph.id"
            :href="ph.url"
            target="_blank"
            class="history-photo-card"
          >
            <q-img
              v-if="photoBlobUrls[ph.id]"
              :src="photoBlobUrls[ph.id]"
              :alt="ph.description || ph.type_document || ph.type_photo || 'Photo'"
              fit="cover"
              class="history-photo-img"
            />
            <div v-else class="history-photo-placeholder column flex-center">
              <q-icon name="image" size="32px" />
              <div class="text-caption q-mt-xs">Chargement...</div>
            </div>
            <div class="history-photo-label">
              {{ ph.description || ph.type_document || ph.type_photo || 'Fichier' }}
            </div>
          </a>
        </div>
      </q-card-section>
    </q-card>

    <div v-if="demande" class="row q-col-gutter-md">
      <div class="col-12 col-lg-5">
        <q-card flat bordered class="history-panel">
          <q-card-section class="row items-center">
            <div class="col">
              <div class="text-subtitle1 text-weight-medium">Timeline historique</div>
              <div class="text-caption text-grey-6">{{ historiqueItems.length }} evenement(s)</div>
            </div>
            <q-chip dense square color="primary" text-color="white" :label="meta?.searched || search" />
          </q-card-section>
          <q-separator />
          <q-card-section>
            <q-timeline v-if="historiqueItems.length" color="primary" layout="dense">
              <q-timeline-entry
                v-for="entry in historiqueItems"
                :key="entry.id"
                :title="historyTitle(entry)"
                :subtitle="formatDate(entry.date_changement)"
                :color="historyColor(entry)"
                :icon="historyIcon(entry)"
              >
                <div class="history-entry-meta">
                  <q-chip dense square color="blue-grey-1" text-color="blue-grey-9" icon="person">
                    {{ entry.utilisateur?.nom || 'Utilisateur inconnu' }}
                  </q-chip>
                  <q-chip
                    v-if="entry.utilisateur?.role_label || entry.utilisateur?.role"
                    dense
                    square
                    color="indigo-1"
                    text-color="indigo-10"
                    icon="badge"
                  >
                    {{ entry.utilisateur?.role_label || entry.utilisateur?.role }}
                  </q-chip>
                  <q-chip dense square color="grey-2" text-color="grey-9" icon="schedule">
                    {{ formatDate(entry.date_changement) }}
                  </q-chip>
                  <q-chip v-if="entry.context_label" dense square color="orange-1" text-color="orange-10" icon="construction">
                    {{ entry.context_label }}
                  </q-chip>
                </div>

                <div v-if="entry.changementsLisibles.length" class="history-change-list">
                  <div v-for="change in entry.changementsLisibles" :key="change.key" class="history-change-card">
                    <div class="history-change-field">
                      <q-icon :name="change.type === 'statut' ? 'swap_horiz' : 'edit_note'" />
                      <span>{{ change.champ_libelle }}</span>
                    </div>
                    <div class="history-change-values">
                      <div class="history-change-value history-change-value--old">
                        <span>Ancienne valeur</span>
                        <strong>{{ valueOrDash(change.ancienne_valeur) }}</strong>
                      </div>
                      <q-icon class="history-change-arrow" name="arrow_forward" />
                      <div class="history-change-value history-change-value--new">
                        <span>Nouvelle valeur</span>
                        <strong>{{ valueOrDash(change.nouvelle_valeur) }}</strong>
                      </div>
                    </div>
                  </div>
                </div>

                <pre v-else class="history-entry-comment">{{ entry.commentaire || '—' }}</pre>
              </q-timeline-entry>
            </q-timeline>
            <q-banner v-else rounded class="bg-grey-2 text-grey-8">
              Aucun historique enregistre pour cette demande.
            </q-banner>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-lg-7">
        <q-card flat bordered class="history-panel q-mb-md">
          <q-card-section>
            <div class="text-subtitle1 text-weight-medium">Interventions et valeurs terrain</div>
            <div class="text-caption text-grey-6">{{ interventions.length }} intervention(s)</div>
          </q-card-section>
          <q-separator />

          <template v-for="(group, roleKey) in groupedInterventions" :key="roleKey">
            <q-card-section class="bg-grey-2">
              <div class="text-weight-medium text-grey-8">{{ roleLabel(roleKey) }}</div>
            </q-card-section>
            <q-list bordered separator>
              <q-expansion-item
                v-for="iv in group"
                :key="iv.id"
                expand-separator
                default-opened
                :icon="interventionIcon(iv)"
                :label="interventionTitle(iv)"
                :caption="interventionCaption(iv)"
              >
                <div class="q-pa-md">
                  <div class="history-grid history-grid--compact">
                    <section v-for="section in interventionSections(iv)" :key="section.title" class="history-section">
                      <div class="history-section__title">{{ section.title }}</div>
                      <div v-if="section.rows.length">
                        <div class="history-kv" v-for="row in section.rows" :key="row.label">
                          <span>{{ row.label }}</span>
                          <strong>{{ valueOrDash(row.value) }}</strong>
                        </div>
                      </div>
                      <div v-else class="text-caption text-grey-6">Aucune donnee.</div>
                    </section>
                  </div>
                </div>
              </q-expansion-item>
            </q-list>
          </template>
        </q-card>

        <q-card flat bordered class="history-panel">
          <q-expansion-item icon="data_object" label="Details complets JSON" caption="Donnees retournees par l'API pour audit technique">
            <q-separator />
            <q-card-section>
              <pre class="history-json">{{ demandeJson }}</pre>
            </q-card-section>
          </q-expansion-item>
        </q-card>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, onBeforeUnmount, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import http, { getApiErrorMessage } from '../api/http'
import { useAuthStore } from '../stores/auth'

const allowedEmail = 'a.elhaddad@uca.ac.ma'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const search = ref(typeof route.query.q === 'string' ? route.query.q : '')
const loading = ref(false)
const error = ref('')
const result = ref(null)
const meta = ref(null)

const canAccess = computed(() =>
  String(authStore.user?.email || '').toLowerCase() === allowedEmail,
)

const demande = computed(() => result.value)
const historique = computed(() =>
  [...(demande.value?.historique || [])].sort((a, b) => new Date(b.date_changement || 0) - new Date(a.date_changement || 0)),
)
const historiqueItems = computed(() =>
  historique.value.map((entry) => ({
    ...entry,
    changementsLisibles: normalizeHistoryChanges(entry),
    context_label: entry.context_label || extractContextLabel(entry.commentaire),
  })),
)
const interventions = computed(() => {
  const all = [...(demande.value?.interventions || [])]
    .sort((a, b) => Number(a.phase || 0) - Number(b.phase || 0) || Number(a.id || 0) - Number(b.id || 0))
  return all.filter((iv) => hasInterventionData(iv))
})

const photosDocuments = computed(() => {
  const docs = demande.value?.photos_documents || []
  const vehiclePhotos = (demande.value?.interventions || [])
    .flatMap((iv) => iv.photos_vehicule || [])
  return [...docs, ...vehiclePhotos]
})

const groupedInterventions = computed(() => {
  const groups = {}
  for (const iv of interventions.value) {
    const role = iv.technicien?.role || 'technicien'
    if (!groups[role]) groups[role] = []
    groups[role].push(iv)
  }
  return groups
})

const photoBlobUrls = ref({})
let photoBlobGen = 0

function revokePhotoBlobs() {
  Object.values(photoBlobUrls.value).forEach((url) => {
    if (typeof url === 'string' && url.startsWith('blob:')) {
      URL.revokeObjectURL(url)
    }
  })
  photoBlobUrls.value = {}
}

async function loadPhotoBlobs() {
  const all = photosDocuments.value
  if (!all.length) return
  const gen = ++photoBlobGen
  revokePhotoBlobs()
  const map = {}
  await Promise.all(
    all.map(async (ph) => {
      try {
        const endpoint = ph.type_photo
          ? `/photos-vehicule/${ph.id}/fichier`
          : `/photos-documents/${ph.id}/fichier`
        const { data } = await http.get(endpoint, {
          responseType: 'blob',
          skipLoadingBar: true,
          headers: { Accept: '*/*' },
        })
        if (gen !== photoBlobGen) return
        const mime = String(data?.type || '').toLowerCase()
        if (!mime.startsWith('image/')) return
        map[ph.id] = URL.createObjectURL(data)
      } catch {
        // fichier inaccessible
      }
    }),
  )
  if (gen === photoBlobGen) {
    photoBlobUrls.value = map
  }
}

watch(demande, () => {
  if (demande.value) {
    loadPhotoBlobs()
  } else {
    revokePhotoBlobs()
  }
})

onBeforeUnmount(() => {
  revokePhotoBlobs()
})
const demandeJson = computed(() => JSON.stringify(demande.value || {}, null, 2))

const summarySections = computed(() => {
  const d = demande.value || {}
  const client = d.client || {}
  const vehicule = d.vehicule || {}
  const chrono = d.chronotachygraphe || {}

  return [
    {
      title: 'Demande',
      rows: [
        row('ID', d.id),
        row('N° demande', d.numero_demande),
        row('N° ODS', d.numero_ordre_service),
        row('N° rapport', d.numero_rapport_verification),
        row('N° certificat', d.numero_certificat),
        row('Date demande', formatDate(d.date_demande)),
        row('Cree par', d.created_by_user?.nom),
        row('Assigne a', d.assigned_user?.nom),
      ],
    },
    {
      title: 'Client',
      rows: [
        row('Nom', client.nom),
        row('CIN', client.cin),
        row('ICE', client.ice),
        row('Telephone', client.telephone),
        row('Email', client.email),
      ],
    },
    {
      title: 'Vehicule',
      rows: [
        row('Immatriculation', vehicule.immatriculation),
        row('Chassis', vehicule.numero_chassis),
        row('Marque', vehicule.marque),
        row('Type', vehicule.type_vehicule),
        row('Date MEC', formatDate(vehicule.date_mec)),
        row('Kilometrage', vehicule.kilometrage_actuel),
      ],
    },
    {
      title: 'Chronotachygraphe',
      rows: [
        row('Marque', chrono.marque),
        row('Modele / Type', chrono.type_modele),
        row('N° serie', chrono.numero_serie),
        row('Homologation', chrono.numero_homologation),
        row('W installe', chrono.coefficient_w_installe),
        row('W corrige', chrono.coefficient_w_corrige),
        row('K installe', chrono.constante_k_installe),
        row('K corrige', chrono.constante_k_corrige),
      ],
    },
  ]
})

function row(label, value) {
  return { label, value }
}

async function searchHistory() {
  if (!canAccess.value || !search.value) return
  loading.value = true
  error.value = ''
  result.value = null
  meta.value = null
  try {
    const { data } = await http.get('/demandes-historique', {
      params: { q: search.value },
    })
    result.value = data?.data ?? null
    meta.value = data?.meta ?? null
    router.replace({ query: { q: search.value } }).catch(() => {})
  } catch (err) {
    error.value = getApiErrorMessage(err, 'Recherche impossible.')
  } finally {
    loading.value = false
  }
}

if (search.value && canAccess.value) {
  searchHistory()
}

function valueOrDash(value) {
  if (value === null || value === undefined || value === '') return '—'
  if (typeof value === 'boolean') return value ? 'Oui' : 'Non'
  if (Array.isArray(value) || (typeof value === 'object' && value !== null)) {
    return JSON.stringify(value)
  }
  return String(value)
}

function formatDate(value) {
  if (!value) return ''
  const d = new Date(value)
  if (Number.isNaN(d.getTime())) return String(value)
  return d.toLocaleString('fr-FR')
}

function formatKey(key) {
  return String(key)
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (m) => m.toUpperCase())
}

function objectRows(obj) {
  if (!obj || typeof obj !== 'object') return []
  return Object.entries(obj)
    .filter(([key]) => !['created_at', 'updated_at'].includes(key))
    .map(([key, value]) => row(formatKey(key), value))
}

function normalizeHistoryChanges(entry) {
  const apiChanges = Array.isArray(entry.changements) ? entry.changements : []
  const normalized = apiChanges
    .filter((change) => change && typeof change === 'object')
    .map((change, index) => normalizeHistoryChange(change, index))

  if (normalized.length) {
    return normalized
  }

  return parseHistoryCommentChanges(entry)
}

function normalizeHistoryChange(change, index) {
  const field = String(change.champ || change.field || `change_${index}`)
  return {
    key: `${field}-${index}`,
    type: change.type || 'champ',
    champ: field,
    champ_libelle: change.champ_libelle || formatChangeField(field),
    ancienne_valeur: normalizeHistoryDisplayValue(change.ancienne_valeur ?? change.old),
    nouvelle_valeur: normalizeHistoryDisplayValue(change.nouvelle_valeur ?? change.new),
  }
}

function parseHistoryCommentChanges(entry) {
  const changes = []

  if (entry.ancien_statut || entry.nouveau_statut) {
    changes.push({
      key: 'statut-0',
      type: 'statut',
      champ: 'statut',
      champ_libelle: 'Statut',
      ancienne_valeur: normalizeHistoryDisplayValue(entry.ancien_statut),
      nouvelle_valeur: normalizeHistoryDisplayValue(entry.nouveau_statut),
    })
  }

  const comment = String(entry.commentaire || '').trim()
  if (!comment) return changes

  const details = comment.replace(/^Correction admin intervention #[0-9]+\s*\([^)]+\):\s*/i, '')
  details.split(/;\s*/).forEach((part, index) => {
    const match = part.match(/^(.+?):\s*(.*?)\s*->\s*(.*)$/)
    if (!match) return

    changes.push({
      key: `${match[1]}-${index}`,
      type: 'champ',
      champ: match[1],
      champ_libelle: formatChangeField(match[1]),
      ancienne_valeur: normalizeHistoryDisplayValue(match[2]),
      nouvelle_valeur: normalizeHistoryDisplayValue(match[3]),
    })
  })

  return changes
}

function extractContextLabel(commentaire) {
  const match = String(commentaire || '').match(/^Correction admin intervention #([0-9]+)\s*\(([^)]+)\):/i)
  if (!match) return ''
  return `Intervention #${match[1]} - ${match[2]}`
}

function normalizeHistoryDisplayValue(value) {
  if (value === null || value === undefined || value === '' || value === 'null') return 'Vide'
  if (typeof value === 'boolean') return value ? 'Oui' : 'Non'
  return String(value)
}

function formatChangeField(field) {
  const labels = {
    conditions_prealable: 'Conditions prealables',
    plombages_controle: 'Plombages',
    controle_disque: 'Controle disque',
    essais_metrologique: 'Essais metrologiques',
    test_1000m: 'Test 1000m',
    reponses_questions: 'Questions',
    metadata_vai: 'Donnees VAI',
    k_cor: 'K corrige',
    k_ins: 'K installe',
    w_cor: 'W corrige',
    w_ins: 'W installe',
    w_moyen: 'W moyen',
    l_cor_mm: 'L corrige',
    l_ins_mm: 'L installe',
    l_moyen_mm: 'L moyen',
    reponse_ok_nok: 'Reponse OK/NOK',
    reponse_valeur: 'Valeur',
    reponse_texte: 'Texte',
  }

  return String(field)
    .split('.')
    .map((part) => {
      if (labels[part]) return labels[part]
      if (/^[0-9]+$/.test(part)) return `Question ${part}`
      return formatKey(part)
    })
    .join(' / ')
}

function historyTitle(entry) {
  if (entry.changementsLisibles?.length > 1) {
    return `${entry.changementsLisibles.length} modifications detaillees`
  }

  if (entry.changementsLisibles?.length === 1) {
    return entry.changementsLisibles[0].champ_libelle
  }

  if (entry.ancien_statut || entry.nouveau_statut) {
    return `${entry.ancien_statut || '—'} -> ${entry.nouveau_statut || '—'}`
  }
  return 'Correction donnees'
}

function historyIcon(entry) {
  const c = String(entry.commentaire || '').toLowerCase()
  if (c.includes('correction')) return 'edit_note'
  if (entry.nouveau_statut === 'validee') return 'verified'
  if (entry.nouveau_statut === 'rejetee') return 'block'
  return 'history'
}

function historyColor(entry) {
  const c = String(entry.commentaire || '').toLowerCase()
  if (c.includes('correction')) return 'orange'
  if (entry.nouveau_statut === 'validee') return 'positive'
  if (entry.nouveau_statut === 'rejetee') return 'negative'
  return 'primary'
}

function hasInterventionData(iv) {
  if (!iv || typeof iv !== 'object') return false
  if (iv.conditions_prealable && typeof iv.conditions_prealable === 'object' && Object.keys(iv.conditions_prealable).length) return true
  if (iv.plombages_controle && typeof iv.plombages_controle === 'object' && Object.keys(iv.plombages_controle).length) return true
  if (iv.controle_disque && typeof iv.controle_disque === 'object' && Object.keys(iv.controle_disque).length) return true
  if (iv.essais_metrologique && typeof iv.essais_metrologique === 'object' && Object.keys(iv.essais_metrologique).length) return true
  if (iv.test_1000m && typeof iv.test_1000m === 'object' && Object.keys(iv.test_1000m).length) return true
  if (Array.isArray(iv.reponses_questions) && iv.reponses_questions.length) return true
  if (iv.observations_generales && String(iv.observations_generales).trim()) return true
  if (iv.lieu_controle && String(iv.lieu_controle).trim()) return true
  if (iv.temperature_controle !== null && iv.temperature_controle !== undefined && iv.temperature_controle !== '') return true
  return false
}

const roleLabels = {
  installateur: 'Installateur',
  verificateur: 'Vérificateur',
  rts: 'RTC',
  sous_rts: 'S-RTC',
  admin: 'Administrateur',
  dv: 'ADV',
}

function roleLabel(role) {
  return roleLabels[role] || role || 'Technicien'
}

function interventionIcon(iv) {
  const t = String(iv.type_intervention || '').toLowerCase()
  if (t === 'installation') return 'build'
  if (t === 'vp') return 'verified'
  return 'fact_check'
}

function interventionTitle(iv) {
  const role = iv.technicien?.role_label || iv.technicien?.role || ''
  return `Intervention #${iv.id} · ${String(iv.type_intervention || '').toUpperCase()} · phase ${iv.phase ?? '—'}${role ? ` · ${role}` : ''}`
}

function interventionCaption(iv) {
  return `${iv.technicien?.nom || 'Technicien non defini'} · ${formatDate(iv.date_intervention)}`
}

function interventionSections(iv) {
  const em = iv.essais_metrologique || {}
  const sections = [
    {
      title: 'General',
      rows: [
        row('Date intervention', formatDate(iv.date_intervention)),
        row('Technicien', iv.technicien?.nom),
        row('Role', iv.technicien?.role_label || iv.technicien?.role),
        row('Temperature', iv.temperature_controle),
        row('Lieu controle', iv.lieu_controle),
        row('Observations', iv.observations_generales),
      ].filter((r) => r.value !== null && r.value !== undefined && r.value !== ''),
    },
    {
      title: 'Essais metrologiques',
      rows: [
        row('L moyen', em.l_moyen_mm),
        row('L ins', em.l_ins_mm),
        row('L cor', em.l_cor_mm),
        row('W1', em.w1),
        row('W2', em.w2),
        row('W3', em.w3),
        row('W moyen', em.w_moyen),
        row('W ins', em.w_ins),
        row('W cor', em.w_cor),
        row('K ins', em.k_ins),
        row('K cor', em.k_cor),
      ].filter((r) => r.value !== null && r.value !== undefined && r.value !== ''),
    },
    {
      title: 'Controle disque',
      rows: objectRows(iv.controle_disque),
    },
    {
      title: 'Conditions prealables',
      rows: objectRows(iv.conditions_prealable),
    },
    {
      title: 'Plombages',
      rows: objectRows(iv.plombages_controle),
    },
    {
      title: 'Test 1000m',
      rows: objectRows(iv.test_1000m),
    },
  ]
  return sections.filter((s) => s.rows.length)
}
</script>

<style scoped>
.demande-history-page {
  max-width: 1440px;
  margin: 0 auto;
}

.history-search,
.history-panel {
  background: rgba(255, 255, 255, 0.96);
}

.history-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.history-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 14px;
}

.history-grid--compact {
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
}

.history-section {
  border: 1px solid rgba(15, 23, 42, 0.12);
  border-radius: 8px;
  overflow: hidden;
}

.history-section__title {
  background: #1f3f68;
  color: white;
  font-weight: 700;
  padding: 8px 10px;
}

.history-kv {
  display: grid;
  grid-template-columns: minmax(110px, 42%) 1fr;
  gap: 10px;
  padding: 7px 10px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
  font-size: 13px;
}

.history-kv span {
  color: #64748b;
}

.history-kv strong {
  color: #0f172a;
  overflow-wrap: anywhere;
}

.history-entry-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 10px;
}

.history-change-list {
  display: grid;
  gap: 10px;
}

.history-change-card {
  border: 1px solid rgba(15, 23, 42, 0.1);
  border-radius: 8px;
  background: #ffffff;
  overflow: hidden;
}

.history-change-field {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  background: #f1f5f9;
  color: #0f172a;
  font-size: 13px;
  font-weight: 700;
}

.history-change-values {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
  align-items: stretch;
  gap: 8px;
  padding: 10px;
}

.history-change-value {
  min-width: 0;
  border-radius: 6px;
  padding: 8px 10px;
  border: 1px solid transparent;
}

.history-change-value span {
  display: block;
  margin-bottom: 4px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
}

.history-change-value strong {
  display: block;
  overflow-wrap: anywhere;
  font-size: 14px;
}

.history-change-value--old {
  background: #fff1f2;
  border-color: #fecdd3;
  color: #9f1239;
}

.history-change-value--new {
  background: #ecfdf5;
  border-color: #bbf7d0;
  color: #166534;
}

.history-change-arrow {
  align-self: center;
  color: #64748b;
}

.history-entry-comment,
.history-json {
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 10px;
  margin: 0;
  color: #0f172a;
  font-size: 12px;
  line-height: 1.5;
}

.history-json {
  max-height: 520px;
  overflow: auto;
}

.history-photos-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 12px;
}

.history-photo-card {
  display: block;
  border: 1px solid rgba(15, 23, 42, 0.12);
  border-radius: 8px;
  overflow: hidden;
  text-decoration: none;
  transition: box-shadow 0.15s;
}

.history-photo-card:hover {
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.history-photo-img {
  height: 120px;
  width: 100%;
}

.history-photo-error {
  height: 120px;
  background: #f1f5f9;
  color: #94a3b8;
}

.history-photo-placeholder {
  height: 120px;
  background: #f1f5f9;
  color: #94a3b8;
}

.history-photo-label {
  padding: 6px 8px;
  font-size: 12px;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  background: #fff;
}

@media (max-width: 700px) {
  .history-change-values {
    grid-template-columns: 1fr;
  }

  .history-change-arrow {
    justify-self: center;
    transform: rotate(90deg);
  }
}

body.body--dark .history-search,
body.body--dark .history-panel {
  background: rgba(15, 23, 42, 0.94);
}

body.body--dark .history-section {
  border-color: rgba(148, 163, 184, 0.25);
}

body.body--dark .history-kv {
  border-top-color: rgba(148, 163, 184, 0.16);
}

body.body--dark .history-kv span {
  color: #94a3b8;
}

body.body--dark .history-kv strong {
  color: #e2e8f0;
}

body.body--dark .history-change-card {
  background: #111827;
  border-color: rgba(148, 163, 184, 0.25);
}

body.body--dark .history-change-field {
  background: #1f2937;
  color: #e2e8f0;
}

body.body--dark .history-change-value--old {
  background: rgba(127, 29, 29, 0.32);
  border-color: rgba(248, 113, 113, 0.34);
  color: #fecaca;
}

body.body--dark .history-change-value--new {
  background: rgba(20, 83, 45, 0.32);
  border-color: rgba(74, 222, 128, 0.34);
  color: #bbf7d0;
}

body.body--dark .history-entry-comment,
body.body--dark .history-json {
  background: #0f172a;
  border-color: #334155;
  color: #e2e8f0;
}

body.body--dark .history-photo-card {
  border-color: rgba(148, 163, 184, 0.25);
}

body.body--dark .history-photo-label {
  background: #1e293b;
  color: #e2e8f0;
}

body.body--dark .history-photo-error {
  background: #1e293b;
  color: #64748b;
}

body.body--dark .history-photo-placeholder {
  background: #1e293b;
  color: #64748b;
}
</style>
