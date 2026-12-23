<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

import { allItems } from '@/core/http/resourceApi'
import { assignmentsApi } from '@/modules/catalog/api/catalogApi'
import OrderDetail from '@/shared/components/orders/OrderDetail.vue'
import { useDetailPage } from '@/shared/composables/useDetailPage'
import { useQuantity } from '@/shared/composables/useQuantity'
import type { DetailField } from '@/shared/types/detail'
import type { LineLimitView, OrderArticleOption, OrderDraftApi, OrderLineBase } from '@/shared/types/orders'
import { replenishmentApi } from '../api/replenishmentApi'
import { replenishmentConfig } from '../config'
import type { LineLimit, ReplenishmentOrder } from '../types/replenishment'

/**
 * Dettaglio di un ordine di rifornimento (struttura comune in OrderDetail).
 *
 * Specifico dei rifornimenti: gli articoli si scelgono tra quelli assegnati all'agent, con
 * il massimo residuo come indicazione; finché l'ordine è in bozza o inviato ogni riga
 * indica quanto è ancora ordinabile (doppio limite), con il dettaglio nel suggerimento;
 * il riepilogo riporta le date di invio, accettazione, spedizione e ricevimento.
 */
const { t, d } = useI18n()
const { formatQuantity } = useQuantity()

const { item: order, loading, loadError, notFound, apply } = useDetailPage<ReplenishmentOrder>({
  fetch: replenishmentApi.get,
  title: (o) => o.number ?? t('orders.draftTitle'),
})

const draftApi: OrderDraftApi<ReplenishmentOrder> = {
  addLine: replenishmentApi.addLine,
  updateLine: replenishmentApi.updateLine,
  removeLine: replenishmentApi.removeLine,
  updateNotes: (o, notes) => replenishmentApi.updateNotes(o.id, notes),
}

/** Limite della riga: ordinabile, con il dettaglio del doppio limite. */
function limitOf(line: OrderLineBase<unknown>): LineLimitView | null {
  const limit = line.limit as LineLimit | null
  if (!limit || !line.article) return null
  const { decimals, code } = line.article.unit
  const q = (value: string | null) => formatQuantity(value ?? 0, decimals, code)
  return {
    max: limit.max_orderable,
    blocked: !limit.orderable,
    detail: t('replenishment.lines.limitDetail', {
      max: q(limit.max_stock),
      onHand: q(limit.on_hand),
      incoming: q(limit.incoming),
      available: q(limit.headquarters_available),
    }),
  }
}

/** Articoli assegnati e attivi, con il massimo residuo come indicazione. */
async function loadOptions(): Promise<OrderArticleOption[]> {
  const assignments = (await assignmentsApi.mine(allItems('article'))).data
  return assignments
    .filter((a) => a.article.is_active)
    .map((a) => ({
      id: a.article.id,
      label: `${a.article.sku} · ${a.article.name}`,
      unit: a.article.unit,
      hint: t('replenishment.lines.remainingHint', {
        quantity: formatQuantity(
          Math.max(0, Number(a.max_stock) - Number(a.stock.on_hand) - Number(a.incoming)),
          a.article.unit.decimals,
          a.article.unit.code,
        ),
      }),
    }))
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
    { key: 'warehouse', icon: 'pi pi-building', label: t('replenishment.fields.warehouse'), value: o.warehouse.name },
    { key: 'submitted_at', icon: 'pi pi-send', label: t('orders.fields.submittedAt'), value: date(o.submitted_at) },
    { key: 'accepted_at', icon: 'pi pi-check', label: t('replenishment.fields.acceptedAt'), value: date(o.accepted_at) },
    { key: 'shipped_at', icon: 'pi pi-truck', label: t('replenishment.fields.shippedAt'), value: date(o.shipped_at) },
    { key: 'received_at', icon: 'pi pi-check-circle', label: t('replenishment.fields.receivedAt'), value: date(o.received_at) },
  ]
})
</script>

<template>
  <OrderDetail
    :config="replenishmentConfig"
    :order="order"
    :loading="loading"
    :not-found="notFound"
    :load-error="loadError"
    icon="pi pi-truck"
    tone="orange"
    final-status="received"
    :summary="summary"
    :draft-notice="t('replenishment.detail.draftNotice')"
    :limit-header="t('replenishment.fields.maxOrderable')"
    :limit-of="limitOf"
    :load-options="loadOptions"
    :draft-api="draftApi"
    @updated="apply"
  />
</template>
