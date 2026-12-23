import type { UserRole } from '@/modules/auth/types/auth'

/**
 * Aspetto di ogni ruolo, usato ovunque un ruolo è mostrato: etichetta del ruolo (RoleTag)
 * e pulsanti "Accedi come…" del login.
 * - severity: colore dell'etichetta di PrimeVue;
 * - icon: icona PrimeIcons;
 * - tone: tonalità delle piastrelle (classi app-tone-* di _components.scss), coerente con severity.
 */
export const ROLE_APPEARANCE: Record<UserRole, { severity: string; icon: string; tone: string }> = {
  su: { severity: 'contrast', icon: 'pi pi-shield', tone: 'slate' },
  admin: { severity: 'info', icon: 'pi pi-building-columns', tone: 'blue' },
  agent: { severity: 'success', icon: 'pi pi-briefcase', tone: 'green' },
  operator: { severity: 'warn', icon: 'pi pi-box', tone: 'orange' },
}
