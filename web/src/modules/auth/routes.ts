import type { RouteRecordRaw } from 'vue-router'

/** Rotte del modulo di autenticazione. */
export const authRoutes: RouteRecordRaw[] = [
  {
    path: '/login',
    name: 'login',
    component: () => import('./pages/LoginPage.vue'),
    meta: { public: true, layout: 'auth' },
  },
  {
    // Raggiungibile dal menu utente e, con una password temporanea, obbligatoria:
    // la guardia del router vi rimanda ogni altra navigazione.
    path: '/change-password',
    name: 'change-password',
    component: () => import('./pages/ChangePasswordPage.vue'),
    meta: { layout: 'auth' },
  },
]
