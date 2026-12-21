<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'

import { errorMessage } from '@/core/http/errorMessage'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { unitsApi } from '../api/catalogApi'
import type { Unit, UnitPayload } from '../types/catalog'

/**
 * Finestra di creazione e modifica di un'unità di misura.
 *
 * I decimali di un'unità già usata da un articolo non si possono cambiare: il campo
 * è bloccato con una spiegazione (il back-end lo verifica comunque).
 */
const props = defineProps<{
  /** Unità da modificare; null per crearne una nuova. */
  unit: Unit | null
}>()

const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [unit: Unit] }>()

const { t, te } = useI18n()
const { errors, clear, apply } = useFormErrors()

const form = reactive<UnitPayload>({ code: '', name: '', decimals: 0 })
const saving = ref(false)
const error = ref<string | null>(null)

/** Decimali bloccati: l'unità è già usata da almeno un articolo. */
const decimalsLocked = computed(() => (props.unit?.articles_count ?? 0) > 0)

// All'apertura il modulo riparte dai dati dell'unità (o vuoto), senza errori precedenti.
watch(visible, (open) => {
  if (!open) return
  form.code = props.unit?.code ?? ''
  form.name = props.unit?.name ?? ''
  form.decimals = props.unit?.decimals ?? 0
  clear()
  error.value = null
})

async function submit(): Promise<void> {
  saving.value = true
  error.value = null
  try {
    const saved = props.unit
      ? await unitsApi.update(props.unit.id, { ...form })
      : await unitsApi.create({ ...form })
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
    :header="unit ? t('catalog.units.editTitle') : t('catalog.units.createTitle')"
    :style="{ width: 'min(520px, 95vw)' }"
  >
    <form id="unit-form" class="app-dialog-form" novalidate @submit.prevent="submit">
      <Message v-if="error" severity="error" role="alert">{{ error }}</Message>
      <FormField
        :label="t('catalog.fields.unitCode')"
        input-id="unit-code"
        :error="errors.code"
        :hint="t('catalog.units.codeHint')"
        required
      >
        <InputText
          id="unit-code"
          v-model="form.code"
          :invalid="!!errors.code"
          maxlength="10"
          fluid
        />
      </FormField>
      <FormField
        :label="t('catalog.fields.name')"
        input-id="unit-name"
        :error="errors.name"
        required
      >
        <InputText
          id="unit-name"
          v-model="form.name"
          :invalid="!!errors.name"
          maxlength="50"
          fluid
        />
      </FormField>
      <FormField
        :label="t('catalog.fields.decimals')"
        input-id="unit-decimals"
        :error="errors.decimals"
        :hint="decimalsLocked ? t('catalog.units.decimalsLocked') : t('catalog.units.decimalsHint')"
        required
      >
        <InputNumber
          v-model="form.decimals"
          input-id="unit-decimals"
          :min="0"
          :max="3"
          :disabled="decimalsLocked"
          :invalid="!!errors.decimals"
          show-buttons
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
        form="unit-form"
        :label="t('common.actions.save')"
        icon="pi pi-check"
        :loading="saving"
      />
    </template>
  </Dialog>
</template>
