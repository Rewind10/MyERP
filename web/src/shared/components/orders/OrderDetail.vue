<script setup lang="ts" generic="TOrder extends AnyOrder">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Message from 'primevue/message'

import { errorMessage } from '@/core/http/errorMessage'
import SectionCard from '@/shared/components/SectionCard.vue'
import DetailFields from '@/shared/components/detail/DetailFields.vue'
import DetailHeader from '@/shared/components/detail/DetailHeader.vue'
import SkeletonForm from '@/shared/components/skeletons/SkeletonForm.vue'
import { useOrderActions } from '@/shared/composables/useOrderActions'
import { useQuantity } from '@/shared/composables/useQuantity'
import type { DetailField } from '@/shared/types/detail'
import type {
  AnyOrder,
  LineLimitView,
  OrderArticleOption,
  OrderConfig,
  OrderDraftApi,
  OrderLineBase,
} from '@/shared/types/orders'
import OrderActionButtons from './OrderActionButtons.vue'
import OrderHistory from './OrderHistory.vue'
import OrderLineDialog from './OrderLineDialog.vue'
import OrderLinesTable from './OrderLinesTable.vue'
import OrderNotesCard from './OrderNotesCard.vue'
import OrderRejectDialog from './OrderRejectDialog.vue'
import OrderStatusTag from './OrderStatusTag.vue'

/**
 * Dettaglio di un ordine (di ogni tipo), uguale per tutti i ruoli: i pulsanti dipendono
 * dalle azioni consentite che il back-end indica nell'ordine.
 *
 * - Stati di caricamento: scheletro, ordine inesistente, errore.
 * - Intestazione: numero (o "Bozza"), agent e hub, stato, azioni con conferma (il rifiuto
 *   apre la finestra del motivo).
 * - Righe: nella bozza si aggiungono (tra gli articoli di `loadOptions`), modificano e
 *   rimuovono; la colonna del limite la descrive `limitOf`.
 * - Riepilogo (`summary`), note (modificabili nella bozza) e cronologia.
 * - Slot "before" (es. il cliente di destinazione) sopra le righe.
 *
 * Ogni ordine aggiornato è emesso con "updated": la pagina lo rimette in useDetailPage.
 */
const props = defineProps<{
  config: OrderConfig<TOrder>
  order: TOrder | null
  loading: boolean
  notFound: boolean
  loadError: string | null
  icon: string
  tone: string
  /** Stato che conclude il flusso con successo, per la cronologia. */
  finalStatus: string
  summary: DetailField[]
  /** Avviso mostrato nella bozza modificabile. */
  draftNotice: string
  limitHeader: string
  limitOf: (line: OrderLineBase<unknown>) => LineLimitView | null
  loadOptions: () => Promise<OrderArticleOption[]>
  draftApi: OrderDraftApi<TOrder>
}>()

const emit = defineEmits<{ updated: [order: TOrder] }>()

const { t, te } = useI18n()
const toast = useToast()
const confirm = useConfirm()
const { formatQuantity } = useQuantity()

const actions = useOrderActions(props.config, (updated) => emit('updated', updated))
const editable = computed(() => props.order?.actions.includes('edit') ?? false)

/** Finestra delle righe: aggiunta (riga vuota) o modifica. */
const lineDialog = ref(false)
const editingLine = ref<OrderLineBase<unknown> | null>(null)

function openLine(line: OrderLineBase<unknown> | null): void {
  editingLine.value = line
  lineDialog.value = true
}

/** Indicazione del limite in modifica di una riga. */
const editHint = computed(() => {
  const line = editingLine.value
  const limit = line ? props.limitOf(line) : null
  return limit && line?.article
    ? t('orders.lines.limitHint', {
        quantity: formatQuantity(limit.max, line.article.unit.decimals, line.article.unit.code),
      })
    : undefined
})

function saveLine(articleId: number | null, quantity: number): Promise<TOrder> {
  const order = props.order as TOrder
  return editingLine.value
    ? props.draftApi.updateLine(order.id, editingLine.value.id, quantity)
    : props.draftApi.addLine(order.id, articleId ?? 0, quantity)
}

function onLineSaved(updated: unknown): void {
  emit('updated', updated as TOrder)
  toast.add({ severity: 'success', summary: t('orders.lines.saved'), life: 3000 })
}

function removeLine(line: OrderLineBase<unknown>): void {
  const order = props.order
  if (!order) return
  confirm.require({
    header: t('orders.lines.confirmRemove.title'),
    message: t('orders.lines.confirmRemove.message', { article: line.article?.name ?? '' }),
    icon: 'pi pi-exclamation-triangle',
    acceptProps: { label: t('orders.lines.remove'), severity: 'danger' },
    rejectProps: { label: t('common.actions.cancel'), severity: 'secondary', variant: 'outlined' },
    accept: async () => {
      try {
        emit('updated', await props.draftApi.removeLine(order.id, line.id))
      } catch (e) {
        toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
      }
    },
  })
}

