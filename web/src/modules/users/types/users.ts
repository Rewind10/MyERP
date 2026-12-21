import type { User, UserRole } from '@/modules/auth/types/auth'

/**
 * Tipi del modulo Utenti, allineati alle API (docs/api/endpoints.md, sezione Utenti).
 * L'utente ha la stessa forma di quello autenticato (UserResource del back-end).
 */
export type { User }

/** Dati inviati in creazione e modifica. */
export interface UserPayload {
  first_name: string
  last_name: string
  email: string
  role: UserRole
  /** Obbligatorio per agent e operator, null per gli altri ruoli. */
  warehouse_id: number | null
}

/** Utente con la password temporanea appena generata (creazione e nuova password). */
export interface UserWithPassword {
  user: User
  temporaryPassword: string
}
