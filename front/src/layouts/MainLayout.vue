<template>
  <q-layout view="lHh Lpr lFf" :class="{ 'dark-mode': isDark, 'layout--signature-only': isSignatureOnlyLayout }">
    <q-header class="header-bar">
      <q-toolbar :class="{ 'toolbar--signature-only': isSignatureOnlyLayout }">
        <q-btn
          v-if="!isSignatureOnlyLayout && !isTechMobileNav"
          flat
          round
          dense
          icon="menu"
          class="header-menu-btn"
          @click="leftDrawerOpen = !leftDrawerOpen"
        >
          <q-tooltip>Ouvrir ou fermer le menu de navigation</q-tooltip>
        </q-btn>

        <div class="header-brand">
          <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" class="app-brand-logo" />
        </div>

        <q-space />

        <div class="header-actions ">
          <q-btn
            v-if="!isSignatureOnlyLayout"
            flat
            round
            dense
            icon="search"
            class="action-btn"
            @click="globalSearchOpen = true"
          >
            <q-tooltip>Recherche globale (Ctrl+K)</q-tooltip>
          </q-btn>
          <q-btn
            v-if="!isSignatureOnlyLayout && isMobile && !isTechMobileNav && canSeeTreatedDemands"
            flat
            round
            dense
            icon="history"
            class="action-btn"
            @click="$router.push('/demandes-traitees')"
          >
            <q-tooltip>Demandes traitées</q-tooltip>
          </q-btn>
          <q-btn v-if="!isSignatureOnlyLayout && !isTechMobileNav" flat round dense icon="mail_outline" class="action-btn" @click="$router.push('/messages')">
            <q-badge v-if="mailboxUnread > 0" floating color="negative" :label="mailboxUnread > 99 ? '99+' : String(mailboxUnread)" />
            <q-tooltip>Messages et notifications</q-tooltip>
          </q-btn>
          <q-btn
            v-if="!isSignatureOnlyLayout && !isTechMobileNav"
            flat
            round
            dense
            icon="notifications"
            class="action-btn"
          >
            <q-badge v-if="notifUnreadCount > 0" floating color="info" :label="notifUnreadCount > 99 ? '99+' : String(notifUnreadCount)" />
            <q-tooltip>Notifications</q-tooltip>
            <q-menu v-model="notifMenuOpen" anchor="bottom right" self="top right" :offset="[0, 8]" @show="openNotifications">
              <div style="min-width: 380px; max-width: 480px">
                <div class="notif-header row items-center justify-between q-px-md q-py-sm" style="border-bottom: 1px solid var(--border, #e0e0e0)">
                  <span>Mes notifications</span>
                  <q-btn
                    v-if="notifPollStore.notifications.length > 0"
                    flat
                    dense
                    no-caps
                    color="negative"
                    size="sm"
                    icon="delete_sweep"
                    label="Tout supprimer"
                    @click="notifPollStore.markAllRead()"
                  />
                </div>
                <q-list class="scroll" style="max-height: 55vh" separator>
                  <q-item
                    v-for="n in notifPollStore.notifications"
                    :key="n.id"
                    class="notif-item"
                    clickable
                    v-ripple
                    v-close-popup
                    @click="openDemandeFromNotif(n)"
                  >
                    <q-item-section avatar>
                      <q-avatar :color="notifIconColor(n.type)" text-color="white" size="36px">
                        <q-icon :name="notifIcon(n.type)" size="18px" />
                      </q-avatar>
                    </q-item-section>
                    <q-item-section>
                      <q-item-label class="text-body2">{{ n.message }}</q-item-label>
                      <q-item-label caption class="row items-center q-gutter-xs">
                        <q-badge v-if="n.numero_demande" :color="notifBadgeColor(n.statut)" outline size="sm">
                          {{ n.numero_demande }}
                        </q-badge>
                        <q-badge v-if="n.demande_type" color="primary" outline size="sm">
                          {{ n.demande_type }}
                        </q-badge>
                        <span class="q-ml-xs">{{ formatNotifTime(n.created_at) }}</span>
                      </q-item-label>
                    </q-item-section>
                    <q-item-section side>
                      <q-btn
                        flat
                        round
                        dense
                        color="grey-7"
                        icon="close"
                        size="sm"
                        @click.stop="notifPollStore.markRead(n.id)"
                      >
                        <q-tooltip>Supprimer</q-tooltip>
                      </q-btn>
                    </q-item-section>
                  </q-item>
                  <q-item v-if="notifPollStore.notifications.length === 0" class="notif-item">
                    <q-item-section>
                      <q-item-label caption class="text-center q-py-lg">
                        <q-icon name="notifications_none" size="32px" color="grey-5" class="q-mb-sm" /><br />
                        Aucune notification
                      </q-item-label>
                    </q-item-section>
                  </q-item>
                </q-list>
              </div>
            </q-menu>
          </q-btn>
          <q-btn
            v-if="canSeeTypeChangeNotifications && typeChangeNotifCount > 0 && !isTechMobileNav"
            flat
            round
            dense
            icon="campaign"
            class="action-btn"
          >
            <q-badge floating color="warning" :label="typeChangeNotifCount > 99 ? '99+' : String(typeChangeNotifCount)" />
            <q-tooltip>Nouveaux certificats à transmettre (changement de type)</q-tooltip>
            <q-menu anchor="bottom right" self="top right" :offset="[0, 8]" max-height="65vh">
              <div style="min-width: 380px; max-width: 520px">
                <div class="notif-header row items-center justify-between q-px-md q-py-sm" style="border-bottom: 1px solid var(--border, #e0e0e0)">
                  <span>Nouveaux certificats — changements de type</span>
                  <q-badge color="warning" text-color="black" rounded>{{ typeChangeNotifCount }}</q-badge>
                </div>
                <q-list class="scroll" style="max-height: 55vh" separator>
                  <q-item
                    v-for="item in typeChangeNotifsStore.items"
                    :key="item.id"
                    class="notif-item"
                    clickable
                    v-ripple
                    v-close-popup
                    @click="openDemandeFromNotif(item)"
                  >
                    <q-item-section avatar>
                      <q-avatar color="warning" text-color="black" icon="published_with_changes" size="36px" />
                    </q-item-section>
                    <q-item-section>
                      <q-item-label class="row items-center q-gutter-xs">
                        <span class="text-weight-bold">{{ item.client?.nom || 'Client inconnu' }}</span>
                        <q-badge v-if="item.demande_type?.libelle" color="primary" outline size="sm">
                          {{ item.demande_type.libelle }}
                        </q-badge>
                      </q-item-label>
                      <q-item-label caption class="q-mt-xs">
                        <span class="text-weight-medium">Demande :</span> {{ formatDocumentNumeroAnneeCourte(item.numero_demande) }}
                        <span v-if="item.vehicule?.immatriculation" class="q-ml-sm">
                          • <q-icon name="directions_car" size="14px" /> <strong>{{ item.vehicule.immatriculation.toUpperCase() }}</strong>
                        </span>
                      </q-item-label>
                      <q-item-label caption v-if="item.client?.telephone">
                        Tél : {{ item.client.telephone }}
                      </q-item-label>
                      <q-item-label caption class="q-mt-xs notif-numbers">
                        Certificat : <strong>{{ notifCertificates(item) }}</strong>
                      </q-item-label>
                    </q-item-section>
                    <q-item-section side v-if="authStore.hasRole('admin')">
                      <q-btn
                        flat
                        round
                        dense
                        color="negative"
                        icon="delete_outline"
                        size="sm"
                        @click.stop="confirmDeleteTypeChangeNotif(item.id)"
                      >
                        <q-tooltip>Supprimer la notification (admin)</q-tooltip>
                      </q-btn>
                    </q-item-section>
                  </q-item>
                  <q-item v-if="typeChangeNotifsStore.count === 0" class="notif-item">
                    <q-item-section>
                      <q-item-label caption class="text-center q-py-md">Aucune notification de changement de type</q-item-label>
                    </q-item-section>
                  </q-item>
                </q-list>
              </div>
            </q-menu>
          </q-btn>
          <q-btn
            flat
            round
            dense
            :icon="serverOnline ? 'wifi' : 'wifi_off'"
            :color="serverOnline ? 'positive' : 'negative'"
            class="action-btn"
            :loading="serverChecking"
            @click="checkServerHealth(true)"
          >
            <q-tooltip>{{ serverOnline ? 'Serveur en ligne' : 'Serveur hors ligne' }} — cliquer pour vérifier</q-tooltip>
          </q-btn>
          <q-btn v-if="!isTechMobileNav" flat round dense icon="refresh" class="action-btn" @click="manualRefresh">
            <q-tooltip>Actualiser les données</q-tooltip>
          </q-btn>
          <q-btn
            v-if="updateAvailable"
            flat
            round
            dense
            icon="system_update"
            class="action-btn"
            @click="openUpdateDialog"
          >
            <q-badge floating color="positive" rounded class="update-tag">MAJ</q-badge>
            <q-tooltip>Mise à jour disponible : {{ latestVersion }}</q-tooltip>
          </q-btn>
          <q-btn v-if="!isTechMobileNav" flat round dense icon="brightness_6" class="action-btn" @click="toggleTheme">
            <q-tooltip>{{ isDark ? 'Mode clair' : 'Mode sombre' }}</q-tooltip>
          </q-btn>
          <q-separator vertical class="q-mx-md" />
          <q-btn
            v-if="isTauriRuntime"
            flat
            round
            dense
            icon="print"
            class="action-btn"
            @click="printerPrefsOpen = true"
          >
            <q-tooltip>Imprimantes par document</q-tooltip>
          </q-btn>
          <q-btn flat round dense icon="account_circle" class="action-btn" @click="$router.push('/profil')">
            <q-tooltip>Profil</q-tooltip>
          </q-btn>
          <q-btn v-if="isMobile && !isSignatureOnlyLayout" flat round dense icon="logout" class="action-btn" @click="handleLogout">
            <q-tooltip>Déconnexion</q-tooltip>
          </q-btn>
          <span v-if="!isTechMobileNav" class="version-badge">
            {{ appVersionLabel }}
            <q-badge v-if="updateAvailable" color="positive" rounded class="update-tag">MAJ</q-badge>
          </span>
          <q-btn
            v-if="isSignatureOnlyLayout"
            flat
            round
            dense
            icon="logout"
            class="action-btn"
            @click="handleLogout"
          >
            <q-tooltip>Déconnexion</q-tooltip>
          </q-btn>
          <q-avatar v-if="!isSignatureOnlyLayout && !isTechMobileNav" size="36px" class="user-avatar">
            <div class="avatar-inner">{{ initials }}</div>
          </q-avatar>
        </div>
      </q-toolbar>
    </q-header>

    <!-- Navigation mobile pour installateur / vérificateur / RTC / S-RTC -->
    <q-footer
      v-if="isTechMobileNav"
      elevated
      class="tech-mobile-footer"
    >
      <q-tabs
        dense
        class="tech-mobile-tabs"
        active-color="primary"
        indicator-color="primary"
        align="justify"
        no-caps
      >
        <q-route-tab icon="dashboard" label="Tableau" to="/tableau-de-bord" />
        <q-route-tab icon="assignment" label="Demandes" to="/demandes" />
        <q-route-tab icon="history" label="Traités" to="/demandes-traitees" />
        <q-route-tab v-if="isRtsRole" icon="groups" label="Clients" to="/clients" />
      </q-tabs>
    </q-footer>

    <q-drawer
      v-if="!isSignatureOnlyLayout && !isTechMobileNav"
      v-model="leftDrawerOpen"
      show-if-above
      :width="260"
      :breakpoint="1024"
      bordered
      class="sidebar"
    >
      <q-scroll-area class="sidebar-scroll">
        <q-list padding>
          <template v-for="item in navItems" :key="item.path || item.header">
            <q-item-label v-if="item.header" header class="nav-header">{{ item.header }}</q-item-label>
            <q-item
              v-else
              clickable
              v-ripple
              :active="navActive(item.path)"
              :to="item.path"
              class="nav-item"
            >
              <q-item-section avatar>
                <div class="relative-position nav-icon-wrap">
                  <q-icon :name="item.icon" />
                </div>
              </q-item-section>
              <q-item-section>{{ item.label }}</q-item-section>
            </q-item>
          </template>
        </q-list>
      </q-scroll-area>

      <div class="sidebar-version">{{ appVersionLabel }}</div>
      <q-separator />

      <q-list padding class="sidebar-footer-actions">
        <q-item v-if="canUseContact" clickable v-ripple to="/contact" class="nav-item">
          <q-item-section avatar>
            <div class="relative-position nav-icon-wrap">
              <q-icon name="forum" />
            </div>
          </q-item-section>
          <q-item-section>Contact</q-item-section>
        </q-item>
        <q-item clickable v-ripple class="nav-item" @click="openUpdateDialog">
          <q-item-section avatar>
            <div class="relative-position nav-icon-wrap">
              <q-icon name="system_update" />
              <q-badge
                v-if="updateAvailable"
                floating
                color="positive"
                rounded
                class="update-badge"
                label="MAJ"
              />
            </div>
          </q-item-section>
          <q-item-section>Mise à jour</q-item-section>
        </q-item>
        <q-item clickable v-ripple class="nav-item logout-item" @click="handleLogout">
          <q-item-section avatar>
            <q-icon name="logout" />
          </q-item-section>
          <q-item-section>Déconnexion</q-item-section>
        </q-item>
      </q-list>
    </q-drawer>

    <q-dialog v-model="updateDialog" persistent transition-show="scale" transition-hide="scale">
      <q-card style="min-width: 340px; max-width: 480px">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Mise à jour</div>
          <q-space />
          <q-btn v-if="!checking" flat round dense icon="close" @click="updateDialog = false" />
        </q-card-section>

        <q-card-section>
          <div v-if="checking" class="row items-center q-gutter-sm">
            <q-spinner-dots color="primary" size="24px" />
            <span>Recherche de mise à jour…</span>
          </div>

          <template v-else-if="!updateAvailable">
            <div class="text-positive text-subtitle1">Le système est à jour.</div>
            <div class="text-caption text-grey-7 q-mt-xs">Version actuelle : {{ appVersionLabel }}</div>
          </template>

          <template v-else>
            <div class="text-subtitle1">Nouvelle version disponible : <strong>{{ latestVersion }}</strong></div>
            <div v-if="releaseNotes" class="text-body2 q-mt-sm" style="white-space: pre-line">{{ releaseNotes }}</div>
            <div class="text-caption text-grey-7 q-mt-sm">Version actuelle : {{ appVersionLabel }}</div>
            <div v-if="downloadError" class="text-negative q-mt-sm">{{ downloadError }}</div>
          </template>
        </q-card-section>

        <q-card-section v-if="sharedFiles.length" class="q-pt-none">
          <div class="text-subtitle2 text-weight-medium q-mb-xs">Fichiers partagés</div>
          <q-list separator dense>
            <q-item v-for="f in sharedFiles" :key="f.path">
              <q-item-section avatar>
                <q-btn flat dense round icon="download" @click="openSharedFile(f.url)">
                  <q-tooltip>Télécharger</q-tooltip>
                </q-btn>
              </q-item-section>
              <q-item-section>
                <q-item-label>{{ f.name }}</q-item-label>
                <q-item-label caption>{{ formatBytes(f.size) }}</q-item-label>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>

        <q-card-actions align="right" v-if="!checking && updateAvailable">
          <q-btn flat label="Plus tard" @click="updateDialog = false" />
          <q-btn
            color="primary"
            label="Installer"
            :loading="downloading"
            @click="installUpdate"
          />
        </q-card-actions>
        <q-card-actions align="right" v-else-if="!checking">
          <q-btn flat label="Fermer" @click="updateDialog = false" />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <GlobalSearchDialog v-model="globalSearchOpen" />
    <PrinterPreferencesModal v-model="printerPrefsOpen" />

    <q-page-container class="page-container">
      <q-banner
        v-if="!isSignatureOnlyLayout && (offlineStore.pendingCount > 0 || !offlineStore.online || offlineStore.rejectedCount > 0)"
        dense
        class="bg-warning text-black row items-center q-gutter-sm"
      >
        <q-icon name="wifi_off" />
        <span v-if="!offlineStore.online">
          Hors ligne — les modifications sont enregistrées localement et seront synchronisées au retour du réseau.
        </span>
        <span v-if="offlineStore.online && offlineStore.pendingCount > 0">
          {{ offlineStore.pendingCount }} modification(s) hors ligne en attente de synchronisation.
        </span>
        <span v-if="offlineStore.rejectedCount > 0">
          {{ offlineStore.rejectedCount }} modification(s) rejetée(s) par le serveur :
          {{ offlineStore.rejected[offlineStore.rejectedCount - 1]?.error || 'erreur inconnue.' }}
        </span>
        <q-space />
        <q-btn
          v-if="offlineStore.rejectedCount > 0"
          dense
          flat
          no-caps
          color="black"
          icon="delete_sweep"
          label="Effacer"
          @click="offlineStore.clearRejected()"
        />
        <q-btn
          v-if="offlineStore.online && offlineStore.pendingCount > 0"
          dense
          flat
          no-caps
          color="black"
          icon="sync"
          label="Synchroniser"
          :loading="offlineStore.syncing"
          @click="syncOfflineQueue"
        />
      </q-banner>
      <q-linear-progress
        v-if="navigating"
        indeterminate
        color="primary"
        class="main-nav-progress"
      />
      <q-page :padding="!route.meta?.fullBleed">
        <Breadcrumb v-if="crumbs.length && !route.meta?.fullBleed && !isSignatureOnlyLayout" :items="crumbs" />
        <router-view v-slot="{ Component }">
          <Suspense :key="suspenseUserKey">
            <template #default>
              <keep-alive v-if="routeKeepAlive" :max="20">
                <component :is="Component" v-if="Component" :key="routeViewKey" />
              </keep-alive>
              <component v-else :is="Component" v-if="Component" :key="routeViewKey" />
            </template>
            <template #fallback>
              <div class="q-pa-md">
                <q-skeleton type="text" width="30%" class="q-mb-sm" />
                <q-skeleton type="text" width="18%" class="q-mb-md" />
                <q-skeleton type="rect" height="220px" class="q-mb-md" />
                <q-skeleton type="rect" height="120px" />
              </div>
            </template>
          </Suspense>
        </router-view>
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref, computed, provide, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useAuthStore } from '../stores/auth'
import { useClientStore } from '../stores/client'
import { useMailboxStore } from '../stores/mailbox'
import { useDataRefreshStore } from '../stores/dataRefresh'
import { useTypeChangeNotificationsStore } from '../stores/typeChangeNotifications'
import { useNotificationPollStore } from '../stores/notificationPoll'
import { useOfflineQueueStore } from '../stores/offlineQueue'
import useNotificationSound from '../composables/useNotificationSound'
import GlobalSearchDialog from '../components/ui/GlobalSearchDialog.vue'
import PrinterPreferencesModal from '../components/ui/PrinterPreferencesModal.vue'
import { runHttpInBackground } from '../api/http'
import Breadcrumb from '../components/ui/Breadcrumb.vue'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../utils/centreAssets'
import { isSuperAdminOnlyUser as checkSuperAdminOnlyUser } from '../utils/hiddenUsers'
import { formatDocumentNumeroAnneeCourte } from '../utils/documentNumeroDisplay'
import { appVersionLabel } from '../utils/appVersion'
import http from '../api/http'
import { useAppUpdate } from '../composables/useAppUpdate'

