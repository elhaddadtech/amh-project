<template>
  <div class="login-container">
    <!-- ================================================================= -->
    <!-- GAUCHE : Volet AMH Orange signature, sobre, motivant & informatif -->
    <!-- ================================================================= -->
    <div class="login-left">
      <!-- Cercles d'ambiance discrets et subtils -->
      <div class="ambient-circle circle-1" aria-hidden="true"></div>
      <div class="ambient-circle circle-2" aria-hidden="true"></div>

      <div class="left-content">
        <!-- Logo AMH officiel sur fond blanc propre (aucun fond orange sous le logo) -->
        <div class="brand">
          <div class="logo-box">
            <img
              :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)"
              alt="AMH Contrôle"
              class="brand-logo"
            />
          </div>
          <div class="brand-status">
            <span class="status-dot"></span>
            <span>Système Opérationnel</span>
            <span v-if="liveClock" class="clock-separator">·</span>
            <span v-if="liveClock" class="clock-display">{{ liveClock }}</span>
          </div>
        </div>

        <!-- Titre & Description motivante -->
        <div class="hero-block">
          <h1 class="hero-title">
            AMH Contrôle
            <span class="hero-subtitle-line">Technique & Métrologie</span>
          </h1>
          <p class="hero-desc">
            Plateforme professionnelle de gestion, de vérification métrologique et de conformité des chronotachygraphes pour centres agréés.
          </p>
        </div>

        <!-- Informations globales & indicateurs motivants (simples et bien ordonnés) -->
        <div class="features-list">
          <div
            v-for="(feature, idx) in features"
            :key="idx"
            class="feature-row"
            :style="{ animationDelay: `${idx * 100}ms` }"
          >
            <div class="feature-icon-box">
              <q-icon :name="feature.icon" />
            </div>
            <div class="feature-text">
              <h3>{{ feature.title }}</h3>
              <p>{{ feature.desc }}</p>
            </div>
          </div>
        </div>

        <!-- Pied de volet gauche -->
        <div class="left-footer">
          <div class="badge-pill">
            <q-icon name="verified_user" size="16px" />
            <span>Agrément National & Conformité RTC · NM ISO/CEI 17020</span>
          </div>
        </div>
      </div>
    </div>

    <!-- ================================================================= -->
    <!-- DROITE : Formulaire de connexion épuré, centré et professionnel  -->
    <!-- ================================================================= -->
    <div class="login-right" :class="{ 'has-bg': loginBgVisible }">
      <img
        v-if="loginBgVisible"
        :src="loginBackgroundUrl"
        alt=""
        aria-hidden="true"
        class="login-bg-image"
        @error="loginBgVisible = false"
      />
      <div class="login-right-inner">
      <!-- En-tête compact tablette / mobile (le volet gauche est masqué) -->
      <div class="tablet-hero">
        <div class="tablet-brand-row">
          <div class="tablet-logo-box">
            <img
              :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)"
              alt="AMH Contrôle"
              class="tablet-logo"
            />
          </div>
          <div class="tablet-status">
            <span class="status-dot"></span>
            <span>Système Opérationnel</span>
            <span v-if="liveClock" class="tablet-clock">· {{ liveClock }}</span>
          </div>
        </div>
        <h1 class="tablet-title">AMH Contrôle</h1>
        <!-- <p class="tablet-sub">Technique & Métrologie — Plateforme de gestion et de conformité</p> -->
      </div>

      <div class="login-card" :class="{ 'shake': formShake }">
        <!-- En-tête de carte avec logo officiel dans un conteneur blanc dédié -->
        <div class="card-header">
          <div class="card-header-logo">
            <div class="header-logo-box">
              <img
                :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)"
                alt="AMH Contrôle"
                class="header-logo-img"
              />
            </div>
          </div>
          <h2 class="card-title">Connexion</h2>
          <p class="card-subtitle">Saisissez vos identifiants pour accéder à votre espace</p>
        </div>

        <!-- Formulaire de connexion -->
        <q-form @submit.prevent="handleLogin" class="login-form">
          <!-- Champ Email -->
          <div class="input-group" :class="{ 'focused': emailFocused, 'error': emailError }">
            <label for="email">Adresse Email</label>
            <div class="input-wrapper">
              <q-icon name="mail_outline" class="input-icon" />
              <input
                id="email"
                v-model="email"
                type="email"
                autocomplete="email"
                placeholder="nom@amh.ma"
                @focus="emailFocused = true"
                @blur="emailFocused = false; validateEmail()"
                @input="emailError = ''"
              />
            </div>
            <span v-if="emailError" class="error-text">{{ emailError }}</span>
          </div>

          <!-- Champ Mot de passe -->
          <div class="input-group" :class="{ 'focused': passFocused, 'error': passError }">
            <label for="password">Mot de passe</label>
            <div class="input-wrapper">
              <q-icon name="lock_outline" class="input-icon" />
              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                placeholder="Votre mot de passe"
                @focus="passFocused = true"
                @blur="passFocused = false; validatePassword()"
                @keydown="onPasswordKey"
                @keyup="onPasswordKey"
                @input="passError = ''"
              />
              <button
                type="button"
                class="toggle-pass"
                :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                @click="showPassword = !showPassword"
              >
                <q-icon :name="showPassword ? 'visibility_off' : 'visibility'" />
              </button>
            </div>
            <span v-if="passError" class="error-text">{{ passError }}</span>

            <!-- Alerte Touche Majuscule (Caps Lock) -->
            <transition name="fade">
              <div v-if="capsLockActive" class="caps-lock-hint">
                <q-icon name="keyboard_capslock" size="14px" />
                <span>Touche Majuscule activée</span>
              </div>
            </transition>
          </div>

          <!-- Options : Rester connecté & Mot de passe oublié -->
          <div class="form-options">
            <label class="remember-me">
              <input type="checkbox" v-model="rememberMe" />
              <span class="checkmark"></span>
              <span>Rester connecté</span>
            </label>
            <button
              type="button"
              class="help-link"
              @click="forgotPasswordOpen = true"
            >
              Mot de passe oublié ?
            </button>
          </div>

          <!-- Bouton de connexion Orange AMH avec animation -->
          <button
            type="submit"
            class="login-btn"
            :class="{ 'loading': loading }"
            :disabled="loading"
          >
            <span v-if="!loading" class="btn-inner">
              <span>Se connecter</span>
              <q-icon name="arrow_forward" size="18px" class="btn-icon" />
            </span>
            <div v-else class="btn-spinner">
              <q-spinner-tail color="white" size="22px" />
              <span class="q-ml-sm">Connexion en cours...</span>
            </div>
          </button>
        </q-form>

        <!-- Bas de carte discret -->
        <div class="card-footer">
          <div class="version-badge">{{ appVersionLabel }} · AMH Contrôle · Session Sécurisée</div>
        </div>
      </div>
      </div>
    </div>

    <!-- Notification Toast moderne -->
    <transition name="toast-fade">
      <div v-if="notification.show" class="app-toast" :class="'toast--' + notification.type">
        <q-icon :name="notification.type === 'success' ? 'check_circle' : 'error'" size="22px" />
        <span class="toast-message">{{ notification.message }}</span>
        <button type="button" class="toast-close" @click="notification.show = false">
          <q-icon name="close" size="16px" />
        </button>
      </div>
    </transition>

    <!-- Modal d'assistance pour mot de passe oublié -->
    <q-dialog v-model="forgotPasswordOpen" backdrop-filter="blur(4px)">
      <q-card class="help-card q-pa-md">
        <q-card-section class="row items-center q-pb-none">
          <q-icon name="lock_reset" size="24px" color="orange-8" class="q-mr-sm" />
          <div class="text-h6 text-weight-bold">Récupération de mot de passe</div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section class="q-pt-md text-body2 text-grey-8">
          <p class="q-mb-sm">
            Pour des impératifs stricts de conformité réglementaire et de traçabilité, la réinitialisation de vos identifiants est gérée par votre administrateur AMH.
          </p>
          <div class="help-note q-pa-sm">
            <q-icon name="info" size="18px" color="orange-9" class="q-mr-xs" />
            <span>Veuillez vous rapprocher du Responsable Technique de Centre (RTC) de votre atelier.</span>
          </div>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn unelevated no-caps color="orange-8" label="J'ai compris" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../utils/centreAssets'
