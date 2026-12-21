import { allItems, resourceApi } from '@/core/http/resourceApi'
import type { Warehouse, WarehousePayload } from '../types/warehouses'

/**
 * Chiamate HTTP del modulo Magazzini (permesso manage-warehouses: solo admin).
 * Elenco, dettaglio, creazione, modifica e attivazione arrivano da resourceApi;
 * la disattivazione risponde 409 warehouse_in_use se il magazzino ha utenti attivi.
 */
export const warehousesApi = {
  ...resourceApi<Warehouse, WarehousePayload>('/warehouses'),

  /**
   * Tutti i magazzini ordinati per nome, per le liste di scelta (filtri, assegnazione
   * di un utente). I magazzini di una demo sono pochi: basta una pagina da 100.
   */
  async options(): Promise<Warehouse[]> {
    return (await warehousesApi.list(allItems('name'))).data
  },
}
