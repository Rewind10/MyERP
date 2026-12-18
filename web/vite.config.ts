import { readFileSync } from 'node:fs'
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
 * Con VITE_USE_POLLING=true (impostata nel docker-compose.yml) Vite controlla i file
 * a intervalli invece di attendere le notifiche del sistema: su Windows le modifiche
 * ai file delle cartelle condivise con Docker non vengono notificate ai container.
 *
 * __APP_VERSION__: versione dell'applicazione, letta da package.json (unica fonte)
 * e sostituita nel codice al momento della compilazione.
 *
 * La configurazione è un oggetto (non una funzione) perché vitest.config.ts la estende
 * con mergeConfig, che non accetta la forma a funzione.
 */
const packageJson = JSON.parse(
  readFileSync(new URL('./package.json', import.meta.url), 'utf-8'),
) as { version: string }

export default defineConfig({
  define: {
    __APP_VERSION__: JSON.stringify(packageJson.version),
  },
  plugins: [vue(), vueDevTools()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    watch: process.env.VITE_USE_POLLING === 'true' ? { usePolling: true, interval: 300 } : {},
    proxy: {
      '/api': {
        target: process.env.VITE_API_PROXY_TARGET || 'http://nginx',
        changeOrigin: true,
      },
    },
  },
})
