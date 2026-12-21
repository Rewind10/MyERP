import { http } from '@/core/http/apiClient'
import { toListParams, type ListQuery, type Paginated } from '@/shared/types/pagination'
import type { User, UserPayload, UserWithPassword } from '../types/users'

/** Risposta con la password temporanea, restituita una sola volta in meta. */
interface UserPasswordResponse {
  data: User
  meta: { temporary_password: string }
}

/**
 * Chiamate HTTP del modulo Utenti.
 * Il back-end limita ogni operazione ai ruoli gestibili da chi agisce (UserPolicy).
 */
export const usersApi = {
  /** GET /users: elenco paginato, filtrato e ordinato. */
  async list(query: ListQuery): Promise<Paginated<User>> {
    const { data } = await http.get<Paginated<User>>('/users', { params: toListParams(query) })
    return data
  },

  /** GET /users/{id} */
  async get(id: number): Promise<User> {
    const { data } = await http.get<{ data: User }>(`/users/${id}`)
    return data.data
  },

  /** POST /users: creazione con password temporanea. */
  async create(payload: UserPayload): Promise<UserWithPassword> {
    const { data } = await http.post<UserPasswordResponse>('/users', payload)
    return { user: data.data, temporaryPassword: data.meta.temporary_password }
  },

  /** PUT /users/{id} */
  async update(id: number, payload: UserPayload): Promise<User> {
    const { data } = await http.put<{ data: User }>(`/users/${id}`, payload)
    return data.data
  },

  /** POST /users/{id}/activate */
  async activate(id: number): Promise<User> {
    const { data } = await http.post<{ data: User }>(`/users/${id}/activate`)
    return data.data
  },

  /** POST /users/{id}/deactivate: chiude anche tutte le sessioni dell'utente. */
  async deactivate(id: number): Promise<User> {
    const { data } = await http.post<{ data: User }>(`/users/${id}/deactivate`)
    return data.data
  },

  /** POST /users/{id}/reset-password: nuova password temporanea. */
  async resetPassword(id: number): Promise<UserWithPassword> {
    const { data } = await http.post<UserPasswordResponse>(`/users/${id}/reset-password`)
    return { user: data.data, temporaryPassword: data.meta.temporary_password }
  },
}
