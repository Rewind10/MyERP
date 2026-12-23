import type { OrderBase } from '@/shared/types/orders'

/**
 * Tipi del modulo Prelievi, allineati alle API (docs/api/endpoints.md, sezione Ordini di
 * prelievo). I campi comuni a tutti gli ordini sono in shared/types/orders.
 */

/** Stati dell'ordine, nell'ordine del flusso. */
export const PICKING_STATUSES = [
  'draft',
  'submitted',
  'in_preparation',
  'prepared',
  'shipped',
  'rejected',
] as const
export type PickingStatus = (typeof PICKING_STATUSES)[number]

/** Stati "in corso": merce impegnata, non ancora spedita. */
export const PICKING_IN_PROGRESS: PickingStatus[] = ['submitted', 'in_preparation', 'prepared']

/** Azioni che l'utente può eseguire sull'ordine nello stato attuale (decise dal back-end). */
export type PickingAction = 'edit' | 'delete' | 'submit' | 'start' | 'prepare' | 'ship' | 'reject'

/** Limite di una riga nella bozza: disponibile dell'agent nel suo hub. */
export interface PickingLimit {
  available: string
}

/** Cliente di destinazione con l'indirizzo di spedizione copiato nell'ordine. */
export interface PickingCustomer {
  id: number
  business_name: string
  address: string
  postal_code: string
  city: string
  province: string
}

/** Ordine di prelievo. */
export interface PickingOrder extends OrderBase<PickingStatus, PickingAction, PickingLimit> {
  customer: PickingCustomer
  started_at: string | null
  prepared_at: string | null
  shipped_at: string | null
  rejected_at: string | null
}
