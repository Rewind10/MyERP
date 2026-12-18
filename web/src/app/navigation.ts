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

/**
 * Menu principale dell'area riservata.
 * Le voci dei moduli verranno aggiunte qui man mano che i moduli saranno sviluppati.
 */
export const navigation: NavigationItem[] = [
  { label: 'common.menu.dashboard', icon: 'pi pi-home', to: { name: 'dashboard' } },
]

/** Voci visibili per un ruolo. */
export function navigationFor(role: UserRole): NavigationItem[] {
  return navigation.filter((item) => !item.roles || item.roles.includes(role))
}
