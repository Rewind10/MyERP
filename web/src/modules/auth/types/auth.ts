/**
 * Tipi del modulo di autenticazione, allineati alle risposte delle API
 * (docs/api/endpoints.md, sezione Autenticazione).
 */

/** Ruoli degli utenti (ADR 0005). */
export type UserRole = 'su' | 'admin' | 'agent' | 'operator'

/** Utente autenticato, come restituito da /auth/me e dal login. */
export interface User {
  id: number
  name: string
  email: string
  role: UserRole
}

/** Risposta di login e refresh: il refresh token non compare, viaggia nel cookie. */
export interface AuthTokenResponse {
  access_token: string
  token_type: 'Bearer'
  /** Secondi di validità dell'access token. */
  expires_in: number
  user: User
}
