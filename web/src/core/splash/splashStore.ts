import { ref } from 'vue'
import { defineStore } from 'pinia'

/**
 * Motivo per cui è visibile la schermata di avvio:
 * - restore: ripristino della sessione al caricamento della pagina (gestito da App.vue);
 * - login: verifica delle credenziali e ingresso nell'app;
 * - logout: chiusura della sessione e ritorno al login.
 */
export type SplashReason = 'restore' | 'login' | 'logout'

/**
 * Durata minima della schermata di avvio per login e logout (millisecondi).
 * In locale il back-end risponde in pochi millisecondi: senza un minimo la schermata
 * comparirebbe e sparirebbe di colpo.
 */
export const SPLASH_MIN_DURATION_MS = 1200

/** Attesa di `ms` millisecondi. */
function wait(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms))
}

/**
 * Store della schermata di avvio mostrata durante login e logout.
 *
 * Il ripristino della sessione non passa da qui: App.vue mostra la schermata finché la
 * prima navigazione non è conclusa. Login e logout usano invece run(), che mostra la
 * schermata, esegue l'operazione e la nasconde, rispettando la durata minima sia in caso
 * di successo sia in caso di errore (l'errore viene poi rilanciato al chiamante).
 */
export const useSplashStore = defineStore('splash', () => {
  /** Motivo della schermata visibile, null se nascosta. */
  const reason = ref<SplashReason | null>(null)

  /**
   * Mostra la schermata per `splashReason`, esegue `task` e nasconde la schermata.
   *
   * @returns il risultato di `task`
   * @throws l'eventuale errore di `task`, dopo aver nascosto la schermata
   */
  async function run<T>(splashReason: Exclude<SplashReason, 'restore'>, task: () => Promise<T>): Promise<T> {
    reason.value = splashReason
    const startedAt = performance.now()
    try {
      return await task()
    } finally {
      await wait(Math.max(0, SPLASH_MIN_DURATION_MS - (performance.now() - startedAt)))
      reason.value = null
    }
  }

  return { reason, run }
})