/** Rafraîchissement périodique global (pages actives uniquement — voir useDataRefreshListener). */
const REFRESH_INTERVAL_MS = Number(import.meta.env.VITE_GLOBAL_REFRESH_INTERVAL_MS) || 120000

const $q = useQuasar()
const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const clientStore = useClientStore()
const mailboxStore = useMailboxStore()
const dataRefreshStore = useDataRefreshStore()
const typeChangeNotifsStore = useTypeChangeNotificationsStore()
const notifPollStore = useNotificationPollStore()
const offlineStore = useOfflineQueueStore()
const { playSound } = useNotificationSound()

const mailboxUnread = computed(() => mailboxStore.unreadCount)
const typeChangeNotifCount = computed(() => typeChangeNotifsStore.count)
const notifUnreadCount = computed(() => notifPollStore.unreadCount)

/** Compte tablette dédié signature@amh.ma : pas de menu latéral ni messagerie. */
const isSignatureOnlyLayout = computed(() => authStore.hasRole(['signature_client']))

const isTechRole = computed(() => authStore.hasRole(['installateur', 'verificateur', 'rts', 'sous_rts']))
const isRtsRole = computed(() => authStore.hasRole(['rts', 'sous_rts']))
const isMobile = computed(() => $q.screen.lt.md)
const isTechMobileNav = computed(() => isTechRole.value && isMobile.value && !isSignatureOnlyLayout.value)
const canSeeTreatedDemands = computed(() => authStore.hasRole(['installateur', 'verificateur', 'rts', 'sous_rts']))
const canUseContact = computed(() => !authStore.hasRole(['installateur', 'verificateur']))
const needsIdleLogout = computed(() => authStore.hasRole(['installateur', 'verificateur', 'rts', 'sous_rts']))

