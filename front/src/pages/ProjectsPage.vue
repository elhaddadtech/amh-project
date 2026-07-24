<template>
  <q-page class="projects-page">
    <div class="page-header">
      <div class="header-content">
        <div>
          <h1 class="page-title">Projects</h1>
          <p class="page-subtitle">Manage and track all your projects</p>
        </div>
        <q-btn color="primary" icon="add" label="New Project" />
      </div>
    </div>

    <div class="projects-grid">
      <q-card v-for="project in projects" :key="project.id" class="project-card" bordered flat>
        <div class="card-accent" :style="{ background: project.color }"></div>
        <q-card-section>
          <div class="project-header">
            <div class="project-icon" :style="{ background: project.color + '20' }">
              <q-icon :name="project.icon" :style="{ color: project.color }" size="24px" />
            </div>
            <q-chip
              dense
              :color="getStatusColor(project.status)"
              text-color="white"
              size="sm"
            >
              {{ project.status }}
            </q-chip>
          </div>
          
          <h3 class="project-name">{{ project.name }}</h3>
          <p class="project-desc">{{ project.description }}</p>
          
          <div class="progress-section">
            <div class="progress-header">
              <span>Progress</span>
              <span class="progress-value">{{ project.progress }}%</span>
            </div>
            <q-linear-progress
              :value="project.progress / 100"
              :color="project.progress === 100 ? 'green' : 'primary'"
              track-color="grey-9"
              rounded
              size="8px"
              class="progress-bar"
            />
          </div>
          
          <div class="project-meta">
            <div class="meta-item">
              <q-icon name="people" size="16px" />
              <span>{{ project.members }} members</span>
            </div>
            <div class="meta-item">
              <q-icon name="calendar_today" size="16px" />
              <span>{{ project.dueDate }}</span>
            </div>
          </div>

          <div class="team-avatars">
            <q-avatar
              v-for="(member, i) in project.team"
              :key="i"
              size="28px"
              :style="{ background: project.colors[i], marginLeft: i > 0 ? '-8px' : '0', zIndex: 5 - i }"
              text-color="white"
              class="team-avatar"
            >
              {{ member }}
            </q-avatar>
            <q-avatar size="28px" color="grey-8" text-color="white" class="add-member">
              <q-icon name="add" size="14px" />
            </q-avatar>
          </div>
        </q-card-section>
        
        <q-separator dark />
        
        <q-card-actions align="between">
          <q-btn flat dense icon="visibility" label="View" color="grey-6" />
          <q-btn flat dense icon="edit" label="Edit" color="grey-6" />
          <q-btn flat dense icon="more_vert" color="grey-6">
            <q-menu>
              <q-list dark>
                <q-item clickable v-close-popup>
                  <q-item-section avatar><q-icon name="file_copy" /></q-item-section>
                  <q-item-section>Duplicate</q-item-section>
                </q-item>
                <q-item clickable v-close-popup>
                  <q-item-section avatar><q-icon name="archive" /></q-item-section>
                  <q-item-section>Archive</q-item-section>
                </q-item>
                <q-item clickable v-close-popup>
                  <q-item-section avatar><q-icon name="delete" color="negative" /></q-item-section>
                  <q-item-section class="text-negative">Delete</q-item-section>
                </q-item>
              </q-list>
            </q-menu>
          </q-btn>
        </q-card-actions>
      </q-card>
    </div>

    <div class="summary-section">
      <div class="summary-card">
        <div class="summary-icon" style="background: rgba(102, 126, 234, 0.15);">
          <q-icon name="folder_open" color="primary" size="28px" />
        </div>
        <div class="summary-content">
          <span class="summary-value">12</span>
          <span class="summary-label">Total Projects</span>
        </div>
      </div>
      <div class="summary-card">
        <div class="summary-icon" style="background: rgba(46, 213, 115, 0.15);">
          <q-icon name="check_circle" color="green" size="28px" />
        </div>
        <div class="summary-content">
          <span class="summary-value">5</span>
          <span class="summary-label">Completed</span>
        </div>
      </div>
      <div class="summary-card">
        <div class="summary-icon" style="background: rgba(255, 193, 7, 0.15);">
          <q-icon name="pending" color="warning" size="28px" />
        </div>
        <div class="summary-content">
          <span class="summary-value">6</span>
          <span class="summary-label">In Progress</span>
        </div>
      </div>
      <div class="summary-card">
        <div class="summary-icon" style="background: rgba(255, 107, 129, 0.15);">
          <q-icon name="hourglass_empty" color="negative" size="28px" />
        </div>
        <div class="summary-content">
          <span class="summary-value">1</span>
          <span class="summary-label">Overdue</span>
        </div>
      </div>
    </div>
  </q-page>
