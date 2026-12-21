<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Message from 'primevue/message'
import Tab from 'primevue/tab'
import TabList from 'primevue/tablist'
import TabPanel from 'primevue/tabpanel'
import TabPanels from 'primevue/tabpanels'
import Tabs from 'primevue/tabs'

import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import SectionCard from '@/shared/components/SectionCard.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import DetailFields from '@/shared/components/detail/DetailFields.vue'
import DetailHeader from '@/shared/components/detail/DetailHeader.vue'
import SkeletonForm from '@/shared/components/skeletons/SkeletonForm.vue'
import { useDetailPage } from '@/shared/composables/useDetailPage'
import type { DetailField } from '@/shared/types/detail'
import { warehousesApi } from '../api/warehousesApi'
import WarehouseForm from '../components/WarehouseForm.vue'
import { useWarehouseActions } from '../composables/useWarehouseActions'
import type { Warehouse } from '../types/warehouses'

/**
 * Pagina di dettaglio di un magazzino (solo admin).
 *
 * Intestazione con codice, nome, località e stato; azioni "Modifica" e menu a tre
 * pallini (attivazione/disattivazione). Schede: per ora "Dati generali"; con i moduli
 * successivi si aggiungeranno utenti assegnati, stock e ordini. Modifica nella pagina
 * stessa (?edit=1).
 */
const { t, d } = useI18n()
const toast = useToast()

const {
  item: warehouse,
  loading,
  loadError,
  notFound,
  editing,
  tab,
  apply,
  setEditing,
  setTab,
} = useDetailPage<Warehouse>({ fetch: warehousesApi.get, title: (w) => w.name })

const actions = useWarehouseActions(apply)

function onSaved(updated: Warehouse): void {
  apply(updated)
  setEditing(false)
  toast.add({ severity: 'success', summary: t('warehouses.updated'), life: 3000 })
}

/** Voci del menu a tre pallini dell'intestazione (senza "Apri dettaglio"). */
const menu = computed(() =>
  warehouse.value ? actions.menuItems(warehouse.value, { edit: () => setEditing(true) }) : [],
)

/** Campi della scheda "Dati generali". */
const fields = computed<DetailField[]>(() => {
  const w = warehouse.value
  if (!w) return []
  return [
    { key: 'code', icon: 'pi pi-hashtag', label: t('warehouses.fields.code') },
    { key: 'name', icon: 'pi pi-building', label: t('warehouses.fields.name'), value: w.name },
    {
      key: 'address',
      icon: 'pi pi-map-marker',
      label: t('warehouses.fields.address'),
      value: w.address,
      wide: true,
    },
    { key: 'city', icon: 'pi pi-map', label: t('warehouses.fields.city'), value: w.city },
    {
      key: 'province',
      icon: 'pi pi-flag',
      label: t('warehouses.fields.province'),
      value: w.province,
    },
    { key: 'status', icon: 'pi pi-check-circle', label: t('warehouses.fields.status') },
    {
      key: 'created_at',
      icon: 'pi pi-calendar',
      label: t('warehouses.fields.createdAt'),
      value: w.created_at ? d(new Date(w.created_at), 'long') : null,
    },
  ]
})
</script>

<template>
  <div class="warehouse-detail-page">
    <SkeletonForm v-if="loading && !warehouse" :sections="2" :rows="3" />

    <Message v-else-if="notFound" severity="warn" icon="pi pi-search">
      {{ t('warehouses.detail.notFound') }}
      <RouterLink :to="{ name: 'warehouses' }">{{ t('warehouses.detail.backToList') }}</RouterLink>
    </Message>

    <Message v-else-if="loadError" severity="error" role="alert">
      {{ t('warehouses.detail.loadError') }} {{ loadError }}
    </Message>

    <template v-else-if="warehouse">
      <DetailHeader
        :title="warehouse.name"
        :subtitle="`${warehouse.address} · ${warehouse.city} (${warehouse.province})`"
      >
        <template #media>
          <span class="app-icon-badge app-icon-badge--lg app-tone-orange" aria-hidden="true">
            <i class="pi pi-building" />
          </span>
        </template>
        <template #meta>
          <span class="app-code">{{ warehouse.code }}</span>
          <StatusTag :active="warehouse.is_active" />
        </template>
        <template #actions>
          <Button
            v-if="!editing"
            :label="t('common.actions.edit')"
            icon="pi pi-pencil"
            severity="secondary"
            variant="outlined"
            @click="setEditing(true)"
          />
          <RowActionsMenu :items="menu" />
        </template>
      </DetailHeader>

      <Tabs :value="tab" class="app-detail-tabs" @update:value="setTab">
        <TabList>
          <Tab value="general">
            <i class="pi pi-id-card" aria-hidden="true" />
            {{ t('common.detail.general') }}
          </Tab>
        </TabList>
        <TabPanels>
          <TabPanel value="general">
            <SectionCard
              tone="orange"
              :title="editing ? t('warehouses.form.editTitle') : t('common.detail.general')"
              :icon="editing ? 'pi pi-pencil' : 'pi pi-id-card'"
            >
              <WarehouseForm
                v-if="editing"
                :warehouse="warehouse"
                @saved="onSaved"
                @cancel="setEditing(false)"
              />
              <DetailFields v-else :fields="fields">
                <template #code>
                  <span class="app-code">{{ warehouse.code }}</span>
                </template>
                <template #status>
                  <StatusTag :active="warehouse.is_active" />
                </template>
              </DetailFields>
            </SectionCard>
          </TabPanel>
        </TabPanels>
      </Tabs>
    </template>
  </div>
</template>

<style scoped lang="scss">
.warehouse-detail-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  max-width: 1100px;
}
</style>