const isSuperAdminOnlyUser = computed(() => checkSuperAdminOnlyUser(authStore.user))

const leftDrawerOpen = ref(true)
const navigating = ref(false)
const notifMenuOpen = ref(false)
const typeChangeMenuOpen = ref(false)
const globalSearchOpen = ref(false)
const printerPrefsOpen = ref(false)
const isTauriRuntime = computed(() => typeof window !== 'undefined' && !!window.__TAURI_INTERNALS__)

const {
  updateAvailable,
  checking,
  downloading,
  latestVersion,
  releaseNotes,
  downloadError,
  check,
  download,
} = useAppUpdate()
const updateDialog = ref(false)
const sharedFiles = ref([])

watch(downloading, (active) => {
  if (active) updateDialog.value = false
})

let refreshTimerId = null
let notifPollTimerId = null
let removeBeforeEachHook = null
let removeAfterEachHook = null
let removeOnErrorHook = null
let firstNotifPollDone = false
let visibilityHandler = null
let keydownHandler = null
let serverHealthTimerId = null
let serverOnlineHandler = null
let serverOfflineHandler = null

const NOTIF_POLL_MS = 10000
const SERVER_HEALTH_POLL_MS = 15000

const serverOnline = ref(typeof navigator === 'undefined' ? true : navigator.onLine !== false)
const serverChecking = ref(false)

