import type { RouteRecordRaw } from 'vue-router'

/**
 * Rotte del modulo Rifornimenti: elenco e dettaglio degli ordini, per admin, agent e
 * operator. Cosa si vede e cosa si può fare lo decide il back-end (visibilità e azioni).
 */
export const replenishmentRoutes: RouteRecordRaw[] = [
  {
    path: '/replenishment-orders',
    name: 'replenishment-orders',
    component: () => import('./pages/ReplenishmentOrdersPage.vue'),
    meta: {
      layout: 'app',
      roles: ['admin', 'agent', 'operator'],
      title: 'common.menu.replenishment',
    },
  },
  {
    path: '/replenishment-orders/:id(\\d+)',
    name: 'replenishment-order-detail',
    component: () => import('./pages/ReplenishmentOrderDetailPage.vue'),
    meta: {
      layout: 'app',
      roles: ['admin', 'agent', 'operator'],
      title: 'replenishment.detail.title',
      parent: 'replenishment-orders',
    },
  },
]
