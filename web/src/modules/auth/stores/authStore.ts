import { computed, ref } from 'vue'
import { defineStore } from 'pinia'

import { clearAccessToken, setAccessToken } from '@/core/auth/accessToken'
import { emitSessionExpired } from '@/core/auth/sessionEvents'
import { clearSessionHint, hasSessionHint, setSessionHint } from '@/core/auth/sessionHint'
import { authApi } from '../api/authApi'
import type { AuthTokenResponse, DemoAccount, User } from '../types/auth'

/**
 * Anticipo del rinnovo rispetto alla scadenza dell'access token (secondi).
 * Con un token da 5 minuti il rinnovo avviene dopo circa 4 minuti e mezzo.
 */
const REFRESH_MARGIN_SECONDS = 30

/** Nome del lock condiviso tra le schede del browser (Web Locks API). */
const REFRESH_LOCK = 'myerp-auth-refresh'

/**
 * Store della sessione utente (ADR 0004).
 *
 * Responsabilità:
 * - login, logout e utente corrente;
 * - rinnovo dell'access token PRIMA della scadenza (timer) e su richiesta del client
 *   HTTP quando riceve un 401;
 * - ripristino della sessione al caricamento della pagina, tramite il cookie del refresh token.
 *
 * Il rinnovo è "single-flight": chiamate contemporanee condividono la stessa richiesta.
 * Tra schede diverse dello stesso browser i rinnovi sono serializzati con la Web Locks API:
 * il refresh token ruota a ogni uso, e due rinnovi simultanei con lo stesso cookie
 * verrebbero interpretati dal back-end come un riuso, con la chiusura della sessione.
 */
export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const initialized = ref(false)

  let refreshTimer: ReturnType<typeof setTimeout> | null = null
  let refreshInFlight: Promise<void> | null = null
  let initializing: Promise<void> | null = null

  const isAuthenticated = computed(() => user.value !== null)

  /** Salva token e utente ricevuti dal back-end e programma il prossimo rinnovo. */
  function applyTokens(response: AuthTokenResponse): void {
    setAccessToken(response.access_token)
    setSessionHint()
    user.value = response.user
    scheduleRefresh(response.expires_in)
  }

  /** Programma il rinnovo automatico poco prima della scadenza dell'access token. */
  function scheduleRefresh(expiresInSeconds: number): void {
    cancelRefresh()
    const delayMs = Math.max(5, expiresInSeconds - REFRESH_MARGIN_SECONDS) * 1000
    refreshTimer = setTimeout(() => {
      refresh().catch(() => {
        // Rinnovo fallito: la sessione non è più valida.
        clearSession()
        emitSessionExpired()
      })
    }, delayMs)
  }

  /** Annulla il rinnovo programmato. */
  function cancelRefresh(): void {
    if (refreshTimer !== null) {
      clearTimeout(refreshTimer)
      refreshTimer = null
    }
  }

  /** Elimina i dati della sessione dalla memoria (senza chiamare il back-end). */
  function clearSession(): void {
    cancelRefresh()
    clearAccessToken()
    clearSessionHint()
    user.value = null
  }

  /**
   * Esegue la chiamata di refresh, serializzata tra le schede quando il browser
   * supporta la Web Locks API (altrimenti la esegue direttamente).
   */
  async function refreshRequest(): Promise<AuthTokenResponse> {
    if (typeof navigator !== 'undefined' && navigator.locks) {
      return navigator.locks.request(REFRESH_LOCK, () => authApi.refresh())
    }
    return authApi.refresh()
  }

  /**
   * Rinnova la sessione. Se un rinnovo è già in corso restituisce la stessa promessa.
   *
   * @throws ApiError se il refresh token non è più valido
   */
  function refresh(): Promise<void> {
    if (!refreshInFlight) {
      refreshInFlight = refreshRequest()
        .then(applyTokens)
        .finally(() => {
          refreshInFlight = null
        })
    }
    return refreshInFlight
  }

  /**
   * Login con email e password.
   *
   * @throws ApiError con code invalid_credentials, account_disabled, login_locked…
   */
  async function login(email: string, password: string): Promise<void> {
    applyTokens(await authApi.login(email, password))
  }

  /**
   * Accesso con l'account demo di un ruolo ("Accedi come…", solo con la modalità demo).
   *
   * @throws ApiError con code demo_unavailable, account_disabled, too_many_requests
   */
  async function demoLogin(role: DemoAccount['role']): Promise<void> {
    applyTokens(await authApi.demoLogin(role))
  }

  /**
   * Logout: revoca i token sul back-end e pulisce la sessione locale.
   * La sessione locale viene pulita anche se la chiamata fallisce.
   */
  async function logout(): Promise<void> {
    try {
      await authApi.logout()
    } finally {
      clearSession()
    }
  }

  /**
   * Cambio della propria password. Con la password temporanea cambiata il back-end
   * toglie il blocco (must_change_password) e l'utente aggiornato lo riflette.
   *
   * @throws ApiError 422 con gli errori per campo
   */
  async function changePassword(
    currentPassword: string,
    password: string,
    confirmation: string,
  ): Promise<void> {
    user.value = await authApi.changePassword(currentPassword, password, confirmation)
  }

  /**
   * Prova a ripristinare la sessione al caricamento dell'applicazione.
   * Eseguita una sola volta: chiamate successive attendono la stessa operazione.
   * L'assenza di una sessione valida non è un errore: l'utente resta non autenticato.
   *
   * Se nel browser non risulta una sessione (sessionHint) non si chiama il back-end:
   * la pagina di login compare subito, senza attendere un 401 inutile.
   */
  function initialize(): Promise<void> {
    if (!initializing && !hasSessionHint()) {
      initialized.value = true
      initializing = Promise.resolve()
    }
    if (!initializing) {
      initializing = refresh()
        .catch(() => clearSession())
        .finally(() => {
          initialized.value = true
        })
    }
    return initializing
  }

  return {
    user,
    initialized,
    isAuthenticated,
    login,
    demoLogin,
    logout,
    refresh,
    changePassword,
    initialize,
    clearSession,
  }
})
