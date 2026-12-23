<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Tag from 'primevue/tag'

import type { OrderConfig } from '@/shared/types/orders'

/**
 * Stato di un ordine (di ogni tipo) come etichetta colorata con icona: aspetto da
 * config.statusStyles, testo da <config.i18n>.status.<stato>.
 */
const props = defineProps<{
  config: Pick<OrderConfig, 'i18n' | 'statusStyles'>
  status: string
}>()

const { t } = useI18n()

const style = computed(() => props.config.statusStyles[props.status] ?? { severity: 'secondary', icon: 'pi pi-circle' })
</script>

<template>
  <Tag
    :value="t(`${config.i18n}.status.${status}`)"
    :severity="style.severity"
    :icon="style.icon"
    rounded
  />
</template>
