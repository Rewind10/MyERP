import { computed, ref, shallowRef, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'

import { ApiError } from '@/core/http/apiError'
import { errorMessage } from '@/core/http/errorMessage'
import { setPageTitle } from '@/core/navigation/pageTitle'

/** Opzioni di una pagina di dettaglio. */
export interface DetailPageOptions<T> {
  /** Carica l'elemento con l'id indicato nell'URL. */
  fetch: (id: number) => Promise<T>
  /** Titolo dell'elemento, mostrato come ultimo livello del percorso (breadcrumb). */
  title: (item: T) => string
}

/**
 * Stato comune delle pagine di dettaglio (utente, magazzino, poi articolo…).
 *
 * - Carica l'elemento indicato dal parametro :id dell'URL e lo ricarica se l'id cambia.
 * - 404 (inesistente) e 403 (non visibile a chi guarda) diventano `notFound`;
 *   gli altri errori `loadError`, con il messaggio già tradotto.
 * - Modalità modifica nell'URL (?edit=1): il menu di un elenco può aprire la modifica
 *   direttamente; entrare e uscire dalla modifica non aggiunge passi alla cronologia.
 * - Il titolo dell'elemento diventa l'ultimo livello del percorso ("Utenti › Mario Rossi").
 */
export function useDetailPage<T>(options: DetailPageOptions<T>) {
  const { t, te } = useI18n()
  const route = useRoute()
  const router = useRouter()

  const item = shallowRef<T | null>(null)
  const loading = ref(true)
  const loadError = ref<string | null>(null)
  const notFound = ref(false)

  /** Mostra un elemento (caricato o aggiornato da un'azione) e ne aggiorna il titolo. */
  function apply(value: T): void {
    item.value = value
    setPageTitle(options.title(value))
  }

  async function load(id: number): Promise<void> {
    loading.value = true
    loadError.value = null
    notFound.value = false
    try {
      apply(await options.fetch(id))
    } catch (e) {
      if (e instanceof ApiError && (e.status === 404 || e.status === 403)) {
        notFound.value = true
      } else {
        loadError.value = errorMessage(e, t, te)
      }
    } finally {
      loading.value = false
    }
  }

  /** Modalità modifica, letta dall'URL. */
  const editing = computed(() => route.query.edit === '1')

  /** Entra o esce dalla modalità modifica. */
  function setEditing(value: boolean): void {
    router.replace({ query: value ? { edit: '1' } : {} })
  }

  watch(
    () => Number(route.params.id),
    (id) => {
      if (id > 0) load(id)
    },
    { immediate: true },
  )

  return { item, loading, loadError, notFound, editing, apply, setEditing }
}
