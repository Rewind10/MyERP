import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

/**
 * Configurazione di Vite.
 *
 * In sviluppo le chiamate a /api vengono inoltrate (proxy) al back-end Laravel.
 * Il browser vede front-end e API sullo stesso indirizzo (localhost:5173): il cookie
 * del refresh token, con SameSite=Strict, viene così inviato senza configurare CORS (ADR 0004).
 * Il default "http://nginx" è il nome del container Nginx nella rete Docker; si può
 * cambiare con la variabile d'ambiente VITE_API_PROXY_TARGET.
 *
 * La configurazione è un oggetto (non una funzione) perché vitest.config.ts la estende
 * con mergeConfig, che non accetta la forma a funzione.
 */
export default defineConfig({
  plugins: [vue(), vueDevTools()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    proxy: {
      '/api': {
        target: process.env.VITE_API_PROXY_TARGET || 'http://nginx',
        changeOrigin: true,
      },
    },
  },
})
