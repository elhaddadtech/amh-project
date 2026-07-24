<template>
  <q-page class="users-page">
    <div class="page-header">
      <div class="header-content">
        <div>
          <h1 class="page-title">Users</h1>
          <p class="page-subtitle">Manage your team members and permissions</p>
        </div>
        <q-btn color="primary" icon="person_add" label="Add User" @click="showAddDialog = true" />
      </div>
    </div>

    <div class="filters-row">
      <q-input v-model="search" placeholder="Search users..." dense outlined dark class="search-input">
        <template v-slot:prepend>
          <q-icon name="search" />
        </template>
      </q-input>
      <q-btn-toggle
        v-model="filterRole"
        toggle-color="primary"
        color="grey-9"
        text-color="grey-5"
        :options="[
          { label: 'All', value: 'all' },
          { label: 'Admin', value: 'admin' },
          { label: 'Editor', value: 'editor' },
          { label: 'Viewer', value: 'viewer' }
        ]"
      />
    </div>

    <div class="users-grid">
      <q-card v-for="user in filteredUsers" :key="user.id" class="user-card" bordered flat>
        <div class="card-glow" :style="{ background: user.gradient }"></div>
        <q-card-section class="user-header">
          <q-avatar size="72px" :style="{ background: user.gradient }" text-color="white" class="user-avatar">
            {{ user.name.charAt(0) }}
          </q-avatar>
          <q-btn flat round dense icon="more_vert" class="user-menu">
            <q-menu>
              <q-list dark>
                <q-item clickable v-close-popup @click="editUser(user)">
                  <q-item-section avatar><q-icon name="edit" /></q-item-section>
                  <q-item-section>Edit</q-item-section>
                </q-item>
                <q-item clickable v-close-popup>
                  <q-item-section avatar><q-icon name="block" color="warning" /></q-item-section>
                  <q-item-section>Suspend</q-item-section>
                </q-item>
                <q-item clickable v-close-popup>
                  <q-item-section avatar><q-icon name="delete" color="negative" /></q-item-section>
                  <q-item-section>Delete</q-item-section>
                </q-item>
              </q-list>
            </q-menu>
          </q-btn>
        </q-card-section>
        
        <q-card-section class="user-info">
          <h4 class="user-name">{{ user.name }}</h4>
          <p class="user-email">{{ user.email }}</p>
          <div class="user-role">
            <q-chip
              dense
              :color="getRoleColor(user.role)"
              text-color="white"
              size="sm"
            >
              {{ user.role }}
            </q-chip>
          </div>
        </q-card-section>

        <q-card-section class="user-stats">
          <div class="stat">
            <span class="stat-value">{{ user.tasks }}</span>
            <span class="stat-label">Tasks</span>
          </div>
          <div class="stat">
            <span class="stat-value">{{ user.posts }}</span>
            <span class="stat-label">Posts</span>
          </div>
          <div class="stat">
            <span class="stat-value">{{ user.joined }}</span>
            <span class="stat-label">Joined</span>
          </div>
        </q-card-section>

        <q-card-section class="user-status">
          <div class="status-indicator" :class="user.status === 'online' ? 'online' : 'offline'">
            <div class="status-dot"></div>
            <span>{{ user.status === 'online' ? 'Online' : 'Offline' }}</span>
          </div>
        </q-card-section>
      </q-card>
    </div>

    <q-dialog v-model="showAddDialog" persistent>
      <q-card dark style="width: 400px; background: #1a1a1a; border: 1px solid #333;">
        <q-card-section class="row items-center">
          <div class="text-h6 text-white">Add New User</div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>
        <q-separator dark />
        <q-card-section>
          <q-form class="q-gutter-md">
            <q-input v-model="newUser.name" label="Full Name" dark outlined />
            <q-input v-model="newUser.email" label="Email" type="email" dark outlined />
            <q-select v-model="newUser.role" :options="['Admin', 'Editor', 'Viewer']" label="Role" dark outlined />
            <q-btn type="submit" color="primary" label="Add User" class="full-width" unelevated />
          </q-form>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, computed } from 'vue'

