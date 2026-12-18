import type { App } from 'vue'
import PrimeVue from 'primevue/config'
import Aura from '@primeuix/themes/aura'

/**
 * Installazione di PrimeVue 4 con il tema Aura (ADR 0014).
 *
 * - darkModeSelector: la modalità scura si attiva con la classe "app-dark" su <html>
 *   (gestita da src/core/theme/useTheme.ts), non in base alle preferenze del sistema.
 * - cssLayer: gli stili di PrimeVue stanno in un layer CSS dedicato, così gli stili
 *   dell'applicazione hanno sempre la precedenza senza bisogno di !important.
 *
 * PrimeVue resta alla serie 4 (licenza MIT): dalla 5 la licenza è cambiata.
 */
export function installPrimeVue(app: App): void {
  app.use(PrimeVue, {
    theme: {
      preset: Aura,
      options: {
        darkModeSelector: '.app-dark',
        cssLayer: {
          name: 'primevue',
          order: 'primevue, app',
        },
      },
    },
  })
}
