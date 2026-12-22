<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import Select from 'primevue/select'
import Textarea from 'primevue/textarea'

import { errorMessage } from '@/core/http/errorMessage'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { articlesApi } from '../api/catalogApi'
import type { Article, ArticlePayload, Category, Unit } from '../types/catalog'

/**
 * Modulo di creazione e modifica di un articolo, usato dalla pagina "Nuovo articolo"
 * e dalla pagina di dettaglio in modalità modifica.
 *
 * - Categoria e unità: si sceglie tra quelle attive, più quella attuale dell'articolo.
 * - Unità: bloccata se l'articolo è già assegnato ad almeno un agent (i massimi
 *   registrati seguono i decimali dell'unità attuale); il back-end lo verifica comunque.
 * - Codice a barre: facoltativo, EAN-13 verificato dal back-end.
 * - "Annulla" emette "cancel": decide il chiamante dove tornare.
 */
const props = defineProps<{
  /** Articolo da modificare; null per crearne uno nuovo. */
  article: Article | null
  categories: Category[]
  units: Unit[]
}>()

const emit = defineEmits<{ saved: [article: Article]; cancel: [] }>()

const { t, te } = useI18n()
const { errors, clear, apply } = useFormErrors()

/** Modulo: categoria e unità sono null finché non vengono scelte. */
interface ArticleForm extends Omit<ArticlePayload, 'category_id' | 'unit_id'> {
  category_id: number | null
  unit_id: number | null
}

const a = props.article
const form = reactive<ArticleForm>({
  sku: a?.sku ?? '',
  name: a?.name ?? '',
  description: a?.description ?? null,
  category_id: a?.category.id ?? null,
  unit_id: a?.unit.id ?? null,
  barcode: a?.barcode ?? null,
})
const saving = ref(false)
const error = ref<string | null>(null)

/** Unità bloccata: l'articolo è già assegnato. */
/**
 * Unità bloccata se l'articolo è assegnato o ha giacenza in sede. Il back-end la blocca
 * anche quando l'articolo ha avuto movimenti (pur con giacenza a zero) e lo segnala sul campo.
 */
const unitLocked = computed(
  () =>
    (props.article?.assignments_count ?? 0) > 0 ||
    Number(props.article?.headquarters_stock.on_hand ?? 0) > 0,
)

const categoryOptions = computed(() =>
  props.categories
    .filter((c) => c.is_active || c.id === props.article?.category.id)
    .map((c) => ({ label: c.name, value: c.id })),
)

const unitOptions = computed(() =>
  props.units
    .filter((u) => u.is_active || u.id === props.article?.unit.id)
    .map((u) => ({ label: `${u.code} · ${u.name}`, value: u.id })),
)

async function submit(): Promise<void> {
  clear()
  if (form.category_id === null || form.unit_id === null) {
    if (form.category_id === null) errors.category_id = t('common.form.required')
    if (form.unit_id === null) errors.unit_id = t('common.form.required')
    return
  }

  const payload: ArticlePayload = {
    ...form,
    category_id: form.category_id,
    unit_id: form.unit_id,
    description: form.description?.trim() || null,
    barcode: form.barcode?.trim() || null,
  }

  saving.value = true
  error.value = null
  try {
    emit(
      'saved',
      props.article
        ? await articlesApi.update(props.article.id, payload)
        : await articlesApi.create(payload),
    )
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
  <form class="app-form-grid" novalidate @submit.prevent="submit">
    <Message v-if="error" severity="error" role="alert" class="full">{{ error }}</Message>

    <FormField
      :label="t('catalog.fields.sku')"
      input-id="article-sku"
      :error="errors.sku"
      :hint="t('catalog.articles.skuHint')"
      required
    >
      <InputText id="article-sku" v-model="form.sku" :invalid="!!errors.sku" maxlength="30" fluid />
    </FormField>

    <FormField
      :label="t('catalog.fields.name')"
      input-id="article-name"
      :error="errors.name"
      required
    >
      <InputText
        id="article-name"
        v-model="form.name"
        :invalid="!!errors.name"
        maxlength="150"
        fluid
      />
    </FormField>

    <FormField
      :label="t('catalog.fields.category')"
      input-id="article-category"
      :error="errors.category_id"
      required
    >
      <Select
        v-model="form.category_id"
        input-id="article-category"
        :options="categoryOptions"
        option-label="label"
        option-value="value"
        :placeholder="t('catalog.articles.categoryPlaceholder')"
        :invalid="!!errors.category_id"
        filter
        fluid
      />
    </FormField>

    <FormField
      :label="t('catalog.fields.unit')"
      input-id="article-unit"
      :error="errors.unit_id"
      :hint="unitLocked ? t('catalog.articles.unitLocked') : undefined"
      required
    >
      <Select
        v-model="form.unit_id"
        input-id="article-unit"
        :options="unitOptions"
        option-label="label"
        option-value="value"
        :placeholder="t('catalog.articles.unitPlaceholder')"
        :disabled="unitLocked"
        :invalid="!!errors.unit_id"
        fluid
      />
    </FormField>

    <FormField
      :label="t('catalog.fields.barcode')"
      input-id="article-barcode"
      :error="errors.barcode"
      :hint="t('catalog.articles.barcodeHint')"
      class="full"
    >
      <InputText
        id="article-barcode"
        v-model="form.barcode"
        :invalid="!!errors.barcode"
        inputmode="numeric"
        maxlength="13"
        fluid
      />
    </FormField>

    <FormField
      :label="t('catalog.fields.description')"
      input-id="article-description"
      :error="errors.description"
      class="full"
    >
      <Textarea
        id="article-description"
        v-model="form.description"
        :invalid="!!errors.description"
        maxlength="2000"
        rows="4"
        auto-resize
        fluid
      />
    </FormField>

    <div class="actions full">
      <Button
        :label="t('common.actions.cancel')"
        severity="secondary"
        variant="outlined"
        @click="emit('cancel')"
      />
      <Button
        type="submit"
        :label="t('common.actions.save')"
        icon="pi pi-check"
        :loading="saving"
      />
    </div>
  </form>
</template>
