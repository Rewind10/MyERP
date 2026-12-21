import type { RouteRecordRaw } from 'vue-router'

/**
 * Rotte del modulo Catalogo.
 *
 * - admin: articoli (elenco, creazione, dettaglio), categorie e unità di misura;
 * - agent: "I miei articoli".
 * Il dettaglio con ?edit=1 si apre in modifica, con ?tab=assignments sulle assegnazioni.
 */
export const catalogRoutes: RouteRecordRaw[] = [
  {
    path: '/articles',
    name: 'articles',
    component: () => import('./pages/ArticlesPage.vue'),
    meta: { layout: 'app', roles: ['admin'], title: 'common.menu.articles' },
  },
  {
    path: '/articles/new',
    name: 'article-create',
    component: () => import('./pages/ArticleCreatePage.vue'),
    meta: { layout: 'app', roles: ['admin'], title: 'catalog.articles.new', parent: 'articles' },
  },
  {
    path: '/articles/:id(\\d+)',
    name: 'article-detail',
    component: () => import('./pages/ArticleDetailPage.vue'),
    meta: {
      layout: 'app',
      roles: ['admin'],
      title: 'catalog.articles.detailTitle',
      parent: 'articles',
    },
  },
  {
    path: '/categories',
    name: 'categories',
    component: () => import('./pages/CategoriesPage.vue'),
    meta: { layout: 'app', roles: ['admin'], title: 'common.menu.categories' },
  },
  {
    path: '/units',
    name: 'units',
    component: () => import('./pages/UnitsPage.vue'),
    meta: { layout: 'app', roles: ['admin'], title: 'common.menu.units' },
  },
  {
    path: '/my-articles',
    name: 'my-articles',
    component: () => import('./pages/MyArticlesPage.vue'),
    meta: { layout: 'app', roles: ['agent'], title: 'common.menu.myArticles' },
  },
]
