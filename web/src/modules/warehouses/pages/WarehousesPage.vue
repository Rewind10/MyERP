<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'

import { errorMessage } from '@/core/http/errorMessage'
import AppDataTable from '@/shared/components/AppDataTable.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useServerTable } from '@/shared/composables/useServerTable'
import { warehousesApi } from '../api/warehousesApi'
import WarehouseFormDialog from '../components/WarehouseFormDialog.vue'
import type { Warehouse } from '../types/warehouses'

/**
 * Pagina "Magazzini" (solo admin).
 *
 * Elenco paginato lato server con ricerca (codice, nome, città), filtro per stato
 * e ordinamento per codice, nome e città; creazione e modifica in una finestra;
 * attivazione e disattivazione con conferma. Un magazzino con utenti attivi non si
 * disattiva: il back-end risponde 409 e il messaggio lo spiega.
 */
const { t, te } = useI18n()
const toast = useToast()
const confirm = useConfirm()

const table = useServerTable<Warehouse>({
  fetch: warehousesApi.list,
  filterKeys: ['search', 'is_active'],
})

/** Ricerca: il filtro parte dopo una breve pausa nella digitazione. */
const search = useDebouncedFilter(table, 'search')

/** Filtro per stato, sincronizzato con l'URL. */
const status = ref<string | null>(table.query.filters.is_active ?? null)
watch(status, (value) => table.setFilter('is_active', value))
const statusOptions = [
  { label: t('common.status.active'), value: '1' },
  { label: t('common.status.inactive'), value: '0' },
]

const dialogVisible = ref(false)
const editing = ref<Warehouse | null>(null)
const busyId = ref<number | null>(null)

function openCreate(): void {
  editing.value = null
  dialogVisible.value = true
}

function openEdit(warehouse: Warehouse): void {
  editing.value = warehouse
  dialogVisible.value = true
}

/** Dopo il salvataggio: un nuovo magazzino ricarica l'elenco, una modifica aggiorna la riga. */
function onSaved(warehouse: Warehouse): void {
  if (editing.value) {
    table.replaceRow((row) => row.id === warehouse.id, warehouse)
    toast.add({ severity: 'success', summary: t('warehouses.updated'), life: 3000 })
  } else {
    table.reload()
    toast.add({ severity: 'success', summary: t('warehouses.created'), life: 3000 })
  }
}

/** Attiva o disattiva un magazzino; la disattivazione chiede conferma. */
function toggleActive(warehouse: Warehouse): void {
  const run = async () => {
    busyId.value = warehouse.id
    try {
      const updated = warehouse.is_active
        ? await warehousesApi.deactivate(warehouse.id)
        : await warehousesApi.activate(warehouse.id)
      table.replaceRow((row) => row.id === updated.id, updated)
      toast.add({
        severity: 'success',
        summary: updated.is_active ? t('warehouses.activated') : t('warehouses.deactivated'),
        life: 3000,
      })
    } catch (e) {
      toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
    } finally {
      busyId.value = null
    }
  }

  if (!warehouse.is_active) {
    run()
    return
  }
  confirm.require({
    header: t('warehouses.confirmDeactivate.title'),
    message: t('warehouses.confirmDeactivate.message', { name: warehouse.name }),
    icon: 'pi pi-exclamation-triangle',
    acceptProps: { label: t('common.actions.deactivate'), severity: 'danger' },
    rejectProps: { label: t('common.actions.cancel'), severity: 'secondary', variant: 'outlined' },
    accept: run,
  })
}
</script>

<template>
  <div class="warehouses-page">
    <PageHeader :title="t('warehouses.title')" :subtitle="t('warehouses.subtitle')">
      <template #actions>
        <Button :label="t('warehouses.new')" icon="pi pi-plus" @click="openCreate" />
      </template>
    </PageHeader>

    <div class="filters">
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

    <AppDataTable :table="table" :skeleton-columns="5">
      <Column field="code" :header="t('warehouses.fields.code')" sortable>
        <template #body="{ data }">
          <span class="code">{{ data.code }}</span>
        </template>
      </Column>
      <Column field="name" :header="t('warehouses.fields.name')" sortable />
      <Column field="city" :header="t('warehouses.fields.city')" sortable>
        <template #body="{ data }">
          <div class="place">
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
      <Column :header="t('common.table.actions')" class="actions-column">
        <template #body="{ data }">
          <div class="row-actions">
            <Button
              v-tooltip.top="t('common.actions.edit')"
              icon="pi pi-pencil"
              :aria-label="t('common.actions.edit')"
              severity="secondary"
              variant="text"
              rounded
              @click="openEdit(data)"
            />
            <Button
              v-tooltip.top="
                data.is_active ? t('common.actions.deactivate') : t('common.actions.activate')
              "
              :icon="data.is_active ? 'pi pi-ban' : 'pi pi-replay'"
              :aria-label="
                data.is_active ? t('common.actions.deactivate') : t('common.actions.activate')
              "
              :severity="data.is_active ? 'danger' : 'success'"
              variant="text"
              rounded
              :loading="busyId === data.id"
              @click="toggleActive(data)"
            />
          </div>
        </template>
      </Column>
    </AppDataTable>

    <WarehouseFormDialog v-model:visible="dialogVisible" :warehouse="editing" @saved="onSaved" />
  </div>
</template>

<style scoped lang="scss">
.warehouses-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;

  .search {
    flex: 1 1 280px;
    max-width: 420px;
  }

  .filter {
    min-width: 200px;
  }
}

.code {
  font-weight: 600;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
}

.place {
  display: flex;
  flex-direction: column;
  gap: 0.125rem;
}

.row-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.25rem;
}

:deep(.actions-column) {
  width: 1%;
  white-space: nowrap;
  text-align: right;
}
</style>
