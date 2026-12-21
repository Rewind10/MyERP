import { http } from '@/core/http/apiClient'
import { resourceApi } from '@/core/http/resourceApi'
import type { Customer, CustomerPayload } from '../types/customers'

/**
 * Chiamate HTTP del modulo Customer.
 *
 * Il back-end restituisce all'agent solo i propri customer (gli altri rispondono 404);
 * la creazione è solo dell'agent, attivazione e agent associati solo dell'admin.
 */
export const customersApi = {
  ...resourceApi<Customer, CustomerPayload>('/customers'),

  /** POST /customers/{id}/agents: associa un agent (admin). Restituisce il customer aggiornato. */
  async attachAgent(customerId: number, agentId: number): Promise<Customer> {
    const { data } = await http.post<{ data: Customer }>(`/customers/${customerId}/agents`, {
      agent_id: agentId,
    })
    return data.data
  },

  /** DELETE /customers/{id}/agents/{agentId}: rimuove un'associazione (admin). */
  async detachAgent(customerId: number, agentId: number): Promise<void> {
    await http.delete(`/customers/${customerId}/agents/${agentId}`)
  },
}
