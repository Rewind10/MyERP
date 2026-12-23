<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import Tag from 'primevue/tag'

import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import { useQuantity } from '@/shared/composables/useQuantity'
import type { OrderLine } from '../types/replenishment'

/**
 * Righe dell'ordine. Finché l'ordine è in bozza o inviato ogni riga mostra quanto è ancora
 * ordinabile (doppio limite) con il dettaglio nel suggerimento: giacenza massima, giacenza,
 * in arrivo e disponibile della sede. Una riga oltre il limite è evidenziata in rosso.
 *
 * Con `editable` (bozza dell'agent) il menu a tre pallini permette di modificare la
 * quantità o rimuovere la riga: le azioni le esegue la pagina (eventi edit e remove).
 */
defineProps<{
  lines: OrderLine[]
  editable?: boolean
}>()

const emit = defineEmits<{ edit: [line: OrderLine]; remove: [line: OrderLine] }>()

const { t } = useI18n()
const { formatQuantity } = useQuantity()

/** La quantità supera l'ordinabile o l'articolo non è più ordinabile. */
function exceeds(line: OrderLine): boolean {
  return !!line.limit && (!line.limit.orderable || Number(line.quantity) > Number(line.limit.max_orderable))
}

/** Dettaglio del limite, per il suggerimento. */
function limitDetail(line: OrderLine): string {
  if (!line.limit || !line.article) return ''
  const { decimals, code } = line.article.unit
  const q = (value: string | null) => formatQuantity(value ?? 0, decimals, code)
  return t('replenishment.lines.limitDetail', {
    max: q(line.limit.max_stock),
    onHand: q(line.limit.on_hand),
    incoming: q(line.limit.incoming),
    available: q(line.limit.headquarters_available),
  })
}

function rowMenu(line: OrderLine): MenuItem[] {
  return [
    { label: t('replenishment.lines.editQuantity'), icon: 'pi pi-pencil', command: () => emit('edit', line) },
    { separator: true },
    { label: t('replenishment.lines.remove'), icon: 'pi pi-trash', danger: true, command: () => emit('remove', line) },
  ]
}
</script>

<template>
  <DataTable :value="lines" data-key="id" class="lines">
    <template #empty>
      <span class="app-muted">{{ t('replenishment.lines.empty') }}</span>
    </template>

    <Column :header="t('replenishment.fields.article')">
      <template #body="{ data }">
        <div v-if="data.article" class="app-cell-with-icon">
          <span class="app-code">{{ data.article.sku }}</span>
          <strong>{{ data.article.name }}</strong>
        </div>
      </template>
    </Column>

    <Column :header="t('replenishment.fields.quantity')">
      <template #body="{ data }">
        <strong :class="{ exceeded: exceeds(data) }">
          {{ data.article ? formatQuantity(data.quantity, data.article.unit.decimals, data.article.unit.code) : data.quantity }}
        </strong>
      </template>
    </Column>

    <Column :header="t('replenishment.fields.maxOrderable')">
      <template #body="{ data }">
        <template v-if="data.limit && data.article">
          <Tag
            v-if="!data.limit.orderable"
            :value="t('replenishment.lines.notOrderable')"
            severity="danger"
            rounded
          />
          <span v-else v-tooltip.top="limitDetail(data)" class="limit">
            {{ formatQuantity(data.limit.max_orderable, data.article.unit.decimals, data.article.unit.code) }}
            <i class="pi pi-info-circle app-muted" aria-hidden="true" />
          </span>
          <Tag
            v-if="exceeds(data) && data.limit.orderable"
            :value="t('replenishment.lines.exceeded')"
            severity="danger"
            icon="pi pi-exclamation-circle"
            rounded
            class="exceeded-tag"
          />
        </template>
        <span v-else class="app-muted">—</span>
      </template>
    </Column>

    <Column v-if="editable" class="app-actions-column">
      <template #body="{ data }">
        <RowActionsMenu :items="rowMenu(data)" />
      </template>
    </Column>
  </DataTable>
</template>

<style scoped lang="scss">
.exceeded {
  color: var(--p-red-500);
}

.limit {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  cursor: help;
}

.exceeded-tag {
  margin-left: 0.5rem;
}
</style>
