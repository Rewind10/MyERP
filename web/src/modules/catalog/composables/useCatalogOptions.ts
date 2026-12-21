import { onMounted, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'

import { errorMessage } from '@/core/http/errorMessage'
import { categoriesApi, unitsApi } from '../api/catalogApi'
import type { Category, Unit } from '../types/catalog'

/**
 * Categorie e unità di misura (anche disattivate) per filtri e moduli degli articoli,
 * caricate all'apertura della pagina. Le liste di scelta dei moduli mostrano solo
 * quelle attive, più quella già usata dall'articolo in modifica.
 * Un errore di caricamento è segnalato ma non blocca la pagina.
 */
export function useCatalogOptions() {
  const { t, te } = useI18n()
  const toast = useToast()

  const categories = shallowRef<Category[]>([])
  const units = shallowRef<Unit[]>([])

  onMounted(async () => {
    try {
      const [c, u] = await Promise.all([categoriesApi.options(), unitsApi.options()])
      categories.value = c
      units.value = u
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
    }
  })

  return { categories, units }
}