import { warmDashboardData } from '../utils/dashboardDataCache'
import http from '../api/http'
import { appVersionLabel } from '../utils/appVersion'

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
const formShake = ref(false)
const capsLockActive = ref(false)
const forgotPasswordOpen = ref(false)
const loginBgVisible = ref(true)
const loginBackgroundUrl = centreAssetUrl(CENTRE_ASSET_KEYS.loginBackground)

const liveClock = ref('')
let clockTimer = null

function updateClock() {
  const now = new Date()
  const hours = String(now.getHours()).padStart(2, '0')
  const minutes = String(now.getMinutes()).padStart(2, '0')
  const seconds = String(now.getSeconds()).padStart(2, '0')
  liveClock.value = `${hours}:${minutes}:${seconds}`
}

const notification = reactive({
  show: false,
  type: '',
  message: '',
})

let notifTimeout = null

const demandeTypes = ref([])

const demandeCycleLabel = computed(() => {
  const list = demandeTypes.value
  if (!list.length) return 'Suivi du cycle Installation, VAI et VP'

  const pieces = []
  const installation = list.find((t) => t.code === 'installation')
  const vai = list.find((t) => t.code === 'vai')
  const vp = list.find((t) => t.code === 'vp')

  if (installation && vai) {
    pieces.push('Installation + VAI')
  } else if (installation || vai) {
    const t = installation || vai
    pieces.push(`${t.libelle || t.code} (${String(t.code).toUpperCase()})`)
  }
  if (vp) {
    pieces.push('Vérification périodique (VP)')
  }
  return `Suivi complet du cycle ${pieces.join(' & ')}`
})

