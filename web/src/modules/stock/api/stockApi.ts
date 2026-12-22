import { http } from '@/core/http/apiClient'
import { toListParams, type ListQuery, type Paginated } from '@/shared/types/pagination'
import type { AdjustmentPayload, StockLevel, StockMovement } from '../types/stock'

/**
 * Chiamate HTTP del modulo Giacenze.
 *
 * Visibilità decisa dal back-end: l'admin vede tutto, l'agent le proprie giacenze,
 * l'operator quelle del proprio hub. Le rettifiche sono riservate all'admin.
 */
export const stockApi = {
  /** GET /stock-levels: filtri location, warehouse_id, agent_id, article_id, search, out_of_stock. */
  async levels(query: ListQuery): Promise<Paginated<StockLevel>> {
    const { data } = await http.get<Paginated<StockLevel>>('/stock-levels', {
      params: toListParams(query),
    })
    return data
  },

  /** GET /stock-movements: filtri delle giacenze più type, reason, date_from, date_to. */
  async movements(query: ListQuery): Promise<Paginated<StockMovement>> {
    const { data } = await http.get<Paginated<StockMovement>>('/stock-movements', {
      params: toListParams(query),
    })
    return data
  },

  /**
   * POST /stock-adjustments: rettifica della sede con la quantità contata.
   * 409 adjustment_without_change o stock_below_reserved se la quantità non è ammessa.
   */
  async adjust(payload: AdjustmentPayload): Promise<StockMovement> {
    const { data } = await http.post<{ data: StockMovement }>('/stock-adjustments', payload)
    return data.data
  },
}
