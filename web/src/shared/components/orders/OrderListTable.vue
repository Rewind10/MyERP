<script setup lang="ts" generic="TOrder extends AnyOrder">
import { computed, onMounted, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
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
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useServerTable } from '@/shared/composables/useServerTable'
import { useTableFilter } from '@/shared/composables/useTableFilter'
import type { AnyOrder, OrderConfig } from '@/shared/types/orders'
import type { ListQuery, Paginated } from '@/shared/types/pagination'
import OrderStatusTag from './OrderStatusTag.vue'

/**
 * Elenco degli ordini (di ogni tipo) visibili all'utente, con lo stato nell'URL.
 *
 * Ricerca per numero e filtro per stato (`statusOptions`, che il modulo prepara per ruolo,
 * es. con "In corso"); per l'admin anche filtri per agent e hub. Colonne comuni: numero
 * (o "Bozza"), agent e hub (non per l'agent), stato, righe, data di invio e ultima modifica;
 * lo slot "columns" aggiunge le colonne proprie del tipo di ordine dopo l'agent.
 * Il clic su una riga apre il dettaglio.
 */
const props = defineProps<{
  config: OrderConfig<TOrder>
  fetch: (query: ListQuery) => Promise<Paginated<TOrder>>
  statusOptions: { label: string; value: string }[]
  /** Icona e tonalità delle righe, come nel resto del modulo. */
  icon: string
  tone: string
}>()

const { t, d } = useI18n()
const auth = useAuthStore()
const role = computed(() => auth.user?.role)

const table = useServerTable<TOrder>({
  fetch: props.fetch,
  filterKeys: ['search', 'status', 'agent_id', 'warehouse_id'],
})

const search = useDebouncedFilter(table, 'search')
const statusFilter = useTableFilter(table, 'status')
const agentFilter = useTableFilter(table, 'agent_id', true)
const warehouseFilter = useTableFilter(table, 'warehouse_id', true)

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

function detailRoute(order: TOrder) {
  return props.config.detailRoute(order.id)
}
</script>

<template>
  <AppDataTable :table="table" :skeleton-columns="6" :row-to="detailRoute">
    <template #toolbar>
      <div class="app-filters">
        <IconField class="search">
          <InputIcon class="pi pi-search" />
          <InputText
            v-model="search"
            :placeholder="t('orders.list.searchPlaceholder')"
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

    <Column field="number" :header="t('orders.fields.number')" sortable>
      <template #body="{ data }">
        <div class="app-cell-with-icon">
          <span class="app-icon-badge app-icon-badge--sm" :class="`app-tone-${tone}`" aria-hidden="true">
            <i :class="icon" />
          </span>
          <RouterLink :to="detailRoute(data)" class="app-row-link">
            {{ data.number ?? t('orders.draftTitle') }}
          </RouterLink>
        </div>
      </template>
    </Column>
    <Column v-if="role !== 'agent'" :header="t('orders.fields.agent')">
      <template #body="{ data }">
        <div class="app-cell-stack">
          <strong>{{ data.agent.name }}</strong>
          <span class="app-muted"><i class="pi pi-building" aria-hidden="true" /> {{ data.warehouse.name }}</span>
        </div>
      </template>
    </Column>
    <slot name="columns" />
    <Column :header="t('orders.fields.status')">
      <template #body="{ data }">
        <OrderStatusTag :config="config" :status="data.status" />
      </template>
    </Column>
    <Column :header="t('orders.fields.lines')">
      <template #body="{ data }">
        <span class="app-count">{{ data.lines_count ?? 0 }}</span>
      </template>
    </Column>
    <Column field="submitted_at" :header="t('orders.fields.submittedAt')" sortable>
      <template #body="{ data }">
        <span v-if="data.submitted_at" class="app-muted">{{ d(new Date(data.submitted_at), 'short') }}</span>
        <span v-else class="app-muted">—</span>
      </template>
    </Column>
    <Column field="updated_at" :header="t('orders.fields.updatedAt')" sortable>
      <template #body="{ data }">
        <span v-if="data.updated_at" class="app-muted">{{ d(new Date(data.updated_at), 'long') }}</span>
      </template>
    </Column>
  </AppDataTable>
</template>
