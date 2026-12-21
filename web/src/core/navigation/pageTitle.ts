import { ref, readonly } from 'vue'

/**
 * Titolo dinamico della pagina corrente, mostrato come ultimo elemento del percorso
 * (breadcrumb) al posto di meta.title: per esempio il nome dell'utente nella pagina
 * di dettaglio ("Utenti › Mario Rossi"), che si conosce solo dopo il caricamento.
 *
 * Il router lo azzera a ogni navigazione (src/app/router.ts), così il titolo di una
 * pagina non resta visibile in quella successiva.
 */
const title = ref<string | null>(null)

/** Titolo dinamico corrente (sola lettura). */
export const pageTitle = readonly(title)

/** Imposta il titolo dinamico della pagina corrente. */
export function setPageTitle(value: string | null): void {
  title.value = value
}