async function saveNotes(notes: string | null): Promise<void> {
  if (props.order) emit('updated', await props.draftApi.updateNotes(props.order, notes))
}

/** Rifiuto con motivo. */
const rejectDialog = ref(false)
async function onReject(reason: string | null): Promise<void> {
  if (props.order && (await actions.reject(props.order, reason))) {
    rejectDialog.value = false
  }
}

function onAction(action: string): void {
  if (!props.order) return
  if (action === props.config.rejectAction) {
    rejectDialog.value = true
  } else {
    actions.perform(props.order, action)
  }
}

function text(key: string, params: Record<string, unknown> = {}): string {
  return t(`${props.config.i18n}.${key}`, params)
}
</script>

<template>
  <div class="app-page order-detail">
    <SkeletonForm v-if="loading && !order" :sections="2" :rows="3" />

    <Message v-else-if="notFound" severity="warn" icon="pi pi-search">
      {{ t('orders.detail.notFound') }}
      <RouterLink :to="config.listRoute">{{ t('orders.detail.backToList') }}</RouterLink>
    </Message>

    <Message v-else-if="loadError" severity="error" role="alert">
      {{ t('orders.detail.loadError') }} {{ loadError }}
    </Message>

    <template v-else-if="order">
      <DetailHeader
        :title="order.number ?? t('orders.draftTitle')"
        :subtitle="`${order.agent.name ?? ''} · ${order.warehouse.name ?? ''}`"
      >
        <template #media>
          <span class="app-icon-badge app-icon-badge--lg" :class="`app-tone-${tone}`" aria-hidden="true">
            <i :class="icon" />
          </span>
        </template>
        <template #meta>
          <OrderStatusTag :config="config" :status="order.status" />
          <span class="app-muted">{{ t('orders.linesCount', { count: order.lines?.length ?? 0 }) }}</span>
        </template>
        <template #actions>
          <OrderActionButtons
            :i18n="config.i18n"
            :buttons="actions.buttons(order)"
            :running="actions.running.value"
            @action="onAction"
          />
        </template>
      </DetailHeader>

      <Message v-if="order.status === 'rejected' && order.rejection_reason" severity="error" icon="pi pi-times-circle">
        {{ t('orders.detail.rejectedBecause', { reason: order.rejection_reason }) }}
      </Message>
      <Message v-if="editable" severity="info" icon="pi pi-info-circle">{{ draftNotice }}</Message>

      <div class="app-order-layout">
        <div class="app-order-side">
          <slot name="before" :editable="editable" />
          <SectionCard :tone="tone" icon="pi pi-list" :title="t('orders.lines.title')">
            <template v-if="editable" #actions>
              <Button
                :label="t('orders.lines.add')"
                icon="pi pi-plus"
                severity="secondary"
                variant="outlined"
                @click="openLine(null)"
              />
            </template>
            <OrderLinesTable
              :lines="order.lines ?? []"
              :editable="editable"
              :limit-header="limitHeader"
              :limit-of="limitOf"
              @edit="openLine"
              @remove="removeLine"
            />
          </SectionCard>
        </div>

        <div class="app-order-side">
          <SectionCard :tone="tone" icon="pi pi-info-circle" :title="t('orders.detail.summary')">
            <DetailFields :fields="summary" />
          </SectionCard>
          <OrderNotesCard :notes="order.notes" :editable="editable" :tone="tone" :save="saveNotes" />
          <SectionCard :tone="tone" icon="pi pi-history" :title="t('orders.history.title')">
            <OrderHistory :config="config" :history="order.history ?? []" :final-status="finalStatus" />
          </SectionCard>
        </div>
      </div>

      <OrderLineDialog
        v-model:visible="lineDialog"
        :line="editingLine"
        :present-article-ids="(order.lines ?? []).map((line) => line.article?.id ?? 0)"
        :load-options="loadOptions"
        :edit-hint="editHint"
        :save="saveLine"
        @saved="onLineSaved"
      />
      <OrderRejectDialog
        v-model:visible="rejectDialog"
        :title="text('actions.reject.confirmTitle')"
        :message="text('actions.reject.confirmMessage', { number: order.number ?? '' })"
        :confirm-label="text('actions.reject.label')"
        :loading="actions.running.value === config.rejectAction"
        @confirm="onReject"
      />
    </template>
  </div>
</template>

<style scoped lang="scss">
.order-detail {
  max-width: 1200px;
}
</style>
