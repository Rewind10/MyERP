import axios from 'axios'

/**
 * Errore restituito dalle API nel formato uniforme del back-end (ADR 0015):
 *
 *     { "error": { "code": "...", "message": "...", "details": { ... } } }
 *
 * Il front-end decide come reagire in base a `code` (stabile), non al testo del messaggio.
 */
export class ApiError extends Error {
  /**
   * @param status  stato HTTP (0 se il server non è raggiungibile)
   * @param code    codice stabile dell'errore, es. "invalid_credentials"
   * @param message messaggio già tradotto dal back-end, usato come ripiego
   * @param details dettagli aggiuntivi (errori di validazione, secondi di attesa…)
   */
  constructor(
    public readonly status: number,
    public readonly code: string,
    message: string,
    public readonly details: Record<string, unknown> = {},
  ) {
    super(message)
    this.name = 'ApiError'
  }
}

/** Forma del corpo di errore restituito dal back-end. */
interface ApiErrorBody {
  error?: { code?: string; message?: string; details?: Record<string, unknown> }
}

/**
 * Converte qualsiasi errore di una chiamata HTTP in un ApiError.
 *
 * - Risposta del server nel formato uniforme → codice e dettagli del back-end.
 * - Nessuna risposta (rete assente, server spento) → codice "network_error".
 * - Qualsiasi altro caso → codice "unknown_error".
 */
export function toApiError(error: unknown): ApiError {
  if (error instanceof ApiError) {
    return error
  }

  if (axios.isAxiosError<ApiErrorBody>(error)) {
    if (!error.response) {
      return new ApiError(0, 'network_error', error.message)
    }

    const body = error.response.data?.error
    return new ApiError(
      error.response.status,
      body?.code ?? 'unknown_error',
      body?.message ?? error.message,
      body?.details ?? {},
    )
  }

  return new ApiError(0, 'unknown_error', error instanceof Error ? error.message : String(error))
}
