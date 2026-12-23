/**
 * Tipi del modulo Giacenze, allineati alle API (docs/api/endpoints.md, sezione Giacenze e movimenti).
 *
 * Le quantità sono stringhe con tre decimali ("12.500") per non perdere precisione:
 * si formattano con useQuantity secondo i decimali dell'unità di misura.
 */

/** Giacenza, impegnato e disponibile (giacenza − impegnato) di un'ubicazione. */
export interface StockQuantities {
  on_hand: string
  reserved: string
  available: string
}

/** Ubicazione: sede centrale o hub (suddiviso per agent). */
export type StockLocation = 'headquarters' | 'hub'

/** Articolo come riportato da giacenze e movimenti. */
export interface StockArticle {
  id: number
  sku: string
  name: string
  is_active: boolean
  unit: { code: string; decimals: number }
}

/** Hub in forma ridotta. */
export interface StockWarehouse {
  id: number
  code: string
  name: string
}

/** Utente in forma ridotta (agent della giacenza o autore del movimento). */
export interface StockUser {
  id: number
  name: string | null
}

/** Giacenza di un articolo in un'ubicazione. */
export interface StockLevel extends StockQuantities {
  id: number
  location: StockLocation
  article: StockArticle | null
  warehouse: StockWarehouse | null
  agent: StockUser | null
  updated_at: string | null
}

/** Tipi di movimento disponibili. */
export const MOVEMENT_TYPES = [
  'initial_load',
  'adjustment',
  'replenishment_reserved',
  'replenishment_shipped',
  'replenishment_received',
  'picking_reserved',
  'picking_released',
  'picking_shipped',
] as const
export type MovementType = (typeof MOVEMENT_TYPES)[number]

/** Causali della rettifica inventariale; con "other" la nota è obbligatoria. */
export const ADJUSTMENT_REASONS = [
  'physical_count',
  'damaged',
  'lost',
  'recording_error',
  'other',
] as const
export type AdjustmentReason = (typeof ADJUSTMENT_REASONS)[number]

/** Movimento di magazzino. */
export interface StockMovement {
  id: number
  type: MovementType
  reason: AdjustmentReason | null
  location: StockLocation
  article: StockArticle | null
  warehouse: StockWarehouse | null
  agent: StockUser | null
  /** Variazioni con segno ("-5.000"). */
  on_hand_change: string
  reserved_change: string
  on_hand_after: string
  note: string | null
  user: StockUser | null
  created_at: string
}

/** Dati inviati per una rettifica inventariale della sede. */
export interface AdjustmentPayload {
  article_id: number
  counted_quantity: number
  reason: AdjustmentReason
  note: string | null
}
