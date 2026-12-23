/**
 * Esempio di codice mostrato nella pagina "Tecnologie e architettura".
 *
 * Gli esempi sono estratti dal codice reale del progetto, ridotti alle righe che
 * illustrano il concetto (le parti omesse sono segnate con … o con un commento).
 */
export interface CodeSnippet {
  /** Percorso del file nel repository. */
  file: string
  /** Chiave di traduzione della breve descrizione accanto al percorso. */
  note?: string
  /** Codice dell'esempio. */
  code: string
}

/**
 * Crea un esempio togliendo l'a capo iniziale e gli spazi finali, così il codice
 * si può scrivere su più righe a partire da quella successiva all'apice.
 */
export function snippet(file: string, note: string | undefined, code: string): CodeSnippet {
  return { file, note, code: code.replace(/^\n/, '').trimEnd() }
}
