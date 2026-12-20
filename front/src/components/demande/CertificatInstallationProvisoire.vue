<template>
  <div class="cip-root">
    <div v-if="loading" class="flex flex-center q-pa-lg">
      <q-spinner color="primary" size="40px" />
    </div>
    <div v-else-if="c" class="cip-sheet">
      <div class="cip-header-meta">
        <div>{{ c.document?.agrement }}</div>
        <div class="cip-header-brand">{{ c.document?.marque_installateur }}</div>
      </div>
      <div class="cip-title-main">ATTESTATION PROVISOIRE D'INSTALLATION DU CHRONOTACHYGRAPHE</div>
      <div class="cip-title-num">N° {{ c.entete?.numero_certificat || '—' }}</div>

      <div class="cip-section-label">INFORMATIONS SUR LE PROPRIÉTAIRE DU VÉHICULE</div>
      <table class="cip-table" aria-label="Propriétaire">
        <tbody>
          <tr>
            <th class="cip-th">Nom ou raison sociale du propriétaire du véhicule</th>
            <td>{{ c.client?.nom || '—' }}</td>
          </tr>
        </tbody>
      </table>

      <div class="cip-section-label">INFORMATIONS SUR LE VÉHICULE</div>
      <table class="cip-table" aria-label="Véhicule">
        <tbody>
          <tr>
            <th class="cip-th">Numéro d'immatriculation du véhicule</th>
            <td>{{ c.vehicule?.immatriculation || '—' }}</td>
          </tr>
          <tr>
            <th class="cip-th">Numéro de châssis du véhicule</th>
            <td>{{ c.vehicule?.numero_chassis || '—' }}</td>
          </tr>
          <tr>
            <th class="cip-th">Coefficient caractéristique du véhicule w (tr/km ou imp./km)</th>
            <td>{{ c.vehicule?.coefficient_w || '—' }}</td>
          </tr>
          <tr>
            <th class="cip-th">Circonférence effective des pneumatiques des roues motrices, « l » (mm)</th>
            <td>{{ c.vehicule?.circonference_l_mm || '—' }}</td>
          </tr>
          <tr>
            <th class="cip-th">Dimensions des roues motrices</th>
            <td>{{ c.vehicule?.pneus_dimensions || '—' }}</td>
          </tr>
        </tbody>
      </table>

      <div class="cip-section-label">INFORMATIONS SUR L'INSTRUMENT</div>
      <table v-if="c.chronotachygraphe" class="cip-table" aria-label="Chronotachygraphe">
        <tbody>
          <tr>
            <th class="cip-th">Numéro de la décision d'approbation de modèle</th>
            <td>{{ c.chronotachygraphe.numero_homologation || '—' }}</td>
          </tr>
          <tr>
            <th class="cip-th">Modèle / Type</th>
            <td>{{ c.chronotachygraphe.type_modele || '—' }}</td>
          </tr>
          <tr>
            <th class="cip-th">Marque de l'instrument</th>
            <td>{{ c.chronotachygraphe.marque || '—' }}</td>
          </tr>
          <tr>
            <th class="cip-th">N° de série de l'instrument</th>
            <td>{{ c.chronotachygraphe.numero_serie || '—' }}</td>
          </tr>
        </tbody>
      </table>
      <div v-else class="text-grey-7 q-pa-sm">—</div>

      <div class="cip-legal">
        <p class="q-mb-sm">{{ c.texte_arrete }}</p>
        <p class="q-mb-none text-weight-medium">{{ c.validite }}</p>
      </div>

      <div class="cip-place">
        <strong>{{ c.lieu_emission || 'TANGER' }}</strong> le : {{ c.date_emission || '—' }}
      </div>

      <div class="cip-sigs row q-col-gutter-md q-mt-md">
        <div class="col-6 text-center">
          <div class="cip-sig-cap">Signature de l'installateur agréé</div>
          <img v-if="sigInstall" :src="sigInstall" alt="" class="cip-sig-img" />
        </div>
        <div class="col-6 text-center">
          <div class="cip-sig-cap">Signature du service concerné</div>
          <img v-if="sigService" :src="sigService" alt="" class="cip-sig-img" />
          <img
            v-else-if="logoCentre"
            :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)"
            alt="AMH"
            class="cip-sig-img cip-logo-fallback"
          />
        </div>
      </div>
    </div>
    <div v-else class="text-negative q-pa-md">{{ loadError || 'Impossible de charger le certificat.' }}</div>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import http from '../../api/http'
