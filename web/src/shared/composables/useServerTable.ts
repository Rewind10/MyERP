import { computed, reactive, ref, shallowRef, watch } from 'vue'
import { useRoute, useRouter, type LocationQuery, type LocationQueryRaw } from 'vue-router'
import type { DataTablePageEvent, DataTableSortEvent } from 'primevue/datatable'

import type { ListQuery, Paginated } from '@/shared/types/pagination'

/** Numeri di elementi per pagina selezionabili (il back-end ne accetta al massimo 100). */
export const PER_PAGE_OPTIONS = [10, 25, 50, 100]

/** Valore di un filtro; vuoto (null, undefined, '') per toglierlo. */
export type FilterValue = string | number | boolean | null | undefined

/** Opzioni di un elenco paginato lato server. */
export interface ServerTableOptions<T> {
  /** Carica una pagina dell'elenco con lo stato indicato. */
  fetch: (query: ListQuery) => Promise<Paginated<T>>
  /** Nomi dei filtri gestiti dall'elenco: sono gli unici letti dall'URL. */
  filterKeys: string[]
  /** Elementi per pagina predefiniti. */
  defaultPerPage?: number
  /**
   * Stato dell'elenco nell'URL (predefinito). Con false resta in memoria: serve agli
   * elenchi secondari dentro una pagina (es. la scheda "Assegnazioni" di un dettaglio),
   * che non devono toccare i parametri dell'URL della pagina.
   */
  syncUrl?: boolean
}

/** Primo valore di un parametro dell'URL come stringa ('' se assente). */
function queryValue(query: LocationQuery, key: string): string {
  const value = query[key]
  const first = Array.isArray(value) ? value[0] : value
  return first ?? ''
}

/**
 * Elenco paginato, ordinato e filtrato dal back-end (DataTable "lazy").
 *
 * Lo stato dell'elenco (pagina, elementi per pagina, ordinamento, filtri) vive
 * nell'URL della pagina: un ricaricamento, un link condiviso o i pulsanti
 * avanti/indietro del browser riportano allo stesso elenco. Le azioni dell'utente
 * modificano l'URL; un watcher sull'URL ricarica i dati. Con `syncUrl: false` lo stesso
 * stato resta in memoria (elenchi secondari dentro una pagina).
 *
 * Parametri dell'URL: page, per_page, sort e un parametro per filtro (es. ?search=…&role=agent).
 *
 * Le risposte arrivate fuori ordine (es. ricerca digitata velocemente) vengono
 * ignorate: vale solo l'ultima richiesta partita.
 *
 * Restituisce un oggetto reattivo: nei template i valori si usano senza ".value".
 */
