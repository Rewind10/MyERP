/**
 * Tipi del modulo Customer, allineati alle API (docs/api/endpoints.md, sezione Customer).
 */

/** Agent associato a un customer (presente nel dettaglio per l'admin). */
export interface CustomerAgent {
  id: number
  name: string
  is_active: boolean
  warehouse: { id: number; name: string | null } | null
}

/** Customer: destinatario degli ordini di prelievo. */
export interface Customer {
  id: number
  business_name: string
  /** Partita IVA, 11 cifre senza prefisso. */
  vat_number: string
  address: string
  postal_code: string
  city: string
  province: string
  email: string | null
  phone: string | null
  notes: string | null
  is_active: boolean
  agents_count?: number
  /** Solo per l'admin, nel dettaglio. */
  agents?: CustomerAgent[]
  created_at: string | null
}

/** Dati inviati in creazione e modifica. */
export interface CustomerPayload {
  business_name: string
  vat_number: string
  address: string
  postal_code: string
  city: string
  province: string
  email: string | null
  phone: string | null
  notes: string | null
}
