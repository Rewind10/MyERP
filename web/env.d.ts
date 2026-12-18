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
    /** Layout in cui mostrare la pagina. */
    layout?: 'auth' | 'app'
  }
}
