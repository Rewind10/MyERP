/**
 * Tipi del modulo di autenticazione, allineati alle risposte delle API
 * (docs/api/endpoints.md, sezione Autenticazione).
 */

/** Ruoli degli utenti (ADR 0005). */
export type UserRole = 'su' | 'admin' | 'agent' | 'operator'

/** Magazzino di riferimento di un agent o di un operator. */
export interface WarehouseRef {
  id: number
  name: string | null
}

/**
 * Utente come restituito dalle API (/auth/me, login, gestione utenti):
 * account (email, ruolo, stato) e anagrafica (nome, cognome, magazzino).
 */
export interface User {
  id: number
  first_name: string | null
  last_name: string | null
  /** Nome completo ("nome cognome"), già composto dal back-end. */
  name: string
  email: string
  role: UserRole
  is_active: boolean
  /** Password temporanea da cambiare: finché è vero le altre API rispondono 403. */
  must_change_password: boolean
  /** Solo per agent e operator. */
  warehouse: WarehouseRef | null
  /** Data di creazione in formato ISO 8601. */
  created_at: string | null
}

/** Account demo proposto nella pagina di login ("Accedi come…"): mai il super admin. */
export interface DemoAccount {
  role: Exclude<UserRole, 'su'>
  /** Nome e cognome dell'utente demo. */
  name: string
}

/** Risposta di GET /auth/demo-accounts: elenco vuoto con la modalità demo spenta. */
export interface DemoAccounts {
  enabled: boolean
  accounts: DemoAccount[]
}

/** Risposta di login e refresh: il refresh token non compare, viaggia nel cookie. */
export interface AuthTokenResponse {
  access_token: string
  token_type: 'Bearer'
  /** Secondi di validità dell'access token. */
  expires_in: number
  user: User
}
