import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { TOKEN_KEY } from '../api/http'
import { isSuperAdminOnlyUser } from '../utils/hiddenUsers'

export function isLoggedIn() {
  return !!localStorage.getItem(TOKEN_KEY)
}

const routes = [
  {
    path: '/connexion',
    name: 'login',
    component: () => import('../pages/LoginPage.vue'),
    meta: { requiresAuth: false },
  },
  {
    path: '/signature-client/:id',
    name: 'public-demande-signature',
    component: () => import('../pages/PublicDemandeSignaturePage.vue'),
    meta: { requiresAuth: false },
  },
  {
    path: '/',
    component: () => import('../layouts/MainLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/tableau-de-bord' },
      {
        path: 'espace-signature',
        name: 'espace-signature',
        component: () => import('../pages/SignatureClientPage.vue'),
        meta: {
          keepAlive: true,
          fullBleed: true,
          roles: ['signature_client'],
          breadcrumb: [{ label: 'Espace signature client' }],
        },
      },
      {
        path: 'tableau-de-bord',
        name: 'tableau-de-bord',
        component: () => import('../pages/TableauBordPage.vue'),
        meta: { keepAlive: true, breadcrumb: [{ label: 'Tableau de bord' }] },
      },
      {
        path: 'demandes',
        name: 'demandes',
        component: () => import('../pages/DemandesPage.vue'),
        props: { viewMode: 'default' },
        meta: { keepAlive: true, breadcrumb: [{ label: 'Demandes' }] },
      },
      {
        path: 'demandes-traitees',
        name: 'demandes-traitees',
        component: () => import('../pages/DemandesPage.vue'),
        props: { viewMode: 'treated_verificateur' },
        meta: {
          keepAlive: true,
          roles: ['installateur', 'verificateur'],
          breadcrumb: [{ label: 'Demandes traitées' }],
        },
      },
      {
        path: 'interventions/:id/edition',
        name: 'intervention-edition',
        component: () => import('../pages/InterventionEditPage.vue'),
        meta: {
          breadcrumb: [
            { label: 'Demandes', to: '/demandes' },
            { label: 'Intervention' },
          ],
        },
      },
      {
        path: 'messages',
        name: 'messages',
        component: () => import('../pages/MessagesPage.vue'),
        meta: { keepAlive: true, breadcrumb: [{ label: 'Messages' }] },
      },
      {
        path: 'demand_hystorique',
        name: 'demand-hystorique',
        component: () => import('../pages/DemandeHistoriquePage.vue'),
        meta: {
          keepAlive: true,
          emails: ['a.elhaddad@uca.ac.ma'],
          breadcrumb: [{ label: 'Historique demandes' }],
        },
      },
      {
        path: 'clients',
        name: 'clients',
        component: () => import('../pages/ClientsVehiculesPage.vue'),
        meta: {
          keepAlive: true,
          forbiddenRoles: ['installateur', 'verificateur'],
          breadcrumb: [{ label: 'Clients & Véhicules' }],
        },
      },
      {
        path: 'vehicules',
        redirect: { name: 'clients' },
      },
      {
        path: 'tachygraphes',
        name: 'tachygraphes',
        component: () => import('../pages/TachygraphesPage.vue'),
        meta: { keepAlive: true, roles: ['admin'], breadcrumb: [{ label: 'Chronotachygraphes' }] },
      },
      {
        path: 'utilisateurs',
        name: 'utilisateurs',
        component: () => import('../pages/UtilisateursPage.vue'),
        meta: { keepAlive: true, roles: ['admin'], breadcrumb: [{ label: 'Utilisateurs' }] },
      },
      {
        path: 'profil',
        name: 'profil',
        component: () => import('../pages/ProfilPage.vue'),
        meta: { keepAlive: true, breadcrumb: [{ label: 'Profil' }] },
      },
      {
        path: 'admin/parametres',
        name: 'admin-parametres',
        component: () => import('../pages/AdminParametresPage.vue'),
        meta: {
          keepAlive: true,
          roles: ['admin'],
          breadcrumb: [
            { label: 'Tableau de bord', to: '/tableau-de-bord' },
            { label: 'Paramètres' },
          ],
        },
      },
      {
        path: 'configuration-centre',
        name: 'configuration-centre',
        component: () => import('../pages/CentreConfigurationPage.vue'),
        meta: {
          keepAlive: true,
          roles: ['super_admin'],
          emails: ['a.elhaddad@uca.ac.ma'],
          breadcrumb: [{ label: 'Configuration centre' }],
        },
      },
      {
        path: 'backup-admin',
        name: 'backup-admin',
        component: () => import('../pages/BackupAdminPage.vue'),
        meta: {
          keepAlive: true,
          roles: ['super_admin'],
          emails: ['a.elhaddad@uca.ac.ma'],
          breadcrumb: [{ label: 'Backups systeme' }],
        },
      },
      {
        path: 'license/admin',
        name: 'license-admin',
        component: () => import('../pages/LicenseAdminPage.vue'),
        meta: {
          keepAlive: true,
          roles: ['super_admin'],
          breadcrumb: [{ label: 'Licence MAC' }],
        },
      },
      {
        path: 'ip-whitelist',
        name: 'ip-whitelist',
        component: () => import('../pages/IpWhitelistPage.vue'),
        meta: {
          keepAlive: true,
          roles: ['super_admin'],
          breadcrumb: [{ label: 'IP autorisées' }],
        },
      },
    ],
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  const guestOnly = to.meta.requiresAuth === false
  const needsAuth = to.matched.some((r) => r.meta.requiresAuth === true)

  if (guestOnly && isLoggedIn()) {
    if (to.name === 'public-demande-signature') {
      return { path: '/espace-signature' }
    }
    return { path: '/tableau-de-bord' }
  }

  if (needsAuth) {
    if (!isLoggedIn()) {
      return { path: '/connexion', query: { redirect: to.fullPath } }
    }
    if (!auth.user) {
      try {
        await auth.fetchUser()
      } catch {
        return { path: '/connexion' }
      }
    }
    const matchedRoles = to.matched.map((r) => r.meta.roles).filter(Boolean)
    const required = matchedRoles.find((r) => r?.length)
    if (required?.length && !auth.hasRole(required)) {
      return { path: '/tableau-de-bord' }
    }
    const requiredEmails = to.matched.map((r) => r.meta.emails).find((r) => r?.length)
    if (requiredEmails?.length) {
      const currentEmail = String(auth.user?.email || '').toLowerCase()
      const allowedEmails = requiredEmails.map((email) => String(email).toLowerCase())
      if (!allowedEmails.includes(currentEmail)) {
        return { path: '/tableau-de-bord' }
      }
    }
    if (String(auth.user?.role) === 'signature_client') {
      const pathNorm = String(to.path || '/').replace(/\/+$/, '') || '/'
      const signaturePaths = ['/espace-signature', '/profil']
      if (!signaturePaths.includes(pathNorm)) {
        return { path: '/espace-signature' }
      }
    }
    if (isSuperAdminOnlyUser(auth.user)) {
      const allowed = ['/configuration-centre', '/backup-admin', '/license/admin', '/ip-whitelist', '/demand_hystorique']
      if (!allowed.some((p) => to.path === p || to.path.startsWith(`${p}/`))) {
        return { path: '/configuration-centre' }
      }
    }
    const forbidden = to.matched.map((r) => r.meta.forbiddenRoles).find((r) => r?.length)
    if (forbidden?.length && auth.hasRole(forbidden)) {
      return { path: '/tableau-de-bord' }
    }
  }

  return true
})

export default router
