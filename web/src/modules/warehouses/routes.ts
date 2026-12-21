import type { RouteRecordRaw } from 'vue-router'

/** Rotte del modulo Magazzini: riservato all'admin (sede centrale). */
export const warehousesRoutes: RouteRecordRaw[] = [
  {
    path: '/warehouses',
    name: 'warehouses',
    component: () => import('./pages/WarehousesPage.vue'),
    meta: { layout: 'app', roles: ['admin'], title: 'common.menu.warehouses' },
  },
]
