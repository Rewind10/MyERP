<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Message from 'primevue/message'
import Textarea from 'primevue/textarea'

import { errorMessage } from '@/core/http/errorMessage'
import SectionCard from '@/shared/components/SectionCard.vue'
import DetailFields from '@/shared/components/detail/DetailFields.vue'
import DetailHeader from '@/shared/components/detail/DetailHeader.vue'
import SkeletonForm from '@/shared/components/skeletons/SkeletonForm.vue'
import { useDetailPage } from '@/shared/composables/useDetailPage'
import type { DetailField } from '@/shared/types/detail'
import { replenishmentApi } from '../api/replenishmentApi'
import LineDialog from '../components/LineDialog.vue'
import OrderHistory from '../components/OrderHistory.vue'
import OrderLinesTable from '../components/OrderLinesTable.vue'
import OrderStatusTag from '../components/OrderStatusTag.vue'
import RejectDialog from '../components/RejectDialog.vue'
import { useOrderActions } from '../composables/useOrderActions'
import type { OrderAction, OrderLine, ReplenishmentOrder } from '../types/replenishment'

/**
 * Dettaglio di un ordine di rifornimento, uguale per tutti i ruoli: i pulsanti dipendono
 * dalle azioni consentite che il back-end indica nell'ordine.
 *
 * - Intestazione: numero (o "Bozza"), agent e hub, stato; azioni (invia, elimina, accetta,
 *   rifiuta, spedisce, conferma il ricevimento), ciascuna con conferma.
 * - Righe: nella bozza dell'agent si aggiungono, modificano e rimuovono; finché l'ordine è
 *   in bozza o inviato ogni riga indica quanto è ancora ordinabile.
 * - Riepilogo con date e note (modificabili nella bozza), motivo dell'eventuale rifiuto.
 * - Cronologia dei passaggi di stato.
 */
const { t, d, te } = useI18n()
const toast = useToast()
const confirm = useConfirm()

const { item: order, loading, loadError, notFound, apply } = useDetailPage<ReplenishmentOrder>({
  fetch: replenishmentApi.get,
  title: (o) => o.number ?? t('replenishment.draftTitle'),
})

const actions = useOrderActions(apply)
const editable = computed(() => order.value?.actions.includes('edit') ?? false)

/** Finestra delle righe: aggiunta (riga vuota) o modifica. */
const lineDialog = ref(false)
const editingLine = ref<OrderLine | null>(null)

function openLine(line: OrderLine | null): void {
  editingLine.value = line
  lineDialog.value = true
}

function onLineSaved(updated: ReplenishmentOrder): void {
  apply(updated)
  toast.add({ severity: 'success', summary: t('replenishment.lines.saved'), life: 3000 })
}

function removeLine(line: OrderLine): void {
  const current = order.value
  if (!current) return
  confirm.require({
    header: t('replenishment.lines.confirmRemove.title'),
    message: t('replenishment.lines.confirmRemove.message', { article: line.article?.name ?? '' }),
    icon: 'pi pi-exclamation-triangle',
    acceptProps: { label: t('replenishment.lines.remove'), severity: 'danger' },
    rejectProps: { label: t('common.actions.cancel'), severity: 'secondary', variant: 'outlined' },
    accept: async () => {
      try {
        apply(await replenishmentApi.removeLine(current.id, line.id))
      } catch (e) {
        toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
      }
    },
  })
}

/** Note della bozza, salvate con il pulsante sotto il campo. */
const notes = ref('')
const savingNotes = ref(false)
watch(
  () => order.value?.notes,
  (value) => (notes.value = value ?? ''),
  { immediate: true },
)
const notesChanged = computed(() => (order.value?.notes ?? '') !== notes.value.trim())

async function saveNotes(): Promise<void> {
  if (!order.value) return
  savingNotes.value = true
  try {
    apply(await replenishmentApi.updateNotes(order.value.id, notes.value.trim() || null))
    toast.add({ severity: 'success', summary: t('replenishment.notes.saved'), life: 3000 })
  } catch (e) {
    toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
  } finally {
    savingNotes.value = false
  }
}

/** Rifiuto con motivo. */
const rejectDialog = ref(false)
async function onReject(reason: string | null): Promise<void> {
  if (order.value && (await actions.reject(order.value, reason))) {
    rejectDialog.value = false
  }
}

function onAction(action: OrderAction): void {
  if (!order.value) return
  if (action === 'reject') {
    rejectDialog.value = true
  } else {
    actions.perform(order.value, action)
  }
}

/** Data come testo, null se assente. */
function date(value: string | null): string | null {
  return value ? d(new Date(value), 'long') : null
}

