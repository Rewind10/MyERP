import { http } from '@/core/http/apiClient'
import { resourceApi } from '@/core/http/resourceApi'
import type { User, UserPayload, UserWithPassword } from '../types/users'

/** Risposta con la password temporanea, restituita una sola volta in meta. */
interface UserPasswordResponse {
  data: User
  meta: { temporary_password: string }
}

/**
 * Chiamate HTTP del modulo Utenti.
 * Il back-end limita ogni operazione ai ruoli gestibili da chi agisce (UserPolicy).
 *
 * Elenco, dettaglio, modifica e attivazione arrivano da resourceApi; creazione e
 * nuova password restituiscono anche la password temporanea. La disattivazione chiude
 * anche tutte le sessioni dell'utente.
 */
export const usersApi = {
  ...resourceApi<User, UserPayload>('/users'),

  /** POST /users: creazione con password temporanea. */
  async create(payload: UserPayload): Promise<UserWithPassword> {
    const { data } = await http.post<UserPasswordResponse>('/users', payload)
    return { user: data.data, temporaryPassword: data.meta.temporary_password }
  },

  /** POST /users/{id}/reset-password: nuova password temporanea. */
  async resetPassword(id: number): Promise<UserWithPassword> {
    const { data } = await http.post<UserPasswordResponse>(`/users/${id}/reset-password`)
    return { user: data.data, temporaryPassword: data.meta.temporary_password }
  },
}
