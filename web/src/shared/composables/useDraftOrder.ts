import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'

import { ApiError } from '@/core/http/apiError'
import { errorMessage } from '@/core/http/errorMessage'
import type { AnyOrder, OrderConfig } from '@/shared/types/orders'

/**
 * "Nuovo ordine" dell'agent (di ogni tipo): crea la bozza con la funzione indicata e ne
 * apre il dettaglio. Se l'agent ha già una bozza (409 draft_already_exists) apre quella,
 * perché se ne può avere una sola.
 */
export function useDraftOrder<TOrder extends AnyOrder>(config: OrderConfig<TOrder>) {
  const router = useRouter()
  const toast = useToast()
  const { t, te } = useI18n()
  const opening = ref(false)

  /**
   * @param create crea la bozza (con i dati richiesti dal tipo di ordine)
   * @returns true se il dettaglio è stato aperto
   */
  async function openDraft(create: () => Promise<TOrder>): Promise<boolean> {
    opening.value = true
    try {
      const order = await create()
      await router.push(config.detailRoute(order.id))
      return true
    } catch (e) {
      const existing =
        e instanceof ApiError && e.code === 'draft_already_exists' ? Number(e.details.order_id) : 0
      if (existing > 0) {
        await router.push(config.detailRoute(existing))
        return true
      }
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
      return false
    } finally {
      opening.value = false
    }
  }

  return { opening, openDraft }
}
