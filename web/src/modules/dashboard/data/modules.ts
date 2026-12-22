/**
 * Aree dell'ERP mostrate nella dashboard con il loro stato di sviluppo.
 *
 * Elenco statico, allineato alla roadmap (docs/roadmap.md): va aggiornato
 * a ogni passo completato, insieme alla versione e al CHANGELOG.
 */
export interface ErpModule {
  /** Chiave di traduzione sotto common.dashboard.modules.items. */
  key: string
  /** Icona PrimeIcons. */
  icon: string
  /** Tonalità della piastrella (classi app-tone-*), la stessa usata nelle pagine del modulo. */
  tone: string
  available: boolean
}

export const erpModules: ErpModule[] = [
  { key: 'auth', tone: 'blue', icon: 'pi pi-lock', available: true },
  { key: 'settings', tone: 'slate', icon: 'pi pi-cog', available: true },
  { key: 'registry', tone: 'green', icon: 'pi pi-address-book', available: true },
  { key: 'stock', tone: 'teal', icon: 'pi pi-warehouse', available: true },
  { key: 'replenishment', tone: 'orange', icon: 'pi pi-truck', available: false },
  { key: 'fulfillment', tone: 'teal', icon: 'pi pi-send', available: false },
  { key: 'notifications', tone: 'red', icon: 'pi pi-bell', available: false },
]
