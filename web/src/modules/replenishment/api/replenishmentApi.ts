import { http } from '@/core/http/apiClient'
import { toListParams, type ListQuery, type Paginated } from '@/shared/types/pagination'
import type { ReplenishmentOrder } from '../types/replenishment'

/** Passaggi di stato disponibili come endpoint POST /replenishment-orders/{id}/<passaggio>. */
export type OrderTransition = 'submit' | 'accept' | 'reject' | 'ship' | 'receive'

/**
 * Chiamate HTTP del modulo Rifornimenti. Visibilità e azioni consentite le decide il
 * back-end; ogni modifica restituisce il dettaglio aggiornato dell'ordine.
 */
export const replenishmentApi = {
  /** GET /replenishment-orders: filtri status, agent_id, warehouse_id, search, date_from, date_to. */
  async list(query: ListQuery): Promise<Paginated<ReplenishmentOrder>> {
    const { data } = await http.get<Paginated<ReplenishmentOrder>>('/replenishment-orders', {
      params: toListParams(query),
    })
    return data
  },

  /** GET /replenishment-orders/{id}: dettaglio con righe, limiti e storico. */
  async get(id: number): Promise<ReplenishmentOrder> {
    const { data } = await http.get<{ data: ReplenishmentOrder }>(`/replenishment-orders/${id}`)
    return data.data
  },

  /** POST /replenishment-orders: nuova bozza (409 draft_already_exists con l'id esistente). */
  async createDraft(): Promise<ReplenishmentOrder> {
    const { data } = await http.post<{ data: ReplenishmentOrder }>('/replenishment-orders', {})
    return data.data
  },

  /** PUT /replenishment-orders/{id}: note della bozza. */
  async updateNotes(id: number, notes: string | null): Promise<ReplenishmentOrder> {
    const { data } = await http.put<{ data: ReplenishmentOrder }>(`/replenishment-orders/${id}`, {
      notes,
    })
    return data.data
  },

  /** DELETE /replenishment-orders/{id}: eliminazione della bozza. */
  async remove(id: number): Promise<void> {
    await http.delete(`/replenishment-orders/${id}`)
  },

  /** POST /replenishment-orders/{id}/lines */
  async addLine(id: number, articleId: number, quantity: number): Promise<ReplenishmentOrder> {
    const { data } = await http.post<{ data: ReplenishmentOrder }>(
      `/replenishment-orders/${id}/lines`,
      { article_id: articleId, quantity },
    )
    return data.data
  },

  /** PUT /replenishment-orders/{id}/lines/{lineId} */
  async updateLine(id: number, lineId: number, quantity: number): Promise<ReplenishmentOrder> {
    const { data } = await http.put<{ data: ReplenishmentOrder }>(
      `/replenishment-orders/${id}/lines/${lineId}`,
      { quantity },
    )
    return data.data
  },

  /** DELETE /replenishment-orders/{id}/lines/{lineId} */
  async removeLine(id: number, lineId: number): Promise<ReplenishmentOrder> {
    const { data } = await http.delete<{ data: ReplenishmentOrder }>(
      `/replenishment-orders/${id}/lines/${lineId}`,
    )
    return data.data
  },

  /** POST /replenishment-orders/{id}/<passaggio>; il rifiuto accetta un motivo facoltativo. */
  async transition(
    id: number,
    transition: OrderTransition,
    reason?: string | null,
  ): Promise<ReplenishmentOrder> {
    const { data } = await http.post<{ data: ReplenishmentOrder }>(
      `/replenishment-orders/${id}/${transition}`,
      transition === 'reject' ? { reason: reason ?? null } : {},
    )
    return data.data
  },
}
