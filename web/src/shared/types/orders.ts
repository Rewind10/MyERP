import type { RouteLocationRaw } from 'vue-router'

/**
 * Tipi comuni agli ordini (rifornimenti, prelievi), allineati alla forma comune delle API
 * (Core\Orders del back-end). Ogni modulo li specializza con i propri stati, azioni e limiti.
 * Le quantità sono stringhe con tre decimali ("12.500").
 */

/** Utente in forma ridotta (agent, autore di un passaggio). */
export interface OrderUser {
  id: number
  name: string | null
}

/** Articolo di una riga, con l'unità di misura. */
export interface OrderArticle {
  id: number
  sku: string
  name: string
  is_active: boolean
  unit: { code: string; decimals: number }
}

/** Riga dell'ordine con l'eventuale limite, la cui forma dipende dal tipo di ordine. */
export interface OrderLineBase<TLimit> {
  id: number
  article: OrderArticle | null
  quantity: string
  limit: TLimit | null
}

/** Limite di una riga come lo mostra la tabella delle righe. */
export interface LineLimitView {
  /** Quantità massima ammessa ("12.000"). */
  max: string
  /** Articolo non più ammesso nell'ordine (es. non più assegnato). */
  blocked?: boolean
  /** Dettaglio del limite per il suggerimento. */
  detail?: string
}

/** Articolo proponibile nella finestra delle righe. */
export interface OrderArticleOption {
  id: number
  label: string
  unit: { code: string; decimals: number }
  /** Indicazione sotto la quantità (es. quanto è ancora ordinabile). */
  hint?: string
}

/** Passaggio di stato dello storico. */
export interface StatusChange<TStatus extends string = string> {
  from: TStatus | null
  to: TStatus
  user: OrderUser | null
  note: string | null
  created_at: string
}

/** Campi comuni a tutti gli ordini (righe e storico solo nel dettaglio). */
export interface OrderBase<TStatus extends string, TAction extends string, TLimit> {
  id: number
  /** Assegnato all'invio; null per la bozza. */
  number: string | null
  status: TStatus
  agent: OrderUser
  warehouse: { id: number; name: string | null }
  notes: string | null
  rejection_reason: string | null
  lines_count: number | null
  submitted_at: string | null
  created_at: string | null
  updated_at: string | null
  /** Azioni consentite all'utente nello stato attuale (decise dal back-end). */
  actions: TAction[]
  lines?: OrderLineBase<TLimit>[]
  history?: StatusChange<TStatus>[]
}

/** Ordine generico, per i componenti condivisi. */
export type AnyOrder = OrderBase<string, string, unknown>

/** Aspetto dell'etichetta di uno stato. */
export interface OrderStatusStyle {
  severity: string
  icon: string
}

/** Aspetto del pulsante di un'azione dell'ordine. */
export interface OrderActionButton {
  action: string
  icon: string
  severity?: string
  variant?: string
}

/**
 * Configurazione di un tipo di ordine, passata ai componenti e ai componibili condivisi:
 * testi, aspetto degli stati, pulsanti, chiamate e rotte.
 */
export interface OrderConfig<TOrder extends AnyOrder = AnyOrder> {
  /** Radice delle traduzioni del modulo (es. "replenishment"): status.*, actions.*. */
  i18n: string
  /** Aspetto delle etichette per stato. */
  statusStyles: Record<string, OrderStatusStyle>
  /** Pulsanti delle azioni, nell'ordine in cui compaiono ("edit" non ha un pulsante). */
  buttons: OrderActionButton[]
  /** Azione che apre la finestra del motivo invece della conferma. */
  rejectAction: string
  /** Codice dell'errore di limite superato: dopo l'errore l'ordine si ricarica. */
  limitErrorCode: string
  /** Elenco degli ordini (dopo l'eliminazione della bozza). */
  listRoute: RouteLocationRaw
  /** Dettaglio di un ordine. */
  detailRoute: (id: number) => RouteLocationRaw
  api: {
    get: (id: number) => Promise<TOrder>
    remove: (id: number) => Promise<void>
    transition: (id: number, action: string, reason?: string | null) => Promise<TOrder>
  }
}

/** Operazioni sulla bozza di un ordine: ognuna restituisce l'ordine aggiornato. */
export interface OrderDraftApi<T> {
  addLine: (id: number, articleId: number, quantity: number) => Promise<T>
  updateLine: (id: number, lineId: number, quantity: number) => Promise<T>
  removeLine: (id: number, lineId: number) => Promise<T>
  updateNotes: (order: T, notes: string | null) => Promise<T>
}
