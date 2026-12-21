import type { RouteRecordRaw } from 'vue-router'

/**
 * Rotte del modulo Customer: elenco e dettaglio per admin e agent, creazione solo per l'agent.
 * Il dettaglio con ?edit=1 si apre in modifica, con ?tab=agents sugli agent associati (admin).
 */
export const customersRoutes: RouteRecordRaw[] = [
  {
    path: '/customers',
    name: 'customers',
    component: () => import('./pages/CustomersPage.vue'),
    meta: { layout: 'app', roles: ['admin', 'agent'], title: 'common.menu.customers' },
  },
  {
    path: '/customers/new',
    name: 'customer-create',
    component: () => import('./pages/CustomerCreatePage.vue'),
    meta: { layout: 'app', roles: ['agent'], title: 'customers.new', parent: 'customers' },
  },
  {
    path: '/customers/:id(\\d+)',
    name: 'customer-detail',
    component: () => import('./pages/CustomerDetailPage.vue'),
    meta: {
      layout: 'app',
      roles: ['admin', 'agent'],
      title: 'customers.detail.title',
      parent: 'customers',
    },
  },
]
