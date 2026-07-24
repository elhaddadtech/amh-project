<template>
  <q-page class="dashboard-page">
    <div class="page-header">
      <div class="header-content">
        <div>
          <h1 class="page-title">Dashboard</h1>
          <p class="page-subtitle">Welcome back! Here's what's happening today.</p>
        </div>
        <div class="header-actions">
          <q-btn outline class="export-btn" icon="download" label="Export" />
          <q-btn unelevated class="primary-btn" icon="add" label="New Project" />
        </div>
      </div>
    </div>

    <div class="stats-row">
      <div class="stat-card" v-for="(stat, i) in stats" :key="i">
        <div class="stat-header">
          <div class="stat-icon" :style="{ background: stat.iconBg }">
            <q-icon :name="stat.icon" :style="{ color: stat.iconColor }" />
          </div>
          <div class="stat-trend" :class="stat.trend">
            <q-icon :name="stat.trend === 'up' ? 'trending_up' : 'trending_down'" />
            {{ stat.change }}
          </div>
        </div>
        <div class="stat-value">{{ stat.value }}</div>
        <div class="stat-label">{{ stat.label }}</div>
        <div class="stat-sparkline">
          <svg viewBox="0 0 100 30" preserveAspectRatio="none">
            <path :d="stat.sparkline" fill="none" :stroke="stat.iconColor" stroke-width="2" />
          </svg>
        </div>
      </div>
    </div>

    <div class="charts-section">
      <div class="chart-card main-chart">
        <div class="card-header">
          <div>
            <h3 class="card-title">Revenue Overview</h3>
            <p class="card-subtitle">Monthly revenue for the last 12 months</p>
          </div>
          <q-btn-toggle
            v-model="chartPeriod"
            toggle-color="primary"
            :options="[
              { label: 'Week', value: 'week' },
              { label: 'Month', value: 'month' },
              { label: 'Year', value: 'year' }
            ]"
          />
        </div>
        <div class="chart-area">
          <div class="chart-bars-container">
            <div class="chart-bars">
              <div
                v-for="(bar, i) in chartData"
                :key="i"
                class="bar-wrapper"
              >
                <div class="bar-value" v-if="bar.active">${{ bar.value }}k</div>
                <div
                  class="bar"
                  :style="{ height: bar.height + '%' }"
                  :class="{ active: bar.active }"
                  @mouseenter="setActiveBar(i)"
                ></div>
                <span class="bar-label">{{ bar.label }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="chart-card side-chart">
        <div class="card-header">
          <h3 class="card-title">Sales by Category</h3>
        </div>
        <div class="donut-chart">
          <svg viewBox="0 0 200 200">
            <circle cx="100" cy="100" r="70" fill="none" stroke="var(--bg-hover)" stroke-width="20" />
            <circle
              v-for="(segment, i) in donutData"
              :key="i"
              cx="100" cy="100" r="70"
              fill="none"
              :stroke="segment.color"
              stroke-width="20"
              :stroke-dasharray="segment.dash"
              stroke-dashoffset="220"
              :style="{ transform: `rotate(${segment.offset}deg)`, transformOrigin: 'center' }"
            />
          </svg>
          <div class="donut-center">
            <span class="donut-value">$89k</span>
            <span class="donut-label">Total</span>
          </div>
        </div>
        <div class="legend">
          <div v-for="item in legendData" :key="item.label" class="legend-item">
            <div class="legend-color" :style="{ background: item.color }"></div>
            <span class="legend-label">{{ item.label }}</span>
            <span class="legend-value">{{ item.value }}%</span>
          </div>
        </div>
      </div>
    </div>

    <div class="bottom-section">
      <div class="table-card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Recent Transactions</h3>
            <p class="card-subtitle">Latest orders and payments</p>
          </div>
          <q-btn flat color="primary" label="View All" />
        </div>
        <q-table
          :rows="transactions"
          :columns="columns"
          row-key="id"
          flat
          hide-pagination
          :rows-per-page-options="[5]"
        >
          <template v-slot:body-cell-customer="props">
            <q-td :props="props">
              <div class="customer-cell">
                <q-avatar size="32px" :style="{ background: props.row.color }" text-color="white" font-size="12px">
                  {{ props.row.customer.charAt(0) }}
                </q-avatar>
                <span>{{ props.row.customer }}</span>
              </div>
            </q-td>
          </template>
          <template v-slot:body-cell-status="props">
            <q-td :props="props">
              <q-chip
                dense
                :color="getStatusColor(props.row.status)"
                text-color="white"
                class="status-chip"
              >
                {{ props.row.status }}
              </q-chip>
            </q-td>
          </template>
          <template v-slot:body-cell-amount="props">
            <q-td :props="props">
              <span class="amount">${{ props.row.amount }}</span>
            </q-td>
          </template>
        </q-table>
      </div>

      <div class="activity-card">
        <div class="card-header">
          <h3 class="card-title">Activity Feed</h3>
          <q-btn flat round dense icon="more_vert" />
        </div>
        <div class="activity-list">
          <div v-for="(activity, i) in activities" :key="i" class="activity-item">
            <div class="activity-avatar" :style="{ background: activity.color }">
              <q-icon :name="activity.icon" size="16px" color="white" />
            </div>
            <div class="activity-content">
              <p class="activity-text">{{ activity.text }}</p>
              <span class="activity-time">{{ activity.time }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { ref } from 'vue'

const chartPeriod = ref('month')

const stats = [
  {
    icon: 'payments',
    iconBg: 'rgba(99, 102, 241, 0.15)',
    iconColor: '#6366f1',
    value: '$45,231',
    label: 'Total Revenue',
    change: '+12.5%',
    trend: 'up',
    sparkline: 'M0 25 L15 20 L30 22 L45 15 L60 18 L75 10 L90 8 L100 5'
  },
  {
    icon: 'shopping_cart',
    iconBg: 'rgba(34, 197, 94, 0.15)',
    iconColor: '#22c55e',
    value: '2,354',
    label: 'Total Orders',
    change: '+8.2%',
    trend: 'up',
    sparkline: 'M0 20 L15 18 L30 22 L45 12 L60 15 L75 8 L90 5 L100 3'
  },
  {
    icon: 'people',
    iconBg: 'rgba(239, 68, 68, 0.15)',
    iconColor: '#ef4444',
    value: '12,543',
    label: 'Active Users',
    change: '-3.1%',
    trend: 'down',
    sparkline: 'M0 10 L15 12 L30 15 L45 14 L60 18 L75 20 L90 22 L100 25'
  },
  {
    icon: 'inventory_2',
    iconBg: 'rgba(245, 158, 11, 0.15)',
    iconColor: '#f59e0b',
    value: '1,234',
    label: 'Products',
    change: '+5.4%',
    trend: 'up',
    sparkline: 'M0 22 L15 18 L30 20 L45 15 L60 12 L75 10 L90 8 L100 5'
  }
]

const chartData = ref([
  { label: 'Jan', value: 12, height: 40, active: false },
  { label: 'Feb', value: 19, height: 63, active: false },
  { label: 'Mar', value: 15, height: 50, active: false },
  { label: 'Apr', value: 28, height: 93, active: false },
  { label: 'May', value: 18, height: 60, active: false },
  { label: 'Jun', value: 23, height: 77, active: false },
  { label: 'Jul', value: 34, height: 100, active: false },
  { label: 'Aug', value: 25, height: 83, active: false },
  { label: 'Sep', value: 30, height: 90, active: false },
  { label: 'Oct', value: 20, height: 67, active: false },
  { label: 'Nov', value: 27, height: 90, active: false },
  { label: 'Dec', value: 35, height: 100, active: false }
])

const setActiveBar = (index) => {
  chartData.value.forEach((bar, i) => {
    bar.active = i === index
  })
}

const donutData = [
  { color: '#6366f1', dash: '110 330', offset: 0 },
  { color: '#22c55e', dash: '80 330', offset: 70 },
  { color: '#f59e0b', dash: '60 330', offset: 120 },
  { color: '#ef4444', dash: '50 330', offset: 150 }
]

const legendData = [
  { label: 'Electronics', value: 35, color: '#6366f1' },
  { label: 'Clothing', value: 25, color: '#22c55e' },
  { label: 'Food', value: 20, color: '#f59e0b' },
  { label: 'Others', value: 20, color: '#ef4444' }
]

const columns = [
  { name: 'customer', label: 'Customer', field: 'customer', align: 'left', sortable: true },
  { name: 'order', label: 'Order ID', field: 'order', align: 'left' },
  { name: 'date', label: 'Date', field: 'date', align: 'left' },
  { name: 'amount', label: 'Amount', field: 'amount', align: 'left' },
  { name: 'status', label: 'Status', field: 'status', align: 'center' }
]

const transactions = [
  { id: 1, customer: 'Sarah Wilson', order: '#ORD-001', date: 'Dec 15, 2024', amount: '299.00', status: 'Completed', color: '#6366f1' },
  { id: 2, customer: 'Michael Chen', order: '#ORD-002', date: 'Dec 15, 2024', amount: '149.00', status: 'Pending', color: '#f59e0b' },
  { id: 3, customer: 'Emma Davis', order: '#ORD-003', date: 'Dec 14, 2024', amount: '549.00', status: 'Completed', color: '#22c55e' },
  { id: 4, customer: 'James Brown', order: '#ORD-004', date: 'Dec 14, 2024', amount: '89.00', status: 'Cancelled', color: '#ef4444' },
  { id: 5, customer: 'Lisa Anderson', order: '#ORD-005', date: 'Dec 13, 2024', amount: '199.00', status: 'Completed', color: '#8b5cf6' }
]

const activities = [
  { icon: 'person_add', text: 'New user registered: John Smith', time: '2 minutes ago', color: '#6366f1' },
  { icon: 'shopping_bag', text: 'Order #ORD-789 completed', time: '15 minutes ago', color: '#22c55e' },
  { icon: 'payment', text: 'Payment received: $1,250.00', time: '1 hour ago', color: '#f59e0b' },
  { icon: 'comment', text: 'New comment on Project Alpha', time: '2 hours ago', color: '#ef4444' },
  { icon: 'assessment', text: 'Monthly report generated', time: '3 hours ago', color: '#6366f1' }
]

const getStatusColor = (status) => {
  const colors = { Completed: 'green', Pending: 'warning', Cancelled: 'negative' }
  return colors[status] || 'grey'
}
</script>

<style scoped>
.dashboard-page {
  padding: 24px;
  background: var(--bg-main);
  min-height: 100%;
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
  font-size: 14px;
}

.header-actions {
  display: flex;
  gap: 12px;
}

.export-btn {
  color: var(--text-secondary);
  border-color: var(--border);
}

.primary-btn {
  background: var(--accent);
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

.stat-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 16px;
}

.stat-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
}

.stat-trend {
  padding: 4px 8px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 4px;
}

.stat-trend.up {
  background: rgba(34, 197, 94, 0.15);
  color: #22c55e;
}

.stat-trend.down {
  background: rgba(239, 68, 68, 0.15);
  color: #ef4444;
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
}

.stat-sparkline {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 40px;
  opacity: 0.3;
}

.stat-sparkline svg {
  width: 100%;
  height: 100%;
}

.charts-section {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 24px;
  margin-bottom: 24px;
}

.chart-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 24px;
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
  height: 280px;
}

