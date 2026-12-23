import type { RouteRecordRaw } from 'vue-router'

import { ABOUT_SECTIONS, aboutRouteName } from './sections'

/**
 * Rotte della pagina pubblica "Tecnologie e architettura".
 *
 * Una rotta per sezione (/about/overview, /about/backend…), figlie di AboutPage che
 * disegna il menu laterale. Sono pubbliche (raggiungibili anche senza accesso) e usano
 * il layout "public"; /about apre la panoramica.
 */
export const aboutRoutes: RouteRecordRaw[] = [
  {
    path: '/about',
    component: () => import('./pages/AboutPage.vue'),
    meta: { public: true, layout: 'public', title: 'about.title' },
    children: [
      { path: '', redirect: { name: aboutRouteName('overview') } },
      ...ABOUT_SECTIONS.map((section) => ({
        path: section.key,
        name: aboutRouteName(section.key),
        component: section.component,
      })),
    ],
  },
]
