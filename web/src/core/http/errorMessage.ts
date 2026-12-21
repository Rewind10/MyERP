import { ApiError } from './apiError'

/**
 * Messaggio da mostrare all'utente per un errore delle API.
 *
 * Si cerca la traduzione del front-end per il codice dell'errore
 * (locales/it/errors.json, chiave errors.<code>); se manca si usa il messaggio
 * già tradotto dal back-end. I parametri del messaggio arrivano dai dettagli dell'errore.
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

  // I dettagli dell'errore sono i parametri del messaggio (es. active_users per warehouse_in_use).
  // login_locked: il back-end indica i secondi di attesa, il messaggio mostra i minuti.
  const seconds = Number(apiError.details.retry_after_seconds ?? 0)
  return t(key, { ...apiError.details, minutes: Math.max(1, Math.ceil(seconds / 60)) })
}
