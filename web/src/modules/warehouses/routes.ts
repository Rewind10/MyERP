import type { RouteRecordRaw } from 'vue-router'

/**
 * Rotte del modulo Magazzini (solo admin): elenco, creazione e dettaglio.
 * Il dettaglio con ?edit=1 si apre in modalità modifica (voce "Modifica" del menu).
 */
export const warehousesRoutes: RouteRecordRaw[] = [
  {
    path: '/warehouses',
    name: 'warehouses',
    component: () => import('./pages/WarehousesPage.vue'),
    meta: { layout: 'app', roles: ['admin'], title: 'common.menu.warehouses' },
  },
  {
    path: '/warehouses/new',
    name: 'warehouse-create',
    component: () => import('./pages/WarehouseCreatePage.vue'),
    meta: { layout: 'app', roles: ['admin'], title: 'warehouses.new', parent: 'warehouses' },
  },
  {
    path: '/warehouses/:id(\\d+)',
    name: 'warehouse-detail',
    component: () => import('./pages/WarehouseDetailPage.vue'),
    meta: {
      layout: 'app',
      roles: ['admin'],
      title: 'warehouses.detail.title',
      parent: 'warehouses',
    },
  },
]
