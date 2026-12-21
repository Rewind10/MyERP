import { http } from '@/core/http/apiClient'
import { allItems, resourceApi } from '@/core/http/resourceApi'
import { toListParams, type ListQuery, type Paginated } from '@/shared/types/pagination'
import type {
  Article,
  ArticlePayload,
  Assignment,
  AssignmentPayload,
  Category,
  CategoryPayload,
  Unit,
  UnitPayload,
} from '../types/catalog'

/** Categorie (solo admin). */
export const categoriesApi = {
  ...resourceApi<Category, CategoryPayload>('/categories'),
  /** Tutte le categorie ordinate per nome, per le liste di scelta. */
  async options(): Promise<Category[]> {
    return (await categoriesApi.list(allItems('name'))).data
  },
}

/** Unità di misura (solo admin). */
export const unitsApi = {
  ...resourceApi<Unit, UnitPayload>('/units'),
  /** Tutte le unità ordinate per sigla, per le liste di scelta. */
  async options(): Promise<Unit[]> {
    return (await unitsApi.list(allItems('code'))).data
  },
}

/** Articoli (solo admin). */
export const articlesApi = {
  ...resourceApi<Article, ArticlePayload>('/articles'),
  /** Articoli attivi ordinati per codice, per le liste di scelta. */
  async activeOptions(): Promise<Article[]> {
    return (await articlesApi.list(allItems('sku', { is_active: '1' }))).data
  },
}

/** Assegnazioni degli articoli agli agent (solo admin) e articoli dell'agent. */
export const assignmentsApi = {
  /** GET /article-assignments: filtri article_id, agent_id, search. */
  async list(query: ListQuery): Promise<Paginated<Assignment>> {
    const { data } = await http.get<Paginated<Assignment>>('/article-assignments', {
      params: toListParams(query),
    })
    return data
  },
  /** GET /me/articles: articoli assegnati all'agent autenticato. */
  async mine(query: ListQuery): Promise<Paginated<Assignment>> {
    const { data } = await http.get<Paginated<Assignment>>('/me/articles', {
      params: toListParams(query),
    })
    return data
  },
  /** POST /article-assignments */
  async create(payload: AssignmentPayload): Promise<Assignment> {
    const { data } = await http.post<{ data: Assignment }>('/article-assignments', payload)
    return data.data
  },
  /** PUT /article-assignments/{id}: nuova giacenza massima. */
  async update(id: number, maxStock: number): Promise<Assignment> {
    const { data } = await http.put<{ data: Assignment }>(`/article-assignments/${id}`, {
      max_stock: maxStock,
    })
    return data.data
  },
  /** DELETE /article-assignments/{id} */
  async remove(id: number): Promise<void> {
    await http.delete(`/article-assignments/${id}`)
  },
}
