<script setup lang="ts">
import { useRouter } from 'vue-router'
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
import { useServerTable } from '@/shared/composables/useServerTable'
import { useStatusFilter } from '@/shared/composables/useStatusFilter'
import { warehousesApi } from '../api/warehousesApi'
import { useWarehouseActions } from '../composables/useWarehouseActions'
import type { Warehouse } from '../types/warehouses'

/**
 * Pagina "Magazzini" (solo admin).
 *
 * Elenco paginato lato server con ricerca (codice, nome, città), filtro per stato
 * e ordinamento per codice, nome e città. Il clic su una riga apre il dettaglio;
 * il menu a tre pallini offre dettaglio, modifica e attivazione/disattivazione.
 * La creazione avviene in una pagina dedicata.
 */
const { t } = useI18n()
const router = useRouter()

const table = useServerTable<Warehouse>({
  fetch: warehousesApi.list,
  filterKeys: ['search', 'is_active'],
})

const actions = useWarehouseActions((warehouse) =>
  table.replaceRow((row) => row.id === warehouse.id, warehouse),
)

/** Ricerca: il filtro parte dopo una breve pausa nella digitazione. */
const search = useDebouncedFilter(table, 'search')

/** Filtro per stato, sincronizzato con l'URL. */
const { status, statusOptions } = useStatusFilter(table)

/** Pagina di dettaglio di un magazzino; con edit si apre in modalità modifica. */
function detailRoute(warehouse: Warehouse, edit = false) {
  return {
    name: 'warehouse-detail',
    params: { id: warehouse.id },
    query: edit ? { edit: '1' } : {},
  }
}

/** Voci del menu a tre pallini di una riga. */
function rowMenu(warehouse: Warehouse) {
  return actions.menuItems(warehouse, {
    open: () => router.push(detailRoute(warehouse)),
    edit: () => router.push(detailRoute(warehouse, true)),
  })
}
</script>

<template>
  <div class="app-page">
    <PageHeader :title="t('warehouses.title')" :subtitle="t('warehouses.subtitle')">
      <template #actions>
        <Button
          :label="t('warehouses.new')"
          icon="pi pi-plus"
          @click="router.push({ name: 'warehouse-create' })"
        />
      </template>
    </PageHeader>

    <AppDataTable
      :table="table"
      :skeleton-columns="5"
      :row-to="(warehouse: Warehouse) => detailRoute(warehouse)"
    >
      <template #toolbar>
        <div class="app-filters">
          <IconField class="search">
            <InputIcon class="pi pi-search" />
            <InputText
              v-model="search"
              :placeholder="t('warehouses.searchPlaceholder')"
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

      <Column field="code" :header="t('warehouses.fields.code')" sortable>
        <template #body="{ data }">
          <span class="app-code">{{ data.code }}</span>
        </template>
      </Column>
      <Column field="name" :header="t('warehouses.fields.name')" sortable>
        <template #body="{ data }">
          <div class="warehouse">
            <span class="app-icon-badge app-icon-badge--sm" aria-hidden="true">
              <i class="pi pi-building" />
            </span>
            <RouterLink :to="detailRoute(data)" class="app-row-link">{{ data.name }}</RouterLink>
          </div>
        </template>
      </Column>
      <Column field="city" :header="t('warehouses.fields.city')" sortable>
        <template #body="{ data }">
          <div class="app-cell-stack">
            <span>{{ data.city }} ({{ data.province }})</span>
            <span class="app-muted">{{ data.address }}</span>
          </div>
        </template>
      </Column>
      <Column :header="t('warehouses.fields.status')">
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

<style scoped lang="scss">
.warehouse {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
</style>
