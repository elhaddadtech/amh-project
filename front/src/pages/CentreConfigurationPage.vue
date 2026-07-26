<template>
  <q-page class="q-pa-md column q-gutter-md">
    <div class="row items-center justify-between q-gutter-sm">
      <div>
        <div class="text-h5 text-weight-bold">Configuration centre</div>
        <div class="text-caption text-grey-6">
          Ces informations alimentent les certificats, fiches, rapports, plaquettes et ordres de service.
        </div>
      </div>
      <q-btn color="primary" icon="save" label="Enregistrer" :loading="saving" @click="save" />
    </div>

    <q-banner rounded class="bg-blue-1 text-blue-10">
      Après enregistrement, le cache PDF des rapports est vidé pour que les impressions prennent la nouvelle configuration.
    </q-banner>

    <q-card flat bordered>
      <q-card-section>
        <div class="row items-start justify-between q-gutter-sm">
          <div>
            <div class="text-h6">Photos & logos</div>
            <div class="text-caption text-grey-6">
              Remplacez les images utilisees par le login, les certificats, les fiches et les rapports.
            </div>
          </div>
          <q-btn flat round icon="refresh" :loading="loadingAssets" @click="loadAssets">
            <q-tooltip>Recharger les logos/photos</q-tooltip>
          </q-btn>
        </div>
      </q-card-section>
      <q-separator />
      <q-card-section>
        <q-skeleton v-if="loadingAssets" type="rect" height="220px" />
        <div v-else class="column q-gutter-md">
          <div v-for="asset in assets" :key="asset.asset_key" class="asset-row">
            <div class="asset-preview">
              <img :src="assetPreviewUrl(asset)" :alt="asset.title || asset.asset_key" />
            </div>
            <div class="asset-body">
              <div class="row q-col-gutter-sm">
                <div class="col-12 col-md-4">
                  <q-input v-model="asset.title" label="Nom du logo/photo" outlined dense />
                </div>
                <div class="col-12 col-md-8">
                  <q-input v-model="asset.display_context" label="Ou ce fichier s'affiche" outlined dense />
                </div>
                <div class="col-12">
                  <q-input
                    v-model="asset.description"
                    label="Description"
                    type="textarea"
                    autogrow
                    outlined
                    dense
                  />
                </div>
                <div class="col-12 col-md-7">
                  <q-file
                    v-model="assetFiles[asset.asset_key]"
                    label="Nouveau fichier image"
                    accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml"
                    outlined
                    dense
                    clearable
                  >
                    <template #prepend>
                      <q-icon name="image" />
                    </template>
                  </q-file>
                </div>
                <div class="col-12 col-md-5 asset-actions">
                  <q-btn
                    color="primary"
                    icon="save"
                    label="Enregistrer / remplacer"
                    :loading="savingAssetKey === asset.asset_key"
                    @click="saveAsset(asset)"
                  />
                  <q-btn
                    outline
                    color="primary"
                    icon="download"
                    label="Backup"
                    :loading="downloadingAssetKey === asset.asset_key"
                    @click="downloadAsset(asset)"
                  />
                </div>
              </div>
              <div class="asset-meta text-caption text-grey-6">
                <span>{{ asset.has_custom_file ? 'Fichier personnalise' : 'Fichier par defaut' }}</span>
                <span v-if="asset.original_filename"> - {{ asset.original_filename }}</span>
              </div>
            </div>
          </div>
        </div>
      </q-card-section>
    </q-card>

    <q-card flat bordered>
      <q-card-section class="text-h6">Centre & agrément</q-card-section>
      <q-separator />
      <q-card-section>
        <q-skeleton v-if="loading" type="rect" height="160px" />
        <div v-else class="row q-col-gutter-md">
          <div v-for="field in centreFields" :key="field.key" class="col-12 col-md-6">
            <q-input v-model="form[field.key]" :label="field.label" outlined dense />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <q-card flat bordered>
      <q-card-section class="text-h6">Références documents</q-card-section>
      <q-separator />
      <q-card-section>
        <q-skeleton v-if="loading" type="rect" height="260px" />
        <div v-else class="column q-gutter-md">
          <div v-for="doc in documentFields" :key="doc.reference" class="doc-row">
            <div class="doc-row-title">{{ doc.label }}</div>
            <div class="row q-col-gutter-sm">
              <div class="col-12 col-md-3">
                <q-input v-model="form[doc.reference]" label="Référence" outlined dense />
              </div>
              <div class="col-12 col-md-2">
                <q-input v-model="form[doc.version]" label="Version" outlined dense />
              </div>
              <div v-if="doc.title" class="col-12 col-md-7">
                <q-input v-model="form[doc.title]" label="Titre affiché" outlined dense />
              </div>
            </div>
          </div>
        </div>
      </q-card-section>
      <q-card-actions align="right">
        <q-btn color="primary" icon="save" label="Enregistrer" :loading="saving" @click="save" />
      </q-card-actions>
    </q-card>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import http, { getApiErrorMessage } from '../api/http'
