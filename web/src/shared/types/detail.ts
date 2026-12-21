/** Campo "etichetta: valore" mostrato da DetailFields in una pagina di dettaglio. */
export interface DetailField {
  /** Chiave del campo, usata anche come nome dello slot per personalizzarne il valore. */
  key: string
  /** Etichetta (testo già tradotto). */
  label: string
  /** Icona PrimeIcons mostrata accanto al campo. */
  icon?: string
  /** Valore come testo; ignorato se c'è lo slot. */
  value?: string | number | null
  /** Occupa tutta la larghezza. */
  wide?: boolean
}
