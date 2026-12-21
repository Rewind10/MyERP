<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'

import AppDataTable from '@/shared/components/AppDataTable.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useDialogRegistry } from '@/shared/composables/useDialogRegistry'
import { useServerTable } from '@/shared/composables/useServerTable'
import { useStatusFilter } from '@/shared/composables/useStatusFilter'
import { categoriesApi } from '../api/catalogApi'
import CategoryFormDialog from '../components/CategoryFormDialog.vue'
import type { Category } from '../types/catalog'

/**
 * Pagina "Categorie" (solo admin).
 *
 * Elenco con ricerca per nome, filtro per stato e numero di articoli; creazione e
 * modifica in una finestra (pochi dati: niente pagina di dettaglio). Una categoria
 * disattivata resta sugli articoli che la usano ma non si può scegliere per i nuovi.
 */
const { t } = useI18n()

const table = useServerTable<Category>({
  fetch: categoriesApi.list,
  filterKeys: ['search', 'is_active'],
})

const search = useDebouncedFilter(table, 'search')
/** Filtro per stato, sincronizzato con l'URL. */
const { status, statusOptions } = useStatusFilter(table)

const { dialogVisible, editing, openDialog, onSaved, rowMenu } = useDialogRegistry<Category>(
  table,
  {
    activate: categoriesApi.activate,
    deactivate: categoriesApi.deactivate,
    texts: () => ({
      created: t('catalog.categories.created'),
      updated: t('catalog.categories.updated'),
      activated: t('catalog.categories.activated'),
      deactivated: t('catalog.categories.deactivated'),
      confirmTitle: t('catalog.categories.confirmDeactivate.title'),
      confirmMessage: (c) => t('catalog.categories.confirmDeactivate.message', { name: c.name }),
    }),
  },
)
</script>

<template>
  <div class="app-page">
    <PageHeader
      icon="pi pi-tags"
      tone="teal"
      :title="t('catalog.categories.title')"
      :subtitle="t('catalog.categories.subtitle')"
    >
      <template #actions>
        <Button :label="t('catalog.categories.new')" icon="pi pi-plus" @click="openDialog(null)" />
      </template>
    </PageHeader>

    <AppDataTable :table="table" :skeleton-columns="4">
      <template #toolbar>
        <div class="app-filters">
          <IconField class="search">
            <InputIcon class="pi pi-search" />
            <InputText
              v-model="search"
              :placeholder="t('catalog.categories.searchPlaceholder')"
              :aria-label="t('common.actions.search')"
              fluid
            />
          </IconField>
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

      <Column field="name" :header="t('catalog.fields.name')" sortable>
        <template #body="{ data }">
          <div class="app-cell-with-icon">
            <span class="app-icon-badge app-icon-badge--sm app-tone-teal" aria-hidden="true">
              <i class="pi pi-tag" />
            </span>
            <div class="app-cell-stack">
              <strong>{{ data.name }}</strong>
              <span v-if="data.description" class="app-muted">{{ data.description }}</span>
            </div>
          </div>
        </template>
      </Column>
      <Column field="articles_count" :header="t('catalog.fields.articlesCount')" sortable>
        <template #body="{ data }">
          <span class="app-count">{{ data.articles_count ?? 0 }}</span>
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

    <CategoryFormDialog v-model:visible="dialogVisible" :category="editing" @saved="onSaved" />
  </div>
</template>
