import { computed, onMounted, ref } from 'vue'
import type { RouteLocationRaw } from 'vue-router'

import type { UserRole } from '@/modules/auth/types/auth'
import { articlesApi, assignmentsApi } from '@/modules/catalog/api/catalogApi'
import { pickingApi } from '@/modules/picking/api/pickingApi'
import { PICKING_IN_PROGRESS } from '@/modules/picking/types/picking'
import { replenishmentApi } from '@/modules/replenishment/api/replenishmentApi'
import { IN_PROGRESS_STATUSES } from '@/modules/replenishment/types/replenishment'
import { stockApi } from '@/modules/stock/api/stockApi'
import type { ListQuery, Paginated } from '@/shared/types/pagination'

/** Scheda numerica della dashboard. */
export interface DashboardStat {
  /** Chiave di traduzione sotto common.dashboard.stats. */
  key: string
  icon: string
  /** Tonalità della piastrella (classi app-tone-*). */
  tone: string
  /** Valore; null finché non è caricato o se il caricamento non riesce. */
  value: number | null
  /** Elenco filtrato che la scheda riassume. */
  to: RouteLocationRaw
}

/** Definizione di una scheda: come contare e dove portare. */
interface StatDefinition extends Omit<DashboardStat, 'value'> {
  /** Carica una pagina da un elemento: serve solo il totale. */
  count: (query: ListQuery) => Promise<Paginated<unknown>>
  filters: Record<string, string>
}

/** Giorni considerati per le rettifiche recenti (oggi compreso). */
const RECENT_DAYS = 7

/** Data di N giorni fa nel formato dei filtri (AAAA-MM-GG). */
function daysAgo(days: number): string {
  const date = new Date()
  date.setDate(date.getDate() - days)
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${date.getFullYear()}-${month}-${day}`
}

/** Prelievi in corso (inviati, in preparazione, preparati), per admin e agent. */
function pickingInProgress(): StatDefinition {
  const status = PICKING_IN_PROGRESS.join(',')
  return {
    key: 'pickingInProgress',
    icon: 'pi pi-send',
    tone: 'teal',
    count: pickingApi.list,
    filters: { status },
    to: { name: 'picking-orders', query: { status } },
  }
}

/** Schede per ruolo (admin, agent, operator); il su non ne ha. */
function definitionsFor(role: UserRole): StatDefinition[] {
  if (role === 'admin') {
    const from = daysAgo(RECENT_DAYS - 1)
    return [
      {
        key: 'activeArticles',
        icon: 'pi pi-box',
        tone: 'purple',
        count: articlesApi.list,
        filters: { is_active: '1' },
        to: { name: 'articles', query: { is_active: '1' } },
      },
      {
        key: 'outOfStockHeadquarters',
        icon: 'pi pi-exclamation-circle',
        tone: 'red',
        count: stockApi.levels,
        filters: { location: 'headquarters', out_of_stock: '1' },
        to: { name: 'stock-levels', query: { location: 'headquarters', out_of_stock: '1' } },
      },
      {
        key: 'recentAdjustments',
        icon: 'pi pi-sliders-h',
        tone: 'teal',
        count: stockApi.movements,
        filters: { type: 'adjustment', date_from: from },
        to: { name: 'stock-movements', query: { type: 'adjustment', date_from: from, date_to: daysAgo(0) } },
      },
      {
        key: 'ordersToReview',
        icon: 'pi pi-inbox',
        tone: 'blue',
        count: replenishmentApi.list,
        filters: { status: 'submitted' },
        to: { name: 'replenishment-orders', query: { status: 'submitted' } },
      },
      {
        key: 'ordersToShip',
        icon: 'pi pi-truck',
        tone: 'orange',
        count: replenishmentApi.list,
        filters: { status: 'accepted' },
        to: { name: 'replenishment-orders', query: { status: 'accepted' } },
      },
      pickingInProgress(),
    ]
  }
  if (role === 'agent') {
    return [
      {
        key: 'assignedArticles',
        icon: 'pi pi-box',
        tone: 'purple',
        count: assignmentsApi.mine,
        filters: {},
        to: { name: 'my-articles' },
      },
      {
        key: 'outOfStockOwn',
        icon: 'pi pi-exclamation-circle',
        tone: 'red',
        count: assignmentsApi.mine,
        filters: { out_of_stock: '1' },
        to: { name: 'my-articles', query: { out_of_stock: '1' } },
      },
      {
        key: 'ordersInProgress',
        icon: 'pi pi-truck',
        tone: 'orange',
        count: replenishmentApi.list,
        filters: { status: IN_PROGRESS_STATUSES.join(',') },
        to: { name: 'replenishment-orders', query: { status: IN_PROGRESS_STATUSES.join(',') } },
      },
      pickingInProgress(),
    ]
  }
  if (role === 'operator') {
    return [
      {
        key: 'ordersToReceive',
        icon: 'pi pi-box',
        tone: 'orange',
        count: replenishmentApi.list,
        filters: { status: 'shipped' },
        to: { name: 'replenishment-orders', query: { status: 'shipped' } },
      },
      {
        key: 'pickingToPrepare',
        icon: 'pi pi-send',
        tone: 'teal',
        count: pickingApi.list,
        filters: { status: 'submitted,in_preparation' },
        to: { name: 'picking-orders', query: { status: 'submitted,in_preparation' } },
      },
    ]
  }
  return []
}

/**
 * Schede numeriche della dashboard per il ruolo dell'utente.
 *
 * Ogni valore è il totale di un elenco già esistente con i filtri adatti (una pagina da
 * un elemento): nessun endpoint dedicato, e il clic sulla scheda apre proprio quell'elenco.
 * Le richieste partono insieme; una scheda che non si carica resta senza valore.
 */
export function useDashboardStats(role: UserRole) {
  const definitions = definitionsFor(role)
  /** Valori caricati, nell'ordine delle definizioni. */
  const values = ref<(number | null)[]>(definitions.map(() => null))

  const stats = computed<DashboardStat[]>(() =>
    definitions.map(({ key, icon, tone, to }, index) => ({
      key,
      icon,
      tone,
      to,
      value: values.value[index] ?? null,
    })),
  )

  onMounted(() => {
    definitions.forEach((definition, index) => {
      definition
        .count({ page: 1, perPage: 1, sort: null, filters: definition.filters })
        .then((result) => {
          values.value[index] = result.meta.total
        })
        .catch(() => undefined)
    })
  })

  return { stats }
}
