<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'

import type { OrderActionButton } from '@/shared/types/orders'

/**
 * Pulsanti delle azioni consentite su un ordine (di ogni tipo), nell'intestazione del
 * dettaglio. Testi da <i18n>.actions.<azione>.label; il clic emette "action".
 */
defineProps<{
  i18n: string
  buttons: OrderActionButton[]
  /** Azione in corso, con l'attesa sul pulsante. */
  running: string | null
}>()

const emit = defineEmits<{ action: [action: string] }>()

const { t } = useI18n()
</script>

<template>
  <Button
    v-for="button in buttons"
    :key="button.action"
    :label="t(`${i18n}.actions.${button.action}.label`)"
    :icon="button.icon"
    :severity="button.severity"
    :variant="button.variant"
    :loading="running === button.action"
    @click="emit('action', button.action)"
  />
</template>
