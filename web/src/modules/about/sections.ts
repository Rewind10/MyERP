import type { RouteComponent } from 'vue-router'

/**
 * Sezioni della pagina "Tecnologie e architettura" e blocchi di ciascuna.
 *
 * È l'unica fonte della struttura della pagina: da qui derivano le rotte (una per sezione),
 * il menu laterale, l'indice dei blocchi della sezione aperta e l'icona di ogni blocco.
 * I testi stanno in locales/it/about.json sotto la chiave della sezione
 * (es. about.backend.di.title per il blocco "di" della sezione "backend").
 *
 * Per aggiungere un blocco: una voce in "blocks", i testi nel file di traduzione e
 * il blocco nel componente della sezione (<AboutBlock section="…" block="…">).
 */

/** Chiave di una sezione: è anche il segmento dell'indirizzo (/about/<chiave>). */
export type AboutSectionKey =
  'overview' | 'frontend' | 'backend' | 'data' | 'orders' | 'security' | 'quality'

/** Tonalità delle piastrelle (classi app-tone-* di _components.scss). */
export type AboutTone = 'blue' | 'orange' | 'purple' | 'teal' | 'green' | 'red' | 'slate'

/** Blocco di una sezione: id dell'ancora (e della chiave dei testi) e icona PrimeIcons. */
export interface AboutBlockConfig {
  id: string
  icon: string
}

export interface AboutSectionConfig {
  key: AboutSectionKey
  icon: string
  tone: AboutTone
  blocks: AboutBlockConfig[]
  /** Componente della sezione, caricato solo quando la sezione viene aperta. */
  component: () => Promise<RouteComponent | { default: RouteComponent }>
}

export const ABOUT_SECTIONS: readonly AboutSectionConfig[] = [
  {
    key: 'overview',
    icon: 'pi pi-compass',
    tone: 'slate',
    component: () => import('./pages/sections/OverviewSection.vue'),
    blocks: [
      { id: 'purpose', icon: 'pi pi-arrow-right-arrow-left' },
      { id: 'roles', icon: 'pi pi-users' },
      { id: 'architecture', icon: 'pi pi-sitemap' },
      { id: 'repository', icon: 'pi pi-folder-open' },
      { id: 'stack', icon: 'pi pi-th-large' },
      { id: 'scope', icon: 'pi pi-info-circle' },
    ],
  },
  {
    key: 'frontend',
    icon: 'pi pi-desktop',
    tone: 'blue',
    component: () => import('./pages/sections/FrontendSection.vue'),
    blocks: [
      { id: 'structure', icon: 'pi pi-folder-open' },
      { id: 'modules', icon: 'pi pi-directions' },
      { id: 'i18n', icon: 'pi pi-language' },
      { id: 'http', icon: 'pi pi-objects-column' },
      { id: 'api', icon: 'pi pi-cloud' },
      { id: 'lists', icon: 'pi pi-table' },
      { id: 'orders', icon: 'pi pi-clone' },
      { id: 'state', icon: 'pi pi-palette' },
      { id: 'quality', icon: 'pi pi-verified' },
    ],
  },
  {
    key: 'backend',
    icon: 'pi pi-server',
    tone: 'purple',
    component: () => import('./pages/sections/BackendSection.vue'),
    blocks: [
      { id: 'structure', icon: 'pi pi-folder-open' },
      { id: 'loading', icon: 'pi pi-box' },
      { id: 'contracts', icon: 'pi pi-sitemap' },
      { id: 'di', icon: 'pi pi-link' },
      { id: 'request', icon: 'pi pi-arrow-right-arrow-left' },
      { id: 'errors', icon: 'pi pi-exclamation-triangle' },
      { id: 'orders', icon: 'pi pi-copy' },
      { id: 'i18n', icon: 'pi pi-language' },
      { id: 'quality', icon: 'pi pi-verified' },
    ],
  },
  {
    key: 'data',
    icon: 'pi pi-database',
    tone: 'teal',
    component: () => import('./pages/sections/DataSection.vue'),
    blocks: [
      { id: 'model', icon: 'pi pi-table' },
      { id: 'constraints', icon: 'pi pi-lock' },
      { id: 'movements', icon: 'pi pi-history' },
      { id: 'concurrency', icon: 'pi pi-users' },
      { id: 'quantities', icon: 'pi pi-calculator' },
    ],
  },
  {
    key: 'orders',
    icon: 'pi pi-truck',
    tone: 'orange',
    component: () => import('./pages/sections/OrdersSection.vue'),
    blocks: [
      { id: 'lifecycle', icon: 'pi pi-sync' },
      { id: 'stock', icon: 'pi pi-box' },
      { id: 'rules', icon: 'pi pi-list-check' },
      { id: 'events', icon: 'pi pi-bell' },
    ],
  },
  {
    key: 'security',
    icon: 'pi pi-shield',
    tone: 'red',
    component: () => import('./pages/sections/SecuritySection.vue'),
    blocks: [
      { id: 'session', icon: 'pi pi-key' },
      { id: 'rotation', icon: 'pi pi-refresh' },
      { id: 'login', icon: 'pi pi-sign-in' },
      { id: 'authorization', icon: 'pi pi-id-card' },
      { id: 'protection', icon: 'pi pi-shield' },
    ],
  },
  {
    key: 'quality',
    icon: 'pi pi-check-circle',
    tone: 'green',
    component: () => import('./pages/sections/QualitySection.vue'),
    blocks: [
      { id: 'checks', icon: 'pi pi-verified' },
      { id: 'environment', icon: 'pi pi-desktop' },
      { id: 'documentation', icon: 'pi pi-book' },
      { id: 'versions', icon: 'pi pi-tag' },
      { id: 'release', icon: 'pi pi-upload' },
    ],
  },
]

/** Nome della rotta di una sezione. */
export function aboutRouteName(key: AboutSectionKey): string {
  return `about-${key}`
}

/** Configurazione di una sezione (sempre presente: le chiavi sono tipizzate). */
export function aboutSection(key: AboutSectionKey): AboutSectionConfig {
  return ABOUT_SECTIONS.find((section) => section.key === key) ?? ABOUT_SECTIONS[0]!
}
