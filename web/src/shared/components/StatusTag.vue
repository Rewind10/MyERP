<script setup lang="ts">
import { useI18n } from 'vue-i18n'

/**
 * Stato attivo/disattivato di un elemento (utente, magazzino…): etichetta tenue
 * (fondo chiaro e testo colorato) con un pallino.
 */
defineProps<{
  active: boolean
}>()

const { t } = useI18n()
</script>

<template>
  <span class="status-tag" :class="active ? 'is-active' : 'is-inactive'">
    <span class="dot" aria-hidden="true" />
    {{ active ? t('common.status.active') : t('common.status.inactive') }}
  </span>
</template>

<style scoped lang="scss">
// Etichetta tenue: fondo chiaro e testo nel colore dello stato, con un pallino.
.status-tag {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  padding: 0.125rem 0.5rem;
  border-radius: 4px;
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;

  .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
  }

  &.is-active {
    background: color-mix(in srgb, var(--p-green-500) 12%, transparent);
    color: var(--p-green-600);
  }

  &.is-inactive {
    background: var(--p-content-hover-background);
    color: var(--p-text-muted-color);
  }
}

:global(.app-dark) .status-tag.is-active {
  color: var(--p-green-400);
}
</style>
