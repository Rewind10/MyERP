/**
 * Indicatore di sessione nel browser.
 *
 * Il refresh token sta in un cookie httpOnly, illeggibile da JavaScript: senza un
 * indicatore, a ogni apertura dell'app bisognerebbe chiamare /auth/refresh solo per
 * scoprire che non c'è una sessione, e la pagina di login comparirebbe in ritardo.
 *
 * L'indicatore vale "true" dopo un login o un rinnovo riuscito e viene eliminato al
 * logout o alla scadenza della sessione. Non contiene token né dati sensibili: chi lo
 * forzasse otterrebbe solo un tentativo di rinnovo, respinto dal back-end.
 */

const STORAGE_KEY = 'myerp.hasSession'

/** Indica se nel browser risulta una sessione da ripristinare. */
export function hasSessionHint(): boolean {
  try {
    return localStorage.getItem(STORAGE_KEY) === 'true'
  } catch {
    // localStorage non disponibile: si tenta comunque il ripristino.
    return true
  }
}

/** Segnala che esiste una sessione (dopo login o rinnovo). */
export function setSessionHint(): void {
  try {
    localStorage.setItem(STORAGE_KEY, 'true')
  } catch {
    // Non salvato: al prossimo avvio si tenterà comunque il ripristino.
  }
}

/** Elimina l'indicatore (logout o sessione scaduta). */
export function clearSessionHint(): void {
  try {
    localStorage.removeItem(STORAGE_KEY)
  } catch {
    // Niente da fare.
  }
}
