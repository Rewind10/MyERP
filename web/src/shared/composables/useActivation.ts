import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'

import { errorMessage } from '@/core/http/errorMessage'

/** Elemento che si può attivare e disattivare (magazzino, articolo, categoria…). */
interface Activatable {
  id: number
  is_active: boolean
}

/** Testi dell'attivazione di un tipo di elemento (già tradotti, tranne il messaggio di conferma). */
export interface ActivationTexts<T> {
  activated: string
  deactivated: string
  confirmTitle: string
  /** Messaggio della conferma di disattivazione, con i dati dell'elemento. */
  confirmMessage: (item: T) => string
}

/** Opzioni di useActivation. */
export interface ActivationOptions<T extends Activatable> {
  activate: (id: number) => Promise<T>
  deactivate: (id: number) => Promise<T>
  /** Chiamata con l'elemento aggiornato dopo un'azione riuscita. */
  onUpdated: (item: T) => void
  texts: () => ActivationTexts<T>
}

/**
 * Attivazione e disattivazione di un elemento, comune a tutte le anagrafiche.
 *
 * L'attivazione è immediata; la disattivazione chiede conferma. L'esito è segnalato
 * con un messaggio; gli errori del back-end (es. 409 di un magazzino con utenti attivi)
 * mostrano il loro testo tradotto. `menuItem` restituisce la voce per il menu a tre
 * pallini: "Disattiva" in rosso o "Attiva".
 */
export function useActivation<T extends Activatable>(options: ActivationOptions<T>) {
  const { t, te } = useI18n()
  const toast = useToast()
  const confirm = useConfirm()

  async function run(action: () => Promise<T>, success: string): Promise<void> {
    try {
      options.onUpdated(await action())
      toast.add({ severity: 'success', summary: success, life: 3000 })
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
    }
  }

  /** Attiva o disattiva l'elemento (la disattivazione dopo conferma). */
  function toggleActive(item: T): void {
    const texts = options.texts()
    if (!item.is_active) {
      run(() => options.activate(item.id), texts.activated)
      return
    }
    confirm.require({
      header: texts.confirmTitle,
      message: texts.confirmMessage(item),
      icon: 'pi pi-exclamation-triangle',
      acceptProps: { label: t('common.actions.deactivate'), severity: 'danger' },
      rejectProps: {
        label: t('common.actions.cancel'),
        severity: 'secondary',
        variant: 'outlined',
      },
      accept: () => run(() => options.deactivate(item.id), texts.deactivated),
    })
  }

  /** Voce del menu a tre pallini per attivare o disattivare l'elemento. */
  function menuItem(item: T): MenuItem {
    return item.is_active
      ? {
          label: t('common.actions.deactivate'),
          icon: 'pi pi-ban',
          danger: true,
          command: () => toggleActive(item),
        }
      : {
          label: t('common.actions.activate'),
          icon: 'pi pi-replay',
          command: () => toggleActive(item),
        }
  }

  return { toggleActive, menuItem }
}
