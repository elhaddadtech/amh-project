<template>
  <q-page class="settings-page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Settings</h1>
        <p class="page-subtitle">Manage your account settings and preferences</p>
      </div>
    </div>

    <div class="settings-layout">
      <div class="settings-nav">
        <q-list dark>
          <q-item
            v-for="section in sections"
            :key="section.id"
            clickable
            v-ripple
            :active="activeSection === section.id"
            @click="activeSection = section.id"
          >
            <q-item-section avatar>
              <q-icon :name="section.icon" />
            </q-item-section>
            <q-item-section>{{ section.label }}</q-item-section>
          </q-item>
        </q-list>
      </div>

      <div class="settings-content">
        <div v-if="activeSection === 'profile'" class="settings-section">
          <div class="section-header">
            <h3 class="section-title">Profile Information</h3>
            <p class="section-desc">Update your account's profile information</p>
          </div>

          <div class="profile-header">
            <div class="avatar-wrapper">
              <q-avatar size="100px" style="background: linear-gradient(135deg, #667eea, #764ba2);" text-color="white" font-size="36px">
                AU
              </q-avatar>
              <q-btn round color="primary" icon="camera_alt" size="sm" class="avatar-btn" />
            </div>
          </div>

          <q-form class="settings-form">
            <div class="form-row">
              <q-input v-model="profile.firstName" label="First Name" outlined dark />
              <q-input v-model="profile.lastName" label="Last Name" outlined dark />
            </div>
            <q-input v-model="profile.email" label="Email Address" type="email" outlined dark>
              <template v-slot:append>
                <q-icon name="verified" color="primary" />
              </template>
            </q-input>
            <q-input v-model="profile.username" label="Username" outlined dark>
              <template v-slot:prepend>
                <span class="text-grey-6">@</span>
              </template>
            </q-input>
            <q-input v-model="profile.bio" label="Bio" type="textarea" outlined dark autogrow />
            <div class="form-actions">
              <q-btn color="primary" label="Save Changes" unelevated />
              <q-btn flat color="grey-6" label="Cancel" />
            </div>
          </q-form>
        </div>

        <div v-if="activeSection === 'security'" class="settings-section">
          <div class="section-header">
            <h3 class="section-title">Security</h3>
            <p class="section-desc">Manage your password and security settings</p>
          </div>

          <div class="security-card">
            <div class="security-item">
              <div class="security-info">
                <h4>Current Password</h4>
                <p>Enter your current password to change it</p>
              </div>
            </div>
            <q-input v-model="security.currentPassword" type="password" outlined dark label="Current Password" />
            <q-input v-model="security.newPassword" type="password" outlined dark label="New Password" />
            <q-input v-model="security.confirmPassword" type="password" outlined dark label="Confirm New Password" />
            <q-btn color="primary" label="Update Password" unelevated />
          </div>

          <div class="security-card">
            <div class="security-item">
              <div class="security-info">
                <h4>Two-Factor Authentication</h4>
                <p>Add an extra layer of security to your account</p>
              </div>
              <q-toggle v-model="security.twoFactor" color="primary" />
            </div>
            <q-btn outline color="primary" label="Enable 2FA" v-if="!security.twoFactor" />
            <q-btn outline color="negative" label="Disable 2FA" v-else />
          </div>

          <div class="security-card danger">
            <div class="security-item">
              <div class="security-info">
                <h4>Delete Account</h4>
                <p>Permanently delete your account and all data</p>
              </div>
            </div>
            <q-btn outline color="negative" label="Delete Account" />
          </div>
        </div>

        <div v-if="activeSection === 'notifications'" class="settings-section">
          <div class="section-header">
            <h3 class="section-title">Notifications</h3>
            <p class="section-desc">Configure how you receive notifications</p>
          </div>

          <div class="notification-settings">
            <div class="notification-group">
              <h4>Email Notifications</h4>
              <div class="notification-item" v-for="item in emailNotifications" :key="item.label">
                <div class="notification-info">
                  <span class="notification-label">{{ item.label }}</span>
                  <span class="notification-desc">{{ item.desc }}</span>
                </div>
                <q-toggle v-model="item.enabled" color="primary" />
              </div>
            </div>

            <div class="notification-group">
              <h4>Push Notifications</h4>
              <div class="notification-item" v-for="item in pushNotifications" :key="item.label">
                <div class="notification-info">
                  <span class="notification-label">{{ item.label }}</span>
                  <span class="notification-desc">{{ item.desc }}</span>
                </div>
                <q-toggle v-model="item.enabled" color="primary" />
              </div>
            </div>
          </div>
        </div>

        <div v-if="activeSection === 'appearance'" class="settings-section">
          <div class="section-header">
            <h3 class="section-title">Appearance</h3>
            <p class="section-desc">Customize the look and feel</p>
          </div>

          <div class="theme-selector">
            <h4>Theme</h4>
            <div class="theme-options">
              <div
                v-for="theme in themes"
                :key="theme.id"
                class="theme-option"
                :class="{ active: selectedTheme === theme.id }"
                @click="selectedTheme = theme.id"
              >
                <div class="theme-preview" :style="{ background: theme.bg }">
                  <div class="theme-sidebar" :style="{ background: theme.sidebar }"></div>
                  <div class="theme-content">
                    <div class="theme-card" :style="{ background: theme.card }"></div>
                  </div>
                </div>
                <span class="theme-label">{{ theme.name }}</span>
              </div>
            </div>
          </div>

          <div class="accent-colors">
            <h4>Accent Color</h4>
            <div class="color-options">
              <div
                v-for="color in colors"
                :key="color.value"
                class="color-option"
                :class="{ active: selectedColor === color.value }"
                :style="{ background: color.value }"
                @click="selectedColor = color.value"
              >
                <q-icon v-if="selectedColor === color.value" name="check" color="white" />
              </div>
            </div>
          </div>
        </div>

        <div v-if="activeSection === 'billing'" class="settings-section">
          <div class="section-header">
            <h3 class="section-title">Billing</h3>
            <p class="section-desc">Manage your subscription and payment methods</p>
          </div>

          <div class="plan-card">
            <div class="plan-info">
              <span class="plan-badge">Current Plan</span>
              <h3>Pro Edition</h3>
              <p>$29/month • Billed monthly</p>
            </div>
            <q-btn outline color="primary" label="Upgrade Plan" />
          </div>

          <div class="payment-methods">
            <h4>Payment Method</h4>
            <div class="payment-card">
              <div class="card-icon">
                <q-icon name="credit_card" size="24px" />
              </div>
              <div class="card-info">
                <span class="card-number">•••• •••• •••• 4242</span>
                <span class="card-expiry">Expires 12/25</span>
              </div>
              <q-btn flat round dense icon="more_vert" />
            </div>
            <q-btn outline color="grey-6" icon="add" label="Add Card" class="add-card-btn" />
          </div>

          <div class="billing-history">
            <h4>Billing History</h4>
            <div class="history-list">
              <div class="history-item" v-for="invoice in invoices" :key="invoice.date">
                <div class="invoice-info">
                  <span class="invoice-date">{{ invoice.date }}</span>
                  <span class="invoice-desc">{{ invoice.desc }}</span>
                </div>
                <span class="invoice-amount">${{ invoice.amount }}</span>
                <q-btn flat dense label="PDF" color="primary" />
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { ref } from 'vue'

