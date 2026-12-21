import { http } from '@/core/http/apiClient'
import type { AuthTokenResponse, User } from '../types/auth'

/**
 * Chiamate HTTP del modulo di autenticazione.
 *
 * Login e refresh usano skipAuthRefresh: un loro 401 è un errore definitivo
 * e non deve innescare un altro tentativo di rinnovo.
 */
export const authApi = {
  /** POST /auth/login */
  async login(email: string, password: string): Promise<AuthTokenResponse> {
    const { data } = await http.post<{ data: AuthTokenResponse }>(
      '/auth/login',
      { email, password },
      { skipAuthRefresh: true },
    )
    return data.data
  },

  /**
   * POST /auth/refresh: il refresh token è letto dal cookie httpOnly.
   * Chiamata silenziosa: il rinnovo avviene in background e non mostra la barra.
   */
  async refresh(): Promise<AuthTokenResponse> {
    const { data } = await http.post<{ data: AuthTokenResponse }>('/auth/refresh', null, {
      skipAuthRefresh: true,
      silent: true,
    })
    return data.data
  },

  /** POST /auth/logout */
  async logout(): Promise<void> {
    await http.post('/auth/logout', null, { skipAuthRefresh: true })
  },

  /**
   * POST /auth/password: cambio della propria password.
   *
   * @throws ApiError 422 validation_failed con gli errori per campo
   */
  async changePassword(
    currentPassword: string,
    password: string,
    confirmation: string,
  ): Promise<User> {
    const { data } = await http.post<{ data: User }>('/auth/password', {
      current_password: currentPassword,
      password,
      password_confirmation: confirmation,
    })
    return data.data
  },

  /** GET /auth/me */
  async me(): Promise<User> {
    const { data } = await http.get<{ data: User }>('/auth/me')
    return data.data
  },
}
