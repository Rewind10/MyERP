<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import OrderStatusTag from '@/shared/components/orders/OrderStatusTag.vue'
import type { OrderConfig } from '@/shared/types/orders'

/**
 * Ordini: sequenza degli stati di un tipo di ordine, disegnata con le stesse etichette
 * usate nell'applicazione (OrderStatusTag e configurazione del modulo). Su ogni
 * freccia il ruolo che esegue il passaggio; sotto, il ramo del rifiuto.
 */
defineProps<{
  /** Titolo della sequenza (già tradotto). */
  title: string
  config: Pick<OrderConfig, 'i18n' | 'statusStyles'>
  /** Stati in ordine; actor è il ruolo che porta l'ordine in quello stato. */
  steps: { status: string; actor?: string }[]
  /** Ramo alternativo: dallo stato "from" allo stato "status", eseguito da "actor". */
  branch: { from: string; status: string; actor: string }
}>()

const { t } = useI18n()
const actor = (key: string) => t(`about.orders.lifecycle.actors.${key}`)
</script>

<template>
  <div class="state-flow">
    <h3>{{ title }}</h3>
    <ol class="line">
      <li v-for="(step, index) in steps" :key="step.status">
        <span v-if="index > 0" class="link">
          <small>{{ step.actor ? actor(step.actor) : '' }}</small>
          <i class="pi pi-arrow-right" aria-hidden="true" />
        </span>
        <OrderStatusTag :config="config" :status="step.status" />
      </li>
    </ol>
    <div class="branch">
      <OrderStatusTag :config="config" :status="branch.from" />
      <span class="link">
        <small>{{ actor(branch.actor) }}</small>
        <i class="pi pi-arrow-right" aria-hidden="true" />
      </span>
      <OrderStatusTag :config="config" :status="branch.status" />
    </div>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;

.state-flow {
  padding: 1rem 1.125rem;
  border: 1px solid var(--app-border);
  border-radius: $radius-md;
  background: var(--p-content-hover-background);
  display: flex;
  flex-direction: column;
  gap: 0.875rem;

  h3 {
    margin: 0;
    font-size: 0.875rem;
    color: var(--app-heading);
  }
}

.line,
.branch {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem 0;
}

.line {
  list-style: none;
  margin: 0;
  padding: 0;

  li {
    display: flex;
    align-items: center;
  }
}

.branch {
  padding-top: 0.75rem;
  border-top: 1px dashed var(--app-border);
}

.link {
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  min-width: 4.5rem;
  padding: 0 0.375rem;
  color: var(--p-text-muted-color);

  small {
    font-size: 0.6875rem;
    line-height: 1.2;
  }

  .pi {
    font-size: 0.75rem;
  }
}
</style>