const summary = computed<DetailField[]>(() => {
  const o = order.value
  if (!o) return []
  return [
    { key: 'agent', icon: 'pi pi-user', label: t('replenishment.fields.agent'), value: o.agent.name },
    { key: 'warehouse', icon: 'pi pi-building', label: t('replenishment.fields.warehouse'), value: o.warehouse.name },
    { key: 'submitted_at', icon: 'pi pi-send', label: t('replenishment.fields.submittedAt'), value: date(o.submitted_at) },
    { key: 'accepted_at', icon: 'pi pi-check', label: t('replenishment.fields.acceptedAt'), value: date(o.accepted_at) },
    { key: 'shipped_at', icon: 'pi pi-truck', label: t('replenishment.fields.shippedAt'), value: date(o.shipped_at) },
    { key: 'received_at', icon: 'pi pi-check-circle', label: t('replenishment.fields.receivedAt'), value: date(o.received_at) },
  ]
})
</script>

<template>
  <div class="app-page detail-page">
    <SkeletonForm v-if="loading && !order" :sections="2" :rows="3" />

    <Message v-else-if="notFound" severity="warn" icon="pi pi-search">
      {{ t('replenishment.detail.notFound') }}
      <RouterLink :to="{ name: 'replenishment-orders' }">{{ t('replenishment.detail.backToList') }}</RouterLink>
    </Message>

    <Message v-else-if="loadError" severity="error" role="alert">
      {{ t('replenishment.detail.loadError') }} {{ loadError }}
    </Message>

    <template v-else-if="order">
      <DetailHeader
        :title="order.number ?? t('replenishment.draftTitle')"
        :subtitle="`${order.agent.name ?? ''} · ${order.warehouse.name ?? ''}`"
      >
        <template #media>
          <span class="app-icon-badge app-icon-badge--lg app-tone-orange" aria-hidden="true">
            <i class="pi pi-truck" />
          </span>
        </template>
        <template #meta>
          <OrderStatusTag :status="order.status" />
          <span class="app-muted">{{ t('replenishment.linesCount', { count: order.lines?.length ?? 0 }) }}</span>
        </template>
        <template #actions>
          <Button
            v-for="button in actions.buttons(order)"
            :key="button.action"
            :label="t(`replenishment.actions.${button.action}.label`)"
            :icon="button.icon"
            :severity="button.severity"
            :variant="button.variant"
            :loading="actions.running.value === button.action"
            @click="onAction(button.action)"
          />
        </template>
      </DetailHeader>

      <Message v-if="order.status === 'rejected' && order.rejection_reason" severity="error" icon="pi pi-times-circle">
        {{ t('replenishment.detail.rejectedBecause', { reason: order.rejection_reason }) }}
      </Message>
      <Message v-if="editable" severity="info" icon="pi pi-info-circle">
        {{ t('replenishment.detail.draftNotice') }}
      </Message>

      <div class="layout">
        <SectionCard tone="orange" icon="pi pi-list" :title="t('replenishment.lines.title')">
          <template v-if="editable" #actions>
            <Button
              :label="t('replenishment.lines.add')"
              icon="pi pi-plus"
              severity="secondary"
              variant="outlined"
              @click="openLine(null)"
            />
          </template>
          <OrderLinesTable
            :lines="order.lines ?? []"
            :editable="editable"
            @edit="openLine"
            @remove="removeLine"
          />
        </SectionCard>

        <div class="side">
          <SectionCard tone="orange" icon="pi pi-info-circle" :title="t('replenishment.detail.summary')">
            <DetailFields :fields="summary" />
          </SectionCard>

          <SectionCard tone="orange" icon="pi pi-comment" :title="t('replenishment.notes.title')">
            <div v-if="editable" class="notes">
              <Textarea
                v-model="notes"
                :aria-label="t('replenishment.notes.title')"
                :placeholder="t('replenishment.notes.placeholder')"
                maxlength="1000"
                rows="3"
                auto-resize
                fluid
              />
              <Button
                :label="t('common.actions.save')"
                icon="pi pi-check"
                severity="secondary"
                :disabled="!notesChanged"
                :loading="savingNotes"
                @click="saveNotes"
              />
            </div>
            <p v-else-if="order.notes" class="notes-text">{{ order.notes }}</p>
            <p v-else class="app-muted">{{ t('replenishment.notes.empty') }}</p>
          </SectionCard>

          <SectionCard tone="orange" icon="pi pi-history" :title="t('replenishment.history.title')">
            <OrderHistory :history="order.history ?? []" />
          </SectionCard>
        </div>
      </div>

      <LineDialog v-model:visible="lineDialog" :order="order" :line="editingLine" @saved="onLineSaved" />
      <RejectDialog
        v-model:visible="rejectDialog"
        :number="order.number"
        :loading="actions.running.value === 'reject'"
        @confirm="onReject"
      />
    </template>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.detail-page {
  max-width: 1200px;
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
  gap: 1.5rem;
  align-items: start;

  @include mobile {
    grid-template-columns: 1fr;
  }
}

.side {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.notes {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.75rem;
}

.notes-text {
  margin: 0;
  white-space: pre-line;
}
</style>
