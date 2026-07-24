<template>
  <q-page class="analytics-page">
    <div class="page-header">
      <div class="header-content">
        <div>
          <h1 class="page-title">Analytics</h1>
          <p class="page-subtitle">Track your performance and growth metrics</p>
        </div>
        <div class="date-range">
          <q-btn outline icon="calendar_today" label="Last 30 Days" />
        </div>
      </div>
    </div>

    <div class="stats-row">
      <div class="stat-card" v-for="(stat, i) in stats" :key="i">
        <div class="stat-icon-wrapper" :style="{ background: stat.iconBg }">
          <q-icon :name="stat.icon" size="28px" :style="{ color: stat.iconColor }" />
        </div>
        <div class="stat-value">{{ stat.value }}</div>
        <div class="stat-label">{{ stat.label }}</div>
        <div class="stat-trend" :class="stat.trend">
          <q-icon :name="stat.trend === 'up' ? 'trending_up' : 'trending_down'" />
          {{ stat.change }}
        </div>
      </div>
    </div>

    <div class="charts-grid">
      <div class="chart-card wide">
        <div class="card-header">
          <div>
            <h3 class="card-title">Traffic Overview</h3>
            <p class="card-subtitle">Visitors and page views over time</p>
          </div>
        </div>
        <div class="chart-area">
          <div class="chart-legend">
            <div class="legend-item">
              <span class="legend-dot visitors"></span>
              Visitors
            </div>
            <div class="legend-item">
              <span class="legend-dot views"></span>
              Page Views
            </div>
          </div>
          <div class="line-chart">
            <svg viewBox="0 0 800 250" preserveAspectRatio="none">
              <defs>
                <linearGradient id="visitorGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                  <stop offset="0%" stop-color="#6366f1" stop-opacity="0.3"/>
                  <stop offset="100%" stop-color="#6366f1" stop-opacity="0"/>
                </linearGradient>
              </defs>
              <path d="M0 200 Q100 180 150 160 T250 140 T350 120 T450 100 T550 130 T650 80 T750 60 L800 50 L800 250 L0 250 Z" fill="url(#visitorGradient)" />
              <path class="line" d="M0 200 Q100 180 150 160 T250 140 T350 120 T450 100 T550 130 T650 80 T750 60 L800 50" fill="none" stroke="#6366f1" stroke-width="3" />
              <path class="line-2" d="M0 220 Q100 200 150 190 T250 170 T350 160 T450 150 T550 170 T650 140 T750 120 L800 110" fill="none" stroke="#22c55e" stroke-width="2" />
            </svg>
          </div>
          <div class="chart-labels">
            <span v-for="label in ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug']" :key="label">{{ label }}</span>
          </div>
        </div>
      </div>

      <div class="chart-card">
        <div class="card-header">
          <h3 class="card-title">Traffic Sources</h3>
        </div>
        <div class="source-list">
          <div v-for="source in sources" :key="source.name" class="source-item">
            <div class="source-header">
              <div class="source-info">
                <div class="source-icon" :style="{ background: source.color }">
                  <q-icon :name="source.icon" size="14px" color="white" />
                </div>
                <span class="source-name">{{ source.name }}</span>
              </div>
              <span class="source-value">{{ source.value }}%</span>
            </div>
            <q-linear-progress :value="source.value / 100" :color="source.colorName" track-color="grey-4" rounded size="6px" class="q-mt-sm" />
          </div>
        </div>
      </div>

      <div class="chart-card">
        <div class="card-header">
          <h3 class="card-title">Device Breakdown</h3>
        </div>
        <div class="device-chart">
          <svg viewBox="0 0 200 200">
            <circle cx="100" cy="100" r="70" fill="none" stroke="var(--bg-hover)" stroke-width="25" />
            <circle cx="100" cy="100" r="70" fill="none" stroke="#6366f1" stroke-width="25" stroke-dasharray="154 286" stroke-dashoffset="0" transform="rotate(-90 100 100)" />
            <circle cx="100" cy="100" r="70" fill="none" stroke="#22c55e" stroke-width="25" stroke-dasharray="99 341" stroke-dashoffset="-154" transform="rotate(-90 100 100)" />
            <circle cx="100" cy="100" r="70" fill="none" stroke="#f59e0b" stroke-width="25" stroke-dasharray="55 385" stroke-dashoffset="-253" transform="rotate(-90 100 100)" />
          </svg>
          <div class="device-legend">
            <div><span class="dot desktop"></span> Desktop 45%</div>
            <div><span class="dot mobile"></span> Mobile 35%</div>
            <div><span class="dot tablet"></span> Tablet 20%</div>
          </div>
        </div>
      </div>

      <div class="chart-card">
        <div class="card-header">
          <h3 class="card-title">Top Countries</h3>
        </div>
        <div class="country-list">
          <div v-for="(country, i) in countries" :key="country.name" class="country-item">
            <span class="rank">{{ i + 1 }}</span>
            <span class="flag">{{ country.flag }}</span>
            <span class="name">{{ country.name }}</span>
            <span class="visitors">{{ country.visitors }}k</span>
          </div>
        </div>
      </div>
    </div>

    <div class="pages-card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Most Visited Pages</h3>
          <p class="card-subtitle">Top performing pages on your site</p>
        </div>
      </div>
      <q-table
        :rows="pages"
        :columns="pageColumns"
        row-key="path"
        flat
        hide-pagination
        :rows-per-page-options="[5]"
      >
        <template v-slot:body-cell-path="props">
          <q-td :props="props">
            <div class="page-path">
              <q-icon name="article" class="q-mr-sm" />
              {{ props.row.path }}
            </div>
          </q-td>
        </template>
        <template v-slot:body-cell-bar="props">
          <q-td :props="props">
            <div class="mini-bar">
              <div class="mini-bar-fill" :style="{ width: props.row.views / 10 + '%', background: props.row.views > 8000 ? 'var(--accent)' : '#22c55e' }"></div>
            </div>
          </q-td>
        </template>
      </q-table>
    </div>
  </q-page>
