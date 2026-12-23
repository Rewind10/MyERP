import { useI18n } from 'vue-i18n'

/**
 * Lettura dei contenuti strutturati della pagina "Tecnologie e architettura"
 * (locales/it/about.json): elenchi di paragrafi e righe di tabelle.
 *
 * vue-i18n restituisce i testi di array e oggetti come messaggi da compilare (tm):
 * qui si trasformano in stringhe (rt), così i componenti lavorano con dati semplici.
 * Una chiave assente o che non contiene un elenco restituisce un elenco vuoto.
 */
export function useAboutContent() {
  const { t, tm, rt } = useI18n()

  /** Elenco di testi, es. i paragrafi di un blocco. */
  function list(key: string): string[] {
    const value: unknown = tm(key)
    return Array.isArray(value) ? value.map((message) => rt(message as string)) : []
  }

  /** Elenco di righe, ognuna con campi di testo, es. le righe di una tabella. */
  function records(key: string): Record<string, string>[] {
    const value: unknown = tm(key)
    if (!Array.isArray(value)) return []
    return value.map((row) =>
      Object.fromEntries(
        Object.entries(row as Record<string, unknown>).map(([field, message]) => [
          field,
          rt(message as string),
        ]),
      ),
    )
  }

  return { t, list, records }
}
