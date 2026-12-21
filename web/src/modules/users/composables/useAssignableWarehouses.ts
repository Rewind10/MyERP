import { computed, onMounted, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'

import { errorMessage } from '@/core/http/errorMessage'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import { warehousesApi } from '@/modules/warehouses/api/warehousesApi'
import type { Warehouse } from '@/modules/warehouses/types/warehouses'

/**
 * Magazzini a cui assegnare agent e operator, per filtri e moduli del modulo Utenti.
 *
 * Servono solo all'admin (il su gestisce gli admin, che non hanno magazzino) e solo
 * l'admin può leggerli (permesso manage-warehouses): per gli altri l'elenco resta vuoto.
 * Un errore di caricamento è segnalato ma non blocca la pagina.
 */
export function useAssignableWarehouses() {
  const { t, te } = useI18n()
  const toast = useToast()
  const auth = useAuthStore()

  const enabled = computed(() => auth.user?.role === 'admin')
  const warehouses = shallowRef<Warehouse[]>([])

  onMounted(async () => {
    if (!enabled.value) return
    try {
      warehouses.value = await warehousesApi.options()
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
    }
  })

  return { enabled, warehouses }
}
