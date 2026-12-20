<template>
  <div id="rapport-demande-rejetee-print-root" class="rdr-root">
    <div v-if="loading" class="flex flex-center q-pa-lg">
      <q-spinner color="primary" size="40px" />
    </div>

    <div v-else-if="r" class="rdr-sheet">
      <table class="rdr-border rdr-header-grid" aria-hidden="true">
        <tbody>
          <tr>
            <td class="rdr-header-logo">
              <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" class="rdr-header-logo-img" />
            </td>
            <td class="rdr-header-center">
              <div class="rdr-header-smq">SYSTÈME DE MANAGEMENT DE LA QUALITÉ</div>
              <div class="rdr-header-title">RAPPORT DE DEMANDE REJETÉE</div>
            </td>
            <td class="rdr-header-meta">
              <table class="rdr-meta-inner">
                <tbody>
                  <tr>
                    <th>Référence</th>
                    <td>{{ r.document?.reference || 'EN-VER-REJ' }}</td>
                  </tr>
                  <tr>
                    <th>Version</th>
                    <td>{{ r.document?.version || '01' }}</td>
                  </tr>
                  <tr>
                    <th>Page</th>
                    <td>{{ r.document?.page || 'Page 1 sur 1' }}</td>
                  </tr>
                </tbody>
              </table>
            </td>
          </tr>
        </tbody>
      </table>

      <table class="rdr-border rdr-meta-block">
        <tbody>
          <tr>
            <th class="rdr-th-id">N° Demande</th>
            <td class="rdr-td-id">{{ r.entete?.numero_demande || '—' }}</td>
            <th class="rdr-th-id">Date</th>
            <td class="rdr-td-id">{{ r.entete?.date_demande || '—' }}</td>
          </tr>
          <tr>
            <th class="rdr-th-id">Type de demande</th>
            <td class="rdr-td-id" colspan="3">{{ r.entete?.type_demande || '—' }}</td>
          </tr>
        </tbody>
      </table>

      <div class="rdr-section-title">Informations client</div>
      <table class="rdr-border rdr-grid-4">
        <tbody>
          <tr>
            <th class="rdr-th-cell">Nom du client</th>
            <td class="rdr-td-cell" colspan="3">{{ r.client?.nom || '—' }}</td>
          </tr>
          <tr>
            <th class="rdr-th-cell">CIN / ICE</th>
            <td class="rdr-td-cell" colspan="3">{{ r.client?.cin_ice || '—' }}</td>
          </tr>
          <tr>
            <th class="rdr-th-cell">Adresse</th>
            <td class="rdr-td-cell" colspan="3">{{ r.client?.adresse || '—' }}</td>
          </tr>
          <tr>
            <th class="rdr-th-cell">Téléphone</th>
            <td class="rdr-td-cell">{{ r.client?.telephone || '—' }}</td>
            <th class="rdr-th-cell">Email</th>
            <td class="rdr-td-cell">{{ r.client?.email || '—' }}</td>
          </tr>
        </tbody>
      </table>

      <div class="rdr-section-title">Informations véhicule</div>
      <table class="rdr-border rdr-grid-4">
        <tbody>
          <tr>
            <th class="rdr-th-cell">Marque</th>
            <td class="rdr-td-cell">{{ r.vehicule?.marque || '—' }}</td>
            <th class="rdr-th-cell">Date de MEC</th>
            <td class="rdr-td-cell">{{ r.vehicule?.date_mec || '—' }}</td>
          </tr>
          <tr>
            <th class="rdr-th-cell">Type</th>
            <td class="rdr-td-cell">{{ r.vehicule?.type || '—' }}</td>
            <th class="rdr-th-cell">N° Châssis</th>
            <td class="rdr-td-cell">{{ r.vehicule?.numero_chassis || '—' }}</td>
          </tr>
          <tr>
            <th class="rdr-th-cell">Immatriculation</th>
            <td class="rdr-td-cell">{{ r.vehicule?.immatriculation || '—' }}</td>
            <th class="rdr-th-cell">Kilométrage</th>
            <td class="rdr-td-cell">{{ fmtKm(r.vehicule?.kilometrage) }}</td>
          </tr>
        </tbody>
      </table>

      <div class="rdr-section-title">Informations chronotachygraphe (si applicable)</div>
      <table v-if="r.chronotachygraphe" class="rdr-border rdr-grid-4">
        <tbody>
          <tr>
            <th class="rdr-th-cell">Marque</th>
            <td class="rdr-td-cell">{{ r.chronotachygraphe.marque }}</td>
            <th class="rdr-th-cell">N° Série</th>
            <td class="rdr-td-cell">{{ r.chronotachygraphe.numero_serie }}</td>
          </tr>
          <tr>
            <th class="rdr-th-cell">Type</th>
            <td class="rdr-td-cell">{{ r.chronotachygraphe.type }}</td>
            <th class="rdr-th-cell">Année</th>
            <td class="rdr-td-cell">{{ r.chronotachygraphe.annee }}</td>
          </tr>
          <tr>
            <th class="rdr-th-cell">N° Homologation</th>
            <td class="rdr-td-cell">{{ r.chronotachygraphe.numero_homologation }}</td>
            <th class="rdr-th-cell">V max</th>
            <td class="rdr-td-cell">{{ chronoVmax }}</td>
          </tr>
        </tbody>
      </table>
      <div v-else class="rdr-muted q-pa-sm">Non applicable / non renseigné</div>

      <div class="rdr-section-title">Rapport de rejet</div>
      <table class="rdr-border rdr-grid-4">
        <tbody>
          <tr>
            <th class="rdr-th-cell">Type de rejet</th>
            <td class="rdr-td-cell" colspan="3">{{ r.rejet?.type_libelle || '—' }}</td>
          </tr>
          <tr>
            <th class="rdr-th-cell">Date de rejet</th>
            <td class="rdr-td-cell" colspan="3">{{ r.rejet?.date_heure || '—' }}</td>
          </tr>
          <tr>
            <th class="rdr-th-cell">Rejeté par</th>
            <td class="rdr-td-cell" colspan="3">
              {{ r.rejet?.rejete_par_nom || '—' }}
              <template v-if="r.rejet?.rejete_par_role && r.rejet.rejete_par_role !== '—'">
                ({{ r.rejet.rejete_par_role }})
              </template>
            </td>
          </tr>
          <tr>
            <th class="rdr-th-cell" colspan="4">Motif du rejet</th>
          </tr>
          <tr>
            <td class="rdr-td-cell rdr-motif" colspan="4">{{ r.rejet?.motif || '—' }}</td>
          </tr>
          <template v-if="r.rejet?.afficher_elements_nc">
            <tr>
              <th class="rdr-th-cell" colspan="4">Éléments non conformes (terrain — installateur / vérificateur)</th>
            </tr>
            <tr>
              <td class="rdr-td-cell" colspan="4">
                <ul v-if="(r.rejet?.elements_non_conformes || []).length" class="rdr-detail-list">
                  <li v-for="(line, j) in r.rejet.elements_non_conformes" :key="'e' + j">{{ line }}</li>
                </ul>
                <span v-else class="rdr-muted">—</span>
              </td>
            </tr>
          </template>
        </tbody>
      </table>

      <div class="rdr-section-title">Validation</div>
      <table class="rdr-border rdr-sig-grid">
        <tbody>
          <tr>
            <td class="rdr-sig-cell">
              <div class="rdr-sig-label">Signature responsable</div>
              <SignatureImg
                v-if="r.signatures?.responsable"
                :src="r.signatures.responsable"
                class="rdr-sig-img amh-report-signature-img"
              />
              <div v-else class="rdr-muted rdr-sig-placeholder">—</div>
            </td>
            <td class="rdr-sig-cell">
              <div class="rdr-sig-label">Signature client</div>
              <div class="rdr-sig-client-name">{{ r.signatures?.client_nom || r.client?.nom || '—' }}</div>
              <SignatureImg
                v-if="r.signatures?.client"
                :src="r.signatures.client"
                class="rdr-sig-img amh-report-signature-img"
              />
              <div v-else class="rdr-muted rdr-sig-placeholder">—</div>
            </td>
            <td class="rdr-sig-cell">
              <div class="rdr-sig-label">Cachet du centre</div>
              <div class="rdr-sig-placeholder" />
            </td>
          </tr>
        </tbody>
      </table>

      <div class="rdr-foot">
        <p>{{ r.pied_page?.ligne1 }}</p>
        <p>{{ r.pied_page?.ligne2 }}</p>
        <p v-if="r.pied_page?.ligne3">{{ r.pied_page.ligne3 }}</p>
        <p v-if="r.pied_page?.ligne4">{{ r.pied_page.ligne4 }}</p>
      </div>
    </div>

    <div v-else class="text-grey-7 q-pa-lg">
      {{ loadError ? 'Impossible de charger le rapport (droits ou réseau).' : 'Impossible d’afficher le rapport.' }}
    </div>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import http from '../../api/http'
