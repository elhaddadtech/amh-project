import { defineConfig } from 'vite'
import { fileURLToPath, URL } from 'node:url'
import vue from '@vitejs/plugin-vue'
import { quasar, transformAssetUrls } from '@quasar/vite-plugin'

export default defineConfig({
  base: process.env.VITE_ASSET_BASE_URL || '/',
  plugins: [
    vue({
      template: { transformAssetUrls }
    }),
    quasar({
      sassVariables: false
    })
  ],
  server: {
    port: 5173,
    strictPort: true,
    // Écoute sur toutes les interfaces (accès depuis un autre appareil sur le LAN).
    host: true,
  },
  clearScreen: false,
  envPrefix: ['VITE_', 'TAURI_'],
  build: {
    target: 'es2020',
    minify: !process.env.TAURI_DEBUG ? 'esbuild' : false,
    reportCompressedSize: false,
    sourcemap: !!process.env.TAURI_DEBUG,
    rollupOptions: {
      // Deux entrées : l'application et l'écran de démarrage (splash) de l'app de bureau.
      input: {
        main: fileURLToPath(new URL('./index.html', import.meta.url)),
        splashscreen: fileURLToPath(new URL('./splashscreen.html', import.meta.url)),
      },
      output: {
        manualChunks(id) {
          const m = id.replace(/\\/g, '/')
          if (!m.includes('node_modules')) return
          if (m.includes('chart.js')) return 'charts'
          if (m.includes('@tanstack')) return 'tanstack'
          // Quasar n'est plus regroupé en un seul chunk : chaque composant est
          // chargé avec la route qui l'utilise (le shell ne charge que le sien).
          // vee-validate / yup ne sont pas découpés à part : ce chunk était
          // préchargé au démarrage alors qu'il ne sert qu'à l'assistant.
          if (m.includes('node_modules/vue-router')) return 'vue-router'
          if (m.includes('node_modules/pinia')) return 'pinia'
          if (m.includes('node_modules/vue/')) return 'vue'
        },
      },
    },
  }
})
