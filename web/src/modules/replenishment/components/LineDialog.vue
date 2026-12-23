<script setup lang="ts">
import { computed, ref, shallowRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import Message from 'primevue/message'
import Select from 'primevue/select'

import { errorMessage } from '@/core/http/errorMessage'
import { allItems } from '@/core/http/resourceApi'
import { assignmentsApi } from '@/modules/catalog/api/catalogApi'
import type { Assignment } from '@/modules/catalog/types/catalog'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { useQuantity } from '@/shared/composables/useQuantity'
import { replenishmentApi } from '../api/replenishmentApi'
import type { OrderLine, ReplenishmentOrder } from '../types/replenishment'

/**
 * Finestra per aggiungere un articolo alla bozza o modificarne la quantità.
 *
 * - Aggiunta (`line` vuota): si sceglie tra gli articoli assegnati all'agent e ordinabili,
 *   esclusi quelli già nell'ordine; sotto il campo compare il massimo residuo
 *   (massimo − giacenza − in arrivo).
 * - Modifica (`line` valorizzata): solo la quantità, con il limite completo della riga
 *   (che considera anche il disponibile della sede).
 *
 * La quantità accetta i decimali dell'unità di misura. Il doppio limite lo verifica il
 * back-end all'invio: qui è un'indicazione per compilare l'ordine.
 */
const props = defineProps<{
  order: ReplenishmentOrder
  /** Riga da modificare; null per aggiungerne una. */
  line: OrderLine | null
}>()

const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [order: ReplenishmentOrder] }>()

const { t, te, locale } = useI18n()
const { errors, clear, apply } = useFormErrors()
const { formatQuantity } = useQuantity()

const articleId = ref<number | null>(null)
const quantity = ref<number | null>(null)
const saving = ref(false)
const error = ref<string | null>(null)

/** Articoli assegnati all'agent, caricati all'apertura in aggiunta. */
const assignments = shallowRef<Assignment[]>([])

const articleOptions = computed(() => {
  const present = new Set((props.order.lines ?? []).map((line) => line.article?.id))
  return assignments.value
    .filter((a) => a.article.is_active && !present.has(a.article.id))
    .map((a) => ({ label: `${a.article.sku} · ${a.article.name}`, value: a.article.id }))
})

const selectedAssignment = computed(() =>
  assignments.value.find((a) => a.article.id === articleId.value) ?? null,
)

/** Unità dell'articolo: decide decimali e sigla della quantità. */
const unit = computed(() => props.line?.article?.unit ?? selectedAssignment.value?.article.unit ?? null)

/** Indicazione del limite sotto la quantità. */
const hint = computed(() => {
  if (!unit.value) return undefined
  if (props.line?.limit) {
    return t('replenishment.lines.limitHint', {
      quantity: formatQuantity(props.line.limit.max_orderable, unit.value.decimals, unit.value.code),
    })
  }
  const a = selectedAssignment.value
  if (!a) return undefined
  const remaining = Math.max(0, Number(a.max_stock) - Number(a.stock.on_hand) - Number(a.incoming))
  return t('replenishment.lines.remainingHint', {
    quantity: formatQuantity(remaining, unit.value.decimals, unit.value.code),
  })
})

watch(visible, async (open) => {
  if (!open) return
  articleId.value = null
  quantity.value = props.line ? Number(props.line.quantity) : null
  clear()
  error.value = null
  if (!props.line) {
    try {
      assignments.value = (await assignmentsApi.mine(allItems('article'))).data
    } catch (e) {
      error.value = errorMessage(e, t, te)
    }
  }
})

async function submit(): Promise<void> {
  clear()
  if (!props.line && articleId.value === null) errors.article_id = t('common.form.required')
  if (quantity.value === null) errors.quantity = t('common.form.required')
  if (quantity.value === null || (!props.line && articleId.value === null)) return

  saving.value = true
  error.value = null
  try {
    const updated = props.line
      ? await replenishmentApi.updateLine(props.order.id, props.line.id, quantity.value)
      : await replenishmentApi.addLine(props.order.id, articleId.value ?? 0, quantity.value)
    emit('saved', updated)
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
    :header="line ? t('replenishment.lines.editTitle') : t('replenishment.lines.addTitle')"
    :style="{ width: 'min(520px, 95vw)' }"
  >
    <form id="line-form" class="app-dialog-form" novalidate @submit.prevent="submit">
      <Message v-if="error" severity="error" role="alert">{{ error }}</Message>

      <p v-if="line && line.article" class="app-muted">
        {{ line.article.sku }} · {{ line.article.name }}
      </p>

      <FormField
        v-if="!line"
        :label="t('replenishment.fields.article')"
        input-id="line-article"
        :error="errors.article_id"
        required
      >
        <Select
          v-model="articleId"
          input-id="line-article"
          :options="articleOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('replenishment.lines.articlePlaceholder')"
          :empty-message="t('replenishment.lines.noArticles')"
          :invalid="!!errors.article_id"
          filter
          fluid
        />
      </FormField>

      <FormField
        :label="t('replenishment.fields.quantity')"
        input-id="line-quantity"
        :error="errors.quantity"
        :hint="hint"
        required
      >
        <InputNumber
          v-model="quantity"
          input-id="line-quantity"
          :min="0"
          :min-fraction-digits="0"
          :max-fraction-digits="unit?.decimals ?? 0"
          :locale="locale"
          :suffix="unit ? ` ${unit.code}` : undefined"
          :invalid="!!errors.quantity"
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
        form="line-form"
        :label="t('common.actions.save')"
        icon="pi pi-check"
        :loading="saving"
      />
    </template>
  </Dialog>
</template>
