import { ref, watch, type Ref } from 'vue'

import type { ServerTable } from './useServerTable'

/** Pausa nella digitazione dopo cui parte la ricerca (millisecondi). */
const DEBOUNCE_MS = 300

/**
 * Campo di testo collegato a un filtro di un elenco (es. la ricerca), con attesa:
 * il filtro si applica quando l'utente smette di scrivere, non a ogni tasto.
 * Il valore iniziale arriva dall'URL, così la ricerca sopravvive a un ricaricamento;
 * se il filtro cambia da fuori (avanti/indietro, "Reimposta filtri") il campo si allinea.
 */
export function useDebouncedFilter<T>(table: ServerTable<T>, key: string): Ref<string> {
  const value = ref(table.query.filters[key] ?? '')
  let timer: ReturnType<typeof setTimeout> | null = null

  watch(value, (text) => {
    if (timer) clearTimeout(timer)
    timer = setTimeout(() => {
      if (text.trim() !== (table.query.filters[key] ?? '')) {
        table.setFilter(key, text.trim())
      }
    }, DEBOUNCE_MS)
  })

  // Filtro cambiato da fuori: il campo mostra il nuovo valore.
  watch(
    () => table.query.filters[key] ?? '',
    (current) => {
      if (current !== value.value.trim()) {
        value.value = current
      }
    },
  )

  return value
}
