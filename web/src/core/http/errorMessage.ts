import { ApiError } from './apiError'

/**
 * Messaggio da mostrare all'utente per un errore delle API.
 *
 * Si cerca la traduzione del front-end per il codice dell'errore
 * (locales/it/errors.json, chiave errors.<code>); se manca si usa il messaggio
 * già tradotto dal back-end. I parametri (es. minuti di attesa) arrivano dai dettagli.
 */
export function errorMessage(
  error: unknown,
  t: (key: string, params?: Record<string, unknown>) => string,
  te: (key: string) => boolean,
): string {
  const apiError = error instanceof ApiError ? error : null
  if (!apiError) {
    return t('errors.unknown_error')
  }

  const key = `errors.${apiError.code}`
  if (!te(key)) {
    return apiError.message
  }

  // login_locked: il back-end indica i secondi di attesa, il messaggio mostra i minuti.
  const seconds = Number(apiError.details.retry_after_seconds ?? 0)
  return t(key, { minutes: Math.max(1, Math.ceil(seconds / 60)) })
}
