import type { RouteRecordRaw } from 'vue-router'

/** Rotte della sezione Impostazioni: riservata al super admin. */
export const settingsRoutes: RouteRecordRaw[] = [
  {
    path: '/settings',
    name: 'settings',
    component: () => import('./pages/SettingsPage.vue'),
    meta: { layout: 'app', roles: ['su'], title: 'common.menu.settings' },
  },
]
