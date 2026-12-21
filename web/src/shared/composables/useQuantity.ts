import { useI18n } from 'vue-i18n'

/**
 * Formattazione delle quantità secondo l'unità di misura.
 *
 * Le API restituiscono le quantità come stringhe con tre decimali ("12.500") per non
 * perdere precisione; qui diventano testo nel formato della lingua ("12,5") con al più
 * i decimali dell'unità, seguiti dalla sigla ("12,5 KG").
 */
export function useQuantity() {
  const { n } = useI18n()

  /**
   * @param value    quantità (stringa delle API o numero)
   * @param decimals cifre decimali ammesse dall'unità di misura
   * @param unitCode sigla dell'unità da aggiungere in fondo, se indicata
   */
  function formatQuantity(value: string | number, decimals: number, unitCode?: string): string {
    const text = n(Number(value), { minimumFractionDigits: 0, maximumFractionDigits: decimals })
    return unitCode ? `${text} ${unitCode}` : text
  }

  return { formatQuantity }
}
