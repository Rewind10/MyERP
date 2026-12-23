import type { StockQuantities } from '@/modules/stock/types/stock'

/**
 * Tipi del modulo Catalogo, allineati alle API (docs/api/endpoints.md, sezione Catalogo).
 */

/** Categoria degli articoli. */
export interface Category {
  id: number
  name: string
  description: string | null
  is_active: boolean
  /** Presente negli elenchi. */
  articles_count?: number
  created_at: string | null
}

/** Dati inviati in creazione e modifica di una categoria. */
export interface CategoryPayload {
  name: string
  description: string | null
}

/** Unità di misura; `decimals` sono le cifre decimali ammesse nelle quantità. */
export interface Unit {
  id: number
  code: string
  name: string
  decimals: number
  is_active: boolean
  /** Presente negli elenchi: se maggiore di zero i decimali non sono modificabili. */
  articles_count?: number
  created_at: string | null
}

/** Dati inviati in creazione e modifica di un'unità di misura. */
export interface UnitPayload {
  code: string
  name: string
  decimals: number
}

/** Articolo del catalogo, con categoria e unità di misura. */
export interface Article {
  id: number
  sku: string
  name: string
  description: string | null
  category: { id: number; name: string }
  unit: { id: number; code: string; name: string; decimals: number }
  /** EAN-13, facoltativo. */
  barcode: string | null
  is_active: boolean
  /** Numero di agent a cui è assegnato. */
  assignments_count?: number
  /** Giacenza, impegnato e disponibile della sede centrale. */
  headquarters_stock: StockQuantities
  created_at: string | null
}

/** Dati inviati in creazione e modifica di un articolo. */
export interface ArticlePayload {
  sku: string
  name: string
  description: string | null
  category_id: number
  unit_id: number
  barcode: string | null
}

/** Assegnazione di un articolo a un agent, con la giacenza massima. */
export interface Assignment {
  id: number
  article: {
    id: number
    sku: string
    name: string
    is_active: boolean
    category: string
    unit: { code: string; decimals: number }
  }
  agent: {
    id: number
    name: string | null
    is_active: boolean | null
    warehouse: { id: number; name: string | null } | null
  }
  /** Decimale come stringa con tre cifre ("50.000"), per non perdere precisione. */
  max_stock: string
  /** Giacenza dell'agent nel suo hub (zero se non ne ha ancora). */
  stock: StockQuantities
  /** Merce in arrivo con gli ordini di rifornimento inviati, accettati e spediti. */
  incoming: string
  updated_at: string | null
}

/** Dati inviati in creazione di un'assegnazione. */
export interface AssignmentPayload {
  article_id: number
  agent_id: number
  max_stock: number
}
