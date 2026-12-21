<script setup lang="ts">
import { useI18n } from 'vue-i18n'

/**
 * Stato attivo/disattivato di un elemento (utente, magazzino…):
 * pallino colorato seguito dal testo, più discreto di un'etichetta piena.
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
.status-tag {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.875rem;
  font-weight: 500;
  white-space: nowrap;

  .dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
  }

  &.is-active {
    color: var(--p-green-600);

    .dot {
      background: var(--p-green-500);
      box-shadow: 0 0 0 3px color-mix(in srgb, var(--p-green-500) 20%, transparent);
    }
  }

  &.is-inactive {
    color: var(--p-text-muted-color);

    .dot {
      background: var(--p-surface-400);
    }
  }
}
</style>
