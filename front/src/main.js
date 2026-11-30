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
import { configureNativeNotifications, watchNativeNotificationTaps } from "./api/nativeNotifications";
import { installNativeAppGuard } from "./utils/nativeAppGuard";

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

// EXE / APK : comportement logiciel natif (pas de clic droit, pas de sélection
// de texte hors champs de saisie, pas de raccourcis de navigateur).
installNativeAppGuard();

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

//Notifications natives Android (arrière-plan) : le plugin reçoit le token
// Sanctum et programme son propre polling. Sans effet sur le web/Tauri.
// Le listener est installé en premier pour ne pas perdre un tap au démarrage à froid.
(async () => {
  await watchNativeNotificationTaps(router);
  await configureNativeNotifications();
})();

app.mount("#app");

/**
 * Application de bureau (Tauri) — l'écran de démarrage sert de boot visuel :
 * il reste affiché un minimum de temps, même quand l'interface est déjà montée
 * (en build, le bundle charge très vite et le splash disparaissait trop
 * brutalement). Il n'attend jamais les données : le préchauffage des pages se
 * fait ensuite, en tâche de fond, sans bloquer l'affichage.
 * Le Rust affiche la fenêtre principale et ferme le splash.
 * Sans effet dans le navigateur.
 */
(async () => {
  if (typeof window === "undefined" || !window.__TAURI__) return;
  try {
    const { invoke } = await import("@tauri-apps/api/core");
    const startedAt = Date.now();

    await router.isReady();

    // Durée minimale d'affichage du splash (à ajuster si besoin).
    const MIN_SPLASH_MS = 3000;
    const elapsed = Date.now() - startedAt;
    if (elapsed < MIN_SPLASH_MS) {
      await new Promise((resolve) => setTimeout(resolve, MIN_SPLASH_MS - elapsed));
    }

    // L'interface est montée : on l'affiche immédiatement.
    await invoke("app_ready");

    // Préchauffage des pages en tâche de fond, légèrement différé pour ne pas
    // concurrencer l'affichage ni le premier clic de l'utilisateur.
    const warm = () => {
      void preloadRouteComponents({ priorityOnly: true });
    };
    setTimeout(warm, 1200);

    // Puis le reste des pages, une fois l'application idle.
    const idleRest = () => preloadRouteComponents();
    if (typeof window.requestIdleCallback === "function") {
      window.requestIdleCallback(idleRest, { timeout: 12000 });
    } else {
      setTimeout(idleRest, 5000);
    }
  } catch {
    /* le filet de sécurité Rust (6 s) prend le relais */
  }
})();
