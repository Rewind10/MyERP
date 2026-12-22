<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

import { useQuantity } from '@/shared/composables/useQuantity'

/**
 * Giacenza di un agent rispetto alla sua giacenza massima: "8 / 120 PZ" con una barra
 * sottile che indica quanto è piena. La barra è rossa a zero, arancio sotto il 25%,
 * altrimenti nel colore principale.
 */
const props = defineProps<{
  /** Giacenza ("8.000"). */
  onHand: string
  /** Giacenza massima ("120.000"). */
  max: string
  /** Decimali ammessi dall'unità di misura. */
  decimals: number
  /** Sigla dell'unità di misura. */
  unitCode: string
}>()

const { t } = useI18n()
const { formatQuantity } = useQuantity()

/** Riempimento in percentuale, tra 0 e 100. */
const percent = computed(() => {
  const max = Number(props.max)
  return max > 0 ? Math.min(100, Math.max(0, (Number(props.onHand) / max) * 100)) : 0
})

const level = computed(() =>
  Number(props.onHand) <= 0 ? 'empty' : percent.value < 25 ? 'low' : 'ok',
)
</script>

<template>
  <div class="gauge">
    <span class="text">
      <strong>{{ formatQuantity(onHand, decimals) }}</strong>
      <span class="app-muted"> / {{ formatQuantity(max, decimals, unitCode) }}</span>
    </span>
    <span
      class="bar"
      role="progressbar"
      :aria-valuenow="Math.round(percent)"
      aria-valuemin="0"
      aria-valuemax="100"
      :aria-label="t('stock.gauge.label', { percent: Math.round(percent) })"
    >
      <span class="fill" :class="`fill--${level}`" :style="{ width: `${percent}%` }" />
    </span>
  </div>
</template>

<style scoped lang="scss">
.gauge {
  display: flex;
  flex-direction: column;
  gap: 0.375rem;
  min-width: 140px;
}

.text {
  white-space: nowrap;
}

.bar {
  display: block;
  height: 6px;
  border-radius: 999px;
  overflow: hidden;
  background: color-mix(in srgb, var(--p-text-muted-color) 18%, transparent);
}

.fill {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: var(--p-primary-color);
  transition: width 0.3s ease;

  &--low {
    background: var(--p-orange-500);
  }

  &--empty {
    background: var(--p-red-500);
  }
}
</style>
