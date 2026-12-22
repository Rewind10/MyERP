<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import Message from 'primevue/message'
import Select from 'primevue/select'
import Textarea from 'primevue/textarea'

import { errorMessage } from '@/core/http/errorMessage'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { useQuantity } from '@/shared/composables/useQuantity'
import { stockApi } from '../api/stockApi'
import {
  ADJUSTMENT_REASONS,
  type AdjustmentReason,
  type StockMovement,
  type StockQuantities,
} from '../types/stock'

/**
 * Finestra della rettifica inventariale della sede (solo admin).
 *
 * L'admin indica la quantità contata: la finestra mostra subito la differenza con la
 * giacenza registrata, che il back-end salverà come movimento. Servono una causale e,
 * con "Altro", una nota. La quantità non può essere inferiore all'impegnato: il limite
 * è indicato sotto il campo e verificato anche dal back-end (409 stock_below_reserved).
 */
const props = defineProps<{
  /** Articolo da rettificare, con l'unità di misura (decimali e sigla). */
  article: { id: number; sku: string; name: string; unit: { code: string; decimals: number } }
  /** Giacenza attuale della sede. */
  stock: StockQuantities
}>()

const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [movement: StockMovement] }>()

const { t, te, locale } = useI18n()
const { errors, clear, apply } = useFormErrors()
const { formatQuantity } = useQuantity()

const counted = ref<number | null>(null)
const reason = ref<AdjustmentReason | null>(null)
const note = ref('')
const saving = ref(false)
const error = ref<string | null>(null)

const reasonOptions = ADJUSTMENT_REASONS.map((value) => ({
  label: t(`stock.reasons.${value}`),
  value,
}))

const unit = computed(() => props.article.unit)

/** Formatta una quantità nell'unità dell'articolo. */
function quantity(value: string | number): string {
  return formatQuantity(value, unit.value.decimals, unit.value.code)
}

/**
 * Differenza tra quantità contata e giacenza, calcolata in millesimi interi come fa
 * il back-end, per evitare gli arrotondamenti dei numeri in virgola mobile.
 */
const difference = computed(() => {
  if (counted.value === null) return null
  return (Math.round(counted.value * 1000) - Math.round(Number(props.stock.on_hand) * 1000)) / 1000
})

const differenceText = computed(() => {
  const value = difference.value
  if (value === null) return '—'
  if (value === 0) return t('stock.adjustment.noChange')
  return `${value > 0 ? '+' : '−'}${quantity(Math.abs(value))}`
})

// All'apertura il modulo riparte vuoto, senza errori precedenti.
watch(visible, (open) => {
  if (!open) return
  counted.value = null
  reason.value = null
  note.value = ''
  clear()
  error.value = null
})

async function submit(): Promise<void> {
  clear()
  if (counted.value === null) errors.counted_quantity = t('common.form.required')
  if (reason.value === null) errors.reason = t('common.form.required')
  if (reason.value === 'other' && note.value.trim() === '') errors.note = t('stock.adjustment.noteRequired')
  if (counted.value === null || reason.value === null || errors.note) return

  saving.value = true
  error.value = null
  try {
    const movement = await stockApi.adjust({
      article_id: props.article.id,
      counted_quantity: counted.value,
      reason: reason.value,
      note: note.value.trim() || null,
    })
    emit('saved', movement)
    visible.value = false
  } catch (e) {
    if (!apply(e)) {
      error.value = errorMessage(e, t, te)
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Dialog
    v-model:visible="visible"
    modal
    :header="t('stock.adjustment.title')"
    :style="{ width: 'min(560px, 95vw)' }"
  >
    <form id="adjustment-form" class="app-dialog-form" novalidate @submit.prevent="submit">
      <Message v-if="error" severity="error" role="alert">{{ error }}</Message>

      <p class="app-muted">
        {{ t('stock.adjustment.intro', { article: `${article.sku} · ${article.name}` }) }}
      </p>

      <dl class="summary">
        <div>
          <dt>{{ t('stock.adjustment.current') }}</dt>
          <dd>{{ quantity(stock.on_hand) }}</dd>
        </div>
        <div>
          <dt>{{ t('stock.fields.reserved') }}</dt>
          <dd>{{ quantity(stock.reserved) }}</dd>
        </div>
        <div>
          <dt>{{ t('stock.adjustment.difference') }}</dt>
          <dd
            :class="{
              increase: difference !== null && difference > 0,
              decrease: difference !== null && difference < 0,
            }"
          >
            {{ differenceText }}
          </dd>
        </div>
      </dl>

      <FormField
        :label="t('stock.adjustment.counted')"
        input-id="adjustment-counted"
        :error="errors.counted_quantity"
        :hint="
          Number(stock.reserved) > 0
            ? t('stock.adjustment.reservedHint', { reserved: quantity(stock.reserved) })
            : undefined
        "
        required
      >
        <InputNumber
          v-model="counted"
          input-id="adjustment-counted"
          :min="0"
          :min-fraction-digits="0"
          :max-fraction-digits="unit.decimals"
          :locale="locale"
          :suffix="` ${unit.code}`"
          :invalid="!!errors.counted_quantity"
          autofocus
          fluid
        />
      </FormField>

      <FormField
        :label="t('stock.fields.reason')"
        input-id="adjustment-reason"
        :error="errors.reason"
        required
      >
        <Select
          v-model="reason"
          input-id="adjustment-reason"
          :options="reasonOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('stock.adjustment.reasonPlaceholder')"
          :invalid="!!errors.reason"
          fluid
        />
      </FormField>

      <FormField
        :label="t('stock.fields.note')"
        input-id="adjustment-note"
        :error="errors.note"
        :hint="t('stock.adjustment.noteHint')"
        :required="reason === 'other'"
      >
        <Textarea
          id="adjustment-note"
          v-model="note"
          :invalid="!!errors.note"
          maxlength="500"
          rows="3"
          auto-resize
          fluid
        />
      </FormField>
    </form>
    <template #footer>
      <Button
        :label="t('common.actions.cancel')"
        severity="secondary"
        variant="outlined"
        @click="visible = false"
      />
      <Button
        type="submit"
        form="adjustment-form"
        :label="t('stock.adjustment.submit')"
        icon="pi pi-check"
        :loading="saving"
      />
    </template>
  </Dialog>
</template>

<style scoped lang="scss">
.summary {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.75rem;
  margin: 0;

  div {
    padding: 0.75rem;
    border-radius: 10px;
    background: color-mix(in srgb, var(--p-text-muted-color) 8%, transparent);
  }

  dt {
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--p-text-muted-color);
  }

  dd {
    margin: 0.25rem 0 0;
    font-size: 1rem;
    font-weight: 700;
  }
}

.increase {
  color: var(--p-green-600);
}

.decrease {
  color: var(--p-red-500);
}
</style>
