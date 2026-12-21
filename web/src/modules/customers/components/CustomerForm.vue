<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import Textarea from 'primevue/textarea'

import { errorMessage } from '@/core/http/errorMessage'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { customersApi } from '../api/customersApi'
import type { Customer, CustomerPayload } from '../types/customers'

/**
 * Modulo di creazione e modifica di un customer, usato dalla pagina "Nuovo customer"
 * e dalla pagina di dettaglio in modalità modifica.
 *
 * La validazione è del back-end: partita IVA italiana con cifra di controllo e univoca
 * (spazi e prefisso "IT" vengono tolti), CAP di 5 cifre, provincia di 2 lettere.
 * "Annulla" emette "cancel": decide il chiamante dove tornare.
 */
const props = defineProps<{
  /** Customer da modificare; null per crearne uno nuovo. */
  customer: Customer | null
}>()

const emit = defineEmits<{ saved: [customer: Customer]; cancel: [] }>()

const { t, te } = useI18n()
const { errors, apply } = useFormErrors()

const c = props.customer
const form = reactive<CustomerPayload>({
  business_name: c?.business_name ?? '',
  vat_number: c?.vat_number ?? '',
  address: c?.address ?? '',
  postal_code: c?.postal_code ?? '',
  city: c?.city ?? '',
  province: c?.province ?? '',
  email: c?.email ?? null,
  phone: c?.phone ?? null,
  notes: c?.notes ?? null,
})
const saving = ref(false)
const error = ref<string | null>(null)

/** Campo facoltativo: un testo vuoto diventa null. */
function optional(value: string | null): string | null {
  return value?.trim() || null
}

async function submit(): Promise<void> {
  const payload: CustomerPayload = {
    ...form,
    email: optional(form.email),
    phone: optional(form.phone),
    notes: optional(form.notes),
  }
  saving.value = true
  error.value = null
  try {
    emit(
      'saved',
      props.customer
        ? await customersApi.update(props.customer.id, payload)
        : await customersApi.create(payload),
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
      :label="t('customers.fields.businessName')"
      input-id="customer-name"
      :error="errors.business_name"
      required
      class="full"
    >
      <InputText
        id="customer-name"
        v-model="form.business_name"
        :invalid="!!errors.business_name"
        maxlength="150"
        fluid
      />
    </FormField>

    <FormField
      :label="t('customers.fields.vatNumber')"
      input-id="customer-vat"
      :error="errors.vat_number"
      :hint="t('customers.form.vatHint')"
      required
    >
      <InputText
        id="customer-vat"
        v-model="form.vat_number"
        :invalid="!!errors.vat_number"
        maxlength="16"
        fluid
      />
    </FormField>

    <FormField :label="t('customers.fields.email')" input-id="customer-email" :error="errors.email">
      <InputText
        id="customer-email"
        v-model="form.email"
        type="email"
        :invalid="!!errors.email"
        maxlength="255"
        fluid
      />
    </FormField>

    <p class="full app-section-title section">
      <i class="pi pi-truck" aria-hidden="true" />
      {{ t('customers.form.shippingTitle') }}
    </p>

    <FormField
      :label="t('customers.fields.address')"
      input-id="customer-address"
      :error="errors.address"
      required
      class="full"
    >
      <InputText
        id="customer-address"
        v-model="form.address"
        :invalid="!!errors.address"
        maxlength="150"
        fluid
      />
    </FormField>

    <FormField
      :label="t('customers.fields.city')"
      input-id="customer-city"
      :error="errors.city"
      required
    >
      <InputText
        id="customer-city"
        v-model="form.city"
        :invalid="!!errors.city"
        maxlength="80"
        fluid
      />
    </FormField>

    <div class="pair">
      <FormField
        :label="t('customers.fields.postalCode')"
        input-id="customer-cap"
        :error="errors.postal_code"
        required
      >
        <InputText
          id="customer-cap"
          v-model="form.postal_code"
          :invalid="!!errors.postal_code"
          inputmode="numeric"
          maxlength="5"
          fluid
        />
      </FormField>
      <FormField
        :label="t('customers.fields.province')"
        input-id="customer-province"
        :error="errors.province"
        required
      >
        <InputText
          id="customer-province"
          v-model="form.province"
          :invalid="!!errors.province"
          maxlength="2"
          fluid
        />
      </FormField>
    </div>

    <FormField :label="t('customers.fields.phone')" input-id="customer-phone" :error="errors.phone">
      <InputText
        id="customer-phone"
        v-model="form.phone"
        type="tel"
        :invalid="!!errors.phone"
        maxlength="30"
        fluid
      />
    </FormField>

    <FormField
      :label="t('customers.fields.notes')"
      input-id="customer-notes"
      :error="errors.notes"
      class="full"
    >
      <Textarea
        id="customer-notes"
        v-model="form.notes"
        :invalid="!!errors.notes"
        maxlength="2000"
        rows="3"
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

<style scoped lang="scss">
.section {
  margin-top: 0.5rem;
}

// CAP e provincia affiancati nella stessa colonna.
.pair {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 1.25rem;
}
</style>
