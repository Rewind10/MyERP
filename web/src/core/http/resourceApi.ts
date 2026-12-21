import { http } from './apiClient'
import { toListParams, type ListQuery, type Paginated } from '@/shared/types/pagination'

/**
 * Chiamate comuni a un'anagrafica REST che si attiva e disattiva (magazzini, articoli,
 * categorie, unità di misura…), secondo le convenzioni delle API (ADR 0015):
 *
 *     GET    {path}                 elenco paginato (filtri, ordinamento)
 *     GET    {path}/{id}            dettaglio
 *     POST   {path}                 creazione
 *     PUT    {path}/{id}            modifica
 *     POST   {path}/{id}/activate   attivazione
 *     POST   {path}/{id}/deactivate disattivazione
 *
 * Ogni modulo costruisce le proprie API a partire da qui e aggiunge solo ciò che è
 * specifico, senza ripetere le stesse chiamate.
 *
 * @typeParam T elemento restituito dalle API
 * @typeParam P dati inviati in creazione e modifica
 */
export function resourceApi<T, P>(path: string) {
  return {
    async list(query: ListQuery): Promise<Paginated<T>> {
      const { data } = await http.get<Paginated<T>>(path, { params: toListParams(query) })
      return data
    },
    async get(id: number): Promise<T> {
      const { data } = await http.get<{ data: T }>(`${path}/${id}`)
      return data.data
    },
    async create(payload: P): Promise<T> {
      const { data } = await http.post<{ data: T }>(path, payload)
      return data.data
    },
    async update(id: number, payload: P): Promise<T> {
      const { data } = await http.put<{ data: T }>(`${path}/${id}`, payload)
      return data.data
    },
    async activate(id: number): Promise<T> {
      const { data } = await http.post<{ data: T }>(`${path}/${id}/activate`)
      return data.data
    },
    async deactivate(id: number): Promise<T> {
      const { data } = await http.post<{ data: T }>(`${path}/${id}/deactivate`)
      return data.data
    },
  }
}

/** Massimo di elementi per pagina accettato dal back-end. */
export const MAX_PER_PAGE = 100

/** Prima pagina più grande possibile: per le liste di scelta (anagrafiche piccole della demo). */
export function allItems(sort: string, filters: Record<string, string> = {}): ListQuery {
  return { page: 1, perPage: MAX_PER_PAGE, sort, filters }
}