const activeSection = ref('profile')

const sections = [
  { id: 'profile', label: 'Profile', icon: 'person' },
  { id: 'security', label: 'Security', icon: 'lock' },
  { id: 'notifications', label: 'Notifications', icon: 'notifications' },
  { id: 'appearance', label: 'Appearance', icon: 'palette' },
  { id: 'billing', label: 'Billing', icon: 'credit_card' }
]

const profile = ref({
  firstName: 'Admin',
  lastName: 'User',
  email: 'admin@example.com',
  username: 'adminuser',
  bio: 'System administrator with 5+ years of experience'
})

const security = ref({
  currentPassword: '',
  newPassword: '',
  confirmPassword: '',
  twoFactor: false
})

const emailNotifications = ref([
  { label: 'New Orders', desc: 'Get notified when you receive new orders', enabled: true },
  { label: 'New Messages', desc: 'Get notified when you receive new messages', enabled: true },
  { label: 'Weekly Reports', desc: 'Receive weekly performance reports', enabled: false },
  { label: 'Marketing', desc: 'Receive marketing emails and offers', enabled: false }
])

const pushNotifications = ref([
  { label: 'Order Updates', desc: 'Get push notifications for order updates', enabled: true },
  { label: 'New Comments', desc: 'Get notified when someone comments on your posts', enabled: true },
  { label: 'Reminders', desc: 'Get reminders for upcoming tasks and events', enabled: false }
])

const themes = [
  { id: 'dark', name: 'Dark', bg: '#0f0f0f', sidebar: '#1a1a1a', card: '#1a1a1a' },
  { id: 'light', name: 'Light', bg: '#f5f5f5', sidebar: '#ffffff', card: '#ffffff' }
]

const colors = [
  { value: '#667eea' },
  { value: '#2ed573' },
  { value: '#ff6b81' },
  { value: '#ffc107' },
  { value: '#70a1ff' },
  { value: '#a29bfe' }
]

const selectedTheme = ref('dark')
const selectedColor = ref('#667eea')

const invoices = [
  { date: 'Dec 1, 2024', desc: 'Pro Plan - Monthly', amount: '29.00' },
  { date: 'Nov 1, 2024', desc: 'Pro Plan - Monthly', amount: '29.00' },
  { date: 'Oct 1, 2024', desc: 'Pro Plan - Monthly', amount: '29.00' }
]
</script>

<style scoped>
.settings-page {
  padding: 24px;
  background: var(--bg-main);
}