</template>

<script setup>
const stats = [
  { icon: 'visibility', iconBg: 'rgba(99, 102, 241, 0.15)', iconColor: '#6366f1', value: '284k', label: 'Total Views', change: '+15.3%', trend: 'up' },
  { icon: 'people', iconBg: 'rgba(34, 197, 94, 0.15)', iconColor: '#22c55e', value: '45.2k', label: 'Visitors', change: '+8.1%', trend: 'up' },
  { icon: 'timer', iconBg: 'rgba(245, 158, 11, 0.15)', iconColor: '#f59e0b', value: '4:32', label: 'Avg. Time', change: '-2.4%', trend: 'down' },
  { icon: 'swap_vert', iconBg: 'rgba(239, 68, 68, 0.15)', iconColor: '#ef4444', value: '32.5%', label: 'Bounce Rate', change: '-5.2%', trend: 'up' }
]

const sources = [
  { name: 'Organic Search', icon: 'search', value: 42, color: '#6366f1', colorName: 'primary' },
  { name: 'Direct', icon: 'link', value: 28, color: '#22c55e', colorName: 'positive' },
  { name: 'Social Media', icon: 'share', value: 18, color: '#f59e0b', colorName: 'warning' },
  { name: 'Referral', icon: 'person_add', value: 12, color: '#ef4444', colorName: 'negative' }
]

const countries = [
  { name: 'United States', flag: '🇺🇸', visitors: 45 },
  { name: 'United Kingdom', flag: '🇬🇧', visitors: 23 },
  { name: 'Germany', flag: '🇩🇪', visitors: 18 },
  { name: 'France', flag: '🇫🇷', visitors: 15 },
  { name: 'Canada', flag: '🇨🇦', visitors: 12 }
]

const pageColumns = [
  { name: 'path', label: 'Page', field: 'path', align: 'left' },
  { name: 'views', label: 'Views', field: 'views', align: 'left' },
  { name: 'bar', label: '', field: 'views', align: 'left' },
  { name: 'bounce', label: 'Bounce Rate', field: 'bounce', align: 'center' }
]

const pages = [
  { path: '/dashboard', views: 12450, bounce: '32%' },
  { path: '/products', views: 8920, bounce: '45%' },
  { path: '/about-us', views: 6540, bounce: '28%' },
  { path: '/blog', views: 5230, bounce: '52%' },
  { path: '/contact', views: 3890, bounce: '41%' }
]
</script>

