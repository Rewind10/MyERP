import type { RouteLocationRaw } from 'vue-router'

import type { UserRole } from '@/modules/auth/types/auth'

/** Voce del menu principale. */
export interface NavigationItem {
  /** Chiave di traduzione dell'etichetta. */
  label: string
  /** Icona PrimeIcons. */
  icon: string
  to: RouteLocationRaw
  /** Ruoli che vedono la voce; se assente la vedono tutti. */
  roles?: UserRole[]
}

/** Gruppo di voci del menu, con un titolo. */
export interface NavigationGroup {
  /** Chiave di traduzione del titolo del gruppo. */
  label: string
  items: NavigationItem[]
}

/**
 * Menu principale dell'area riservata, diviso in gruppi.
 * Le voci dei moduli verranno aggiunte qui man mano che i moduli saranno sviluppati.
 */
export const navigation: NavigationGroup[] = [
  {
    label: 'common.menu.groups.general',
    items: [{ label: 'common.menu.dashboard', icon: 'pi pi-home', to: { name: 'dashboard' } }],
  },
  {
    label: 'common.menu.groups.registry',
    items: [
      {
        label: 'common.menu.users',
        icon: 'pi pi-users',
        to: { name: 'users' },
        roles: ['su', 'admin'],
      },
      {
        label: 'common.menu.customers',
        icon: 'pi pi-briefcase',
        to: { name: 'customers' },
        roles: ['admin', 'agent'],
      },
      {
        label: 'common.menu.warehouses',
        icon: 'pi pi-building',
        to: { name: 'warehouses' },
        roles: ['admin'],
      },
    ],
  },
  {
    label: 'common.menu.groups.catalog',
    items: [
      {
        label: 'common.menu.articles',
        icon: 'pi pi-box',
        to: { name: 'articles' },
        roles: ['admin'],
      },
      {
        label: 'common.menu.categories',
        icon: 'pi pi-tags',
        to: { name: 'categories' },
        roles: ['admin'],
      },
      {
        label: 'common.menu.units',
        icon: 'pi pi-calculator',
        to: { name: 'units' },
        roles: ['admin'],
      },
      {
        label: 'common.menu.myArticles',
        icon: 'pi pi-box',
        to: { name: 'my-articles' },
        roles: ['agent'],
      },
    ],
  },
  {
    label: 'common.menu.groups.warehouse',
    items: [
      {
        label: 'common.menu.stockLevels',
        icon: 'pi pi-warehouse',
        to: { name: 'stock-levels' },
        roles: ['admin', 'operator'],
      },
      {
        label: 'common.menu.stockMovements',
        icon: 'pi pi-history',
        to: { name: 'stock-movements' },
        roles: ['admin'],
      },
    ],
  },
  {
    label: 'common.menu.groups.orders',
    items: [
      {
        label: 'common.menu.replenishment',
        icon: 'pi pi-truck',
        to: { name: 'replenishment-orders' },
        roles: ['admin', 'agent', 'operator'],
      },
      {
        label: 'common.menu.picking',
        icon: 'pi pi-send',
        to: { name: 'picking-orders' },
        roles: ['admin', 'agent', 'operator'],
      },
    ],
  },
  {
    label: 'common.menu.groups.administration',
    items: [
      { label: 'common.menu.settings', icon: 'pi pi-cog', to: { name: 'settings' }, roles: ['su'] },
    ],
  },
]

/** Gruppi e voci visibili per un ruolo; i gruppi senza voci visibili vengono omessi. */
export function navigationFor(role: UserRole): NavigationGroup[] {
  return navigation
    .map((group) => ({
      ...group,
      items: group.items.filter((item) => !item.roles || item.roles.includes(role)),
    }))
    .filter((group) => group.items.length > 0)
}
