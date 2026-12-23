<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Tag from 'primevue/tag'
import ToggleButton from 'primevue/togglebutton'

import AvailableQuantity from '@/modules/stock/components/AvailableQuantity.vue'
import StockGauge from '@/modules/stock/components/StockGauge.vue'
import AppDataTable from '@/shared/components/AppDataTable.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useQuantity } from '@/shared/composables/useQuantity'
import { useServerTable } from '@/shared/composables/useServerTable'
import { useToggleFilter } from '@/shared/composables/useToggleFilter'
import { assignmentsApi } from '../api/catalogApi'
import type { Assignment } from '../types/catalog'

/**
 * Pagina "I miei articoli" (solo agent): articoli che l'agent può ordinare alla sede, in
 * sola lettura. Per ciascuno: giacenza nel proprio hub rispetto alla giacenza massima
 * (con una barra), impegnato dagli ordini in corso, merce in arrivo con i rifornimenti
 * e disponibile; "Solo esauriti" mostra quelli da riordinare.
 * Un articolo disattivato resta in elenco, segnalato, ma non sarà ordinabile.
 */
const { t } = useI18n()
const { formatQuantity } = useQuantity()

const table = useServerTable<Assignment>({
  fetch: assignmentsApi.mine,
  filterKeys: ['search', 'out_of_stock'],
})

const search = useDebouncedFilter(table, 'search')

/** "Solo esauriti": interruttore collegato al filtro out_of_stock dell'URL. */
const outOfStockOnly = useToggleFilter(table, 'out_of_stock')
</script>

<template>
  <div class="app-page">
    <PageHeader
      icon="pi pi-box"
      tone="purple"
      :title="t('catalog.myArticles.title')"
      :subtitle="t('catalog.myArticles.subtitle')"
    />

    <AppDataTable :table="table" :skeleton-columns="7">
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
          <ToggleButton
            v-model="outOfStockOnly"
            :on-label="t('stock.levels.outOfStockOnly')"
            :off-label="t('stock.levels.outOfStockOnly')"
            on-icon="pi pi-exclamation-circle"
            off-icon="pi pi-filter"
            class="toggle"
          />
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
      <Column field="max_stock" :header="t('stock.fields.onHandOfMax')" sortable>
        <template #body="{ data }">
          <StockGauge
            :on-hand="data.stock.on_hand"
            :max="data.max_stock"
            :decimals="data.article.unit.decimals"
            :unit-code="data.article.unit.code"
          />
        </template>
      </Column>
      <Column :header="t('stock.fields.reserved')">
        <template #body="{ data }">
          <span class="app-muted">
            {{ formatQuantity(data.stock.reserved, data.article.unit.decimals) }}
          </span>
        </template>
      </Column>
      <Column :header="t('stock.fields.incoming')">
        <template #body="{ data }">
          <span v-if="Number(data.incoming) > 0" class="incoming">
            <i class="pi pi-truck" aria-hidden="true" />
            {{ formatQuantity(data.incoming, data.article.unit.decimals, data.article.unit.code) }}
          </span>
          <span v-else class="app-muted">—</span>
        </template>
      </Column>
      <Column field="available" :header="t('stock.fields.available')" sortable>
        <template #body="{ data }">
          <AvailableQuantity
            :value="data.stock.available"
            :decimals="data.article.unit.decimals"
            :unit-code="data.article.unit.code"
          />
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

<style scoped lang="scss">
.toggle {
  height: 2.375rem;
}

.incoming {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  color: var(--p-primary-color);
  font-weight: 600;
}
</style>
