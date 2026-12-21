import type { RouteRecordRaw } from 'vue-router'

import type { UserRole } from '@/modules/auth/types/auth'

/** Ruoli che gestiscono utenti: su gestisce gli admin, admin gestisce agent e operator. */
const roles: UserRole[] = ['su', 'admin']

/**
 * Rotte del modulo Utenti: elenco, creazione e dettaglio.
 * Il dettaglio con ?edit=1 si apre in modalità modifica (voce "Modifica" del menu).
 */
export const usersRoutes: RouteRecordRaw[] = [
  {
    path: '/users',
    name: 'users',
    component: () => import('./pages/UsersPage.vue'),
    meta: { layout: 'app', roles, title: 'common.menu.users' },
  },
  {
    path: '/users/new',
    name: 'user-create',
    component: () => import('./pages/UserCreatePage.vue'),
    meta: { layout: 'app', roles, title: 'users.new', parent: 'users' },
  },
  {
    path: '/users/:id(\\d+)',
    name: 'user-detail',
    component: () => import('./pages/UserDetailPage.vue'),
    meta: { layout: 'app', roles, title: 'users.detail.title', parent: 'users' },
  },
]