/** Vérifie que le serveur répond (endpoint public /health, sans notification automatique). */
async function checkServerHealth(showFeedback = false) {
  if (typeof navigator !== 'undefined' && navigator.onLine === false) {
    serverOnline.value = false
    if (showFeedback) {
      $q.notify({ type: 'negative', message: 'Serveur hors ligne : aucun réseau.', timeout: 3000 })
    }
    return
  }
  if (serverChecking.value) return
  serverChecking.value = true
  try {
    await http.get('/health', { skipErrorNotify: true, skipLoadingBar: true, timeout: 6000 })
    serverOnline.value = true
    if (showFeedback) {
      $q.notify({ type: 'positive', message: 'Serveur en ligne.', timeout: 2000 })
    }
  } catch {
    serverOnline.value = false
    if (showFeedback) {
      $q.notify({ type: 'negative', message: 'Serveur hors ligne. Vérifiez le réseau.', timeout: 3000 })
    }
  } finally {
    serverChecking.value = false
  }
}

function isDocumentHidden() {
  return typeof document !== 'undefined' && document.hidden === true
}

async function pollNotifications() {
  if (authStore.hasRole(['signature_client'])) return
  if (isDocumentHidden()) return
  const newItems = await notifPollStore.poll()
  if (newItems && newItems.length > 0) {
    if (firstNotifPollDone) {
      if (notifPollStore.soundsEnabled) {
        playSound()
      }
      for (const n of newItems) {
        $q.notify({
          message: n.message,
          type: 'info',
          icon: 'notifications',
          timeout: 5000,
          position: 'top-right',
          classes: 'notification-toast',
        })
      }
    }
  }
  firstNotifPollDone = true
}

