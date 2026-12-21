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
import { unitsApi } from '../api/catalogApi'
import UnitFormDialog from '../components/UnitFormDialog.vue'
import type { Unit } from '../types/catalog'

/**
 * Pagina "Unità di misura" (solo admin).
 *
 * Elenco con ricerca per sigla e nome, filtro per stato, decimali ammessi e numero di
 * articoli; creazione e modifica in una finestra. I decimali di un'unità già usata non
 * si possono cambiare. Un'unità disattivata resta sugli articoli che la usano ma non si
 * può scegliere per i nuovi.
 */
const { t } = useI18n()

const table = useServerTable<Unit>({
  fetch: unitsApi.list,
  filterKeys: ['search', 'is_active'],
})

const search = useDebouncedFilter(table, 'search')
/** Filtro per stato, sincronizzato con l'URL. */
const { status, statusOptions } = useStatusFilter(table)

const { dialogVisible, editing, openDialog, onSaved, rowMenu } = useDialogRegistry<Unit>(table, {
  activate: unitsApi.activate,
  deactivate: unitsApi.deactivate,
  texts: () => ({
    created: t('catalog.units.created'),
    updated: t('catalog.units.updated'),
    activated: t('catalog.units.activated'),
    deactivated: t('catalog.units.deactivated'),
    confirmTitle: t('catalog.units.confirmDeactivate.title'),
    confirmMessage: (u) => t('catalog.units.confirmDeactivate.message', { name: u.name }),
  }),
})
</script>

<template>
  <div class="app-page">
    <PageHeader
      icon="pi pi-calculator"
      tone="slate"
      :title="t('catalog.units.title')"
      :subtitle="t('catalog.units.subtitle')"
    >
      <template #actions>
        <Button :label="t('catalog.units.new')" icon="pi pi-plus" @click="openDialog(null)" />
      </template>
    </PageHeader>

    <AppDataTable :table="table" :skeleton-columns="5">
      <template #toolbar>
        <div class="app-filters">
          <IconField class="search">
            <InputIcon class="pi pi-search" />
            <InputText
              v-model="search"
              :placeholder="t('catalog.units.searchPlaceholder')"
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

      <Column field="code" :header="t('catalog.fields.unitCode')" sortable>
        <template #body="{ data }">
          <span class="app-code">{{ data.code }}</span>
        </template>
      </Column>
      <Column field="name" :header="t('catalog.fields.name')" sortable />
      <Column :header="t('catalog.fields.decimals')">
        <template #body="{ data }">
          <span class="app-muted">
            {{
              data.decimals === 0
                ? t('catalog.units.integer')
                : t('catalog.units.upToDecimals', { decimals: data.decimals })
            }}
          </span>
        </template>
      </Column>
      <Column :header="t('catalog.fields.articlesCount')">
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

    <UnitFormDialog v-model:visible="dialogVisible" :unit="editing" @saved="onSaved" />
  </div>
</template>
