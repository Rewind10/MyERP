import { ref, watch, type Ref } from 'vue'
import { useI18n } from 'vue-i18n'

import type { ServerTable } from './useServerTable'

/**
 * Filtro "stato" (attivi / disattivati / tutti) di un elenco, collegato al parametro
 * is_active: valore iniziale letto dall'URL, ogni cambio applicato all'elenco.
 * Restituisce anche le opzioni per il Select, con i testi tradotti.
 */
export function useStatusFilter<T>(table: ServerTable<T>) {
  const { t } = useI18n()

  const status: Ref<string | null> = ref(table.query.filters.is_active ?? null)
  watch(status, (value) => table.setFilter('is_active', value))

  const statusOptions = [
    { label: t('common.status.active'), value: '1' },
    { label: t('common.status.inactive'), value: '0' },
  ]

  return { status, statusOptions }
}
