<template>
  <div class="login-container">
    <div class="login-left">
      <div class="brand">
        <div class="logo">
          <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" />
        </div>
        <h1>AMH Contrôle</h1>
      </div>
      <div class="features">
        <div class="feature-item" v-for="(feature, i) in features" :key="i">
          <div class="feature-icon">
            <q-icon :name="feature.icon" />
          </div>
          <div>
            <h3>{{ feature.title }}</h3>
            <p>{{ feature.desc }}</p>
          </div>
        </div>
      </div>
      <!-- <div class="test-credentials">
        <div class="cred-badge">
          <q-icon name="info" size="14px" />
          <span>AMH: admin&#64;amh.ma / password</span>
        </div>
      </div> -->
    </div>

    <div class="login-right">
      <div class="login-card">
        <div class="card-header">
          <div class="card-header-logo">
            <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" width="200" height="56" />
          </div>
          <h2>Connexion AMH</h2>
          <p>Accédez à la plateforme de contrôle technique</p>
        </div>

        <q-form @submit.prevent="handleLogin" class="login-form">
          <div class="input-group" :class="{ 'focused': emailFocused, 'error': emailError }">
            <label for="email">Email</label>
            <div class="input-wrapper">
              <q-icon name="mail" class="input-icon" />
              <input
                id="email"
                v-model="email"
                type="email"
                placeholder="Saisir votre email"
                @focus="emailFocused = true"
                @blur="emailFocused = false; validateEmail()"
                @input="emailError = ''"
              />
            </div>
            <span class="error-text" v-if="emailError">{{ emailError }}</span>
          </div>

          <div class="input-group" :class="{ 'focused': passFocused, 'error': passError }">
            <label for="password">Mot de passe</label>
            <div class="input-wrapper">
              <q-icon name="lock" class="input-icon" />
              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                placeholder="Saisir votre mot de passe"
                @focus="passFocused = true"
                @blur="passFocused = false; validatePassword()"
                @input="passError = ''"
              />
              <button type="button" class="toggle-pass" @click="showPassword = !showPassword">
                <q-icon :name="showPassword ? 'visibility_off' : 'visibility'" />
              </button>
            </div>
            <span class="error-text" v-if="passError">{{ passError }}</span>
          </div>

          <div class="form-options">
            <label class="remember-me">
              <input type="checkbox" v-model="rememberMe" />
              <span class="checkmark"></span>
              Rester connecté
            </label>
          </div>

          <button type="submit" class="login-btn" :class="{ 'loading': loading }" :disabled="loading">
            <span v-if="!loading">Se connecter</span>
            <div v-else class="spinner"></div>
          </button>
        </q-form>

        <div class="login-version">v{{ pkg.version }}</div>
      </div>
    </div>

    <transition name="fade">
      <div class="notification" v-if="notification.show" :class="notification.type">
        <q-icon :name="notification.type === 'success' ? 'check_circle' : 'error'" />
        <span>{{ notification.message }}</span>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../utils/centreAssets'
import http from '../api/http'
import pkg from '../../package.json'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const rememberMe = ref(false)
const loading = ref(false)
const emailFocused = ref(false)
const passFocused = ref(false)
const emailError = ref('')
const passError = ref('')

const notification = reactive({
  show: false,
  type: '',
  message: ''
})

const demandeTypes = ref([])

const demandeCycleLabel = computed(() => {
  const list = demandeTypes.value
  if (!list.length) return 'Suivi clair du cycle installation, VAI et VP'

  const pieces = []
  const installation = list.find((t) => t.code === 'installation')
  const vai = list.find((t) => t.code === 'vai')
  const vp = list.find((t) => t.code === 'vp')

  if (installation && vai) {
    pieces.push('Installation + Vérification après installation (VAI)')
  } else if (installation || vai) {
    const t = installation || vai
    pieces.push(`${t.libelle || t.code} (${String(t.code).toUpperCase()})`)
  }
  if (vp) {
    pieces.push('Vérification périodique (VP)')
  }
  for (const t of list) {
    if (!['installation', 'vai', 'vp'].includes(t.code)) {
      pieces.push(`${t.libelle || t.code} (${String(t.code).toUpperCase()})`)
    }
  }

  return `Suivi clair du cycle ${pieces.join(' et ')}`
})

