import { createRouter, createWebHistory } from 'vue-router'

import { authRoutes } from '@/modules/auth/routes'
import { dashboardRoutes } from '@/modules/dashboard/routes'
import { settingsRoutes } from '@/modules/settings/routes'
import { useAuthStore } from '@/modules/auth/stores/authStore'

/**
 * Router dell'applicazione: unisce le rotte dei moduli e applica un'unica guardia.
 *
 * Regole della guardia (meta delle rotte, tipizzati in env.d.ts):
 * - prima navigazione: si attende il ripristino della sessione dal cookie;
 * - rotta pubblica (meta.public): sempre accessibile; il login rimanda alla dashboard
 *   se l'utente è già autenticato;
 * - rotta protetta senza sessione: rimando al login, con la pagina richiesta in "redirect";
 * - meta.roles presente e ruolo non incluso: rimando alla dashboard.
 */
export const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    ...authRoutes,
    ...dashboardRoutes,
    ...settingsRoutes,
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  await auth.initialize()

  if (to.meta.public) {
    return to.name === 'login' && auth.isAuthenticated ? { name: 'dashboard' } : true
  }

  if (!auth.isAuthenticated || !auth.user) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.roles && !to.meta.roles.includes(auth.user.role)) {
    return { name: 'dashboard' }
  }

  return true
})
