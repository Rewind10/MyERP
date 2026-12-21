import { http } from '@/core/http/apiClient'
import { toListParams, type ListQuery, type Paginated } from '@/shared/types/pagination'
import type { Warehouse, WarehousePayload } from '../types/warehouses'

/** Massimo di elementi per pagina accettato dal back-end. */
const MAX_PER_PAGE = 100

/** Chiamate HTTP del modulo Magazzini (permesso manage-warehouses: solo admin). */
export const warehousesApi = {
  /** GET /warehouses: elenco paginato, filtrato e ordinato. */
  async list(query: ListQuery): Promise<Paginated<Warehouse>> {
    const { data } = await http.get<Paginated<Warehouse>>('/warehouses', {
      params: toListParams(query),
    })
    return data
  },

  /**
   * Tutti i magazzini ordinati per nome, per le liste di scelta (filtri, assegnazione
   * di un utente). I magazzini di una demo sono pochi: basta una pagina da 100.
   */
  async options(): Promise<Warehouse[]> {
    const page = await warehousesApi.list({
      page: 1,
      perPage: MAX_PER_PAGE,
      sort: 'name',
      filters: {},
    })
    return page.data
  },

  /** GET /warehouses/{id} */
  async get(id: number): Promise<Warehouse> {
    const { data } = await http.get<{ data: Warehouse }>(`/warehouses/${id}`)
    return data.data
  },

  /** POST /warehouses */
  async create(payload: WarehousePayload): Promise<Warehouse> {
    const { data } = await http.post<{ data: Warehouse }>('/warehouses', payload)
    return data.data
  },

  /** PUT /warehouses/{id} */
  async update(id: number, payload: WarehousePayload): Promise<Warehouse> {
    const { data } = await http.put<{ data: Warehouse }>(`/warehouses/${id}`, payload)
    return data.data
  },

  /** POST /warehouses/{id}/activate */
  async activate(id: number): Promise<Warehouse> {
    const { data } = await http.post<{ data: Warehouse }>(`/warehouses/${id}/activate`)
    return data.data
  },

  /**
   * POST /warehouses/{id}/deactivate
   *
   * @throws ApiError 409 warehouse_in_use se ha utenti attivi assegnati
   */
  async deactivate(id: number): Promise<Warehouse> {
    const { data } = await http.post<{ data: Warehouse }>(`/warehouses/${id}/deactivate`)
    return data.data
  },
}
