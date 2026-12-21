import { createApp } from 'vue'
import { createPinia } from 'pinia'

import '@fontsource-variable/geist'
import 'primeicons/primeicons.css'
import '@/assets/styles/main.scss'

import App from './App.vue'
import { router } from './router'
import { i18n } from './i18n'
import { installPrimeVue } from './primevue'
import { initTheme } from '@/core/theme/useTheme'
import { setRefreshHandler } from '@/core/http/apiClient'
import { emitSessionExpired, onSessionExpired } from '@/core/auth/sessionEvents'
import { useAuthStore } from '@/modules/auth/stores/authStore'

/**
 * Avvio dell'applicazione.
 *
 * Ordine:
 * 1. plugin (Pinia, router, i18n, PrimeVue);
 * 2. tema salvato, applicato prima del mount per evitare cambi di colore visibili;
 * 3. collegamento tra client HTTP e sessione: su un 401 il client chiede il rinnovo
 *    allo store; se la sessione scade l'utente torna al login;
 * 4. mount.
 */
const app = createApp(App)

app.use(createPinia())
app.use(router)
app.use(i18n)
installPrimeVue(app)

initTheme()

const auth = useAuthStore()

setRefreshHandler(async () => {
  try {
    await auth.refresh()
    return true
  } catch {
    auth.clearSession()
    emitSessionExpired()
    return false
  }
})

/** Riporta l'utente al login conservando la pagina in cui si trovava. */
function goToLogin(): void {
  const current = router.currentRoute.value
  if (current.name !== 'login') {
    router.push({ name: 'login', query: { redirect: current.fullPath } })
  }
}

onSessionExpired(goToLogin)

app.mount('#app')
