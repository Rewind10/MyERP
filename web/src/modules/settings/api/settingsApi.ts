import { http } from '@/core/http/apiClient'
import type { Setting } from '../types/settings'

/** Chiamate HTTP della sezione Impostazioni (solo ruolo su). */
export const settingsApi = {
  /** GET /settings */
  async list(): Promise<Setting[]> {
    const { data } = await http.get<{ data: Setting[] }>('/settings')
    return data.data
  },

  /** PUT /settings/{key} */
  async update(key: string, value: Setting['value']): Promise<Setting> {
    const { data } = await http.put<{ data: Setting }>(`/settings/${encodeURIComponent(key)}`, {
      value,
    })
    return data.data
  },

  /** DELETE /settings/{key}: ripristina il valore predefinito. */
  async reset(key: string): Promise<Setting> {
    const { data } = await http.delete<{ data: Setting }>(`/settings/${encodeURIComponent(key)}`)
    return data.data
  },
}