import { fetchDemandeReportDataCached, getCachedDemandeReportData } from '../../utils/demandeReportDataCache'
import { useDemandeStore } from '../../stores/demande'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../../utils/centreAssets'

const props = defineProps({
  demandeId: { type: [Number, String], required: true },
})

const demandeStore = useDemandeStore()
const c = ref(null)
const loading = ref(false)
const loadError = ref('')

const sigInstall = computed(() => c.value?.signatures?.installateur || null)
const sigService = computed(() => c.value?.signatures?.service || null)
const logoCentre = computed(() => !sigService.value)

async function load() {
  const id = props.demandeId
  if (id == null || id === '') {
    c.value = null
    return
  }
  const stored = demandeStore.getDemandeDocument(id, 'certificat-installation-provisoire')
  if (stored != null) {
    c.value = stored?.data ?? stored
    loading.value = false
    loadError.value = ''
    return
  }
  const url = `/demandes/${id}/certificat-installation-provisoire`
  const seed = getCachedDemandeReportData(url)
  if (seed != null) {
    c.value = seed?.data ?? seed
    loading.value = false
    loadError.value = ''
  } else {
    loading.value = true
    loadError.value = ''
    c.value = null
  }
  try {
    const data = await fetchDemandeReportDataCached(http, url)
    c.value = data?.data ?? data
  } catch (e) {
    if (seed == null && c.value == null) {
      loadError.value = e?.response?.data?.message || e?.message || 'Erreur de chargement'
    }
  } finally {
    loading.value = false
  }
}

watch(
  () => props.demandeId,
  () => {
    load()
  },
  { immediate: true },
)
</script>

<style scoped>
.cip-root {
  max-width: 56rem;
  margin: 0 auto;
  color: var(--text-primary, #1f2937);
}
.cip-sheet {
  background: var(--bg-secondary, #fff);
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 8px;
  padding: 1rem 1.25rem 1.5rem;
}
.cip-header-meta {
  text-align: center;
  font-size: 0.75rem;
  line-height: 1.35;
  margin-bottom: 0.5rem;
}
.cip-header-brand {
  font-weight: 700;
  margin-top: 0.25rem;
}
.cip-title-main {
  text-align: center;
  font-weight: 700;
  font-size: 0.95rem;
  border: 2px solid var(--border, #000);
  padding: 0.65rem 0.5rem;
}
.cip-title-num {
  text-align: center;
  font-weight: 700;
  font-size: 0.9rem;
  border: 2px solid var(--border, #000);
  border-top: none;
  padding: 0.45rem;
  font-family: ui-monospace, monospace;
}
.cip-section-label {
  margin-top: 0.75rem;
  margin-bottom: 0.25rem;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: var(--text-secondary, #4b5563);
}
.cip-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.8rem;
}
.cip-table th,
.cip-table td {
  border: 1px solid var(--border, #cbd5e1);
  padding: 0.35rem 0.5rem;
  vertical-align: top;
}
.cip-th {
  width: 38%;
  background: var(--bg-hover, #f1f5f9);
  font-weight: 600;
  text-align: left;
}
.cip-legal {
  margin-top: 0.75rem;
  padding: 0.65rem 0.5rem;
  border: 1px solid var(--border, #cbd5e1);
  font-size: 0.78rem;
  line-height: 1.4;
  text-align: justify;
}
.cip-place {
  margin-top: 1rem;
  font-size: 0.85rem;
}
.cip-sig-cap {
  font-size: 0.72rem;
  font-weight: 700;
  margin-bottom: 0.25rem;
}
.cip-sig-img {
  max-height: 52px;
  max-width: 200px;
  object-fit: contain;
}
.cip-logo-fallback {
  opacity: 0.9;
}
</style>
