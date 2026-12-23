/**
 * Configurazione della pagina "Tecnologie e architettura".
 *
 * L'indirizzo del repository si può cambiare senza toccare il codice con la variabile
 * d'ambiente VITE_REPOSITORY_URL (file .env del front-end); in sua assenza si usa
 * il repository pubblico del progetto. Da qui derivano i link alla documentazione.
 */
export const REPOSITORY_URL: string =
  import.meta.env.VITE_REPOSITORY_URL || 'https://github.com/Rewind10/MyERP'

/** Ramo del repository a cui puntano i link alla documentazione. */
export const REPOSITORY_BRANCH = 'main'

/** Cartella della documentazione tecnica nel repository. */
export const DOCS_URL = `${REPOSITORY_URL}/tree/${REPOSITORY_BRANCH}/docs`
