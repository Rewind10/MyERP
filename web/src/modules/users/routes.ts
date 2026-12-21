import type { RouteRecordRaw } from 'vue-router'

/** Rotte del modulo Utenti: su gestisce gli admin, admin gestisce agent e operator. */
export const usersRoutes: RouteRecordRaw[] = [
  {
    path: '/users',
    name: 'users',
    component: () => import('./pages/UsersPage.vue'),
    meta: { layout: 'app', roles: ['su', 'admin'], title: 'common.menu.users' },
  },
]
