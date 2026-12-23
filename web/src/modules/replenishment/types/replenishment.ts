import type { OrderBase } from '@/shared/types/orders'

/**
 * Tipi del modulo Rifornimenti, allineati alle API (docs/api/endpoints.md, sezione
 * Ordini di rifornimento). I campi comuni a tutti gli ordini sono in shared/types/orders.
 */

/** Stati dell'ordine, nell'ordine del flusso. */
export const ORDER_STATUSES = [
  'draft',
  'submitted',
  'accepted',
  'shipped',
  'received',
  'rejected',
] as const
export type OrderStatus = (typeof ORDER_STATUSES)[number]

/** Stati "in corso": merce chiesta o in viaggio (contano nel limite dell'agent). */
export const IN_PROGRESS_STATUSES: OrderStatus[] = ['submitted', 'accepted', 'shipped']

/** Azioni che l'utente può eseguire sull'ordine nello stato attuale (decise dal back-end). */
export type OrderAction = 'edit' | 'delete' | 'submit' | 'accept' | 'reject' | 'ship' | 'receive'

/** Quanto è ancora ordinabile di un articolo (doppio limite). */
export interface LineLimit {
  /** Articolo assegnato all'agent e attivo. */
  orderable: boolean
  max_stock: string | null
  on_hand: string
  /** Ordini inviati, accettati e spediti. */
  incoming: string
  headquarters_available: string
  max_orderable: string
}

/** Ordine di rifornimento. */
export interface ReplenishmentOrder extends OrderBase<OrderStatus, OrderAction, LineLimit> {
  accepted_at: string | null
  rejected_at: string | null
  shipped_at: string | null
  received_at: string | null
}