.chart-bars-container {
  height: 100%;
  display: flex;
  align-items: flex-end;
}

.chart-bars {
  display: flex;
  align-items: flex-end;
  gap: 12px;
  width: 100%;
  height: 250px;
  padding-bottom: 30px;
  border-bottom: 1px solid var(--border);
  position: relative;
}

.bar-wrapper {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  height: 100%;
  position: relative;
}

.bar {
  width: 100%;
  background: linear-gradient(180deg, #6366f1 0%, #818cf8 100%);
  border-radius: 8px 8px 0 0;
  cursor: pointer;
  transition: all 0.3s;
  margin-top: auto;
}

.bar:hover, .bar.active {
  background: linear-gradient(180deg, #818cf8 0%, #a5b4fc 100%);
  box-shadow: 0 0 20px rgba(99, 102, 241, 0.4);
}

.bar-value {
  position: absolute;
  top: -25px;
  font-size: 11px;
  color: var(--accent);
  font-weight: 600;
}

.bar-label {
  position: absolute;
  bottom: -25px;
  font-size: 11px;
  color: var(--text-secondary);
}

.donut-chart {
  position: relative;
  width: 180px;
  height: 180px;
  margin: 0 auto 24px;
}

.donut-chart svg {
  transform: rotate(-90deg);
}

.donut-center {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  text-align: center;
}

.donut-value {
  display: block;
  font-size: 24px;
  font-weight: 700;
  color: var(--text-primary);
}

.donut-label {
  font-size: 12px;
  color: var(--text-secondary);
}

.legend {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.legend-item {
  display: flex;
  align-items: center;
  gap: 8px;
}

.legend-color {
  width: 12px;
  height: 12px;
  border-radius: 4px;
}

.legend-label {
  flex: 1;
  font-size: 13px;
  color: var(--text-secondary);
}

.legend-value {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-primary);
}

.bottom-section {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 24px;
}

.table-card, .activity-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
}

.customer-cell {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--text-primary);
}

.amount {
  font-weight: 600;
  color: var(--text-primary);
}

.activity-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.activity-item {
  display: flex;
  gap: 12px;
}

.activity-avatar {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.activity-content {
  flex: 1;
}

.activity-text {
  color: var(--text-primary);
  font-size: 13px;
  margin: 0 0 4px;
}

.activity-time {
  color: var(--text-secondary);
  font-size: 11px;
}

@media (max-width: 1200px) {
  .stats-row {
    grid-template-columns: repeat(2, 1fr);
  }
  .charts-section, .bottom-section {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .stats-row {
    grid-template-columns: 1fr;
  }
  .header-content {
    flex-direction: column;
    gap: 16px;
  }
}
</style>