<style scoped>
.analytics-page {
  padding: 24px;
  background: var(--bg-main);
}

.page-header {
  margin-bottom: 32px;
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.page-title {
  font-size: 28px;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0 0 4px;
}

.page-subtitle {
  color: var(--text-secondary);
  margin: 0;
}

.stats-row {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
  margin-bottom: 24px;
}

.stat-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
  position: relative;
  overflow: hidden;
  transition: all 0.3s;
}

.stat-card:hover {
  border-color: var(--accent);
  transform: translateY(-2px);
}

.stat-icon-wrapper {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 16px;
}

.stat-value {
  font-size: 28px;
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 4px;
}

.stat-label {
  color: var(--text-secondary);
  font-size: 13px;
  margin-bottom: 12px;
}

.stat-trend {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  font-weight: 600;
  padding: 4px 8px;
  border-radius: 6px;
}

.stat-trend.up {
  background: rgba(34, 197, 94, 0.15);
  color: #22c55e;
}

.stat-trend.down {
  background: rgba(239, 68, 68, 0.15);
  color: #ef4444;
}

.charts-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 24px;
  margin-bottom: 24px;
}

.chart-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
}

.chart-card.wide {
  grid-column: span 2;
}

.card-header {
  margin-bottom: 20px;
}

.card-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0 0 4px;
}

.card-subtitle {
  color: var(--text-secondary);
  font-size: 13px;
  margin: 0;
}

.chart-area {
  position: relative;
}

.chart-legend {
  display: flex;
  gap: 20px;
  margin-bottom: 16px;
}

.legend-item {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--text-secondary);
  font-size: 13px;
}

.legend-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
}

.legend-dot.visitors { background: #6366f1; }
.legend-dot.views { background: #22c55e; }

.line-chart {
  height: 200px;
  background: var(--bg-hover);
  border-radius: 12px;
  padding: 16px;
}

.line-chart svg {
  width: 100%;
  height: 100%;
}

.line {
  filter: drop-shadow(0 0 8px rgba(99, 102, 241, 0.5));
}

.line-2 {
  filter: drop-shadow(0 0 8px rgba(34, 197, 94, 0.5));
}

.chart-labels {
  display: flex;
  justify-content: space-between;
  padding: 0 16px;
  margin-top: 8px;
}

.chart-labels span {
  color: var(--text-secondary);
  font-size: 11px;
}

.source-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.source-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.source-info {
  display: flex;
  align-items: center;
  gap: 10px;
}

.source-icon {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.source-name {
  color: var(--text-primary);
  font-size: 13px;
}

.source-value {
  color: var(--text-primary);
  font-weight: 600;
  font-size: 13px;
}

.device-chart {
  display: flex;
  align-items: center;
  gap: 24px;
}

.device-chart svg {
  width: 120px;
  height: 120px;
}

.device-legend {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.device-legend div {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--text-secondary);
  font-size: 13px;
}

.dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
}

.dot.desktop { background: #6366f1; }
.dot.mobile { background: #22c55e; }
.dot.tablet { background: #f59e0b; }

.country-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.country-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  background: var(--bg-hover);
  border-radius: 10px;
}

.rank {
  width: 24px;
  height: 24px;
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-secondary);
}

.flag {
  font-size: 20px;
}

.name {
  flex: 1;
  color: var(--text-primary);
  font-size: 13px;
}

.visitors {
  color: var(--accent);
  font-weight: 600;
  font-size: 13px;
}

.pages-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
}

.page-path {
  display: flex;
  align-items: center;
  color: var(--text-primary);
}

.mini-bar {
  width: 100px;
  height: 6px;
  background: var(--bg-hover);
  border-radius: 3px;
  overflow: hidden;
}

.mini-bar-fill {
  height: 100%;
  border-radius: 3px;
}

@media (max-width: 1200px) {
  .stats-row {
    grid-template-columns: repeat(2, 1fr);
  }
  .charts-grid {
    grid-template-columns: 1fr;
  }
  .chart-card.wide {
    grid-column: span 1;
  }
}
</style>