import { centreAssetUrl } from '../utils/centreAssets'

const $q = useQuasar()
const loading = ref(false)
const saving = ref(false)
const loadingAssets = ref(false)
const savingAssetKey = ref('')
const downloadingAssetKey = ref('')
const assets = ref([])
const assetFiles = reactive({})

const defaults = {
  centre_nom: 'AMH CONTRÔLE',
  agrement_numero: 'M.01.36.34.22',
  agrement_date: '24/11/2025',
  marque_identification: 'A.M.H.C',
  ville: 'TANGER',
  adresse: 'Z.I GENAYA LOT 435 RDC GZENAYA',
  telephone: '08647402',
  email: 'amhcontroltanger@gmail.com',
  ice: '002616887000015',
  rc: '108613',
  patente: '52901877',
  if_fiscal: '45993444',
  cnss: '2806237',
  doc_ordre_service_reference: 'EN-VER -02',
  doc_ordre_service_version: '06',
  doc_rapport_verification_reference: 'EN-VER-01',
  doc_rapport_verification_version: '02',
  doc_rapport_rejet_reference: 'EN-VER-REJ',
  doc_rapport_rejet_version: '01',
  doc_fiche_installation_reference: 'EN-VER-14',
  doc_fiche_installation_version: '02',
  doc_fiche_intervention_vai_reference: 'EN-VER -03',
  doc_fiche_intervention_vai_version: '05',
  doc_fiche_intervention_vp_reference: 'EN-VER-12',
  doc_fiche_intervention_vp_version: '01',
  doc_certificat_installation_reference: 'EN-VER-04',
  doc_certificat_installation_version: 'V 01',
  doc_certificat_installation_titre: "CERTIFICAT D'INSTALLATION DU CHRONOTACHYGRAPHE",
  doc_certificat_vp_reference: 'EN-VER-10',
  doc_certificat_vp_version: 'V 01',
  doc_certificat_vp_titre: 'Vérification périodique des chronotachygraphe',
}

const form = reactive({ ...defaults })

const centreFields = [
  { key: 'centre_nom', label: 'Nom du centre' },
  { key: 'ville', label: 'Ville' },
  { key: 'agrement_numero', label: "N° d'agrément" },
  { key: 'agrement_date', label: "Date d'agrément affichée" },
  { key: 'marque_identification', label: "Marque d'identification" },
  { key: 'adresse', label: 'Adresse' },
  { key: 'telephone', label: 'Téléphone' },
  { key: 'email', label: 'E-mail' },
  { key: 'ice', label: 'ICE' },
  { key: 'rc', label: 'RC' },
  { key: 'patente', label: 'Patente' },
  { key: 'if_fiscal', label: 'IF' },
  { key: 'cnss', label: 'CNSS' },
]

const documentFields = [
  { label: 'Ordre de service', reference: 'doc_ordre_service_reference', version: 'doc_ordre_service_version' },
  { label: 'Rapport de vérification', reference: 'doc_rapport_verification_reference', version: 'doc_rapport_verification_version' },
  { label: 'Rapport demande rejetée', reference: 'doc_rapport_rejet_reference', version: 'doc_rapport_rejet_version' },
  { label: 'Fiche installation', reference: 'doc_fiche_installation_reference', version: 'doc_fiche_installation_version' },
  { label: 'Fiche intervention VAI', reference: 'doc_fiche_intervention_vai_reference', version: 'doc_fiche_intervention_vai_version' },
  { label: 'Fiche intervention VP', reference: 'doc_fiche_intervention_vp_reference', version: 'doc_fiche_intervention_vp_version' },
  {
    label: 'Certificat installation',
    reference: 'doc_certificat_installation_reference',
    version: 'doc_certificat_installation_version',
    title: 'doc_certificat_installation_titre',
  },
  {
    label: 'Certificat VP',
    reference: 'doc_certificat_vp_reference',
    version: 'doc_certificat_vp_version',
    title: 'doc_certificat_vp_titre',
  },
]

function applyData(data) {
  Object.assign(form, defaults, data || {})
  for (const key of Object.keys(form)) {
    if (form[key] === null || form[key] === undefined) {
      form[key] = ''
    }
  }
}

