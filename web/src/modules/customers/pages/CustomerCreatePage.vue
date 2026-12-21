<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'

import PageHeader from '@/shared/components/PageHeader.vue'
import SectionCard from '@/shared/components/SectionCard.vue'
import CustomerForm from '../components/CustomerForm.vue'
import type { Customer } from '../types/customers'

/**
 * Pagina "Nuovo customer" (solo agent): il customer creato è associato all'agent;
 * dopo il salvataggio si apre il suo dettaglio.
 */
const { t } = useI18n()
const router = useRouter()
const toast = useToast()

function onSaved(customer: Customer): void {
  toast.add({ severity: 'success', summary: t('customers.created'), life: 3000 })
  router.replace({ name: 'customer-detail', params: { id: customer.id } })
}
</script>

<template>
  <div class="app-page create-page">
    <PageHeader
      icon="pi pi-briefcase"
      tone="green"
      :title="t('customers.form.createTitle')"
      :subtitle="t('customers.form.createSubtitle')"
    />
    <SectionCard tone="green" :title="t('common.detail.general')" icon="pi pi-briefcase">
      <CustomerForm
        :customer="null"
        @saved="onSaved"
        @cancel="router.push({ name: 'customers' })"
      />
    </SectionCard>
  </div>
</template>

<style scoped lang="scss">
.create-page {
  max-width: 820px;
}
</style>
