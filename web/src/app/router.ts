import { createRouter, createWebHistory } from 'vue-router'

import { aboutRoutes } from '@/modules/about/routes'
import { authRoutes } from '@/modules/auth/routes'
import { catalogRoutes } from '@/modules/catalog/routes'
import { customersRoutes } from '@/modules/customers/routes'
import { dashboardRoutes } from '@/modules/dashboard/routes'
import { pickingRoutes } from '@/modules/picking/routes'
import { replenishmentRoutes } from '@/modules/replenishment/routes'
import { settingsRoutes } from '@/modules/settings/routes'
import { stockRoutes } from '@/modules/stock/routes'
import { usersRoutes } from '@/modules/users/routes'
import { warehousesRoutes } from '@/modules/warehouses/routes'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import { setPageTitle } from '@/core/navigation/pageTitle'

/**
 * Router dell'applicazione: unisce le rotte dei moduli e applica un'unica guardia.
 *
 * Regole della guardia (meta delle rotte, tipizzati in env.d.ts):
 * - prima navigazione: si attende il ripristino della sessione dal cookie;
 * - rotta pubblica (meta.public): sempre accessibile; il login rimanda alla dashboard
 *   se l'utente è già autenticato;
 * - rotta protetta senza sessione: rimando al login, con la pagina richiesta in "redirect";
 * - password temporanea (must_change_password): ogni rotta rimanda al cambio password,
 *   che è anche l'unica che il back-end consente (middleware EnsurePasswordChanged);
 * - meta.roles presente e ruolo non incluso: rimando alla dashboard.
 */
export const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    ...authRoutes,
    ...dashboardRoutes,
    ...settingsRoutes,
    ...usersRoutes,
    ...warehousesRoutes,
    ...catalogRoutes,
    ...stockRoutes,
    ...replenishmentRoutes,
    ...pickingRoutes,
    ...customersRoutes,
    ...aboutRoutes,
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

  if (auth.user.must_change_password && to.name !== 'change-password') {
    return { name: 'change-password', query: { redirect: to.fullPath } }
  }

  if (to.meta.roles && !to.meta.roles.includes(auth.user.role)) {
    return { name: 'dashboard' }
  }

  return true
})

// Il titolo dinamico del percorso appartiene alla pagina che lo ha impostato:
// a ogni cambio di pagina si azzera e la nuova pagina, se serve, imposta il proprio.
// Si confronta il percorso senza query: filtri e modalità di modifica non cambiano pagina.
router.afterEach((to, from) => {
  if (to.path !== from.path) {
    setPageTitle(null)
  }
})
