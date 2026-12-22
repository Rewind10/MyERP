import { useRouter } from 'vue-router'

import { useSplashStore } from '@/core/splash/splashStore'
import { useAuthStore } from '../stores/authStore'

/**
 * Logout dell'utente con la schermata di avvio: chiude la sessione sul back-end (la
 * sessione locale si pulisce anche se la chiamata fallisce) e torna alla pagina di login.
 * Unico punto per tutte le pagine che offrono l'uscita (menu utente, cambio password).
 */
export function useLogout() {
  const router = useRouter()
  const auth = useAuthStore()
  const splash = useSplashStore()

  /** Esegue il logout e porta alla pagina di login. */
  async function logout(): Promise<void> {
    await splash.run('logout', async () => {
      await auth.logout().catch(() => undefined)
      await router.push({ name: 'login' })
    })
  }

  return { logout }
}
