<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Badge from 'primevue/badge'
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
import { customersApi } from '../api/customersApi'
import CustomerAgentsPanel from '../components/CustomerAgentsPanel.vue'
import CustomerForm from '../components/CustomerForm.vue'
import { useCustomerActions } from '../composables/useCustomerActions'
import type { Customer } from '../types/customers'

/**
 * Pagina di dettaglio di un customer (admin e agent).
 *
 * - Intestazione: ragione sociale, partita IVA, città e stato; "Modifica" e menu a tre pallini.
 * - Scheda "Dati generali", modificabile nella pagina stessa (?edit=1) da admin e agent.
 * - Scheda "Agent associati" (?tab=agents), solo per l'admin.
 * Con il passo 6 si aggiungerà la scheda degli ordini di prelievo.
 * Per l'agent un customer non suo risponde "non trovato".
 */
const { t, d } = useI18n()
const toast = useToast()

const {
  item: customer,
  loading,
  loadError,
  notFound,
  editing,
  tab,
  apply,
  setEditing,
  setTab,
} = useDetailPage<Customer>({ fetch: customersApi.get, title: (c) => c.business_name })

const { isAdmin, menuItems } = useCustomerActions(apply)

function onSaved(updated: Customer): void {
  apply(updated)
  setEditing(false)
  toast.add({ severity: 'success', summary: t('customers.updated'), life: 3000 })
}

const menu = computed(() =>
  customer.value
    ? menuItems(customer.value, { edit: () => setEditing(true), agents: () => setTab('agents') })
    : [],
)

const fields = computed<DetailField[]>(() => {
  const c = customer.value
  if (!c) return []
  return [
    {
      key: 'business_name',
      icon: 'pi pi-briefcase',
      label: t('customers.fields.businessName'),
      value: c.business_name,
    },
    { key: 'vat_number', icon: 'pi pi-id-card', label: t('customers.fields.vatNumber') },
    {
      key: 'shipping',
      icon: 'pi pi-truck',
      label: t('customers.fields.shippingAddress'),
      value: `${c.address}, ${c.postal_code} ${c.city} (${c.province})`,
      wide: true,
    },
    { key: 'email', icon: 'pi pi-envelope', label: t('customers.fields.email') },
    { key: 'phone', icon: 'pi pi-phone', label: t('customers.fields.phone'), value: c.phone },
    { key: 'status', icon: 'pi pi-check-circle', label: t('customers.fields.status') },
    {
      key: 'created_at',
      icon: 'pi pi-calendar',
      label: t('customers.fields.createdAt'),
      value: c.created_at ? d(new Date(c.created_at), 'long') : null,
    },
    {
      key: 'notes',
      icon: 'pi pi-file-edit',
      label: t('customers.fields.notes'),
      value: c.notes,
      wide: true,
    },
  ]
})
</script>

<template>
  <div class="app-page detail-page">
    <SkeletonForm v-if="loading && !customer" :sections="2" :rows="3" />

    <Message v-else-if="notFound" severity="warn" icon="pi pi-search">
      {{ t('customers.detail.notFound') }}
      <RouterLink :to="{ name: 'customers' }">{{ t('customers.detail.backToList') }}</RouterLink>
    </Message>

    <Message v-else-if="loadError" severity="error" role="alert">
      {{ t('customers.detail.loadError') }} {{ loadError }}
    </Message>

    <template v-else-if="customer">
      <DetailHeader
        :title="customer.business_name"
        :subtitle="`${customer.city} (${customer.province})`"
      >
        <template #media>
          <span class="app-icon-badge app-icon-badge--lg app-tone-green" aria-hidden="true">
            <i class="pi pi-briefcase" />
          </span>
        </template>
        <template #meta>
          <span class="app-code">{{ t('customers.vatShort', { vat: customer.vat_number }) }}</span>
          <StatusTag :active="customer.is_active" />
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

      <Message
        v-if="isAdmin && customer.agents_count === 0"
        severity="warn"
        icon="pi pi-exclamation-circle"
      >
        {{ t('customers.agents.none') }}
      </Message>

      <Tabs :value="tab" class="app-detail-tabs" lazy @update:value="setTab">
        <TabList>
          <Tab value="general">
            <i class="pi pi-id-card" aria-hidden="true" />
            {{ t('common.detail.general') }}
          </Tab>
          <Tab v-if="isAdmin" value="agents">
            <i class="pi pi-users" aria-hidden="true" />
            {{ t('customers.agents.title') }}
            <Badge :value="customer.agents_count ?? 0" severity="secondary" />
          </Tab>
        </TabList>
        <TabPanels>
          <TabPanel value="general">
            <SectionCard
              tone="green"
              :title="editing ? t('customers.form.editTitle') : t('common.detail.general')"
              :icon="editing ? 'pi pi-pencil' : 'pi pi-id-card'"
            >
              <CustomerForm
                v-if="editing"
                :customer="customer"
                @saved="onSaved"
                @cancel="setEditing(false)"
              />
              <DetailFields v-else :fields="fields">
                <template #vat_number>
                  <span class="app-code">{{ customer.vat_number }}</span>
                </template>
                <template #email>
                  <a v-if="customer.email" :href="`mailto:${customer.email}`">{{
                    customer.email
                  }}</a>
                  <span v-else class="app-muted">—</span>
                </template>
                <template #status>
                  <StatusTag :active="customer.is_active" />
                </template>
              </DetailFields>
            </SectionCard>
          </TabPanel>
          <TabPanel v-if="isAdmin" value="agents">
            <CustomerAgentsPanel :customer="customer" @updated="apply" />
          </TabPanel>
        </TabPanels>
      </Tabs>
    </template>
  </div>
</template>

<style scoped lang="scss">
.detail-page {
  max-width: 1100px;
}
</style>
