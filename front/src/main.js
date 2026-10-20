import { createApp } from "vue";
import { createPinia } from "pinia";
import { VueQueryPlugin, QueryClient } from "@tanstack/vue-query";
import { Quasar, Notify, LoadingBar, Dialog } from "quasar";
import Toast from "vue-toastification";
import "@quasar/extras/material-icons/material-icons.css";
import "quasar/src/css/index.sass";
import "vue-toastification/dist/index.css";
import "./style.css";
import App from "./App.vue";
import router, { preloadRouteComponents } from "./router";
import { whenHttpIdle } from "./api/http";

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30 * 1000,
      gcTime: 5 * 60 * 1000,
      retry: 1,
      refetchOnWindowFocus: true,
    },
  },
});

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(VueQueryPlugin, { queryClient });
LoadingBar.setDefaults({
  color: "primary",
  size: "4px",
  position: "top",
});

app.use(Quasar, {
  plugins: { Notify, LoadingBar, Dialog },
  config: {
    dark: true,
  },
});
app.use(Toast, {
  position: "top-right",
  timeout: 4000,
  hideProgressBar: false,
  closeOnClick: true,
});

app.use(router);
app.mount("#app");

/**
 * Application de bureau (Tauri) — l'écran de démarrage reste affiché tant que
 * l'application n'est pas « chaude » :
 *   • session déjà ouverte : on attend la route initiale, le préchargement des
 *     pages ET les données (tableau de bord…) avant d'afficher la fenêtre ;
 *   • page de connexion : la fenêtre s'affiche immédiatement (l'utilisateur doit
 *     pouvoir se connecter) ; le préchargement continue en tâche de fond, l'app
 *     est donc déjà chaude au moment de la connexion.
 * Le Rust affiche alors la fenêtre principale et ferme le splash.
 * Sans effet dans le navigateur.
 */
(async () => {
  if (typeof window === "undefined" || !window.__TAURI__) return;
  try {
    const { invoke } = await import("@tauri-apps/api/core");
    const startedAt = Date.now();

    await router.isReady();

    // Les chunks des pages principales se téléchargent dans tous les cas
    // (pendant le splash, ou pendant que l'utilisateur se connecte).
    const preload = preloadRouteComponents({ priorityOnly: true });

    const sessionOuverte = router.currentRoute.value.matched.some(
      (r) => r.meta?.requiresAuth === true,
    );

    if (sessionOuverte) {
      // Laisse le temps aux composants initiaux de déclencher leurs requêtes.
      await new Promise((resolve) => setTimeout(resolve, 250));
      // Attente des données initiales (réseau calme) + chargement des pages.
      await Promise.all([whenHttpIdle(15000), preload]);
    }

    // Durée minimale d'affichage (évite un clignotement du splash).
    const elapsed = Date.now() - startedAt;
    if (elapsed < 500) {
      await new Promise((resolve) => setTimeout(resolve, 500 - elapsed));
    }

    await invoke("app_ready");

    // Le reste des pages est préchargé en tâche de fond, sans impact sur l'affichage.
    const idleRest = () => preloadRouteComponents();
    if (typeof window.requestIdleCallback === "function") {
      window.requestIdleCallback(idleRest, { timeout: 8000 });
    } else {
      setTimeout(idleRest, 1500);
    }
  } catch {
    /* le filet de sécurité Rust (20 s) prend le relais */
  }
})();
