<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

import { useAuthStore } from '@/modules/auth/stores/authStore'
import PageHeader from '@/shared/components/PageHeader.vue'
import StockLevelsTable from '../components/StockLevelsTable.vue'

/**
 * Pagina "Giacenze".
 *
 * - admin: giacenze della sede e degli agent negli hub, con filtri per ubicazione, hub,
 *   agent ed esauriti; le rettifiche si fanno dal dettaglio dell'articolo;
 * - operator: giacenze del proprio hub suddivise per agent, in sola lettura.
 */
const { t } = useI18n()
const auth = useAuthStore()

const subtitle = computed(() =>
  auth.user?.role === 'operator' ? t('stock.levels.operatorSubtitle') : t('stock.levels.subtitle'),
)
</script>

<template>
  <div class="app-page">
    <PageHeader
      icon="pi pi-warehouse"
      tone="teal"
      :title="t('stock.levels.title')"
      :subtitle="subtitle"
    />
    <StockLevelsTable />
  </div>
</template>
