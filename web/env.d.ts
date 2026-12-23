/// <reference types="vite/client" />

import 'vue-router'
import type { UserRole } from '@/modules/auth/types/auth'

/**
 * Metadati delle rotte usati dalla guardia di navigazione (src/app/router.ts).
 */
declare module 'vue-router' {
  interface RouteMeta {
    /** Rotta accessibile senza autenticazione (es. login). */
    public?: boolean
    /** Ruoli ammessi; se assente la rotta è aperta a tutti gli utenti autenticati. */
    roles?: UserRole[]
    /**
     * Layout in cui mostrare la pagina: auth (accesso), public (pagine pubbliche di
     * contenuto, es. Tecnologie e architettura), app (area riservata, predefinito).
     */
    layout?: 'auth' | 'public' | 'app'
    /** Chiave di traduzione del titolo della pagina, mostrato nel percorso (breadcrumb). */
    title?: string
    /**
     * Nome della rotta "genitore" nel percorso (es. 'users' per il dettaglio di un utente):
     * compare come livello intermedio cliccabile, "Utenti › Mario Rossi".
     */
    parent?: string
  }
}

declare global {
  /** Variabili d'ambiente del front-end (file .env, prefisso VITE_). */
  interface ImportMetaEnv {
    /** Indirizzo del repository mostrato nella pagina "Tecnologie e architettura" (facoltativo). */
    readonly VITE_REPOSITORY_URL?: string
    /** Indirizzo delle API, se su un altro dominio (produzione); in sviluppo "/api/v1". */
    readonly VITE_API_BASE_URL?: string
  }

  /** Versione dell'applicazione (da package.json), iniettata da Vite. */
  const __APP_VERSION__: string
}