const features = computed(() => [
  {
    icon: 'assignment_turned_in',
    title: 'Gestion des demandes',
    desc: demandeCycleLabel.value,
  },
  { icon: 'verified_user', title: 'Conformité sécurisée', desc: 'Validation RTC et traçabilité complète des actions' },
  { icon: 'speed', title: 'Performance terrain', desc: 'Saisie rapide des contrôles et génération des documents' },
])

onMounted(async () => {
  try {
    const { data } = await http.get('/public/demande-types')
    demandeTypes.value = Array.isArray(data) ? data : data?.data ?? []
  } catch (e) {
    // En cas d'échec (offline, backend indisponible), on conserve la description statique par défaut.
  }
})

const showNotification = (type, message) => {
  notification.show = true
  notification.type = type
  notification.message = message
  setTimeout(() => {
    notification.show = false
  }, 3000)
}

const validateEmail = () => {
  if (!email.value) {
    emailError.value = 'Email obligatoire'
    return false
  }
  if (!/.+@.+\..+/.test(email.value)) {
    emailError.value = 'Veuillez saisir un email valide'
    return false
  }
  return true
}

const validatePassword = () => {
  if (!password.value) {
    passError.value = 'Mot de passe obligatoire'
    return false
  }
  return true
}

const handleLogin = async () => {
  emailError.value = ''
  passError.value = ''

  const isEmailValid = validateEmail()
  const isPassValid = validatePassword()

  if (!isEmailValid || !isPassValid) return

  loading.value = true

  try {
    const data = await authStore.login(email.value, password.value)
    showNotification('success', 'Connexion réussie.')
    const redirect = String(route.query.redirect || '').trim()
    if (redirect) {
      await router.push(redirect)
      return
    }
    if (String(data?.user?.role) === 'signature_client') {
      await router.push('/espace-signature')
    } else {
      await router.push('/tableau-de-bord')
    }
  } catch (e) {
    const msg =
      e?.response?.data?.message ||
      e?.response?.data?.errors?.email?.[0] ||
      e?.message ||
      'Identifiants invalides ou serveur indisponible.'
    showNotification('error', msg)
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.login-container {
  display: flex;
  height: 100vh;
  background: #0f172a;
  overflow: hidden;
}

.login-left {
  flex: 1;
  background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
  padding: 60px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  position: relative;
  overflow: hidden;
}

.login-left::before {
  content: '';
  position: absolute;
  width: 500px;
  height: 500px;
  background: rgba(255, 255, 255, 0.05);
  border-radius: 50%;
  top: -100px;
  right: -100px;
}

.login-left::after {
  content: '';
  position: absolute;
  width: 300px;
  height: 300px;
  background: rgba(255, 255, 255, 0.03);
  border-radius: 50%;
  bottom: -50px;
  left: -50px;
}

.brand {
  display: flex;
  align-items: center;
  gap: 15px;
  margin-bottom: 60px;
  position: relative;
  z-index: 1;
}

.logo img {
  width: auto;
  max-width: min(280px, 85vw);
  height: auto;
  max-height: 100px;
  object-fit: contain;
  display: block;
}

.brand h1 {
  color: white;
  font-size: 28px;
  font-weight: 700;
  margin: 0;
  letter-spacing: -0.5px;
}

.features {
  position: relative;
  z-index: 1;
}

.feature-item {
  display: flex;
  align-items: flex-start;
  gap: 20px;
  margin-bottom: 35px;
  color: white;
}

.feature-icon {
  width: 50px;
  height: 50px;
  background: rgba(255, 255, 255, 0.15);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  backdrop-filter: blur(10px);
}

.feature-item h3 {
  margin: 0 0 5px;
  font-size: 18px;
  font-weight: 600;
}

.feature-item p {
  margin: 0;
  font-size: 14px;
  opacity: 0.8;
}

.test-credentials {
  margin-top: auto;
  position: relative;
  z-index: 1;
}

.cred-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 255, 255, 0.15);
  padding: 12px 20px;
  border-radius: 50px;
  color: white;
  font-size: 13px;
  backdrop-filter: blur(10px);
}

