import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'

import { errorMessage } from '@/core/http/errorMessage'
import { usersApi } from '../api/usersApi'
import type { User } from '../types/users'

/** Azioni di navigazione offerte dal menu, diverse tra elenco e dettaglio. */
export interface UserMenuNavigation {
  /** Apre il dettaglio (solo dall'elenco). */
  open?: () => void
  /** Passa alla modifica. */
  edit: () => void
}

/**
 * Azioni su un utente condivise tra la pagina "Utenti" e il dettaglio:
 * attivazione e disattivazione (con conferma), nuova password temporanea (con conferma)
 * e voci del menu a tre pallini.
 *
 * La password temporanea generata resta in `temporaryPassword` finché la pagina non la
 * mostra e l'utente non chiude la finestra (closePassword), poi viene dimenticata.
 *
 * @param onUpdated chiamata con l'utente aggiornato dopo ogni azione riuscita
 */
export function useUserActions(onUpdated: (user: User) => void) {
  const { t, te } = useI18n()
  const toast = useToast()
  const confirm = useConfirm()

  /** Password temporanea da mostrare (una sola volta) ed email dell'utente a cui appartiene. */
  const temporaryPassword = ref<string | null>(null)
  const passwordOwner = ref('')

  /** Mostra una password temporanea appena generata. */
  function showPassword(user: User, password: string): void {
    passwordOwner.value = user.email
    temporaryPassword.value = password
  }

  /** Chiusura della finestra della password: la password viene dimenticata. */
  function closePassword(): void {
    temporaryPassword.value = null
  }

  /** Esegue un'azione, segnala l'esito e comunica l'utente aggiornato. */
  async function run(user: User, action: () => Promise<User>, success: string): Promise<void> {
    try {
      const updated = await action()
      onUpdated(updated)
      toast.add({ severity: 'success', summary: success, life: 3000 })
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
    }
  }

  /** Attiva o disattiva un utente; la disattivazione chiede conferma (chiude le sue sessioni). */
  function toggleActive(user: User): void {
    if (!user.is_active) {
      run(user, () => usersApi.activate(user.id), t('users.activated'))
      return
    }
    confirm.require({
      header: t('users.confirmDeactivate.title'),
      message: t('users.confirmDeactivate.message', { name: user.name }),
      icon: 'pi pi-exclamation-triangle',
      acceptProps: { label: t('common.actions.deactivate'), severity: 'danger' },
      rejectProps: {
        label: t('common.actions.cancel'),
        severity: 'secondary',
        variant: 'outlined',
      },
      accept: () => run(user, () => usersApi.deactivate(user.id), t('users.deactivated')),
    })
  }

  /** Genera una nuova password temporanea, dopo conferma, e la prepara per la finestra. */
  function resetPassword(user: User): void {
    confirm.require({
      header: t('users.confirmReset.title'),
      message: t('users.confirmReset.message', { name: user.name }),
      icon: 'pi pi-key',
      acceptProps: { label: t('users.resetPassword') },
      rejectProps: {
        label: t('common.actions.cancel'),
        severity: 'secondary',
        variant: 'outlined',
      },
      accept: () =>
        run(
          user,
          async () => {
            const result = await usersApi.resetPassword(user.id)
            showPassword(result.user, result.temporaryPassword)
            return result.user
          },
          t('users.passwordReset'),
        ),
    })
  }

  /** Voci del menu a tre pallini di un utente. */
  function menuItems(user: User, navigation: UserMenuNavigation): MenuItem[] {
    return [
      {
        label: t('common.actions.open'),
        icon: 'pi pi-eye',
        command: navigation.open,
        visible: navigation.open !== undefined,
      },
      { label: t('common.actions.edit'), icon: 'pi pi-pencil', command: navigation.edit },
      {
        label: t('users.resetPassword'),
        icon: 'pi pi-key',
        command: () => resetPassword(user),
        visible: user.is_active,
      },
      { separator: true },
      user.is_active
        ? {
            label: t('common.actions.deactivate'),
            icon: 'pi pi-ban',
            danger: true,
            command: () => toggleActive(user),
          }
        : {
            label: t('common.actions.activate'),
            icon: 'pi pi-replay',
            command: () => toggleActive(user),
          },
    ]
  }

  return {
    temporaryPassword,
    passwordOwner,
    showPassword,
    closePassword,
    toggleActive,
    resetPassword,
    menuItems,
  }
}
