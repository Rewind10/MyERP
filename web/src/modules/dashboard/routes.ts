import type { RouteRecordRaw } from 'vue-router'

/** Rotte della dashboard: aperta a tutti gli utenti autenticati. */
export const dashboardRoutes: RouteRecordRaw[] = [
  {
    path: '/',
    name: 'dashboard',
    component: () => import('./pages/DashboardPage.vue'),
    meta: { layout: 'app', title: 'common.menu.dashboard' },
  },
]
