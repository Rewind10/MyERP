import type { RouteRecordRaw } from 'vue-router'

/** Rotte del modulo di autenticazione. */
export const authRoutes: RouteRecordRaw[] = [
  {
    path: '/login',
    name: 'login',
    component: () => import('./pages/LoginPage.vue'),
    meta: { public: true, layout: 'auth' },
  },
]
