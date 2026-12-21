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
 * - Modalità modifica (?edit=1) e scheda aperta (?tab=…) nell'URL: il menu di un elenco
 *   può aprire la modifica direttamente e un ricaricamento riapre la stessa scheda;
 *   questi cambi non aggiungono passi alla cronologia.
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

  /** Scheda aperta, letta dall'URL; senza parametro è la prima ("general"). */
  const tab = computed(() => (typeof route.query.tab === 'string' ? route.query.tab : 'general'))

  /** Aggiorna un parametro dell'URL della pagina, conservando gli altri. */
  function setQueryParam(key: string, value: string | null): void {
    const query = { ...route.query }
    if (value === null) {
      delete query[key]
    } else {
      query[key] = value
    }
    router.replace({ query })
  }

  /** Entra o esce dalla modalità modifica. */
  function setEditing(value: boolean): void {
    setQueryParam('edit', value ? '1' : null)
  }

  /** Apre una scheda; la prima non compare nell'URL. */
  function setTab(value: string | number): void {
    setQueryParam('tab', String(value) === 'general' ? null : String(value))
  }

  watch(
    () => Number(route.params.id),
    (id) => {
      if (id > 0) load(id)
    },
    { immediate: true },
  )

  return { item, loading, loadError, notFound, editing, tab, apply, setEditing, setTab }
}
