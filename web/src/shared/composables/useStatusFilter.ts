import { useI18n } from 'vue-i18n'

import type { ServerTable } from './useServerTable'
import { useTableFilter } from './useTableFilter'

/**
 * Filtro "stato" (attivi / disattivati / tutti) di un elenco, collegato al parametro
 * is_active dell'URL (useTableFilter). Restituisce anche le opzioni per il Select,
 * con i testi tradotti.
 */
export function useStatusFilter<T>(table: ServerTable<T>) {
  const { t } = useI18n()

  const status = useTableFilter(table, 'is_active')

  const statusOptions = [
    { label: t('common.status.active'), value: '1' },
    { label: t('common.status.inactive'), value: '0' },
  ]

  return { status, statusOptions }
}