function openNotifications() {
  notifPollStore.poll().catch(() => {})
}

/** Pool clients du wizard (recherche étape 1) : doit suivre les créations hors assistant. */
function refreshWizardClientPool() {
  runHttpInBackground(() => clientStore.ensureWizardPoolLoaded(true)).catch(() => {})
}

/** Notifications changements de type : visibles uniquement pour admin / ADV. */
function refreshTypeChangeNotifications() {
  runHttpInBackground(() => typeChangeNotifsStore.fetch()).catch(() => {})
}

function manualRefresh() {
  checkServerHealth()
  if (isSuperAdminOnlyUser.value) return
  dataRefreshStore.bump()
  if (!isSignatureOnlyLayout.value) {
    refreshWizardClientPool()
    runHttpInBackground(() => mailboxStore.fetchUnreadCount()).catch(() => {})
    refreshTypeChangeNotifications()
  }
}

const canSeeTypeChangeNotifications = computed(
  () => !isSignatureOnlyLayout.value && !isSuperAdminOnlyUser.value && authStore.hasRole(['admin', 'dv']),
)

const IDLE_LOGOUT_MS = 10 * 60 * 1000
let idleTimerId = null
let lastActivityAt = 0

function clearIdleTimer() {
  if (idleTimerId != null) {
    window.clearTimeout(idleTimerId)
    idleTimerId = null
  }
}

function scheduleIdleLogout() {
  clearIdleTimer()
  if (!needsIdleLogout.value) return
  idleTimerId = window.setTimeout(async () => {
    try {
      await authStore.logout()
    } catch {
      // ignore
    }
    $q.notify({ type: 'warning', message: 'Session expirée après 10 minutes d\'inactivité.', timeout: 3000 })
    router.push('/connexion')
  }, IDLE_LOGOUT_MS)
}

function onIdleActivity() {
  if (!needsIdleLogout.value) return
  const now = Date.now()
  if (now - lastActivityAt < 1000) return
  lastActivityAt = now
  scheduleIdleLogout()
}

const idleEventNames = ['mousemove', 'keydown', 'click', 'touchstart', 'scroll']

onMounted(() => {
  serverOnline.value = typeof navigator === 'undefined' ? true : navigator.onLine !== false
  checkServerHealth()
  serverHealthTimerId = window.setInterval(() => {
    if (isDocumentHidden()) return
    checkServerHealth()
  }, SERVER_HEALTH_POLL_MS)
  serverOnlineHandler = () => checkServerHealth()
  serverOfflineHandler = () => {
    serverOnline.value = false
  }
  window.addEventListener('online', serverOnlineHandler)
  window.addEventListener('offline', serverOfflineHandler)
  if (isSuperAdminOnlyUser.value) {
    if (
      route.path !== '/configuration-centre' &&
      route.path !== '/backup-admin' &&
      route.path !== '/license/admin' &&
      route.path !== '/parametres/application' &&
      route.path !== '/ip-whitelist' &&
      route.path !== '/demand_hystorique'
    ) {
      router.replace('/configuration-centre')
    }
    return
  }
  /* Pool wizard : une fois au chargement + au clic Actualiser (évite /clients en boucle). */
  if (!authStore.hasRole(['signature_client'])) {
    refreshWizardClientPool()
    runHttpInBackground(() => mailboxStore.fetchUnreadCount()).catch(() => {})
    if (canSeeTypeChangeNotifications.value) refreshTypeChangeNotifications()
    pollNotifications()
  }
  refreshTimerId = window.setInterval(() => {
    if (isDocumentHidden()) return
    dataRefreshStore.bump()
    if (!authStore.hasRole(['signature_client'])) {
      runHttpInBackground(() => mailboxStore.fetchUnreadCount()).catch(() => {})
      if (canSeeTypeChangeNotifications.value) refreshTypeChangeNotifications()
    }
  }, REFRESH_INTERVAL_MS)

  notifPollTimerId = window.setInterval(() => {
    if (isDocumentHidden()) return
    pollNotifications()
  }, NOTIF_POLL_MS)

  offlineStore.init()
  visibilityHandler = () => {
    if (isDocumentHidden()) return
    checkServerHealth()
    pollNotifications()
    if (!authStore.hasRole(['signature_client'])) {
      dataRefreshStore.bump()
      runHttpInBackground(() => mailboxStore.fetchUnreadCount()).catch(() => {})
      if (canSeeTypeChangeNotifications.value) refreshTypeChangeNotifications()
    }
    offlineStore.sync().catch(() => {})
  }
  document.addEventListener('visibilitychange', visibilityHandler)
  keydownHandler = (event) => {
    if ((event.ctrlKey || event.metaKey) && String(event.key || '').toLowerCase() === 'k') {
      if (isSignatureOnlyLayout.value || isSuperAdminOnlyUser.value) return
      event.preventDefault()
      globalSearchOpen.value = !globalSearchOpen.value
    }
  }
  window.addEventListener('keydown', keydownHandler)

  if (needsIdleLogout.value) {
    scheduleIdleLogout()
  }
  for (const evt of idleEventNames) {
    window.addEventListener(evt, onIdleActivity, { passive: true })
  }

  removeBeforeEachHook = router.beforeEach(() => {
    navigating.value = true
    return true
  })
  removeAfterEachHook = router.afterEach(() => {
    navigating.value = false
  })
  removeOnErrorHook = router.onError(() => {
    navigating.value = false
  })
})

