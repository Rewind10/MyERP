import axios, { type AxiosError, type InternalAxiosRequestConfig } from 'axios'

import { getAccessToken } from '@/core/auth/accessToken'
import { toApiError } from './apiError'
import { requestFinished, requestStarted } from './requestProgress'

/**
 * Opzioni aggiuntive di una richiesta, lette dagli interceptor.
 */
declare module 'axios' {
  interface AxiosRequestConfig {
    /**
     * Non tentare il rinnovo della sessione su 401.
     * Va usato per le chiamate di login e refresh, che non devono innescare
     * a loro volta un refresh (eviterebbe cicli infiniti).
     */
    skipAuthRefresh?: boolean
    /**
     * Richiesta in background: non mostra la barra di avanzamento
     * (es. rinnovo automatico della sessione).
     */
    silent?: boolean
  }
}

/** Richiesta già ripetuta dopo un rinnovo: non va ripetuta una seconda volta. */
interface RetriableConfig extends InternalAxiosRequestConfig {
  _retried?: boolean
}

/**
 * Funzione che rinnova la sessione e indica se è riuscita.
 * Registrata all'avvio dell'applicazione (src/app/main.ts) per non far dipendere
 * il client HTTP dallo store di autenticazione.
 */
type RefreshHandler = () => Promise<boolean>

let refreshHandler: RefreshHandler | null = null

/** Registra la funzione di rinnovo della sessione usata dall'interceptor sui 401. */
export function setRefreshHandler(handler: RefreshHandler): void {
  refreshHandler = handler
}

/**
 * Client HTTP verso le API (prefisso /api/v1, ADR 0015).
 *
 * - baseURL: in sviluppo "/api/v1", inoltrato da Vite al back-end; in produzione l'indirizzo
 *   completo delle API su un altro sottodominio, da VITE_API_BASE_URL (web/.env.production).
 *
 * - withCredentials: necessario perché il browser invii il cookie del refresh token.
 * - Accept JSON: il back-end risponde sempre in JSON, anche agli errori.
 */
export const http = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v1',
  withCredentials: true,
  headers: { Accept: 'application/json' },
})

// Richiesta: aggiunge l'access token, se presente, nell'header Authorization
// e segnala l'inizio della richiesta alla barra di avanzamento.
http.interceptors.request.use((config) => {
  const token = getAccessToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  if (!config.silent) {
    requestStarted()
  }
  return config
})

// Fine della richiesta per la barra di avanzamento. Registrato PRIMA dell'interceptor
// del refresh: una richiesta ripetuta dopo il rinnovo conta come una nuova richiesta.
http.interceptors.response.use(
  (response) => {
    if (!response.config.silent) {
      requestFinished()
    }
    return response
  },
  (error: AxiosError) => {
    if (!error.config?.silent) {
      requestFinished()
    }
    return Promise.reject(error)
  },
)

// Risposta: su 401 prova UNA volta a rinnovare la sessione e ripete la richiesta;
// in tutti gli altri casi converte l'errore in ApiError.
http.interceptors.response.use(
  (response) => response,
  async (error: AxiosError) => {
    const config = error.config as RetriableConfig | undefined
    const canRetry =
      error.response?.status === 401 &&
      config !== undefined &&
      !config.skipAuthRefresh &&
      !config._retried &&
      refreshHandler !== null

    if (canRetry && refreshHandler) {
      config._retried = true
      const refreshed = await refreshHandler()
      if (refreshed) {
        // Il nuovo token viene aggiunto dall'interceptor di richiesta.
        return http.request(config)
      }
    }

    return Promise.reject(toApiError(error))
  },
)
