<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import PageHeader from '@/shared/components/PageHeader.vue'
import StockMovementsTable from '../components/StockMovementsTable.vue'

/**
 * Pagina "Movimenti" (solo admin): registro di tutte le variazioni di giacenza della sede
 * e degli hub, con filtri per articolo, ubicazione, tipo, causale e periodo.
 */
const { t } = useI18n()
</script>

<template>
  <div class="app-page">
    <PageHeader
      icon="pi pi-history"
      tone="teal"
      :title="t('stock.movements.title')"
      :subtitle="t('stock.movements.subtitle')"
    />
    <StockMovementsTable />
  </div>
</template>
