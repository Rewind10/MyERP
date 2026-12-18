/**
 * Custodia dell'access token (ADR 0004).
 *
 * L'access token vive SOLO in memoria (una variabile di modulo): non viene mai
 * salvato in localStorage o sessionStorage, che sono leggibili da qualsiasi script
 * della pagina e quindi esposti a furto tramite XSS. Al ricaricamento della pagina
 * il token si perde e la sessione viene ripristinata con il refresh token (cookie httpOnly).
 */

let token: string | null = null

/** Restituisce l'access token corrente, se presente. */
export function getAccessToken(): string | null {
  return token
}

/** Memorizza un nuovo access token. */
export function setAccessToken(value: string): void {
  token = value
}

/** Elimina l'access token (logout o sessione scaduta). */
export function clearAccessToken(): void {
  token = null
}
