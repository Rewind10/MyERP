<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import Textarea from 'primevue/textarea'

import { errorMessage } from '@/core/http/errorMessage'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { categoriesApi } from '../api/catalogApi'
import type { Category, CategoryPayload } from '../types/catalog'

/**
 * Finestra di creazione e modifica di una categoria (nome univoco e descrizione).
 * Le categorie hanno pochi dati: non serve una pagina di dettaglio.
 */
const props = defineProps<{
  /** Categoria da modificare; null per crearne una nuova. */
  category: Category | null
}>()

const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [category: Category] }>()

const { t, te } = useI18n()
const { errors, clear, apply } = useFormErrors()

const form = reactive<CategoryPayload>({ name: '', description: null })
const saving = ref(false)
const error = ref<string | null>(null)

// All'apertura il modulo riparte dai dati della categoria (o vuoto), senza errori precedenti.
watch(visible, (open) => {
  if (!open) return
  form.name = props.category?.name ?? ''
  form.description = props.category?.description ?? null
  clear()
  error.value = null
})

async function submit(): Promise<void> {
  saving.value = true
  error.value = null
  try {
    const payload = { ...form, description: form.description?.trim() || null }
    const saved = props.category
      ? await categoriesApi.update(props.category.id, payload)
      : await categoriesApi.create(payload)
    emit('saved', saved)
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
    :header="category ? t('catalog.categories.editTitle') : t('catalog.categories.createTitle')"
    :style="{ width: 'min(520px, 95vw)' }"
  >
    <form id="category-form" class="app-dialog-form" novalidate @submit.prevent="submit">
      <Message v-if="error" severity="error" role="alert">{{ error }}</Message>
      <FormField
        :label="t('catalog.fields.name')"
        input-id="category-name"
        :error="errors.name"
        required
      >
        <InputText
          id="category-name"
          v-model="form.name"
          :invalid="!!errors.name"
          maxlength="80"
          fluid
        />
      </FormField>
      <FormField
        :label="t('catalog.fields.description')"
        input-id="category-description"
        :error="errors.description"
      >
        <Textarea
          id="category-description"
          v-model="form.description"
          :invalid="!!errors.description"
          maxlength="255"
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
        form="category-form"
        :label="t('common.actions.save')"
        icon="pi pi-check"
        :loading="saving"
      />
    </template>
  </Dialog>
</template>
