import { snippet } from './types'

/**
 * Esempi di codice della sezione Front-end (estratti dal codice reale, ridotti).
 * Le descrizioni accanto ai percorsi sono in about.code.*.
 */

export const moduleRoutes = [
  snippet(
    'src/modules/stock/routes.ts',
    'about.code.moduleRoutes',
    `
export const stockRoutes: RouteRecordRaw[] = [
  {
    path: '/stock-levels',
    name: 'stock-levels',
    component: () => import('./pages/StockLevelsPage.vue'),   // caricata solo quando serve
    meta: { layout: 'app', roles: ['admin', 'operator'], title: 'common.menu.stockLevels' },
  },
]`,
  ),
  snippet(
    'src/app/router.ts',
    'about.code.guard',
    `
export const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [...authRoutes, ...dashboardRoutes, ...stockRoutes, ...replenishmentRoutes, ...pickingRoutes /* … */],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  await auth.initialize()   // ripristino della sessione dal cookie, alla prima navigazione

  if (to.meta.public) {
    return to.name === 'login' && auth.isAuthenticated ? { name: 'dashboard' } : true
  }
  if (!auth.isAuthenticated || !auth.user) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (auth.user.must_change_password && to.name !== 'change-password') {
    return { name: 'change-password', query: { redirect: to.fullPath } }
  }
  if (to.meta.roles && !to.meta.roles.includes(auth.user.role)) {
    return { name: 'dashboard' }
  }
  return true
})`,
  ),
]

export const translations = [
  snippet(
    'src/app/i18n.ts',
    'about.code.i18nRegistration',
    `
import common from '@/locales/it/common.json'
import errors from '@/locales/it/errors.json'
import stock from '@/locales/it/stock.json'
// … un import per ogni modulo

export const i18n = createI18n({
  legacy: false,
  locale: 'it',
  messages: {
    it: { common, errors, stock, orders, picking, replenishment /* … */ },
  },
  datetimeFormats: {
    it: { long: { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' } },
  },
})`,
  ),
  snippet(
    'src/modules/stock/components/StockAdjustmentDialog.vue',
    'about.code.i18nTemplate',
    `
<Button :label="t('stock.adjustment.submit')" icon="pi pi-check" @click="submit" />
<span>{{ d(movement.created_at, 'long') }}</span>`,
  ),
]

export const httpClient = [
  snippet(
    'src/core/http/apiClient.ts',
    'about.code.httpClient',
    `
export const http = axios.create({ baseURL: '/api/v1', withCredentials: true, headers: { Accept: 'application/json' } })

http.interceptors.request.use((config) => {
  const token = getAccessToken()   // solo in memoria, mai nel localStorage
  if (token) {
    config.headers.Authorization = \`Bearer \${token}\`
  }
  return config
})

http.interceptors.response.use(
  (response) => response,
  async (error: AxiosError) => {
    const config = error.config as RetriableConfig | undefined
    // su 401 si rinnova UNA sola volta; login e refresh sono esclusi per evitare cicli
    const canRetry = error.response?.status === 401 && config !== undefined
      && !config.skipAuthRefresh && !config._retried && refreshHandler !== null

    if (canRetry && refreshHandler) {
      config._retried = true
      if (await refreshHandler()) {
        return http.request(config)   // ripete la richiesta con il nuovo token
      }
    }
    return Promise.reject(toApiError(error))   // { status, code, message, details }
  },
)`,
  ),
]

export const resourceApi = [
  snippet(
    'src/core/http/resourceApi.ts',
    'about.code.resourceApi',
    `
export function resourceApi<T, P>(path: string) {
  return {
    async list(query: ListQuery): Promise<Paginated<T>> {
      const { data } = await http.get<Paginated<T>>(path, { params: toListParams(query) })
      return data
    },
    async get(id: number): Promise<T> { /* GET {path}/{id} */ },
    async create(payload: P): Promise<T> { /* POST {path} */ },
    async update(id: number, payload: P): Promise<T> { /* PUT {path}/{id} */ },
    async activate(id: number): Promise<T> { /* POST {path}/{id}/activate */ },
    async deactivate(id: number): Promise<T> { /* POST {path}/{id}/deactivate */ },
  }
}`,
  ),
  snippet(
    'src/modules/customers/api/customersApi.ts',
    'about.code.resourceUsage',
    `
export const customersApi = {
  ...resourceApi<Customer, CustomerPayload>('/customers'),
  // qui solo le chiamate proprie del modulo
}`,
  ),
]

export const serverLists = [
  snippet(
    'src/modules/stock/components/StockLevelsTable.vue',
    'about.code.listUsage',
    `
const table = useServerTable<StockLevel>({
  fetch: stockApi.levels,
  filterKeys: ['search', 'location', 'warehouse_id', 'agent_id', 'out_of_stock'],
})

const search = useDebouncedFilter(table, 'search')   // la ricerca parte dopo una breve pausa
const locationFilter = useTableFilter(table, 'location')
const outOfStockOnly = useToggleFilter(table, 'out_of_stock')`,
  ),
  snippet(
    'src/shared/composables/useToggleFilter.ts',
    'about.code.toggleFilter',
    `
export function useToggleFilter<T>(table: ServerTable<T>, key: string): WritableComputedRef<boolean> {
  return computed({
    get: () => table.query.filters[key] === '1',
    set: (value: boolean) => table.setFilter(key, value ? '1' : null),
  })
}`,
  ),
]

export const sharedOrderComponents = [
  snippet(
    'src/modules/picking/config.ts',
    'about.code.orderConfig',
    `
export const pickingConfig: OrderConfig<PickingOrder> = {
  i18n: 'picking',   // testi in picking.json
  statusStyles: {
    draft: { severity: 'secondary', icon: 'pi pi-pencil' },
    submitted: { severity: 'info', icon: 'pi pi-send' },
    in_preparation: { severity: 'warn', icon: 'pi pi-cog' },
    shipped: { severity: 'success', icon: 'pi pi-truck' },
    // …
  },
  buttons: [
    { action: 'reject', icon: 'pi pi-times', severity: 'danger', variant: 'outlined' },
    { action: 'start', icon: 'pi pi-play' },
    { action: 'ship', icon: 'pi pi-truck' },
  ],
  limitErrorCode: 'picking_limit_exceeded',   // righe da evidenziare in caso di 409
  detailRoute: (id) => ({ name: 'picking-order-detail', params: { id } }),
  api: { get: pickingApi.get, remove: pickingApi.remove, transition: pickingApi.transition },
}`,
  ),
  snippet(
    'src/modules/picking/pages/PickingOrderDetailPage.vue',
    'about.code.orderPage',
    `
<OrderDetail
  :config="pickingConfig"
  :order="order"
  :loading="loading"
  :draft-api="draftApi"
  @updated="apply"
>
  <template #before="{ editable }">
    <CustomerCard v-if="order" :order="order" :editable="editable" @updated="apply" />
  </template>
</OrderDetail>`,
  ),
]
