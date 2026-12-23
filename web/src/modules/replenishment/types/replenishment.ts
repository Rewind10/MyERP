import type { StockArticle, StockUser } from '@/modules/stock/types/stock'

/**
 * Tipi del modulo Rifornimenti, allineati alle API (docs/api/endpoints.md, sezione
 * Ordini di rifornimento). Le quantità sono stringhe con tre decimali ("12.500").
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

/** Riga dell'ordine. */
export interface OrderLine {
  id: number
  article: StockArticle | null
  quantity: string
  /** Presente finché l'ordine è in bozza o inviato. */
  limit: LineLimit | null
}

/** Passaggio di stato dello storico. */
export interface StatusChange {
  from: OrderStatus | null
  to: OrderStatus
  user: StockUser | null
  note: string | null
  created_at: string
}

/** Ordine di rifornimento (righe e storico solo nel dettaglio). */
export interface ReplenishmentOrder {
  id: number
  /** Assegnato all'invio; null per la bozza. */
  number: string | null
  status: OrderStatus
  agent: StockUser
  warehouse: { id: number; name: string | null }
  notes: string | null
  rejection_reason: string | null
  lines_count: number | null
  submitted_at: string | null
  accepted_at: string | null
  rejected_at: string | null
  shipped_at: string | null
  received_at: string | null
  created_at: string | null
  updated_at: string | null
  actions: OrderAction[]
  lines?: OrderLine[]
  history?: StatusChange[]
}

/** Riga del dettaglio dell'errore replenishment_limit_exceeded. */
export interface LimitViolation extends LineLimit {
  article_id: number
  requested: string
}
