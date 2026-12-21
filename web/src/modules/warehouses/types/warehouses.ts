/**
 * Tipi del modulo Magazzini, allineati alle API (docs/api/endpoints.md, sezione Magazzini).
 */

/** Magazzino come restituito dalle API. */
export interface Warehouse {
  id: number
  code: string
  name: string
  address: string
  city: string
  /** Sigla della provincia, due lettere maiuscole. */
  province: string
  is_active: boolean
  /** Data di creazione in formato ISO 8601. */
  created_at: string | null
}

/** Dati inviati in creazione e modifica. */
export interface WarehousePayload {
  code: string
  name: string
  address: string
  city: string
  province: string
}
