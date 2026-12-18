import { computed, ref } from 'vue'

/**
 * Numero di richieste HTTP in corso, mostrato dalla barra di avanzamento
 * in cima alla pagina (TopProgressBar).
 *
 * Il contatore è aggiornato dagli interceptor del client HTTP (apiClient.ts):
 * le pagine non devono fare nulla perché la barra compaia.
 */
const pending = ref(0)

/** true mentre almeno una richiesta è in corso. */
export const isRequestPending = computed(() => pending.value > 0)

/** Segnala l'inizio di una richiesta. */
export function requestStarted(): void {
  pending.value++
}

/** Segnala la fine di una richiesta (riuscita o fallita). */
export function requestFinished(): void {
  pending.value = Math.max(0, pending.value - 1)
}
