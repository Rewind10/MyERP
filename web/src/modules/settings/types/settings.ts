/**
 * Impostazione di sistema, come restituita da GET /settings
 * (docs/api/endpoints.md, sezione Impostazioni).
 */
export interface Setting {
  /** Chiave, es. "auth.access_token_ttl_minutes". */
  key: string
  /** Gruppo ricavato dal prefisso della chiave, es. "auth". */
  group: string
  type: 'int' | 'bool' | 'string'
  value: number | boolean | string
  default: number | boolean | string
  min: number | null
  max: number | null
  /** true se il valore è diverso da quello predefinito perché personalizzato. */
  customized: boolean
  updated_at: string | null
  updated_by: { id: number; name: string } | null
}
