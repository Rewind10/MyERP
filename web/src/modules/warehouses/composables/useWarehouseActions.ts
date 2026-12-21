import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'

import { useActivation } from '@/shared/composables/useActivation'
import { warehousesApi } from '../api/warehousesApi'
import type { Warehouse } from '../types/warehouses'

/** Azioni di navigazione offerte dal menu, diverse tra elenco e dettaglio. */
export interface WarehouseMenuNavigation {
  /** Apre il dettaglio (solo dall'elenco). */
  open?: () => void
  /** Passa alla modifica. */
  edit: () => void
}

/**
 * Azioni su un magazzino condivise tra la pagina "Magazzini" e il dettaglio:
 * attivazione e disattivazione (useActivation) e voci del menu a tre pallini.
 * Un magazzino con utenti attivi non si disattiva: il back-end risponde 409
 * e il messaggio indica quanti utenti sono assegnati.
 *
 * @param onUpdated chiamata con il magazzino aggiornato dopo ogni azione riuscita
 */
export function useWarehouseActions(onUpdated: (warehouse: Warehouse) => void) {
  const { t } = useI18n()

  const activation = useActivation<Warehouse>({
    activate: warehousesApi.activate,
    deactivate: warehousesApi.deactivate,
    onUpdated,
    texts: () => ({
      activated: t('warehouses.activated'),
      deactivated: t('warehouses.deactivated'),
      confirmTitle: t('warehouses.confirmDeactivate.title'),
      confirmMessage: (w) => t('warehouses.confirmDeactivate.message', { name: w.name }),
    }),
  })

  /** Voci del menu a tre pallini di un magazzino. */
  function menuItems(warehouse: Warehouse, navigation: WarehouseMenuNavigation): MenuItem[] {
    return [
      {
        label: t('common.actions.open'),
        icon: 'pi pi-eye',
        command: navigation.open,
        visible: navigation.open !== undefined,
      },
      { label: t('common.actions.edit'), icon: 'pi pi-pencil', command: navigation.edit },
      { separator: true },
      activation.menuItem(warehouse),
    ]
  }

  return { toggleActive: activation.toggleActive, menuItems }
}
