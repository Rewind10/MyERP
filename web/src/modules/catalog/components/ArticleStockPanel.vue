<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'

import StockAdjustmentDialog from '@/modules/stock/components/StockAdjustmentDialog.vue'
import StockLevelsTable from '@/modules/stock/components/StockLevelsTable.vue'
import SectionCard from '@/shared/components/SectionCard.vue'
import { useQuantity } from '@/shared/composables/useQuantity'
import type { Article } from '../types/catalog'

/**
 * Scheda "Giacenze" del dettaglio di un articolo (solo admin).
 *
 * - Sede centrale: giacenza, impegnato e disponibile, con il pulsante "Rettifica" che
 *   apre la rettifica inventariale (quantità contata, causale, nota).
 * - Hub: elenco delle giacenze degli agent per l'articolo, ciascuno nel proprio hub.
 *
 * Emette "changed" dopo una rettifica, perché la pagina ricarichi l'articolo.
 */
const props = defineProps<{ article: Article }>()
const emit = defineEmits<{ changed: [] }>()

const { t } = useI18n()
const toast = useToast()
const { formatQuantity } = useQuantity()

const dialogVisible = ref(false)

/** Le tre quantità della sede, nell'ordine in cui si mostrano. */
const figures = computed(() => {
  const stock = props.article.headquarters_stock
  const { decimals, code } = props.article.unit
  return [
    { key: 'onHand', icon: 'pi pi-box', value: formatQuantity(stock.on_hand, decimals, code) },
    { key: 'reserved', icon: 'pi pi-lock', value: formatQuantity(stock.reserved, decimals, code) },
    {
      key: 'available',
      icon: 'pi pi-check-circle',
      value: formatQuantity(stock.available, decimals, code),
      empty: Number(stock.available) <= 0,
    },
  ]
})

function onSaved(): void {
  toast.add({ severity: 'success', summary: t('stock.adjustment.saved'), life: 3000 })
  emit('changed')
}
</script>

<template>
  <div class="stock-panel">
    <SectionCard
      tone="teal"
      icon="pi pi-home"
      :title="t('stock.article.headquartersTitle')"
      :subtitle="t('stock.article.headquartersSubtitle')"
    >
      <template #actions>
        <Button
          :label="t('stock.adjustment.action')"
          icon="pi pi-sliders-h"
          severity="secondary"
          variant="outlined"
          @click="dialogVisible = true"
        />
      </template>
      <div class="figures">
        <div v-for="figure in figures" :key="figure.key" class="figure" :class="{ empty: figure.empty }">
          <span class="app-icon-badge app-icon-badge--sm app-tone-teal" aria-hidden="true">
            <i :class="figure.icon" />
          </span>
          <div>
            <span class="label">{{ t(`stock.fields.${figure.key}`) }}</span>
            <strong class="value">{{ figure.value }}</strong>
          </div>
        </div>
      </div>
    </SectionCard>

    <StockLevelsTable :article-id="article.id" />

    <StockAdjustmentDialog
      v-model:visible="dialogVisible"
      :article="article"
      :stock="article.headquarters_stock"
      @saved="onSaved"
    />
  </div>
</template>

<style scoped lang="scss">
.stock-panel {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.figures {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1rem;
}

.figure {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.875rem 1rem;
  border: 1px solid var(--app-border);
  border-radius: 12px;

  .label {
    display: block;
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--p-text-muted-color);
  }

  .value {
    font-size: 1.125rem;
  }

  &.empty .value {
    color: var(--p-red-500);
  }
}
</style>
