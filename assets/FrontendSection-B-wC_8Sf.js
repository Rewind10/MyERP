import{A as e,Ht as t,Jt as n,Kt as r,Ut as i,Vt as a,Wt as o,Xt as s,Yt as c,bn as l,en as u,gn as d,k as f,sn as p,tn as m,un as h,x as g}from"./index-Qm3s8lFP.js";import{t as _}from"./config-DGgsjVDD.js";import{t as v}from"./OrderStatusTag-_PV4c_9H.js";import{a as y,i as b,n as x,r as S,t as C}from"./AboutHero-DHU2yGes.js";import{n as w,t as T}from"./types-HkYzzfzi.js";import{t as E}from"./AboutTree-BvyAh_ZZ.js";import{t as D}from"./AboutDiagram-fzi2ZpRt.js";var O={viewBox:`0 0 860 250`,xmlns:`http://www.w3.org/2000/svg`},k=[`id`],A={class:`title`,x:`40`,y:`45`},j={class:`sub`,x:`220`,y:`45`},M={class:`title`,x:`40`,y:`104`},N={class:`sub`,x:`40`,y:`123`},P={class:`title`,x:`460`,y:`104`},F={class:`sub`,x:`460`,y:`123`},I={class:`title`,x:`40`,y:`178`},ee={class:`sub`,x:`170`,y:`178`},L={class:`title`,x:`460`,y:`178`},R={class:`sub`,x:`570`,y:`178`},z={class:`title`,x:`40`,y:`228`},B={class:`sub`,x:`150`,y:`228`},V=[`d`,`marker-end`],H=s({__name:`FrontendLayersDiagram`,setup(e){let{t}=f(),n=p(),s=e=>t(`about.frontend.http.diagram.${e}`),c=[`M220 62 L220 78`,`M640 62 L640 78`,`M220 136 L220 152`,`M640 136 L640 152`];return(e,f)=>(u(),o(D,{label:d(t)(`about.frontend.http.title`)},{default:h(()=>[(u(),r(`svg`,O,[i(`defs`,null,[i(`marker`,{id:d(n),viewBox:`0 0 10 10`,refX:`9`,refY:`5`,markerWidth:`7`,markerHeight:`7`,orient:`auto`},[...f[0]||=[i(`path`,{class:`arrow-head`,d:`M0 0L10 5L0 10z`},null,-1)]],8,k)]),f[1]||=i(`rect`,{class:`node-hi`,x:`20`,y:`18`,width:`820`,height:`44`,rx:`10`},null,-1),i(`text`,A,l(s(`pages`)),1),i(`text`,j,l(s(`pagesSub`)),1),f[2]||=i(`rect`,{class:`node`,x:`20`,y:`80`,width:`400`,height:`56`,rx:`10`},null,-1),i(`text`,M,l(s(`components`)),1),i(`text`,N,l(s(`componentsSub`)),1),f[3]||=i(`rect`,{class:`node`,x:`440`,y:`80`,width:`400`,height:`56`,rx:`10`},null,-1),i(`text`,P,l(s(`composables`)),1),i(`text`,F,l(s(`composablesSub`)),1),f[4]||=i(`rect`,{class:`node`,x:`20`,y:`154`,width:`400`,height:`38`,rx:`10`},null,-1),i(`text`,I,l(s(`api`)),1),i(`text`,ee,l(s(`apiSub`)),1),f[5]||=i(`rect`,{class:`node`,x:`440`,y:`154`,width:`400`,height:`38`,rx:`10`},null,-1),i(`text`,L,l(s(`stores`)),1),i(`text`,R,l(s(`storesSub`)),1),f[6]||=i(`rect`,{class:`node-dashed`,x:`20`,y:`206`,width:`820`,height:`34`,rx:`10`},null,-1),i(`text`,z,l(s(`client`)),1),i(`text`,B,l(s(`clientSub`)),1),(u(),r(a,null,m(c,e=>i(`path`,{key:e,class:`arrow`,d:e,"marker-end":`url(#${d(n)})`},null,8,V)),64))]))]),_:1},8,[`label`]))}}),U={class:`list-mock`,"aria-hidden":`true`},W={class:`filters`},G={class:`search`},K={class:`filter`},q={class:`filter`},J={class:`row head`},Y=e(s({__name:`ListMock`,setup(e){let{t:o,records:s}=y(),f=e=>o(`about.frontend.lists.mock.${e}`),p=t(()=>s(`about.frontend.lists.mock.rows`));return(e,t)=>(u(),r(`div`,U,[c(b,{class:`url`,tag:`div`,text:f(`url`)},null,8,[`text`]),i(`div`,W,[i(`span`,G,[t[0]||=i(`i`,{class:`pi pi-search`},null,-1),n(` `+l(f(`search`)),1)]),i(`span`,K,l(f(`location`)),1),i(`span`,q,[t[1]||=i(`i`,{class:`pi pi-exclamation-circle`},null,-1),n(` `+l(f(`outOfStock`)),1)])]),i(`div`,J,[i(`span`,null,l(f(`article`)),1),i(`span`,null,l(f(`position`)),1),i(`span`,null,l(f(`available`)),1),i(`span`,null,l(f(`status`)),1)]),(u(!0),r(a,null,m(p.value,e=>(u(),r(`div`,{key:e.code,class:`row`},[i(`span`,null,[i(`b`,null,l(e.code),1),n(` `+l(e.name),1)]),i(`span`,null,l(f(`location`)),1),i(`span`,null,l(e.quantity),1),i(`span`,null,[c(d(g),{value:f(`empty`),severity:`warn`,rounded:``},null,8,[`value`])])]))),128))]))}}),[[`__scopeId`,`data-v-272e236c`]]),X=[T(`src/modules/stock/routes.ts`,`about.code.moduleRoutes`,`
export const stockRoutes: RouteRecordRaw[] = [
  {
    path: '/stock-levels',
    name: 'stock-levels',
    component: () => import('./pages/StockLevelsPage.vue'),   // caricata solo quando serve
    meta: { layout: 'app', roles: ['admin', 'operator'], title: 'common.menu.stockLevels' },
  },
]`),T(`src/app/router.ts`,`about.code.guard`,`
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
})`)],Z=[T(`src/app/i18n.ts`,`about.code.i18nRegistration`,`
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
})`),T(`src/modules/stock/components/StockAdjustmentDialog.vue`,`about.code.i18nTemplate`,`
<Button :label="t('stock.adjustment.submit')" icon="pi pi-check" @click="submit" />
<span>{{ d(movement.created_at, 'long') }}</span>`)],Q=[T(`src/core/http/apiClient.ts`,`about.code.httpClient`,`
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
)`)],$=[T(`src/core/http/resourceApi.ts`,`about.code.resourceApi`,`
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
}`),T(`src/modules/customers/api/customersApi.ts`,`about.code.resourceUsage`,`
export const customersApi = {
  ...resourceApi<Customer, CustomerPayload>('/customers'),
  // qui solo le chiamate proprie del modulo
}`)],te=[T(`src/modules/stock/components/StockLevelsTable.vue`,`about.code.listUsage`,`
const table = useServerTable<StockLevel>({
  fetch: stockApi.levels,
  filterKeys: ['search', 'location', 'warehouse_id', 'agent_id', 'out_of_stock'],
})

const search = useDebouncedFilter(table, 'search')   // la ricerca parte dopo una breve pausa
const locationFilter = useTableFilter(table, 'location')
const outOfStockOnly = useToggleFilter(table, 'out_of_stock')`),T(`src/shared/composables/useToggleFilter.ts`,`about.code.toggleFilter`,`
export function useToggleFilter<T>(table: ServerTable<T>, key: string): WritableComputedRef<boolean> {
  return computed({
    get: () => table.query.filters[key] === '1',
    set: (value: boolean) => table.setFilter(key, value ? '1' : null),
  })
}`)],ne=[T(`src/modules/picking/config.ts`,`about.code.orderConfig`,`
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
}`),T(`src/modules/picking/pages/PickingOrderDetailPage.vue`,`about.code.orderPage`,`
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
</OrderDetail>`)],re={class:`status-tags`},ie=e(s({__name:`FrontendSection`,setup(e){let t=Object.keys(_.statusStyles);return(e,n)=>(u(),r(a,null,[c(C,{section:`frontend`}),c(S,{section:`frontend`,block:`structure`},{default:h(()=>[c(E,{source:`about.frontend.structure`})]),_:1}),c(S,{section:`frontend`,block:`modules`},{default:h(()=>[c(w,{snippets:d(X)},null,8,[`snippets`])]),_:1}),c(S,{section:`frontend`,block:`i18n`},{default:h(()=>[c(w,{snippets:d(Z)},null,8,[`snippets`])]),_:1}),c(S,{section:`frontend`,block:`http`},{default:h(()=>[c(H),c(w,{snippets:d(Q)},null,8,[`snippets`])]),_:1}),c(S,{section:`frontend`,block:`api`},{default:h(()=>[c(w,{snippets:d($)},null,8,[`snippets`])]),_:1}),c(S,{section:`frontend`,block:`lists`},{default:h(()=>[c(Y),c(w,{snippets:d(te)},null,8,[`snippets`])]),_:1}),c(S,{section:`frontend`,block:`orders`},{default:h(()=>[i(`div`,re,[(u(!0),r(a,null,m(d(t),e=>(u(),o(v,{key:e,config:d(_),status:e},null,8,[`config`,`status`]))),128))]),c(w,{snippets:d(ne)},null,8,[`snippets`])]),_:1}),c(S,{section:`frontend`,block:`state`}),c(S,{section:`frontend`,block:`quality`}),c(x,{section:`frontend`})],64))}}),[[`__scopeId`,`data-v-359c37de`]]);export{ie as default};