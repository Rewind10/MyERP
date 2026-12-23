import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'

import { ApiError } from '@/core/http/apiError'
import { errorMessage } from '@/core/http/errorMessage'
import { replenishmentApi } from '../api/replenishmentApi'

/**
 * "Nuovo ordine" dell'agent: crea la bozza e ne apre il dettaglio. Se l'agent ha già una
 * bozza (409 draft_already_exists) apre quella, perché se ne può avere una sola.
 */
export function useDraftOrder() {
  const router = useRouter()
  const toast = useToast()
  const { t, te } = useI18n()
  const opening = ref(false)

  async function openDraft(): Promise<void> {
    opening.value = true
    try {
      const order = await replenishmentApi.createDraft()
      await router.push({ name: 'replenishment-order-detail', params: { id: order.id } })
    } catch (e) {
      const existing = e instanceof ApiError && e.code === 'draft_already_exists' ? Number(e.details.order_id) : 0
      if (existing > 0) {
        await router.push({ name: 'replenishment-order-detail', params: { id: existing } })
      } else {
        toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
      }
    } finally {
      opening.value = false
    }
  }

  return { opening, openDraft }
}
