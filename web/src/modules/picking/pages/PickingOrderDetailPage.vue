<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

import { allItems } from '@/core/http/resourceApi'
import { stockApi } from '@/modules/stock/api/stockApi'
import OrderDetail from '@/shared/components/orders/OrderDetail.vue'
import { useDetailPage } from '@/shared/composables/useDetailPage'
import { useQuantity } from '@/shared/composables/useQuantity'
import type { DetailField } from '@/shared/types/detail'
import type { LineLimitView, OrderArticleOption, OrderDraftApi, OrderLineBase } from '@/shared/types/orders'
import { pickingApi } from '../api/pickingApi'
import CustomerCard from '../components/CustomerCard.vue'
import { pickingConfig } from '../config'
import type { PickingLimit, PickingOrder } from '../types/picking'

/**
 * Dettaglio di un ordine di prelievo (struttura comune in OrderDetail).
 *
 * Specifico dei prelievi: il cliente di destinazione con l'indirizzo di spedizione
 * (modificabile nella bozza); gli articoli si scelgono tra quelli con disponibile nella
 * giacenza dell'agent, anche se non più assegnati; nella bozza ogni riga indica il
 * disponibile; il riepilogo riporta le date di invio, preparazione e spedizione.
 */
const { t, d } = useI18n()
const { formatQuantity } = useQuantity()

const { item: order, loading, loadError, notFound, apply } = useDetailPage<PickingOrder>({
  fetch: pickingApi.get,
  title: (o) => o.number ?? t('orders.draftTitle'),
})

const draftApi: OrderDraftApi<PickingOrder> = {
  addLine: pickingApi.addLine,
  updateLine: pickingApi.updateLine,
  removeLine: pickingApi.removeLine,
  updateNotes: (o, notes) => pickingApi.update(o.id, { customer_id: o.customer.id, notes }),
}

/** Limite della riga nella bozza: il disponibile dell'agent. */
function limitOf(line: OrderLineBase<unknown>): LineLimitView | null {
  const limit = line.limit as PickingLimit | null
  return limit ? { max: limit.available } : null
}

/** Articoli con disponibile nella giacenza dell'agent, con il disponibile come indicazione. */
async function loadOptions(): Promise<OrderArticleOption[]> {
  const levels = (await stockApi.levels(allItems('article'))).data
  return levels
    .filter((level) => level.article && Number(level.available) > 0)
    .map((level) => {
      const article = level.article as NonNullable<typeof level.article>
      return {
        id: article.id,
        label: `${article.sku} · ${article.name}`,
        unit: article.unit,
        hint: t('picking.lines.availableHint', {
          quantity: formatQuantity(level.available, article.unit.decimals, article.unit.code),
        }),
      }
    })
}

/** Data come testo, null se assente. */
function date(value: string | null): string | null {
  return value ? d(new Date(value), 'long') : null
}

const summary = computed<DetailField[]>(() => {
  const o = order.value
  if (!o) return []
  return [
    { key: 'agent', icon: 'pi pi-user', label: t('orders.fields.agent'), value: o.agent.name },
    { key: 'warehouse', icon: 'pi pi-building', label: t('picking.fields.warehouse'), value: o.warehouse.name },
    { key: 'submitted_at', icon: 'pi pi-send', label: t('orders.fields.submittedAt'), value: date(o.submitted_at) },
    { key: 'started_at', icon: 'pi pi-play', label: t('picking.fields.startedAt'), value: date(o.started_at) },
    { key: 'prepared_at', icon: 'pi pi-box', label: t('picking.fields.preparedAt'), value: date(o.prepared_at) },
    { key: 'shipped_at', icon: 'pi pi-truck', label: t('picking.fields.shippedAt'), value: date(o.shipped_at) },
  ]
})
</script>

<template>
  <OrderDetail
    :config="pickingConfig"
    :order="order"
    :loading="loading"
    :not-found="notFound"
    :load-error="loadError"
    icon="pi pi-send"
    tone="teal"
    final-status="shipped"
    :summary="summary"
    :draft-notice="t('picking.detail.draftNotice')"
    :limit-header="t('picking.fields.available')"
    :limit-of="limitOf"
    :load-options="loadOptions"
    :draft-api="draftApi"
    @updated="apply"
  >
    <template #before="{ editable }">
      <CustomerCard v-if="order" :order="order" :editable="editable" @updated="apply" />
    </template>
  </OrderDetail>
</template>
