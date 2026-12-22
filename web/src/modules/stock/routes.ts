import type { RouteRecordRaw } from 'vue-router'

/**
 * Rotte del modulo Giacenze.
 *
 * - Giacenze: admin (sede e hub) e operator (solo il proprio hub, in sola lettura);
 * - Movimenti: admin.
 * L'agent vede le proprie giacenze in "I miei articoli" (modulo Catalogo).
 */
export const stockRoutes: RouteRecordRaw[] = [
  {
    path: '/stock-levels',
    name: 'stock-levels',
    component: () => import('./pages/StockLevelsPage.vue'),
    meta: { layout: 'app', roles: ['admin', 'operator'], title: 'common.menu.stockLevels' },
  },
  {
    path: '/stock-movements',
    name: 'stock-movements',
    component: () => import('./pages/StockMovementsPage.vue'),
    meta: { layout: 'app', roles: ['admin'], title: 'common.menu.stockMovements' },
  },
]
