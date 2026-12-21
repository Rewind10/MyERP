import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'

import { useActivation } from '@/shared/composables/useActivation'
import { articlesApi } from '../api/catalogApi'
import type { Article } from '../types/catalog'

/** Azioni di navigazione offerte dal menu, diverse tra elenco e dettaglio. */
export interface ArticleMenuNavigation {
  /** Apre il dettaglio (solo dall'elenco). */
  open?: () => void
  /** Passa alla modifica. */
  edit: () => void
  /** Apre la scheda delle assegnazioni. */
  assignments: () => void
}

/**
 * Azioni su un articolo condivise tra la pagina "Articoli" e il dettaglio:
 * attivazione e disattivazione (useActivation) e voci del menu a tre pallini.
 *
 * @param onUpdated chiamata con l'articolo aggiornato dopo ogni azione riuscita
 */
export function useArticleActions(onUpdated: (article: Article) => void) {
  const { t } = useI18n()

  const activation = useActivation<Article>({
    activate: articlesApi.activate,
    deactivate: articlesApi.deactivate,
    onUpdated,
    texts: () => ({
      activated: t('catalog.articles.activated'),
      deactivated: t('catalog.articles.deactivated'),
      confirmTitle: t('catalog.articles.confirmDeactivate.title'),
      confirmMessage: (a) => t('catalog.articles.confirmDeactivate.message', { name: a.name }),
    }),
  })

  /** Voci del menu a tre pallini di un articolo. */
  function menuItems(article: Article, navigation: ArticleMenuNavigation): MenuItem[] {
    return [
      {
        label: t('common.actions.open'),
        icon: 'pi pi-eye',
        command: navigation.open,
        visible: navigation.open !== undefined,
      },
      { label: t('common.actions.edit'), icon: 'pi pi-pencil', command: navigation.edit },
      {
        label: t('catalog.assignments.manage'),
        icon: 'pi pi-users',
        command: navigation.assignments,
      },
      { separator: true },
      activation.menuItem(article),
    ]
  }

  return { toggleActive: activation.toggleActive, menuItems }
}
