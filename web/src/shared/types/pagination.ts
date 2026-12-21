/**
 * Tipi degli elenchi paginati restituiti dalle API (ADR 0015):
 *
 *     { "data": [...], "links": {...}, "meta": { "current_page", "per_page", "total", "last_page" } }
 *
 * I parametri di un elenco seguono le convenzioni di spatie/laravel-query-builder:
 * `page`, `per_page`, `sort` (prefisso "-" per l'ordine decrescente) e `filter[nome]`.
 */

/** Dati di paginazione di una risposta. */
export interface PaginationMeta {
  current_page: number
  per_page: number
  total: number
  last_page: number
}

/** Pagina di un elenco. */
export interface Paginated<T> {
  data: T[]
  meta: PaginationMeta
}

/** Stato di un elenco: pagina, elementi per pagina, ordinamento e filtri attivi. */
export interface ListQuery {
  page: number
  perPage: number
  /** Campo di ordinamento, con "-" davanti per l'ordine decrescente; null = ordine predefinito. */
  sort: string | null
  /** Filtri attivi; i filtri vuoti non compaiono. */
  filters: Record<string, string>
}

/**
 * Converte lo stato di un elenco nei parametri della richiesta HTTP.
 * Esempio: { page: 2, perPage: 25, sort: '-name', filters: { role: 'agent' } }
 * → { page: 2, per_page: 25, sort: '-name', 'filter[role]': 'agent' }
 */
export function toListParams(query: ListQuery): Record<string, string | number> {
  const params: Record<string, string | number> = { page: query.page, per_page: query.perPage }
  if (query.sort) {
    params.sort = query.sort
  }
  for (const [key, value] of Object.entries(query.filters)) {
    params[`filter[${key}]`] = value
  }
  return params
}
