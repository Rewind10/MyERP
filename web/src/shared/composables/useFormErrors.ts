import { reactive } from 'vue'

import { ApiError } from '@/core/http/apiError'

/**
 * Errori di validazione di un modulo, per campo.
 *
 * Il back-end risponde 422 `validation_failed` con i messaggi già tradotti in
 * `details` ({ "email": ["L'email è già in uso."], ... }): qui si tiene il primo
 * messaggio di ogni campo, da mostrare sotto il campo stesso (FormField).
 */
export function useFormErrors() {
  const errors = reactive<Record<string, string>>({})

  /** Cancella tutti gli errori. */
  function clear(): void {
    Object.keys(errors).forEach((key) => delete errors[key])
  }

  /**
   * Applica gli errori di validazione di una risposta.
   *
   * @returns true se l'errore era di validazione (mostrato sui campi), false altrimenti:
   *          in quel caso il chiamante mostra un messaggio generico.
   */
  function apply(error: unknown): boolean {
    clear()
    if (!(error instanceof ApiError) || error.status !== 422) {
      return false
    }
    for (const [field, messages] of Object.entries(error.details)) {
      const first = Array.isArray(messages) ? messages[0] : messages
      if (typeof first === 'string') {
        errors[field] = first
      }
    }
    return true
  }

  return { errors, clear, apply }
}
