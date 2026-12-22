import { computed, type WritableComputedRef } from 'vue'

import type { ServerTable } from './useServerTable'

/**
 * Filtro sì/no di un elenco (interruttore, es. "Solo esauriti"), collegato a un parametro
 * dell'URL: acceso vale "1", spento toglie il filtro.
 *
 * Come useTableFilter è un valore calcolato sullo stato dell'elenco, non una copia: segue
 * sempre l'URL (pulsanti avanti/indietro, "Reimposta filtri").
 */
export function useToggleFilter<T>(table: ServerTable<T>, key: string): WritableComputedRef<boolean> {
  return computed({
    get: () => table.query.filters[key] === '1',
    set: (value: boolean) => table.setFilter(key, value ? '1' : null),
  })
}
