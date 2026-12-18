import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

import { getAccessToken } from '@/core/auth/accessToken'
import { ApiError } from '@/core/http/apiError'
import { authApi } from '../api/authApi'
import { useAuthStore } from '../stores/authStore'
import type { AuthTokenResponse } from '../types/auth'

/*
 * Test dello store di sessione: rinnovo single-flight e ripristino della sessione.
 * Le chiamate HTTP sono sostituite da finti (vi.mock): si verifica solo la logica dello store.
 */

/** Firme delle funzioni reali, usate per tipizzare i finti. */
type AuthApi = typeof authApi

vi.mock('../api/authApi', () => ({
  authApi: {
    login: vi.fn<AuthApi['login']>(),
    refresh: vi.fn<AuthApi['refresh']>(),
    logout: vi.fn<AuthApi['logout']>(),
    me: vi.fn<AuthApi['me']>(),
  },
}))

const tokens: AuthTokenResponse = {
  access_token: 'nuovo-token',
  token_type: 'Bearer',
  expires_in: 300,
  user: { id: 1, name: 'Mario Rossi', email: 'mario@example.com', role: 'agent' },
}

describe('authStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.useFakeTimers()
    vi.clearAllMocks()
  })

  it('esegue una sola richiesta di refresh anche con più chiamate contemporanee', async () => {
    vi.mocked(authApi.refresh).mockResolvedValue(tokens)
    const auth = useAuthStore()

    await Promise.all([auth.refresh(), auth.refresh(), auth.refresh()])

    expect(authApi.refresh).toHaveBeenCalledTimes(1)
    expect(getAccessToken()).toBe('nuovo-token')
    expect(auth.user?.role).toBe('agent')
  })

  it('resta non autenticato se al caricamento la sessione non è ripristinabile', async () => {
    vi.mocked(authApi.refresh).mockRejectedValue(new ApiError(401, 'invalid_refresh_token', ''))
    const auth = useAuthStore()

    await auth.initialize()

    expect(auth.isAuthenticated).toBe(false)
    expect(auth.initialized).toBe(true)
    expect(getAccessToken()).toBeNull()
  })

  it('rinnova la sessione automaticamente prima della scadenza', async () => {
    vi.mocked(authApi.login).mockResolvedValue(tokens)
    vi.mocked(authApi.refresh).mockResolvedValue(tokens)
    const auth = useAuthStore()

    await auth.login('mario@example.com', 'password')
    expect(authApi.refresh).not.toHaveBeenCalled()

    // Token da 300 secondi: il rinnovo parte 30 secondi prima della scadenza.
    await vi.advanceTimersByTimeAsync(270_000)

    expect(authApi.refresh).toHaveBeenCalledTimes(1)
  })
})
