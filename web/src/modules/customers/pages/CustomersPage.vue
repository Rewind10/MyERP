<script setup lang="ts">
import { computed, onMounted, ref, shallowRef, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'

import { allItems } from '@/core/http/resourceApi'
import type { User } from '@/modules/auth/types/auth'
import { usersApi } from '@/modules/users/api/usersApi'
import AppDataTable from '@/shared/components/AppDataTable.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useServerTable } from '@/shared/composables/useServerTable'
import { useStatusFilter } from '@/shared/composables/useStatusFilter'
import { customersApi } from '../api/customersApi'
import { useCustomerActions } from '../composables/useCustomerActions'
import type { Customer } from '../types/customers'

/**
 * Pagina "Customer" (admin e agent).
 *
 * L'agent vede solo i propri customer e può crearne di nuovi; l'admin li vede tutti,
 * con il numero di agent associati e il filtro per agent (un customer senza agent
 * va riassegnato). Ricerca per ragione sociale, partita IVA e città; filtro per stato.
 */
const { t } = useI18n()
const router = useRouter()

const table = useServerTable<Customer>({
  fetch: customersApi.list,
  filterKeys: ['search', 'is_active', 'agent_id'],
})

const { isAdmin, menuItems } = useCustomerActions((customer) =>
  table.replaceRow((row) => row.id === customer.id, customer),
)

const search = useDebouncedFilter(table, 'search')
const { status, statusOptions } = useStatusFilter(table)

/** Filtro per agent (solo admin), sincronizzato con l'URL. */
const agentFilter = ref<number | null>(
  table.query.filters.agent_id ? Number(table.query.filters.agent_id) : null,
)
watch(agentFilter, (value) => table.setFilter('agent_id', value))
const agents = shallowRef<User[]>([])
const agentOptions = computed(() => agents.value.map((a) => ({ label: a.name, value: a.id })))
onMounted(async () => {
  if (!isAdmin.value) return
  agents.value = (await usersApi.list(allItems('name', { role: 'agent' }))).data
})

function detailRoute(customer: Customer, query: Record<string, string> = {}) {
  return { name: 'customer-detail', params: { id: customer.id }, query }
}

function rowMenu(customer: Customer) {
  return menuItems(customer, {
    open: () => router.push(detailRoute(customer)),
    edit: () => router.push(detailRoute(customer, { edit: '1' })),
    agents: () => router.push(detailRoute(customer, { tab: 'agents' })),
  })
}
</script>

<template>
  <div class="app-page">
    <PageHeader
      :title="t('customers.title')"
      :subtitle="isAdmin ? t('customers.subtitleAdmin') : t('customers.subtitleAgent')"
    >
      <template v-if="!isAdmin" #actions>
        <Button
          :label="t('customers.new')"
          icon="pi pi-plus"
          @click="router.push({ name: 'customer-create' })"
        />
      </template>
    </PageHeader>

    <AppDataTable
      :table="table"
      :skeleton-columns="isAdmin ? 5 : 4"
      :row-to="(customer: Customer) => detailRoute(customer)"
    >
      <template #toolbar>
        <div class="app-filters">
          <IconField class="search">
            <InputIcon class="pi pi-search" />
            <InputText
              v-model="search"
              :placeholder="t('customers.searchPlaceholder')"
              :aria-label="t('common.actions.search')"
              fluid
            />
          </IconField>
          <Select
            v-if="isAdmin"
            v-model="agentFilter"
            :options="agentOptions"
            option-label="label"
            option-value="value"
            :placeholder="t('customers.allAgents')"
            :aria-label="t('customers.allAgents')"
            show-clear
            filter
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

      <Column field="business_name" :header="t('customers.fields.businessName')" sortable>
        <template #body="{ data }">
          <div class="customer">
            <span class="app-icon-badge app-icon-badge--sm" aria-hidden="true">
              <i class="pi pi-briefcase" />
            </span>
            <div class="app-cell-stack">
              <RouterLink :to="detailRoute(data)" class="app-row-link">
                {{ data.business_name }}
              </RouterLink>
              <span class="app-muted">{{ t('customers.vatShort', { vat: data.vat_number }) }}</span>
            </div>
          </div>
        </template>
      </Column>
      <Column field="city" :header="t('customers.fields.city')" sortable>
        <template #body="{ data }">
          <div class="app-cell-stack">
            <span>{{ data.city }} ({{ data.province }})</span>
            <span class="app-muted">{{ data.address }}</span>
          </div>
        </template>
      </Column>
      <Column
        v-if="isAdmin"
        field="agents_count"
        :header="t('customers.fields.agentsCount')"
        sortable
      >
        <template #body="{ data }">
          <span
            v-if="data.agents_count === 0"
            v-tooltip.top="t('customers.agents.none')"
            class="no-agents"
          >
            <i class="pi pi-exclamation-circle" aria-hidden="true" /> 0
          </span>
          <span v-else class="app-count">{{ data.agents_count }}</span>
        </template>
      </Column>
      <Column :header="t('customers.fields.status')">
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
.customer {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.no-agents {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-weight: 600;
  color: var(--p-orange-500);
}
</style>
