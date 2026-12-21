import { ref, type Ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'
import { useToast } from 'primevue/usetoast'

import { useActivation, type ActivationTexts } from './useActivation'
import type { ServerTable } from './useServerTable'

/** Testi di un'anagrafica gestita in finestra (già tradotti). */
export interface DialogRegistryTexts<T> extends ActivationTexts<T> {
  created: string
  updated: string
}

/** Opzioni di useDialogRegistry. */
export interface DialogRegistryOptions<T> {
  activate: (id: number) => Promise<T>
  deactivate: (id: number) => Promise<T>
  texts: () => DialogRegistryTexts<T>
}

/**
 * Logica comune delle anagrafiche piccole gestite in una finestra di dialogo, senza
 * pagina di dettaglio (categorie, unità di misura…):
 *
 * - apertura della finestra in creazione (openDialog(null)) o in modifica (openDialog(item));
 * - dopo il salvataggio: un nuovo elemento ricarica l'elenco, una modifica aggiorna solo la riga;
 * - menu a tre pallini con "Modifica" e attivazione/disattivazione (useActivation).
 *
 * La pagina dichiara solo colonne, filtri e la finestra del proprio modulo.
 */
export function useDialogRegistry<T extends { id: number; is_active: boolean }>(
  table: ServerTable<T>,
  options: DialogRegistryOptions<T>,
) {
  const { t } = useI18n()
  const toast = useToast()

  const dialogVisible = ref(false)
  const editing = ref(null) as Ref<T | null>

  /** Sostituisce la riga aggiornata senza ricaricare l'elenco. */
  function replace(item: T): void {
    table.replaceRow((row) => row.id === item.id, item)
  }

  const activation = useActivation<T>({
    activate: options.activate,
    deactivate: options.deactivate,
    onUpdated: replace,
    texts: options.texts,
  })

  /** Apre la finestra: con un elemento in modifica, con null in creazione. */
  function openDialog(item: T | null): void {
    editing.value = item
    dialogVisible.value = true
  }

  /** Esito del salvataggio nella finestra. */
  function onSaved(item: T): void {
    const texts = options.texts()
    if (editing.value) {
      replace(item)
    } else {
      table.reload()
    }
    toast.add({
      severity: 'success',
      summary: editing.value ? texts.updated : texts.created,
      life: 3000,
    })
  }

  /** Voci del menu a tre pallini di una riga. */
  function rowMenu(item: T): MenuItem[] {
    return [
      { label: t('common.actions.edit'), icon: 'pi pi-pencil', command: () => openDialog(item) },
      { separator: true },
      activation.menuItem(item),
    ]
  }

  return { dialogVisible, editing, openDialog, onSaved, rowMenu }
}