</template>

<script setup>
const projects = [
  {
    id: 1,
    name: 'Website Redesign',
    description: 'Complete overhaul of company website with new branding',
    progress: 75,
    status: 'In Progress',
    members: 5,
    dueDate: 'Dec 15, 2024',
    icon: 'web',
    color: '#667eea',
    team: ['JD', 'MS', 'ED'],
    colors: ['#667eea', '#764ba2', '#2ed573']
  },
  {
    id: 2,
    name: 'Mobile App Development',
    description: 'iOS and Android app for customers',
    progress: 45,
    status: 'In Progress',
    members: 8,
    dueDate: 'Jan 30, 2025',
    icon: 'smartphone',
    color: '#2ed573',
    team: ['JC', 'LA', 'JB', 'KW'],
    colors: ['#2ed573', '#26a69a', '#667eea', '#764ba2']
  },
  {
    id: 3,
    name: 'Backend API',
    description: 'RESTful API for mobile app integration',
    progress: 100,
    status: 'Completed',
    members: 3,
    dueDate: 'Nov 30, 2024',
    icon: 'code',
    color: '#ffc107',
    team: ['DM', 'SW'],
    colors: ['#ffc107', '#ff9800']
  },
  {
    id: 4,
    name: 'Marketing Campaign',
    description: 'Q4 digital marketing campaign',
    progress: 30,
    status: 'Planning',
    members: 4,
    dueDate: 'Feb 28, 2025',
    icon: 'campaign',
    color: '#ff6b81',
    team: ['MA', 'PC', 'RL'],
    colors: ['#ff6b81', '#ee5a24', '#a29bfe']
  },
  {
    id: 5,
    name: 'Cloud Migration',
    description: 'Migrate infrastructure to AWS',
    progress: 60,
    status: 'In Progress',
    members: 6,
    dueDate: 'Mar 15, 2025',
    icon: 'cloud',
    color: '#70a1ff',
    team: ['TH', 'SK', 'BN'],
    colors: ['#70a1ff', '#1e90ff', '#a29bfe']
  },
  {
    id: 6,
    name: 'Security Audit',
    description: 'Complete security review and compliance check',
    progress: 0,
    status: 'Planning',
    members: 2,
    dueDate: 'Apr 1, 2025',
    icon: 'security',
    color: '#a29bfe',
    team: ['SG'],
    colors: ['#a29bfe']
  }
]

const getStatusColor = (status) => {
  const colors = { Completed: 'green', 'In Progress': 'blue', Planning: 'orange', Overdue: 'red' }
  return colors[status] || 'grey'
}
</script>

<style scoped>
.projects-page {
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

.projects-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
  gap: 24px;
  margin-bottom: 32px;
}

.project-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
  transition: all 0.3s;
}

.project-card:hover {
  transform: translateY(-4px);
  border-color: var(--accent);
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
}

.card-accent {
  height: 4px;
}

.project-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 16px;
}

.project-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.project-name {
  font-size: 18px;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0 0 8px;
}

.project-desc {
  color: var(--text-secondary);
  font-size: 13px;
  margin: 0 0 20px;
  line-height: 1.5;
}

.progress-section {
  margin-bottom: 16px;
}

.progress-header {
  display: flex;
  justify-content: space-between;
  margin-bottom: 8px;
  font-size: 12px;
  color: var(--text-secondary);
}

.progress-value {
  color: var(--accent);
  font-weight: 600;
}

.progress-bar {
  height: 6px;
}

.project-meta {
  display: flex;
  gap: 20px;
  margin-bottom: 20px;
}

.meta-item {
  display: flex;
  align-items: center;
  gap: 6px;
  color: var(--text-secondary);
  font-size: 12px;
}

.team-avatars {
  display: flex;
  align-items: center;
}

.team-avatar {
  border: 2px solid var(--bg-secondary);
}

.add-member {
  margin-left: -8px;
  border: 2px solid var(--bg-secondary);
  cursor: pointer;
  transition: all 0.2s;
}

.add-member:hover {
  background: var(--bg-hover) !important;
}

.summary-section {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
}

.summary-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
  display: flex;
  align-items: center;
  gap: 16px;
}

.summary-icon {
  width: 56px;
  height: 56px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.summary-content {
  display: flex;
  flex-direction: column;
}

.summary-value {
  font-size: 28px;
  font-weight: 700;
  color: var(--text-primary);
}

.summary-label {
  font-size: 13px;
  color: var(--text-secondary);
}

@media (max-width: 1200px) {
  .summary-section {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .projects-grid {
    grid-template-columns: 1fr;
  }
  .summary-section {
    grid-template-columns: 1fr;
  }
}
</style>
