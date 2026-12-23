import type { RouteRecordRaw } from 'vue-router'

/**
 * Rotte del modulo Prelievi: elenco e dettaglio degli ordini, per admin (consultazione),
 * agent e operator. Cosa si vede e cosa si può fare lo decide il back-end.
 */
export const pickingRoutes: RouteRecordRaw[] = [
  {
    path: '/picking-orders',
    name: 'picking-orders',
    component: () => import('./pages/PickingOrdersPage.vue'),
    meta: { layout: 'app', roles: ['admin', 'agent', 'operator'], title: 'common.menu.picking' },
  },
  {
    path: '/picking-orders/:id(\\d+)',
    name: 'picking-order-detail',
    component: () => import('./pages/PickingOrderDetailPage.vue'),
    meta: {
      layout: 'app',
      roles: ['admin', 'agent', 'operator'],
      title: 'picking.detail.title',
      parent: 'picking-orders',
    },
  },
]
