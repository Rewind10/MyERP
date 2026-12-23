<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import Textarea from 'primevue/textarea'

import FormField from '@/shared/components/forms/FormField.vue'

/**
 * Finestra del rifiuto di un ordine, con il motivo facoltativo che l'agent vedrà
 * nel dettaglio. Emette "confirm" con il motivo (null se vuoto); la chiamata la esegue
 * chi apre la finestra.
 */
defineProps<{
  /** Numero dell'ordine, per il testo della finestra. */
  number: string | null
  /** Rifiuto in corso. */
  loading?: boolean
}>()

const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ confirm: [reason: string | null] }>()

const { t } = useI18n()
const reason = ref('')

watch(visible, (open) => {
  if (open) reason.value = ''
})
</script>

<template>
  <Dialog
    v-model:visible="visible"
    modal
    :header="t('replenishment.actions.reject.confirmTitle')"
    :style="{ width: 'min(520px, 95vw)' }"
  >
    <div class="app-dialog-form">
      <p class="app-muted">{{ t('replenishment.actions.reject.confirmMessage', { number: number ?? '' }) }}</p>
      <FormField
        :label="t('replenishment.fields.rejectionReason')"
        input-id="reject-reason"
        :hint="t('replenishment.actions.reject.reasonHint')"
      >
        <Textarea id="reject-reason" v-model="reason" maxlength="500" rows="3" auto-resize fluid />
      </FormField>
    </div>
    <template #footer>
      <Button
        :label="t('common.actions.cancel')"
        severity="secondary"
        variant="outlined"
        @click="visible = false"
      />
      <Button
        :label="t('replenishment.actions.reject.label')"
        icon="pi pi-times"
        severity="danger"
        :loading="loading"
        @click="emit('confirm', reason.trim() || null)"
      />
    </template>
  </Dialog>
</template>