.page-header {
  margin-bottom: 32px;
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

.settings-layout {
  display: grid;
  grid-template-columns: 240px 1fr;
  gap: 32px;
}

.settings-nav {
  background: var(--bg-secondary);
  border-radius: 16px;
  border: 1px solid var(--border);
  padding: 8px;
}

.settings-content {
  max-width: 800px;
}

.settings-section {
  background: var(--bg-secondary);
  border-radius: 16px;
  border: 1px solid var(--border);
  padding: 32px;
}

.section-header {
  margin-bottom: 32px;
  padding-bottom: 24px;
  border-bottom: 1px solid var(--border);
}

.section-title {
  font-size: 20px;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0 0 8px;
}

.section-desc {
  color: var(--text-secondary);
  margin: 0;
  font-size: 14px;
}

.profile-header {
  margin-bottom: 32px;
}

.avatar-wrapper {
  position: relative;
  display: inline-block;
}

.avatar-btn {
  position: absolute;
  bottom: 0;
  right: 0;
}

.settings-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.form-actions {
  display: flex;
  gap: 12px;
  margin-top: 12px;
}

.security-card {
  background: var(--bg-hover);
  border-radius: 12px;
  padding: 24px;
  margin-bottom: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.security-card.danger {
  border: 1px solid rgba(255, 107, 129, 0.3);
}

.security-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.security-item h4 {
  color: var(--text-primary);
  margin: 0 0 4px;
  font-size: 15px;
}

.security-item p {
  color: var(--text-secondary);
  margin: 0;
  font-size: 13px;
}

.notification-settings {
  display: flex;
  flex-direction: column;
  gap: 32px;
}

.notification-group h4 {
  color: var(--text-secondary);
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin: 0 0 16px;
}

.notification-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  background: var(--bg-hover);
  border-radius: 10px;
  margin-bottom: 8px;
}

.notification-label {
  display: block;
  color: var(--text-primary);
  font-size: 14px;
  margin-bottom: 2px;
}

.notification-desc {
  color: var(--text-secondary);
  font-size: 12px;
}

.theme-selector, .accent-colors {
  margin-bottom: 32px;
}

.theme-selector h4, .accent-colors h4 {
  color: var(--text-secondary);
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin: 0 0 16px;
}

.theme-options {
  display: flex;
  gap: 16px;
}

.theme-option {
  cursor: pointer;
  text-align: center;
}

.theme-preview {
  width: 120px;
  height: 80px;
  border-radius: 8px;
  border: 2px solid transparent;
  display: flex;
  overflow: hidden;
  margin-bottom: 8px;
  transition: all 0.2s;
}

.theme-option.active .theme-preview {
  border-color: var(--accent);
}

.theme-sidebar {
  width: 30%;
  height: 100%;
}

.theme-content {
  flex: 1;
  padding: 8px;
}

.theme-card {
  height: 100%;
  border-radius: 4px;
}

.theme-label {
  font-size: 13px;
  color: var(--text-secondary);
}

.color-options {
  display: flex;
  gap: 12px;
}

.color-option {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}

.color-option:hover {
  transform: scale(1.1);
}

.color-option.active {
  box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.2);
}

.plan-card {
  background: linear-gradient(135deg, rgba(99, 102, 241, 0.15), rgba(129, 140, 248, 0.15));
  border: 1px solid rgba(99, 102, 241, 0.3);
  border-radius: 12px;
  padding: 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
}

.plan-badge {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--accent);
  background: rgba(99, 102, 241, 0.2);
  padding: 4px 10px;
  border-radius: 4px;
}

.plan-card h3 {
  color: var(--text-primary);
  margin: 12px 0 4px;
  font-size: 24px;
}

.plan-card p {
  color: var(--text-secondary);
  margin: 0;
}

.payment-methods h4, .billing-history h4 {
  color: var(--text-secondary);
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin: 0 0 16px;
}

.payment-card {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px;
  background: var(--bg-hover);
  border-radius: 10px;
  margin-bottom: 12px;
}

.card-icon {
  width: 44px;
  height: 44px;
  background: var(--bg-hover);
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--accent);
}

.card-info {
  flex: 1;
}

.card-number {
  display: block;
  color: var(--text-primary);
  font-size: 14px;
  margin-bottom: 2px;
}

.card-expiry {
  color: var(--text-secondary);
  font-size: 12px;
}

.add-card-btn {
  width: 100%;
}

.history-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.history-item {
  display: flex;
  align-items: center;
  padding: 16px;
  background: var(--bg-hover);
  border-radius: 10px;
}

.invoice-info {
  flex: 1;
}

.invoice-date {
  display: block;
  color: var(--text-primary);
  font-size: 14px;
  margin-bottom: 2px;
}

.invoice-desc {
  color: var(--text-secondary);
  font-size: 12px;
}

.invoice-amount {
  color: var(--text-primary);
  font-weight: 600;
  margin-right: 16px;
}

@media (max-width: 768px) {
  .settings-layout {
    grid-template-columns: 1fr;
  }
  .form-row {
    grid-template-columns: 1fr;
  }
}
</style>