const search = ref('')
const filterRole = ref('all')
const showAddDialog = ref(false)
const newUser = ref({ name: '', email: '', role: 'Viewer' })

const users = [
  { id: 1, name: 'Sarah Wilson', email: 'sarah@example.com', role: 'Admin', status: 'online', tasks: 24, posts: 156, joined: '2024', gradient: 'linear-gradient(135deg, #667eea, #764ba2)' },
  { id: 2, name: 'Michael Chen', email: 'michael@example.com', role: 'Editor', status: 'online', tasks: 18, posts: 89, joined: '2024', gradient: 'linear-gradient(135deg, #2ed573, #26a69a)' },
  { id: 3, name: 'Emma Davis', email: 'emma@example.com', role: 'Viewer', status: 'offline', tasks: 8, posts: 34, joined: '2023', gradient: 'linear-gradient(135deg, #ffc107, #ff9800)' },
  { id: 4, name: 'James Brown', email: 'james@example.com', role: 'Editor', status: 'online', tasks: 31, posts: 203, joined: '2023', gradient: 'linear-gradient(135deg, #ff6b81, #ee5a24)' },
  { id: 5, name: 'Lisa Anderson', email: 'lisa@example.com', role: 'Admin', status: 'offline', tasks: 15, posts: 78, joined: '2024', gradient: 'linear-gradient(135deg, #70a1ff, #1e90ff)' },
  { id: 6, name: 'David Martinez', email: 'david@example.com', role: 'Viewer', status: 'online', tasks: 5, posts: 12, joined: '2024', gradient: 'linear-gradient(135deg, #a29bfe, #6c5ce7)' }
]

const filteredUsers = computed(() => {
  return users.filter(user => {
    const matchesSearch = user.name.toLowerCase().includes(search.value.toLowerCase()) ||
                         user.email.toLowerCase().includes(search.value.toLowerCase())
    const matchesRole = filterRole.value === 'all' || user.role.toLowerCase() === filterRole.value
    return matchesSearch && matchesRole
  })
})

const getRoleColor = (role) => {
  const colors = { Admin: 'purple', Editor: 'blue', Viewer: 'grey' }
  return colors[role]
}

const editUser = (user) => {
  console.log('Edit user:', user)
}
</script>

<style scoped>
.users-page {
  padding: 24px;
  background: var(--bg-main);
}

.page-header {
  margin-bottom: 24px;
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

.filters-row {
  display: flex;
  gap: 16px;
  margin-bottom: 24px;
}

.search-input {
  width: 300px;
}

.users-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
}

.user-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
  position: relative;
  overflow: hidden;
  transition: all 0.3s;
}

.user-card:hover {
  transform: translateY(-4px);
  border-color: var(--accent);
}

.card-glow {
  position: absolute;
  top: -50px;
  right: -50px;
  width: 150px;
  height: 150px;
  border-radius: 50%;
  opacity: 0.1;
  filter: blur(40px);
}

.user-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  position: relative;
  z-index: 1;
}

.user-avatar {
  font-size: 28px;
  font-weight: 700;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
}

.user-menu {
  color: var(--text-secondary);
}

.user-info {
  text-align: center;
  padding: 16px 0;
}

.user-name {
  font-size: 18px;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0 0 4px;
}

.user-email {
  color: var(--text-secondary);
  font-size: 13px;
  margin: 0 0 12px;
}

.user-stats {
  display: flex;
  justify-content: space-around;
  padding: 16px 0;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
}

.stat {
  text-align: center;
}

.stat-value {
  display: block;
  font-size: 18px;
  font-weight: 700;
  color: var(--text-primary);
}

.stat-label {
  font-size: 11px;
  color: var(--text-secondary);
}

.user-status {
  padding: 12px 0 0;
}

.status-indicator {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 12px;
}

.status-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.status-indicator.online .status-dot {
  background: #2ed573;
  box-shadow: 0 0 8px #2ed573;
}

.status-indicator.online span {
  color: #2ed573;
}

.status-indicator.offline .status-dot {
  background: var(--text-secondary);
}

.status-indicator.offline span {
  color: var(--text-secondary);
}
</style>
