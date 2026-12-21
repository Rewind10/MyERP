<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Tag from 'primevue/tag'

import AppDataTable from '@/shared/components/AppDataTable.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useQuantity } from '@/shared/composables/useQuantity'
import { useServerTable } from '@/shared/composables/useServerTable'
import { assignmentsApi } from '../api/catalogApi'
import type { Assignment } from '../types/catalog'

/**
 * Pagina "I miei articoli" (solo agent): articoli che l'agent può ordinare alla sede,
 * con la giacenza massima. In sola lettura; con il passo 4 mostrerà anche la giacenza.
 * Un articolo disattivato resta in elenco, segnalato, ma non sarà ordinabile.
 */
const { t } = useI18n()
const { formatQuantity } = useQuantity()

const table = useServerTable<Assignment>({
  fetch: assignmentsApi.mine,
  filterKeys: ['search'],
})

const search = useDebouncedFilter(table, 'search')
</script>

<template>
  <div class="app-page">
    <PageHeader
      icon="pi pi-box"
      tone="purple"
      :title="t('catalog.myArticles.title')"
      :subtitle="t('catalog.myArticles.subtitle')"
    />

    <AppDataTable :table="table" :skeleton-columns="4">
      <template #toolbar>
        <div class="app-filters">
          <IconField class="search">
            <InputIcon class="pi pi-search" />
            <InputText
              v-model="search"
              :placeholder="t('catalog.assignments.searchPlaceholder')"
              :aria-label="t('common.actions.search')"
              fluid
            />
          </IconField>
        </div>
      </template>

      <Column field="article" :header="t('catalog.fields.sku')" sortable>
        <template #body="{ data }">
          <span class="app-code">{{ data.article.sku }}</span>
        </template>
      </Column>
      <Column :header="t('catalog.fields.article')">
        <template #body="{ data }">
          <div class="app-cell-stack">
            <strong>{{ data.article.name }}</strong>
            <span class="app-muted">{{ data.article.category }}</span>
          </div>
        </template>
      </Column>
      <Column field="max_stock" :header="t('catalog.fields.maxStock')" sortable>
        <template #body="{ data }">
          <strong>
            {{ formatQuantity(data.max_stock, data.article.unit.decimals, data.article.unit.code) }}
          </strong>
        </template>
      </Column>
      <Column :header="t('catalog.fields.status')">
        <template #body="{ data }">
          <Tag
            v-if="!data.article.is_active"
            :value="t('catalog.myArticles.notOrderable')"
            severity="warn"
            icon="pi pi-exclamation-circle"
            rounded
          />
          <Tag
            v-else
            :value="t('catalog.myArticles.orderable')"
            severity="success"
            icon="pi pi-check"
            rounded
          />
        </template>
      </Column>
    </AppDataTable>
  </div>
</template>
