<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'

import PageHeader from '@/shared/components/PageHeader.vue'
import SectionCard from '@/shared/components/SectionCard.vue'
import WarehouseForm from '../components/WarehouseForm.vue'
import type { Warehouse } from '../types/warehouses'

/** Pagina "Nuovo magazzino": dopo il salvataggio apre il dettaglio del nuovo magazzino. */
const { t } = useI18n()
const router = useRouter()
const toast = useToast()

function onSaved(warehouse: Warehouse): void {
  toast.add({ severity: 'success', summary: t('warehouses.created'), life: 3000 })
  router.replace({ name: 'warehouse-detail', params: { id: warehouse.id } })
}
</script>

<template>
  <div class="warehouse-create-page">
    <PageHeader
      icon="pi pi-building"
      tone="orange"
      :title="t('warehouses.form.createTitle')"
      :subtitle="t('warehouses.form.createSubtitle')"
    />

    <SectionCard tone="orange" :title="t('common.detail.general')" icon="pi pi-building">
      <WarehouseForm
        :warehouse="null"
        @saved="onSaved"
        @cancel="router.push({ name: 'warehouses' })"
      />
    </SectionCard>
  </div>
</template>

<style scoped lang="scss">
.warehouse-create-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  max-width: 820px;
}
</style>