const features = computed(() => [
  {
    icon: 'assignment_turned_in',
    title: 'Gestion des demandes',
    desc: demandeCycleLabel.value,
  },
  {
    icon: 'verified_user',
    title: 'Conformité & Traçabilité 100%',
    desc: 'Validation RTC, respect de la norme NM ISO/CEI 17020 et archivage scellé',
  },
  {
    icon: 'speed',
    title: 'Calculs L / W / K instantanés',
    desc: 'Saisie rapide atelier et édition immédiate des ODS & procès-verbaux',
  },
  {
    icon: 'lan',
    title: 'Réseau atelier & Session sécurisée',
    desc: 'Synchronisation multi-postes continue et chiffrement des signatures',
  },
])

onMounted(async () => {
  document.body.style.overflow = 'hidden'
  document.documentElement.style.overflow = 'hidden'

  updateClock()
  clockTimer = setInterval(updateClock, 1000)

  try {
    const savedEmail = localStorage.getItem('amh_remembered_email')
    if (savedEmail) {
      email.value = savedEmail
      rememberMe.value = true
    }
  } catch (e) {
    // ignore
  }

  try {
    const { data } = await http.get('/public/demande-types')
    demandeTypes.value = Array.isArray(data) ? data : data?.data ?? []
  } catch (e) {
    // Offline / fallback
  }
})

onUnmounted(() => {
  document.body.style.overflow = ''
  document.documentElement.style.overflow = ''
  if (clockTimer) clearInterval(clockTimer)
  if (notifTimeout) clearTimeout(notifTimeout)
})

function onPasswordKey(e) {
  if (e && typeof e.getModifierState === 'function') {
    capsLockActive.value = e.getModifierState('CapsLock')
  }
}

