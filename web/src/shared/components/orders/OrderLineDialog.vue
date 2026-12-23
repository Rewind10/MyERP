<script setup lang="ts">
import { computed, ref, shallowRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import Message from 'primevue/message'
import Select from 'primevue/select'

import { errorMessage } from '@/core/http/errorMessage'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import type { OrderArticleOption, OrderLineBase } from '@/shared/types/orders'

/**
 * Finestra per aggiungere un articolo alla bozza di un ordine (di ogni tipo) o modificarne
 * la quantità.
 *
 * - Aggiunta (`line` vuota): si sceglie tra gli articoli proposti da `loadOptions` (il
 *   modulo decide quali: assegnati, disponibili…), esclusi quelli già nell'ordine.
 * - Modifica (`line` valorizzata): solo la quantità.
 *
 * La quantità accetta i decimali dell'unità di misura; sotto il campo compare
 * l'indicazione del limite (`hint` dell'opzione o `editHint` in modifica). Il salvataggio
 * lo esegue `save`, che restituisce l'ordine aggiornato (evento "saved").
 */
const props = defineProps<{
  line: OrderLineBase<unknown> | null
  /** Articoli già presenti nell'ordine, da non riproporre. */
  presentArticleIds: number[]
  loadOptions: () => Promise<OrderArticleOption[]>
  /** Indicazione del limite in modifica. */
  editHint?: string
  save: (articleId: number | null, quantity: number) => Promise<unknown>
}>()

const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [order: unknown] }>()

const { t, te, locale } = useI18n()
const { errors, clear, apply } = useFormErrors()

const articleId = ref<number | null>(null)
const quantity = ref<number | null>(null)
const saving = ref(false)
const error = ref<string | null>(null)
const options = shallowRef<OrderArticleOption[]>([])

const selectOptions = computed(() =>
  options.value
    .filter((option) => !props.presentArticleIds.includes(option.id))
    .map((option) => ({ label: option.label, value: option.id })),
)

const selected = computed(() => options.value.find((option) => option.id === articleId.value) ?? null)
const unit = computed(() => props.line?.article?.unit ?? selected.value?.unit ?? null)
const hint = computed(() => (props.line ? props.editHint : selected.value?.hint))

watch(visible, async (open) => {
  if (!open) return
  articleId.value = null
  quantity.value = props.line ? Number(props.line.quantity) : null
  clear()
  error.value = null
  if (!props.line) {
    try {
      options.value = await props.loadOptions()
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
    emit('saved', await props.save(props.line ? null : articleId.value, quantity.value))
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
    :header="line ? t('orders.lines.editTitle') : t('orders.lines.addTitle')"
    :style="{ width: 'min(520px, 95vw)' }"
  >
    <form id="order-line-form" class="app-dialog-form" novalidate @submit.prevent="submit">
      <Message v-if="error" severity="error" role="alert">{{ error }}</Message>

      <p v-if="line && line.article" class="app-muted">{{ line.article.sku }} · {{ line.article.name }}</p>

      <FormField
        v-if="!line"
        :label="t('orders.fields.article')"
        input-id="order-line-article"
        :error="errors.article_id"
        required
      >
        <Select
          v-model="articleId"
          input-id="order-line-article"
          :options="selectOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('orders.lines.articlePlaceholder')"
          :empty-message="t('orders.lines.noArticles')"
          :invalid="!!errors.article_id"
          filter
          fluid
        />
      </FormField>

      <FormField
        :label="t('orders.fields.quantity')"
        input-id="order-line-quantity"
        :error="errors.quantity"
        :hint="hint"
        required
      >
        <InputNumber
          v-model="quantity"
          input-id="order-line-quantity"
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
        form="order-line-form"
        :label="t('common.actions.save')"
        icon="pi pi-check"
        :loading="saving"
      />
    </template>
  </Dialog>
</template>
