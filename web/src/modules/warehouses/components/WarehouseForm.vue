<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'

import { errorMessage } from '@/core/http/errorMessage'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { warehousesApi } from '../api/warehousesApi'
import type { Warehouse, WarehousePayload } from '../types/warehouses'

/**
 * Modulo di creazione e modifica di un magazzino, usato dalla pagina "Nuovo magazzino"
 * e dalla pagina di dettaglio in modalità modifica. "Annulla" emette "cancel".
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

const emit = defineEmits<{ saved: [warehouse: Warehouse]; cancel: [] }>()

const { t, te } = useI18n()
const { errors, apply } = useFormErrors()

/** Valori vuoti del modulo. */
function emptyForm(): WarehousePayload {
  return { code: '', name: '', address: '', city: '', province: '' }
}

/** Valori iniziali: i dati del magazzino in modifica, o il modulo vuoto. */
function initialForm(): WarehousePayload {
  const w = props.warehouse
  return w
    ? { code: w.code, name: w.name, address: w.address, city: w.city, province: w.province }
    : emptyForm()
}

const form = reactive<WarehousePayload>(initialForm())
const saving = ref(false)
const error = ref<string | null>(null)

async function submit(): Promise<void> {
  saving.value = true
  error.value = null
  try {
    const saved = props.warehouse
      ? await warehousesApi.update(props.warehouse.id, { ...form })
      : await warehousesApi.create({ ...form })
    emit('saved', saved)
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
  <form class="form" novalidate @submit.prevent="submit">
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

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem 1.25rem;

  .full {
    grid-column: 1 / -1;
  }

  .actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
    padding-top: 0.5rem;
  }

  @include mobile {
    grid-template-columns: 1fr;
  }
}
</style>
