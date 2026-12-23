<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import Textarea from 'primevue/textarea'

import FormField from '@/shared/components/forms/FormField.vue'

/**
 * Finestra del rifiuto di un ordine (di ogni tipo), con il motivo facoltativo che l'agent
 * vedrà nel dettaglio. Titolo, testo e pulsante arrivano dal modulo; emette "confirm" con
 * il motivo (null se vuoto) e la chiamata la esegue la pagina.
 */
defineProps<{
  title: string
  message: string
  confirmLabel: string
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
  <Dialog v-model:visible="visible" modal :header="title" :style="{ width: 'min(520px, 95vw)' }">
    <div class="app-dialog-form">
      <p class="app-muted">{{ message }}</p>
      <FormField
        :label="t('orders.fields.rejectionReason')"
        input-id="order-reject-reason"
        :hint="t('orders.reject.reasonHint')"
      >
        <Textarea id="order-reject-reason" v-model="reason" maxlength="500" rows="3" auto-resize fluid />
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
        :label="confirmLabel"
        icon="pi pi-times"
        severity="danger"
        :loading="loading"
        @click="emit('confirm', reason.trim() || null)"
      />
    </template>
  </Dialog>
</template>
