import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'

import { useAuthStore } from '@/modules/auth/stores/authStore'
import { useActivation } from '@/shared/composables/useActivation'
import { customersApi } from '../api/customersApi'
import type { Customer } from '../types/customers'

/** Azioni di navigazione offerte dal menu, diverse tra elenco e dettaglio. */
export interface CustomerMenuNavigation {
  /** Apre il dettaglio (solo dall'elenco). */
  open?: () => void
  /** Passa alla modifica. */
  edit: () => void
  /** Apre la scheda degli agent associati (solo admin). */
  agents: () => void
}

/**
 * Azioni su un customer condivise tra elenco e dettaglio, secondo il ruolo:
 * - tutti (admin e agent): dettaglio e modifica;
 * - solo admin: agent associati, attivazione e disattivazione (useActivation).
 *
 * @param onUpdated chiamata con il customer aggiornato dopo ogni azione riuscita
 */
export function useCustomerActions(onUpdated: (customer: Customer) => void) {
  const { t } = useI18n()
  const auth = useAuthStore()

  /** L'admin gestisce stato e agent associati; l'agent solo i dati. */
  const isAdmin = computed(() => auth.user?.role === 'admin')

  const activation = useActivation<Customer>({
    activate: customersApi.activate,
    deactivate: customersApi.deactivate,
    onUpdated,
    texts: () => ({
      activated: t('customers.activated'),
      deactivated: t('customers.deactivated'),
      confirmTitle: t('customers.confirmDeactivate.title'),
      confirmMessage: (c) => t('customers.confirmDeactivate.message', { name: c.business_name }),
    }),
  })

  /** Voci del menu a tre pallini di un customer. */
  function menuItems(customer: Customer, navigation: CustomerMenuNavigation): MenuItem[] {
    const items: MenuItem[] = [
      {
        label: t('common.actions.open'),
        icon: 'pi pi-eye',
        command: navigation.open,
        visible: navigation.open !== undefined,
      },
      { label: t('common.actions.edit'), icon: 'pi pi-pencil', command: navigation.edit },
    ]
    if (isAdmin.value) {
      items.push(
        { label: t('customers.agents.manage'), icon: 'pi pi-users', command: navigation.agents },
        { separator: true },
        activation.menuItem(customer),
      )
    }
    return items
  }

  return { isAdmin, menuItems }
}
