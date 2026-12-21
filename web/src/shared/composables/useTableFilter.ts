import { computed, type WritableComputedRef } from 'vue'

import type { ServerTable } from './useServerTable'

/**
 * Filtro a scelta di un elenco (Select), collegato a un parametro dell'URL.
 *
 * È un valore calcolato in lettura e scrittura sullo stato dell'elenco, non una copia:
 * il valore segue sempre l'URL (pulsanti avanti/indietro, "Reimposta filtri") e ogni
 * scelta si applica subito all'elenco.
 *
 * @param numeric true per i filtri su id numerici (magazzino, categoria…): il Select
 *                lavora con numeri, l'URL con testo
 */
export function useTableFilter<T>(
  table: ServerTable<T>,
  key: string,
  numeric = false,
): WritableComputedRef<string | number | null> {
  return computed({
    get: () => {
      const value = table.query.filters[key]
      if (value === undefined) return null
      return numeric ? Number(value) : value
    },
    set: (value) => table.setFilter(key, value),
  })
}
