<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Tag from 'primevue/tag'

import AvailableQuantity from '@/modules/stock/components/AvailableQuantity.vue'
import AppDataTable from '@/shared/components/AppDataTable.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useQuantity } from '@/shared/composables/useQuantity'
import { useServerTable } from '@/shared/composables/useServerTable'
import { useStatusFilter } from '@/shared/composables/useStatusFilter'
import { useTableFilter } from '@/shared/composables/useTableFilter'
import { articlesApi } from '../api/catalogApi'
import { useArticleActions } from '../composables/useArticleActions'
import { useCatalogOptions } from '../composables/useCatalogOptions'
import type { Article } from '../types/catalog'

/**
 * Pagina "Articoli" (solo admin).
 *
 * Elenco paginato lato server con ricerca (codice, nome, codice a barre), filtri per
 * categoria, unità di misura e stato, ordinamenti per codice, nome e numero di agent
 * assegnati. Ogni riga riporta la giacenza e il disponibile della sede (esaurito in rosso). Il clic su una riga apre il dettaglio; il menu a tre pallini offre
 * dettaglio, modifica, assegnazioni e attivazione/disattivazione.
 */
const { t } = useI18n()
const router = useRouter()
const { formatQuantity } = useQuantity()

const table = useServerTable<Article>({
  fetch: articlesApi.list,
  filterKeys: ['search', 'category_id', 'unit_id', 'is_active'],
})

const actions = useArticleActions((article) =>
  table.replaceRow((row) => row.id === article.id, article),
)

const search = useDebouncedFilter(table, 'search')
const { status, statusOptions } = useStatusFilter(table)

/** Filtri per categoria e unità, sincronizzati con l'URL. */
const { categories, units } = useCatalogOptions()
const categoryFilter = useTableFilter(table, 'category_id', true)
const unitFilter = useTableFilter(table, 'unit_id', true)
const categoryOptions = computed(() =>
  categories.value.map((c) => ({ label: c.name, value: c.id })),
)
const unitOptions = computed(() =>
  units.value.map((u) => ({ label: `${u.code} · ${u.name}`, value: u.id })),
)

/** Pagina di dettaglio di un articolo, eventualmente in modifica o su una scheda. */
function detailRoute(article: Article, query: Record<string, string> = {}) {
  return { name: 'article-detail', params: { id: article.id }, query }
}

function rowMenu(article: Article) {
  return actions.menuItems(article, {
    open: () => router.push(detailRoute(article)),
    edit: () => router.push(detailRoute(article, { edit: '1' })),
    assignments: () => router.push(detailRoute(article, { tab: 'assignments' })),
  })
}
</script>

<template>
  <div class="app-page">
    <PageHeader
      icon="pi pi-box"
      tone="purple"
      :title="t('catalog.articles.title')"
      :subtitle="t('catalog.articles.subtitle')"
    >
      <template #actions>
        <Button
          :label="t('catalog.articles.new')"
          icon="pi pi-plus"
          @click="router.push({ name: 'article-create' })"
        />
      </template>
    </PageHeader>

    <AppDataTable
      :table="table"
      :skeleton-columns="8"
      :row-to="(article: Article) => detailRoute(article)"
    >
      <template #toolbar>
        <div class="app-filters">
          <IconField class="search">
            <InputIcon class="pi pi-search" />
            <InputText
              v-model="search"
              :placeholder="t('catalog.articles.searchPlaceholder')"
              :aria-label="t('common.actions.search')"
              fluid
            />
          </IconField>
          <Select
            v-model="categoryFilter"
            :options="categoryOptions"
            option-label="label"
            option-value="value"
            :placeholder="t('catalog.articles.allCategories')"
            :aria-label="t('catalog.articles.allCategories')"
            show-clear
            filter
            class="filter"
          />
          <Select
            v-model="unitFilter"
            :options="unitOptions"
            option-label="label"
            option-value="value"
            :placeholder="t('catalog.articles.allUnits')"
            :aria-label="t('catalog.articles.allUnits')"
            show-clear
            class="filter"
          />
          <Select
            v-model="status"
            :options="statusOptions"
            option-label="label"
            option-value="value"
            :placeholder="t('common.status.all')"
            :aria-label="t('common.status.all')"
            show-clear
            class="filter"
          />
        </div>
      </template>

      <Column field="sku" :header="t('catalog.fields.sku')" sortable>
        <template #body="{ data }">
          <span class="app-code">{{ data.sku }}</span>
        </template>
      </Column>
      <Column field="name" :header="t('catalog.fields.name')" sortable>
        <template #body="{ data }">
          <div class="app-cell-with-icon">
            <span class="app-icon-badge app-icon-badge--sm app-tone-purple" aria-hidden="true">
              <i class="pi pi-box" />
            </span>
            <div class="app-cell-stack">
              <RouterLink :to="detailRoute(data)" class="app-row-link">{{ data.name }}</RouterLink>
              <span class="app-muted">{{ data.category.name }}</span>
            </div>
          </div>
        </template>
      </Column>
      <Column :header="t('catalog.fields.unit')">
        <template #body="{ data }">
          <Tag v-tooltip.top="data.unit.name" :value="data.unit.code" severity="secondary" />
        </template>
      </Column>
      <Column :header="t('stock.fields.headquartersStock')">
        <template #body="{ data }">
          {{ formatQuantity(data.headquarters_stock.on_hand, data.unit.decimals) }}
        </template>
      </Column>
      <Column :header="t('stock.fields.available')">
        <template #body="{ data }">
          <AvailableQuantity
            :value="data.headquarters_stock.available"
            :decimals="data.unit.decimals"
            :unit-code="data.unit.code"
          />
        </template>
      </Column>
      <Column field="assignments_count" :header="t('catalog.fields.agentsCount')" sortable>
        <template #body="{ data }">
          <span class="app-count">{{ data.assignments_count ?? 0 }}</span>
        </template>
      </Column>
      <Column :header="t('catalog.fields.status')">
        <template #body="{ data }">
          <StatusTag :active="data.is_active" />
        </template>
      </Column>
      <Column class="app-actions-column">
        <template #body="{ data }">
          <RowActionsMenu :items="rowMenu(data)" />
        </template>
      </Column>
    </AppDataTable>
  </div>
</template>
