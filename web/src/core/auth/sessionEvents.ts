/**
 * Notifica di sessione scaduta.
 *
 * Quando il rinnovo della sessione fallisce, il codice che se ne accorge
 * (client HTTP, rinnovo programmato) emette l'evento; l'applicazione
 * (src/app/main.ts) reagisce riportando l'utente al login. In questo modo
 * i servizi del core non dipendono dal router.
 */

type Listener = () => void

const listeners = new Set<Listener>()

/**
 * Registra una funzione da eseguire quando la sessione scade.
 *
 * @returns funzione che annulla la registrazione
 */
export function onSessionExpired(listener: Listener): () => void {
  listeners.add(listener)
  return () => listeners.delete(listener)
}

/** Notifica a tutti i listener che la sessione è scaduta. */
export function emitSessionExpired(): void {
  listeners.forEach((listener) => listener())
}