onUnmounted(() => {
  clearIdleTimer()
  for (const evt of idleEventNames) {
    window.removeEventListener(evt, onIdleActivity)
  }
  if (refreshTimerId != null) {
    window.clearInterval(refreshTimerId)
    refreshTimerId = null
  }
  if (serverHealthTimerId != null) {
    window.clearInterval(serverHealthTimerId)
    serverHealthTimerId = null
  }
  if (serverOnlineHandler && typeof window !== 'undefined') {
    window.removeEventListener('online', serverOnlineHandler)
    serverOnlineHandler = null
  }
  if (serverOfflineHandler && typeof window !== 'undefined') {
    window.removeEventListener('offline', serverOfflineHandler)
    serverOfflineHandler = null
  }
  if (notifPollTimerId != null) {
    window.clearInterval(notifPollTimerId)
    notifPollTimerId = null
  }
  if (typeof removeBeforeEachHook === 'function') removeBeforeEachHook()
  if (typeof removeAfterEachHook === 'function') removeAfterEachHook()
  if (typeof removeOnErrorHook === 'function') removeOnErrorHook()
  removeBeforeEachHook = null
  removeAfterEachHook = null
  removeOnErrorHook = null
  if (visibilityHandler && typeof document !== 'undefined') {
    document.removeEventListener('visibilitychange', visibilityHandler)
    visibilityHandler = null
  }
  if (keydownHandler && typeof window !== 'undefined') {
    window.removeEventListener('keydown', keydownHandler)
    keydownHandler = null
  }
})

watch(needsIdleLogout, (v) => {
  if (v) {
    scheduleIdleLogout()
  } else {
    clearIdleTimer()
  }
})

watch(
  () => offlineStore.lastSyncResult,
  (res) => {
    if (!res) return
    if (res.synced > 0) {
      $q.notify({ type: 'positive', message: `${res.synced} modification(s) synchronisée(s).`, timeout: 3000 })
      dataRefreshStore.bump()
    }
    if (res.failed > 0) {
      $q.notify({
        type: 'warning',
        message: `${res.failed} modification(s) rejetée(s) par le serveur. Consultez le bandeau pour le motif.`,
        timeout: 5000,
      })
    }
    if (res.kept > 0 && res.error) {
      $q.notify({
        type: 'warning',
        message: `Synchronisation reportée : ${res.error}`,
        timeout: 5000,
      })
    }
  },
)

async function syncOfflineQueue() {
  await offlineStore.sync().catch(() => {})
}

const isDark = computed(() => $q.dark.isActive)
provide('isDark', isDark)

const toggleTheme = () => {
  $q.dark.toggle()
}

function notifIcon(type) {
  const icons = {
    assignment: 'person_add',
    new_demande: 'assignment',
    submitted_to_rts: 'send',
    validated: 'check_circle',
    rejected: 'cancel',
    demande_completed: 'task_alt',
    demande_claimed: 'assignment_ind',
    rtc_released: 'assignment_return',
    reminder: 'alarm',
    license_expiry: 'event_busy',
    license_expired: 'gpp_bad',
  }
  return icons[type] || 'notifications'
}

function notifIconColor(type) {
  const colors = {
    assignment: 'primary',
    new_demande: 'info',
    submitted_to_rts: 'warning',
    validated: 'positive',
    rejected: 'negative',
    demande_completed: 'secondary',
    demande_claimed: 'secondary',
    rtc_released: 'negative',
    reminder: 'warning',
    license_expiry: 'warning',
    license_expired: 'negative',
  }
  return colors[type] || 'grey-7'
}

function formatNotifTime(dateStr) {
  if (!dateStr) return ''
  const d = new Date(dateStr)
  const now = new Date()
  const diffMs = now - d
  const diffMin = Math.floor(diffMs / 60000)
  if (diffMin < 1) return "à l'instant"
  if (diffMin < 60) return `il y a ${diffMin} min`
  const diffH = Math.floor(diffMin / 60)
  if (diffH < 24) return `il y a ${diffH}h`
  return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' })
}

