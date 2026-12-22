<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Skeleton from 'primevue/skeleton'

import type { DashboardStat } from '../composables/useDashboardStats'

/**
 * Scheda numerica della dashboard: icona nella tonalità dell'area, valore in evidenza
 * ed etichetta. È un collegamento all'elenco filtrato che il valore riassume.
 */
defineProps<{ stat: DashboardStat }>()

const { t } = useI18n()
</script>

<template>
  <RouterLink :to="stat.to" class="stat">
    <span class="app-icon-badge" :class="`app-tone-${stat.tone}`" aria-hidden="true">
      <i :class="stat.icon" />
    </span>
    <div class="body">
      <span class="label">{{ t(`common.dashboard.stats.${stat.key}`) }}</span>
      <Skeleton v-if="stat.value === null" width="3rem" height="1.75rem" />
      <strong v-else class="value">{{ stat.value }}</strong>
    </div>
    <i class="pi pi-arrow-right arrow" aria-hidden="true" />
  </RouterLink>
</template>

<style scoped lang="scss">
.stat {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1.125rem 1.25rem;
  border: 1px solid var(--app-border);
  border-radius: 14px;
  background: var(--app-surface);
  box-shadow: var(--app-shadow);
  color: inherit;
  text-decoration: none;
  transition:
    transform 0.15s ease,
    box-shadow 0.15s ease;

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px color-mix(in srgb, var(--p-primary-color) 12%, transparent);

    .arrow {
      opacity: 1;
      transform: translateX(0);
    }
  }

  &:focus-visible {
    outline: 2px solid var(--p-primary-color);
    outline-offset: 2px;
  }
}

.body {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.label {
  font-size: 0.8125rem;
  color: var(--p-text-muted-color);
}

.value {
  font-size: 1.75rem;
  line-height: 1;
  color: var(--app-heading);
}

.arrow {
  color: var(--p-text-muted-color);
  opacity: 0;
  transform: translateX(-4px);
  transition:
    opacity 0.15s ease,
    transform 0.15s ease;
}

@media (prefers-reduced-motion: reduce) {
  .stat,
  .arrow {
    transition: none;
  }
}
</style>