const showNotification = (type, message) => {
  if (notifTimeout) clearTimeout(notifTimeout)
  notification.show = true
  notification.type = type
  notification.message = message
  notifTimeout = setTimeout(() => {
    notification.show = false
  }, 3500)
}

const validateEmail = () => {
  if (!email.value) {
    emailError.value = 'Email obligatoire'
    return false
  }
  if (!/.+@.+\..+/.test(email.value)) {
    emailError.value = 'Adresse email invalide'
    return false
  }
  emailError.value = ''
  return true
}

const validatePassword = () => {
  if (!password.value) {
    passError.value = 'Mot de passe obligatoire'
    return false
  }
  passError.value = ''
  return true
}

const triggerShake = () => {
  formShake.value = true
  setTimeout(() => {
    formShake.value = false
  }, 450)
}

const handleLogin = async () => {
  emailError.value = ''
  passError.value = ''

  const isEmailValid = validateEmail()
  const isPassValid = validatePassword()

  if (!isEmailValid || !isPassValid) {
    triggerShake()
    return
  }

  loading.value = true

  try {
    const data = await authStore.login(email.value, password.value)

    if (rememberMe.value) {
      try {
        localStorage.setItem('amh_remembered_email', email.value)
      } catch (e) {}
    } else {
      try {
        localStorage.removeItem('amh_remembered_email')
      } catch (e) {}
    }

    showNotification('success', 'Connexion réussie. Redirection...')
    const redirect = String(route.query.redirect || '').trim()
    const role = String(data?.user?.role || '')
    if (role !== 'signature_client') {
      // Préchauffage des données du tableau de bord : à l'arrivée sur la page,
      // elle s'affiche déjà remplie (sans nouvelle requête).
      warmDashboardData(role)
    }
    if (redirect) {
      await router.push(redirect)
      return
    }
    if (role === 'signature_client') {
      await router.push('/espace-signature')
    } else {
      await router.push('/tableau-de-bord')
    }
  } catch (e) {
    triggerShake()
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
/* ==========================================================================
   STRUCTURE PRINCIPALE
   ========================================================================== */
.login-container {
  display: flex;
  height: 100vh;
  height: 100dvh;
  width: 100vw;
  background: #0f172a;
  overflow: hidden;
  position: fixed;
  inset: 0;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

/* ==========================================================================
   PANNEAU GAUCHE : COULEUR ORANGE AMH SIGNATURE (SOBRE & ÉLÉGANT)
   ========================================================================== */
.login-left {
  flex: 1.1;
  background: linear-gradient(135deg, #f97316 0%, #ea580c 60%, #c2410c 100%);
  padding: clamp(20px, 3.5vh, 44px) clamp(28px, 4vw, 56px);
  display: flex;
  flex-direction: column;
  justify-content: center;
  position: relative;
  overflow: hidden;
  box-shadow: 4px 0 24px rgba(0, 0, 0, 0.15);
  z-index: 1;
  height: 100%;
}

/* Cercles lumineux d'ambiance en arrière-plan */
.ambient-circle {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
  background: rgba(255, 255, 255, 0.08);
}

.circle-1 {
  width: 480px;
  height: 480px;
  top: -100px;
  right: -80px;
  animation: floatCircle1 20s infinite alternate ease-in-out;
}

.circle-2 {
  width: 320px;
  height: 320px;
  bottom: -60px;
  left: -60px;
  animation: floatCircle2 16s infinite alternate ease-in-out;
}

@keyframes floatCircle1 {
  0% { transform: translate(0, 0) scale(1); }
  100% { transform: translate(-30px, 40px) scale(1.08); }
}

@keyframes floatCircle2 {
  0% { transform: translate(0, 0) scale(1); }
  100% { transform: translate(40px, -30px) scale(1.12); }
}

.left-content {
  max-width: 540px;
  position: relative;
  z-index: 2;
}

/* En-tête Marque : Logo dans une boîte blanche épurée, SANS fond orange */
.brand {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: clamp(14px, 2.5vh, 26px);
}

.logo-box {
  background: #ffffff;
  padding: 8px 16px;
  border-radius: 12px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.brand-logo {
  max-height: clamp(34px, 4.5vh, 42px);
  max-width: 170px;
  object-fit: contain;
  display: block;
}

.brand-status {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(0, 0, 0, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.2);
  padding: 6px 14px;
  border-radius: 50px;
  color: white;
  font-size: 12px;
  font-weight: 600;
  backdrop-filter: blur(8px);
}

.status-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #34d399;
  box-shadow: 0 0 10px #34d399;
  animation: pulseDot 2s infinite ease-in-out;
}

.clock-separator {
  opacity: 0.6;
}

.clock-display {
  font-family: monospace;
  font-weight: 700;
  letter-spacing: 0.5px;
}

@keyframes pulseDot {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.4; transform: scale(0.85); }
}

/* Titre & Description */
.hero-block {
  margin-bottom: clamp(14px, 2.2vh, 24px);
}

.hero-title {
  color: white;
  font-size: clamp(24px, 2.8vw, 32px);
  font-weight: 800;
  line-height: 1.15;
  margin: 0 0 8px;
  letter-spacing: -0.5px;
}

.hero-subtitle-line {
  display: block;
  font-size: clamp(16px, 1.8vw, 22px);
  font-weight: 500;
  opacity: 0.95;
  margin-top: 2px;
}

.hero-desc {
  color: rgba(255, 255, 255, 0.9);
  font-size: clamp(12.5px, 1.05vw, 14px);
  line-height: 1.45;
  margin: 0;
}

/* Liste des fonctionnalités & indicateurs clés */
.features-list {
  display: flex;
  flex-direction: column;
  gap: clamp(10px, 1.5vh, 14px);
  margin-bottom: clamp(16px, 2.5vh, 26px);
}

.feature-row {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  color: white;
  animation: slideInLeft 0.5s ease-out backwards;
}

@keyframes slideInLeft {
  from {
    opacity: 0;
    transform: translateX(-16px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.feature-icon-box {
  width: 38px;
  height: 38px;
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.25);
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 19px;
  flex-shrink: 0;
  backdrop-filter: blur(10px);
  transition: transform 0.2s ease;
}

.feature-row:hover .feature-icon-box {
  transform: scale(1.05);
  background: rgba(255, 255, 255, 0.28);
}

.feature-text h3 {
  margin: 0 0 2px;
  font-size: 14.5px;
  font-weight: 700;
  color: white;
}

.feature-text p {
  margin: 0;
  font-size: 12px;
  color: rgba(255, 255, 255, 0.88);
  line-height: 1.35;
}

/* Badge pied gauche */
.badge-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 14px;
  background: rgba(0, 0, 0, 0.18);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 50px;
  color: white;
  font-size: 12px;
  font-weight: 500;
  backdrop-filter: blur(8px);
}

/* ==========================================================================
   PANNEAU DROIT : FORMULAIRE ÉPURÉ, CLAIR & ACCESSIBLE
   ========================================================================== */
.login-right {
  flex: 0.9;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: clamp(16px, 3vh, 32px);
  background: #0f172a;
  position: relative;
  z-index: 1;
  height: 100%;
  overflow-y: auto;
}

.login-card {
  width: 100%;
  max-width: 420px;
  animation: cardSlideUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) backwards;
  margin: auto 0;
}

@keyframes cardSlideUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.login-card.shake {
  animation: shake 0.45s ease-in-out;
}

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  20%, 60% { transform: translateX(-8px); }
  40%, 80% { transform: translateX(8px); }
}

/* En-tête de carte avec logo AMH officiel sur fond blanc dédié (sans fond orange) */
.card-header {
  text-align: center;
  margin-bottom: clamp(14px, 2vh, 20px);
}

.card-header-logo {
  display: flex;
  justify-content: center;
  margin-bottom: 12px;
}

.header-logo-box {
  background: #ffffff;
  padding: 6px 16px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
}

.header-logo-img {
  max-height: clamp(34px, 4.5vh, 40px);
  max-width: 160px;
  object-fit: contain;
  display: block;
}

.card-title {
  color: #f8fafc;
  font-size: clamp(22px, 2.4vw, 26px);
  font-weight: 700;
  margin: 0 0 4px;
  letter-spacing: -0.5px;
}

.card-subtitle {
  color: #94a3b8;
  font-size: 13.5px;
  margin: 0;
  line-height: 1.35;
}

/* Formulaire */
.login-form {
  display: flex;
  flex-direction: column;
  gap: clamp(14px, 1.8vh, 16px);
}

.input-group {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.input-group label {
  color: #cbd5e1;
  font-size: 13px;
  font-weight: 600;
}

.input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.input-icon {
  position: absolute;
  left: 14px;
  color: #64748b;
  font-size: 18px;
  pointer-events: none;
  transition: color 0.25s ease;
}

.input-wrapper input {
  width: 100%;
  background: #1e293b;
  border: 2px solid #334155;
  border-radius: 12px;
  padding: 12px 42px 12px 42px;
  color: #f8fafc;
  font-size: 14px;
  transition: all 0.25s ease;
  outline: none;
}

.input-wrapper input::placeholder {
  color: #64748b;
}

/* Focus avec couleur Orange AMH */
.input-group.focused .input-wrapper input {
  border-color: #f97316;
  background: #1e293b;
  box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.18);
}

.input-group.focused .input-icon {
  color: #f97316;
}

.input-group.error .input-wrapper input {
  border-color: #ef4444;
  box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.15);
}

.error-text {
  color: #ef4444;
  font-size: 12px;
  margin-top: 2px;
}

/* Bouton toggle mot de passe */
.toggle-pass {
  position: absolute;
  right: 14px;
  background: none;
  border: none;
  color: #64748b;
  cursor: pointer;
  padding: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 0.2s;
}

.toggle-pass:hover {
  color: #cbd5e1;
}

/* Indicateur Caps Lock */
.caps-lock-hint {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 8px;
  background: rgba(249, 115, 22, 0.15);
  border: 1px solid rgba(249, 115, 22, 0.3);
  border-radius: 6px;
  color: #fb923c;
  font-size: 11px;
  font-weight: 500;
  margin-top: 4px;
}

/* Options */
.form-options {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13.5px;
}

.remember-me {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: #94a3b8;
  cursor: pointer;
  user-select: none;
}

.remember-me input {
  position: absolute;
  opacity: 0;
  cursor: pointer;
}

.checkmark {
  width: 18px;
  height: 18px;
  border: 2px solid #475569;
  border-radius: 5px;
  background: #1e293b;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}

.remember-me:hover .checkmark {
  border-color: #64748b;
}

.remember-me input:checked ~ .checkmark {
  background: #f97316;
  border-color: #f97316;
}

.remember-me input:checked ~ .checkmark::after {
  content: '';
  width: 5px;
  height: 9px;
  border: solid white;
  border-width: 0 2px 2px 0;
  transform: rotate(45deg);
  margin-bottom: 2px;
}

.help-link {
  background: none;
  border: none;
  color: #fb923c;
  font-size: 13px;
  cursor: pointer;
  padding: 2px;
  transition: color 0.2s;
}

.help-link:hover {
  color: #fdba74;
  text-decoration: underline;
}

/* Bouton principal Orange AMH */
.login-btn {
  width: 100%;
  border: none;
  border-radius: 12px;
  padding: 13px;
  font-size: 15px;
  font-weight: 700;
  color: white;
  background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
  cursor: pointer;
  min-height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
  box-shadow: 0 8px 24px rgba(249, 115, 22, 0.3);
}

.login-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 12px 28px rgba(249, 115, 22, 0.4);
  background: linear-gradient(135deg, #fb923c 0%, #ea580c 100%);
}

.login-btn:active:not(:disabled) {
  transform: translateY(0);
}

.login-btn:disabled {
  opacity: 0.75;
  cursor: not-allowed;
}

.btn-inner {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.btn-icon {
  transition: transform 0.2s ease;
}

.login-btn:hover:not(:disabled) .btn-icon {
  transform: translateX(4px);
}

.btn-spinner {
  display: inline-flex;
  align-items: center;
}

/* Pied de carte */
.card-footer {
  margin-top: 18px;
  text-align: center;
}

.version-badge {
  color: #64748b;
  font-size: 12px;
}

/* Toast de notification */
.app-toast {
  position: fixed;
  top: 24px;
  right: 24px;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 20px;
  border-radius: 12px;
  color: white;
  z-index: 9999;
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.4);
  font-weight: 500;
}

.toast--success {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
}

.toast--error {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
}

.toast-message {
  font-size: 13.5px;
}

.toast-close {
  background: none;
  border: none;
  color: white;
  cursor: pointer;
  padding: 2px;
  opacity: 0.8;
  transition: opacity 0.2s;
}

.toast-close:hover {
  opacity: 1;
}

.toast-fade-enter-active,
.toast-fade-leave-active {
  transition: all 0.3s ease;
}

.toast-fade-enter-from,
.toast-fade-leave-to {
  opacity: 0;
  transform: translateY(-16px);
}

/* Modal d'aide */
.help-card {
  width: 420px;
  max-width: 90vw;
  border-radius: 16px;
}

.help-note {
  background: #fff7ed;
  border: 1px solid #ffedd5;
  border-radius: 8px;
  color: #9a3412;
}

/* En-tête tablette / mobile : masqué sur ordinateur */
.tablet-hero {
  display: none;
}

.login-bg-image {
  display: none;
}

.login-right-inner {
  width: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
}

/* ==========================================================================
   RESPONSIVITÉ
   ========================================================================== */
@media (max-width: 1024px) {
  .login-left {
    display: none;
  }

  .login-right {
    flex: 1;
    padding: clamp(20px, 5vw, 48px);
    background:
      radial-gradient(circle at 10% 12%, rgba(249, 115, 22, 0.09), transparent 42%),
      radial-gradient(circle at 90% 88%, rgba(249, 115, 22, 0.06), transparent 44%),
      var(--bg-main, #f9fafb);
    align-items: center;
    justify-content: center;
  }

  .login-bg-image {
    display: block;
    position: fixed;
    inset: 0;
    width: 100vw;
    height: 100vh;
    object-fit: cover;
    z-index: 0;
    pointer-events: none;
  }

  .login-right.has-bg::before {
    content: '';
    position: fixed;
    inset: 0;
    background: linear-gradient(160deg, rgba(15, 23, 42, 0.5), rgba(15, 23, 42, 0.3));
    z-index: 0;
    pointer-events: none;
  }

  .login-right-inner {
    position: relative;
    z-index: 2;
    max-width: 480px;
    margin: auto;
    gap: clamp(18px, 3vh, 26px);
  }

  .tablet-hero {
    display: block;
    text-align: center;
    width: 100%;
  }

  .tablet-brand-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
  }

  .tablet-logo-box {
    background: #ffffff;
    padding: 8px 18px;
    border-radius: 14px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.1);
    display: inline-flex;
    align-items: center;
  }

  .tablet-logo {
    max-height: 40px;
    max-width: 160px;
    object-fit: contain;
    display: block;
  }

  .tablet-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 14px;
    border-radius: 50px;
    background: #ffffff;
    border: 1px solid #fed7aa;
    color: #9a3412;
    font-size: 12px;
    font-weight: 600;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
  }

  .tablet-clock {
    font-family: monospace;
    color: #c2410c;
  }

  .tablet-title {
    margin: 0;
    color: var(--text-primary, #1f2937);
    font-size: clamp(24px, 3vw, 30px);
    font-weight: 800;
    letter-spacing: -0.5px;
    line-height: 1.15;
  }

  .tablet-sub {
    margin: 6px 0 0;
    color: var(--text-secondary, #4b5563);
    font-size: 14px;
    line-height: 1.4;
  }

  .login-right.has-bg .tablet-title {
    color: #ffffff;
    text-shadow: 0 2px 14px rgba(0, 0, 0, 0.35);
  }

  .login-right.has-bg .tablet-sub {
    color: rgba(255, 255, 255, 0.9);
    text-shadow: 0 1px 10px rgba(0, 0, 0, 0.35);
  }

  .login-card {
    width: 100%;
    max-width: 480px;
    background: var(--bg-secondary, #ffffff);
    border-radius: 24px;
    padding: clamp(22px, 3.4vw, 34px);
    border: 1px solid var(--border, #e5e7eb);
    box-shadow:
      0 24px 60px rgba(15, 23, 42, 0.12),
      0 2px 6px rgba(15, 23, 42, 0.04);
    margin: 0 auto;
  }

  .card-header {
    text-align: left;
    margin-bottom: 20px;
  }

  .card-header-logo {
    display: none;
  }

  .card-title {
    color: var(--text-primary, #1f2937);
    font-size: 22px;
    margin-bottom: 4px;
  }

  .card-subtitle {
    color: var(--text-secondary, #4b5563);
    font-size: 13.5px;
  }

  .login-form {
    gap: 16px;
  }

  .input-group label {
    color: var(--text-secondary, #4b5563);
  }

  .input-wrapper input {
    background: var(--bg-main, #f9fafb);
    border: 1.5px solid var(--border, #e5e7eb);
    border-radius: 14px;
    padding: 14px 44px;
    font-size: 15px;
    color: var(--text-primary, #1f2937);
  }

  .input-wrapper input::placeholder {
    color: #94a3b8;
  }

  .input-icon {
    left: 16px;
    color: var(--text-secondary, #94a3b8);
    font-size: 19px;
  }

  .input-group.focused .input-wrapper input {
    border-color: var(--accent, #f97316);
    background: var(--bg-secondary, #ffffff);
    box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.14);
  }

  .input-group.focused .input-icon {
    color: var(--accent, #f97316);
  }

  .input-group.error .input-wrapper input {
    border-color: var(--status-error, #ef4444);
    box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.12);
  }

  .toggle-pass {
    right: 16px;
    color: var(--text-secondary, #94a3b8);
  }

  .toggle-pass:hover {
    color: var(--text-primary, #475569);
  }

  .remember-me {
    color: var(--text-secondary, #4b5563);
  }

  .checkmark {
    background: var(--bg-secondary, #ffffff);
    border-color: var(--border, #e5e7eb);
  }

  .remember-me:hover .checkmark {
    border-color: #94a3b8;
  }

  .remember-me input:checked ~ .checkmark {
    background: var(--accent, #f97316);
    border-color: var(--accent, #f97316);
  }

  .help-link {
    color: var(--accent, #ea580c);
  }

  .help-link:hover {
    color: var(--accent-hover, #c2410c);
  }

  .login-btn {
    border-radius: 14px;
    padding: 15px;
    min-height: 52px;
    font-size: 15.5px;
    box-shadow: 0 12px 28px rgba(249, 115, 22, 0.28);
  }

  .version-badge {
    color: var(--text-secondary, #94a3b8);
  }

  .app-toast {
    top: 16px;
    right: 16px;
    left: 16px;
  }
}

@media (max-width: 480px) {
  .login-right {
    padding: 18px 14px;
  }

  .login-right-inner {
    gap: 16px;
  }

  .tablet-brand-row {
    gap: 8px;
  }

  .login-card {
    border-radius: 20px;
    padding: 20px 16px;
  }
}
</style>
