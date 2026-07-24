<template>
  <div class="dashboard-page" :class="{ 'dashboard-page--dark': isDarkMode }">
    <!-- En-tête -->
    <div class="dashboard-header">
      <h1 class="dashboard-title">Tableau de bord</h1>
    </div>

    <!-- Chargement -->
    <div v-if="loading" class="loading-container">
      <q-spinner color="primary" size="48px" />
    </div>

    <!-- Contenu principal -->
    <template v-else>
      <!-- ========== SECTION ADV / ADMIN ========== -->
      <div v-if="authStore.hasRole(['admin', 'dv']) && dvData" class="dashboard-content">
        <section class="dashboard-hero">
          <div class="dashboard-hero__title">Bonjour, {{ currentUserName }} 👋</div>
          <div class="dashboard-hero__subtitle">Aujourd'hui: {{ todayFr }}</div>
        </section>

        <section class="kpi-grid">
          <div class="stat-card">
            <div class="stat-card__label">Demandes</div>
            <div class="stat-card__value">{{ dvTotalCount }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Validées</div>
            <div class="stat-card__value">{{ dvData.totaux?.validees ?? dvData.par_statut?.validee ?? 0 }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Créées ce mois</div>
            <div class="stat-card__value">{{ dvData.activite?.demandes_mois_courant ?? 0 }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Non conforme</div>
            <div class="stat-card__value">{{ dvData.rejets?.non_conforme ?? 0 }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Refus client</div>
            <div class="stat-card__value">{{ dvData.rejets?.refus_client ?? 0 }}</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__label">Satisfaction</div>
            <div class="stat-card__value">{{ formatSatisfactionPct(dvData.indicateurs?.taux_satisfaction_client_estime_pct) }}</div>
          </div>
        </section>

        <section class="split-grid">
          <div class="demandes-card">
            <div class="demandes-card__header">
              <h3 class="demandes-card__title">Graphique évolution</h3>
            </div>
            <div class="chart-evolution__canvas-wrap q-pa-md">
              <canvas ref="chartRef" />
            </div>
          </div>
          <div class="demandes-card">
            <div class="demandes-card__header">
              <h3 class="demandes-card__title">Stats par type</h3>
            </div>
            <div class="type-stats q-pa-md">
              <div v-for="t in typeStatsRows" :key="t.label" class="type-stats__row">
                <span>{{ t.label }}</span>
                <strong>{{ t.value }}</strong>
              </div>
            </div>
          </div>
        </section>

        <section class="split-grid">
          <div class="demandes-card chart-card">
            <div class="demandes-card__header">
              <h3 class="demandes-card__title">Bar chart - demandes par type</h3>
              <p class="demandes-card__subtitle">Période actuelle</p>
            </div>
            <div class="chart-evolution__canvas-wrap q-pa-md">
              <canvas ref="barRef" />
            </div>
          </div>
          <div class="demandes-card chart-card">
            <div class="demandes-card__header">
              <h3 class="demandes-card__title">Pie chart - classement des demandes</h3>
              <p class="demandes-card__subtitle">Répartition globale</p>
            </div>
            <div class="pie-chart-container q-pa-md">
              <canvas ref="pieRef" class="pie-chart" />
            </div>
          </div>
        </section>

        <section class="dashboard-section">
          <div class="demandes-card">
            <div class="demandes-card__header">
              <h3 class="demandes-card__title">Dernières demandes</h3>
            </div>
            <div class="demandes-list">
              <div v-for="d in dvData.dernieres?.data || dvData.dernieres || []" :key="d.id" class="demande-item">
                <div class="demande-info">
                  <span class="demande-numero">{{ formatDocumentNumeroAnneeCourte(d.numero_demande) }}</span>
                  <span class="demande-client">{{ formatDemandePrestationLabel(d) }}</span>
                  <span class="demande-client">{{ d.client?.nom || '—' }}</span>
                  <span class="demande-client">{{ formatDateFr(d.date_demande) }}</span>
                  <BadgeStatut :statut="d.statut" />
                </div>
              </div>
              <div v-if="!dvData.dernieres?.length && !dvData.dernieres?.data?.length" class="demandes-empty">
                Aucune demande récente
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- ========== SECTION ADMIN (référentiel) ========== -->
      <div v-if="authStore.hasRole('admin') && adminData" class="dashboard-section">
        <div class="section-header">
          <h2 class="section-title">Référentiel système</h2>
          <p class="section-subtitle">Données de base du système</p>
        </div>
        <div class="metrics-grid metrics-grid--small">
          <div class="stat-card stat-card--compact">
            <div class="stat-card__icon-wrapper stat-card__icon-wrapper--blue">
              <q-icon name="people" class="stat-card__icon" />
            </div>
            <div class="stat-card__content">
              <div class="stat-card__label">Utilisateurs</div>
              <div class="stat-card__value">{{ adminData.utilisateurs }}</div>
            </div>
          </div>
          <div class="stat-card stat-card--compact">
            <div class="stat-card__icon-wrapper stat-card__icon-wrapper--green">
              <q-icon name="business" class="stat-card__icon" />
            </div>
            <div class="stat-card__content">
              <div class="stat-card__label">Clients</div>
              <div class="stat-card__value">{{ adminData.clients }}</div>
            </div>
          </div>
          <div class="stat-card stat-card--compact">
            <div class="stat-card__icon-wrapper stat-card__icon-wrapper--orange">
              <q-icon name="directions_car" class="stat-card__icon" />
            </div>
            <div class="stat-card__content">
              <div class="stat-card__label">Véhicules</div>
              <div class="stat-card__value">{{ adminData.vehicules }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- ========== SECTION TECHNICIEN ========== -->
      <div v-if="authStore.hasRole(['installateur', 'verificateur']) && techData" class="dashboard-section">
        <div class="section-header">
          <h2 class="section-title">Mes demandes assignées</h2>
          <p class="section-subtitle">Demandes en attente de traitement</p>
        </div>
        <div class="demandes-card">
          <div class="demandes-list">
            <div v-for="d in techData.demandes?.data || techData.demandes || []" :key="d.id" class="demande-item">
              <div class="demande-info">
                <span class="demande-numero">{{ formatDocumentNumeroAnneeCourte(d.numero_demande) }}</span>
                <span class="demande-client">{{ d.demande_type?.libelle }}</span>
                <BadgeStatut :statut="d.statut" />
              </div>
            </div>
            <div v-if="!techData.demandes?.length && !techData.demandes?.data?.length" class="demandes-empty">
              Aucune demande assignée
            </div>
          </div>
        </div>
      </div>

      <!-- ========== SECTION RTS ========== -->
      <div v-if="authStore.hasRole(['rts', 'sous_rts']) && rtsData" class="dashboard-section">
        <div class="section-header">
          <h2 class="section-title">En attente de validation RTC</h2>
          <p class="section-subtitle">Demandes à vérifier avant validation finale</p>
        </div>
        <div class="demandes-card">
          <div class="demandes-list">
            <div v-for="d in rtsData.demandes?.data || rtsData.demandes || []" :key="d.id" class="demande-item demande-item--action">
              <div class="demande-info">
                <span class="demande-numero">{{ formatDocumentNumeroAnneeCourte(d.numero_demande) }}</span>
                <span class="demande-client">{{ d.client?.nom }}</span>
              </div>
              <q-btn dense flat color="primary" label="Voir" :to="'/demandes'" />
            </div>
            <div v-if="!rtsData.demandes?.length && !rtsData.demandes?.data?.length" class="demandes-empty">
              Aucune demande en attente de validation
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { Chart, registerables } from 'chart.js'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { useAuthStore } from '../stores/auth'
import { useDataRefreshListener } from '../composables/useDataRefreshListener'
import BadgeStatut from '../components/ui/BadgeStatut.vue'
import { formatDemandePrestationLabel } from '../utils/demandeListDisplay'
import { formatDocumentNumeroAnneeCourte } from '../utils/documentNumeroDisplay'

Chart.register(...registerables)

const $q = useQuasar()
const authStore = useAuthStore()
const isDarkMode = computed(() => $q.dark.isActive)
const loading = ref(true)
const dvData = ref(null)
const adminData = ref(null)
const techData = ref(null)
const rtsData = ref(null)
const chartRef = ref(null)
const barRef = ref(null)
const pieRef = ref(null)
let chartInstance = null
let barInstance = null
let pieInstance = null

const doughnutCenterTextPlugin = {
  id: 'doughnutCenterTextPlugin',
  afterDraw(chart) {
    const value = chart?.options?.plugins?.centerText?.value
    const label = chart?.options?.plugins?.centerText?.label
    if (value == null || !chart?.ctx) return
    const { ctx, chartArea } = chart
    const x = (chartArea.left + chartArea.right) / 2
    const y = (chartArea.top + chartArea.bottom) / 2
    const color = $q.dark.isActive ? '#f8fafc' : '#0f172a'
    const muted = $q.dark.isActive ? '#94a3b8' : '#6b7280'

    ctx.save()
    ctx.textAlign = 'center'
    ctx.fillStyle = color
    ctx.font = '700 42px Inter, "Segoe UI", sans-serif'
    ctx.fillText(String(value), x, y + 8)
    ctx.fillStyle = muted
    ctx.font = '500 15px Inter, "Segoe UI", sans-serif'
    ctx.fillText(String(label || ''), x, y + 34)
    ctx.restore()
  },
}

const dvTotalCount = computed(() => {
  const t = dvData.value?.totaux?.demandes
  if (t != null) return Number(t) || 0
  const m = dvData.value?.par_statut
  if (!m) return 0
  return Object.values(m).reduce((sum, n) => sum + (Number(n) || 0), 0)
})

const currentUserName = computed(() => {
  const u = authStore.user || {}
  return u.name || u.nom || u.username || 'Admin'
})

const todayFr = computed(() =>
  new Date().toLocaleDateString('fr-FR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  }),
)

const typeStatsRows = computed(() => {
  const prestations = dvData.value?.prestations || {}
  return [
    { label: 'VP', value: Number(prestations.vp ?? prestations.vp_seul ?? 0) },
    {
      label: 'Installation + VAI',
      value: Number(prestations.installation_vai ?? prestations.vai_et_installation ?? 0),
    },
  ]
})

const barTypeRows = computed(() => typeStatsRows.value)

const pieClassementRows = computed(() => {
  const validees = Number(dvData.value?.totaux?.validees ?? dvData.value?.par_statut?.validee ?? 0)
  const enCours = Number(dvData.value?.totaux?.en_traitement ?? 0)
  const nonConforme = Number(dvData.value?.rejets?.non_conforme ?? 0)
  const refusClient = Number(dvData.value?.rejets?.refus_client ?? 0)
  return [
    { label: 'Validées', value: validees },
    { label: 'En cours', value: enCours },
    { label: 'Non conforme', value: nonConforme },
    { label: 'Refus client', value: refusClient },
  ]
})

function formatDateFr(v) {
  if (!v) return '—'
  const d = new Date(v)
  if (Number.isNaN(d.getTime())) return v
  return d.toLocaleDateString('fr-FR')
}

function pctOfTotal(n) {
  const total = dvTotalCount.value
  const v = Number(n) || 0
  if (!total) return '—'
  return `${Math.round((v / total) * 100)}%`
}

function formatSatisfactionPct(v) {
  if (v == null || Number.isNaN(Number(v))) return '—'
  return `${Number(v)}%`
}

async function load(opts = {}) {
  const silent = opts.background === true
  if (!silent) loading.value = true
  try {
    if (authStore.hasRole(['admin', 'dv'])) {
      const { data } = await http.get('/statistiques/dv')
      dvData.value = data
    }
    if (authStore.hasRole('admin')) {
      const { data } = await http.get('/statistiques/admin')
      adminData.value = data
    }
    if (authStore.hasRole(['installateur', 'verificateur'])) {
      const { data } = await http.get('/statistiques/technicien')
      techData.value = data
    }
    if (authStore.hasRole(['rts', 'sous_rts'])) {
      const { data } = await http.get('/statistiques/rts')
      rtsData.value = data
    }
  } finally {
    if (!silent) loading.value = false
    await nextTick()
    drawChart()
    drawBarChart()
    drawPieChart()
  }
}

function chartThemeColors() {
  const dark = $q.dark.isActive
  if (dark) {
    return {
      line: '#FB923C',
      fill: 'rgba(251, 146, 60, 0.12)',
      point: '#FB923C',
      grid: 'rgba(148, 163, 184, 0.18)',
      ticks: '#94a3b8',
    }
  }
  return {
    line: '#F97316',
    fill: 'rgba(249, 115, 22, 0.12)',
    point: '#F97316',
    grid: 'rgba(15, 23, 42, 0.06)',
    ticks: '#64748b',
  }
}

function drawChart() {
  if (!chartRef.value || !dvData.value?.evolution_30j?.length) {
    if (chartInstance) {
      chartInstance.destroy()
      chartInstance = null
    }
    return
  }
  const labels = dvData.value.evolution_30j.map((x) => x.date)
  const values = dvData.value.evolution_30j.map((x) => x.total)
  const c = chartThemeColors()
  if (chartInstance) chartInstance.destroy()
  chartInstance = new Chart(chartRef.value, {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'Demandes créées',
          data: values,
          borderColor: c.line,
          backgroundColor: c.fill,
          pointBackgroundColor: c.point,
          pointBorderColor: c.point,
          tension: 0.2,
          fill: true,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      layout: {
        padding: { top: 6, right: 4, bottom: 4, left: 4 },
      },
      plugins: { legend: { display: false } },
      scales: {
        x: {
          ticks: { maxRotation: 45, autoSkip: true, maxTicksLimit: 10, color: c.ticks },
          grid: { color: c.grid },
        },
        y: {
          beginAtZero: true,
          ticks: { color: c.ticks, precision: 0 },
          grid: { color: c.grid },
        },
      },
    },
  })
}

function drawPieChart() {
  if (!pieRef.value) {
    if (pieInstance) {
      pieInstance.destroy()
      pieInstance = null
    }
    return
  }

  const rows = pieClassementRows.value
  const labels = rows.map((r) => r.label)
  const data = rows.map((r) => Number(r.value) || 0)

  if (data.every((x) => x === 0)) {
    if (pieInstance) {
      pieInstance.destroy()
      pieInstance = null
    }
    return
  }

  const dark = $q.dark.isActive
  const legendColor = dark ? '#e2e8f0' : '#374151'
  const borderCol = dark ? '#1e293b' : '#ffffff'
  const total = data.reduce((sum, n) => sum + (Number(n) || 0), 0)

  if (pieInstance) pieInstance.destroy()
  pieInstance = new Chart(pieRef.value, {
    type: 'doughnut',
    plugins: [doughnutCenterTextPlugin],
    data: {
      labels,
      datasets: [{
        data,
        backgroundColor: ['#34d399', '#60a5fa', '#f59e0b', '#a78bfa'],
        hoverBackgroundColor: ['#10b981', '#3b82f6', '#f97316', '#8b5cf6'],
        borderColor: borderCol,
        borderWidth: 2,
        hoverOffset: 10,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '56%',
      animation: {
        animateScale: true,
      },
      interaction: {
        mode: 'nearest',
      },
      layout: { padding: { bottom: 4 } },
      plugins: {
        centerText: {
          value: total,
          label: 'Demandes',
        },
        legend: {
          position: 'bottom',
          labels: {
            color: legendColor,
            padding: 10,
            boxWidth: 10,
            usePointStyle: true,
            pointStyle: 'circle',
            font: { size: 12, weight: 600 },
          },
        },
        tooltip: {
          callbacks: {
            label(ctx) {
              const v = Number(ctx.raw) || 0
              const sum = data.reduce((a, b) => a + b, 0)
              const pct = sum ? Math.round((v / sum) * 100) : 0
              return `${ctx.label}: ${v} (${pct}%)`
            },
          },
        },
      },
    },
  })
}

function drawBarChart() {
  if (!barRef.value) {
    if (barInstance) {
      barInstance.destroy()
      barInstance = null
    }
    return
  }

  const rows = barTypeRows.value
  const labels = rows.map((r) => r.label)
  const data = rows.map((r) => Number(r.value) || 0)
  const dark = $q.dark.isActive
  const gridColor = dark ? 'rgba(148, 163, 184, 0.18)' : 'rgba(15, 23, 42, 0.06)'
  const tickColor = dark ? '#94a3b8' : '#64748b'
  const dataLabelColor = dark ? '#f8fafc' : '#0f172a'

  if (barInstance) barInstance.destroy()
  barInstance = new Chart(barRef.value, {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label: 'Demandes',
          data,
          backgroundColor: ['#60a5fa', '#34d399'],
          hoverBackgroundColor: ['#3b82f6', '#10b981'],
          borderRadius: 14,
          borderWidth: 0,
          borderSkipped: false,
          barPercentage: 0.78,
          categoryPercentage: 0.8,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        duration: 650,
      },
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label(ctx) {
              return `Demandes: ${Number(ctx.raw) || 0}`
            },
          },
        },
      },
      scales: {
        x: {
          ticks: { color: tickColor, font: { size: 12, weight: 600 } },
          grid: { display: false },
          border: { display: false },
        },
        y: {
          beginAtZero: true,
          ticks: {
            color: tickColor,
            precision: 0,
            font: { size: 11, weight: 500 },
          },
          grid: { color: gridColor },
          border: { display: false },
        },
      },
      onHover(_, activeElements) {
        if (!barRef.value) return
        barRef.value.style.cursor = activeElements?.length ? 'pointer' : 'default'
      },
    },
    plugins: [{
      id: 'barValueLabelPlugin',
      afterDatasetsDraw(chart) {
        const { ctx } = chart
        const meta = chart.getDatasetMeta(0)
        ctx.save()
        ctx.fillStyle = dataLabelColor
        ctx.font = '600 12px Inter, "Segoe UI", sans-serif'
        ctx.textAlign = 'center'
        meta.data.forEach((bar, idx) => {
          const val = data[idx] ?? 0
          ctx.fillText(String(val), bar.x, bar.y - 8)
        })
        ctx.restore()
      },
    }],
  })
}

onMounted(load)
watch(() => authStore.user, load)
watch(() => $q.dark.isActive, () => {
  nextTick(() => {
    drawChart()
    drawBarChart()
    drawPieChart()
  })
})
useDataRefreshListener(load)
</script>

<style scoped>
/* ========== Layout ========== */
.dashboard-page {
  padding: 1.5rem;
  max-width: 1400px;
  margin: 0 auto;
}

.dashboard-header {
  margin-top: 0;
  margin-bottom: 0.75rem;
}

.dashboard-content {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.dashboard-hero {
  padding: 1rem 1.25rem;
  border-radius: 0.75rem;
  border: 1px solid var(--border, #e5e7eb);
  background: var(--bg-secondary, #ffffff);
}

.dashboard-hero__title {
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--text-primary, #111827);
}

.dashboard-hero__subtitle {
  margin-top: 0.25rem;
  color: var(--text-secondary, #6b7280);
  font-size: 0.82rem;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
  gap: 0.75rem;
}

.kpi-grid .stat-card {
  display: block;
  padding: 1rem;
}

.split-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 0.75rem;
}

.chart-card {
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.chart-card:hover {
  transform: translateY(-2px);
  border-color: rgba(96, 165, 250, 0.45);
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.12);
}

.dashboard-page--dark .chart-card:hover {
  border-color: rgba(96, 165, 250, 0.55);
  box-shadow: 0 12px 24px rgba(0, 0, 0, 0.35);
}

.type-stats {
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}

.type-stats__row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.55rem 0.65rem;
  border-radius: 0.5rem;
  background: var(--bg-hover, #f9fafb);
}

.dashboard-title {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
  line-height: 1.25;
  color: var(--text-primary, #111827);
}

.loading-container {
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 3rem;
}

/* ========== Sections ========== */
.dashboard-section {
  margin-bottom: 1.25rem;
}

.dashboard-section--metrics {
  margin-bottom: 1rem;
}

.section-header {
  margin-bottom: 0.75rem;
}

.section-title {
  font-size: 1rem;
  font-weight: 600;
  margin: 0 0 0.25rem 0;
  color: var(--text-primary, #111827);
}

.section-subtitle {
  font-size: 0.75rem;
  color: var(--text-secondary, #6b7280);
  margin: 0;
}

/* ========== Grille unique : KPI + qualité + graphiques côte à côte ========== */
.metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 0.65rem;
  align-items: start;
}

.metrics-grid--small {
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
}

.stat-card--full-width {
  grid-column: 1 / -1;
}

/* Cartes avec graphique : même ligne icône + contenu que les autres stat-card */
.stat-card--chart-block .stat-card__content {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.stat-card--chart-block .stat-card__footer--tight {
  margin-top: 0.125rem;
  line-height: 1.35;
}

.chart-evolution__canvas-wrap {
  height: 260px;
  max-height: 260px;
  width: 100%;
  position: relative;
  overflow: hidden;
}

.chart-evolution__canvas-wrap canvas {
  display: block;
  width: 100% !important;
  height: 100% !important;
}

/* ========== Carte statistique ========== */
.stat-card {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
  padding: 1rem 1.1rem;
  border-radius: 0.75rem;
  background: var(--bg-secondary, #ffffff);
  border: 1px solid var(--border, #e5e7eb);
  transition: all 0.2s ease;
}

.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.dashboard-page--dark .stat-card:hover {
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.35);
}

.stat-card--compact {
  padding: 1rem;
}

.stat-card__icon-wrapper {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 0.5rem;
  flex-shrink: 0;
}

.stat-card__icon-wrapper--blue {
  background: #eff6ff;
  color: #3b82f6;
}

.stat-card__icon-wrapper--green {
  background: #ecfdf5;
  color: #10b981;
}

.stat-card__icon-wrapper--orange {
  background: #fff7ed;
  color: #f97316;
}

.stat-card__icon-wrapper--purple {
  background: #f5f3ff;
  color: #8b5cf6;
}

.stat-card__icon-wrapper--red {
  background: #fef2f2;
  color: #ef4444;
}

.stat-card__icon-wrapper--teal {
  background: #f0fdfa;
  color: #14b8a6;
}

.stat-card__icon {
  font-size: 22px;
}

.stat-card__content {
  flex: 1;
}

.stat-card__label {
  font-size: 0.6875rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-secondary, #6b7280);
  margin-bottom: 0.25rem;
}

.stat-card__value {
  font-size: 1.75rem;
  font-weight: 700;
  line-height: 1.2;
  color: var(--text-primary, #111827);
}

.stat-card__footer {
  font-size: 0.75rem;
  margin-top: 0.5rem;
  color: var(--text-secondary, #6b7280);
}

.stat-card__trend {
  font-weight: 600;
  margin-right: 0.25rem;
}

.stat-card__trend--up {
  color: #10b981;
}

.stat-card__trend--down {
  color: #ef4444;
}

.pie-chart-container {
  position: relative;
  height: 300px;
  max-height: 300px;
  width: 100%;
  margin-top: 0.35rem;
  overflow: hidden;
}

.pie-chart {
  display: block;
  width: 100% !important;
  height: 100% !important;
  max-height: 200px;
}

.pie-empty {
  text-align: center;
  padding: 1rem 0.5rem;
  color: var(--text-secondary, #9ca3af);
  font-size: 0.8125rem;
  margin-top: 0.25rem;
}

/* ========== Liste des demandes ========== */
.demandes-card {
  background: var(--bg-secondary, #ffffff);
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 0.75rem;
  overflow: hidden;
}

.demandes-card__header {
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--border, #e5e7eb);
}

.demandes-card__title {
  font-size: 0.95rem;
  font-weight: 700;
  margin: 0 0 0.2rem;
  color: var(--text-primary, #111827);
}

.demandes-card__subtitle {
  margin: 0;
  color: var(--text-secondary, #94a3b8);
  font-size: 0.8rem;
  font-weight: 500;
}

.demandes-list {
  padding: 0.5rem 0;
}

.demande-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem 1.25rem;
  border-bottom: 1px solid var(--border, #f3f4f6);
  transition: background 0.2s;
}

.demande-item:hover {
  background: var(--bg-hover, #f9fafb);
}

.demande-item--action {
  cursor: pointer;
}

.demande-info {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}

.demande-numero {
  font-weight: 600;
  font-size: 0.875rem;
  color: var(--text-primary, #111827);
}

.demande-client {
  font-size: 0.75rem;
  color: var(--text-secondary, #6b7280);
}

.demandes-empty {
  text-align: center;
  padding: 2rem;
  color: var(--text-secondary, #9ca3af);
  font-size: 0.875rem;
}

.stat-card__footer-muted {
  opacity: 0.92;
}

/* Pastilles d’icônes : fonds clairs par défaut, tons compatibles sombre */
.dashboard-page--dark .stat-card__icon-wrapper--blue {
  background: #1e3a5f;
  color: #60a5fa;
}

.dashboard-page--dark .stat-card__icon-wrapper--green {
  background: #1c4532;
  color: #34d399;
}

.dashboard-page--dark .stat-card__icon-wrapper--orange {
  background: #422006;
  color: #fb923c;
}

.dashboard-page--dark .stat-card__icon-wrapper--purple {
  background: #2e1065;
  color: #a78bfa;
}

.dashboard-page--dark .stat-card__icon-wrapper--red {
  background: #4a1c1c;
  color: #f87171;
}

.dashboard-page--dark .stat-card__icon-wrapper--teal {
  background: #134e4a;
  color: #2dd4bf;
}

.dashboard-page--dark .section-title {
  color: var(--text-primary, #f1f5f9);
}

@media (max-width: 1200px) {
  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .split-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 700px) {
  .kpi-grid {
    grid-template-columns: 1fr;
  }
}
</style>