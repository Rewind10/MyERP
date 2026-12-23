<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Column from 'primevue/column'

import { useAuthStore } from '@/modules/auth/stores/authStore'
import PageHeader from '@/shared/components/PageHeader.vue'
import OrderListTable from '@/shared/components/orders/OrderListTable.vue'
import { pickingApi } from '../api/pickingApi'
import NewPickingDialog from '../components/NewPickingDialog.vue'
import { pickingConfig } from '../config'
import { PICKING_IN_PROGRESS, PICKING_STATUSES } from '../types/picking'

/**
 * Pagina "Prelievi": ordini di prelievo visibili all'utente (elenco condiviso degli ordini,
 * OrderListTable) con la colonna del cliente di destinazione.
 *
 * - agent: i propri ordini, bozza compresa; "Nuovo prelievo" chiede il cliente e apre la
 *   bozza (o quella già esistente);
 * - operator: gli ordini del proprio hub da lavorare o già lavorati;
 * - admin: tutti gli ordini inviati, in consultazione, con filtri per agent e hub.
 */
const { t } = useI18n()
const auth = useAuthStore()
const role = computed(() => auth.user?.role)

const newDialog = ref(false)

/** Stati selezionabili: le bozze solo per l'agent; "In corso" per tutti. */
const statusOptions = computed(() => [
  { label: t('orders.status.inProgress'), value: PICKING_IN_PROGRESS.join(',') },
  ...PICKING_STATUSES.filter((status) => role.value === 'agent' || status !== 'draft').map((status) => ({
    label: t(`picking.status.${status}`),
    value: status,
  })),
])

const subtitle = computed(() => t(`picking.list.subtitle.${role.value ?? 'agent'}`))
</script>

<template>
  <div class="app-page">
    <PageHeader icon="pi pi-send" tone="teal" :title="t('picking.list.title')" :subtitle="subtitle">
      <template v-if="role === 'agent'" #actions>
        <Button :label="t('picking.list.new')" icon="pi pi-plus" @click="newDialog = true" />
      </template>
    </PageHeader>

    <OrderListTable
      :config="pickingConfig"
      :fetch="pickingApi.list"
      :status-options="statusOptions"
      icon="pi pi-send"
      tone="teal"
    >
      <template #columns>
        <Column :header="t('picking.fields.customer')">
          <template #body="{ data }">
            <div class="app-cell-stack">
              <strong>{{ data.customer.business_name }}</strong>
              <span class="app-muted">{{ data.customer.city }} ({{ data.customer.province }})</span>
            </div>
          </template>
        </Column>
      </template>
    </OrderListTable>

    <NewPickingDialog v-model:visible="newDialog" />
  </div>
</template>
