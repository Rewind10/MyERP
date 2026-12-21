<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'

import { errorMessage } from '@/core/http/errorMessage'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { warehousesApi } from '../api/warehousesApi'
import type { Warehouse, WarehousePayload } from '../types/warehouses'

/**
 * Finestra di creazione e modifica di un magazzino.
 *
 * Con `warehouse` valorizzato modifica quel magazzino, altrimenti ne crea uno nuovo.
 * Codice e provincia sono convertiti in maiuscolo dal back-end; la validazione
 * (codice univoco e formato, provincia di due lettere…) è del back-end e i suoi
 * errori compaiono sotto i campi.
 */
const props = defineProps<{
  /** Magazzino da modificare; null per crearne uno nuovo. */
  warehouse: Warehouse | null
}>()

const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [warehouse: Warehouse] }>()

const { t, te } = useI18n()
const { errors, clear, apply } = useFormErrors()

/** Valori vuoti del modulo. */
function emptyForm(): WarehousePayload {
  return { code: '', name: '', address: '', city: '', province: '' }
}

const form = reactive<WarehousePayload>(emptyForm())
const saving = ref(false)
const error = ref<string | null>(null)

// All'apertura il modulo riparte dai dati del magazzino (o vuoto), senza errori precedenti.
watch(visible, (open) => {
  if (!open) return
  const w = props.warehouse
  Object.assign(
    form,
    w
      ? { code: w.code, name: w.name, address: w.address, city: w.city, province: w.province }
      : emptyForm(),
  )
  clear()
  error.value = null
})

async function submit(): Promise<void> {
  saving.value = true
  error.value = null
  try {
    const saved = props.warehouse
      ? await warehousesApi.update(props.warehouse.id, { ...form })
      : await warehousesApi.create({ ...form })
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
    :header="warehouse ? t('warehouses.form.editTitle') : t('warehouses.form.createTitle')"
    :style="{ width: 'min(560px, 95vw)' }"
  >
    <form id="warehouse-form" class="form" novalidate @submit.prevent="submit">
      <Message v-if="error" severity="error" role="alert" class="full">{{ error }}</Message>

      <FormField
        :label="t('warehouses.fields.code')"
        input-id="warehouse-code"
        :error="errors.code"
        :hint="t('warehouses.form.codeHint')"
        required
      >
        <InputText
          id="warehouse-code"
          v-model="form.code"
          :invalid="!!errors.code"
          maxlength="20"
          fluid
        />
      </FormField>

      <FormField
        :label="t('warehouses.fields.name')"
        input-id="warehouse-name"
        :error="errors.name"
        required
      >
        <InputText
          id="warehouse-name"
          v-model="form.name"
          :invalid="!!errors.name"
          maxlength="100"
          fluid
        />
      </FormField>

      <FormField
        :label="t('warehouses.fields.address')"
        input-id="warehouse-address"
        :error="errors.address"
        required
        class="full"
      >
        <InputText
          id="warehouse-address"
          v-model="form.address"
          :invalid="!!errors.address"
          maxlength="150"
          fluid
        />
      </FormField>

      <FormField
        :label="t('warehouses.fields.city')"
        input-id="warehouse-city"
        :error="errors.city"
        required
      >
        <InputText
          id="warehouse-city"
          v-model="form.city"
          :invalid="!!errors.city"
          maxlength="80"
          fluid
        />
      </FormField>

      <FormField
        :label="t('warehouses.fields.province')"
        input-id="warehouse-province"
        :error="errors.province"
        required
      >
        <InputText
          id="warehouse-province"
          v-model="form.province"
          :invalid="!!errors.province"
          maxlength="2"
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
        form="warehouse-form"
        :label="t('common.actions.save')"
        icon="pi pi-check"
        :loading="saving"
      />
    </template>
  </Dialog>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem 1.25rem;

  .full {
    grid-column: 1 / -1;
  }

  @include mobile {
    grid-template-columns: 1fr;
  }
}
</style>