const initials = computed(() => {
  const n = authStore.user?.nom || 'U'
  return n
    .split(/\s+/)
    .map((p) => p[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()
})

const crumbs = computed(() => {
  const m = route.matched.filter((r) => r.meta?.breadcrumb).pop()
  return m?.meta?.breadcrumb || []
})

const routeKeepAlive = computed(() => {
  const leaf = route.matched[route.matched.length - 1]
  return leaf?.meta?.keepAlive === true
})

/** Évite que keep-alive réutilise la même instance après changement de compte ou d’état (liste Demandes incohérente / écran vide). */
const routeViewKey = computed(() => `${route.fullPath}:u${authStore.user?.id ?? '0'}`)
/** Remonte Suspense au changement de compte uniquement (pas à chaque route) pour éviter un sous-arbre vide avec Suspense + keep-alive. */
const suspenseUserKey = computed(() => `u${authStore.user?.id ?? '0'}`)

const navItems = computed(() => {
  if (isSuperAdminOnlyUser.value) {
    return [
      { header: 'Paramètres système' },
      { path: '/configuration-centre', icon: 'settings', label: 'Configuration centre', roles: ['super_admin'] },
      { path: '/backup-admin', icon: 'backup', label: 'Sauvegardes système', roles: ['super_admin'] },
      { path: '/parametres/application', icon: 'tune', label: 'Paramètres application', roles: ['super_admin'] },
      { header: 'Sécurité' },
      { path: '/license/admin', icon: 'vpn_key', label: 'Licence MAC', roles: ['super_admin'] },
      { path: '/ip-whitelist', icon: 'shield', label: 'IP autorisées', roles: ['super_admin'] },
      { header: 'Données et audit' },
      { path: '/demand_hystorique', icon: 'manage_search', label: 'Historique demandes', roles: null },
      { path: '/journal-audit', icon: 'history_edu', label: "Journal d'audit", roles: null },
    ]
  }
  const all = [
    { path: '/tableau-de-bord', icon: 'dashboard', label: 'Tableau de bord', roles: null },
    { path: '/demandes', icon: 'assignment', label: 'Demandes', roles: null },
    {
      path: '/demandes-traitees',
      icon: 'history',
      label: 'Demandes traitées',
      roles: ['installateur', 'verificateur', 'rts', 'sous_rts'],
    },
    {
      path: '/clients',
      icon: 'groups',
      label: 'Clients & Véhicules',
      roles: null,
      forbiddenRoles: ['installateur', 'verificateur'],
    },
    { path: '/tachygraphes', icon: 'speed', label: 'Chronotachygraphes', roles: ['admin'] },
    { path: '/utilisateurs', icon: 'people', label: 'Utilisateurs', roles: ['admin'] },
    { path: '/admin/parametres', icon: 'tune', label: 'Paramètres admin', roles: ['admin'] },
    {
      path: '/configuration-centre',
      icon: 'settings',
      label: 'Configuration centre',
      roles: ['super_admin'],
    },
    {
      path: '/backup-admin',
      icon: 'backup',
      label: 'Sauvegardes système',
      roles: ['super_admin'],
    },
    {
      path: '/demand_hystorique',
      icon: 'manage_search',
      label: 'Historique demandes',
      roles: ['super_admin'],
    },
    { path: '/license/admin', icon: 'vpn_key', label: 'Licence MAC', roles: ['super_admin'] },
    { path: '/ip-whitelist', icon: 'shield', label: 'IP autorisées', roles: ['super_admin'] },
  ]
  const filtered = all.filter((item) => {
    if (item.forbiddenRoles?.length && authStore.hasRole(item.forbiddenRoles)) {
      return false
    }
    if (!item.roles) return true
    return authStore.hasRole(item.roles)
  })
  return [{ header: 'Menu' }, ...filtered]
})

const handleLogout = async () => {
  await authStore.logout()
  router.push('/connexion')
}

async function openUpdateDialog() {
  updateDialog.value = true
  sharedFiles.value = []
  try {
    const { data } = await http.get('/shared-files')
    sharedFiles.value = Array.isArray(data?.files) ? data.files : []
  } catch {
    sharedFiles.value = []
  }
  await check()
}

function installUpdate() {
  download()
}

function formatBytes(bytes) {
  const n = Number(bytes || 0)
  if (!n) return '—'
  if (n < 1024) return `${n} o`
  if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} Ko`
  return `${(n / (1024 * 1024)).toFixed(1)} Mo`
}

async function openSharedFile(url) {
  if (!url) return
  const isTauriApp = typeof window !== 'undefined' && !!window.__TAURI_INTERNALS__
  if (isTauriApp) {
    try {
      const { invoke } = await import('@tauri-apps/api/core')
      const savedPath = await invoke('download_shared_file', { url, fileName: (url.split('/').pop() || 'fichier') })
      $q.notify({ type: 'positive', message: `Fichier téléchargé : ${savedPath}`, timeout: 5000 })
      return
    } catch (e) {
      console.error('[AMH] téléchargement (Tauri) impossible:', e)
      $q.notify({ type: 'negative', message: 'Téléchargement impossible.', timeout: 4000 })
    }
  }
  try {
    if (typeof window !== 'undefined' && window.Capacitor?.isNativePlatform?.()) {
      if (url.toLowerCase().endsWith('.apk')) {
        const { registerPlugin } = await import('@capacitor/core')
        const AmhUpdater = registerPlugin('AmhUpdater', { android: true })
        await AmhUpdater.downloadAndInstall({ url })
        $q.notify({ type: 'positive', message: 'Téléchargement de la mise à jour lancé.', timeout: 4000 })
        return
      }
      const { Browser } = await import('@capacitor/browser')
      await Browser.open({ url })
      return
    }
  } catch (e) {
    console.error('[AMH] téléchargement (Capacitor) impossible:', e)
    $q.notify({ type: 'negative', message: 'Téléchargement impossible.', timeout: 4000 })
  }
  try {
    window.open(url, '_blank')
  } catch {
    const a = document.createElement('a')
    a.href = url
    a.target = '_blank'
    a.rel = 'noopener'
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
  }
}

async function copySharedFileUrl(url) {
  if (!url) return
  try {
    await navigator.clipboard.writeText(url)
    $q.notify({ type: 'positive', message: 'Lien copié.', timeout: 2000 })
  } catch {
    $q.notify({ type: 'negative', message: 'Copie impossible.', timeout: 2000 })
  }
}

function navActive(path) {
  if (path === '/tableau-de-bord') return route.path === '/tableau-de-bord'
  return route.path === path || route.path.startsWith(`${path}/`)
}

/** « 0005 /26 → 0155 /26 » (ancien certificat → nouveau). */
function notifCertificates(item) {
  const notif = item?.type_change_notification || item || {}
  const oldNum = notif.old_numero_certificat
  const newNum = notif.new_numero_certificat || item?.numero_certificat
  if (newNum == null || String(newNum).trim() === '') return '—'
  if (oldNum == null || String(oldNum).trim() === '') return String(newNum)
  return `${String(oldNum)} → ${String(newNum)}`
}

function confirmDeleteTypeChangeNotif(id) {
  if (!authStore.hasRole('admin')) return
  $q.dialog({
    title: 'Supprimer la notification ?',
    message: 'Cette notification sera définitivement retirée de la liste des nouveaux certificats.',
    cancel: { label: 'Annuler', flat: true, color: 'grey-7' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await typeChangeNotifsStore.markTreated(id)
      $q.notify({ type: 'positive', message: 'Notification supprimée.' })
    } catch (e) {
      $q.notify({ type: 'negative', message: 'Impossible de supprimer la notification.' })
    }
  })
}

async function markTypeChangeNotifTreated(id) {
  await typeChangeNotifsStore.markTreated(id)
}

/** Ouvre la page demandes ciblée sur la demande (query ?demande_id=). */
function openDemandeFromNotif(item) {
  if (!item?.id) return
  if (String(item.type || '').startsWith('license_')) {
    notifPollStore.markRead(item.id)
    return
  }
  const demandeId = item.demande_id || item.id
  notifPollStore.markRead(item.id)
  router.push({ path: '/demandes', query: { demande_id: String(demandeId) } })
}

function notifBadgeColor(statut) {
  const colors = {
    en_attente_affectation: 'orange',
    en_cours: 'primary',
    terminee_technicien: 'positive',
    en_attente_validation_rts: 'warning',
    validee: 'positive',
    rejetee: 'negative',
    brouillon: 'grey',
  }
  return colors[statut] || 'grey'
}
</script>

<style>
:root {
  --bg-main: #0f172a;
  --bg-secondary: #1e293b;
  --bg-hover: #334155;
  --text-primary: #e2e8f0;
  --text-secondary: #94a3b8;
  --accent: #6366f1;
  --accent-hover: #818cf8;
  --border: #334155;
}

.body--light {
  --bg-main: #f9fafb;
  --bg-secondary: #ffffff;
  --bg-hover: #f1f5f9;
  --text-primary: #1f2937;
  --text-secondary: #4b5563;
  --accent: #f97316;
  --accent-hover: #ea580c;
  --accent-soft: #ffedd5;
  --border: #e5e7eb;
  --q-primary: #f97316;
  --q-secondary: #4b5563;
  --q-accent: #f97316;
  --q-positive: #10b981;
  --q-negative: #ef4444;
  --q-warning: #f59e0b;
  --q-info: #0284c7;
}

.body--dark {
  --bg-main: #0f172a;
  --bg-secondary: #1e293b;
  --bg-hover: #334155;
  --text-primary: #e2e8f0;
  --text-secondary: #94a3b8;
  --accent: #6366f1;
  --accent-hover: #818cf8;
  --border: #334155;
}

html,
body {
  margin: 0;
  padding: 0;
  min-height: 100vh;
}

.body--dark {
  background: var(--bg-main) !important;
}

.body--light {
  background: var(--bg-main) !important;
}

.header-bar {
  background: var(--bg-secondary) !important;
  border-bottom: 1px solid var(--border) !important;
}

.header-brand {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-left: 8px;
}

.app-brand-logo {
  height: 36px;
  width: auto;
  max-width: 140px;
  object-fit: contain;
  display: block;
}

.header-actions {
  display: flex;
  align-items: center;
}

.action-btn {
  color: var(--text-secondary) !important;
}

.action-btn:hover {
  color: var(--text-primary) !important;
}

.notif-header {
  font-size: 12px;
  font-weight: 600;
  color: var(--text-secondary) !important;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.notif-item:hover {
  background: var(--bg-hover);
}

.notif-numbers {
  color: var(--text-primary) !important;
  font-family: monospace;
}

.header-menu-btn {
  color: var(--text-secondary) !important;
}

.header-menu-btn:hover {
  color: var(--accent) !important;
  background: var(--accent-soft) !important;
}

.body--dark .header-menu-btn:hover {
  background: rgba(99, 102, 241, 0.18) !important;
}

.user-avatar {
  background: linear-gradient(135deg, #f97316, #ea580c);
  cursor: pointer;
}

.avatar-inner {
  font-size: 14px;
  font-weight: 600;
  color: white;
}

.sidebar {
  background: var(--bg-secondary) !important;
  border-right: 1px solid var(--border) !important;
  display: flex;
  flex-direction: column;
}

.sidebar-scroll {
  flex: 1;
  overflow: hidden;
}

.sidebar-footer-actions {
  border-top: 1px solid var(--border);
  margin-top: auto;
}

.sidebar-version {
  padding: 8px 16px;
  font-size: 11px;
  color: var(--text-secondary);
  opacity: 0.6;
}

.version-badge {
  font-size: 11px;
  color: var(--text-secondary);
  opacity: 0.6;
  margin-right: 10px;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.update-tag {
  font-size: 10px;
  padding: 0 4px;
  min-height: 16px;
  line-height: 16px;
}

.nav-header {
  color: var(--text-secondary) !important;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 1px;
  font-weight: 600;
  padding: 16px 16px 8px;
}

.nav-icon-wrap {
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.nav-item {
  margin: 4px 8px;
  border-radius: 10px;
  color: var(--text-secondary) !important;
  transition: all 0.2s;
}

.nav-item:hover {
  background: var(--bg-hover) !important;
  color: var(--text-primary) !important;
}

.nav-item.q-router-link--active,
.nav-item.q-item--active {
  background: var(--accent-soft) !important;
  color: var(--accent) !important;
}

.nav-item.q-item--active .q-icon {
  color: var(--accent) !important;
}

.logout-item:hover {
  color: #ef4444 !important;
}

.q-drawer__content {
  display: flex;
  flex-direction: column;
}

.page-container {
  background: var(--bg-main) !important;
  min-height: calc(100vh - 50px);
  min-height: calc(100dvh - 50px);
}

.main-nav-progress {
  position: sticky;
  top: 0;
  z-index: 100;
}

/* Poste signature : pas de bouton menu — léger décalage pour le logo */
.toolbar--signature-only {
  padding-left: 8px;
}

/* Navigation mobile installateur / vérificateur / RTC / S-RTC */
.tech-mobile-footer {
  background: var(--bg-secondary) !important;
  border-top: 1px solid var(--border) !important;
  padding-bottom: env(safe-area-inset-bottom, 0px);
}
.tech-mobile-tabs .q-tab {
  min-height: 56px;
  font-size: 12px;
}
@media (max-width: 1023px) {
  .page-container {
    padding-bottom: calc(64px + env(safe-area-inset-bottom, 0px));
  }
}
</style>
