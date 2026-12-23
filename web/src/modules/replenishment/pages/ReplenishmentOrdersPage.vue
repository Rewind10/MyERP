<script setup lang="ts">
import { computed, onMounted, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'

import { allItems } from '@/core/http/resourceApi'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import type { User } from '@/modules/auth/types/auth'
import { usersApi } from '@/modules/users/api/usersApi'
import { warehousesApi } from '@/modules/warehouses/api/warehousesApi'
import type { Warehouse } from '@/modules/warehouses/types/warehouses'
import AppDataTable from '@/shared/components/AppDataTable.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useServerTable } from '@/shared/composables/useServerTable'
import { useTableFilter } from '@/shared/composables/useTableFilter'
import { replenishmentApi } from '../api/replenishmentApi'
import OrderStatusTag from '../components/OrderStatusTag.vue'
import { useDraftOrder } from '../composables/useDraftOrder'
import { IN_PROGRESS_STATUSES, ORDER_STATUSES, type ReplenishmentOrder } from '../types/replenishment'

/**
 * Pagina "Rifornimenti": ordini di rifornimento visibili all'utente.
 *
 * - agent: i propri ordini, bozza compresa; "Nuovo ordine" apre la bozza (o quella già
 *   esistente, perché se ne può avere una sola);
 * - admin: tutti gli ordini inviati, con filtri per agent e hub;
 * - operator: gli ordini spediti al proprio hub, da ricevere o già ricevuti.
 *
 * Ricerca per numero e filtro per stato, con l'opzione "In corso" (inviati, accettati e
 * spediti). Il clic su una riga apre il dettaglio.
 */
const { t, d } = useI18n()
const auth = useAuthStore()
const { opening, openDraft } = useDraftOrder()

const role = computed(() => auth.user?.role)

const table = useServerTable<ReplenishmentOrder>({
  fetch: replenishmentApi.list,
  filterKeys: ['search', 'status', 'agent_id', 'warehouse_id'],
})

const search = useDebouncedFilter(table, 'search')
const statusFilter = useTableFilter(table, 'status')
const agentFilter = useTableFilter(table, 'agent_id', true)
const warehouseFilter = useTableFilter(table, 'warehouse_id', true)

/** Stati selezionabili per ruolo: l'admin non vede bozze, l'operator solo spediti e ricevuti. */
const statusOptions = computed(() => {
  const statuses = ORDER_STATUSES.filter((status) => {
    if (role.value === 'admin') return status !== 'draft'
    if (role.value === 'operator') return status === 'shipped' || status === 'received'
    return true
  })
  return [
    ...(role.value === 'operator'
      ? []
      : [{ label: t('replenishment.status.inProgress'), value: IN_PROGRESS_STATUSES.join(',') }]),
    ...statuses.map((status) => ({ label: t(`replenishment.status.${status}`), value: status })),
  ]
})

/** Agent e hub per i filtri dell'admin, caricati una volta. */
const agents = shallowRef<User[]>([])
const warehouses = shallowRef<Warehouse[]>([])
const agentOptions = computed(() => agents.value.map((a) => ({ label: a.name, value: a.id })))
const warehouseOptions = computed(() => warehouses.value.map((w) => ({ label: w.name, value: w.id })))

onMounted(async () => {
  if (role.value !== 'admin') return
  const [agentList, warehouseList] = await Promise.all([
    usersApi.list(allItems('name', { role: 'agent' })),
    warehousesApi.options(),
  ])
  agents.value = agentList.data
  warehouses.value = warehouseList
})

const subtitle = computed(() => t(`replenishment.list.subtitle.${role.value ?? 'agent'}`))

function detailRoute(order: ReplenishmentOrder) {
  return { name: 'replenishment-order-detail', params: { id: order.id } }
}
</script>

<template>
  <div class="app-page">
    <PageHeader icon="pi pi-truck" tone="orange" :title="t('replenishment.list.title')" :subtitle="subtitle">
      <template v-if="role === 'agent'" #actions>
        <Button :label="t('replenishment.list.new')" icon="pi pi-plus" :loading="opening" @click="openDraft" />
      </template>
    </PageHeader>

    <AppDataTable :table="table" :skeleton-columns="6" :row-to="detailRoute">
      <template #toolbar>
        <div class="app-filters">
          <IconField class="search">
            <InputIcon class="pi pi-search" />
            <InputText
              v-model="search"
              :placeholder="t('replenishment.list.searchPlaceholder')"
              :aria-label="t('common.actions.search')"
              fluid
            />
          </IconField>
          <Select
            v-model="statusFilter"
            :options="statusOptions"
            option-label="label"
            option-value="value"
            :placeholder="t('common.status.all')"
            :aria-label="t('common.status.all')"
            show-clear
            class="filter"
          />
          <template v-if="role === 'admin'">
            <Select
              v-model="agentFilter"
              :options="agentOptions"
              option-label="label"
              option-value="value"
              :placeholder="t('stock.levels.allAgents')"
              :aria-label="t('stock.levels.allAgents')"
              show-clear
              filter
              class="filter"
            />
            <Select
              v-model="warehouseFilter"
              :options="warehouseOptions"
              option-label="label"
              option-value="value"
              :placeholder="t('stock.levels.allWarehouses')"
              :aria-label="t('stock.levels.allWarehouses')"
              show-clear
              class="filter"
            />
          </template>
        </div>
      </template>

      <Column field="number" :header="t('replenishment.fields.number')" sortable>
        <template #body="{ data }">
          <div class="app-cell-with-icon">
            <span class="app-icon-badge app-icon-badge--sm app-tone-orange" aria-hidden="true">
              <i class="pi pi-truck" />
            </span>
            <RouterLink :to="detailRoute(data)" class="app-row-link">
              {{ data.number ?? t('replenishment.draftTitle') }}
            </RouterLink>
          </div>
        </template>
      </Column>
      <Column v-if="role !== 'agent'" :header="t('replenishment.fields.agent')">
        <template #body="{ data }">
          <div class="app-cell-stack">
            <strong>{{ data.agent.name }}</strong>
            <span class="app-muted"><i class="pi pi-building" aria-hidden="true" /> {{ data.warehouse.name }}</span>
          </div>
        </template>
      </Column>
      <Column :header="t('replenishment.fields.status')">
        <template #body="{ data }">
          <OrderStatusTag :status="data.status" />
        </template>
      </Column>
      <Column :header="t('replenishment.fields.lines')">
        <template #body="{ data }">
          <span class="app-count">{{ data.lines_count ?? 0 }}</span>
        </template>
      </Column>
      <Column field="submitted_at" :header="t('replenishment.fields.submittedAt')" sortable>
        <template #body="{ data }">
          <span v-if="data.submitted_at" class="app-muted">{{ d(new Date(data.submitted_at), 'short') }}</span>
          <span v-else class="app-muted">—</span>
        </template>
      </Column>
      <Column field="updated_at" :header="t('replenishment.fields.updatedAt')" sortable>
        <template #body="{ data }">
          <span v-if="data.updated_at" class="app-muted">{{ d(new Date(data.updated_at), 'long') }}</span>
        </template>
      </Column>
    </AppDataTable>
  </div>
</template>