export function useServerTable<T>(options: ServerTableOptions<T>) {
  const route = useRoute()
  const router = useRouter()
  /** Rotta dell'elenco: dopo aver lasciato la pagina le modifiche all'URL non ricaricano. */
  const routeName = route.name
  const defaultPerPage = options.defaultPerPage ?? 25
  const syncUrl = options.syncUrl ?? true

  const rows = shallowRef<T[]>([])
  const total = ref(0)
  const loading = ref(false)
  /** Vero dopo il primo caricamento riuscito: fino ad allora la pagina mostra lo skeleton. */
  const loaded = ref(false)
  const error = shallowRef<unknown>(null)
  let lastRequest = 0

  /** Stato dell'elenco letto dall'URL. */
  const urlQuery = computed<ListQuery>(() => {
    const page = Number.parseInt(queryValue(route.query, 'page'), 10)
    const perPage = Number.parseInt(queryValue(route.query, 'per_page'), 10)
    const filters: Record<string, string> = {}
    for (const key of options.filterKeys) {
      const value = queryValue(route.query, key)
      if (value !== '') {
        filters[key] = value
      }
    }
    return {
      page: page > 0 ? page : 1,
      perPage: PER_PAGE_OPTIONS.includes(perPage) ? perPage : defaultPerPage,
      sort: queryValue(route.query, 'sort') || null,
      filters,
    }
  })

  /** Stato in memoria, usato con syncUrl: false. */
  const localQuery = shallowRef<ListQuery>({
    page: 1,
    perPage: defaultPerPage,
    sort: null,
    filters: {},
  })

  /** Stato corrente dell'elenco. */
  const query = computed<ListQuery>(() => (syncUrl ? urlQuery.value : localQuery.value))

  /** Indice del primo elemento della pagina, come lo vuole il DataTable. */
  const first = computed(() => (query.value.page - 1) * query.value.perPage)
  /** Campo e verso dell'ordinamento nel formato del DataTable (1 crescente, -1 decrescente). */
  const sortField = computed(() => query.value.sort?.replace(/^-/, '') ?? undefined)
  const sortOrder = computed(() => (query.value.sort?.startsWith('-') ? -1 : 1))

  /**
   * Applica un nuovo stato: nell'URL (replace: non riempie la cronologia a ogni pagina)
   * o in memoria.
   */
  function navigate(next: ListQuery): void {
    if (!syncUrl) {
      localQuery.value = next
      return
    }
    const params: LocationQueryRaw = {}
    if (next.page > 1) params.page = String(next.page)
    if (next.perPage !== defaultPerPage) params.per_page = String(next.perPage)
    if (next.sort) params.sort = next.sort
    Object.assign(params, next.filters)
    router.replace({ query: params })
  }

  /** Carica la pagina corrispondente all'URL. */
  async function load(): Promise<void> {
    const requestId = ++lastRequest
    loading.value = true
    try {
      const result = await options.fetch(query.value)
      if (requestId !== lastRequest) return
      // Pagina oltre l'ultima (es. dopo un filtro): si torna all'ultima disponibile.
      if (
        result.data.length === 0 &&
        result.meta.total > 0 &&
        query.value.page > result.meta.last_page
      ) {
        navigate({ ...query.value, page: result.meta.last_page })
        return
      }
      rows.value = result.data
      total.value = result.meta.total
      error.value = null
      loaded.value = true
    } catch (e) {
      if (requestId === lastRequest) error.value = e
    } finally {
      if (requestId === lastRequest) loading.value = false
    }
  }

  /** Cambio di pagina o di elementi per pagina dal paginatore. */
  function onPage(event: DataTablePageEvent): void {
    navigate({ ...query.value, page: event.page + 1, perPage: event.rows })
  }

  /** Cambio di ordinamento dall'intestazione di una colonna: si riparte dalla prima pagina. */
  function onSort(event: DataTableSortEvent): void {
    const field = typeof event.sortField === 'string' ? event.sortField : null
    const sort = field ? `${event.sortOrder === -1 ? '-' : ''}${field}` : null
    navigate({ ...query.value, page: 1, sort })
  }

  /**
   * Imposta (o rimuove, con un valore vuoto) più filtri in un solo passaggio, per i
   * controlli che ne governano più di uno (es. un periodo: date_from e date_to).
   * Si riparte dalla prima pagina.
   */
  function setFilters(values: Record<string, FilterValue>): void {
    const filters = { ...query.value.filters }
    for (const [key, value] of Object.entries(values)) {
      if (value === null || value === undefined || value === '') {
        delete filters[key]
      } else {
        filters[key] = String(value)
      }
    }
    navigate({ ...query.value, page: 1, filters })
  }

  /** Imposta (o rimuove, con un valore vuoto) un filtro: si riparte dalla prima pagina. */
  function setFilter(key: string, value: FilterValue): void {
    setFilters({ [key]: value })
  }

  /** Filtri attivi: per mostrare "Reimposta filtri" solo quando serve. */
  const hasFilters = computed(() => Object.keys(query.value.filters).length > 0)

  /** Toglie tutti i filtri (anche la ricerca), mantenendo ordinamento ed elementi per pagina. */
  function resetFilters(): void {
    navigate({ ...query.value, page: 1, filters: {} })
  }

  /** Sostituisce una riga già caricata (es. dopo una modifica), senza ricaricare l'elenco. */
  function replaceRow(match: (row: T) => boolean, row: T): void {
    rows.value = rows.value.map((current) => (match(current) ? row : current))
  }

  if (syncUrl) {
    watch(
      () => route.query,
      () => {
        if (route.name === routeName) load()
      },
      { immediate: true },
    )
  } else {
    watch(localQuery, load, { immediate: true })
  }

  return reactive({
    rows,
    total,
    loading,
    loaded,
    error,
    query,
    first,
    sortField,
    sortOrder,
    onPage,
    onSort,
    setFilter,
    setFilters,
    hasFilters,
    resetFilters,
    replaceRow,
    reload: load,
  })
}

/** Elenco restituito da useServerTable, da passare ad AppDataTable. */
export type ServerTable<T> = ReturnType<typeof useServerTable<T>>
