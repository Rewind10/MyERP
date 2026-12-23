import type { OrderConfig } from '@/shared/types/orders'
import { replenishmentApi } from './api/replenishmentApi'
import type { ReplenishmentOrder } from './types/replenishment'

/**
 * Configurazione degli ordini di rifornimento per i componenti condivisi degli ordini:
 * testi (replenishment.*), aspetto degli stati, pulsanti, chiamate e rotte.
 */
export const replenishmentConfig: OrderConfig<ReplenishmentOrder> = {
  i18n: 'replenishment',
  statusStyles: {
    draft: { severity: 'secondary', icon: 'pi pi-pencil' },
    submitted: { severity: 'info', icon: 'pi pi-send' },
    accepted: { severity: 'warn', icon: 'pi pi-check' },
    shipped: { severity: 'contrast', icon: 'pi pi-truck' },
    received: { severity: 'success', icon: 'pi pi-check-circle' },
    rejected: { severity: 'danger', icon: 'pi pi-times-circle' },
  },
  buttons: [
    { action: 'delete', icon: 'pi pi-trash', severity: 'danger', variant: 'outlined' },
    { action: 'reject', icon: 'pi pi-times', severity: 'danger', variant: 'outlined' },
    { action: 'submit', icon: 'pi pi-send' },
    { action: 'accept', icon: 'pi pi-check' },
    { action: 'ship', icon: 'pi pi-truck' },
    { action: 'receive', icon: 'pi pi-box' },
  ],
  rejectAction: 'reject',
  limitErrorCode: 'replenishment_limit_exceeded',
  listRoute: { name: 'replenishment-orders' },
  detailRoute: (id) => ({ name: 'replenishment-order-detail', params: { id } }),
  api: {
    get: replenishmentApi.get,
    remove: replenishmentApi.remove,
    transition: replenishmentApi.transition,
  },
}
