<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import Tag from 'primevue/tag'

import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import { useQuantity } from '@/shared/composables/useQuantity'
import type { LineLimitView, OrderLineBase } from '@/shared/types/orders'

/**
 * Righe di un ordine (di ogni tipo). Se `limitOf` restituisce un limite per la riga, una
 * colonna lo mostra (titolo `limitHeader`) e la quantità oltre il limite è evidenziata in
 * rosso, con il dettaglio nel suggerimento.
 *
 * Con `editable` (bozza dell'agent) il menu a tre pallini permette di modificare la
 * quantità o rimuovere la riga: le azioni le esegue la pagina (eventi edit e remove).
 */
const props = defineProps<{
  lines: OrderLineBase<unknown>[]
  editable?: boolean
  limitHeader: string
  limitOf: (line: OrderLineBase<unknown>) => LineLimitView | null
}>()

const emit = defineEmits<{ edit: [line: OrderLineBase<unknown>]; remove: [line: OrderLineBase<unknown>] }>()

const { t } = useI18n()
const { formatQuantity } = useQuantity()

/** La quantità supera il limite o l'articolo non è più ammesso. */
function exceeds(line: OrderLineBase<unknown>): boolean {
  const limit = props.limitOf(line)
  return !!limit && (!!limit.blocked || Number(line.quantity) > Number(limit.max))
}

function rowMenu(line: OrderLineBase<unknown>): MenuItem[] {
  return [
    { label: t('orders.lines.editQuantity'), icon: 'pi pi-pencil', command: () => emit('edit', line) },
    { separator: true },
    { label: t('orders.lines.remove'), icon: 'pi pi-trash', danger: true, command: () => emit('remove', line) },
  ]
}
</script>

<template>
  <DataTable :value="lines" data-key="id">
    <template #empty>
      <span class="app-muted">{{ t('orders.lines.empty') }}</span>
    </template>

    <Column :header="t('orders.fields.article')">
      <template #body="{ data }">
        <div v-if="data.article" class="app-cell-with-icon">
          <span class="app-code">{{ data.article.sku }}</span>
          <strong>{{ data.article.name }}</strong>
        </div>
      </template>
    </Column>

    <Column :header="t('orders.fields.quantity')">
      <template #body="{ data }">
        <strong :class="{ exceeded: exceeds(data) }">
          {{
            data.article
              ? formatQuantity(data.quantity, data.article.unit.decimals, data.article.unit.code)
              : data.quantity
          }}
        </strong>
      </template>
    </Column>

    <Column :header="limitHeader">
      <template #body="{ data }">
        <template v-if="limitOf(data) && data.article">
          <Tag
            v-if="limitOf(data)?.blocked"
            :value="t('orders.lines.notAllowed')"
            severity="danger"
            rounded
          />
          <span v-else v-tooltip.top="limitOf(data)?.detail" class="limit">
            {{ formatQuantity(limitOf(data)?.max ?? 0, data.article.unit.decimals, data.article.unit.code) }}
            <i v-if="limitOf(data)?.detail" class="pi pi-info-circle app-muted" aria-hidden="true" />
          </span>
          <Tag
            v-if="exceeds(data) && !limitOf(data)?.blocked"
            :value="t('orders.lines.exceeded')"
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
}

.exceeded-tag {
  margin-left: 0.5rem;
}
</style>
