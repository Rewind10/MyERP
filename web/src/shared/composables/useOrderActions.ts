import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'

import { ApiError } from '@/core/http/apiError'
import { errorMessage } from '@/core/http/errorMessage'
import type { AnyOrder, OrderActionButton, OrderConfig } from '@/shared/types/orders'

/**
 * Azioni sull'ordine (di ogni tipo): passaggi di stato ed eliminazione della bozza,
 * ciascuna con una conferma. Il rifiuto (config.rejectAction) apre la finestra del motivo:
 * qui si esegue solo la chiamata, con reject().
 *
 * Testi in <config.i18n>.actions.<azione>: label, confirmTitle, confirmMessage, done.
 * Dopo un passaggio riuscito l'ordine aggiornato va a `onUpdated`; se l'invio supera i
 * limiti (config.limitErrorCode) l'ordine viene ricaricato, così le righe da correggere si
 * vedono evidenziate.
 */
export function useOrderActions<TOrder extends AnyOrder>(
  config: OrderConfig<TOrder>,
  onUpdated: (order: TOrder) => void,
) {
  const { t, te } = useI18n()
  const toast = useToast()
  const confirm = useConfirm()
  const router = useRouter()
  /** Azione in corso, per mostrare l'attesa sul pulsante. */
  const running = ref<string | null>(null)

  /** Testo di un'azione. */
  function text(action: string, key: string, params: Record<string, unknown> = {}): string {
    return t(`${config.i18n}.actions.${action}.${key}`, params)
  }

  /** Pulsanti delle azioni consentite sull'ordine. */
  function buttons(order: TOrder): OrderActionButton[] {
    return config.buttons.filter((button) => order.actions.includes(button.action))
  }

  async function run(order: TOrder, action: string, reason?: string | null): Promise<boolean> {
    running.value = action
    try {
      onUpdated(await config.api.transition(order.id, action, reason))
      toast.add({ severity: 'success', summary: text(action, 'done'), life: 3000 })
      return true
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
      if (e instanceof ApiError && e.code === config.limitErrorCode) {
        onUpdated(await config.api.get(order.id))
      }
      return false
    } finally {
      running.value = null
    }
  }

  async function remove(order: TOrder): Promise<void> {
    running.value = 'delete'
    try {
      await config.api.remove(order.id)
      toast.add({ severity: 'success', summary: text('delete', 'done'), life: 3000 })
      await router.push(config.listRoute)
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
    } finally {
      running.value = null
    }
  }

  /** Esegue un'azione dopo la conferma (tranne il rifiuto, che ha la sua finestra). */
  function perform(order: TOrder, action: string): void {
    if (action === 'edit' || action === config.rejectAction) return
    const danger = action === 'delete'
    confirm.require({
      header: text(action, 'confirmTitle'),
      message: text(action, 'confirmMessage', { number: order.number ?? '' }),
      icon: danger ? 'pi pi-exclamation-triangle' : 'pi pi-question-circle',
      acceptProps: { label: text(action, 'label'), severity: danger ? 'danger' : undefined },
      rejectProps: { label: t('common.actions.cancel'), severity: 'secondary', variant: 'outlined' },
      accept: async () => {
        if (danger) {
          await remove(order)
        } else {
          await run(order, action)
        }
      },
    })
  }

  /** Rifiuto con il motivo indicato nella finestra. */
  function reject(order: TOrder, reason: string | null): Promise<boolean> {
    return run(order, config.rejectAction, reason)
  }

  return { running, buttons, perform, reject }
}
