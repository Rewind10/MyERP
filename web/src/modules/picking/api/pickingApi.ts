import { http } from '@/core/http/apiClient'
import { toListParams, type ListQuery, type Paginated } from '@/shared/types/pagination'
import type { PickingOrder } from '../types/picking'

/** Passaggi di stato disponibili come endpoint POST /picking-orders/{id}/<passaggio>. */
export type PickingTransition = 'submit' | 'start' | 'prepare' | 'ship' | 'reject'

/** Dati della bozza: cliente di destinazione e note. */
export interface PickingDraftPayload {
  customer_id: number
  notes: string | null
}

/**
 * Chiamate HTTP del modulo Prelievi. Visibilità e azioni consentite le decide il back-end;
 * ogni modifica restituisce il dettaglio aggiornato dell'ordine.
 */
export const pickingApi = {
  /** GET /picking-orders: filtri comuni agli ordini più customer_id. */
  async list(query: ListQuery): Promise<Paginated<PickingOrder>> {
    const { data } = await http.get<Paginated<PickingOrder>>('/picking-orders', {
      params: toListParams(query),
    })
    return data
  },

  /** GET /picking-orders/{id}: dettaglio con righe, disponibile (bozza) e storico. */
  async get(id: number): Promise<PickingOrder> {
    const { data } = await http.get<{ data: PickingOrder }>(`/picking-orders/${id}`)
    return data.data
  },

  /** POST /picking-orders: nuova bozza (409 draft_already_exists con l'id esistente). */
  async createDraft(payload: PickingDraftPayload): Promise<PickingOrder> {
    const { data } = await http.post<{ data: PickingOrder }>('/picking-orders', payload)
    return data.data
  },

  /** PUT /picking-orders/{id}: cliente e note della bozza. */
  async update(id: number, payload: PickingDraftPayload): Promise<PickingOrder> {
    const { data } = await http.put<{ data: PickingOrder }>(`/picking-orders/${id}`, payload)
    return data.data
  },

  /** DELETE /picking-orders/{id}: eliminazione della bozza. */
  async remove(id: number): Promise<void> {
    await http.delete(`/picking-orders/${id}`)
  },

  /** POST /picking-orders/{id}/lines */
  async addLine(id: number, articleId: number, quantity: number): Promise<PickingOrder> {
    const { data } = await http.post<{ data: PickingOrder }>(`/picking-orders/${id}/lines`, {
      article_id: articleId,
      quantity,
    })
    return data.data
  },

  /** PUT /picking-orders/{id}/lines/{lineId} */
  async updateLine(id: number, lineId: number, quantity: number): Promise<PickingOrder> {
    const { data } = await http.put<{ data: PickingOrder }>(`/picking-orders/${id}/lines/${lineId}`, {
      quantity,
    })
    return data.data
  },

  /** DELETE /picking-orders/{id}/lines/{lineId} */
  async removeLine(id: number, lineId: number): Promise<PickingOrder> {
    const { data } = await http.delete<{ data: PickingOrder }>(`/picking-orders/${id}/lines/${lineId}`)
    return data.data
  },

  /** POST /picking-orders/{id}/<passaggio>; il rifiuto accetta un motivo facoltativo. */
  async transition(id: number, transition: string, reason?: string | null): Promise<PickingOrder> {
    const { data } = await http.post<{ data: PickingOrder }>(
      `/picking-orders/${id}/${transition}`,
      transition === 'reject' ? { reason: reason ?? null } : {},
    )
    return data.data
  },
}