function assetPreviewUrl(asset) {
  const version = asset?.updated_at ? `?v=${encodeURIComponent(asset.updated_at)}` : ''
  return `${centreAssetUrl(asset?.asset_key)}${version}`
}

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/super-admin/centre-configuration')
    applyData(data?.data)
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Impossible de charger la configuration centre.') })
  } finally {
    loading.value = false
  }
}

async function loadAssets() {
  loadingAssets.value = true
  try {
    const { data } = await http.get('/super-admin/centre-assets')
    assets.value = Array.isArray(data?.data) ? data.data : []
    for (const asset of assets.value) {
      assetFiles[asset.asset_key] = null
    }
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Impossible de charger les logos/photos.') })
  } finally {
    loadingAssets.value = false
  }
}

async function save() {
  saving.value = true
  try {
    const payload = Object.fromEntries(Object.entries(form).map(([key, value]) => [key, String(value ?? '').trim()]))
    const { data } = await http.put('/super-admin/centre-configuration', payload)
    applyData(data?.data)
    $q.notify({ type: 'positive', message: data?.message || 'Configuration centre enregistrée.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Enregistrement impossible.') })
  } finally {
    saving.value = false
  }
}

async function saveAsset(asset) {
  if (!asset?.asset_key) return
  savingAssetKey.value = asset.asset_key
  try {
    const payload = new FormData()
    payload.append('title', String(asset.title || '').trim())
    payload.append('description', String(asset.description || '').trim())
    payload.append('display_context', String(asset.display_context || '').trim())
    const file = assetFiles[asset.asset_key]
    if (file) {
      payload.append('file', file)
    }
    const { data } = await http.post(`/super-admin/centre-assets/${encodeURIComponent(asset.asset_key)}`, payload, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    const updated = data?.data
    if (updated?.asset_key) {
      const index = assets.value.findIndex((item) => item.asset_key === updated.asset_key)
      if (index >= 0) {
        assets.value[index] = updated
      }
      assetFiles[updated.asset_key] = null
    }
    $q.notify({ type: 'positive', message: data?.message || 'Logo/photo enregistre.' })
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Enregistrement du logo/photo impossible.') })
  } finally {
    savingAssetKey.value = ''
  }
}

function resolveDownloadFilename(asset, response) {
  const disposition = String(response?.headers?.['content-disposition'] || '')
  const match = disposition.match(/filename\*?=(?:UTF-8''|")?([^";]+)/i)
  if (match?.[1]) {
    return decodeURIComponent(match[1].replace(/"/g, ''))
  }
  return asset?.original_filename || `${asset?.asset_key || 'centre-asset'}.png`
}

async function downloadAsset(asset) {
  if (!asset?.asset_key) return
  downloadingAssetKey.value = asset.asset_key
  try {
    const response = await http.get(`/super-admin/centre-assets/${encodeURIComponent(asset.asset_key)}/download`, {
      responseType: 'blob',
    })
    const url = URL.createObjectURL(response.data)
    const link = document.createElement('a')
    link.href = url
    link.download = resolveDownloadFilename(asset, response)
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  } catch (error) {
    $q.notify({ type: 'negative', message: getApiErrorMessage(error, 'Telechargement du backup impossible.') })
  } finally {
    downloadingAssetKey.value = ''
  }
}

onMounted(() => {
  load().catch(() => {})
  loadAssets().catch(() => {})
})
</script>

<style scoped>
.doc-row {
  border: 1px solid rgba(148, 163, 184, 0.35);
  border-radius: 8px;
  padding: 12px;
}

.doc-row-title {
  margin-bottom: 8px;
  font-weight: 700;
}

.asset-row {
  display: grid;
  grid-template-columns: 170px minmax(0, 1fr);
  gap: 16px;
  border: 1px solid rgba(148, 163, 184, 0.35);
  border-radius: 8px;
  padding: 12px;
}

.asset-preview {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 120px;
  border: 1px dashed rgba(148, 163, 184, 0.45);
  border-radius: 6px;
  background: #fff;
}

.asset-preview img {
  max-width: 140px;
  max-height: 96px;
  object-fit: contain;
}

.asset-body {
  min-width: 0;
}

.asset-actions {
  display: flex;
  align-items: flex-start;
  justify-content: flex-end;
  gap: 8px;
  flex-wrap: wrap;
}

.asset-meta {
  margin-top: 8px;
}

@media (max-width: 700px) {
  .asset-row {
    grid-template-columns: 1fr;
  }

  .asset-actions {
    justify-content: flex-start;
  }
}
</style>
