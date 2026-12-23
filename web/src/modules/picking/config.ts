import type { OrderConfig } from '@/shared/types/orders'
import { pickingApi } from './api/pickingApi'
import type { PickingOrder } from './types/picking'

/**
 * Configurazione degli ordini di prelievo per i componenti condivisi degli ordini:
 * testi (picking.*), aspetto degli stati, pulsanti, chiamate e rotte.
 */
export const pickingConfig: OrderConfig<PickingOrder> = {
  i18n: 'picking',
  statusStyles: {
    draft: { severity: 'secondary', icon: 'pi pi-pencil' },
    submitted: { severity: 'info', icon: 'pi pi-send' },
    in_preparation: { severity: 'warn', icon: 'pi pi-cog' },
    prepared: { severity: 'contrast', icon: 'pi pi-box' },
    shipped: { severity: 'success', icon: 'pi pi-truck' },
    rejected: { severity: 'danger', icon: 'pi pi-times-circle' },
  },
  buttons: [
    { action: 'delete', icon: 'pi pi-trash', severity: 'danger', variant: 'outlined' },
    { action: 'reject', icon: 'pi pi-times', severity: 'danger', variant: 'outlined' },
    { action: 'submit', icon: 'pi pi-send' },
    { action: 'start', icon: 'pi pi-play' },
    { action: 'prepare', icon: 'pi pi-box' },
    { action: 'ship', icon: 'pi pi-truck' },
  ],
  rejectAction: 'reject',
  limitErrorCode: 'picking_limit_exceeded',
  listRoute: { name: 'picking-orders' },
  detailRoute: (id) => ({ name: 'picking-order-detail', params: { id } }),
  api: { get: pickingApi.get, remove: pickingApi.remove, transition: pickingApi.transition },
}
