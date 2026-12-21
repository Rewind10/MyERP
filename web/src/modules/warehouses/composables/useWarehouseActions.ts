import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'

import { errorMessage } from '@/core/http/errorMessage'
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
 * attivazione e disattivazione (con conferma) e voci del menu a tre pallini.
 * Un magazzino con utenti attivi non si disattiva: il back-end risponde 409
 * e il messaggio indica quanti utenti sono assegnati.
 *
 * @param onUpdated chiamata con il magazzino aggiornato dopo ogni azione riuscita
 */
export function useWarehouseActions(onUpdated: (warehouse: Warehouse) => void) {
  const { t, te } = useI18n()
  const toast = useToast()
  const confirm = useConfirm()

  async function run(
    warehouse: Warehouse,
    action: () => Promise<Warehouse>,
    success: string,
  ): Promise<void> {
    try {
      onUpdated(await action())
      toast.add({ severity: 'success', summary: success, life: 3000 })
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
    }
  }

  /** Attiva o disattiva un magazzino; la disattivazione chiede conferma. */
  function toggleActive(warehouse: Warehouse): void {
    if (!warehouse.is_active) {
      run(warehouse, () => warehousesApi.activate(warehouse.id), t('warehouses.activated'))
      return
    }
    confirm.require({
      header: t('warehouses.confirmDeactivate.title'),
      message: t('warehouses.confirmDeactivate.message', { name: warehouse.name }),
      icon: 'pi pi-exclamation-triangle',
      acceptProps: { label: t('common.actions.deactivate'), severity: 'danger' },
      rejectProps: {
        label: t('common.actions.cancel'),
        severity: 'secondary',
        variant: 'outlined',
      },
      accept: () =>
        run(warehouse, () => warehousesApi.deactivate(warehouse.id), t('warehouses.deactivated')),
    })
  }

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
      warehouse.is_active
        ? {
            label: t('common.actions.deactivate'),
            icon: 'pi pi-ban',
            danger: true,
            command: () => toggleActive(warehouse),
          }
        : {
            label: t('common.actions.activate'),
            icon: 'pi pi-replay',
            command: () => toggleActive(warehouse),
          },
    ]
  }

  return { toggleActive, menuItems }
}
