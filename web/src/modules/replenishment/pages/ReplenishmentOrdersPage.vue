<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'

import { useAuthStore } from '@/modules/auth/stores/authStore'
import PageHeader from '@/shared/components/PageHeader.vue'
import OrderListTable from '@/shared/components/orders/OrderListTable.vue'
import { useDraftOrder } from '@/shared/composables/useDraftOrder'
import { replenishmentApi } from '../api/replenishmentApi'
import { replenishmentConfig } from '../config'
import { IN_PROGRESS_STATUSES, ORDER_STATUSES } from '../types/replenishment'

/**
 * Pagina "Rifornimenti": ordini di rifornimento visibili all'utente (elenco condiviso
 * degli ordini, OrderListTable).
 *
 * - agent: i propri ordini, bozza compresa; "Nuovo ordine" apre la bozza (o quella già
 *   esistente, perché se ne può avere una sola);
 * - admin: tutti gli ordini inviati, con filtri per agent e hub;
 * - operator: gli ordini spediti al proprio hub, da ricevere o già ricevuti.
 */
const { t } = useI18n()
const auth = useAuthStore()
const { opening, openDraft } = useDraftOrder(replenishmentConfig)

const role = computed(() => auth.user?.role)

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
      : [{ label: t('orders.status.inProgress'), value: IN_PROGRESS_STATUSES.join(',') }]),
    ...statuses.map((status) => ({ label: t(`replenishment.status.${status}`), value: status })),
  ]
})

const subtitle = computed(() => t(`replenishment.list.subtitle.${role.value ?? 'agent'}`))
</script>

<template>
  <div class="app-page">
    <PageHeader icon="pi pi-truck" tone="orange" :title="t('replenishment.list.title')" :subtitle="subtitle">
      <template v-if="role === 'agent'" #actions>
        <Button
          :label="t('replenishment.list.new')"
          icon="pi pi-plus"
          :loading="opening"
          @click="openDraft(replenishmentApi.createDraft)"
        />
      </template>
    </PageHeader>

    <OrderListTable
      :config="replenishmentConfig"
      :fetch="replenishmentApi.list"
      :status-options="statusOptions"
      icon="pi pi-truck"
      tone="orange"
    />
  </div>
</template>
