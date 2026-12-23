<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import type { OrderConfig, StatusChange } from '@/shared/types/orders'
import OrderStatusTag from './OrderStatusTag.vue'

/**
 * Cronologia dei passaggi di stato di un ordine (di ogni tipo), dal più vecchio: stato
 * raggiunto, chi l'ha eseguito, quando ed eventuale nota (es. motivo del rifiuto).
 * Il pallino è rosso per i rifiuti, verde per lo stato finale (`finalStatus`).
 */
defineProps<{
  config: Pick<OrderConfig, 'i18n' | 'statusStyles'>
  history: StatusChange[]
  /** Stato che conclude il flusso con successo (es. received, shipped). */
  finalStatus: string
}>()

const { t, d } = useI18n()
</script>

<template>
  <ol class="history">
    <li v-for="(change, index) in history" :key="index" class="step">
      <span
        class="dot"
        :class="{ 'dot--rejected': change.to === 'rejected', 'dot--final': change.to === finalStatus }"
        aria-hidden="true"
      />
      <div class="body">
        <div class="head">
          <OrderStatusTag :config="config" :status="change.to" />
          <span class="app-muted">{{ d(new Date(change.created_at), 'long') }}</span>
        </div>
        <span class="user">{{ change.user?.name ?? t('orders.history.system') }}</span>
        <p v-if="change.note" class="note">{{ change.note }}</p>
      </div>
    </li>
  </ol>
</template>

<style scoped lang="scss">
.history {
  list-style: none;
  margin: 0;
  padding: 0;
}

.step {
  position: relative;
  display: flex;
  gap: 0.875rem;
  padding-bottom: 1.125rem;

  // Linea verticale che collega i passaggi.
  &:not(:last-child)::before {
    content: '';
    position: absolute;
    top: 1rem;
    bottom: 0;
    left: 0.4375rem;
    width: 2px;
    background: var(--app-border);
  }
}

.dot {
  position: relative;
  flex-shrink: 0;
  width: 1rem;
  height: 1rem;
  margin-top: 0.25rem;
  border-radius: 50%;
  border: 3px solid var(--app-surface);
  background: var(--p-primary-color);
  box-shadow: 0 0 0 1px var(--app-border);

  &--rejected {
    background: var(--p-red-500);
  }

  &--final {
    background: var(--p-green-500);
  }
}

.body {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.625rem;
}

.user {
  font-size: 0.875rem;
  font-weight: 500;
}

.note {
  margin: 0;
  padding: 0.5rem 0.75rem;
  border-radius: 8px;
  background: color-mix(in srgb, var(--p-text-muted-color) 8%, transparent);
  font-size: 0.875rem;
}
</style>
