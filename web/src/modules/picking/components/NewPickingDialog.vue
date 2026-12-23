<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'

import FormField from '@/shared/components/forms/FormField.vue'
import { useDraftOrder } from '@/shared/composables/useDraftOrder'
import { pickingApi } from '../api/pickingApi'
import { pickingConfig } from '../config'
import CustomerSelect from './CustomerSelect.vue'

/**
 * "Nuovo prelievo" dell'agent: si sceglie il cliente di destinazione, poi si crea la bozza
 * e se ne apre il dettaglio (o si apre la bozza già esistente, useDraftOrder).
 */
const visible = defineModel<boolean>('visible', { required: true })

const { t } = useI18n()
const { opening, openDraft } = useDraftOrder(pickingConfig)

const customerId = ref<number | null>(null)
const error = ref<string | undefined>()

watch(visible, (open) => {
  if (open) {
    customerId.value = null
    error.value = undefined
  }
})

async function submit(): Promise<void> {
  if (customerId.value === null) {
    error.value = t('common.form.required')
    return
  }
  const id = customerId.value
  if (await openDraft(() => pickingApi.createDraft({ customer_id: id, notes: null }))) {
    visible.value = false
  }
}
</script>

<template>
  <Dialog
    v-model:visible="visible"
    modal
    :header="t('picking.list.newTitle')"
    :style="{ width: 'min(520px, 95vw)' }"
  >
    <form id="new-picking-form" class="app-dialog-form" novalidate @submit.prevent="submit">
      <p class="app-muted">{{ t('picking.list.newIntro') }}</p>
      <FormField :label="t('picking.fields.customer')" input-id="new-picking-customer" :error="error" required>
        <CustomerSelect v-model="customerId" input-id="new-picking-customer" :invalid="!!error" />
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
        form="new-picking-form"
        :label="t('picking.list.create')"
        icon="pi pi-arrow-right"
        :loading="opening"
      />
    </template>
  </Dialog>
</template>
