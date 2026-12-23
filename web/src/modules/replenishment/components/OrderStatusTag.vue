<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Tag from 'primevue/tag'

import type { OrderStatus } from '../types/replenishment'

/**
 * Stato di un ordine di rifornimento come etichetta colorata, con un'icona per stato:
 * grigio la bozza, blu inviato, arancio accettato, viola spedito, verde ricevuto,
 * rosso rifiutato.
 */
const props = defineProps<{ status: OrderStatus }>()

const { t } = useI18n()

const STYLES: Record<OrderStatus, { severity: string; icon: string }> = {
  draft: { severity: 'secondary', icon: 'pi pi-pencil' },
  submitted: { severity: 'info', icon: 'pi pi-send' },
  accepted: { severity: 'warn', icon: 'pi pi-check' },
  shipped: { severity: 'contrast', icon: 'pi pi-truck' },
  received: { severity: 'success', icon: 'pi pi-check-circle' },
  rejected: { severity: 'danger', icon: 'pi pi-times-circle' },
}

const style = computed(() => STYLES[props.status])
</script>

<template>
  <Tag
    :value="t(`replenishment.status.${status}`)"
    :severity="style.severity"
    :icon="style.icon"
    rounded
  />
</template>
