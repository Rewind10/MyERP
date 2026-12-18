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
  available: boolean
}

export const erpModules: ErpModule[] = [
  { key: 'auth', icon: 'pi pi-lock', available: true },
  { key: 'settings', icon: 'pi pi-cog', available: true },
  { key: 'registry', icon: 'pi pi-address-book', available: false },
  { key: 'stock', icon: 'pi pi-box', available: false },
  { key: 'replenishment', icon: 'pi pi-truck', available: false },
  { key: 'fulfillment', icon: 'pi pi-send', available: false },
  { key: 'notifications', icon: 'pi pi-bell', available: false },
]