.login-right {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px;
  background: #0f172a;
}

.login-card {
  width: 100%;
  max-width: 420px;
  animation: slideUp 0.6s ease-out;
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.card-header {
  margin-bottom: 40px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.card-header-logo {
  display: flex;
  justify-content: center;
  align-items: center;
  margin-bottom: 22px;
}

.card-header-logo img {
  width: auto;
  height: auto;
  max-height: 56px;
  max-width: min(240px, 85vw);
  object-fit: contain;
  display: block;
}

.card-header h2 {
  color: #e2e8f0;
  font-size: 32px;
  font-weight: 700;
  margin: 0 0 10px;
  letter-spacing: -0.5px;
}

.card-header p {
  color: #94a3b8;
  font-size: 15px;
  margin: 0;
  max-width: 320px;
}

.login-form {
  display: flex;
  flex-direction: column;
  gap: 25px;
}

.input-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.input-group label {
  color: #cbd5e1;
  font-size: 14px;
  font-weight: 500;
}

.input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.input-icon {
  position: absolute;
  left: 16px;
  color: #64748b;
  font-size: 20px;
  transition: color 0.3s;
}

.input-group.focused .input-icon {
  color: #f97316;
}

.input-wrapper input {
  width: 100%;
  background: #1e293b;
  border: 2px solid #334155;
  border-radius: 12px;
  padding: 16px 50px;
  color: #e2e8f0;
  font-size: 15px;
  transition: all 0.3s;
  outline: none;
}

.input-wrapper input::placeholder {
  color: #64748b;
}

.input-group.focused .input-wrapper input {
  border-color: #f97316;
  box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.15);
}

.input-group.error .input-wrapper input {
  border-color: #ef4444;
}

.toggle-pass {
  position: absolute;
  right: 16px;
  background: none;
  border: none;
  color: #64748b;
  cursor: pointer;
  padding: 5px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.toggle-pass:hover {
  color: #94a3b8;
}

.error-text {
  color: #ef4444;
  font-size: 12px;
}

.form-options {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.remember-me {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #94a3b8;
  font-size: 14px;
  cursor: pointer;
}

.remember-me input {
  display: none;
}

.checkmark {
  width: 20px;
  height: 20px;
  border: 2px solid #475569;
  border-radius: 6px;
  position: relative;
  transition: all 0.3s;
}

.remember-me input:checked + .checkmark {
  background: #f97316;
  border-color: #f97316;
}

.remember-me input:checked + .checkmark::after {
  content: '✓';
  position: absolute;
  color: white;
  font-size: 12px;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
}

.login-btn {
  background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
  color: white;
  border: none;
  border-radius: 12px;
  padding: 16px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 56px;
}

.login-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 10px 30px rgba(249, 115, 22, 0.35);
}

.login-btn:active:not(:disabled) {
  transform: translateY(0);
}

.login-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.login-version {
  margin-top: 24px;
  text-align: center;
  color: #64748b;
  font-size: 13px;
}

.spinner {
  width: 24px;
  height: 24px;
  border: 3px solid rgba(255, 255, 255, 0.3);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.notification {
  position: fixed;
  top: 30px;
  right: 30px;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px 24px;
  border-radius: 12px;
  color: white;
  font-weight: 500;
  z-index: 1000;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
}

.notification.success {
  background: linear-gradient(135deg, #22c55e 0%, #10b981 100%);
}

.notification.error {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
}

.fade-enter-active,
.fade-leave-active {
  transition: all 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
  transform: translateX(30px);
}

@media (max-width: 1024px) {
  .login-left {
    display: none;
  }
  
  .login-right {
    flex: none;
    width: 100%;
  }
}
</style>
