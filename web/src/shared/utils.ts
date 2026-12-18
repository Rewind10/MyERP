/**
 * Iniziali di un nome per gli avatar: prima lettera delle prime due parole,
 * in maiuscolo (es. "Mario Rossi" → "MR", "Admin" → "A").
 */
export function initials(name: string): string {
  return name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join('')
}
