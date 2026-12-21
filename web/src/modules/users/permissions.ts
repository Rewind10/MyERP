import type { UserRole } from '@/modules/auth/types/auth'

/**
 * Ruoli che un utente può gestire, come nella UserPolicy del back-end:
 * su gestisce gli admin, admin gestisce agent e operator, gli altri nessuno.
 *
 * Serve solo a costruire l'interfaccia (filtri, scelta del ruolo nel modulo):
 * il controllo vero resta sul back-end, che rifiuta qualsiasi altra operazione.
 */
const MANAGEABLE_ROLES: Record<UserRole, UserRole[]> = {
  su: ['admin'],
  admin: ['agent', 'operator'],
  agent: [],
  operator: [],
}

export function manageableRoles(role: UserRole): UserRole[] {
  return MANAGEABLE_ROLES[role]
}

/** Ruoli legati a un magazzino: per loro il magazzino è obbligatorio. */
export const WAREHOUSE_ROLES: UserRole[] = ['agent', 'operator']