import { fetchDemandeReportDataCached, invalidateDemandeReportDataCache } from '../../utils/demandeReportDataCache'
import { useNotificationStore } from '../../stores/notification'
import { useDemandeStore } from '../../stores/demande'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../../utils/centreAssets'
import SignatureImg from '../ui/SignatureImg.vue'

const props = defineProps({
  demandeId: { type: [Number, String], default: null },
  refreshKey: { type: [Number, String], default: 0 },
})

const emit = defineEmits(['ready'])

const notify = useNotificationStore()
const demandeStore = useDemandeStore()
const r = ref(null)
const loading = ref(false)
const loadError = ref(false)
const rapportRejeteeCache = new Map()

const chronoVmax = computed(() => {
  const v = r.value?.chronotachygraphe?.v_max
  if (v === null || v === undefined || v === '' || v === '—') return '—'
  return `${v} km/h`
})

function fmtKm(k) {
  if (k === null || k === undefined || k === '') return '—'
  return `${k} km`
}

async function load() {
  const id = props.demandeId
  if (id == null || id === '') {
    r.value = null
    loadError.value = false
    emit('ready', false)
    return
  }
  const stored = demandeStore.getDemandeDocument(id, 'rapport-demande-rejetee')
  if (stored != null) {
    r.value = stored?.data ?? stored
    loadError.value = false
    loading.value = false
    emit('ready', true)
    return
  }
  const cacheKey = `${id}:${props.refreshKey}`
  const cached = rapportRejeteeCache.get(cacheKey)
  if (cached) {
    r.value = cached
    loadError.value = false
    loading.value = false
    emit('ready', true)
    return
  }
  loading.value = true
  r.value = null
  loadError.value = false
  emit('ready', false)
  try {
    const url = `/demandes/${id}/rapport-demande-rejetee`
    invalidateDemandeReportDataCache(url)
    const data = await fetchDemandeReportDataCached(http, `${url}?_=${Date.now()}`)
    r.value = data?.data ?? data
    rapportRejeteeCache.set(cacheKey, r.value)
    emit('ready', true)
  } catch (e) {
    r.value = null
    loadError.value = true
    emit('ready', false)
    notify.error(e?.response?.data?.message || e?.message || 'Impossible de charger le rapport de demande rejetée.')
  } finally {
    loading.value = false
  }
}

