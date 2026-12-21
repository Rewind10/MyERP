import type { App } from 'vue'
import PrimeVue from 'primevue/config'
import Aura from '@primeuix/themes/aura'
import ConfirmationService from 'primevue/confirmationservice'
import ToastService from 'primevue/toastservice'
import { it } from 'primelocale/js/it.js'
import Tooltip from 'primevue/tooltip'

/**
 * Installazione di PrimeVue 4 con il tema Aura (ADR 0014).
 *
 * - darkModeSelector: la modalità scura si attiva con la classe "app-dark" su <html>
 *   (gestita da src/core/theme/useTheme.ts), non in base alle preferenze del sistema.
 * - cssLayer: gli stili di PrimeVue stanno in un layer CSS dedicato, così gli stili
 *   dell'applicazione hanno sempre la precedenza senza bisogno di !important.
 *
 * PrimeVue resta alla serie 4 (licenza MIT): dalla 5 la licenza è cambiata.
 * - locale: testi interni dei componenti (calendario, paginatore, filtri…) in italiano,
 *   dal pacchetto primelocale; i testi dell'applicazione restano in vue-i18n.
 * - ToastService abilita i messaggi di conferma (useToast), mostrati da <Toast> in App.vue;
 *   ConfirmationService le richieste di conferma (useConfirm), mostrate da <ConfirmDialog>.
 * - La direttiva v-tooltip mostra i suggerimenti (es. voci del menu compresso).
 */
export function installPrimeVue(app: App): void {
  app.use(PrimeVue, {
    locale: it,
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
  app.use(ToastService)
  app.use(ConfirmationService)
  app.directive('tooltip', Tooltip)
}
