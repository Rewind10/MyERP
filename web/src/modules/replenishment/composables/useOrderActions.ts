import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'

import { ApiError } from '@/core/http/apiError'
import { errorMessage } from '@/core/http/errorMessage'
import { replenishmentApi, type OrderTransition } from '../api/replenishmentApi'
import type { OrderAction, ReplenishmentOrder } from '../types/replenishment'

/** Pulsante di un'azione dell'ordine. */
export interface OrderActionButton {
  action: OrderAction
  icon: string
  severity?: string
  variant?: string
}

/** Aspetto dei pulsanti, nell'ordine in cui compaiono; "edit" non ha un pulsante. */
const BUTTONS: OrderActionButton[] = [
  { action: 'delete', icon: 'pi pi-trash', severity: 'danger', variant: 'outlined' },
  { action: 'reject', icon: 'pi pi-times', severity: 'danger', variant: 'outlined' },
  { action: 'submit', icon: 'pi pi-send' },
  { action: 'accept', icon: 'pi pi-check' },
  { action: 'ship', icon: 'pi pi-truck' },
  { action: 'receive', icon: 'pi pi-box' },
]

/**
 * Azioni sull'ordine (invio, accettazione, spedizione, ricevimento, eliminazione della
 * bozza), ciascuna con una conferma. Il rifiuto apre la finestra del motivo: qui si esegue
 * solo la chiamata.
 *
 * Dopo un passaggio riuscito l'ordine aggiornato va a `onUpdated`; se l'invio supera i
 * limiti (409 replenishment_limit_exceeded) l'ordine viene ricaricato, così le righe da
 * correggere si vedono evidenziate.
 */
export function useOrderActions(onUpdated: (order: ReplenishmentOrder) => void) {
  const { t, te } = useI18n()
  const toast = useToast()
  const confirm = useConfirm()
  const router = useRouter()
  /** Azione in corso, per mostrare l'attesa sul pulsante. */
  const running = ref<OrderAction | null>(null)

  /** Pulsanti delle azioni consentite sull'ordine. */
  function buttons(order: ReplenishmentOrder): OrderActionButton[] {
    return BUTTONS.filter((button) => order.actions.includes(button.action))
  }

  async function run(order: ReplenishmentOrder, transition: OrderTransition, reason?: string | null): Promise<boolean> {
    running.value = transition
    try {
      onUpdated(await replenishmentApi.transition(order.id, transition, reason))
      toast.add({ severity: 'success', summary: t(`replenishment.actions.${transition}.done`), life: 3000 })
      return true
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
      if (e instanceof ApiError && e.code === 'replenishment_limit_exceeded') {
        onUpdated(await replenishmentApi.get(order.id))
      }
      return false
    } finally {
      running.value = null
    }
  }

  /** Esegue un'azione dopo la conferma (tranne il rifiuto, che ha la sua finestra). */
  function perform(order: ReplenishmentOrder, action: OrderAction): void {
    if (action === 'edit' || action === 'reject') return
    confirm.require({
      header: t(`replenishment.actions.${action}.confirmTitle`),
      message: t(`replenishment.actions.${action}.confirmMessage`, { number: order.number ?? '' }),
      icon: action === 'delete' ? 'pi pi-exclamation-triangle' : 'pi pi-question-circle',
      acceptProps: {
        label: t(`replenishment.actions.${action}.label`),
        severity: action === 'delete' ? 'danger' : undefined,
      },
      rejectProps: { label: t('common.actions.cancel'), severity: 'secondary', variant: 'outlined' },
      accept: async () => {
        if (action === 'delete') {
          await remove(order)
        } else {
          await run(order, action)
        }
      },
    })
  }

  async function remove(order: ReplenishmentOrder): Promise<void> {
    running.value = 'delete'
    try {
      await replenishmentApi.remove(order.id)
      toast.add({ severity: 'success', summary: t('replenishment.actions.delete.done'), life: 3000 })
      await router.push({ name: 'replenishment-orders' })
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
    } finally {
      running.value = null
    }
  }

  /** Rifiuto con il motivo indicato nella finestra. */
  function reject(order: ReplenishmentOrder, reason: string | null): Promise<boolean> {
    return run(order, 'reject', reason)
  }

  return { running, buttons, perform, reject }
}