watch(
  () => [props.demandeId, props.refreshKey],
  () => {
    load()
  },
  { immediate: true },
)
</script>

<style scoped>
.rdr-root {
  max-width: 900px;
  margin: 0 auto;
}
.rdr-sheet {
  background: #fff;
  color: #111;
  font-size: 11px;
  line-height: 1.25;
}
.rdr-border {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  margin-top: 6px;
}
.rdr-border th,
.rdr-border td {
  border: 1px solid #000;
  padding: 4px 6px;
  vertical-align: top;
}
.rdr-header-grid .rdr-border {
  margin-top: 0;
}
.rdr-header-grid td {
  border: 1px solid #000;
  padding: 6px;
  vertical-align: middle;
}
.rdr-header-logo {
  width: 22%;
  text-align: center;
  vertical-align: middle !important;
  padding: 2mm 3mm !important;
}
.rdr-header-logo-img {
  display: block;
  margin: 0 auto;
  width: 38mm;
  max-width: 94%;
  height: auto;
  max-height: 24mm;
  object-fit: contain;
}
.rdr-header-center {
  width: 48%;
  text-align: center;
}
.rdr-header-smq {
  font-size: 10px;
  font-weight: 700;
}
.rdr-header-title {
  margin-top: 4px;
  font-weight: 800;
  font-size: 12px;
}
.rdr-header-meta {
  width: 30%;
  padding: 0 !important;
}
.rdr-meta-inner {
  width: 100%;
  border-collapse: collapse;
  font-size: 9px;
}
.rdr-meta-inner th {
  background: #e7ecf5;
  text-align: left;
  font-weight: 700;
  border: 1px solid #000;
  padding: 2px 4px;
}
.rdr-meta-inner td {
  border: 1px solid #000;
  padding: 2px 4px;
}
.rdr-meta-block .rdr-th-id {
  background: #e7ecf5;
  font-weight: 700;
  width: 22%;
}
.rdr-section-title {
  margin-top: 12px;
  padding: 4px 6px;
  background: #4472c4;
  color: #fff;
  font-weight: 800;
  font-size: 10px;
  text-align: center;
  text-transform: uppercase;
}
.rdr-th-cell {
  background: #e7ecf5;
  font-weight: 700;
  width: 22%;
}
.rdr-motif {
  min-height: 48px;
  white-space: pre-wrap;
}
.rdr-detail-list {
  margin: 4px 0 0;
  padding-left: 18px;
}
.rdr-sig-grid td {
  width: 33.33%;
  min-height: 80px;
}
.rdr-sig-label {
  font-weight: 700;
  margin-bottom: 6px;
}
.rdr-sig-client-name {
  font-size: 10px;
  margin-bottom: 6px;
  font-weight: 600;
  color: #333;
}
.rdr-sig-img {
  max-height: 72px;
  max-width: 100%;
}
.rdr-sig-placeholder {
  min-height: 40px;
}
.rdr-muted {
  color: #666;
  font-style: italic;
}
.rdr-foot {
  margin-top: 12px;
  text-align: center;
  font-size: 9px;
  line-height: 1.3;
}
.rdr-foot p {
  margin: 0 0 4px;
}

@media print {
  .rdr-root,
  .rdr-root * {
    font-family: Calibri, "Calibri (Corps)", "Segoe UI", Arial, Helvetica, sans-serif !important;
    font-size: 13px !important;
  }

  .rdr-root {
    font-size: 13px !important;
  }

  .rdr-root :where(.rdr-title, .rdr-section-title, h1, h2) {
    font-size: 13.5px !important;
    font-weight: 800 !important;
  }
}
</style>
